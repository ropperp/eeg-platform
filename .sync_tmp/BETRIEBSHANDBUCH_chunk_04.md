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
