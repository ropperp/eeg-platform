# Betriebshandbuch -- Update-Historie

Historische Sammlung aller "Einmalig nach dem Update vom ..."-Anleitungen der EEG-Plattform:
pro Feature/Fix der genaue Schritt (Migration, Setup-Skript, Cron-Eintrag), der NACH einem
`git pull` einmalig nötig war/ist, chronologisch wie ursprünglich in `CLAUDE.md` entstanden
(am 02.10.2026 ausgelagert, weil die Datei auf über 2000 Zeilen angewachsen und dadurch
unübersichtlich geworden war). `CLAUDE.md` bleibt die kompakte Architektur-Referenz für einen
neuen Chat-Kontext.

**Für ein bereits laufendes, aktuelles System relevant:** nur der jeweils NEUESTE Eintrag (am
Ende dieser Datei) beschreibt noch ausstehende Schritte -- alle älteren sind auf Patricks
Produktivserver längst angewendet und dienen nur noch als Nachschlagewerk (z. B. bei einer
Neuinstallation von einem alten Tag/Backup aus, oder um nachzuvollziehen, WARUM ein Schritt
nötig war).

## Update (laufendes System)

```bash
cd /opt/eeg-platform
git pull origin main
docker compose up -d --build
```

> **Einmalig nach dem Update vom 25.09.2026** (Webapp-Router jetzt Traefik-File-Provider
> statt Docker-Labels, siehe Abschnitt "Webapp-Router" weiter oben): kein Host-Verzeichnis
> anzulegen, `docker/traefik/dynamic.yml` liegt schon im Repo und wird einfach mitgemountet.
> `docker compose up -d --build` reicht -- Traefik erkennt die neue `command:`-Zeile
> (`--providers.file.filename=...`) und den neuen Mount automatisch beim Neustart des
> `traefik`-Containers. Kurz verifizieren, dass die Seite danach weiterhin normal erreichbar
> ist (`curl -H "Host: stromfueralle.at" http://localhost/`).

> **Einmalig nach dem Update vom 14.07.2026** (Verträge/Dateien-Migration): Das neue
> Storage-Volume muss auf dem Host existieren, BEVOR `docker compose up -d --build` läuft,
> sonst legt Docker es automatisch mit root-Rechten an und PHP (www-data, UID 82 im
> Alpine-Image) kann nicht mehr in `storage/uploads` schreiben:
> ```bash
> sudo mkdir -p /opt/eeg/webapp-storage/{uploads,pdfs}
> sudo chown -R 82:82 /opt/eeg/webapp-storage
> ```

> **Einmalig nach dem Update vom 16.07.2026** (Platform-Admin-Dateiverwaltung für
> LaTeX-Vorlagen, `/admin/templates`): gleiches Muster wie oben, diesmal für
> `/opt/eeg/latex-templates` (wird sowohl von `webapp` als auch von `latex-service` gemountet):
> ```bash
> sudo mkdir -p /opt/eeg/latex-templates
> sudo chown -R 82:82 /opt/eeg/latex-templates
> ```
> `latex-service` läuft als root und darf trotz `82:82`-Eigentümer weiterhin schreiben --
> `82:82` ist nur nötig, damit `webapp` (www-data) darüber Uploads speichern kann. Bleibt das
> Verzeichnis beim ersten Start leer, kopiert `latex-service` (siehe
> `latex-service/docker/entrypoint.sh`) einmalig seine mitgelieferten Standard-Vorlagen hinein.

> **Einmalig nach dem Update vom 30.07.2026** (MQTT-Broker mit TLS + Zugangsdaten statt offen/
> anonym): Mosquitto verlangt jetzt `allow_anonymous false` + ein Zertifikat für Port 8883 --
> ohne beides startet der Container gar nicht (fehlende Dateien in `mosquitto.conf`). Einmalig:
> ```bash
> ./scripts/mqtt_secure_setup.sh
> ```
> Erzeugt ein selbstsigniertes Zertifikat unter `/opt/eeg/mosquitto/certs` (10 Jahre gültig,
> ESP32-Geräte prüfen es nicht -- `setInsecure()` --, verschlüsselt die Verbindung aber trotzdem),
> generiert `MQTT_USER`/`MQTT_PASSWORD` in `.env`, schreibt die Passwort-Datei
> (`/opt/eeg/mosquitto/passwd`) und startet `mosquitto` + `mqtt-subscriber` neu. **Wichtig:**
> Danach verliert JEDES bereits im Feld laufende ESP32-Gerät die Verbindung, bis im eigenen
> `/config`-Formular (Zahnrad-Symbol) Benutzername/Passwort nachgetragen werden (Port 8883
> empfohlen, sobald der Broker auch von außerhalb des lokalen Netzes erreichbar sein soll --
> aktuell nur im 10.0.0.0/24-Netz, siehe Abschnitt weiter unten zu externem MQTT-Zugriff).
> Bei einer echten Neuinstallation ruft `scripts/setup.sh` dieses Skript automatisch mit auf,
> nichts weiter zu tun.

> **Einmalig nach dem Update vom 25.08.2026** (automatischer EDA-Postfach-Import): der
> monatliche EDA-Energiedatenreport kann jetzt automatisch importiert werden, statt ihn von
> Hand über `/portal/eda/upload` hochzuladen -- `EdaAutoImporter.php` liest ein zentrales
> Postfach über Microsoft Graph aus, lädt die Exportdatei herunter und übergibt sie an
> `eda-parser/parser.py` (Community-Zuordnung über die Marktpartner-ID im Dateinamen,
> z. B. `RC108175_...`). Einmalig einzurichten, alles über die Platform-Admin-Oberfläche außer
> dem Cron-Eintrag:
> 1. **Shared Mailbox `eda@stromfueralle.at`** in Microsoft 365 anlegen (wie
>    `noreply@stromfueralle.at`, siehe `docs/vorlagen/Anleitung_Mailversand_Azure_GraphAPI.md`).
> 2. **Zusätzliche Anwendungsberechtigung `Mail.Read`** (Application Permission, Admin-Zustimmung
>    erteilen) für dieselbe Azure-App-Registrierung `stromfueralle-mailer` -- sie hat bereits
>    `Mail.Send` für den Mailversand, `Mail.Read` erlaubt ihr zusätzlich, JEDES Postfach im
>    Tenant zu lesen (genau wie bei `Mail.Send` deshalb bewusst ein eigenes, dediziertes
>    Postfach statt eines persönlichen).
> 3. Im EDA-Anwenderportal einen eigenen Export-User anlegen, dessen Login-E-Mail (bzw. dessen
>    Benachrichtigungsadresse) auf `eda@stromfueralle.at` zeigt -- **das eigentliche Anfordern/
>    Auslösen des Exports im Portal bleibt vorerst ein manueller Schritt** (Login + Klick auf
>    "Export"), nur das Abholen des danach gemailten Downloads passiert automatisch.
> 4. Platform-Admin → Einstellungen → Abschnitt "EDA-Automatik": Postfachadresse
>    eintragen (Feld leer = Automatik aus). Bei jeder EEG (Platform-Admin → EEG bearbeiten)
>    optional die EDA-Login-Zugangsdaten hinterlegen (nur zur zentralen Aufbewahrung,
>    verschlüsselt wie WLAN-Passwörter -- nicht für einen automatisierten Login).
> 5. Cron-Eintrag auf dem Host (alle 15 Minuten -- siehe Nachbesserung 09.10.2026 unten für die
>    Begründung):
>    ```bash
>    ( crontab -l 2>/dev/null; echo "0,15,30,45 * * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/eda_auto_import.php >> /var/log/eeg-eda-import.log 2>&1" ) | crontab -
>    ```
> Zum Testen ohne auf den Cron zu warten: Platform-Admin → Einstellungen → "Jetzt
> prüfen". Kann eine Mail nicht automatisch verarbeitet werden (z. B. Community nicht
> zuordenbar, Download schlägt fehl), bleibt sie ungelesen im Postfach und es geht eine
> Alarm-Mail an die Backup-Alarm-Adressen -- Fallback bleibt in jedem Fall der manuelle Upload
> über `/portal/eda/upload`.
>
> **Nachbesserung (09.10.2026): Cron-Intervall von einmal täglich auf alle 15 Minuten erhöht.**
> Patrick: "Ich habe jetzt schon ein paar Mal was gehabt, und da hat sich das aktuellste
> Excel-File nicht automatisch geholt. Wie oft wird das ausgeführt?" -- bei nur einem Lauf pro
> Tag (07:00) wirkt ein Export, der NACH 07:00 im Postfach ankommt, bis zum nächsten Tag wie
> "nicht automatisch geholt", obwohl er schlicht noch nicht dran war. Das Postfach zu prüfen ist
> ein reiner, günstiger Microsoft-Graph-Lesezugriff -- ein kürzeres Intervall kostet nichts
> Nennenswertes, auch wenn echte EDA-Exporte selbst weiterhin nur einmal im Monat anfallen. Wer
> noch den alten, einmal-täglichen Cron-Eintrag hat: den alten `crontab -e`-Eintrag für
> `eda_auto_import.php` einfach durch die obige Zeile ersetzen (oder `crontab -l`/`crontab -e`
> von Hand anpassen, falls mehrere Einträge in derselben Zeile zusammengefasst wurden).
>
> **Nachbesserung (09.10.2026): auch der "Detailreport" (Viertelstundenwerte für die
> Mitglieder-Diagramme) wird jetzt automatisch importiert, kein zusätzlicher Cron-Job nötig.**
> Patrick lädt neben dem monatlichen "Energiedatenreport" regelmäßig von Hand noch einen zweiten,
> andersartigen Report hoch (bisher nur über `/portal/eda/upload-interval`): "Den lade ich ja auch
> regelmäßig hoch, damit jedes Mitglied, da noch die Ausleseeinheiten nicht drinnen sind,
> automatisch nachsehen kann [...] Können wir da auch machen, dass er alle 15 Minuten überprüft
> und mir auch den Detail-Report hochlädt?" `EdaAutoImporter::processMessage()` unterscheidet die
> beiden Typen jetzt am Betreff (`stripos($subject, 'Detailreport')`) und ruft je nachdem
> `EdaParserRunner::run()` (Energiedatenreport, Sheets "Gesamtübersicht"/"Detailübersicht") oder
> `EdaParserRunner::runInterval()` (Detailreport, Sheet "Energiedaten") auf -- derselbe, bereits
> alle 15 Minuten laufende Postfach-Check (siehe oben) deckt damit beide Report-Typen ab, ohne
> einen eigenen Cron-Eintrag zu brauchen.
>
> **EDA-Exportmail-Format verifiziert (Patrick, 13.08.2026, anhand einer echten Mail):**
> Absender `no-reply@eda.at`, Betreff `EDA Portal – Energiedatenreport RC108175` (Marktpartner-ID
> steht auch im Betreff, nicht nur im Dateinamen), kein Anhang -- stattdessen ein signierter,
> 7 Tage gültiger Download-Link im HTML-Mailtext auf
> `https://prod-api.eda-portal.at/exports/download/<uuid>?expires=...&signature=...`.
> `EdaAutoImporter.php` entsprechend angepasst: prüft den Absender (alles andere im Postfach wird
> ignoriert statt fälschlich als fehlgeschlagener Import behandelt zu werden), sucht gezielt nach
> einem Link auf diese Export-Domain statt dem ersten beliebigen `href` in der Mail, gleicht die
> Marktpartner-ID aus Dateiname UND Betreff gegeneinander ab, und erzwingt eine `.xlsx`-Endung
> beim Speichern (der Link selbst enthält nur eine UUID, keine erkennbare Dateiendung).
> **Live-Download bestätigt (13.08.2026):** beim ersten echten Auto-Import-Lauf hat die
> komplette Kette funktioniert -- Absendererkennung, Download-Link-Suche, Herunterladen OHNE
> Portal-Session, Dateibenennung, Community-Zuordnung, Parser-Start. Der Lauf endete zwar mit
> einem Fehler, aber einem inhaltlichen (siehe "Erneuter Import" unten), nicht am Download
> selbst -- die zuvor offene Frage ist damit positiv beantwortet, kein Login-Schritt nötig.
>
> **Erneuter Import für einen Zeitraum mit bereits vorhandenen Daten** ("Duplikat"): wird seit
> demselben Tag automatisch überschrieben, SOLANGE noch keine Rechnungen für den Zeitraum
> verschickt wurden (kein Abrechnungslauf mit status 'released'/'done') -- z. B. wenn zunächst
> nur L3-Datenqualität vorlag und ein späterer Export bessere Werte liefert. Ist der Zeitraum
> schon abgerechnet, bleibt es beim harten Fehler. Siehe `_billing_period_finalized()` in
> `eda-parser/parser.py`.

> **Einmalig nach dem Update vom 10.08.2026** (MQTT-Zugangsdaten in der Plattform sichtbar/
> änderbar, seit dem gleichen Tag auch per Knopfdruck automatisch angewendet): bisher lagen
> `MQTT_USER`/`MQTT_PASSWORD` ausschließlich in `.env` auf dem Server (zufälliger 24-stelliger
> Hex-String, nirgends auf der Plattform selbst einsehbar). Jetzt gibt es unter Platform-Admin →
> Einstellungen → "MQTT-Zugangsdaten" ein Formular (inkl. "einfaches Passwort
> vorschlagen"-Button) -- "Speichern & anwenden" trägt den Wunschwert in die DB
> (`platform_mqtt_config`, `pending_apply=true`) ein. Die Webapp kann Docker/Dateien auf dem Host
> nicht direkt anfassen, deshalb übernimmt ein Host-Cron-Job das eigentliche Anwenden:
> ```bash
> # einmalig einrichten, z.B. jede Minute:
> ( crontab -l 2>/dev/null; echo "* * * * * cd /opt/eeg-platform && bash scripts/mqtt_apply_pending.sh >> /var/log/eeg-mqtt-apply.log 2>&1" ) | crontab -
> ```
> `scripts/mqtt_apply_pending.sh` prüft `pending_apply`, ruft bei Bedarf
> `scripts/mqtt_secure_setup.sh --apply` auf (liest Benutzername/Passwort aus der DB, schreibt
> sie nach `.env`, erzeugt die Mosquitto-Passwort-Datei neu, startet `mosquitto` +
> `mqtt-subscriber` neu) und markiert die Änderung danach in der DB als erledigt
> (`applied_at`) -- die Plattform-Oberfläche zeigt diesen Status an. Ohne diesen Cron-Job bleibt
> eine gespeicherte Änderung als "wird in Kürze angewendet" hängen; manueller Fallback (auch
> ohne eingerichteten Cron) bleibt `./scripts/mqtt_secure_setup.sh --apply` direkt auf dem
> Server. Wie bei jeder Änderung der MQTT-Zugangsdaten: danach verliert jedes bereits im Feld
> laufende ESP32-Gerät die Verbindung, bis im eigenen `/config`-Formular das neue Passwort
> nachgetragen wird.

> **Einmalig nach dem Update vom 17.08.2026** (OWASP-Audit-Fixes -- RLS greift jetzt tatsächlich,
> TOTP-Secrets verschlüsselt, Brute-Force-Schutz, CSRF-Schutz, Security-Header,
> Passwort-Leak-Check): mehrere Punkte brauchen je ein einmaliges Setup-Skript, das nicht
> automatisch beim `git pull && docker compose up -d --build` mitläuft. **Genaue Reihenfolge,
> Begründung und Garantie "kein Datenverlust, keine Neu-Registrierung" ausführlich in
> `docs/DEPLOY_OWASP_AUDIT.md`** -- hier nur die Kurzfassung:
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260822.sql
> ./scripts/redis_secure_setup.sh
> ./scripts/db_runtime_role_setup.sh
> docker compose up -d --build
> docker compose exec -T webapp php < scripts/migrate_encrypt_totp_secrets.php
> ```
> **Reihenfolge wichtig, nicht vertauschen** (Vorfall 17.08.2026, Patrick komplett ausgesperrt):
> `redis_secure_setup.sh`/`db_runtime_role_setup.sh` MÜSSEN vor `docker compose up -d --build`
> laufen, nicht danach. Grund: das neue `docker-compose.yml` bindet
> `/opt/eeg/redis-config/redis.conf` als Datei in den redis-Container -- existiert diese Datei
> auf dem Host noch nicht, wenn `docker compose up` den redis-Container zum ersten Mal mit der
> neuen Compose-Datei startet, legt Docker für den Bind-Mount automatisch ein leeres
> **Verzeichnis** an diesem Pfad an (Standard-Docker-Verhalten, gleiches Muster wie beim
> Storage-Verzeichnis oben). Redis kann seine Konfiguration dann nicht mehr lesen ("Redis
> connection not available" im webapp-Log), jede Sitzung schlägt fehl, JEDER Login -- auch nach
> erneutem Anmeldeversuch/Browser-Daten-löschen, weil das Problem rein serverseitig ist -- landet
> auf der "Sitzung abgelaufen"-Seite. `redis_secure_setup.sh` legt die Datei selbst an, BEVOR es
> intern `docker compose up -d --force-recreate redis webapp` aufruft -- läuft es dagegen NACH
> einem bereits erfolgten `docker compose up -d --build`, ist der Pfad auf dem Host schon als
> Verzeichnis "verseucht" und das Skript kann dort keine Datei mehr schreiben.
>
> **Fix, falls das schon passiert ist:**
> ```bash
> docker compose stop redis
> sudo rm -rf /opt/eeg/redis-config/redis.conf   # der fälschlich angelegte Ordner
> ./scripts/redis_secure_setup.sh                # schreibt die Datei jetzt korrekt + startet neu
> ```
> Kein Datenverlust dabei -- nur alle gerade aktiven Sitzungen müssen sich einmal neu anmelden.
>
> Jeder einzelne Schritt läuft bis zu seiner Ausführung im bisherigen (unsicheren) Fallback
> weiter -- keine Downtime, keine Reihenfolge-Falle, siehe Tabelle in der verlinkten Doku. Bei
> einer **Neuinstallation** ruft `scripts/setup.sh` `redis_secure_setup.sh` und
> `db_runtime_role_setup.sh` automatisch mit auf (gleiches Muster wie `mqtt_secure_setup.sh`).

> **Einmalig nach dem Update vom 03.09.2026** (Push-Benachrichtigungen für die iOS-App --
> Obmann/Admin bei neuem Postfach-Element, Mitglied bei neuer Rechnung, Mitglied bei
> Einspeisung über selbst gesetzter Schwelle mit Hysterese, Patrick 19.08.2026: "ja leg mit den
> Push-Benachrichtigungen los"): Datenbank-Trigger füllen `push_notifications_queue`
> (`database/migrate_20260903.sql`), `Push.php` leert sie über Apples APNs (HTTP/2 + ES256-JWT,
> siehe Klassendoc). Braucht zusätzlich das PHP-`curl`-Modul (jetzt im `webapp`-Image, da
> PHPs eingebauter `http://`-Wrapper kein HTTP/2 kann) -- kommt automatisch mit dem nächsten
> `docker compose up -d --build`, kein Extra-Schritt.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260903.sql
> docker compose up -d --build
> ( crontab -l 2>/dev/null; echo "* * * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/send_pending_push.php >> /var/log/eeg-push.log 2>&1" ) | crontab -
> ```
> **Ohne Apples echte Zugangsdaten bleibt die Warteschlange liegen, sonst passiert nichts
> Schlimmes** -- `Push::sendPending()` prüft `platform_apns_config` zuerst und rührt die Queue
> gar nicht an, wenn dort noch nichts hinterlegt ist (kein Fehlerspam, einfach nichts zu tun).
> Patrick muss dafür einmalig in seinem Apple-Developer-Account einen APNs-Auth-Key (.p8)
> erzeugen (Team-ID, Key-ID, Bundle-ID der iOS-App, Inhalt der .p8-Datei) und über
> Platform-Admin → Einstellungen → "Push-Benachrichtigungen" (bzw. direkt
> `POST /api/v1/admin/settings/apns`) hinterlegen -- sobald das steht, greift der nächste
> Cron-Lauf automatisch, kein Neustart nötig. Test ohne auf eine echte Auslösung zu warten:
> `POST /api/v1/admin/settings/apns/test` (erfordert vorher ein über
> `POST /api/v1/push/register` registriertes eigenes Gerät).

> **Einmalig nach dem Update vom 04.09.2026** (Viertelstunden-Verbrauchsdiagramm für Mitglieder
> -- Patrick, 03.09.2026: "wie viel sie viertelstündlich verbrauchen und wie viel davon
> energiegemeinschaftlich genutzt wird"): nur die Migration nötig, sonst nichts (kein neues
> Python-Paket, `openpyxl`/`pandas` sind schon da):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260904.sql
> docker compose up -d --build
> ```
> Datenquelle ist ein **zweiter, eigener EDA-Export-Typ** ("Energiedaten"-Sheet, echte
> Viertelstundenwerte) neben dem bisherigen monatlichen Energiedatenreport -- beide werden im
> EDA-Anwenderportal separat exportiert, hat mit der Abrechnung nichts zu tun (eigene Tabelle
> `eda_interval_data`, siehe Kommentar in der Migration). Unter Platform-Admin bzw.
> Obmann-Bereich → "EDA-Daten importieren" gibt es dafür jetzt eine zweite Upload-Karte inkl.
> Anzeige "Daten vorhanden bis ..., es fehlen X Tage" -- da EDA maximal einen Monat pro Export
> erlaubt, aber auch kürzere/überlappende Zeiträume liefert, einfach alle paar Tage den
> aktuellen Ausschnitt hochladen (ein überschneidender Zeitraum wird automatisch überschrieben,
> nicht wie beim Monatsimport als Duplikat abgelehnt). Mitglieder sehen das Diagramm unter
> "Mein Verbrauch" im Portal bzw. in der App (`GET /api/v1/consumption/interval`).

> **Einmalig nach dem Update vom 05.09.2026** (Demo-Login für Präsentation/Diplomarbeit-Review --
> Patrick, 05.09.2026: "ich möchte schon bitte gerne einen einzigen Login haben ... es sollen
> bitte schon für einen Login alle 4 Rollen sein"): EIN Login, umschaltbar zwischen
> Plattform-Admin, Obmann und ZWEI unabhängig wählbaren, komplett fiktiven Mitglied-Identitäten
> ("Verbraucher 1"/"Einspeiser 1") in derselben EEG -- dafür musste `user_roles` erstmals mehr
> als eine 'member'-Zeile je (community_id, user_id) erlauben (neue Spalte `member_id`, siehe
> Kommentar in der Migration). Der Login ist über `users.is_demo` PLATTFORMWEIT UND
> ROLLENÜBERGREIFEND schreibgeschützt (jeder POST wird zentral in `Router.php` bzw.
> `AppApiAuth::requireAppAuth()` abgelehnt, außer dem Rollenwechsel selbst) -- unabhängig davon,
> welche Rollen ihm zugewiesen sind, kann er nirgends etwas verändern. `members.is_demo`
> schließt die beiden fiktiven Mitglied-Identitäten zusätzlich explizit von echten
> Abrechnungsläufen (`Billing.php`) und der Mitgliederstatistik im Obmann-Dashboard aus.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260905.sql
> docker compose up -d --build
> ./scripts/create_demo_login.sh        # fragt E-Mail + Passwort interaktiv ab, KEINE Rollen
> docker compose exec -T webapp php < scripts/create_demo_members.php   # legt "Verbraucher 1"/
>                                                                        # "Einspeiser 1" an
> ```
> `create_demo_members.php` sucht die echten Mitglieder Stefanie Schwaiger und Daniel Ropper,
> kopiert deren aktive Zählpunkte samt kompletter EDA-Messreihen (`eda_measurements`,
> `eda_interval_data`) auf zwei fiktive Mitglied-Datensätze in derselben EEG -- gleiche
> Verbrauchszahlen fürs Diagramm, aber neuer Name, neue (mit "DEMO-" statt "AT" beginnende,
> garantiert nie mit einem echten EDA-Import kollidierende) Zählpunktnummer, keine echte
> Adresse/Telefonnummer/Geburtsdatum (alles frei erfunden, nicht von den echten
> Vorlage-Mitgliedern abgeleitet -- Patrick, 05.09.2026: "damit was personenbezogen sein kann,
> unkennbar oder unlesbar ist"). Danach im Platform-Admin-Backoffice ("Benutzer verwalten") den
> neu angelegten Demo-Login öffnen und unter "Rolle hinzufügen" alle vier Rollen zuweisen (bei
> `member` jeweils die passende Mitglied-Identität im neuen Feld "Mitglied-Identität" wählen).
> `create_demo_login.sh` legt den Login nur einmalig an (E-Mail bereits vergeben -> Passwort wird
> aktualisiert, Rollen bleiben unangetastet).
>
> **`create_demo_members.php` ist ein SYNC, kein Einmal-Skript** (Patrick, 05.09.2026: "Die
> Daten sollen immer gleich sein mit den aktuell gültigen Daten"): der Mitglied-Datensatz selbst
> (Name/Adresse/Kundennummer/member_id) wird nur beim allerersten Lauf angelegt und danach
> unverändert wiederverwendet (sonst würden Rollenzuweisungen im Admin-Backoffice, die auf die
> member_id zeigen, bei jedem Lauf ungültig). Die Zählpunkte + ALLE Messdaten
> (`eda_measurements`, `eda_interval_data`) werden dagegen bei JEDEM Lauf komplett gelöscht und
> frisch aus dem aktuellen Stand des jeweiligen Vorlage-Mitglieds neu kopiert -- damit "Verbraucher
> 1"/"Einspeiser 1" nach jedem neuen EDA-Import automatisch aktuell bleiben. Damit das ohne
> manuelles Nachtriggern gilt (unabhängig davon, ob die Vorlage-Daten per Auto-Import oder
> manuellem Upload aktualisiert wurden), als täglichen Cron-Job einrichten:
> ```bash
> ( crontab -l 2>/dev/null; echo "30 7 * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/create_demo_members.php >> /var/log/eeg-demo-sync.log 2>&1" ) | crontab -
> ```
> (bewusst 7:30 Uhr, kurz NACH dem täglichen EDA-Auto-Import-Cron um 7:00 Uhr, siehe oben --
> damit ein frisch importierter Tag noch am selben Morgen in die Demo-Daten übernommen wird).
>
> **Wichtig -- "richtiger DEMO-Acc" (Patrick, 05.09.2026):** in ALLEN vier Rollen sind
> ausnahmslos alle Funktionen, Felder und Buttons sichtbar, nichts ist ausgeblendet -- die
> Read-only-Sperre (`Auth::isDemo()`) greift ausschließlich beim tatsächlichen Absenden eines
> Formulars (POST) und zeigt dann eine freundliche Hinweisseite statt eines rohen Fehlers, sonst
> verhält sich die Oberfläche wie bei jedem echten Account. `create_demo_members.php` befüllt
> seither auch Kundennummer, IBAN/BIC/Kontoinhaber (klar erkennbare Platzhatzer-IBAN --
> unbedenklich, da `is_demo`-Mitglieder nie eine `invoices`-Zeile bekommen), Stromlieferant und
> alle Beitritts-Zustimmungen, damit Mitglied-Detailseiten vollständig statt leer wirken.
> Bewusst NICHT vorbelegt: der Vertragsstatus (`contract_bezug_status`/
> `contract_einspeisung_status` bleiben `'none'`) -- ein "signierter" Vertrag ohne echt erzeugte
> PDF-Datei würde beim Ansehen nur einen kaputten Download-Link zeigen. Wer für die Präsentation
> auch einen fertig signierten Beispielvertrag zeigen will: einmalig über den EIGENEN echten
> Obmann-Account (nicht den Demo-Login, der ist read-only) für "Verbraucher 1"/"Einspeiser 1"
> einen Vertrag erzeugen/signieren -- der Demo-Login kann ihn danach ganz normal ansehen.

> **Einmalig nach dem Update vom 06.09.2026** (Live-ESP-Spiegelung für die Demo-Mitglieder --
> Patrick, 05./06.09.2026: "du sollst bitte die Echtzeit-Werte zum Einspeisen von Daniel Ropper
> synchronisieren und die Echtzeit-Daten von Stefanie Schwaiger für den Verbraucher verwenden.
> Aber bitte in Echtzeit."): "Verbraucher 1"/"Einspeiser 1" haben keine eigene ESP32-Hardware --
> statt einer synthetischen Simulation (bewusst abgelehnt, siehe Konversation) spiegelt ein
> DB-Trigger auf `esp_measurements` jetzt JEDE neue Live-Messung des jeweiligen echten
> Vorlage-Zählpunkts sofort (kein Polling, keine Verzögerung) auch auf den zugehörigen
> Demo-Zählpunkt -- echte Live-Daten, nur unter fiktiver Identität. `mqtt-subscriber` schreibt
> ca. alle 5s eine neue Zeile (siehe `migrate_20260903.sql`), die Demo-Kachel "Aktuelle Leistung"
> bewegt sich dadurch im selben Takt wie beim echten Vorlage-Mitglied. Der Trigger zieht dabei
> auch `esp_online`/`esp_last_seen_at`/`meter_reachable` am Demo-Zählpunkt mit, wodurch er auch
> in der "ESP online: X von Y"-Zählung normal mitzählt (bisher blieb er dort unsichtbar, weil
> `esp_last_seen_at` nie gesetzt wurde -- kein Fehler, aber jetzt eben ein "online" wirkender
> Zählpunkt statt einem, der wie "noch nie installiert" aussieht).
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260906.sql
> docker compose exec -T webapp php < scripts/create_demo_members.php
> ```
> Kein `docker compose up -d --build` nötig (reine DB-Änderung, kein Code in `webapp`/
> `mqtt-subscriber` geändert). Der zweite Befehl trägt bei den beiden Demo-Zählpunkten
> `mirror_source_metering_point_id` auf den jeweiligen echten Vorlage-Zählpunkt ein -- ohne das
> hätte der neue Trigger nichts zu spiegeln. Ab dann läuft die Spiegelung von selbst weiter,
> unabhängig vom täglichen Sync-Cron oben (der ist nur für die EDA-/Abrechnungsdaten nötig).

> **Stolperstein bei der Rollenzuweisung des Demo-Logins (Patrick, 06.09.2026, per Screenshot):**
> im Platform-Admin-Backoffice (`/admin/users/:id` -> "Rolle hinzufügen") erscheint das Feld
> "Mitglied-Identität" erst, NACHDEM in der Rolle-Auswahl "member" ausgewählt wurde -- leicht zu
> übersehen. Wird eine `member`-Rolle OHNE dieses Feld gespeichert, landet sie in `user_roles`
> mit `member_id = NULL` und führt für den Demo-Login ins Leere (kein `members`-Datensatz mit
> `user_id` = Demo-Login, siehe migrate_20260905.sql) -- "Aktuelle Rollen" zeigt dann `member`
> mit Mitglied "--". Das Formular hat seit diesem Update einen Hinweistext dazu bekommen.
> Bereits falsch angelegte Rollen reparieren (räumt eine `member`-Rolle ohne Mitglied-Identität
> auf und trägt stattdessen "Verbraucher 1"/"Einspeiser 1" korrekt ein, sicher erneut ausführbar):
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
> Danach beim Demo-Login einmal neu anmelden (bzw. neu laden, falls gerade eingeloggt), damit die
> Session die neuen Rollen sieht.

> **PII-Maskierung für Obmann/Admin im Demo-Login (Patrick, 06.09.2026: "wie sieht es mit dem
> read only mit ***-verpixelten/unkennbar gemachten Daten bei Obmann und Admin-Acc aus? [...]
> ich möchte das die verwaltung als obmann und admin auch herzeigen können"):** reine
> Code-Änderung, keine Migration/kein Skript nötig -- mit dem nächsten `git pull && docker
> compose up -d --build` aktiv. `demoMask*()` in `functions.php` maskiert personenbezogene
> Felder ECHTER Mitglieder/Logins (NIE die beiden fiktiven Demo-Mitglieder selbst), sobald
> `Auth::isDemo()` aktiv ist -- Vorname: erste 4 Buchstaben + Punkte, Nachname/E-Mail/Adresse/
> IBAN/Zählpunktnummer: komplett unkenntlich, Telefonnummer: nur die letzten 4 Stellen sichtbar,
> Geburtsdatum: komplett maskiert, Profilbild: Default-Avatar statt echtem Foto. Eingebaut in die
> Kernseiten der "Verwaltung": Obmann-Mitgliederliste (`/portal/members`) + Mitglied-Detailseite
> (`/portal/members/:id`), Platform-Admin-Nutzerliste (`/admin`) + Nutzerdetailseite
> (`/admin/users/:id`, inkl. Mitglied-Identität-Auswahlfeld) + EEG-Mitgliederliste
> (`/admin/communities/:id`). Die damals noch offenen Lücken (Aktivitätslog, Beitrittsanträge,
> Postfach, Support-Tickets, Rechnungsliste, Mitglied-Bearbeiten-Formular) sind in späteren
> Updates desselben Tages (siehe die Einträge weiter unten in diesem Abschnitt) alle geschlossen
> worden -- `demoMaskAuditLog()`, `demoMaskApplication(s)()`, `demoMaskNotification(s)()`,
> `demoMaskSupportMessages()`, `demoMaskMembers()` in der Rechnungsliste, sowie `denyDemoPage()`
> für `/portal/members/:id/edit`.

> **Stolperstein Pre-Launch-Popup (Patrick, 06.09.2026, per Screenshot):** ein Demo-Login saß
> beim allerersten Aufruf der Mitglied-Ansicht ("Verbraucher 1"/"Einspeiser 1") hinter dem
> Pre-Launch-Hinweis-Popup ("Willkommen! Ein kurzer Hinweis...") fest -- der "Gelesen"-Button
> dahinter ist ein POST (`/portal/ack-prelaunch`) und wurde von der Read-only-Sperre blockiert,
> landete auf der "Nur Lesezugriff"-Seite statt das Popup zu schließen; da der dahinterliegende
> Seiteninhalt bewusst per `pointer-events:none` gesperrt ist, kam man so gar nicht mehr weiter.
> Behoben: das Popup wird für Demo-Logins jetzt grundsätzlich gar nicht mehr angezeigt (der
> Hinweistext richtet sich an echte, neue Mitglieder und ist für eine Präsentation irrelevant),
> zusätzlich steht `/portal/ack-prelaunch` als zweite, folgenlose Ausnahme neben
> `/portal/switch-role` auf der Demo-Erlaubnisliste in `Router.php` (falls es je doch auftaucht).
> Reine Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten `git pull &&
> docker compose up -d --build` aktiv.

> **Drei Nachbesserungen vom 06.09.2026:**
>
> **1. Energiefluss doppelt gezählt (Patrick: "es dürfen die Daten nicht doppelt in dem
> Energiefluss angezeigt werden"):** die Live-ESP-Spiegelung vom selben Tag (siehe oben) hat
> einen Community-weiten Zähl-Bug ausgelöst -- `communityLivePower()` (Obmann-/Mitglied-Dashboard,
> `/portal/api/live-power`, `/api/v1/live`) UND die öffentliche `/api/live/:slug` (Grundlage von
> `live.stromfueralle.at`, für JEDEN Besucher sichtbar!) summierten Leistung/Energie über ALLE
> Zählpunkte der Community, ohne gespiegelte Demo-Zählpunkte auszuschließen -- die echte Messung
> UND ihre Spiegelung zählten doppelt. Behoben durch `mirror_source_metering_point_id IS NULL`
> in allen betroffenen Summen/Zählungen. Live an einer Scratch-DB verifiziert (500 W echt blieb
> 500 W in der Summe, nicht 1000 W). Reine Code-Änderung.
>
> **2. platform_admin/manager im Demo-Login fehlten trotz manueller Zuweisung:** `scripts/
> assign_demo_member_roles.php` (siehe oben) legt jetzt zusätzlich platform_admin + manager
> selbst an, falls sie fehlen sollten (statt sich nur auf die manuelle Zuweisung über die
> Admin-Oberfläche zu verlassen), UND gibt am Ende den tatsächlichen Rollenstand aus der DB aus:
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
> Sicher erneut ausführbar (prüft vor jedem Insert per SELECT, legt nie eine zweite/doppelte
> Rolle an). Bei Unklarheit über den tatsächlichen Rollenstand: die Ausgabe dieses Skripts ist
> die verlässliche Quelle, nicht die Vermutung über die Admin-Oberfläche.
>
> **3. Einspeiser hatten kein Verbrauchs-Äquivalent-Diagramm (Patrick: "warum haben die
> Einspeiser nicht die Möglichkeit, ihre eingespeiste Leistung in einem Diagramm einzusehen?"):**
> neue, spiegelbildliche Seite `/portal/my/einspeisung` (bzw. `GET
> /api/v1/production/interval` für die App) für Mitglieder mit Einspeise-/Prosumer-Zählpunkten --
> nutzt dieselbe `eda_interval_data`-Tabelle, aber `energy_direction='GENERATION'`. Card dafür
> auf dem Mitglied-Dashboard, analog zur bestehenden Verbrauchs-Karte. Reine Code-Änderung.
>
> Alle drei Punkte reine Code-Änderungen, kein Migrations-/Setup-Skript nötig außer Punkt 2 (das
> bereits bekannte Rollen-Skript) -- mit dem nächsten `git pull && docker compose up -d --build`
> aktiv.

> **Weitere Nachbesserungen vom 06.09.2026, nach dem ersten echten Login-Versuch als Demo-Admin:**
>
> **1. Absturz beim Öffnen von /portal/dashboard als Demo-Admin** ("DB::setCommunity():
> Argument #1 ($communityId) must be of type string, null given"): `scripts/
> assign_demo_member_roles.php` hatte platform_admin mit `community_id=NULL` angelegt (rein
> funktional korrekt, `Auth::isPlatformAdmin()` braucht keine Community) -- `/portal/dashboard`
> leitet aber JEDEN mit `Auth::isManager()` (das gilt auch für platform_admin) auf
> `manager_dashboard.php` weiter, das zwingend eine aktive Community braucht und sonst abstürzt.
> Doppelt behoben: `/portal/dashboard` weicht jetzt auf `/admin` aus, wenn keine Community aktiv
> ist (schützt auch echte platform_admin-Accounts vor demselben Absturz), UND das Rollen-Skript
> setzt für neu angelegte/reparierte platform_admin-Rollen dieselbe Community wie die
> Mitglied-Identitäten (genau wie beim manuellen Anlegen über die Admin-Oberfläche). Ein
> bestehender kaputter Zustand wird beim nächsten Lauf automatisch repariert:
> ```bash
> docker compose exec -T webapp php < scripts/assign_demo_member_roles.php
> ```
>
> **2. "ESP online: 3 von 4" statt korrekt "X von 2"** (Patrick, per Screenshot, obwohl nur 2
> echte ESPs existieren): eine ZWEITE, von `communityLivePower()` unabhängige Zähl-Stelle in
> `manager_dashboard.php` (Status-Kachel "ESP online" + "Registrierte Zählpunkte") hatte
> denselben, beim ersten Fix übersehenen Doppelzählungs-Bug -- gespiegelte Demo-Zählpunkte
> (`mirror_source_metering_point_id`) wurden auch hier mitgezählt. Ergänzt um dieselbe
> `mirror_source_metering_point_id IS NULL`-Bedingung. Reine Code-Änderung.
>
> **3. Echte Zugangsdaten im Klartext für Demo-Admin sichtbar** (Patrick: "die ganzen
> E-Mail-Einstellungen, Sachen wie die Graph API von Microsoft [...] verpixelt oder mit
> Sternchen"): die Read-only-Sperre verhindert zwar jede Änderung, aber NICHT das bloße Ansehen
> -- drei Stellen zeigten echte, entschlüsselte Zugangsdaten im Klartext-Formularfeld:
> MQTT-Passwort + Geräte-Fernkonfigurationspasswort (`/admin/mail-settings`), EDA-Portal-Passwort
> je EEG (`/admin/communities/:id`), und das Heim-WLAN-Passwort eines Mitglieds (Endpunkt
> `/portal/members/:id/metering-points/:mpid/wifi-info`, per GET abrufbar -- von der POST-only
> Sperre nicht erfasst). Das Microsoft-Graph-Client-Secret selbst war bereits vorher sicher (nie
> im Klartext, nur ein Passwort-Feld mit Platzhalter) -- Tenant-/Client-ID zusätzlich maskiert,
> obwohl technisch keine Geheimnisse (Azure-Identifikatoren, kein Client-Secret), auf Patricks
> ausdrücklichen Wunsch. Alle vier jetzt für Demo-Logins maskiert (`demoMaskFull()`), beim
> WLAN-Endpunkt zusätzlich geprüft, ob das betroffene Mitglied ECHT ist (fiktive Demo-Mitglieder
> selbst bleiben unmaskiert, wie überall sonst auch). Reine Code-Änderung.

> **Einmalig nach dem Update vom 06.09.2026** (Datei-Downloads für den Demo-Account komplett
> gesperrt + weitere PII-Lücken geschlossen -- Patrick, 06.09.2026: "Die Dateien dürfen nie, in
> gar keinem Fall, irgendwie installiert oder heruntergeladen werden können. Ich würde da voll
> gegen das Datenschutzrecht verstoßen."): reine Code-Änderung, kein Migrations-/Setup-Skript
> nötig -- mit dem nächsten `git pull && docker compose up -d --build` aktiv.
>
> **1. Datei-Downloads:** die bisherige Read-only-Sperre (`Router.php`/`AppApiAuth.php`) blockt
> nur POST -- alle Datei-/PDF-Download-Routen sind aber GET und liefen deshalb weiterhin durch
> (gleiches Lückenmuster wie schon beim WLAN-/MQTT-/EDA-Passwort). Neue zentrale Helper
> `denyDemoFileDownload()` (Web, zeigt die "Nur Lesezugriff"-Seite) bzw.
> `denyDemoApiFileDownload($ctx)` (App-API, JSON-403) in `index.php`, jeweils ganz am Anfang der
> Route aufgerufen -- bei den Vertrags-PDF-Routen (`/portal/members/:id/contract/bezug` u.ä.)
> verhindert der frühe `return` dabei auch gleich einen Status-Update-Nebeneffekt, den das bloße
> Ansehen sonst auslöst. Betrifft ausnahmslos JEDE Datei, egal ob sie technisch zu einem echten
> oder einem fiktiven Demo-Mitglied gehört: Mitglieder-Uploads (`/portal/files/...`,
> `/portal/my/documents/...`), Beitrittserklärungen (`/portal/applications/:id/formular`),
> Bezugs-/Einspeisevereinbarungen, Rechnungen (inkl. `/portal/billing/preview`-Vorlage), die
> SEPA-Sammellastschrift-XML eines Abrechnungslaufs, LaTeX-Vorlagen/Logos
> (`/admin/templates/:name/download`, `/portal/settings/logo/preview`), Profilbilder/Avatare und
> der DSGVO-Selbstauskunft-Export -- jeweils jedes GET-Pendant im Web-Portal UND in der App-API.
> Bloßes Browsen/Hineinklicken in Datei-LISTEN bleibt erlaubt ("Hineinklicken wäre nämlich schon
> cool zu können") -- nur der eigentliche Dateitransfer wird geblockt.
>
> **2. `/portal/files` + `/portal/files/:id`:** die Mitgliederliste dieser Seite hatte eine
> eigene, bisher ungemaskte Abfrage (Screenshot-bestätigt: Namen/E-Mails vollständig im Klartext
> sichtbar) -- jetzt wie überall sonst über `demoMaskMembers()`/`demoMaskMember()` maskiert.
>
> **3. Postfach:** Name in "Neue Beitrittserklärung: ..."-Meldungen sowie die Zählernummer in
> "Unbekannte Zählernummer gemeldet"-Meldungen (noch keinem Mitglied zugeordnetes ESP) sind hier
> freier Fließtext statt eigener Spalten (siehe `notify_unknown_meter()` in
> `mqtt-subscriber/main.py`) -- neue Funktion `demoMaskNotification()` ersetzt gezielt das
> bekannte Textmuster je Benachrichtigungstyp.
>
> **4. Support-Tickets:** Namen echter Mitglieder in Ticketliste (`/portal/support`) und
> -detail (`/portal/support/:id`) maskiert (`demoMaskMembers()`/`demoMaskMember()`, dafür `m.is_demo`
> in beide Abfragen mit aufgenommen) -- eigene Tickets der beiden fiktiven Demo-Mitglieder
> (Verbraucher 1/Einspeiser 1) bleiben unmaskiert und lassen sich weiterhin ganz normal anlegen.
>
> **5. Obmann-Einstellungen (`/portal/settings`, gleiche Felder auch auf
> `/admin/communities/:id`):** ZVR-Nummer und EEG-Name bleiben bewusst sichtbar (Vereins-
> Stammdaten, keine PII). Neue Funktionen `demoMaskCommunitySettings()` (Kontakt-E-Mail/
> Kontoinhaber komplett unkenntlich, Gläubiger-ID/Marktpartner-ID nur die ersten paar Zeichen --
> Patrick nannte Letzteres "PIC"; mangels eines Felds mit diesem Namen auf `marktpartner_id`
> gemappt, ggf. korrigieren falls etwas anderes gemeint war), `demoMaskSettingsUser()` (Name des
> eingeloggten Obmann-Kontos im Unterschrift-Bereich, nur 3 Anfangsbuchstaben statt der sonst
> üblichen 4) und `demoMaskTaxConfig()` (UID-Nummer, nur die ersten 3 Zeichen).
>
> Alle neuen `demoMask*`-Funktionen unit-getestet (`tests/functions_test.php`) und zusätzlich
> gegen eine Scratch-DB mit echten und fiktiven Mitgliedern/Tickets/Postfach-Meldungen/
> EEG-Stammdaten live verifiziert (u.a. `Stefanie Schwaiger` -> `Stef•••• •••••••••`, `Verbraucher
> 1` bleibt unmaskiert, ZVR-Nummer bleibt sichtbar).

> **Einmalig nach dem Update vom 06.09.2026** (Aktivitätslog + Beitrittsanträge maskiert, WLAN-Info
> ohne Klick sichtbar -- reine Code-Änderung, kein Migrations-/Setup-Skript nötig):
>
> **1. Aktivitätslog (`/admin/log`, `/admin/log/export`, `/api/v1/admin/log`):** die/der
> Handelnde (aus `users`) wird wie überall über `demoMaskUser()` maskiert. `beschreibung` ist
> dagegen freier Fließtext aus über 50 verschiedenen `logAudit()`-Aufrufstellen im ganzen Code
> (Mitgliedernamen, E-Mails, IBANs, ...) -- ein gezielter Textbaustein-Ersatz je Aufrufer wie bei
> `demoMaskNotification()` wäre hier nicht robust pflegbar, deshalb neue Funktion
> `demoMaskAuditLog()`: `beschreibung` wird für den Demo-Zugang komplett durch "Details
> ausgeblendet (Demo-Zugang)." ersetzt, Aktion/Objekttyp/EEG/Zeitpunkt bleiben sichtbar. Der
> Markdown-Export (`/admin/log/export`) fällt zusätzlich unter die generelle
> Datei-Download-Sperre (`denyDemoFileDownload()`, siehe oben).
>
> **2. Beitrittsanträge (`/portal/applications`, `/portal/applications/:id`):** eigene Tabelle
> `membership_applications` mit eigenen Spaltennamen (`iban`/`bic` statt `member_iban`/
> `member_bic`, `bezug_zaehlpunkt` statt `znr_bezug`, ...), deshalb neue Funktion
> `demoMaskApplication()` statt `demoMaskMember()`. Unterschriftsbilder (Beitritt + SEPA-Mandat)
> werden komplett ausgeblendet statt maskiert. Das PDF-Formular selbst
> (`/portal/applications/:id/formular`) war bereits über die Datei-Download-Sperre vom letzten
> Update abgedeckt.
>
> **3. WLAN-Info ohne Klick sichtbar** (Patrick, 23.08.2026, per Screenshot: "nicht darunter den
> kleinen Schriftzug 'WLAN-Info anzeigen'"): auf der Mitglied-Detailseite (`/portal/members/:id`)
> zeigte ein Klick auf "WLAN-Info anzeigen" bisher SSID/IP/WLAN-Passwort in einem `alert()`-Popup.
> Jetzt lädt `member_detail.php` diese Info für jeden Zählpunkt mit Zähler automatisch beim
> Öffnen der Seite per AJAX nach und zeigt sie direkt in der Tabelle an -- kein Klick, kein
> Popup mehr nötig. Die bestehende Sicherheitsvorkehrung bleibt dabei erhalten: das
> WLAN-Passwort landet weiterhin NICHT im initial vom Server gerenderten HTML, sondern kommt
> weiterhin über den separaten, authentifizierten Endpunkt
> `/portal/members/:id/metering-points/:mpid/wifi-info` -- nur eben automatisch statt erst nach
> einem Klick. Die dortige Demo-Maskierung (echte Mitglieder maskiert, fiktive Demo-Mitglieder
> unmaskiert, siehe Update vom 06.09.2026 weiter oben) ist davon unberührt und greift unverändert.

> **Einmalig nach dem Update vom 06.09.2026** (WLAN-Info-Popup zurückgebaut + für Demo-Zugang
> komplett ausgeblendet, Rechnungsliste maskiert -- reine Code-Änderung, kein Migrations-/
> Setup-Skript nötig):
>
> **1. WLAN-Info wieder Popup, für Demo-Zugang aber komplett unsichtbar** (Patrick, 23.08.2026:
> "das dann schon rechtlich jetzt nicht okay ist, dass ein Demo-Account das sieht [...] soll gar
> nicht sehen, dass es die Möglichkeit gibt" + "ich nämlich Platz sparen muss" -- die automatisch
> geladene Inline-Variante vom Update davor war ein Missverständnis): `member_detail.php` zeigt
> den Button "WLAN-Info anzeigen" (mit `alert()`-Popup wie ursprünglich) jetzt nur noch für
> Obmann/Platform-Admin -- `Auth::isDemo()` blendet den Button komplett aus, nicht nur den Inhalt,
> damit im Demo-Zugang nicht einmal erkennbar ist, dass WLAN-Zugangsdaten grundsätzlich
> nachsehbar wären. Der zugrundeliegende Endpunkt
> `/portal/members/:id/metering-points/:mpid/wifi-info` bleibt zusätzlich wie gehabt maskiert
> (Verteidigung in der Tiefe, falls er doch direkt aufgerufen wird).
>
> **2. Rechnungsliste (`/portal/billing/invoices`, `/portal/billing/invoices/:id/edit`):**
> Mitgliedernamen/E-Mail/IBAN/Mandatsreferenz jetzt über `demoMaskMembers()`/`demoMaskMember()`
> maskiert (Patrick, 23.08.2026: "bitte für zukünftige Rechnungen [...] auch wieder maskieren").
> Rechnungs-PDFs selbst waren bereits über die Datei-Download-Sperre vom vorletzten Update
> abgedeckt, SEPA-Sammellastschrift-Vorschau ebenso -- hier ging es nur um die bislang
> ungemaskte Listen-/Bearbeiten-Ansicht.

> **Einmalig nach dem Update vom 07.09.2026** (Mitglied-Bearbeiten-Formular für Demo-Zugang
> gesperrt, Namen in Support-Ticket-Nachrichten maskiert -- reine Code-Änderung, kein
> Migrations-/Setup-Skript nötig):
>
> **1. `/portal/members/:id/edit`:** dieses Formular zeigt echte Werte vorbefüllt in
> Eingabefeldern (IBAN, Adresse, Geburtsdatum, ...) -- eine spaltenweise Maskierung wie bei den
> reinen Anzeige-Seiten wäre hier nicht sinnvoll (verfälscht ein Formular, in dem ohnehin nicht
> gespeichert werden kann). Neuer genereller Helper `denyDemoPage(string $message)` (Refactor von
> `denyDemoFileDownload()`, das jetzt nur noch einen festen Text an ihn weiterreicht) zeigt
> stattdessen direkt die "Nur Lesezugriff"-Seite (Patrick, 24.08.2026: "/members/<id>/edit darf
> nicht verfügbar sein"). Der "Bearbeiten"-Button auf der Mitglied-Detailseite bleibt bewusst
> sichtbar (führt nur zur Sperr-Seite) -- Patricks Grundprinzip "alle Funktionen und Buttons
> sichtbar" gilt weiterhin, anders als beim WLAN-Info-Button (dort sollte nicht einmal die
> Möglichkeit erkennbar sein).
>
> **2. Support-Ticket-Nachrichten:** die bereits bestehende Maskierung des Ticket-Headers
> (`/portal/support/:id`) griff nicht auf die einzelnen Nachrichten im Thread durch -- `author_label`
> in `support_ticket_messages` ist freier Text (voller Name zum Zeitpunkt des Absendens, keine
> members-Fremdschlüssel-Spalte), Patrick per Screenshot: "steht drinnen trotzdem immer der volle
> Name". Neue Funktion `demoMaskSupportMessages()` maskiert sowohl Mitglied- als auch
> Verwaltungs-Nachrichten (`author_label = Auth::userName()`, ebenfalls ein echter Name) --
> eigene Nachrichten der beiden fiktiven Demo-Mitglieder bleiben unmaskiert.

> **Einmalig nach dem Update vom 07.09.2026** (Einspeisung-Diagramm zeigt jetzt Gesamterzeugung
> vs. gemeinschaftlich genutzten Anteil, neuer Monats-/Tages-Picker für beide
> Viertelstunden-Diagramme -- Patrick, 06.09.2026 [Folgetermin]: "Gleich wie bei den Verbrauchern
> zu den Einspeisern darstellen, wie viel sie einspeisen und wie viel davon in der
> Energiegemeinschaft verwendet wurde [...] gesamte Einspeisung [...] in Grau [...] was
> Energiegemeinschaftlich genutzt wurde bitte in Gelb" + "beim langsam hin- und herscrollen
> gefällt mir das nicht [...] über eine Eingabe oder über Pfeiltasten zu den Monaten springen
> [...] mit Zahlen [...] wenn Daten vorhanden sind [...] grün/gelb, wenn noch keine Daten
> vorhanden sind [...] Grau"):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260907.sql
> docker compose up -d --build
> ```
> **1. Neue EDA-Kennzahl-Spalte importiert:** `eda-parser/parser_interval.py` liest seither auch
> die dritte GENERATION-Spalte im "Energiedaten"-Sheet ("Gesamt-/Überschusserzeugung", bisher nur
> die ersten zwei Kennzahlen wurden gebraucht) als neue Spalte `kwh_erzeugung_gesamt` in
> `eda_interval_data` -- die eigene GESAMTE Erzeugung des Zählpunkts, im Unterschied zu
> `kwh_messung` (bei GENERATION gemeinschaftsweite Summe über ALLE Einspeiser, nicht
> mitgliedsspezifisch) und `kwh_gemeinschaft` (nur der über den Teilnahmefaktor zugeteilte,
> tatsächlich gemeinschaftlich genutzte Anteil). **Spaltenbeschriftung noch NICHT gegen eine
> echte Exportdatei verifiziert** (anders als die beiden bereits länger genutzten Spalten) --
> der Parser loggt jetzt aber eine Warnung ("Kennzahl-Spalte für kwh_erzeugung_gesamt nicht
> gefunden"), falls die tatsächliche Beschriftung abweicht, statt still ohne den neuen Wert zu
> importieren. Bei einer solchen Warnung: tatsächliche Spaltenbeschriftung in der XLSX-Datei
> prüfen und `TARGET_LABELS["GENERATION"]["kwh_erzeugung_gesamt"]` entsprechend anpassen.
>
> **2. Bereits importierte Tage bleiben ohne Gesamterzeugung, bis sie erneut hochgeladen
> werden** -- die neue Spalte wurde vorher nicht gelesen, ein rückwirkendes Befüllen passiert
> nicht automatisch. `/portal/my/einspeisung` erkennt das je Tag (`has_erzeugung_gesamt`) und
> zeigt für ältere Tage weiterhin die bisherige Einzel-Linien-Ansicht mit Hinweistext, für neu
> importierte Tage das neue gestapelte Diagramm (grau = Gesamterzeugung, gelb = gemeinschaftlich
> genutzter Anteil, gleiches Muster wie das bestehende Verbrauchs-Diagramm). Wer möchte, dass
> auch bereits hochgeladene Tage die Gesamtfläche zeigen, muss die jeweilige EDA-Datei einfach
> erneut über `/portal/eda/upload` hochladen (überlappende Zeiträume werden automatisch
> überschrieben, siehe bestehende Import-Logik).
>
> **3. Neuer Monats-/Tages-Picker** (`webapp/src/views/partials/interval_day_picker.php`, von
> `/portal/my/verbrauch` UND `/portal/my/einspeisung` gemeinsam genutzt) ersetzt das bisherige
> reine "Vortag"/"Folgetag"/`<input type="date">` -- zeigt den gewählten Monat als Zahlen-Raster
> (1 bis 28/29/30/31 je nach Monat), grün (Verbraucher) bzw. gelb (Einspeiser) hinterlegt für
> Tage MIT Daten, grau für Tage ohne. Monats-Wechsel per Pfeil-Buttons, `<input type="month">`
> ODER Pfeiltasten (nur wenn der Fokus nicht gerade in einem Eingabefeld liegt). Grundlage:
> neue Funktion `memberIntervalMonthAvailability()` (ein einfaches `SELECT DISTINCT time::date`
> je Monat, kein zusätzlicher Tabellen-Overhead). Kein Verhalten der App-API geändert -- die
> App bekommt seit diesem Update zusätzlich `has_erzeugung_gesamt`/`erzeugung_gesamt_w` in
> `/api/v1/production/interval` (siehe `docs/APP_API.md`), müsste aber selbst noch eine eigene
> native Monats-/Tages-Navigation umsetzen, falls gewünscht -- das war hier nicht Teil des
> Auftrags (Patricks Beschreibung "hin- und herscrollen" bezog sich auf das Web-Portal).
>
> **4. Nachbesserung (07.09.2026): dezentes Hintergrund-Gitter in beiden Diagrammen** (Patrick:
> "wäre beim Diagramm bei den Einspeisern und Beziehern noch interessant, wenn man im
> Hintergrund so ein graues Gitter einzeichnen würde, mit ein bisschen genauerer
> Zeitunterteilung, vielleicht im Stunden- oder im 2-Stunden-Takt. Das Gleiche auf der
> Leistungshöhe [...] in 10 Teilungen"): neuer gemeinsamer Partial
> `webapp/src/views/partials/interval_chart_grid.php` zeichnet senkrechte Linien alle 2 Stunden
> (12 Linien) und waagrechte Linien in 10 gleich große Abschnitte der Leistungsachse (9
> Trennlinien) -- `var(--gray-200)`, hinter den eigentlichen Flächen (verschwindet dadurch dort,
> wo die Fläche opak ist, genau wie bei den meisten Chart-Bibliotheken üblich). Muss direkt nach
> dem öffnenden `<svg>`-Tag eingebunden werden (vor den Flächen/Linien), erwartet die im Scope
> bereits berechneten `$x`/`$yFromW`/`$n`/`$maxW`/`$H`/`$padL` aus der jeweiligen Seite. Reine
> Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten `git pull && docker
> compose up -d --build` aktiv.
>
> **5. Nachbesserung (08.09.2026): jede Gitterlinie beschriftet** (Patrick: "Schreib auch bei
> jedem Gitterstreifen die Uhrzeit unten der x-Achse und bei der y-Achse auch bei jedem Streifen
> die Leistung in Watt, damit man das besser ablesen kann und nicht ausrechnen müsste"). Der
> Partial zeichnet jetzt zu jeder der 12 Zeitlinien (00:00, 02:00, ..., 22:00) und jeder der 11
> Leistungslinien (0 bis Maximum in 10 gleich großen Schritten) eine passende Beschriftung --
> ersetzt die bisherige, viel gröbere Beschriftung (nur 5 feste Uhrzeiten bzw. nur 0/Maximum),
> die vorher direkt in `my_verbrauch.php`/`my_einspeisung.php` gezeichnet wurde (jetzt entfernt,
> einzige Beschriftungsquelle ist der Partial, damit Linie und Zahl garantiert zusammenpassen).

> **Einmalig nach dem Update vom 08.09.2026** (zwei unabhängige Bugs behoben, beim Sichten der
> Server-Logs zu einer anderen Anfrage entdeckt -- reine Wartung, kein neues Feature):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260908.sql
> docker compose up -d --build
> ```
> **1. `audit_log` fehlte die Spalte `aktion`** -- JEDER `logAudit()`-Aufruf (Datei-Uploads,
> Mitglieder-Änderungen, Abrechnung, ...) schlug seit jeher mit
> `SQLSTATE[42703]: column "aktion" of relation "audit_log" does not exist` fehl. Kein Datenverlust
> und keine kaputte Funktionalität -- `logAudit()` ist bewusst fehlertolerant (try/catch, siehe
> Kommentar dort), die eigentliche Aktion lief immer normal durch, nur der Aktivitätslog-Eintrag
> ging verloren. Vermutliche Ursache: die Tabelle wurde auf diesem Server schon VOR
> `migrate_20260716.sql` (das sie per `CREATE TABLE IF NOT EXISTS` inkl. `aktion`-Spalte anlegt)
> in einer älteren Form angelegt, wodurch das `IF NOT EXISTS` seither nie griff. Migration fügt
> die fehlende Spalte nachträglich hinzu (idempotent -- auf Servern, wo sie schon existiert, ein
> reines No-Op).
>
> **2. Sidebar-Badge "Mitglieder" (ESP-Fehler-Anzahl) funktionierte nie** -- `PHP Warning:
> Undefined variable $membersWithEspError in portal.php`. Der Berechnungs-Block für alle
> Sidebar-Zähler (Neuanmeldungen, Postfach, Support, ESP-Fehler, ...) stand bisher NACH dem
> "Mitglieder"-Link, der `$membersWithEspError` aber schon vorher braucht -- die Variable
> existierte an der Stelle schlicht noch nicht. Fix: kompletten Berechnungs-Block an den Anfang
> des Verwaltungs-Menüs verschoben (vor den ersten Link, der eine der Variablen liest). Reine
> Code-Änderung, kein Migrations-/Setup-Skript nötig.

> **Einmalig nach dem Update vom 09.09.2026** (audit_log auf Patricks Server hatte noch ZWEI
> weitere, tiefer liegende Schema-Probleme über migrate_20260908.sql hinaus, außerdem: EDA-
> Intervallparser-Warnungen waren bei einem erfolgreichen Import bisher komplett unsichtbar --
> dadurch blieb "warum hat Daniel Roppers Einspeisung keine graue Gesamtfläche" lange ungeklärt):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260909.sql
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260910.sql
> docker compose up -d --build
> ```
> **1. `audit_log` fehlten NACH migrate_20260908.sql immer noch `entity_typ`, `beschreibung`,
> `ist_fehler`.** `\d audit_log` auf Patricks Server zeigte eine komplett andere, ältere
> Tabellenstruktur (`action`/`entity_type`/`details`/`actor_label`/`ip`/`aenderungen` statt
> `aktion`/`entity_typ`/`beschreibung`/`ist_fehler`) -- vermutlich Rest eines früh verworfenen
> Schema-Entwurfs. `migrate_20260908.sql` hatte nur `aktion` ergänzt, weil PostgreSQL die
> INSERT-Zielspaltenliste von links nach rechts prüft und beim ERSTEN unbekannten Namen abbricht
> (`aktion` steht als drittes in der Liste `community_id, user_id, aktion, entity_typ, ...` --
> die dahinterliegenden fehlenden Spalten kamen dadurch nie zum Vorschein). `migrate_20260909.sql`
> ergänzt die restlichen drei.
>
> **2. Selbst danach scheiterte jede Einfügung weiterhin** mit `null value in column "action" [...]
> violates not-null constraint` -- zwei Alt-Spalten aus demselben verworfenen Entwurf (`action`,
> `entity_type`) waren `NOT NULL` OHNE Default, der aktuelle Code befüllt sie aber nie (nur
> `aktion`/`entity_typ`). `migrate_20260910.sql` entfernt den `NOT NULL`-Zwang auf beiden
> (Spalten/eventuell vorhandene historische Werte bleiben unangetastet). Erst danach lief
> `logAudit()` auf diesem Server tatsächlich fehlerfrei durch -- zu erkennen u.a. daran, dass der
> zuvor NEUESTE Audit-Log-Eintrag überhaupt vom 21.06.2026 stammte (jede Protokollierung seither
> war lautlos gescheitert, ohne dass irgendeine echte Funktion davon betroffen war).
>
> **3. EDA-Intervallparser: `log.warning()` landete bei einem ERFOLGREICHEN Import nirgends.**
> `EdaParserRunner::runInterval()` (`webapp/src/EdaParserRunner.php`) verwirft `stderr` bei
> Erfolg komplett -- nur bei einem fehlgeschlagenen Lauf fließt es in die Fehlerdiagnose ein.
> Warnungen aus `IntervalXlsxDataSource.load()` (u.a. genau die "Kennzahl-Spalte für
> kwh_erzeugung_gesamt nicht gefunden"-Warnung aus dem 07.09.2026-Update) waren dadurch bei
> jedem erfolgreichen Import unsichtbar -- weder im Audit-Log noch auf der Upload-Ergebnisseite
> noch in `docker compose logs`, obwohl genau diese Seite (`eda_upload.php`) `warnings` pro
> Zeile längst anzeigt. Fix: `LoadResult` trägt jetzt eine eigene `warnings`-Liste,
> `import_to_db()` übernimmt sie in ihre bestehende `warnings`-Liste (landet dadurch in
> `eda_interval_imports`, im Audit-Log UND direkt auf der Upload-Ergebnisseite). Die Warnung
> nennt jetzt zusätzlich die tatsächlich in der Datei gefundenen Spaltenbezeichnungen.
>
> **4. Dadurch sofort gefunden: `kwh_erzeugung_gesamt`-Spaltenname war falsch geraten.** Die im
> 07.09.2026-Update eingetragene Annahme `"gesamt-/überschusserzeugung"` (MIT Bindestrich vor dem
> Schrägstrich) war nie gegen eine echte Exportdatei verifiziert worden. Patricks erster echter
> Test (09.09.2026, Datei für Daniel Roppers Zählpunkt) zeigte über die neue Warnung sofort die
> tatsächliche Bezeichnung: `"Gesamt/Überschusserzeugung, Gemeinschaftsüberschuss [kWh]"` -- OHNE
> Bindestrich. `TARGET_LABELS["GENERATION"]["kwh_erzeugung_gesamt"]` korrigiert auf
> `"gesamt/überschusserzeugung"` (Substring-Match, kollisionsfrei gegen die drei übrigen
> GENERATION-Spalten verifiziert). **Wer die Gesamterzeugung schon vor diesem Fix importiert
> hat, muss die jeweilige Datei einmal erneut über `/portal/eda/upload-interval` hochladen** --
> überlappende Zeiträume werden automatisch überschrieben.
>
> **Merksatz für ähnliche Fälle:** bei "Parser/Import lief angeblich erfolgreich durch, aber ein
> erwarteter Wert fehlt trotzdem" IMMER zuerst prüfen, ob eine `log.warning()`-Meldung im
> Erfolgsfall überhaupt irgendwo sichtbar gemacht wird (stdout/JSON-Ergebnis, nicht nur stderr) --
> sonst bleibt die eigentliche Ursache (hier: falsch geratener Spaltenname) unsichtbar, obwohl der
> Code sie technisch längst "wusste".

> **Einmalig nach dem Update vom 31.08.2026** (EDA-Intervallparser: GENERATION-Spaltenzuordnung
> für "Meine Einspeisung" grundlegend korrigiert -- der Fix vom 09.09.2026 oben hatte die
> Sichtbarkeit hergestellt, aber die zugrundeliegende Spaltenzuordnung war zusätzlich inhaltlich
> falsch):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260911.sql
> docker compose up -d --build
> ```
> Auch nach dem Fix vom 09.09.2026 (Spaltenname korrigiert, keine Warnung mehr, Spalte wird
> gefunden) zeigte "Meine Einspeisung" bei Daniel Ropper weiterhin keine graue Gesamtfläche.
> Patrick hat daraufhin die beiden echten Exportdateien direkt geteilt -- Analyse mit openpyxl
> gegen alle 6 Zählpunkte / 2.688 Zeilen je Zählpunkt zeigte: die Spalte "Erzeugung lt. Messung
> entsprechend dem Teilnahmefaktor und EC-ID" (bisher als `kwh_gemeinschaft`, "nur der über den
> Teilnahmefaktor zugeteilte, reduzierte Anteil") ist in JEDER geprüften Zeile IDENTISCH zu
> "Gesamte gemeinschaftliche Erzeugung" -- entgegen dem Namen also bereits die GESAMTE Erzeugung
> des Zählpunkts, kein reduzierter Anteil. Die ursprünglich für "Gesamterzeugung" angenommene
> Spalte ("Gesamt-/Überschusserzeugung, Gemeinschaftsüberschuss") ist dagegen in JEDER Zeile
> beider Dateien leer -- vom Netzbetreiber nie befüllt. Tatsächlich befüllt und bisher komplett
> ungenutzt: eine vierte Spalte "Restüberschuss bei EG und je ZP" -- in allen 2.688 geprüften
> Zeilen kleiner-gleich der Teilnahmefaktor-Spalte, also der ans Netz abgegebene, NICHT
> gemeinschaftlich genutzte Rest. Neue Berechnung in `eda-parser/parser_interval.py`:
> `kwh_erzeugung_gesamt` = Teilnahmefaktor-Spalte direkt, `kwh_gemeinschaft` (der tatsächlich
> gemeinschaftlich genutzte, gelbe Anteil) = Teilnahmefaktor-Spalte minus Restüberschuss. Gegen
> beide echten Exportdateien verifiziert: 0 Verletzungen von `gemeinschaft <= gesamt`.
> **Wer die Gesamterzeugung schon vor diesem Fix importiert hat (auch nach dem 09.09.2026-Fix),
> muss die jeweilige Datei einmal erneut über `/portal/eda/upload-interval` hochladen** --
> überlappende Zeiträume werden automatisch überschrieben. **Merksatz:** bei EDA-Exportspalten,
> deren Name eine "Reduktion"/"Zuteilung" suggeriert (hier "...entsprechend dem
> Teilnahmefaktor..."), nicht ungeprüft von der Namensbedeutung auf den tatsächlichen Inhalt
> schließen -- ein direkter Blick in eine echte Exportdatei (mehrere Zählpunkte/Zeilen
> vergleichen) ist zuverlässiger als eine plausible Spaltenbeschriftung.

> **Einmalig nach dem Update vom 24.08.2026** (Energiefluss-Grafik neu gezeichnet, geometrisch
> statt mit starren CSS-Connectors -- reine Code-Änderung, kein Migrations-/Setup-Skript nötig):
> `webapp/src/views/partials/energy_flow.php` (gemeinsam genutzt von `manager_dashboard.php` und
> `member_dashboard.php`) zeichnet die Verbindungslinien + animierten Energie-Impulse zwischen
> PV-/Netz-/Verbrauch-Kreisen und dem EEG-Knoten als SVG, per JS aus den tatsächlichen
> Kreis-Positionen/-Radien berechnet (`getBoundingClientRect()`), statt fixer CSS-Connector-Divs
> mit Lücke zum Kreisrand (Patrick, 24.08.2026, nach Vorbild der Fronius-Energiefluss-Darstellung:
> "Die Animation darf nicht erst mehrere Pixel/Abstände außerhalb des Kreises beginnen").
> **Ausschließlich gerade Linien** -- eine erste Fassung hatte die PV-Verbindung noch als
> Bezier-Kurve um den Text "676 W"/"PV-Erzeugung" herumgeführt, das wurde von Patrick im selben
> Update wieder verworfen ("ABSOLUT KEINE KURVEN [...] Die Verbindung soll immer die direkte
> kürzeste gerade Strecke [...] sein"): die Linie läuft jetzt bewusst gerade durch den Text
> hindurch, der Text bleibt unverändert an seiner Position, nur unter der Linie (z-index).
> **Genau EIN Energie-Impuls je aktiver Verbindung** (nicht mehrere gleichzeitig) -- bewegt sich
> von Kreisrand zu Kreisrand (~1s), verschwindet vollständig, macht exakt 0,5s Pause, startet neu
> ("Impuls → Ziel → verschwinden → 0,5 s Pause → Impuls → ..."). Technisch über SVG
> `<animateMotion>`/`<mpath>` mit `begin="0s;<eigene-id>.end+0.5s"` gelöst -- ein
> Standard-SMIL-Idiom für eine sich selbst wiederholende Animation mit Pause zwischen den
> Durchläufen (`repeatCount="indefinite"` kennt keine Pause zwischen Wiederholungen). Richtung
> aus den tatsächlichen Leistungswerten abgeleitet (PV->EEG, EEG->Verbrauch, Netz<->EEG je nach
> Vorzeichen), keine Animation bei 0 W. Farben/Typografie/Kreisgrößen/Layout unangetastet.
> Beide Fassungen vor dem jeweiligen Commit mit Playwright gegen das echte `app.css` gerendert
> und verifiziert -- bei der zweiten Fassung zusätzlich das SMIL-Timing selbst per
> `page.evaluate()`-Polling (nicht nur Screenshots) auf exakt 1s Bewegung + 0,5s Pause geprüft.
> **Netz/Verbrauch strikt waagrecht** (dritte Nachbesserung, selbes Update, Patrick: "das schiefe
> gefällt mir nicht"): beide Linien nehmen jetzt bewusst die Y-Koordinate des EEG-Knotens als
> gemeinsame Höhe (`trimHorizontal()`), statt der individuell gemessenen Kreis-Mitte -- letztere
> konnte durch unterschiedlich hohe Beschriftungen um ein, zwei Pixel abweichen und die Linie
> dadurch leicht schräg wirken lassen. Per `getAttribute('d')`-Vergleich verifiziert (y1 === y2).
>
> **Wichtigster Fund (selbes Update): der eigentliche Grund für die leere öffentliche
> Live-Anzeige war ein TimescaleDB-SkipScan-Bug, nicht (nur) die DB-Rolle** -- siehe "Bekannte
> Probleme" weiter oben für die volle Diagnose und den Fix (JOIN statt `NOT IN (SELECT ...)`
> in `/api/live/:slug`).
>
> **Zusätzlich (selbes Update): Live-Anzeige zeigt bei einem Fehler jetzt eine sichtbare
> Meldung statt stillschweigend nichts zu tun.** `webapp/src/views/pages/live.php` (öffentliche
> `/live`-Suchseite) ließ den Nutzer bisher ohne jeden Hinweis im Unklaren, wenn `/api/live/:slug`
> fehlschlug (Patrick, 24.08.2026: Namen eingetippt, aber Anzeige blieb einfach leer). Zwei Fixes:
> (1) Enter im Suchfeld lädt jetzt direkt bei genau einem Treffer oder exakter
> Namensübereinstimmung, auch ohne auf einen Dropdown-Eintrag zu klicken; (2) ein fehlgeschlagener
> Abruf zeigt jetzt eine Fehlermeldung an (den Fehlertext der Route, falls JSON, sonst
> "Fehler `<Statuscode>`") statt nichts anzuzeigen. Das deckt aber NICHT jeden Fall ab: bei einer
> unbehandelten PHP-Exception in der Route liefert `index.php`s globaler `set_exception_handler`
> eine generische HTML-Fehlerseite statt JSON zurück (deren "Technische Details"-Zeile zusätzlich
> nur für eingeloggte Nutzer sichtbar ist) -- die Live-Seite zeigt in diesem Fall nur "Fehler 500",
> der tatsächliche Exception-Text steht dann ausschließlich in `docker compose logs webapp`
> (`error_log()`-Zeile mit Präfix `[unhandled]`/`[fatal]`).
>
> **Vierte Nachbesserung (selbes Update): Chart.js lokal eingebunden statt vom CDN.** War die
> eigentliche, dritte Ursache für die weiterhin leere Live-Anzeige im Browser (Backend laut
> `curl` bereits korrekt) -- die eigene CSP blockierte das externe `<script>`-Tag. Volle
> Diagnose + Fix siehe "Bekannte Probleme" oben ("Live-Anzeige [...] zeigt keine Daten", Punkt 3).
>
> **Fünfte Nachbesserung (selbes Update): Kreis-Mittelpunkte von Netz/Verbrauch korrekt auf Höhe
> der EEG-Linie ausgerichtet** (Patrick, 24.08.2026: "Bitte die Kreise so weit runter, dass sie
> mit dem Mittelpunkt auf Höhe der Linie sind. [...] so sieht es ja gar nicht gleich aus"). Bisher
> zentrierte `.eflow-middle` (`align-items:center`) die komplette Kreis+Wert+Label-Säule als
> Ganzes -- beim EEG-Hub (nur ein Kreis, kein Text darunter) fällt Kreis-Mitte und Säulen-Mitte
> zusammen, bei Netz/Verbrauch (Kreis + Wert + Label darunter) liegt die Kreis-Mitte dadurch
> spürbar über der Säulen-Mitte, sichtbar als Linie, die nicht durch die Kreis-Mitte lief. Fix:
> Wert+Label (neuer Wrapper `.eflow-text`) per `position:absolute` unterhalb des Kreises aus dem
> Höhen-Fluss herausgenommen -- `.eflow-node` besteht layouttechnisch dadurch nur noch aus dem
> Kreis selbst, exakt wie `.eflow-hub`, wodurch `align-items:center` jetzt wirklich die
> Kreis-MITTELPUNKTE zueinander ausrichtet. Der frei werdende Platz darunter wird über
> `margin-bottom` in rem reserviert (kein Bezug zu den Pixelwerten der Animation). Per Playwright
> geometrisch verifiziert: `getBoundingClientRect()`-Mittelpunkte von Netz-/Hub-/Verbrauch-Kreis
> exakt deckungsgleich (Differenz 0,00px) in beiden getesteten Szenarien.
>
> **Sechste Nachbesserung (selbes Update): synchronisierte Zwei-Phasen-Impulse statt
> unabhängiger Einzel-Verbindungen** (Patrick, 24.08.2026: "was noch cool wäre ist, dass zuerst
> alle Energieflüsse rein in die EEG gehen, und dann nach den 0,5 sec. alle Flüsse raus gehen" --
> mit zwei Beispielen: Einspeisung ins Netz = PV→EEG zuerst, dann gemeinsam EEG→Netz UND
> EEG→Verbrauch; zu wenig Eigendeckung = PV→EEG UND Netz→EEG gemeinsam zuerst, dann
> EEG→Verbrauch). Jede Verbindung kettet ihren Impuls weiterhin per SMIL an ihre EIGENE id
> (`begin="<startOffset>s;<eigene-id>.end+2s"`, dasselbe bewährte Selbstreferenz-Idiom wie zuvor)
> -- "rein"-Verbindungen (PV immer, Netz bei Bezug) bekommen `startOffset=0`,
> "raus"-Verbindungen (Verbrauch immer, Netz bei Einspeisung) `startOffset=1.5`. Da ALLE
> Verbindungen gegen dieselbe Dokument-Zeitachse starten, laufen gleich-phasige Verbindungen
> zwangsläufig exakt synchron, ohne dass eine Verbindung auf eine andere verweisen müsste.
> **Stolperstein dabei:** ein erster Versuch mit einem gemeinsamen, separat per JS erzeugten
> unsichtbaren "Zeitgeber-Element" (ein `<animate>` auf einem verborgenen r=0-Kreis), an das sich
> alle Impulse einer Phase per `begin="zeitgeber-id.begin"` anhängen, blieb in Chromium komplett
> wirkungslos -- die referenzierenden Impulse feuerten nie, mit Playwright-Zeitstempel-Polling
> zweifelsfrei bestätigt (Opacity blieb über 6,5s durchgehend 0). Vermutlich eine Einschränkung
> von Chromiums SMIL-Sync-Base-Auflösung bei Querverweisen zwischen zwei zur Laufzeit per
> `appendChild()` neu eingefügten Elementen. Bewusst NICHT so umgesetzt, stattdessen der oben
> beschriebene Ansatz mit parametrisiertem Start-Offset -- **Merksatz:** SMIL-Selbstreferenz
> (Element verweist auf sein EIGENES `.end`-Ereignis) ist in Chromium robust, Querverweise
> zwischen zwei UNABHÄNGIG erzeugten dynamischen Elementen (`id.begin`/`id.end` eines ANDEREN
> Elements) dagegen nicht verlässlich -- im Zweifel lieber mehrere synchron startende
> Selbstreferenz-Ketten mit identischem Start-Offset statt einer gemeinsamen Zeitgeber-Referenz.
> Per Playwright-`page.evaluate()`-Polling verifiziert: PV+Netz feuern in der Defizit-Szene exakt
> gleichzeitig (identische Opacity-Werte bei jeder Stichprobe), Netz+Verbrauch entsprechend in
> der Überschuss-Szene, beide Phasen exakt alle 3s (0s/3s/6s bzw. 1,5s/4,5s/7,5s).
>
> **Siebte Nachbesserung (selbes Update, danach korrigiert -- siehe Achte Nachbesserung): Logo im
> Dark-Mode zeigte scheinbar weiterhin das Light-Mode-Logo** (Patrick, 24.08.2026: "Kann es sein,
> dass im Darkmode auch das Logo vom light mode genommen wird. Wir haben aber ein eigens.").
> CSS-Umschaltung (`[data-theme="dark"]`) und die PHP-Route `/logo-:variant.png` waren beide
> bereits korrekt. Erste Vermutung -- fehlendes Cache-Busting bei `<img src="/logo-dark.png">`
> (Route setzt `Cache-Control: public, max-age=3600`, URL blieb bei jedem Upload gleich) -- war
> real und sinnvoll (Fix: neue Helper-Funktion `logoAssetUrl()` hängt seither `?v=<filemtime>`
> an, `base.php`/`portal.php` binden das Logo jetzt darüber ein), löste Patricks eigentliches
> Symptom aber NICHT: der Cache-Bust griff nie, weil der erneute Logo-UPLOAD selbst in Safari
> fehlschlug (Fehlermeldung nie beim Server angekommen) -- siehe Achte Nachbesserung für die
> tatsächliche Ursache und den Fix.
>
> **Achte Nachbesserung (24.08.2026, nach erneutem Test): tatsächliche Ursache war ein
> Safari-spezifischer Upload-Fehler, keine Serving-/Cache-Frage.** Patrick, per Screenshot: Safari
> zeigt beim erneuten Logo-Upload "Safari kann die Seite nicht öffnen [...] request body stream
> exhausted (NSURLErrorDomain:-1021)" -- die neue Datei kommt dadurch NIE beim Server an, die
> alte bleibt liegen, was wie ein hartnäckiger Cache-/Serving-Bug aussieht, aber keiner ist.
> Volle Diagnose + Fix (`uploadRedirect()`-Helper statt `header('Location: ...')` in
> Upload-Handlern) siehe "Bekannte Probleme" oben ("Datei-Upload in Safari schlägt mit 'request
> body stream exhausted' fehl").

> **Einmalig nach dem Update vom 02.-04.10.2026** (Abrechnungs-Fixes vor der Q3-Freigabe --
> Rechnungsdatum/Fälligkeit an die Freigabe gekoppelt, Rechnungen nach Freigabe eingefroren,
> Lösch-Schutz für freigegebene Läufe, SEPA-Sammelüberweisung für Gutschriften, Rechnungs-Mail
> mit PDF-Anhang bei Freigabe -- siehe `docs/VORFAELLE.md`, Abschnitt "Rechnungsnummern pro EEG
> statt plattformweit", für die Geschichte der zwischenzeitlich geänderten und wieder
> zurückgesetzten Rechnungsnummern-Eindeutigkeit):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261002.sql
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261003.sql
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261004.sql
> docker compose up -d --build
> ```
> Alle drei Migrationen sind idempotent und können auch auf einem bereits laufenden System ohne
> Downtime nacheinander eingespielt werden (bauen nur Spalten/Constraints/eine Mail-Vorlage auf,
> keine Daten werden gelöscht/umgeschrieben). `migrate_20261002.sql` legt dabei kurzzeitig auch
> eine inzwischen durch `migrate_20261003.sql` wieder entfernte Constraint an -- beide müssen in
> dieser Reihenfolge laufen, nicht nur die neuere allein.
>
> **Rechnungs-Mail mit PDF-Anhang (neu seit 04.10.2026):** bei jeder Freigabe eines
> Abrechnungslaufs bekommt jetzt JEDES Mitglied mit E-Mail-Adresse UND erteilter Zustimmung
> ("Zustellung von Rechnungen [...] per E-Mail") automatisch eine Mail mit der Rechnung als
> PDF-Anhang -- unabhängig vom Saldo (Forderung, Gutschrift oder 0,00 €). Vorher ging bei der
> Freigabe nur an Mitglieder mit einzuziehendem Saldo die separate SEPA-Vorabinfo raus,
> Mitglieder mit Gutschrift oder ohne App-Login erfuhren von ihrer Rechnung nie automatisch.
> Vorlage anpassbar unter Platform-Admin → Einstellungen → E-Mail-Vorlagen → "Rechnung verfügbar
> (bei Freigabe)". Kein weiterer Schritt nötig, läuft automatisch mit der nächsten Freigabe.

> **Einmalig nach dem Update vom 05.10.2026** (Messe-/Präsentations-Demo von Kommandozeilen-
> Skripten auf einen dauerhaften Hintergrund-Schalter umgestellt -- siehe `CLAUDE.md`,
> Abschnitt "Messe-/Präsentations-Demo"):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261005.sql
> docker compose up -d --build
> ```
> Danach einfach in den Obmann-Einstellungen (ganz oben bei "Stammdaten") die Checkbox
> "Simulierte Werte anzeigen" setzen -- kein weiterer Schritt nötig, der `mqtt-subscriber`-
> Container übernimmt den Rest automatisch. Die früheren Skripte `scripts/messe_demo_setup.php`,
> `scripts/messe_demo_simulator.py`, `scripts/messe_demo_teardown.php` sind entfernt (ersetzt
> durch `demo_simulation_loop()` in `mqtt-subscriber/main.py`).

> **Einmalig nach dem Update vom 04.10.2026 -- WICHTIG, sonst bleiben alle LaTeX-Vorlagen
> eingefroren** (siehe `docs/VORFAELLE.md`, "Vorlagen-Fixes erreichten den Server nie"): das
> persistente Volume `/opt/eeg/latex-templates` enthält seit dem allerersten Start Kopien ALLER
> Standard-Vorlagen (Beitrittserklärung, Bezugs-/Einspeisevereinbarung, Rechnung) -- diese hatten
> bisher IMMER Vorrang vor der im Image mitgelieferten, aktuellen Fassung, auch wenn nie jemand
> sie über die Admin-Oberfläche (`/admin/templates`) tatsächlich angepasst hat. Ab diesem Update
> fällt `latex-service` zwar automatisch auf die aktuelle Vorlage zurück, SOBALD die Datei im
> Volume fehlt -- die bereits dort liegenden, eingefrorenen Kopien müssen dafür aber einmalig
> von Hand entfernt werden (kein Code kann das von außen nachholen):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> sudo mkdir -p /opt/eeg/latex-templates/_alte-vorlagen-backup-20261004
> sudo mv /opt/eeg/latex-templates/beitrittserklaerung_formular.tex \
>         /opt/eeg/latex-templates/bezugsvereinbarung.tex \
>         /opt/eeg/latex-templates/einspeisevereinbarung.tex \
>         /opt/eeg/latex-templates/_alte-vorlagen-backup-20261004/
> docker compose up -d --build
> ```
> **Korrektur (04.10.2026, nach Rückfrage bei Patrick):** hier stand ursprünglich ein
> `mv .../*.tex ...`-Glob, der ALLE `.tex`-Dateien verschiebt -- also auch `rechnung.tex`.
> Patrick hat aber bestätigt, dass `rechnung.tex` tatsächlich eine bewusst über
> `/admin/templates` hochgeladene, eigene Anpassung ist (erkennbar am deutlich neueren mtime als
> die drei übrigen Vorlagen). Der Befehl nennt die drei betroffenen Dateien deshalb jetzt
> explizit statt eines Globs, damit `rechnung.tex` sicher unberührt bleibt. Außerdem jetzt mit
> `sudo`: `/opt/eeg/latex-templates` gehört dem Container-User (uid/gid 82), nicht dem
> SSH-Login-User -- ohne `sudo` schlagen `mkdir`/`mv` sonst mit "Permission denied" fehl, wie bei
> Patricks erstem Versuch.
>
> Verschiebt (statt löscht) die drei .tex-Dateien in einen Backup-Unterordner -- falls eine davon
> doch einmal bewusst angepasst wurde, liegt sie dort weiterhin griffbereit und kann bei Bedarf
> gezielt wieder über dieselbe Admin-Seite hochgeladen werden. Nach diesem einmaligen Schritt
> ziehen künftige `git pull && docker compose up -d --build`-Durchläufe Vorlagen-Änderungen
> automatisch nach, ohne dass das je wieder manuell nachgeholt werden muss -- Logo/Hero-Banner/
> Templates, die tatsächlich über `/admin/templates` hochgeladen wurden (inkl. `rechnung.tex`),
> bleiben davon unberührt.
>
> **Nachbesserung (04.10.2026): zusätzlich Browser-Cache leeren/warten.** Nach obigem Schritt
> blieb die Unterschrift in Patricks nächstem Test trotzdem noch über der Linie -- Ursache war
> ein zweiter, unabhängiger Bug: `password-toggle.js`/`signature-pad-trim.js` hatten in
> `base.php`/`portal.php` keinen Cache-Bust-Parameter, nginx liefert `.js`-Dateien aber mit
> `Cache-Control: public, immutable; expires 30d` aus (siehe `docs/VORFAELLE.md`). Mit dem
> Update vom 04.10.2026 (zweiter Teil) ist das behoben (`?v=<?= @filemtime(...) ?>` ergänzt) --
> nach `git pull && docker compose up -d --build` reicht ein normaler Seitenaufruf, der Browser
> lädt die neue Version automatisch über die geänderte URL nach, ein manuelles Cache-Leeren ist
> nicht nötig.

> **Einmalig nach dem Update vom 09.10.2026 -- zwei unabhängige Schritte:**
>
> **1. Hero-Banner-Foto einmal neu hochladen (falls eines hinterlegt ist).** Das Hero-Banner
> wird seit diesem Update als `hero-banner.jpg` statt `hero-banner.png` gespeichert (siehe
> `docs/VORFAELLE.md`, "Hero-Banner-Foto lädt weiterhin langsam") -- ein eventuell bereits
> hochgeladenes Foto liegt danach unter dem alten Dateinamen und wird nicht mehr gefunden
> (Startseite zeigt dann wieder die mitgelieferte SVG-Illustration, kein Fehler, nur das eigene
> Foto fehlt). Einfach unter Platform-Admin → Dateien → Hero-Banner (Startseite) das Foto
> einmal neu hochladen/zuschneiden, dann passt es wieder dauerhaft.
>
> **2. Datenbank-Migrationen einspielen** (neue Tabellen `community_live_stats`/
> `community_power_minutely` für die Live-Anzeigen-Performance, siehe `docs/VORFAELLE.md`, sowie
> `users.founder_admin` fürs Ersteller-Admin/Unteradmin-System):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261009.sql
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261009b.sql
> docker compose up -d --build
> ```
> `migrate_20261009.sql` markiert automatisch den bisher einzigen Platform-Admin (dich) als
> Ersteller-Admin -- kein weiterer Schritt nötig, außer du willst gleich danach unter
> Platform-Admin → Benutzer & Rollen → "Neuen Platform-Admin einladen" deine Diplomarbeits-
> Kollegen als Unteradmins einladen.

> **Einmalig nach dem Update vom 16.10.2026** (Billing-Vollständigkeitsfix + Rollen-Erinnerung
> fürs Login, siehe `docs/VORFAELLE.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261016.sql
> docker compose up -d --build
> ```
> Neue Spalten `users.last_active_community_id`/`last_active_role`/`last_active_member_id` --
> ab dem nächsten Rollenwechsel merkt sich die Plattform, welche Rolle zuletzt aktiv war, und
> stellt sie beim nächsten Login automatisch wieder her (vorher: nach JEDEM Login immer zurück
> auf Platform-Admin, falls vorhanden). Rein additiv, kein Datenverlust, keine weitere manuelle
> Aktion nötig.

> **Einmalig nach dem Update vom 18.10.2026** (SEPA-Mandatsunterschriftsdatum, siehe
> `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261018.sql
> docker compose up -d --build
> ```
> Neue Spalte `members.mandat_unterschrift_datum` -- rein additiv, kein Datenverlust, keine
> weitere manuelle Aktion nötig. Betrifft nur Mitglieder, bei denen die tatsächliche
> Mandatsunterschrift vom Registrierungsdatum abweicht (im Mitglied-Formular unter
> „Bankverbindung" nachtragbar, optional).

> **Einmalig nach dem Update vom 18.10.2026 (zweiter Teil des Tages) -- akademische Titel
> vorgestellt/nachgestellt getrennt + Rechnungslayout** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261018b.sql
> docker compose up -d --build
> ```
> Neue Spalten `members.titel_vor`/`titel_nach` (und dieselben zwei auf
> `membership_applications` fürs Online-Beitrittsformular) -- das bisherige, einzelne
> `titel`-Feld wurde immer VOR dem Namen ausgegeben, auch bei nachgestellten akademischen Graden
> (z.B. "BA Kerstin Huber" statt korrekt "Kerstin Huber, BA"). Die Migration übernimmt
> bestehende `titel`-Werte automatisch: eindeutig nachgestellte Grade (BA, BSc, BEd, Bakk., MA,
> MSc, MEd, MBA, MAS, LL.B., LL.M., PhD) wandern nach `titel_nach`, alles andere (Dr., Mag.,
> Ing., Prof., ...) nach `titel_vor` -- rein additiv, kein Datenverlust, das alte `titel`-Feld
> bleibt unangetastet stehen. Kerstin Huber (KdNr 10013) wird dabei explizit auf `titel_nach =
> 'BA'` korrigiert, unabhängig vom generischen Muster. Keine weitere manuelle Aktion nötig --
> `formatMemberName()` (neu in `webapp/src/functions.php`) baut den vollständigen Namen ab
> sofort überall einheitlich aus beiden Feldern zusammen (Rechnungs-PDF, E-Mails,
> Mitgliederlisten); die SEPA-Kontoinhaber-Namen in der pain.008/pain.001-XML bleiben bewusst
> einfach (nur `titel_vor`, kein nachgestellter Titel mit Komma).

> **Einmalig nach dem Update vom 18.10.2026 (dritter Teil des Tages) -- "Teilnahme ab" aus dem
> echten EDA-Zeitraum statt dem Beitrittsdatum** (siehe `docs/VORFAELLE.md`,
> "„Teilnahme ab" auf der Rechnung stimmte bei 8 von 11 Rechnungen nicht mit EDA überein"):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261018c.sql
> docker compose up -d --build
> ```
> Neue Spalten `eda_measurements.teilnahme_von`/`invoice_items.teilnahme_ab` (beide DATE,
> additiv, kein Datenverlust). **Danach zusätzlich nötig, sonst bleibt „Teilnahme ab" bei bereits
> importierten Monaten leer:** die EDA-Dateien für Juli, August und September 2026 unter
> `/portal/eda/upload` noch einmal hochladen (der alte Parser hat das Zeitraum-Anfangsdatum nie
> gespeichert, ein Re-Import ist die einzige Möglichkeit, es nachträglich zu erfassen -- für noch
> nicht freigegebene Läufe jederzeit möglich). Anschließend auf `/portal/billing` die betroffenen
> Entwürfe neu berechnen (NICHT freigeben, falls es sich noch um Entwürfe handelt).

> **Einmalig nach dem Update vom 18.10.2026 (vierter Teil des Tages) -- Jahresübersicht ohne
> Netto/USt-Spalten für Kleinunternehmer, Grammatik-Fix "1 Monat"/"X Monate":**
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose up -d --build
> ```
> Rein additiv, keine Migration nötig.
>
> **Wichtig, unabhängig von diesem konkreten Update:** falls Rechnungslayout-Änderungen
> („Summe"/"Summe netto", Minuszeichen, "(anteilig, …)") auf dem Server weiterhin NICHT
> ankommen, obwohl `git pull` + `--build` gelaufen sind -- siehe `CLAUDE.md`, Abschnitt "LaTeX-
> Vorlagen: persistentes Volume überdeckt jeden Git-Deploy". Kurzfassung: `ls -la
> /opt/eeg/latex-templates/` prüfen, eine dort liegende alte `rechnung.tex` überdeckt die
> aktuelle Vorlage dauerhaft und muss gelöscht (oder über `/admin/templates` neu hochgeladen)
> werden.

> **Einmalig nach dem Update vom 18.10.2026 (fünfter Teil des Tages) -- SEPA-Unterstrich-Fix
> (Bank-Ablehnung wegen EndToEndId), Ausführungsdatum-Auswahl beim SEPA-Download, Fälligkeit auf
> nächsten Bankarbeitstag** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261018d.sql
> docker compose up -d --build
> ```
> Neue Spalten `billing_runs.sepa_collection_date_used`/`sepa_transfer_date_used` (beide DATE,
> additiv, kein Datenverlust) -- merken sich das beim letzten SEPA-XML-Download gewählte
> Ausführungsdatum je Abrechnungslauf, für die Vorauswahl im neuen Auswahl-Pop-up. Keine weitere
> manuelle Aktion nötig: die SEPA-Sanitizer-Korrektur (Unterstrich → Bindestrich, Umlaute
> transliteriert) und die automatische Fälligkeits-Verschiebung auf den nächsten Bankarbeitstag
> greifen ab dem nächsten SEPA-Download bzw. der nächsten Rechnungsfreigabe automatisch, ohne
> etwas an bereits erzeugten Dateien/eingefrorenen Rechnungen zu ändern.

> **Einmalig nach dem Update vom 18.10.2026 (sechster Teil des Tages) -- strukturierte
> Postadresse in SEPA-XML-Dateien** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose up -d --build
> ```
> Rein additiv, keine Migration nötig -- nutzt die ohnehin vorhandenen `members.address/zip/city`
> bzw. `communities.address`. Keine weitere manuelle Aktion nötig.

> **Einmalig nach dem Update vom 18.10.2026 (siebenter Teil des Tages) -- SEPA-Sammelüberweisung
> auf pain.001.001.09 umgestellt** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose up -d --build
> ```
> Keine Migration nötig -- reine Format-Umstellung der erzeugten XML-Datei (anderer Namespace,
> `<BICFI>` statt `<BIC>`, `<ReqdExctnDt>` mit verschachteltem `<Dt>`). Beim nächsten
> SEPA-Sammelüberweisung-Download prüfen, ob George/Sparkasse die Datei weiterhin anstandslos
> annimmt (lokal bereits gegen das echte Bank-Prüfschema validiert).

> **Einmalig nach dem Update vom 24.10.2026 -- SEO/Rechtliches: Favicon, Meta-Tags, Sitemap,
> Widerrufsbelehrung, Barrierefreiheitserklärung, Kontaktformular** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose up -d --build webapp
> ```
> Keine Migration nötig -- rein neue statische Dateien (`favicon.ico`, `sitemap.xml`,
> `site.webmanifest`, `og-image.png`) + neue View-/Routen-Dateien. Die `nginx.conf`-Änderung
> (explizite Content-Types für `sitemap.xml`/`site.webmanifest`) greift automatisch mit dem
> `--build`, da `webapp/Dockerfile` die Datei ins Image kopiert. Danach kurz prüfen:
> `curl -I https://stromfueralle.at/favicon.ico` und `.../sitemap.xml` sollten `200` liefern.

> **Einmalig nach dem Update vom 07.11.2026 -- Rechtsdokumente, Zustimmungs-Versionen,
> Vollmacht P1, P1-Schlüssel, echte Client-IP, Zeitzonen-Fix** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> # Migration: consent_version (Bestand -> v1-online/v1-offline), P1-Schlüssel-Spalten +
> # Austritts-Trigger, Korrektur der um 1-2 h verschobenen sepa_signed_at-Werte. Idempotent.
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261107.sql
> # ALLE Container neu, nicht nur webapp: Traefik bekommt das neue Kommandozeilen-Flag
> # forwardedHeaders.trustedIPs (sonst bleibt die gespeicherte IP 172.19.0.x), latex-service
> # die neue Vorlage beitrittserklaerung_leer.tex.
> docker compose up -d --build
> ```
> Danach prüfen:
> - `curl -sI https://stromfueralle.at/rc108175/beitrittserklaerung.pdf` -> `200`,
>   `Content-Type: application/pdf` (erster Abruf dauert ein paar Sekunden, danach aus dem
>   Cache in `/opt/eeg/webapp-storage/cache/beitrittserklaerung/`).
> - `https://stromfueralle.at/datenschutz` zeigt die EEG-Auswahlseite.
> - Testweise eine Beitrittserklärung von einem Handy (mobiles Netz, nicht WLAN) absenden: im
>   Online-PDF muss jetzt die echte IP stehen, nicht mehr `172.19.0.x`, und "Online eingereicht",
>   "Digital unterschrieben" und das SEPA-Mandat zeigen dieselbe Uhrzeit.
>
> Falls die IP weiterhin 172.19.0.x ist: auf dem nginx-Proxy (10.0.0.144) prüfen, dass
> `proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;` und `X-Real-IP $remote_addr;`
> gesetzt sind (stehen laut `CLAUDE.md` schon drin), und ob sich die Proxy-IP geändert hat --
> dann in der `.env` `TRUSTED_PROXY_IP=<neue IP>` setzen und `docker compose up -d` (gilt für
> Traefik UND webapp zugleich).
>
> Infoblatt (Sitz jetzt St. Nikolai, seit 08.11.2026 fertig kompiliert im Repo): auf dem Server
> liegt eine früher hochgeladene `infoblatt.pdf` im Volume, die die neue Standard-Fassung
> überdeckt -- deshalb die neue Fassung über `/admin/templates` hochladen (oder
> `rm /opt/eeg/latex-templates/infoblatt.pdf`, dann greift die mitgelieferte neue Fassung).
> Danach unter `/admin/templates` einmal "Sicherung herunterladen" und das ZIP im OneDrive ablegen.
> - Das Papier-Beitrittsformular muss NICHT mehr selbst kompiliert werden: die Plattform erzeugt
>   es unter `/rc108175/beitrittserklaerung.pdf`. Alte Ausdrucke (Fassung `v1-offline`, ohne
>   P1-Passus in der Vollmacht) bitte nicht mehr ausgeben.

> **Einmalig nach dem Update vom 08.11.2026 -- Rechtstexte pro EEG, `/portal/dokumente`,
> EEG ohne Ausleseeinheit** (siehe `CHANGELOG.md`):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> # Tabellen legal_documents + consent_versions, Spalte communities.uses_ausleseeinheit. Idempotent.
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261108.sql
> docker compose up -d --build webapp
> ```
> Danach prüfen:
> - `https://stromfueralle.at/datenschutz` zeigt die EEG-Auswahl mit Suche und darunter den
>   allgemeinen Plattform-Teil; `/rc108175/datenschutz` zeigt Teil 1 + Teil 2.
> - Als Obmann `/portal/dokumente` öffnen: die bisherigen Texte stehen als „Standardfassung“ drin.
>   Erst beim ersten Speichern entsteht eine eigene Fassung in der Datenbank.
> - Hochgeladene Infoblätter der EEGs landen in `/opt/eeg/webapp-storage/eeg-dokumente/<EEG-ID>/`
>   (liegt im bestehenden, gesicherten Storage-Volume; Rechte wie gehabt `82:82`).
> - Den allgemeinen Datenschutz-Teil (Reiter „Plattform: Datenschutz“) einmal durchlesen und den
>   Betreiber der Plattform (Name/Anschrift) eintragen -- er ist in der Standardfassung bewusst
>   offen gelassen.

> **Einmalig nach dem Update vom 08.11.2026 (b) -- allgemeiner Plattform-Teil, Plattform-Kontakt**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261108b.sql
> docker compose up -d --build webapp
> ```
> Danach unter `/portal/dokumente` → „Plattform: Impressum“ und „Plattform: Kontakt“ die
> Anschrift (und ggf. Telefon) des Plattformbetreibers ergänzen -- die Standardfassung enthält
> nur Name und E-Mail (§ 5 ECG verlangt eine ladungsfähige Anschrift).

> **Einmalig nach dem Update vom 13.11.2026 -- umschaltbares Portal-Design**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261113.sql
> docker compose up -d --build webapp
> ```
> Danach Admin → Einstellungen → Reiter „Design“ → „Neuer Look“ wählen. Ohne Migration bleibt
> alles beim klassischen Design (kein Fehler).

> **Einmalig nach dem Update vom 14.11.2026 -- Startseiten-Kästen selbst anordnen**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> # Tabelle user_dashboard_layouts (Anordnung je Benutzer und Startseite). Idempotent.
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261114.sql
> docker compose up -d --build webapp
> ```
> Ohne Migration erscheinen die Startseiten wie bisher in der Standard-Reihenfolge, nur das
> Speichern einer eigenen Anordnung meldet „Konnte nicht gespeichert werden“.

> **Einmalig nach dem Update vom 14.11.2026 (b) -- EDA-Postfach, Viertelstunden-Duplikate,
> Quartalsdatei auf Monate aufteilen**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> # Tabelle eda_mail_processed, letzter Postfach-Check, Duplikate in eda_interval_data entfernen
> # + eindeutiger Index. Idempotent.
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261114b.sql
> docker compose up -d --build webapp
>
> # Postfach-Check alle 5 Minuten (ersetzt den bisherigen eda_auto_import-Eintrag)
> ( crontab -l 2>/dev/null | grep -v eda_auto_import.php; echo "*/5 * * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/eda_auto_import.php >> /var/log/eeg-eda-import.log 2>&1" ) | crontab -
> crontab -l | grep eda_auto_import      # genau EINE Zeile mit */5
> tail -20 /var/log/eeg-eda-import.log    # nach 5 Minuten: Zeile mit aktuellem Zeitstempel
>
> # Schon importierte Quartalsdateien auf Monate aufteilen: erst Vorschau, dann anwenden
> docker compose exec webapp python3 /var/www/html/eda-parser/parser.py --resplit
> docker compose exec webapp python3 /var/www/html/eda-parser/parser.py --resplit --apply
> ```
> Die Vorschau listet je mehrmonatigem Import, wie viele Zählpunkte aufgeteilt würden; nur wenn die
> Summe in der Datenbank exakt der Datei entspricht, wird ersetzt (sonst „übersprungen“ mit Grund).
> Danach unter Admin → Einstellungen → EDA-Automatik prüfen: „Letzter Postfach-Check: vor x Min.“.

> **Nachtrag 14.11.2026 (c) -- genauere Monatsaufteilung für Einspeiser, Log-Datei des Crons**:
> ```bash
> cd /opt/eeg-platform && git pull origin main && docker compose up -d --build webapp
> # Quartal noch einmal aufteilen -- Einspeiser jetzt exakt statt im Verhältnis
> docker compose exec webapp python3 /var/www/html/eda-parser/parser.py --resplit
> docker compose exec webapp python3 /var/www/html/eda-parser/parser.py --resplit --apply
>
> # Läuft die crontab unter einem normalen Benutzer (nicht root): Log-Datei einmalig anlegen,
> # sonst scheitert ">> /var/log/..." und der Cron-Befehl wird gar nicht ausgeführt.
> sudo touch /var/log/eeg-eda-import.log && sudo chown "$USER": /var/log/eeg-eda-import.log
> # nach spätestens 5 Minuten:
> tail -5 /var/log/eeg-eda-import.log
> ```
> Dasselbe gilt für die übrigen Cron-Logs unter /var/log (eeg-health.log, eeg-push.log, ...),
> falls diese Einträge ebenfalls in der Benutzer-crontab stehen.

> **Nachtrag 14.11.2026 (d) -- abgerechnete Monate bei mehrmonatigen Dateien geschützt**:
> ```bash
> cd /opt/eeg-platform && git pull origin main && docker compose up -d --build webapp
> # Wurde Q3 durch den Juli-Oktober-Report verändert? Status der Abrechnungsläufe + Vergleich:
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform -c "SELECT quartal, period_from, period_to, status FROM billing_runs ORDER BY period_from"
> docker compose exec webapp python3 /var/www/html/eda-parser/parser.py --resplit
> ```
> In der Vorschau beim Q3-Import: „aufgeteilt“ = Datenbank entspricht der Q3-Datei (alles in
> Ordnung, nichts weiter tun); „weicht ab“ = EDA hat Q3-Werte inzwischen geändert -- dann vor
> weiteren Schritten Rücksprache.

> **Einmalig nach dem Update vom 15.11.2026 -- Argon2id, gehashte Reset-Links, opcache, Traefik ohne
> Docker-Socket**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> # entfernt noch offene Klartext-Reset-Codes (Idempotent; betrifft nur gerade offene Links)
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261115.sql
> # baut webapp neu (opcache-Erweiterung) und erstellt traefik neu (ohne Docker-Socket, ~Sekunden)
> docker compose up -d --build
> ```
> Danach prüfen:
> - `docker compose ps`: alle Dienste `healthy`; `curl -sI -H "Host: stromfueralle.at" http://localhost/ | head -1`
>   liefert `HTTP/1.1 200`.
> - Anmelden mit dem eigenen Konto: funktioniert wie bisher; in der Datenbank beginnt der eigene Hash
>   danach mit `$argon2id$` (`SELECT left(password_hash, 10) FROM users WHERE email = '...'`).
> - `docker compose exec webapp php -r 'var_dump(defined("PASSWORD_ARGON2ID"), function_exists("opcache_get_status"));'`
>   sollte zweimal `bool(true)` zeigen. Falls das erste `false` ist, bleibt alles auf bcrypt (funktioniert
>   weiter, nur ohne Argon2).
> - Rückfall, falls Traefik nach dem Update nicht startet: `git revert` des Commits und
>   `docker compose up -d` (stellt den alten Docker-Provider samt Socket wieder her).
>
> Neue Dienste mit eigener Adresse tragen Sie ab jetzt in `docker/traefik/dynamic.yml` ein, nicht mehr
> per Docker-Label.

> **Einmalig nach dem Update vom 15.11.2026 (b) -- PHP 8.4, AES-GCM**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose up -d --build webapp          # baut mit php:8.4-fpm-alpine (dauert einige Minuten)
> docker compose exec webapp php -v | head -1   # PHP 8.4.x
> docker compose exec webapp php -r 'var_dump(defined("PASSWORD_ARGON2ID"), function_exists("opcache_get_status"));'
> # gespeicherte Zugangsdaten (EDA-Passwort, P1-Schlüssel, WLAN-Passwörter, 2FA, APNs) auf AES-GCM umstellen:
> docker compose exec -T webapp php < scripts/migrate_reencrypt_secrets_v2.php
> ```
> Das Skript meldet am Ende „N Wert(e) umgestellt, … 0 nicht entschlüsselbar“ und ist beliebig oft
> ausführbar. Danach: Anmelden, EDA-Postfach „Jetzt prüfen“, eine Seite mit Python-Import testen
> (z. B. Datenqualität unter EDA-Import öffnen). Falls etwas mit 8.4 nicht läuft:
> `git revert` des Commits und `docker compose up -d --build webapp` (zurück auf 8.2).
> Hinweis: Rechnungsbeträge sind durch `moneyRound()` unabhängig von der PHP-Version.

> **Einmalig nach dem Update vom 16.11.2026 -- Messwerte gesammelt schreiben, Zusammenfassung,
> Komprimierung**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> # Tabellen esp_15min + esp_rollup_state, TimescaleDB-Richtlinien (Meldungen LESEN, siehe unten). Idempotent.
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261116.sql
> docker compose up -d --build mqtt-subscriber
> sleep 60 && docker compose logs --tail=20 mqtt-subscriber       # keine Fehler "Sammel-Schreiben fehlgeschlagen"
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform -c "SELECT * FROM esp_rollup_state; SELECT count(*) FROM esp_15min;"
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform -c "SELECT hypertable_name, proc_name, schedule_interval FROM timescaledb_information.jobs WHERE hypertable_name = 'esp_measurements';"
> ```
> Die Migration meldet je Regel, ob sie gesetzt wurde: „Aufbewahrung: Rohdaten … nach 400 Tagen“ und
> „Komprimierung: Chunks älter als 7 Tage“. Steht stattdessen „Komprimierung nicht aktiviert (bleibt wie
> bisher): …“, hat diese TimescaleDB-Version die Komprimierung nicht erlaubt (vermutlich wegen
> Row-Level-Security) -- dann ist nichts kaputt, nur nicht komprimiert; die Meldung bitte aufheben.
> `esp_rollup_state.done_until` rückt bei jedem Lauf weiter (Nachholen: ein Tag je Sekunde).
> Aufbewahrung ändern: `SELECT remove_retention_policy('esp_measurements'); SELECT add_retention_policy('esp_measurements', INTERVAL '800 days');`
> Rückfall: `git revert` und `docker compose up -d --build mqtt-subscriber` (die Tabellen bleiben harmlos bestehen).

> **Einmalig nach dem Update vom 15.11.2026 -- Container-Härtung**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose pull traefik          # holt die aktuelle v3.x
> docker compose up -d --build
> sleep 30 && docker compose ps        # ALLE Dienste "healthy"
> docker compose logs --tail=20 traefik mqtt-subscriber
> curl -sI -H "Host: stromfueralle.at" http://localhost/ | head -3
> ```
> Worauf achten: `mqtt-subscriber` muss `healthy` werden (Heartbeat-Datei in `/tmp`) und im Log
> „Verbunden“ melden; `traefik` darf keine „permission denied“-Zeilen zeigen. Falls ein Dienst nach dem
> Start nicht `healthy` wird: die Zeilen `security_opt`/`cap_drop`/`read_only`/`user`/`tmpfs` dieses
> Dienstes in `docker-compose.yml` auskommentieren und `docker compose up -d <dienst>` -- der Rest bleibt
> gehärtet. Exakte Traefik-Version festnageln: `docker compose images traefik`, dann in `docker-compose.yml`
> z. B. `traefik:v3.6.1` eintragen. Mosquitto-Ports 1883/8883 sind bewusst unverändert (ESP32 im LAN);
> sollen Geräte nur noch per TLS (8883) verbinden, ist 1883 in `docker-compose.yml` zu entfernen.
> Rückfall: `git revert` und `docker compose up -d --build`.

> **Einmalig nach dem Update vom 17.11.2026 -- Passkey-Anmeldung**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261117.sql   # Tabelle user_passkeys, idempotent
> docker compose up -d --build webapp
> ```
> Danach im Profil (Passkeys) einen Passkey anlegen und mit „Mit Passkey anmelden“ testen. Voraussetzungen:
> HTTPS (ist über den nginx-Proxy gegeben) und `DOMAIN=stromfueralle.at` in der `.env` -- daraus wird die
> Passkey-Domain abgeleitet (gilt für portal./admin./www.). Wird die Plattform später über eine andere
> Domain betrieben, funktionieren die bisherigen Passkeys dort nicht; Passwort-Anmeldung bleibt möglich.
> Verlorenes Gerät: Passkey im Profil (nach Passwort-Anmeldung) entfernen. Notfall für einen einzelnen
> Benutzer: `DELETE FROM user_passkeys WHERE user_id = '<id>';`. Rückfall: `git revert` -- die Tabelle bleibt
> harmlos bestehen.

> **Einmalig nach dem Update vom 17.11.2026 -- Strengere Content-Security-Policy**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose up -d --build webapp          # neue nginx.conf (ohne CSP) + PHP (sendet die CSP)
> curl -sI -H "Host: stromfueralle.at" -H "X-Forwarded-Proto: https" http://localhost/ | grep -i content-security
> ```
> Erwartet: **genau eine** Zeile `Content-Security-Policy: … script-src 'self' 'nonce-…'; script-src-attr 'none' …`
> (kein `'unsafe-inline'` bei script-src). Danach im Browser durchklicken: Anmelden, Mitgliederliste (sortieren,
> filtern), Lösch-Abfragen, Hell/Dunkel, Profilmenü, Rollenwahl, SEPA-Dialog.
> **Wenn ein Knopf nicht mehr reagiert:** Browser-Konsole (F12) öffnen -- eine CSP-Verletzung steht dort als
> „Refused to execute inline …“ mit der Fundstelle; bitte die Seite und Zeile melden. Ein einzelner Rückfall
> betrifft nur diesen Knopf, nicht die Plattform. Notfall-Rückfall: `git revert` des Commits und
> `docker compose up -d --build webapp`.
> Steht nach dem Update die ALTE Policy (mit `'unsafe-inline'`) im Header, läuft noch das alte Image
> (`--build` vergessen) oder die Proxy-Konfiguration setzt selbst eine CSP -- dann diese entfernen.

> **Einmalig nach dem Update vom 16.11.2026 -- RLS-Pflicht, DB-Dienstkonto, gzip/Cache**:
> **Reihenfolge wichtig:** erst das Rollen-Skript, dann neu bauen. Sonst startet die Webapp im
> Produktionsmodus ohne eingeschränkte Rolle nicht (Fehlermeldung „APP_DB_USER und APP_DB_PASSWORD fehlen“).
> ```bash
> cd /opt/eeg-platform && git pull origin main
> grep -E '^(APP_DB_USER|WORKER_DB_USER)=' .env      # was ist schon eingerichtet?
> ./scripts/db_runtime_role_setup.sh                  # legt eeg_worker an, eeg_app bleibt unverändert
> docker compose up -d --build
> sleep 40 && docker compose ps                       # webapp und mqtt-subscriber "healthy"
> docker compose exec webapp php /var/www/html/bin/db_role_check.php && echo "Rolle OK"
> docker compose exec timescaledb psql -U eeg -d eeg_platform -c '\du'   # eeg_worker: nur "Bypass RLS"
> curl -s -o /dev/null -D - -H 'Accept-Encoding: gzip' -H 'Host: stromfueralle.at' http://localhost/ | grep -i content-encoding   # leer
> ```
> Danach prüfen: Live-Werte kommen weiter an (mqtt-subscriber schreibt jetzt als `eeg_worker`), ein EDA-Import
> läuft durch. **Rückfall ohne Code-Revert:** `WORKER_DB_USER=`/`WORKER_DB_PASSWORD=` in der `.env` leeren,
> `docker compose up -d` -- dann verbinden beide Dienste wieder als `DB_USER`. Notfall für die Webapp
> (nur kurzfristig!): `APP_ENV=development` in die `.env`.

> **Zusätzlich beim selben Update (16.11.2026) -- gepinnte Images, neue Code-Struktur**:
> Traefik, Redis und Mosquitto haben jetzt feste Versionen. Ist der Server länger nicht mit `pull` aktualisiert
> worden, wechselt er dabei auf diese Versionen (v. a. Mosquitto 2.0 → 2.1). Vorher den Stand notieren:
> ```bash
> cd /opt/eeg-platform && docker compose images > ~/images-vorher.txt   # Rückfall-Information
> git pull origin main && docker compose pull traefik redis mosquitto && docker compose up -d --build
> sleep 40 && docker compose ps            # alle "healthy"
> docker compose logs --tail=30 mosquitto mqtt-subscriber   # "Verbunden", keine Config-Fehler
> ```
> Danach: Live-Seite zeigt Werte, Login (Passwort + Passkey), ein Support-Ticket anlegen/beantworten,
> Startseite am Handy (Hero-Bild). **Rückfall Mosquitto:** in `docker-compose.yml` das Image auf die Zeile aus
> `~/images-vorher.txt` setzen (z. B. `eclipse-mosquitto:2.0.22`), `docker compose up -d mosquitto`.

> **Einmalig nach dem Update vom 16.11.2026 (zweiter Teil) -- EDA-Import als eigener Container `eda-worker`**:
> Voraussetzung: der erste Teil vom 16.11.2026 (Rollen-Skript) ist erledigt. **Reihenfolge:** erst die
> Migration (neue Tabelle `eda_import_jobs`), dann bauen -- die neue Webapp legt Importe dort ab.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261118.sql
> docker compose up -d --build
> sleep 60 && docker compose ps                      # eda-worker "healthy"
> docker compose logs --tail=20 eda-worker           # "EDA-Worker gestartet"
> ```
> Test: unter Obmann → EDA-Daten eine Datei hochladen; die Seite zeigt „wird importiert …“ und danach das
> Ergebnis. Hängt ein Import: `docker compose logs --tail=50 eda-worker` und
> `docker compose exec -T timescaledb psql -U eeg -d eeg_platform -c "SELECT status, count(*) FROM eda_import_jobs GROUP BY 1;"`.
> Parser-Werkzeuge laufen jetzt im Worker: `docker compose exec eda-worker python parser.py --resplit`.
> Der Cron für den Postfach-Abruf bleibt unverändert. **Rückfall:** `git revert` des Commits und
> `docker compose up -d --build` (die Tabelle bleibt harmlos bestehen; `docker compose rm -sf eda-worker`).

> **Nachtrag zum Update vom 16.11.2026 -- webapp startete nicht (Port 80 belegt)**: Ursache und Hintergrund in
> `docs/VORFAELLE.md`. Behebung:
> ```bash
> cd /opt/eeg-platform
> git pull origin main                                  # entfernt docker-compose.override.yml
> ls docker-compose.override.yml                        # muss "No such file" melden
> sudo chown -R 1883:1883 /opt/eeg/mosquitto/data /opt/eeg/mosquitto/log
> docker compose up -d --build --remove-orphans
> sleep 60 && docker compose ps                         # alle healthy, traefik jetzt v3.7.19
> docker compose exec webapp php /var/www/html/bin/db_role_check.php && echo "Rolle OK"
> ```

> **Einmalig nach dem Update vom 17.11.2026 -- Protokolle von Mitgliederversammlungen**: neue Tabellen und
> eine Funktion für den Unterschrifts-Link (die Migration gibt sie der Webapp-Rolle `eeg_app` selbst frei).
> **Reihenfolge:** erst die Migration, dann bauen -- der latex-service bekommt die neuen Vorlagen
> `protokoll.tex`/`briefkopf.tex` und das Einbinden gemeinsamer Bausteine.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261119.sql
> docker compose up -d --build
> sleep 60 && docker compose ps                      # webapp + latex-service "healthy"
> ```
> Test: als Obmann → „Mitgliederversammlungen“ → Protokoll anlegen, einen Punkt und sich selbst als
> Unterzeichner eintragen, freigeben, „Jetzt vor Ort“ unterschreiben → PDF wird abgelegt
> (`/opt/eeg/webapp-storage/assemblies/<EEG>/<Protokoll>.pdf`, im Backup enthalten).
> **Rückfall:** `git revert` und `docker compose up -d --build`; die Tabellen bleiben harmlos bestehen.

> **Einmalig nach dem Update vom 17.11.2026 (zweiter Teil) -- Steuerzentrale `admin.stromfueralle.at`**:
> neuer Container `konsole` (Port 8090), Traefik liest jetzt den ganzen Ordner `docker/traefik/`.
> Voraussetzung für die Anmeldung: ein Passkey im Portal (Profil → Passkeys) bei einem Platform-Admin-Konto.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> sudo mkdir -p /opt/eeg/konsole                     # Passkey-Kopie, Wartungszustand, Aktionsprotokoll
> docker compose up -d --build                       # baut konsole, startet traefik mit neuer Ordner-Konfiguration
> sleep 60 && docker compose ps                      # konsole + traefik "healthy"
> curl -s http://localhost:8090/health; echo         # "OK"
> curl -s -o /dev/null -w "%{http_code}\n" -H "Host: stromfueralle.at" http://localhost/   # 200 (Seite läuft weiter)
> ```
> Danach am nginx-Proxy (10.0.0.144) den Block aus `docs/NGINX_PROXY.md` („Steuerzentrale“) anlegen und
> `sudo certbot --nginx -d admin.stromfueralle.at` ausführen. Test: https://admin.stromfueralle.at →
> „Mit Passkey anmelden“. Den Wartungsmodus einmal ein- und ausschalten und die Hauptseite prüfen.
> **Rückfall:** `git revert` und `docker compose up -d --build --remove-orphans`; danach liest Traefik wieder
> nur `dynamic.yml`. Liegt noch `docker/traefik/maintenance.yml` herum, löschen.

> **Einmalig nach dem Update vom 18.11.2026 -- Anmeldedienst Keycloak (Schritt 1)**: neuer Container
> `keycloak` (nur mit Compose-Profil `keycloak`, ohne Setup startet er nicht), Spalte `users.keycloak_id`.
> Für Mitglieder ändert sich noch nichts; die Anmeldung läuft weiter über das Portal. Hintergrund:
> `docs/adr/0007-keycloak.md`.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261120.sql
> docker compose up -d --build                       # traefik kennt jetzt den Router auth.
> ./scripts/keycloak_setup.sh                        # .env-Werte, DB "keycloak", keycloak starten, webapp neu erzeugen
> sleep 120 && docker compose ps keycloak            # "healthy" (erster Start auf dem Pi dauert)
> docker compose exec -T webapp php /var/www/html/bin/keycloak_import_users.php --dry-run   # nur zählen
> docker compose exec -T webapp php /var/www/html/bin/keycloak_import_users.php             # übernehmen
> ```
> Danach am nginx-Proxy den Block „Anmeldedienst“ aus `docs/NGINX_PROXY.md` anlegen und
> `sudo certbot --nginx -d auth.stromfueralle.at` ausführen. Test: `https://auth.stromfueralle.at/realms/stromfueralle/account`
> zeigt die Keycloak-Anmeldung; mit dem eigenen Konto und dem **bisherigen** Passwort anmelden.
> `https://auth.stromfueralle.at/admin/` muss **404** liefern. Admin-Konsole nur per SSH-Tunnel:
> `ssh -L 8081:127.0.0.1:8081 <server>`, dann `http://localhost:8081/admin` (Benutzer `admin`, Passwort
> `KC_BOOTSTRAP_ADMIN_PASSWORD` aus der `.env`). Dort gleich einen dauerhaften Admin im `master`-Realm anlegen
> und den Bootstrap-Admin löschen.
> Hängt die Anmeldung dort (Formular schickt an `https://auth…/realms/master`), war der `master`-Realm noch nicht
> auf die Tunnel-Adresse gestellt (vor dem Fix vom 18.11.2026). Einmalig nachholen:
> `docker compose exec keycloak bash -c '/opt/keycloak/bin/kcadm.sh config credentials --config /tmp/k --server http://localhost:8080 --realm master --user admin --password "$KC_BOOTSTRAP_ADMIN_PASSWORD" && /opt/keycloak/bin/kcadm.sh update realms/master --config /tmp/k -s attributes.frontendUrl=http://localhost:8081'`.
> Browser für den Tunnel: Chrome oder Firefox. Safari behält die Anmelde-Cookies auf `http://localhost` nicht zuverlässig.
> Google (optional, später): in der Google Cloud Console einen OAuth-Client „Webanwendung“ anlegen,
> Weiterleitungs-URI `https://auth.stromfueralle.at/realms/stromfueralle/broker/google/endpoint`. Weil der
> Realm bereits existiert, Client-ID und Secret in der Admin-Konsole unter *Identity providers → google*
> eintragen und den Anbieter einschalten (die `.env`-Werte `GOOGLE_*` gelten nur für eine Neuinstallation).
> **Rückfall:** `COMPOSE_PROFILES` in der `.env` ohne `keycloak`, `docker compose up -d --remove-orphans`.
> Die Plattform nutzt Keycloak in diesem Schritt noch nicht, es geht nichts verloren.

> **Einmalig nach dem Update vom 18.11.2026 (Nachtrag) -- Google-Login ohne 2FA**: Für Konten ohne 2FA endete
> der Google-Login mit „Ungültiger Benutzername oder Passwort“ (Keycloak-Log: `IDENTITY_PROVIDER_POST_LOGIN_ERROR`,
> `invalid_user_credentials`). Weil Keycloak die Realm-Datei nur beim ersten Start liest, korrigiert ein Skript
> den bestehenden Realm (fragt nach einem Admin des master-Realms):
> ```bash
> cd /opt/eeg-platform && git pull origin main
> ./scripts/keycloak_realm_update.sh
> ```
> Künftige Realm-Korrekturen kommen ebenfalls in dieses Skript (mehrfach ausführbar).

> **Einmalig nach dem Update vom 19.11.2026 -- Portal-Anmeldung über Keycloak (Schritt 2)**: Login-Seite im
> Plattform-Design, gemeinsame Anmeldung, automatischer Abgleich Portal -> Keycloak. Erst im **Testmodus**
> (nur über einen eigenen Link), dann für alle. Hintergrund: `docs/adr/0007-keycloak.md`.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261121.sql
> docker compose up -d --build webapp keycloak          # Keycloak bekommt das Login-Theme
> sleep 120 && docker compose ps keycloak                # "healthy"
> ./scripts/keycloak_realm_update.sh                     # Admin im master-Realm; am Ende "Fertig."
> docker compose exec -T webapp php /var/www/html/bin/keycloak_import_users.php --all   # alles einmal abgleichen
> ( crontab -l 2>/dev/null; echo "* * * * * cd /opt/eeg-platform && docker compose exec -T webapp php /var/www/html/bin/keycloak_sync.php >> /var/log/eeg-keycloak-sync.log 2>&1" ) | crontab -
> ```
> Der Abgleich am Ende muss `fehler 0` zeigen. Ab jetzt landet jede Änderung im Portal (Passwort, E-Mail, Sperre,
> 2FA, neues Konto, Löschen) automatisch in Keycloak.
>
> **Testmodus:** in der `.env` `AUTH_PROVIDER=keycloak-test`, dann `docker compose up -d webapp`. Alle melden sich
> weiter wie bisher an. Nur `https://portal.stromfueralle.at/portal/login?keycloak=1` geht über Keycloak. Testen:
> Anmeldung mit Passwort (und 2FA), Profil → „Anmeldung“ → „Mit Google verknüpfen“ bzw. „Passkey einrichten“,
> Abmelden (danach muss Keycloak wieder nach dem Passwort fragen).
>
> **Für alle umschalten:** `AUTH_PROVIDER=keycloak` in der `.env`, `docker compose up -d webapp`. Ab dann leitet
> „Anmelden“ zu `auth.stromfueralle.at`. Fällt Keycloak aus, zeigt das Portal automatisch die bisherige
> Anmeldung mit Hinweis.
>
> **Rückfall:** `AUTH_PROVIDER` in der `.env` leeren, `docker compose up -d webapp`. Es geht nichts verloren;
> der Abgleich läuft weiter.

> **Einmalig nach dem Update vom 19.11.2026 (zweiter Teil) -- Steuerzentrale über Keycloak (Schritt 4)**: Wer im
> Portal angemeldet ist, kommt ohne erneute Eingabe in `admin.stromfueralle.at` (nur Platform-Admins). Abmelden in
> einem der beiden meldet überall ab. Der Passkey bleibt als Notzugang.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose up -d --build konsole                  # bekommt KC_KONSOLE_CLIENT_SECRET aus der .env
> ./scripts/keycloak_realm_update.sh                     # Client konsole; am Ende "Fertig."
> ```
> Test: im Portal anmelden (über Keycloak), dann `https://admin.stromfueralle.at` öffnen → Dashboard ohne Eingabe.
> In der Steuerzentrale „Abmelden“ → auch das Portal ist abgemeldet. Notzugang: `https://admin.stromfueralle.at/?passkey=1`.
> **Wichtig:** Für das eigene Platform-Admin-Konto 2FA oder einen Passkey einrichten (Portal → Profil).
> **Rückfall:** `KC_KONSOLE_CLIENT_SECRET` in der `.env` auskommentieren, `docker compose up -d konsole` → nur Passkey wie bisher.


> **Einmalig nach dem Update vom 21.11.2026 -- ElWG-Rechtstexte (Version 0.10.0)**: Neue Spalten und Tabelle (Migration),
> neue Vertragsvorlagen, Angaben für Impressum/Datenschutz/Netzgebühr im Admin.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261121b.sql   # ZUERST (idempotent)
> docker compose up -d --build webapp latex-service
> ls -la /opt/eeg/latex-templates/        # siehe unten
> ```
> **LaTeX-Vorlagen im Volume:** Das Volume `/opt/eeg/latex-templates` gewinnt gegen das Image. Liegen dort
> `bezugsvereinbarung.tex`, `einspeisevereinbarung.tex` oder `rechnung.tex`, kommen die neuen Fassungen nicht an.
> Nie bewusst angepasst: `rm /opt/eeg/latex-templates/bezugsvereinbarung.tex` (usw.), dann gilt die Image-Version.
> Bewusst angepasst: Änderungen von Hand übernehmen (ElWG-Verweise, Regionalbereich-Satz, bei `rechnung.tex` der Platzhalter
> `<<<RAW_LIEFERANTENBLOCK>>>` nach dem grünen Summenbalken). Die eingefrorenen Altfassungen `*_elwog2010.tex` liegen nur
> im Image und müssen **nicht** ins Volume. **Wichtig:** Sie dürfen dort nicht verändert werden, sonst ändern sich
> unterschriebene Verträge. Prüfen: einen bereits unterschriebenen Vertrag öffnen, er muss weiter „ElWOG 2010“ nennen.
>
> **Gespeicherte Rechtstexte:** Hat der Obmann/Admin unter `/portal/dokumente` schon eine eigene Fassung von AGB,
> Impressum oder Datenschutz gespeichert, gilt diese, nicht die neue Standardfassung. Dann dort „Standardfassung
> wiederherstellen“ wählen (AGB: danach prüfen, ob eigene Änderungen verloren gehen) oder die Änderungen von Hand
> übernehmen. Das gilt auch für die Plattform-Texte (Impressum, Datenschutz).
>
> **Im Admin ausfüllen** (Einstellungen → Allgemein → „Betreiber, Hosting und Netzgebühr“): Rechtsform und Anschrift
> des Betreibers (sonst zeigt das Dashboard „Impressum unvollständig“), Hosting-Anbieter nur falls vorhanden, Netzgebühr-%
> und Stand der Netztarife (ohne Wert steht keine Zahl im Text). Das Infoblatt als PDF (`/admin/templates`) ist eine
> hochgeladene Datei und nicht Teil des Repos: dort die Aussage „rund 28 % weniger Netzgebühr“ von Hand anpassen.
>
> **Lieferantenpflichten (optional, pro Gemeinschaft):** Admin → Energiegemeinschaft bearbeiten → „Lieferantenpflichten nach
> § 69 ElWG aktiv“. Danach unter `/portal/dokumente` die Reiter „Lieferbedingungen“ und „Informationsblatt (ElWG)“ befüllen,
> **bevor** jemand beitritt (ohne Informationsblatt ist der Online-Beitritt gesperrt). Änderungen später über den Reiter
> „Änderung mitteilen“. Prüfen: `/rc<RC>/alb` und `/rc<RC>/infoblatt` liefern 200 (bei ausgeschaltetem Schalter 404).
>
> **Aufbewahrung der Echtzeitwerte prüfen** (Datenschutzerklärung nennt 400 Tage):
> `docker compose exec -T timescaledb psql -U eeg -d eeg_platform -c "SELECT * FROM timescaledb_information.jobs WHERE proc_name='policy_retention';"`
> Fehlt die Zeile (Migration vom 16.11.2026 hat nur eine NOTICE ausgegeben), stimmt der Text nicht.

> **Einmalig nach dem Update vom 21.11.2026 (zweiter Teil) -- Rechnungsintervall vierteljährlich/jährlich**: Zusätzlich zu
> `migrate_20261121b.sql` jetzt `docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261121c.sql`
> (wandelt „monatlich“ in „vierteljährlich“ um). Vorherige Fassung der Auswahl war monatlich/jährlich.
>
> **Dateien auf dem Server sichern und vergleichen (mit Datum, Größe, Prüfsumme):**
> ```bash
> cd /opt/eeg-platform && git pull origin main && bash scripts/dateien_inventar.sh
> # auf dem eigenen Rechner:
> scp -r admin@<server>:eeg-inventar-$(date +%Y-%m-%d) .
> ```
> Ergebnis liegt in `~/eeg-inventar-<Datum>/` (außerhalb des Repos, enthält Metadaten der Mitglieder-Uploads, nie committen):
> `manifest.tsv` (neueste zuerst), `latex-templates.tar.gz`, `git.txt`. Den Ordner im Chat oder Vault ablegen, dann kann
> verglichen werden, welche Fassung die neueste ist.

> **Dateiinventar vom 21.11.2026 (Server, 18:11, Repo-Stand fbc7bbc)** -- Ergebnis des Vergleichs, Skript `scripts/dateien_inventar.sh`:
> - `/opt/eeg/latex-templates`: keine Vertrags- oder Rechnungsvorlage im Volume, es gelten die Image-Fassungen (gewünscht).
>   Dateien: `infoblatt.pdf` (27.07.2026, 206750 Byte), Logos (17./25.08.), `hero-banner.jpg/.png` (09.10./24.08.),
>   `hero-banner.optimized*.{jpg,webp}` (30.10.-18.11.), `_alte-vorlagen-backup-20261004/` (Backup, Besitzer root).
> - **`infoblatt.pdf` im Volume ist veraltet:** erzeugt am 27.07.2026 (pdfTeX), enthält „Rund 28 % weniger Netzgebühr“ (mehrfach, auch
>   „28 % Rabatt“ und die Beispielrechnung mit Kelag-Tarif 2024) und keinen Bezug zum ElWG. Die Repo-Quelle `docs/vorlagen/InfoBlatt.tex`
>   (08.11.2026) hat dieselbe Aussage fest im Text. Das Infoblatt ist das einzige Dokument mit der alten Zahl und muss neu erstellt und unter
>   `/admin/templates` hochgeladen werden, sobald die Netztarife 2027 feststehen.
> - `/opt/eeg/webapp-storage`: 66 EDA-Uploads (`uploads/`), 11 Rechnungs-PDFs (`pdfs/invoices/`, alle 18.10.2026, eingefroren), 1 Cache-Datei.
>   Davon sind 43 Uploads inhaltsgleiche Duplikate (gleiche SHA-256, zusammen ca. 19 MB). Nichts gelöscht; bei Platzbedarf aufräumbar.
> - `hero-banner.optimized*`: im Code nicht referenziert (nur `public.php`/Keycloak-Dockerfile erwähnen den Begriff); vermutlich eigener Optimierungslauf.
>   Klären, welche Datei die Website tatsächlich ausliefert.

> **Einmalig nach dem Update auf v0.11.0 (21.11.2026) -- Statuten-Generator:**
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261121d.sql
> sudo mkdir -p /opt/eeg/webapp-storage/statuten && sudo chown -R 82:82 /opt/eeg/webapp-storage/statuten
> docker compose up -d --build webapp latex-service
> ( crontab -l 2>/dev/null; echo "30 3 * * * cd /opt/eeg-platform && docker compose exec -T webapp php < scripts/statute_cleanup.php >> /var/log/eeg-statute-cleanup.log 2>&1" ) | crontab -
> ```
> Reihenfolge: zuerst die Migration (sonst Fehler beim Öffnen von „Statuten-Einladungen“), dann der Ordner (gehört
> sonst root, PHP kann keine PDFs schreiben), dann Container neu bauen (neue Vorlagen `statuten.tex` und
> `statuten_anzeige.tex` kommen mit dem latex-service-Image), zuletzt der tägliche Lösch-Cron.
> Prüfen: `ls -la /opt/eeg/latex-templates/ | grep statuten` darf nichts zeigen (sonst gewinnt eine alte Kopie im
> Volume). Admin → „Statuten-Einladungen“ → Testeinladung anlegen, Link im privaten Fenster öffnen, Fragebogen
> ausfüllen, „Statuten erzeugen“, alle drei PDFs öffnen, Einladung danach widerrufen.


> **Einmalig nach dem Update vom 10.12.2026 -- Design „Schlicht“**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261210.sql   # erlaubt 'schlicht', idempotent
> docker compose up -d --build webapp
> ```
> Danach als Platform-Admin unter Einstellungen → Design „Schlicht (nur Anmeldung)“ wählen und im
> Privatfenster `/portal/login`, „Passwort vergessen“ und 2FA ansehen. Ohne die Migration lehnt die Datenbank
> den Wert ab (Fehlermeldung beim Übernehmen); die anderen Designs laufen unverändert. Rückfall: im selben
> Reiter wieder „Neuer Look“ oder „Klassisch“ wählen.

> **Einmalig nach dem Update vom 11.12.2026 -- Keycloak-Anmeldeseite im Design „Schlicht“**:
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose up -d --build keycloak     # nur wenn Keycloak aktiv ist (COMPOSE_PROFILES=keycloak)
> ```
> Danach `https://auth.<DOMAIN>/realms/stromfueralle/account` (oder `/portal/login?keycloak=1`) im Privatfenster
> öffnen; Browser-Cache mit Strg+Shift+R umgehen. Keine Realm-Änderung nötig. Rückfall: `git revert` und neu bauen.

> **Einmalig nach dem Update vom 11.12.2026 -- Design „Modern“ und Hero-Banner-Schalter** (Migration nötig):
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261211.sql
> docker compose up -d --build webapp
> ```
> Danach als Platform-Admin unter Einstellungen → Design „Modern“ wählen und beim Hero-Banner den Haken setzen
> oder entfernen. Ohne die Migration lehnt die Datenbank den Wert „modern“ ab (Fehlermeldung beim Übernehmen), der
> Banner bleibt dann an. Rückfall: im selben Reiter ein anderes Design wählen.

> **Einmalig nach dem Update vom 19.12.2026 -- Design „Sand“** (Migration nötig):
> ```bash
> cd /opt/eeg-platform && git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261219.sql   # erlaubt 'sand', idempotent
> docker compose up -d --build webapp
> ```
> Danach als Platform-Admin unter Einstellungen → Design „Sand“ wählen. Ohne die Migration lehnt die Datenbank den Wert ab
> (Fehlermeldung beim Übernehmen), alle anderen Designs laufen unverändert. Rückfall: im selben Reiter ein anderes Design wählen.
> Logo: Liegen in `/opt/eeg/latex-templates/` eigene `logo-light.png`/`logo-dark.png` (früher über /admin/templates
> hochgeladen), gewinnen sie gegen die neuen transparenten Standard-Logos. Prüfen mit
> `ls -la /opt/eeg/latex-templates/ | grep logo`; haben sie einen weißen Grund, löschen (dann greift der Standard) oder
> unter /admin/templates eine transparente Fassung hochladen. Bilder für die Startseite: Dateien unter
> `webapp/public/images/` mit gleichem Namen ersetzen (Liste in `docs/DESIGN.md`), dann neu bauen.

> **Einmalig nach dem Update vom 20.12.2026 -- mosquitto loggt ins Docker-Log** (keine Migration):
> ```bash
> cd /opt/eeg-platform
> # 1. Neuen Stand holen und nur mosquitto neu starten (ESPs verbinden sich in Sekunden neu)
> git pull origin main && docker compose up -d mosquitto
> # 2. Erfolg prüfen: Status "healthy" und Log-Zeilen erscheinen
> docker compose ps mosquitto && docker compose logs --tail=5 mosquitto
> # 3. Alte, nicht mehr beschriebene Log-Datei (ca. 3,6 GB) löschen
> sudo rm /opt/eeg/mosquitto/log/mosquitto.log
> ```
> Rückfall: `git revert <commit>` und `docker compose up -d mosquitto` (schreibt dann wieder in die Datei).
> Ebenfalls am 20.12.2026: täglicher 03:00-Neustart abgeschaltet
> (`sudo mv /etc/cron.d/eeg-daily-reboot /root/eeg-daily-reboot.deaktiviert`; Rückgängig: umgekehrt verschieben).

> **Einmalig nach dem Update vom 21.12.2026 -- gebündelte ESP-Messwerte (Firmware 1.4.0)** (keine Migration).
> **Reihenfolge ist wichtig:** zuerst die Plattform aktualisieren, erst DANACH den Firmware-Release auf GitHub
> veröffentlichen. Ein alter mqtt-subscriber versteht das neue Bündelformat nicht und würde Nullwerte speichern.
> ```bash
> cd /opt/eeg-platform
> # 1. Neuen Stand holen, mqtt-subscriber neu bauen (nimmt alte UND neue Firmware an)
> git pull origin main && docker compose up -d --build mqtt-subscriber
> # 2. Erfolg prüfen: "healthy", Messwerte kommen weiter an
> docker compose ps mqtt-subscriber && docker compose logs --tail=20 mqtt-subscriber
> # 3. Doppelte keycloak_sync-Zeile in der crontab entfernen (lief jede Minute zweimal), behält die erste
> crontab -l > ~/crontab.bak-20261221 && crontab -l | awk '!(/keycloak_sync/ && seen++)' | crontab -
> crontab -l | grep -c keycloak_sync     # muss 1 ausgeben
> ```
> Erst danach Release `p1-smartmeter-v1.4.0` mit `p1-smartmeter.bin` anlegen (Ablauf: `esp32-firmware/p1-smart-meter/README.md`).
> Rückfall: Plattform `git revert <commit>` + Schritt 1; crontab `crontab ~/crontab.bak-20261221`; Firmware: Release
> 1.4.0 löschen und 1.3.2 als neuen Release 1.4.1 erneut veröffentlichen (Geräte installieren nur höhere Versionen).
>
> nginx-Proxy (10.0.0.144, eigener Host): `proxy_connect_timeout` 5s → 15s, damit kurze Netz-Aussetzer keine 503 mehr erzeugen:
> ```bash
> sudo sed -i.bak-20261221 's/proxy_connect_timeout 5s;/proxy_connect_timeout 15s;/' /etc/nginx/sites-available/70_stromfueralle.conf
> sudo nginx -t && sudo systemctl reload nginx
> grep -n proxy_connect_timeout /etc/nginx/sites-available/70_stromfueralle.conf   # zeigt 15s
> ```
> Rückfall: `sudo cp /etc/nginx/sites-available/70_stromfueralle.conf.bak-20261221 /etc/nginx/sites-available/70_stromfueralle.conf && sudo nginx -t && sudo systemctl reload nginx`.

> **Einmalig nach dem Update vom 26.12.2026 -- Firma/UID im Online-Beitritt, „Firma geprüft“** (Migration `migrate_20261226.sql`).
> ```bash
> cd /opt/eeg-platform
> # 1. Neuen Stand holen und Migration einspielen (vier neue Spalten, idempotent)
> git pull origin main && docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261226.sql
> # 2. Webapp und PDF-Dienst neu bauen (Vertragsvorlage bezugsvereinbarung.tex geändert)
> docker compose up -d --build webapp latex-service
> # 3. Erfolg prüfen: beide "healthy"
> docker compose ps webapp latex-service
> ```
> Rückfall: `git revert <commit>` und Schritt 2 (die neuen Spalten können bleiben, sie stören nicht).
> Hinweis: Niemand wird automatisch umgestellt -- Firmen zahlen erst nach „Firma geprüft“ per Überweisung.
> Liegt eine angepasste `bezugsvereinbarung.tex` in `/opt/eeg/latex-templates/`, gewinnt sie (alter SEPA-Absatz für alle).
