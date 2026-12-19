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
