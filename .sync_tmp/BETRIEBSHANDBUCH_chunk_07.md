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
