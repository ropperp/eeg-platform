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
