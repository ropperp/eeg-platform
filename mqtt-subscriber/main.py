"""
MQTT-Subscriber: ESP32 → TimescaleDB
Topic-Format: eeg/{community_slug}/meter/{metering_point_id}/live
Payload: {"pp": 1200, "pm": 0, "ep": 21000000, "em": 6900000, "znr": "1121268533587"}
  pp = Momentanleistung Bezug (W)
  pm = Momentanleistung Einspeisung (W)
  ep = Zählerstand Bezug (Wh)
  em = Zählerstand Einspeisung (Wh)
  znr = Zählernummer

Zusätzlich: eeg/{community_slug}/meter/{znr}/status (retained, mit Last-Will-Testament der
Firmware) -- Online/Zuletzt-online-Tracking der Ausleseeinheit (ESP32), siehe docs/ESP_IDEEN.md
Punkt 2 und esp32-firmware/p1-smart-meter/. Payload: {"status": "online"|"offline", "ts": "...",
"ssid": "...", "ip": "...", "wifi_password": "...", "meter_ok": true|false, "fw": "1.0.0"} --
ssid/ip/wifi_password/meter_ok/fw sind optional (ältere Firmware-Stände schicken sie ggf. nicht
mit). meter_ok = ob der ESP zuletzt ein gültiges P1-Telegramm vom Smart Meter empfangen hat
(getrennt vom ESP-eigenen Online-Status -- bei Stromausfall/Inselbetrieb beim Mitglied bleibt
der ESP über WLAN erreichbar, verliert aber die Verbindung zum Zähler, siehe docs/ESP_IDEEN.md
Punkt 4). fw = FIRMWARE_VERSION der Firmware (Patrick, 12.08.2026: soll auf der Plattform
sichtbar sein, ob ein Gerät schon aktualisiert hat oder ein Vor-Ort-Termin nötig ist).
"""

import base64
import hashlib
import json
import logging
import math
import os
import random
import signal
import threading
import time
import urllib.parse
import urllib.request
import uuid
from datetime import datetime, timedelta, timezone
from zoneinfo import ZoneInfo

import paho.mqtt.client as mqtt
import psycopg2
import psycopg2.extras
from Crypto.Cipher import AES
from Crypto.Util.Padding import pad
from psycopg2.pool import ThreadedConnectionPool

from measurement_buffer import MeasurementBuffer, rollup_esp_15min

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s"
)
log = logging.getLogger(__name__)

MQTT_HOST = os.environ["MQTT_HOST"]
MQTT_PORT = int(os.environ.get("MQTT_PORT", 1883))
# Seit dem TLS/Auth-Setup (scripts/mqtt_secure_setup.sh, allow_anonymous=false) verlangt der
# Broker Zugangsdaten von jedem Client, auch intern.
MQTT_USER = os.environ.get("MQTT_USER", "")
MQTT_PASSWORD = os.environ.get("MQTT_PASSWORD", "")
DB_HOST = os.environ["DB_HOST"]
DB_PORT = os.environ.get("DB_PORT", "5432")
# DB_USER/DB_PASSWORD kommen aus docker-compose.yml und sind dort das Dienstkonto WORKER_DB_USER
# (BYPASSRLS, aber kein Superuser, keine Schema-Änderungen; scripts/sql/runtime_roles.sql). RLS
# würde diesen Dienst blockieren (Vorfall 17.08.2026): er verarbeitet MQTT-Nachrichten ALLER
# Communities und kennt die Community erst nach get_community_id()/get_metering_points();
# get_all_device_targets() braucht ohnehin alle Zählpunkte gleichzeitig.
DB_USER = os.environ["DB_USER"]
DB_PASSWORD = os.environ["DB_PASSWORD"]
DB_NAME = os.environ["DB_NAME"]
APP_SECRET = os.environ.get("APP_SECRET", "")

db_pool: ThreadedConnectionPool | None = None
measurement_buffer = MeasurementBuffer(lambda: get_db_pool())
community_cache: dict[str, str] = {}        # slug → community_id (UUID)
metering_point_cache: dict[str, list[dict]] = {}  # "community_id:znr" → [{"id":..., "type":...}, ...]

# Heartbeat für den Docker-Healthcheck: solange die MQTT-Verbindung steht, wird diese Datei
# regelmäßig aktualisiert. Der Healthcheck (docker-compose.yml) gilt als gesund, wenn die Datei
# jünger als 90 s ist. So bekommt auch dieser Container (ohne HTTP-Endpunkt) ein echtes
# healthy/unhealthy statt nur "running".
HEARTBEAT_FILE = "/tmp/mqtt_subscriber_healthy"
_connected = False


def touch_heartbeat() -> None:
    try:
        with open(HEARTBEAT_FILE, "w") as f:
            f.write(str(time.time()))
    except OSError as e:
        log.warning("Heartbeat konnte nicht geschrieben werden: %s", e)


def heartbeat_loop() -> None:
    while True:
        if _connected:
            touch_heartbeat()
        time.sleep(20)


def get_db_pool() -> ThreadedConnectionPool:
    global db_pool
    if db_pool is None:
        dsn = f"host={DB_HOST} port={DB_PORT} dbname={DB_NAME} user={DB_USER} password={DB_PASSWORD}"
        db_pool = ThreadedConnectionPool(minconn=1, maxconn=5, dsn=dsn)
    return db_pool


def get_community_id(mqtt_id: str) -> str | None:
    """Sucht Community anhand der MQTT-ID (= LOWER(marktpartner_id), Fallback: slug)."""
    if mqtt_id in community_cache:
        return community_cache[mqtt_id]
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT id FROM communities WHERE (LOWER(marktpartner_id) = %s OR slug = %s) AND active = true",
                (mqtt_id, mqtt_id)
            )
            row = cur.fetchone()
            if row:
                community_cache[mqtt_id] = str(row[0])
                return community_cache[mqtt_id]
    finally:
        pool.putconn(conn)
    return None


def get_metering_points(community_id: str, zaehlernummer: str) -> list[dict]:
    """Sucht ALLE aktiven Zählpunkte anhand der 13-stelligen Zählernummer (meter_code).

    In Österreich haben Bezug und Einspeisung eines Prosumers unterschiedliche
    Zählpunktnummern (AT...), teilen sich aber dieselbe Zählernummer -- ein physischer Zähler/
    eine ESP-Ausleseeinheit liefert also Daten für ZWEI Zählpunkte gleichzeitig (Patrick,
    30.07.2026, nach anfänglich falscher Annahme "ein Zählpunkt pro Zähler"). Gibt deshalb eine
    Liste zurück (normalerweise 1 Eintrag, bei einem Prosumer-Zähler 2), statt nur eine UUID."""
    cache_key = f"{community_id}:{zaehlernummer}"
    if cache_key in metering_point_cache:
        return metering_point_cache[cache_key]
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT id, type FROM metering_points WHERE community_id = %s AND meter_code = %s AND active = true",
                (community_id, zaehlernummer)
            )
            rows = cur.fetchall()
            result = [{"id": str(r[0]), "type": r[1]} for r in rows]
            # Leeres Ergebnis bewusst NICHT cachen -- sonst würde eine noch unbekannte
            # Zählernummer für immer als "unbekannt" gelten, auch nachdem sie im Portal
            # nachträglich richtig eingetragen wurde (gleiches Verhalten wie zuvor).
            if result:
                metering_point_cache[cache_key] = result
            return result
    finally:
        pool.putconn(conn)


def encrypt_secret(plain: str) -> str:
    """AES-256-CBC mit zufälligem IV, kompatibel zu encryptSecret()/decryptSecret() in
    webapp/src/functions.php (gleicher Schlüssel: sha256(APP_SECRET), IV dem Ciphertext
    vorangestellt, beides base64) -- fürs ESP-WLAN-Passwort, siehe docs/ESP_IDEEN.md Punkt 1."""
    if not APP_SECRET:
        # Ohne Secret wäre der Schlüssel sha256("") und für jeden berechenbar: lieber nicht speichern.
        raise RuntimeError("APP_SECRET fehlt -- WLAN-Passwort wird nicht gespeichert")
    key = hashlib.sha256(APP_SECRET.encode()).digest()
    iv = os.urandom(16)
    cipher = AES.new(key, AES.MODE_CBC, iv)
    ct = cipher.encrypt(pad(plain.encode("utf-8"), AES.block_size))
    return base64.b64encode(iv + ct).decode()


def update_status(community_id: str, metering_point_id: str, payload: dict, zaehlernummer: str) -> None:
    """Online/Zuletzt-online + optionale WLAN-Diagnosefelder aus dem Status-Heartbeat
    (eeg/{rc}/meter/{znr}/status) in metering_points schreiben, siehe migrate_20260817.sql
    und migrate_20260820.sql (meter_reachable/meter_last_seen_at).

    esp_last_seen_at wird bewusst NUR bei status=online aktualisiert -- bei einer
    Offline-Meldung (auch per Last-Will-Testament beim Verbindungsabbruch) soll der
    Zeitpunkt weiterhin den letzten BESTÄTIGTEN Online-Moment zeigen ("zuletzt online: vor
    X Minuten"), nicht den Zeitpunkt der Offline-Erkennung selbst. Gleiches Prinzip für
    meter_last_seen_at/meter_ok: das ist der ESP-eigene Online-Status (WLAN/MQTT) getrennt
    vom Zähler-Erreichbarkeitsstatus (P1-Kommunikation) -- ein ESP kann online sein, während
    der Zähler nicht erreichbar ist (z.B. Inselbetrieb/Stromausfall beim Mitglied), siehe
    docs/ESP_IDEEN.md Punkt 4. meter_ok fehlt bei älteren Firmware-Ständen im Payload und
    bleibt dann unverändert (kein Downgrade auf "nicht erreichbar" nur wegen alter Firmware).
    Gleiches Muster für esp_firmware_version (fw): COALESCE gegen den bisherigen Wert, damit
    ein einzelner Heartbeat ohne "fw" (sehr alte Firmware) den zuletzt bekannten Stand nicht
    überschreibt -- Anzeige "aktuell/Update verfügbar" siehe latestFirmwareVersion() in
    webapp/public/index.php.
    """
    online = payload.get("status") == "online"
    last_seen_sql = ", esp_last_seen_at = now()" if online else ""
    meter_ok = payload.get("meter_ok")
    meter_sql = ""
    meter_params: list = []
    if meter_ok is not None:
        meter_sql = ", meter_reachable = %s"
        meter_params.append(bool(meter_ok))
        if meter_ok:
            meter_sql += ", meter_last_seen_at = now()"
    new_ssid = payload.get("ssid")
    pool = get_db_pool()
    conn = pool.getconn()
    old_ssid = None
    try:
        with conn.cursor() as cur:
            # Alten SSID-Wert VOR dem Update lesen, um einen echten Netzwerkwechsel zu erkennen
            # (nicht bloß eine routinemäßige IP-Änderung per DHCP -- die soll laut Patrick
            # keine Meldung auslösen, siehe docs/ESP_IDEEN.md).
            if new_ssid:
                cur.execute("SELECT wifi_ssid FROM metering_points WHERE id = %s", (metering_point_id,))
                row = cur.fetchone()
                old_ssid = row[0] if row else None

            if payload.get("wifi_password") and APP_SECRET:  # ohne Secret Passwort nicht speichern, Status trotzdem
                cur.execute(
                    f"""
                    UPDATE metering_points
                    SET esp_online = %s{last_seen_sql}{meter_sql},
                        wifi_ssid = COALESCE(%s, wifi_ssid), wifi_ip = COALESCE(%s, wifi_ip),
                        wifi_password_enc = %s,
                        esp_firmware_version = COALESCE(%s, esp_firmware_version)
                    WHERE id = %s
                    """,
                    (online, *meter_params, payload.get("ssid"), payload.get("ip"),
                     encrypt_secret(payload["wifi_password"]), payload.get("fw"), metering_point_id)
                )
            else:
                cur.execute(
                    f"""
                    UPDATE metering_points
                    SET esp_online = %s{last_seen_sql}{meter_sql},
                        wifi_ssid = COALESCE(%s, wifi_ssid), wifi_ip = COALESCE(%s, wifi_ip),
                        esp_firmware_version = COALESCE(%s, esp_firmware_version)
                    WHERE id = %s
                    """,
                    (online, *meter_params, payload.get("ssid"), payload.get("ip"),
                     payload.get("fw"), metering_point_id)
                )
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        pool.putconn(conn)

    if new_ssid and old_ssid and new_ssid != old_ssid:
        try:
            notify_ssid_changed(community_id, zaehlernummer, old_ssid, new_ssid)
        except Exception as e:
            log.error("Konnte Benachrichtigung für SSID-Wechsel nicht schreiben: %s", e)


def expand_live_payload(payload: dict, now: datetime) -> list[tuple[datetime, dict]]:
    """Live-Nachricht in einzelne Messwerte zerlegen. Firmware ab 1.4.0 sendet gebündelt
    {"znr":…,"s":[[alter_s,pp,pm,ep,em],…]} (alter_s = Sekunden vor dem Senden), ältere Firmware
    einen einzelnen Wert {"pp":…,"pm":…,"ep":…,"em":…,"znr":…} ohne Zeitangabe (= jetzt).
    Kaputte Einträge werden übersprungen."""
    if "s" not in payload:
        return [(now, payload)]
    out = []
    for row in payload.get("s") or []:
        if not isinstance(row, list) or len(row) != 5 or not all(isinstance(v, int) for v in row):
            continue
        age, pp, pm, ep, em = row
        if not 0 <= age <= 86_400:
            continue
        out.append((now - timedelta(seconds=age), {"pp": pp, "pm": pm, "ep": ep, "em": em, "znr": payload.get("znr")}))
    return out


def insert_measurement(community_id: str, metering_point_id: str, mp_type: str, payload: dict,
                       ts: datetime | None = None) -> None:
    """Schreibt eine Messzeile für EINEN Zählpunkt. Eine ESP-Nachricht liefert immer beide
    Richtungen zusammen (pp/ep = Bezug, pm/em = Einspeisung) -- teilt sie sich ein physischer
    Zähler mit einem Prosumer-Zählpunktpaar (unterschiedliche Zählpunktnummern, gleiche
    Zählernummer), bekommt der Bezugs-Zählpunkt nur pp/ep und der Einspeise-Zählpunkt nur
    pm/em, jeweils mit der anderen Richtung auf 0 -- sonst würde beim Aufsummieren über die
    Zählpunkte eines Mitglieds/der Community jede Seite doppelt gezählt (Patrick, 30.07.2026).
    Ein "prosumer"-Zählpunkt (ein einzelner, offiziell kombinierter Zählpunkt) bekommt weiterhin
    beide Richtungen in einer Zeile.

    Zieht dabei esp_online/esp_last_seen_at UND meter_reachable/meter_last_seen_at auf
    metering_points mit (Patrick, 18.08.2026: Status blinkte zwischen online/offline bzw.
    erreichbar/Fehler, obwohl die Live-Anzeige durchgehend alle 5s neue Werte zeigte) -- bisher
    wurden alle vier Felder AUSSCHLIESSLICH vom separaten, viel selteneren Status-Heartbeat
    (.../status, alle status_sec Sekunden, siehe update_status()) gepflegt. Dessen
    Last-Will-Testament publiziert bei jedem noch so kurzen WLAN-/MQTT-Wackler ein retained
    "offline", das erst mit dem nächsten Heartbeat wieder überschrieben wird -- landet ein
    Seitenaufruf genau in diesem Fenster, zeigt die Plattform trotz durchgehend ankommender
    Live-Messwerte fälschlich "Fehler"/offline an. Eine erfolgreich verarbeitete Live-Messung
    ist mindestens so ein starker Online-Nachweis wie der Heartbeat (kommt alle 5s statt alle
    status_sec Sekunden) und heilt einen solchen Ausrutscher dadurch faktisch sofort wieder aus.

    meter_reachable (P1-Zähler-Erreichbarkeit) zunächst bewusst unberührt gelassen, in der
    ersten Version dieses Fixes (siehe Kommentar-Historie) -- aber derselbe Fehler betrifft
    genauso das Zähler-"Fehler"-Badge in der Mitgliederliste (bool_or(...NOT meter_reachable...)
    in webapp/public/index.php), weil auch meter_reachable bisher NUR vom selben flatterhaften
    Heartbeat gepflegt wurde. Firmware-seitig ist das aber unproblematisch mitzuziehen: die
    Live-Publish-Funktion sendet laut p1-smart-meter.ino NUR als direkte Folge eines gerade
    erfolgreich decodierten P1-Telegramms (lastValidFrameMillis wird unmittelbar davor gesetzt)
    -- eine ankommende Live-Nachricht ist also gleichzeitig der Beweis, dass der Zähler in genau
    diesem Moment erreichbar war. Ein echter, andauernder Zähler-Ausfall (Inselbetrieb/
    Stromausfall beim Mitglied) sendet ohnehin KEINE Live-Nachrichten mehr (die sind ja an einen
    erfolgreichen P1-Read gekoppelt), wird also weiterhin zuverlässig über den nächsten
    Status-Heartbeat mit meter_ok=false erkannt -- der läuft unabhängig vom P1-Read auf eigenem
    Timer weiter, solange der ESP selbst online bleibt."""
    pp = payload.get("pp", 0)
    pm = payload.get("pm", 0)
    ep = payload.get("ep", 0)
    em = payload.get("em", 0)
    if mp_type == "consumer":
        pm, em = 0, 0
    elif mp_type == "producer":
        pp, ep = 0, 0
    # Nicht mehr einzeln schreiben (je Nachricht eine eigene Transaktion), sondern sammeln -- der
    # Puffer schreibt höchstens einmal pro Sekunde alle Zeilen in EINER Transaktion, siehe
    # measurement_buffer.py (16.11.2026).
    measurement_buffer.add(community_id, metering_point_id, pp, pm, ep, em, payload.get("znr"), ts)


def notify_unknown_meter(community_id: str, zaehlernummer: str) -> None:
    """Meldet eine unbekannte Zählernummer als offene Benachrichtigung im Postfach
    (/portal/postfach), damit der Obmann sieht, dass ein Gerät bereits Daten für einen noch
    nicht angelegten Zählpunkt sendet -- typischerweise beim erstmaligen Einrichten eines ESP32,
    bevor der passende Zählpunkt im Portal existiert. Nur EINE offene Meldung je Zählernummer,
    sonst würde jede eingehende Nachricht (alle paar Sekunden) eine neue Zeile erzeugen -- dafür
    beginnt der Text-Wert immer mit "<zaehlernummer>:", darüber wird auf ein bereits offenes
    Duplikat geprüft."""
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT 1 FROM notifications
                WHERE community_id = %s AND typ = 'unbekannter_zaehler' AND status = 'offen'
                  AND text LIKE %s
                """,
                (community_id, f"{zaehlernummer}:%")
            )
            if cur.fetchone():
                return
            cur.execute(
                """
                INSERT INTO notifications (community_id, typ, titel, text)
                VALUES (%s, 'unbekannter_zaehler', %s, %s)
                """,
                (
                    community_id,
                    "Unbekannte Zählernummer gemeldet",
                    f"{zaehlernummer}: Ein Gerät sendet Daten für die Zählernummer {zaehlernummer}, "
                    "die noch keinem Zählpunkt in dieser EEG zugeordnet ist. Bitte unter "
                    "„Mitglieder“ → Zählpunkte die passende Zählernummer eintragen oder die "
                    "Nummer auf dem Gerät korrigieren.",
                )
            )
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        pool.putconn(conn)


def notify_ssid_changed(community_id: str, zaehlernummer: str, old_ssid: str, new_ssid: str) -> None:
    """Meldet einen echten WLAN-Netzwerkwechsel (neue SSID) als offene Benachrichtigung im
    Postfach -- auf Wunsch von Patrick bewusst NUR bei einer geänderten SSID, NICHT bei einer
    reinen IP-Adressänderung (die passiert routinemäßig per DHCP und wäre keine Meldung wert).
    Gleiches Dedup-Muster wie notify_unknown_meter(): nur EINE offene Meldung je Zählernummer,
    sonst würde jeder weitere Heartbeat mit der neuen SSID erneut eine Zeile erzeugen."""
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT 1 FROM notifications
                WHERE community_id = %s AND typ = 'ssid_geaendert' AND status = 'offen'
                  AND text LIKE %s
                """,
                (community_id, f"{zaehlernummer}:%")
            )
            if cur.fetchone():
                return
            cur.execute(
                """
                INSERT INTO notifications (community_id, typ, titel, text)
                VALUES (%s, 'ssid_geaendert', %s, %s)
                """,
                (
                    community_id,
                    "WLAN-Netzwerk gewechselt",
                    f"{zaehlernummer}: Das Gerät für Zählernummer {zaehlernummer} meldet ein neues "
                    f"WLAN-Netzwerk (\"{old_ssid}\" → \"{new_ssid}\"). Falls das nicht beabsichtigt "
                    "war, bitte das Gerät und dessen WLAN-Zugangsdaten prüfen.",
                )
            )
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        pool.putconn(conn)


def on_message(client, userdata, msg: mqtt.MQTTMessage) -> None:
    # Topic: eeg/{community_slug}/meter/{znr}/live ODER eeg/{community_slug}/meter/{znr}/status
    parts = msg.topic.split("/")
    if len(parts) != 5 or parts[0] != "eeg" or parts[2] != "meter" or parts[4] not in ("live", "status"):
        log.warning("Unbekanntes Topic: %s", msg.topic)
        return

    community_slug = parts[1]
    zaehlernummer = parts[3]  # 13-stellige Zählernummer vom ESP32
    kind = parts[4]

    try:
        payload = json.loads(msg.payload.decode())
    except json.JSONDecodeError:
        log.warning("Ungültiges JSON auf Topic %s (%d Byte)", msg.topic, len(msg.payload))  # Inhalt nicht loggen: kann das WLAN-Passwort enthalten
        return

    community_id = get_community_id(community_slug)
    if not community_id:
        log.debug("Unbekannte Community-Slug: %s", community_slug)
        return

    metering_points = get_metering_points(community_id, zaehlernummer)
    if not metering_points:
        log.warning("Unbekannte Zählernummer %s für Community %s — Topic ignoriert", zaehlernummer, community_slug)
        try:
            notify_unknown_meter(community_id, zaehlernummer)
        except Exception as e:
            log.error("Konnte Benachrichtigung für unbekannte Zählernummer nicht schreiben: %s", e)
        return

    # Eine Zählernummer kann zu ZWEI Zählpunkten gehören (Bezug + Einspeisung eines Prosumers,
    # unterschiedliche Zählpunktnummern, ein physischer Zähler/eine ESP-Einheit) -- beide
    # bekommen dieselbe Status-/Messnachricht, siehe get_metering_points() (Patrick, 30.07.2026).
    if kind == "status":
        for mp in metering_points:
            try:
                update_status(community_id, mp["id"], payload, zaehlernummer)
            except Exception as e:
                log.error("DB-Fehler bei %s (Zählpunkt %s): %s", msg.topic, mp["id"], e)
        log.debug("Status aktualisiert: %s → %s (%d Zählpunkt(e))", msg.topic, payload.get("status"), len(metering_points))
        return

    samples = expand_live_payload(payload, datetime.now(timezone.utc))
    for ts, sample in samples:
        # Plausibilitätsprüfung (aus ESP32-Doku: > 100.000 W ist Fehler)
        if sample.get("pp", 0) > 100_000 or sample.get("pm", 0) > 100_000:
            log.warning("Unplausibler Messwert auf %s: %s", msg.topic, sample)
            continue
        for mp in metering_points:
            try:
                insert_measurement(community_id, mp["id"], mp["type"], sample, ts)
            except Exception as e:
                log.error("DB-Fehler bei %s (Zählpunkt %s): %s", msg.topic, mp["id"], e)
    log.debug("Gespeichert: %s → %d Messwert(e) (%d Zählpunkt(e))", msg.topic, len(samples), len(metering_points))


def on_connect(client, userdata, flags, rc, properties=None) -> None:
    global _connected
    if rc == 0:
        _connected = True
        touch_heartbeat()
        log.info("Verbunden mit MQTT-Broker %s:%s", MQTT_HOST, MQTT_PORT)
        client.subscribe("eeg/+/meter/+/live", qos=1)
        client.subscribe("eeg/+/meter/+/status", qos=1)
        log.info("Subscribed auf eeg/+/meter/+/live und eeg/+/meter/+/status")
    else:
        log.error("MQTT-Verbindung fehlgeschlagen, rc=%s", rc)


def on_disconnect(client, userdata, disconnect_flags, rc, properties=None) -> None:
    global _connected
    _connected = False
    if rc != 0:
        log.warning("MQTT-Verbindung unterbrochen (rc=%s), reconnect in 5s...", rc)


def get_all_device_targets() -> list[tuple[str, str, str]]:
    """Alle (Slug, Marktpartner-ID, Zählernummer)-Kombinationen mit bekanntem Zähler, für die
    MQTT-Fernkonfiguration-Broadcast (siehe process_pending_reconfig()). Ein Gerät kann laut
    get_community_id() ENTWEDER mit dem Community-Slug ODER der (kleingeschriebenen)
    Marktpartner-ID als "rc" im Topic konfiguriert sein -- welches davon ein bestimmtes Gerät
    tatsächlich nutzt, weiß die Plattform nicht, deshalb werden beim Publish gleich beide
    Topic-Varianten bedient (siehe process_pending_reconfig()). DISTINCT auf Zählernummer, da
    ein physischer Zähler zu zwei Zählpunkten gehören kann (Bezug+Einspeisung), aber nur EIN
    Kommando-Topic hat."""
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT DISTINCT c.slug, LOWER(c.marktpartner_id), mp.meter_code
                FROM metering_points mp
                JOIN communities c ON c.id = mp.community_id
                WHERE mp.active = true AND mp.meter_code IS NOT NULL AND c.active = true
                """
            )
            return [(row[0], row[1], row[2]) for row in cur.fetchall()]
    finally:
        pool.putconn(conn)


def process_pending_reconfig(client: mqtt.Client) -> None:
    """Holt eine über die Plattform (Platform-Admin -> E-Mail-Einstellungen -> "MQTT-
    Fernkonfiguration (Geräte)") angestoßene Änderung ab und published sie retained an das
    Kommando-Topic jedes bekannten Zählpunkts, siehe migrate_20260829.sql und onMqttMessage()
    im ESP32-Sketch. Wird periodisch aus reconfig_broadcast_loop() aufgerufen -- kein Trigger
    über MQTT selbst nötig, die Webapp hat keinen eigenen MQTT-Client."""
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT device_reconfig_payload, device_reconfig_requested_at, device_reconfig_sent_at
                FROM platform_mqtt_config WHERE id = 1
                """
            )
            row = cur.fetchone()
    finally:
        pool.putconn(conn)

    if not row:
        return
    payload, requested_at, sent_at = row
    if not payload or not requested_at:
        return
    if sent_at and sent_at >= requested_at:
        return  # schon erledigt, nichts Neues seit dem letzten Broadcast

    targets = get_all_device_targets()
    payload_json = json.dumps(payload)
    sent_topics: set[str] = set()
    for slug, mqtt_rc, meter_code in targets:
        for rc in {slug, mqtt_rc}:
            if not rc:
                continue
            topic = f"eeg/{rc}/meter/{meter_code}/cmd"
            if topic in sent_topics:
                continue
            sent_topics.add(topic)
            client.publish(topic, payload_json, qos=1, retain=True)

    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                "UPDATE platform_mqtt_config SET device_reconfig_sent_at = now(), device_reconfig_sent_count = %s WHERE id = 1",
                (len(sent_topics),)
            )
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        pool.putconn(conn)
    log.info("MQTT-Fernkonfiguration an %d Topic(s) gesendet", len(sent_topics))


def reconfig_broadcast_loop(client: mqtt.Client) -> None:
    """Pollt alle 15s, ob eine neue Geräte-Fernkonfiguration ansteht (siehe
    process_pending_reconfig()). Eigener Daemon-Thread, weil client.loop_forever() im
    Hauptthread blockiert -- publish() auf demselben Client-Objekt ist laut paho-mqtt-Doku
    thread-safe."""
    while True:
        try:
            if _connected:
                process_pending_reconfig(client)
        except Exception as e:
            log.error("Fehler bei MQTT-Fernkonfiguration-Broadcast: %s", e)
        time.sleep(15)


# ─────────────────────────────────────────────────────────────────────────────
# Messe-/Präsentations-Demo: simulierte Live-Werte für EEGs mit communities.
# messe_demo_enabled = true (Platform-Admin -> EEG-Einstellungen -> "Simulierte Werte
# anzeigen"). Ursprünglich (02.10.2026, erster Entwurf) ein separat zu startendes
# Kommandozeilen-Skript (scripts/messe_demo_simulator.py) -- Patrick, noch am selben Tag: "Ich
# möchte es nicht in der Kommandozeile laufen lassen und mit Strg+C irgendwie bearbeiten, weil
# der Terminal dann schließt [...] Bitte lass es im Hintergrund laufen [...] einen kleinen
# Schalter [...] unter den Einstellungen". Läuft deshalb jetzt als Daemon-Thread genau hier, im
# ohnehin dauerhaft laufenden mqtt-subscriber-Container -- kein separater Prozess, kein Start/
# Stopp von Hand, übersteht Reboots/Absturz wie jeder andere Thread dieses Containers.
#
# Jede EEG mit aktivem Schalter bekommt automatisch (und idempotent -- beim nächsten Tick einer
# bereits vollständig angelegten EEG passiert nichts) -- 20 fiktive Zählpunkte (8 Einspeiser, 12
# Verbraucher) unter einem eigenen, is_demo=true-Mitglied -- is_demo schließt sie wie die
# bestehenden Demo-Login-Identitäten automatisch von JEDEM echten Abrechnungslauf aus
# (Billing::generateDrafts() filtert m.is_demo = false), Patrick: "Bitte haben diese Werte keine
# Auswirkung auf Abrechnungen oder irgendetwas, weil dieses wirklich nur für die User ist."
#
# Tagesprofil ECHTZEIT (Patrick, 02.10.2026, zweite Nachbesserung: "Was hast du da gemeint mit
# 24 Stunden sind eigentlich nur 20 echte Minuten? Das möchte ich nicht haben. Es soll schon
# sein, dass der ganze Verlauf richtig funktioniert.") -- anders als der ursprüngliche
# Messe-Entwurf (dort bewusst auf 20 echte Minuten gerafft, weil für eine einzelne
# Stand-Vorführung gedacht) läuft die simulierte Stunde hier 1:1 mit der echten Uhrzeit, weil
# der Schalter jetzt wochenlang durchlaufen soll, bis echte Mitglieder eigene Ausleseeinheiten
# haben: Einspeiser liefern 0 W vor 06:00/nach 20:00 mit Sinuskurve und Höchstwert um 13:00,
# Verbraucher haben nachts eine Kühlschrank-/Standby-Grundlast (nie 0) mit Buckeln morgens,
# mittags und (am stärksten) abends -- siehe messe_producer_envelope()/messe_consumer_envelope().
# Einspeiser: Nennleistung der simulierten PV-Anlage in W (bei 1000 W/m² Einstrahlung).
MESSE_PRODUCER_BASELINES_W = [600, 900, 1200, 1500, 1800, 2200, 2600, 3000]
MESSE_CONSUMER_BASELINES_W = [80, 120, 150, 200, 250, 300, 350, 450, 550, 700, 900, 1200]
MESSE_DEMO_EMAIL = "messe-demo@stromfueralle.local"
MESSE_SUNRISE_H = 6.0
MESSE_SUNSET_H = 20.0
DEMO_TICK_INTERVAL_S = 5
# Vorfall 05.10.2026 (Patrick: "ich habe gerade 1.500 W Einspeisung [...] das kann nicht sein,
# wenn [...] nur von 6 bis 22 Uhr eingespeist wird"): time.localtime() liest die Zeitzone DES
# CONTAINERS, nicht die des Raspberry-Pi-Hosts -- das Basis-Image python:3.12-slim hat kein
# System-tzdata installiert und kein TZ gesetzt, time.localtime() fiel deshalb stillschweigend
# auf UTC zurück. Die simulierten Sonnenauf-/-untergangszeiten lagen dadurch 1-2h (je nach
# Sommer-/Winterzeit) neben der tatsächlichen österreichischen Uhrzeit -- z.B. "19:30 Uhr UTC"
# (noch Tageslicht laut Code) während es in Österreich bereits 21:30 Uhr (CEST, UTC+2) und
# damit nach dem simulierten Sonnenuntergang war. Fix: explizit über zoneinfo in die richtige
# Zeitzone umrechnen statt sich auf die (falsch konfigurierte) System-Zeitzone zu verlassen --
# das `tzdata`-Pip-Paket (siehe requirements.txt) macht das unabhängig vom Basis-Image sicher.
AUSTRIA_TZ = ZoneInfo("Europe/Vienna")
# Zustand je simuliertem Zählpunkt (aktuelle Leistung + Zählerstand), über Ticks hinweg erhalten
# -- Key "<community_id>:<meter_code>". Rein In-Memory, geht bei einem Container-Neustart
# verloren und beginnt dann einfach wieder sauber am jeweiligen Tagesprofil-Zielwert.
_messe_meter_state: dict[str, dict] = {}


def messe_meter_defs() -> list[tuple[str, str, float]]:
    """[(art, zählernummer, baseline_w), ...] -- 8 Einspeiser + 12 Verbraucher, Baseline bewusst
    breit gestreut ("ein paar höhere, ein paar niedrigere", Patrick 02.10.2026)."""
    defs = []
    for i, baseline in enumerate(MESSE_PRODUCER_BASELINES_W, start=1):
        defs.append(("producer", f"90000001{i:02d}", float(baseline)))
    for i, baseline in enumerate(MESSE_CONSUMER_BASELINES_W, start=1):
        defs.append(("consumer", f"90000002{i:02d}", float(baseline)))
    return defs


def messe_producer_envelope(hour: float) -> float:
    """Altes, festes Tagesprofil (06-20 Uhr Sinus) -- nur noch Notnagel für Tests; die Simulation
    nutzt seit 08.11.2026 pv_irradiance_w_m2() (echter Sonnenstand + echtes Wetter)."""
    if hour <= MESSE_SUNRISE_H or hour >= MESSE_SUNSET_H:
        return 0.0
    x = math.pi * (hour - MESSE_SUNRISE_H) / (MESSE_SUNSET_H - MESSE_SUNRISE_H)
    return math.sin(x)


# ─── Echtes Wetter für die simulierte PV-Einspeisung (Patrick, 08.11.2026) ─────────────────────
# "Jetzt haben wir ja schon Herbst [...] die 11.000 oder 12.000 passen gerade nicht so dazu [...]
# mit der aktuellen Wetterlage abgleichen [...] mit Uhrzeit ein bisschen genauer [...] weil wir
# jetzt voll Nebel haben." Bisher lieferten die Einspeiser jeden Tag 06-20 Uhr eine Sinuskurve
# mit Höchstwert um 13 Uhr -- auch im November bei Nebel bis zu ~12 kW.
#
# Jetzt: aktuelle Einstrahlung auf eine nach Süden geneigte Fläche (global_tilted_irradiance) vom
# kostenlosen Wetterdienst Open-Meteo (kein API-Schlüssel, alle 10 min abgefragt, Werte im
# 15-Minuten-Raster). Leistung je Anlage = Nennleistung × Einstrahlung/1000 × Systemwirkungsgrad.
# Bei gemeldetem Nebel (WMO-Code 45/48) zusätzlich gedrosselt, weil die Wettermodelle
# Talnebel/Hochnebel im Klagenfurter Becken oft unterschätzen. Sonnenauf-/-untergang ergeben
# sich aus dem echten Sonnenstand (sun_elevation_deg()) statt fixer 06/20 Uhr.
# Ist der Wetterdienst nicht erreichbar: Schätzung für wolkenlosen Himmel aus dem Sonnenstand,
# gedämpft auf die Hälfte (lieber zu wenig als die alte Sommerkurve), Warnung im Log.
# Standort: MESSE_DEMO_LAT/MESSE_DEMO_LON (docker-compose/.env), Standard Feldkirchen in Kärnten.
WEATHER_URL = "https://api.open-meteo.com/v1/forecast"
WEATHER_REFRESH_S = 600
WEATHER_MAX_AGE_S = 3 * 3600        # ältere Wetterdaten nicht mehr verwenden
WEATHER_FOG_CODES = (45, 48)        # WMO: Nebel, Nebel mit Reifansatz
WEATHER_FOG_FACTOR = 0.3
PV_TILT_DEG = 30
PV_AZIMUTH_DEG = 0                  # Open-Meteo: 0 = Süden
PV_SYSTEM_EFFICIENCY = 0.85         # Wechselrichter, Leitungen, Temperatur, Verschmutzung
FALLBACK_CLEAR_SKY_FACTOR = 0.5


def _env_float(name: str, default: float) -> float:
    try:
        return float(os.environ.get(name, "") or default)
    except ValueError:
        return default


MESSE_DEMO_LAT = _env_float("MESSE_DEMO_LAT", 46.7228)
MESSE_DEMO_LON = _env_float("MESSE_DEMO_LON", 14.0949)

_weather: dict = {"fetched_at": 0.0, "data_at": 0.0, "gti": None, "code": None, "warned_at": 0.0}


def sun_elevation_deg(when_utc: datetime, lat: float, lon: float) -> float:
    """Sonnenhöhe über dem Horizont in Grad (NOAA-Näherung, auf ~0,5° genau -- reicht für
    Sonnenauf-/-untergang und den Tagesverlauf)."""
    doy = when_utc.timetuple().tm_yday
    hour = when_utc.hour + when_utc.minute / 60 + when_utc.second / 3600
    g = 2 * math.pi / 365 * (doy - 1 + (hour - 12) / 24)
    eqtime = 229.18 * (0.000075 + 0.001868 * math.cos(g) - 0.032077 * math.sin(g)
                       - 0.014615 * math.cos(2 * g) - 0.040849 * math.sin(2 * g))
    decl = (0.006918 - 0.399912 * math.cos(g) + 0.070257 * math.sin(g) - 0.006758 * math.cos(2 * g)
            + 0.000907 * math.sin(2 * g) - 0.002697 * math.cos(3 * g) + 0.00148 * math.sin(3 * g))
    true_solar_min = hour * 60 + eqtime + 4 * lon
    ha = math.radians(true_solar_min / 4 - 180)
    la = math.radians(lat)
    cos_zen = math.sin(la) * math.sin(decl) + math.cos(la) * math.cos(decl) * math.cos(ha)
    return 90 - math.degrees(math.acos(max(-1.0, min(1.0, cos_zen))))


def clear_sky_ghi_w_m2(elevation_deg: float) -> float:
    """Globalstrahlung bei wolkenlosem Himmel (Haurwitz-Modell)."""
    if elevation_deg <= 0:
        return 0.0
    cz = math.sin(math.radians(elevation_deg))
    return 1098 * cz * math.exp(-0.057 / cz)


def fetch_weather(lat: float, lon: float) -> tuple[float | None, int | None, float]:
    """Aktuelle Einstrahlung auf die geneigte PV-Fläche (W/m²), WMO-Wettercode und Zeitpunkt
    der Messung (Unix-Zeit) von Open-Meteo. Wirft bei Netzwerk-/Formatfehlern."""
    query = urllib.parse.urlencode({
        "latitude": f"{lat:.4f}", "longitude": f"{lon:.4f}",
        "current": "global_tilted_irradiance,shortwave_radiation,weather_code",
        "tilt": PV_TILT_DEG, "azimuth": PV_AZIMUTH_DEG, "timezone": "UTC",
    })
    req = urllib.request.Request(f"{WEATHER_URL}?{query}", headers={"User-Agent": "eeg-platform-messe-demo/1.0"})
    with urllib.request.urlopen(req, timeout=5) as resp:
        data = json.loads(resp.read().decode("utf-8"))
    cur = data["current"]
    gti = cur.get("global_tilted_irradiance")
    if gti is None:
        gti = cur.get("shortwave_radiation")
    code = cur.get("weather_code")
    data_at = datetime.fromisoformat(cur["time"]).replace(tzinfo=timezone.utc).timestamp()
    return (float(gti) if gti is not None else None, int(code) if code is not None else None, data_at)


def refresh_weather_if_due(now_ts: float) -> None:
    if now_ts - _weather["fetched_at"] < WEATHER_REFRESH_S:
        return
    _weather["fetched_at"] = now_ts  # auch bei Fehler erst in 10 min erneut versuchen
    try:
        gti, code, data_at = fetch_weather(MESSE_DEMO_LAT, MESSE_DEMO_LON)
        _weather.update(gti=gti, code=code, data_at=data_at)
        log.info("Messe-Demo: Wetter aktualisiert -- Einstrahlung %s W/m², Wettercode %s", gti, code)
    except Exception as e:
        log.warning("Messe-Demo: Wetterdaten nicht abrufbar (%s) -- nutze Sonnenstand-Schätzung", e)


def pv_irradiance_w_m2(now_utc: datetime) -> float:
    """Einstrahlung, mit der die simulierten PV-Anlagen gerade rechnen (W/m²). Nachts immer 0."""
    elevation = sun_elevation_deg(now_utc, MESSE_DEMO_LAT, MESSE_DEMO_LON)
    if elevation <= 0:
        return 0.0
    now_ts = now_utc.timestamp()
    if _weather["gti"] is not None and now_ts - _weather["data_at"] <= WEATHER_MAX_AGE_S:
        irradiance = _weather["gti"]
        if _weather["code"] in WEATHER_FOG_CODES:
            irradiance *= WEATHER_FOG_FACTOR
        return max(0.0, irradiance)
    if now_ts - _weather["warned_at"] > 3600:
        _weather["warned_at"] = now_ts
        log.warning("Messe-Demo: keine aktuellen Wetterdaten -- PV-Werte aus Sonnenstand geschätzt")
    return clear_sky_ghi_w_m2(elevation) * FALLBACK_CLEAR_SKY_FACTOR


def messe_consumer_envelope(hour: float) -> float:
    def bump(center: float, width: float, amp: float) -> float:
        return amp * math.exp(-((hour - center) ** 2) / (2 * width ** 2))
    return 0.35 + bump(7.5, 1.3, 0.25) + bump(12.5, 1.6, 0.30) + bump(19.0, 2.0, 0.55)


def ensure_messe_demo_meters(conn, community_id: str) -> None:
    """Legt bei Bedarf das Demo-Mitglied + die 20 fiktiven Zählpunkte für eine EEG an -- idempotent,
    sicher bei jedem Tick erneut aufrufbar (prüft vor jedem Insert per SELECT)."""
    with conn.cursor() as cur:
        cur.execute(
            "SELECT id FROM members WHERE community_id = %s AND email = %s",
            (community_id, MESSE_DEMO_EMAIL)
        )
        row = cur.fetchone()
        if row:
            member_id = row[0]
        else:
            cur.execute(
                """INSERT INTO members
                       (community_id, first_name, last_name, address, zip, city, email,
                        member_since, status, is_demo)
                   VALUES (%s, 'Simulierte', 'Werte', 'Messeplatz 1', '9020', 'Klagenfurt', %s,
                           CURRENT_DATE, 'active', true)
                   RETURNING id""",
                (community_id, MESSE_DEMO_EMAIL)
            )
            member_id = cur.fetchone()[0]
            log.info("Messe-Demo: Mitglied für Community %s angelegt", community_id)

        for kind, meter_code, _baseline in messe_meter_defs():
            cur.execute(
                "SELECT 1 FROM metering_points WHERE community_id = %s AND meter_code = %s",
                (community_id, meter_code)
            )
            if cur.fetchone():
                continue
            suffix = meter_code[-2:]
            zp = f"DEMO-MESSE-{'EINSPEISER' if kind == 'producer' else 'VERBRAUCHER'}-{suffix}"
            cur.execute(
                """INSERT INTO metering_points
                       (community_id, member_id, zaehlpunkt_nr, meter_code, type, active, registered_at)
                   VALUES (%s, %s, %s, %s, %s, true, CURRENT_DATE)""",
                (community_id, member_id, zp, meter_code, kind)
            )
    conn.commit()


def demo_simulation_tick(client: mqtt.Client) -> None:
    pool = get_db_pool()
    conn = pool.getconn()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT id, slug, marktpartner_id FROM communities WHERE messe_demo_enabled = true")
            enabled = cur.fetchall()

        now_utc = datetime.now(timezone.utc)
        now = now_utc.astimezone(AUSTRIA_TZ)
        sim_hour = now.hour + now.minute / 60 + now.second / 3600
        if enabled:
            refresh_weather_if_due(now_utc.timestamp())
        pv_factor = pv_irradiance_w_m2(now_utc) / 1000 * PV_SYSTEM_EFFICIENCY

        for community_id, slug, marktpartner_id in enabled:
            rc = (marktpartner_id or slug or "").strip().lower()
            if not rc:
                log.warning("Messe-Demo: Community %s hat weder Marktpartner-ID noch Slug -- übersprungen", community_id)
                continue
            try:
                ensure_messe_demo_meters(conn, community_id)
            except Exception as e:
                log.error("Messe-Demo: Zählpunkte für Community %s konnten nicht angelegt werden: %s", community_id, e)
                conn.rollback()
                continue

            for kind, meter_code, baseline_w in messe_meter_defs():
                key = f"{community_id}:{meter_code}"
                state = _messe_meter_state.setdefault(key, {"current_w": 0.0, "energy_wh": random.randint(500_000, 5_000_000)})

                envelope = pv_factor if kind == "producer" else messe_consumer_envelope(sim_hour)
                target = baseline_w * envelope
                if kind == "producer" and target < 1:
                    # Nacht/kein Licht: sauber auf 0 auslaufen, ohne Rauschen (sonst stünden
                    # nachts ein paar Watt "Einspeisung" da).
                    state["current_w"] *= 0.5
                    if state["current_w"] < 1:
                        state["current_w"] = 0.0
                else:
                    noise = random.gauss(0, max(target, baseline_w * 0.05) * 0.08)
                    state["current_w"] = max(0.0, state["current_w"] + (target - state["current_w"]) * 0.3 + noise)

                w = round(state["current_w"])
                state["energy_wh"] += round(w * DEMO_TICK_INTERVAL_S / 3600)

                payload = {
                    "pp": w if kind == "consumer" else 0,
                    "pm": w if kind == "producer" else 0,
                    "ep": state["energy_wh"] if kind != "producer" else 0,
                    "em": state["energy_wh"] if kind == "producer" else 0,
                    "znr": meter_code,
                }
                client.publish(f"eeg/{rc}/meter/{meter_code}/live", json.dumps(payload), qos=0)
    finally:
        pool.putconn(conn)


def demo_simulation_loop(client: mqtt.Client) -> None:
    """Eigener Daemon-Thread, alle 5s (wie eine echte Firmware) -- publiziert simulierte
    Live-Werte für jede EEG mit messe_demo_enabled=true, siehe Kommentarblock oben."""
    while True:
        try:
            if _connected:
                demo_simulation_tick(client)
        except Exception as e:
            log.error("Fehler bei Messe-Demo-Simulation: %s", e)
        time.sleep(DEMO_TICK_INTERVAL_S)


# Wie oft die Live-Kennzahlen jeder EEG neu berechnet werden (siehe refresh_live_stats_for_community()).
# Patrick, 09.10.2026: "Da bitte die Echtzeitdaten schon auch alle 5 Sekunden aktualisieren
# lassen. Oder von mir aus lassen wir das alle 10 Sekunden, aber die 15 sind ein bisschen zu
# viel [...] 6 Zyklen in 1 Minute, sodass die Werte wohl auch Echtzeitdaten heißen können."
LIVE_STATS_INTERVAL_S = 10


def refresh_live_stats_for_community(conn, community_id: str) -> None:
    """Berechnet bezug_w/einsp_w/today_wh/autarkie_pct/active_meters/total_meters für EINE EEG
    neu und schreibt sie in community_live_stats (eine Zeile je EEG, per UPSERT aktuell
    gehalten) -- dieselbe Aggregation, die bis 09.10.2026 bei JEDEM einzelnen Aufruf von
    /api/live/:slug live über esp_measurements lief (webapp/public/index.php). Patrick,
    09.10.2026: "Die Autarkie kann immer vorberechnet werden und beim Aufruf nur aus einem
    gespeicherten Wert herausgelesen werden [...] Das kann nicht sein, dass es wieder fast 5
    Sekunden dauert." Läuft hier im Hintergrund (live_stats_loop(), alle ~15s für jede EEG),
    die Webapp liest nur noch die fertige Zeile.

    Schreibt zusätzlich den aktuellen Minuten-Bucket in community_power_minutely fort (siehe
    dortigen Migrationskommentar) -- die Grundlage für den "Verlauf letzte 2 Stunden"-Chart der
    Live-Anzeige, ohne dass die Webapp dafür esp_measurements selbst abfragen muss.
    """
    with conn.cursor() as cur:
        # mp.type-Filter (Patrick, 01.11.2026, am Beispiel seines Vaters -- reiner Einspeiser,
        # kein Bezugsvertrag mit der EEG, bezieht seinen Strom ganz normal direkt von der
        # Kelag): ein bidirektionaler Smart-Meter misst an einem reinen Einspeise-Zählpunkt
        # (type = 'producer') trotzdem echte power_bezug_w-Werte, sobald das Haus mehr
        # verbraucht als die PV gerade liefert -- das ist privater Bezug von dessen eigenem
        # Energieversorger, NIE über die Energiegemeinschaft. Ohne diesen Filter floss dieser
        # Bezug hier in JEDE Community-weite Live-Summe ein (dies ist der Pfad, der fast immer
        # tatsächlich gelesen wird, siehe community_live_stats) und suggerierte fälschlich, er
        # würde über die EEG laufen. Exakt dieselbe Unterscheidung wie in
        # Billing::generateDrafts() (type IN ('consumer','prosumer') für Bezug, IN ('producer',
        # 'prosumer') für Einspeisung) -- die Abrechnung selbst war von diesem Bug nie betroffen.
        cur.execute(
            """
            SELECT
                COALESCE(SUM(CASE WHEN mp_type IN ('consumer','prosumer') THEN power_bezug_w ELSE 0 END), 0)       AS total_bezug_w,
                COALESCE(SUM(CASE WHEN mp_type IN ('producer','prosumer') THEN power_einspeisung_w ELSE 0 END), 0) AS total_einspeisung_w,
                COUNT(*)                                AS active_meters
            FROM (
                SELECT DISTINCT ON (em.metering_point_id) em.power_bezug_w, em.power_einspeisung_w, mp.type AS mp_type
                FROM esp_measurements em
                JOIN metering_points mp ON mp.id = em.metering_point_id AND mp.mirror_source_metering_point_id IS NULL
                WHERE em.community_id = %s AND em.time >= now() - INTERVAL '2 minutes'
                ORDER BY em.metering_point_id, em.time DESC
            ) latest
            """,
            (community_id,),
        )
        total_bezug_w, total_einspeisung_w, active_meters = cur.fetchone()

        # Zeitgrenzen wie im ursprünglichen PHP-Fix (Vorfall "5-10 Sekunden", 06.10.2026) --
        # großzügig genug, um in jedem realistischen Fall dasselbe Ergebnis wie ein unbeschränkter
        # Scan zu liefern, aktiviert aber TimescaleDBs Chunk Exclusion.
        cur.execute(
            """
            WITH jetzt AS (
                SELECT DISTINCT ON (em.metering_point_id) em.metering_point_id, em.energy_einspeisung_wh AS jetzt_wh
                FROM esp_measurements em
                JOIN metering_points mp ON mp.id = em.metering_point_id AND mp.mirror_source_metering_point_id IS NULL
                WHERE em.community_id = %s AND em.time >= now() - INTERVAL '2 days'
                ORDER BY em.metering_point_id, em.time DESC
            ),
            basis AS (
                SELECT DISTINCT ON (em.metering_point_id) em.metering_point_id, em.energy_einspeisung_wh AS basis_wh
                FROM esp_measurements em
                JOIN metering_points mp ON mp.id = em.metering_point_id AND mp.mirror_source_metering_point_id IS NULL
                WHERE em.community_id = %s AND em.time < CURRENT_DATE AND em.time >= CURRENT_DATE - INTERVAL '3 days'
                ORDER BY em.metering_point_id, em.time DESC
            )
            SELECT COALESCE(SUM(GREATEST(j.jetzt_wh - COALESCE(b.basis_wh, j.jetzt_wh), 0)), 0) AS today_wh
            FROM jetzt j LEFT JOIN basis b ON b.metering_point_id = j.metering_point_id
            """,
            (community_id, community_id),
        )
        (today_wh,) = cur.fetchone()

        cur.execute(
            """
            SELECT COUNT(*) FROM metering_points
            WHERE community_id = %s AND active = true AND meter_code IS NOT NULL AND esp_last_seen_at IS NOT NULL
              AND mirror_source_metering_point_id IS NULL
            """,
            (community_id,),
        )
        (total_meters,) = cur.fetchone()

        bezug_w = int(total_bezug_w or 0)
        einspeisung_w = int(total_einspeisung_w or 0)
        autarkie_pct = min(100, round(einspeisung_w / bezug_w * 100)) if bezug_w > 0 else 0

        cur.execute(
            """
            INSERT INTO community_live_stats
                (community_id, bezug_w, einspeisung_w, today_wh, autarkie_pct, active_meters, total_meters, updated_at)
            VALUES (%s, %s, %s, %s, %s, %s, %s, now())
            ON CONFLICT (community_id) DO UPDATE SET
                bezug_w = EXCLUDED.bezug_w,
                einspeisung_w = EXCLUDED.einspeisung_w,
                today_wh = EXCLUDED.today_wh,
                autarkie_pct = EXCLUDED.autarkie_pct,
                active_meters = EXCLUDED.active_meters,
                total_meters = EXCLUDED.total_meters,
                updated_at = now()
            """,
            (community_id, bezug_w, einspeisung_w, today_wh, autarkie_pct, int(active_meters or 0), int(total_meters or 0)),
        )

        # Minutenwert (Patrick, 09.10.2026: "ob wir da eh alle Minuten vielleicht einen Wert
        # nehmen [...] dann sind das eh nicht so viele [...] das geht") -- der aktuelle Bucket
        # wird bei jedem Durchlauf überschrieben (upsert), enthält also immer den zuletzt
        # berechneten Wert dieser Minute (kein echter Durchschnitt) -- für die grobe
        # Verlaufsanzeige ausreichend, Patricks eigener Vorschlag.
        cur.execute(
            """
            INSERT INTO community_power_minutely (community_id, bucket, bezug_w, einspeisung_w)
            VALUES (%s, date_trunc('minute', now()), %s, %s)
            ON CONFLICT (community_id, bucket) DO UPDATE SET
                bezug_w = EXCLUDED.bezug_w,
                einspeisung_w = EXCLUDED.einspeisung_w
            """,
            (community_id, bezug_w, einspeisung_w),
        )
        cur.execute(
            "DELETE FROM community_power_minutely WHERE community_id = %s AND bucket < now() - INTERVAL '3 hours'",
            (community_id,),
        )
    conn.commit()


def live_stats_loop() -> None:
    """Eigener Daemon-Thread: läuft unabhängig von der MQTT-Verbindung (reine DB-Arbeit) und
    berechnet die Live-Kennzahlen jeder aktiven EEG alle LIVE_STATS_INTERVAL_S Sekunden neu
    (siehe refresh_live_stats_for_community())."""
    while True:
        try:
            pool = get_db_pool()
            conn = pool.getconn()
            try:
                with conn.cursor() as cur:
                    cur.execute("SELECT id FROM communities WHERE active = true")
                    community_ids = [str(row[0]) for row in cur.fetchall()]
                for community_id in community_ids:
                    try:
                        refresh_live_stats_for_community(conn, community_id)
                    except Exception as e:
                        conn.rollback()
                        log.error("Live-Stats-Berechnung fehlgeschlagen für Community %s: %s", community_id, e)
            finally:
                pool.putconn(conn)
        except Exception as e:
            log.error("Fehler im Live-Stats-Thread: %s", e)
        time.sleep(LIVE_STATS_INTERVAL_S)


ROLLUP_INTERVAL_S = 600


def rollup_loop() -> None:
    """Fasst fertige 15-Minuten-Fenster der Livewerte in esp_15min zusammen (siehe
    measurement_buffer.rollup_esp_15min()). Holt bei der ersten Ausführung die ganze Vorgeschichte
    tageweise nach, danach alle 10 Minuten die neu fertigen Fenster."""
    time.sleep(30)  # erst den Start abwarten
    while True:
        try:
            pool = get_db_pool()
            conn = pool.getconn()
            try:
                busy = rollup_esp_15min(conn)
            finally:
                pool.putconn(conn)
            if busy:
                time.sleep(1)       # es gibt noch Rückstand: gleich weitermachen
                continue
        except Exception as e:
            log.error("Zusammenfassung der Livewerte fehlgeschlagen: %s", e)
        time.sleep(ROLLUP_INTERVAL_S)


def shutdown(signum, frame) -> None:
    """SIGTERM (docker stop): gesammelte Messwerte noch schreiben, dann beenden."""
    log.info("Beende -- schreibe gesammelte Messwerte (%d)", measurement_buffer.pending())
    measurement_buffer.stop()
    raise SystemExit(0)


def main() -> None:
    # Warten bis DB bereit ist
    for attempt in range(30):
        try:
            get_db_pool()
            log.info("DB-Verbindung OK")
            break
        except Exception as e:
            log.warning("DB noch nicht bereit (%s), warte... (%d/30)", e, attempt + 1)
            time.sleep(5)
    else:
        log.error("DB nicht erreichbar nach 30 Versuchen — Exit")
        raise SystemExit(1)

    client = mqtt.Client(
        mqtt.CallbackAPIVersion.VERSION2,
        client_id="eeg-mqtt-subscriber"
    )
    if MQTT_USER:
        client.username_pw_set(MQTT_USER, MQTT_PASSWORD)
    client.on_connect = on_connect
    client.on_disconnect = on_disconnect
    client.on_message = on_message

    client.reconnect_delay_set(min_delay=1, max_delay=30)

    # Heartbeat-Thread starten (Daemon -> endet mit dem Prozess).
    threading.Thread(target=heartbeat_loop, daemon=True).start()
    # MQTT-Fernkonfiguration-Broadcast-Thread starten (siehe reconfig_broadcast_loop()).
    threading.Thread(target=reconfig_broadcast_loop, args=(client,), daemon=True).start()
    # Messe-/Präsentations-Demo-Simulation starten (siehe demo_simulation_loop()).
    threading.Thread(target=demo_simulation_loop, args=(client,), daemon=True).start()
    # Live-Kennzahlen-Vorberechnung starten (siehe live_stats_loop()).
    threading.Thread(target=live_stats_loop, daemon=True).start()
    # Messwerte gesammelt schreiben + 15-Minuten-Zusammenfassung (siehe measurement_buffer.py).
    threading.Thread(target=measurement_buffer.run, daemon=True).start()
    threading.Thread(target=rollup_loop, daemon=True).start()
    signal.signal(signal.SIGTERM, shutdown)

    while True:
        try:
            client.connect(MQTT_HOST, MQTT_PORT, keepalive=60)
            client.loop_forever()
        except Exception as e:
            log.error("MQTT-Fehler: %s — reconnect in 10s", e)
            time.sleep(10)


if __name__ == "__main__":
    main()
