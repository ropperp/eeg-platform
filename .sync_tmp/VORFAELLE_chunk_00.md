# Vorfälle & Lösungen

Historisches Vorfallstagebuch der EEG-Plattform: jedes Symptom, die gefundene Ursache und der
angewendete Fix, chronologisch/thematisch wie ursprünglich in `CLAUDE.md` entstanden (am
02.10.2026 ausgelagert, weil die Datei auf über 2000 Zeilen angewachsen und dadurch unübersichtlich
geworden war). `CLAUDE.md` bleibt die kompakte Architektur-Referenz für einen neuen Chat-Kontext
und verweist am Anfang des entsprechenden Abschnitts auf diese Datei.

**Bei einem neuen, noch unklaren Symptom IMMER zuerst hier nachsehen** -- viele Fehlerbilder
(404 trotz laufender App, Login bricht plötzlich ab, EDA-Import schlägt fehl, Logo wird nicht
angezeigt, ...) sind schon einmal aufgetreten und hier mit Ursache und Fix dokumentiert.

## Bekannte Probleme & Lösungen

### PHP2Shell: kritische, aktiv ausgenutzte PHP-Kernlücke (CVE-2026-109618/-109619, 21.10.2026)
**Status: BEHOBEN (21.10.2026, selber Tag).** Eine unauthentifizierte Remote-Code-Execution-Lücke
in PHPs eigenem `multipart/form-data`-Parser (auslösbar über `session.upload_progress` bei JEDEM
Datei-Upload-Endpunkt, CVSS 9.2) wurde am 21.10.2026 vorzeitig geleakt und öffentlicher
Exploit-Code kursierte bereits -- mehrere Universitäten (u. a. Uni Wien, Heidelberg, Freiburg,
Bochum) haben deshalb vorsorglich ihre Webseiten abgeschaltet. Der echte Fix ist ausschließlich
ein PHP-Upgrade (8.2.35/8.3.36/8.4.27/8.5.12, veröffentlicht 21.10.2026, 14:00 UTC) -- **das
offizielle Docker-Image `php:8.2-fpm-alpine` (unser Basis-Image, siehe `webapp/Dockerfile`)
lieferte selbst nach frisch gezogenem Image (`docker compose build --pull --no-cache webapp`)
zunächst noch PHP 8.2.34 aus**, Docker Hub hatte die gepatchte Alpine-Variante zu diesem
Zeitpunkt noch nicht veröffentlicht -- erst ca. 3 Stunden später (neuer Image-Digest ab
17:19 UTC) stand 8.2.35 zur Verfügung, per erneutem `docker compose build --pull --no-cache
webapp` nachgezogen und verifiziert (`docker compose exec webapp php -v` → `PHP 8.2.35`).
Merksatz, der aus diesem Vorfall folgt: ein schwimmender Tag wie `php:8.2-fpm-alpine` schützt
NICHT automatisch vor einer frisch veröffentlichten Lücke, solange der Image-Maintainer selbst
noch nicht nachgezogen hat -- `php -v` nach jedem sicherheitsrelevanten Rebuild explizit
gegenprüfen, nicht blind auf "neu gebaut = neue Version" vertrauen.

**Interims-Workaround (21.10.2026, einige Stunden aktiv, `webapp/docker/php.ini`, nach dem
echten Fix wieder entfernt):** `session.upload_progress.enabled = Off` deaktivierte das
verwundbare Feature komplett -- laut PHP-Kernteam (Gina Peter Banyard) KEIN vollständiger Ersatz
für das Upgrade, schloss aber den Haupt-Angriffsweg für die Zeit bis zum echten Fix. Bewusst als
statischer php.ini-Wert (lädt beim FPM-Worker-Start, vor jeder Anfrage) gesetzt statt per
`ini_set()`/`.user.ini` -- beide greifen laut Advisory zu spät, weil die verwundbare Stelle schon
vor der eigentlichen Anwendung ausgeführt wird. Kein eigener App-Code nutzte
`session.upload_progress`/`PHP_SESSION_UPLOAD_PROGRESS` (geprüft), daher keine Nebenwirkung auf
Datei-Uploads während der Übergangszeit.

**Wie das Nachziehen des Fixes überwacht wurde:** ein Scheduled Task hat alle 4 Stunden den
Docker-Hub-API-Endpunkt `https://hub.docker.com/v2/repositories/library/php/tags/8.2-fpm-alpine`
abgefragt (Felder `digest`/`last_updated`) und bei einer Änderung automatisch benachrichtigt --
kein `docker pull`/Registry-Auth nötig, funktioniert auch ohne lokalen Docker-Daemon und umgeht
das übliche Docker-Hub-Rate-Limit für anonyme Pulls.

> **Pfad-/Mount-Übersicht:** Welches Host-Verzeichnis in welchen Container gehängt wird, steht
> vollständig in `docs/INFRASTRUKTUR_PFADE.md` (mit Diagramm). Bei DB-/Daten-„weg"-Symptomen
> IMMER zuerst dort nachsehen.

### Datenbank wirkt plötzlich leer / „relation does not exist" nach Container-Neustart
Symptom: Login/Abrechnung brechen ab, `\dt` zeigt kaum Tabellen, obwohl vorher Daten da waren —
oft nach `docker compose up -d`/Reboot/Image-Update. **Ursache (Vorfall 23.07.2026):** Das
`timescale/timescaledb-ha`-Image legt sein Datenverzeichnis unter **`/home/postgres/pgdata/data`**
ab, **nicht** `/var/lib/postgresql/data`. Der Mount stand aber auf `/var/lib/postgresql/data` →
PostgreSQL schrieb in flüchtigen Container-Speicher, der beim nächsten Container-Neubau weg war.
Die echten Daten lagen unangetastet auf der Platte, nur nicht gemountet. **Behoben** durch
korrekten Mount (`/opt/eeg/timescaledb:/home/postgres/pgdata`) + Image-Pin auf feste Digest in
`docker-compose.yml`. Diagnose/Details: `docs/INFRASTRUKTUR_PFADE.md`. Merksatz: **nie den
`:pg16`-Tag unbewusst neu ziehen**, PGDATA prüfen mit
`docker compose exec timescaledb bash -lc 'echo $PGDATA'`.

### Traefik: "client version 1.24 is too old"
Docker Engine 29.x unterstützt nur API ≥ 1.40. Traefik:latest behebt das, zusätzlich ist `DOCKER_API_VERSION=1.40` in der compose-Datei gesetzt.

### MQTT-Broker von außerhalb des lokalen Netzes erreichen (für Mitglieder-ESP32s zuhause)
**Seit 09.08.2026 eingerichtet und funktionsfähig.** `stromfueralle.at`/`portal.stromfueralle.at`
lösen auf die öffentliche IP des **nginx-Proxy-Hosts** (10.0.0.144 / 80.122.212.226) auf -- eine
andere Maschine als der EEG-Server (10.0.0.250, Raspberry Pi 5), auf dem Mosquitto läuft.
Zufällig hat auch dieser Host dieselbe öffentliche IP (80.122.212.226) wie Patricks
Heimnetz-Fritzbox, das ist aber kein Widerspruch -- beide hängen an derselben Fritzbox/
Internetleitung, nur an unterschiedlichen internen Zielen. Für MQTT läuft die Weiterleitung
deshalb bewusst **nicht** über den nginx-Proxy (der kann ohnehin nur HTTP/HTTPS auf Port
80/443, kein rohes TCP/MQTT) und auch nicht über Traefik, sondern als eigene, direkte Kette an
beidem vorbei:

```
Internet → Fritzbox (Portfreigabe 8883 → pfSense) → pfSense (NAT-Weiterleitung 8883 → 10.0.0.250)
         → Raspberry Pi (10.0.0.250), direkt an Mosquitto
```

Beide Freigaben sind eingerichtet: Fritzbox unter Internet → Freigaben → Portfreigaben
(Gerät „pfSense", Port 8883 „MQTT TLS"), pfSense unter Firewall → NAT → Port Forward (WAN,
TCP/UDP, Ziel-Port 8883 → Umleitungsziel 10.0.0.250:8883, Beschreibung „MQTT TLS EEG Raspi").
Nur Port 8883 (TLS) ist extern freigegeben, 1883 (unverschlüsselt) bleibt intern/lokal --
erst seit Mosquitto TLS + Zugangsdaten verlangt (siehe `scripts/mqtt_secure_setup.sh`,
Abschnitt „Update" oben) ist die Weiterleitung überhaupt vertretbar.

> **Stolperstein bei der Einrichtung (09.08.2026):** Die pfSense-NAT-Regel allein reichte nicht --
> `nc`/Online-Port-Checker (z. B. yougetsignal.com „open port finder") zeigten Port 8883 von
> außen weiterhin als **geschlossen**, obwohl sowohl die Fritzbox-Portfreigabe als auch die
> pfSense-NAT-Regel korrekt eingetragen und aktiv waren. Ursache: die NAT-Regel hatte keine
> zugehörige Freigabe unter **Firewall → Rules → WAN** -- pfSense übersetzt die Zieladresse
> zwar (NAT), die Standard-Firewall (default deny) blockte das Paket aber trotzdem, weil dafür
> zusätzlich eine eigene Allow-Regel nötig ist (wird beim Anlegen einer Portweiterleitung über
> den Wizard normalerweise automatisch mit erzeugt, hier aber gefehlt). Behoben durch komplettes
> Neuanlegen der NAT-Regel (dabei automatisch samt zugehöriger WAN-Firewall-Regel erzeugt) --
> danach sofort erreichbar. **Merksatz:** Bei "NAT-Regel korrekt, Port trotzdem von außen zu"
> zuerst Firewall → Rules → WAN auf eine aktive Freigabe für den betroffenen Port prüfen.

Von außen testen (unabhängig vom eigenen Netz, das selbst ausgehende Verbindungen auf
unüblichen Ports blockieren kann): Online-Port-Checker wie
[yougetsignal.com](https://www.yougetsignal.com/tools/open-ports/) oder
[canyouseeme.org](https://canyouseeme.org) mit der aktuellen Fritzbox-WAN-IP + Port 8883.

Alle eingehenden Nachrichten live mitlesen (Debugging, lokal im Netz):
```bash
docker compose exec mosquitto mosquitto_sub -h localhost -t 'eeg/#' -v -u "$MQTT_USER" -P "$MQTT_PASSWORD"
```
Von einem Mac/PC außerhalb des lokalen Netzes (z. B. testweise vom eigenen Laptop, braucht
`brew install mosquitto` für `mosquitto_sub`):
```bash
mosquitto_sub -h stromfueralle.at -p 8883 --insecure -t 'eeg/#' -v -u eeg-device -P "$MQTT_PASSWORD"
```
`--insecure`, weil das Zertifikat selbstsigniert ist (genau wie beim ESP32 via `setInsecure()`).

### 404 von Traefik trotz laufendem webapp
Mögliche Ursachen, in dieser Reihenfolge prüfen:

**a) Ungültige Router-Regel (Traefik v3-Syntax!)** — wir laufen auf `traefik:latest` = v3.x.
In v3 akzeptiert `Host()` nur noch **einen** Wert pro Aufruf; die alte v2-Syntax
`Host(\`a\`, \`b\`)` für mehrere Domains ist ungültig und lässt den Router fehlschlagen
(genau das hat schon einmal alles auf 404 gesetzt). Für mehrere Hosts immer:
```
Host(`a`) || Host(`b`)
```
Prüfen mit:
```bash
docker logs traefik --tail 100 | grep -i error   # Rule-Parse-Fehler auftauchen lassen
docker compose config | grep "routers.*rule"     # gerenderte Labels ansehen
```

**b) `docker-compose.override.yml` vorhanden mit `traefik.enable=false`.**
```bash
ls /opt/eeg-platform/docker-compose.override.yml   # sollte nicht existieren
rm /opt/eeg-platform/docker-compose.override.yml   # falls vorhanden
docker compose up -d --force-recreate webapp
```

### Domain in Labels falsch (z.B. noch 10.0.0.250.nip.io)
```bash
grep DOMAIN /opt/eeg-platform/.env              # prüfen
sed -i 's/^DOMAIN=.*/DOMAIN=stromfueralle.at/' /opt/eeg-platform/.env
docker compose up -d --force-recreate webapp    # Labels neu setzen
```

### webapp startet nicht (Port 80 belegt)
Entweder override-Datei vorhanden (siehe oben) oder Traefik läuft nicht:
