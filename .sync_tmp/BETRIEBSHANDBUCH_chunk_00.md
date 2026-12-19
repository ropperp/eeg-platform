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
