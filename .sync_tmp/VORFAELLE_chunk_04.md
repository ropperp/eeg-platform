```
[unhandled] PDOException: SQLSTATE[XX000]: Internal error: 7 ERROR: unsupported subplan type
for SkipScan: Result in /var/www/html/src/DB.php:66
```
Ursache: `/api/live/:slug` schloss gespiegelte Demo-Zählpunkte (`mirror_source_metering_point_id`,
siehe migrate_20260906.sql) über `metering_point_id NOT IN (SELECT id FROM metering_points
WHERE ...)` aus. TimescaleDBs SkipScan-Optimierung für `DISTINCT ON` auf `esp_measurements`
(einem Hypertable) kommt mit diesem NOT-IN-Subplan nicht zurecht und wirft intern einen Fehler --
reproduzierbar bei JEDEM Aufruf dieser Route. `communityLivePower()` (dieselbe Ausschluss-Logik,
aber für die eingeloggte Dashboard-Ansicht) war davon nie betroffen, weil sie von Anfang an einen
`JOIN metering_points mp ON mp.id = ... AND mp.mirror_source_metering_point_id IS NULL` statt
eines NOT-IN-Subplans verwendet hat. **Fix:** `/api/live/:slug` auf dasselbe JOIN-Muster
umgestellt (kein Migrations-/Setup-Skript nötig, reine Code-Änderung) -- bei einem ähnlichen
Fehlerbild (SkipScan/Subplan-Fehler im Log) grundsätzlich zuerst prüfen, ob irgendwo noch eine
`NOT IN (SELECT ...)`-Variante der `mirror_source_metering_point_id`-Ausschlussregel existiert,
und auf JOIN umstellen.
**Wichtige Nebenerkenntnis:** die generische Fehlerseite zeigt den technischen Fehlertext NUR für
eingeloggte Nutzer (`Auth::check()`-Gate in `renderFatalErrorPage()`) -- ein anonymer `curl`-Test
liefert deshalb nur "Es ist ein unerwarteter Fehler aufgetreten" ohne jedes Detail. Der einzige
Weg zum tatsächlichen Fehlertext ist `docker compose logs webapp | grep -i unhandled` (aus dem
Repo-Root, siehe oben).

**3. Chart.js-CDN-Skript von der eigenen Content-Security-Policy blockiert (dritte, eigentliche
Ursache für den weiterhin leeren Browser -- Fix 1+2 behoben bereits den Server, per `curl`
bestätigt vollständig korrektes JSON, aber im Browser blieb die Anzeige leer bzw. zeigte
"Verbindung zu den Live-Daten fehlgeschlagen").** `live.php` lud Chart.js bisher extern über
`<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js">`. Die
CSP aus dem OWASP-Audit (`webapp/docker/nginx.conf`, 14.08.2026) setzt aber bewusst
`script-src 'self' 'unsafe-inline'` OHNE jede fremde Domain -- genau um das Nachladen fremder
Skripte zu verbieten. Der Browser blockierte das Skript deshalb lautlos (kein Netzwerkfehler,
einfach eine CSP-Verletzung in der Browser-Konsole), `Chart` blieb undefiniert, `drawChart()`
warf eine Exception, die vom eigenen `catch`-Block in `refresh()` als generische
"Verbindung fehlgeschlagen"-Meldung angezeigt wurde -- obwohl der Datenabruf selbst erfolgreich
war. **Fix:** Chart.js lokal eingebunden statt von einem fremden CDN geladen (passend zur
CSP-Absicht, ohne sie aufzuweichen) -- `npm pack chart.js@4` (registry.npmjs.org, im Gegensatz
zu `cdn.jsdelivr.net` von diesem Sandbox-Proxy direkt erreichbar), `dist/chart.umd.min.js`
daraus nach `webapp/public/assets/js/vendor/chart.umd.min.js` kopiert (gleiches Vendor-Muster
wie die bereits vorhandenen `gsap.min.js`/`ScrollTrigger.min.js` dort), `live.php`s
`<script src="...">` auf `/assets/js/vendor/chart.umd.min.js` umgestellt. Kein
Migrations-/Setup-Skript nötig, reine Code-/Datei-Änderung -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv. **Merksatz bei "Backend liefert laut curl
korrekte Daten, Browser zeigt trotzdem nichts/einen Fehler":** immer auch an die
Content-Security-Policy denken, besonders wenn irgendwo ein `<script src="https://...">` auf
eine fremde Domain zeigt -- `grep -rn "https://.*\.js\"" webapp/src` findet solche Stellen,
sollte im gesamten Code eigentlich nie wieder vorkommen.

### ESP32-Firmware: automatisches OTA-Update von GitHub Releases -- erster echter Hardware-Test (10.09.2026)

Das Auto-Update-Feature (`esp32-firmware/p1-smart-meter/p1-smart-meter.ino`,
`checkForFirmwareUpdate()`) war ursprünglich ohne ESP32-Toolchain geschrieben und nie kompiliert
worden. Patrick hat es an einem Tag über mehrere Testrunden mit echter Hardware auf Herz und
Nieren geprüft -- sechs unabhängige Fehler kamen dabei zum Vorschein, jeder erst durch den
vorigen Fix sichtbar geworden (Log-Ringpuffer nirgends angezeigt → `IncompleteInput` beim
JSON-Parsen → `Wrong HTTP Code` bei einem von GitHub nicht befolgten Redirect →
`connection refused` trotz aufgelöstem Redirect → Compile-Fehler durch eine in Patricks
ESP32-Core-Version nicht mehr existierende API → erneut `connection refused`, diesmal durch zu
knapp aufeinanderfolgende TLS-Verbindungen ohne Pause dazwischen). Ab Version `1.3.1`/`1.3.2`
lief der komplette Zyklus (erkennen → herunterladen → flashen → neu starten) erstmals fehlerfrei
durch, rein automatisch über WLAN. Vollständige Chronologie mit Ursache und Fix je Fehler:
`esp32-firmware/p1-smart-meter/README.md`, Abschnitt "Debugging-Geschichte des ersten echten
Testlaufs". Betrifft ausschließlich die ESP32-Firmware, keine Plattform-/Server-Änderung -- kein
Migrations-/Setup-Skript nötig.

### latex-service dauerhaft "unhealthy" trotz laufendem Dienst (Vorfall 24.09.2026, gelöst)
Beim ersten echten Testlauf von `scripts/health_monitor.sh` (siehe Abschnitt "Raspberry Pi hängt
sich auf" oben -- der Cron dafür war auf Patricks Pi bis dahin nie eingerichtet gewesen) zeigte
sich: `latex-service` war dauerhaft `unhealthy`, obwohl `docker compose logs latex-service` ganz
normal "latex-service listening on :3210" zeigt und der Dienst grundsätzlich funktioniert.
**Ursache:** der Healthcheck in `docker-compose.yml` rief `curl -f http://localhost:3210/health`
auf -- das `node:20-slim`-Basisimage von `latex-service/Dockerfile` installiert aber KEIN `curl`.
Der Healthcheck schlug deshalb bei JEDEM Aufruf mit "executable file not found" fehl, unabhängig
vom tatsächlichen Zustand des Dienstes -- Docker markierte den Container dauerhaft unhealthy,
`health_monitor.sh` versuchte ihn alle 5 Minuten neu zu starten (erfolglos, weil der Healthcheck
ja weiterhin fehlschlägt, ganz gleich wie oft neu gestartet wird) und verschickte wiederholt
Alarm-Mails. **Fix:** Healthcheck auf Node's eingebautes `fetch()` umgestellt (kein zusätzliches
Paket nötig, Node 20 hat globales `fetch` bereits eingebaut):
```yaml
test: ["CMD", "node", "-e", "fetch('http://localhost:3210/health').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"]
```
Reine compose-Konfig-Änderung, kein Image-Rebuild zwingend nötig (der Healthcheck steht in
`docker-compose.yml`, nicht im Dockerfile) -- mit dem nächsten `git pull && docker compose up -d`
(bzw. `--build`, funktioniert genauso) aktiv.

> **Zusätzlicher Stolperstein beim erstmaligen Einrichten des Health-Monitor-Crons auf einem
> NICHT-root-Cron-Nutzer** (wie Patricks `admin`-User): `/var/log` gehört auf den meisten
> Systemen `root` und ist für andere Nutzer nicht beschreibbar -- ein Cron-Eintrag, der per
> `>> /var/log/eeg-health.log` in eine noch NICHT existierende Datei schreiben will, scheitert
> deshalb lautlos (Cron mailt Fehler standardmäßig lokal zu, was hier nicht eingerichtet ist).
> Einmalig die Datei als root anlegen und dem Cron-Nutzer übergeben, danach funktioniert das
> reine Anhängen (`>>`) auch ohne Schreibrecht auf das Verzeichnis selbst:
> ```bash
> sudo touch /var/log/eeg-health.log
> sudo chown <cron-user>:<cron-user> /var/log/eeg-health.log
> ```

### Abrechnung: "Abrechnungslauf nicht gefunden" trotz gerade angelegtem Lauf (Vorfall 26.09.2026, gelöst)
Patrick wollte erstmals eine MONATLICHE Testabrechnung (Juli) statt der üblichen Quartalsabrechnung
durchführen -- Lauf unter `/portal/billing` angelegt, EDA-Datei hochgeladen (taucht unter "EDA
Imports" korrekt auf), aber ein Klick auf "Rechnungs-Entwürfe berechnen" lieferte "Abrechnungslauf
nicht gefunden", obwohl der Lauf nachweislich existierte -- auch nach Löschen und Neu-Anlegen.

**Ursache:** `POST /portal/billing/generate` (und ebenso `/portal/billing/release`) hat -- anders
als JEDE andere `/portal/billing/*`-Route -- **kein `DB::setCommunity($communityId)` vor dem Aufruf
von `Billing::generateDrafts()`/`Billing::finalize()`** gesetzt. Beide Methoden lesen den Lauf aber
als ALLERERSTE Abfrage per rohem `SELECT * FROM billing_runs WHERE id = ?` (ohne `community_id` in
der WHERE-Klausel), noch bevor sie selbst irgendwo `DB::setCommunity()` aufrufen. Row-Level-Security
(`database/init.sql`: `CREATE POLICY community_isolation ON billing_runs USING (community_id =
current_setting('app.community_id', true)::uuid)`) verwirft dadurch bei dieser einen Abfrage
AUSNAHMSLOS JEDE Zeile -- `app.community_id` war für diese Anfrage schlicht noch nie gesetzt worden
(jede PHP-FPM-Anfrage startet mit einer frischen DB-Verbindung, kein zeilenübergreifender Zustand).
Der Lauf existierte die ganze Zeit völlig korrekt, RLS hat ihn nur unsichtbar gemacht.

**Fix:** `DB::setCommunity($communityId);` in beiden Routen ergänzt, direkt nach
`Auth::activeCommunityId()`, exakt wie in allen anderen `/portal/billing/*`-Routen bereits üblich.
Reine Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv. **Merksatz:** bei JEDER neuen Route, die eine
RLS-geschützte Tabelle per ID abfragt, MUSS `DB::setCommunity()` VOR der ersten Abfrage stehen --
sonst liefert die Abfrage nicht etwa einen Fehler, sondern lautlos "nichts gefunden", was leicht als
Datenproblem statt als fehlender Community-Kontext missverstanden wird.

> **Zweiter, unabhängiger Fund beim selben Test: EDA-Import warnte fälschlich vor "fehlenden"
> Zählpunkten später beigetretener Mitglieder.** Patrick: "schau auch immer, ob die Mitglieder in
> diesem Zeitraum schon dabei waren, weil ich immer wieder die Nachricht bekomme, dass gewisse
> Mitglieder noch nicht in dieser XLSX-Datei vorhanden sind -- das ist deswegen, weil ein paar erst
> später beigetreten sind." `eda-parser/parser.py` (`import_to_db()`) verglich bisher ausschließlich
> den HEUTIGEN `active`-Status eines Zählpunkts gegen den Datei-Inhalt, unabhängig vom importierten
> Zeitraum -- ein erst im September beigetretenes Mitglied ist heute aktiv, konnte im JULI-Export
> aber unmöglich auftauchen, wurde also fälschlich als "fehlender Zählpunkt, evtl. Abmeldung/
> Zählerwechsel" gemeldet. **Fix:** dieselbe Grenze wie in `Billing::generateDrafts()`
> (`member_since <= period_to`) jetzt auch hier, zusätzlich `member_until` für zwischenzeitlich
> ausgetretene Mitglieder berücksichtigt -- auf reine Kalendertage (`.date()`) verglichen, um
> dieselbe Zeitzonen-Fallgrube wie bei `Billing::missingMonths()` von vornherein zu vermeiden.
> Reine Code-Änderung, kein Migrations-/Setup-Skript nötig.
>
> **Offene Frage/Feature-Wunsch von Patrick, NICHT umgesetzt (Architektur-Entscheidung nötig):**
> er hätte gerne, dass beim Anlegen eines Abrechnungszeitraums direkt die zugehörige EDA-Datei
> ausgewählt/hochgeladen wird, damit beide "zusammengehören", statt wie bisher rein über
> überlappende Datumsbereiche zwischen `billing_runs` und `eda_imports`/`eda_measurements`
> zugeordnet zu werden (kein FK zwischen den beiden Tabellen). Mit dem Fix oben funktioniert die
> bestehende datumsbasierte Zuordnung aber bereits korrekt -- ob die explizite Verknüpfung als
> UX-Verbesserung trotzdem gewünscht ist, muss Patrick noch entscheiden, bevor das umgesetzt wird.

### Rechnungs-PDF: Feedback nach der ersten echten Abrechnung (26.09.2026)
Direkt nach dem oben behobenen Bug lief Patricks erste echte Testabrechnung durch -- drei
Kleinigkeiten am `rechnung.tex`-Layout bzw. der PHP-Erweiterung fielen ihm dabei auf:

**1. Gutschrift wurde als Minusbetrag mit falscher Beschriftung angezeigt.** Der grüne
Summenbalken zeigte bei einem Guthaben-Fall bisher `Ihr Guthaben` + den (negativen) Betrag,
z. B. "EUR -3,90". Patrick: "Ihr Guthaben sollten Sie ja keines haben, weil wir es ja
überweisen, und dann ist es kein Guthaben mehr, sondern eine Gutschrift" -- außerdem sollte der
