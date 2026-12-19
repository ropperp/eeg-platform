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
