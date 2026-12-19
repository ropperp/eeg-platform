community-gebundene DB-Operation braucht ihren eigenen expliziten `DB::setCommunity()`-Aufruf,
auch wenn der restliche Code 1:1 wie im Web-Kontext aussieht. Und: ein Loop über mehrere
unabhängige Elemente (hier: Mails) sollte einen Fehler bei einem Element nie den gesamten Lauf
abbrechen lassen -- sonst reicht EIN kaputter Fall, um alles andere dauerhaft zu blockieren.

**Nachbesserung (10.10.2026, Lesestatus als Sichtbarkeits-Signal):** auch nach dem RLS-Fix blieb
für Patrick unklar, ob ein einzelner Report vom System überhaupt gefunden wurde oder nicht --
Patrick: "Kannst du, wenn du die Datei runterlädst, auch die E-Mail auf 'gelesen' setzen? Dann
weiß ich, ob meine Webseite [...] auch wirklich die Datei oder die E-Mail gelesen und gefunden
hat." Bisher wurde eine Mail erst ganz am Ende (nach erfolgreichem Parser-Lauf) als gelesen
markiert -- ein Fehlschlag mitten im Import war am Lesestatus also nicht von "Mail nie gefunden"
zu unterscheiden. `EdaAutoImporter::processMessage()` markiert jetzt direkt nach erfolgreichem
Dateidownload als gelesen, unabhängig vom weiteren Ausgang -- nur wenn schon der Download selbst
scheitert, bleibt die Mail ungelesen. Über einen Fehlschlag danach informiert weiterhin die
Alarm-Mail aus `fail()`, dafür gibt es aber keinen automatischen Wiederholungsversuch mehr (die
Mail gilt ja als gesehen) -- nur noch den manuellen Fallback über `/portal/eda/upload(-interval)`.

### Quartals-Energiedatenreport in EINER Datei: Abrechnung blockiert mit "fehlt: 2026-08, 2026-09" (16.10.2026)
Patrick hat für 2026-Q3 keine drei Monatsdateien, sondern EINEN Energiedatenreport mit
Auswertungszeitraum 01.07.–30.09.2026 am Stück aus dem EDA-Portal exportiert und hochgeladen --
Import lief erfolgreich durch (16 Datensätze, Status "ok", Datenqualität "16 L2"), aber der
Abrechnungslauf 2026-Q3 blieb mit "fehlt: 2026-08, 2026-09" gesperrt, obwohl die Datei (geprüft:
tatsächlich geöffnet und Sheets kontrolliert) alle drei Monate sauber enthielt -- Gesamtübersicht
eine Zeile je Zählpunkt für den GANZEN Zeitraum, Detailübersicht zusätzlich je Zählpunkt eine
eigene Zeile JE Kalendermonat mit eigener Datenqualität (Juli/August/September einzeln
"Vollständig"/"L1,L2").

**Ursache:** `Billing::missingMonths()` liest zur Vollständigkeitsprüfung `eda_imports.period_from`
und leitet daraus NUR den Monat des Imports ab (z.B. "2026-07"), ohne `period_to` überhaupt zu
berücksichtigen. Ein einzelner Import, dessen `period_from`/`period_to` einen ganzen Quartals-
zeitraum abdecken (hier: 01.07.–30.09.2026, aus dem Datei-Kopf "Auswertungszeitraum", siehe
`eda-parser/parser.py`), wurde dadurch nur als "Juli importiert" gewertet -- August und September
galten fälschlich als fehlend, obwohl ihre Daten in genau diesem einen Import bereits vorhanden
waren. Die eigentliche Rechensumme (`Billing::generateDrafts()`) war davon NICHT betroffen --
die summiert ohnehin direkt über `eda_measurements.time` im Zeitraum, unabhängig von der Anzahl
der Importe -- nur die Vollständigkeits-VORPRÜFUNG hing an dieser zu groben Monatsableitung.

Ein Quartals-Export in einer Datei ist dabei kein Sonderfall, sondern von EDA regulär unterstützt
und im Code bereits an anderer Stelle berücksichtigt: `eda_measurement_quality_monthly`
(`migrate_20261001.sql`) hält schon länger die monatsgenaue Datenqualität je Zählpunkt, genau
"unabhängig davon, ob ein Einzelmonat oder ein ganzes Quartal auf einmal exportiert wurde" (siehe
Docstring in `eda-parser/parser.py`) -- nur `missingMonths()` wurde bei dieser Umstellung am
01.10.2026 nicht mitgezogen.

**Fix:** `missingMonths()` liest jetzt zusätzlich `period_to` je Import und trägt JEDEN
Kalendermonat zwischen `period_from` und `period_to` (inklusive) als "importiert" ein, nicht mehr
nur den Monat von `period_from`. Drei separate Monatsdateien (bisheriger Normalfall, period_from
und period_to liegen dort im selben Monat) verhalten sich dadurch unverändert.

**Merksatz:** Wenn eine Funktion aus einem Zeitstempel-PAAR (`period_from`/`period_to`) nur den
EINEN Wert tatsächlich ausliest, sollte sie entweder explizit dokumentieren, warum das reicht
(z.B. "deckt laut Vertrag immer nur einen Monat ab"), oder defensiv beide Werte berücksichtigen --
sobald sich die zugrunde liegende Annahme (hier: "eine Datei = ein Kalendermonat") in der Praxis
als nicht mehr zwingend herausstellt, bricht sonst lautlos genau diese Annahme.

### EDA-Datenqualität in der Abrechnung: von Hand setzen entfernt, automatisch ermittelt (16.10.2026)
Patrick musste bei jedem Abrechnungslauf in der Spalte "EDA-Datenqualität" selbst "vollständig"
oder "unvollständig" auswählen und per Button setzen, obwohl die Plattform die L1/L2/L3-Qualität
längst aus den importierten Daten kennt (derselbe automatische L3-Check blockiert die Freigabe
ja schon) -- Patrick: "Wenn du eigentlich prüfst, ob L1-, L2- oder L3-Werte drinnen sind, dann
prüfst du es ja eh schon. Kannst du mir [...] nicht gleich sagen, welche Datenqualität die Daten
haben?"

**Fund:** `migrate_20261001.sql` hatte schon `eda_measurement_quality_monthly.completeness`
(COMPLETE/INCOMPLETE je Zählpunkt und Monat, direkt aus der EDA-Spalte "Status
Datenübermittlung") eingeführt -- der Parser befüllt die Spalte seither bei jedem Import, aber
KEINE einzige PHP-Stelle las sie jemals aus. Der manuelle `eda_status`-Dropdown auf
`billing_runs` (seit `migrate_20260805.sql`) blieb dadurch die einzige Quelle für dieses
Kriterium, obwohl die eigentlich nötigen Daten längst automatisch vorlagen.

**Fix:** Neue Methode `Billing::edaQualitySummary()` liest `eda_measurement_quality_monthly` für
den Abrechnungszeitraum aus und leitet daraus denselben vollständig/unvollständig-Status
automatisch ab (plus L1/L2/L3-Zähler für die Anzeige) -- `unbekannt`, falls noch keine
monatsgenauen Daten vorliegen (Altimporte von vor dem 01.10.2026), blockiert wie bisher nicht.
`Billing::datenqualitaetProblem()` nutzt das jetzt statt des manuellen Felds.
`billing_runs.eda_status`, `Billing::setEdaStatus()` und die Route
`/portal/billing/:id/eda-status` sind entfernt (keine anderen Aufrufer mehr) -- die Spalte in der
DB bleibt unangetastet (kein Migrations-Rückbau nötig, rein historisch).

**Nebenbei (gleicher Anlass):** "Test-Vorschau" (Beispiel-Rechnung) und "SEPA-Test-XML" auf
`/portal/billing` stehen jetzt ganz unten statt ganz oben -- Werkzeuge für die Ersteinrichtung
bzw. gelegentliche Prüfung, kein täglicher Bedarf (Patrick: "wenn dann die Abrechnung
funktioniert, braucht man keine Tests und keine Vorschau mehr").

### Rollen-Wechsel merkt sich den Zustand nicht über Login hinweg (16.10.2026)
Patrick ist gleichzeitig Platform-Admin UND Obmann mehrerer EEGs -- nach jedem Logout/Login
sprang die aktive Rolle aber immer zurück auf Platform-Admin, selbst wenn er zuvor bewusst als
Obmann einer bestimmten EEG gearbeitet hatte: "Wenn ich mich jetzt als Obmann anmelde, dann
möchte ich, wenn ich mich wieder einlogge, wieder als Obmann sein und nicht als Admin."

**Ursache:** `Auth::establishSession()` wählte bei JEDEM Login über `pickDefaultRole()` immer
dieselbe feste Priorität (platform_admin > manager > member), unabhängig davon, welche Rolle in
der vorigen Sitzung zuletzt aktiv war.

**Fix:** Neue Spalten `users.last_active_community_id`/`last_active_role`/`last_active_member_id`
(`migrate_20261016.sql`) -- `Auth::switchRole()` persistiert die aktive Rolle jetzt zusätzlich
zur Session in die DB, `establishSession()` versucht beim Login zuerst, genau diese Rolle
wiederherzustellen, und fällt nur auf `pickDefaultRole()` zurück, falls sie nicht mehr existiert
(z.B. Rolle inzwischen entzogen) oder noch nie gewechselt wurde.

**Dabei entdeckt (noch nicht ausgelöst, aber mit demselben Refactor gleich mit behoben):** der
Vergleich in `switchRole()` prüfte `$r['community_id'] === $communityId` ungefiltert -- für
platform_admin ist `community_id` in der DB aber echtes `NULL`, während das Rollen-Dropdown
(`layouts/portal.php`) dafür eine leere Zeichenkette `''` postet. `null === ''` ist in PHP
IMMER falsch, ein Wechsel ZURÜCK auf Platform-Admin über das Dropdown wäre dadurch potenziell nie
angekommen (nur nie aufgefallen, weil ein Logout/Login bisher ohnehin automatisch auf
Platform-Admin zurückfiel -- mit dem heutigen Fix wäre das nicht mehr der Fall gewesen). Neue
Hilfsfunktion `Auth::findRole()` normalisiert `NULL`/`''` als gleichwertig und wird jetzt sowohl
von `switchRole()` als auch von der neuen Login-Wiederherstellung genutzt.

**Merksatz:** Beim Vergleich von Fremdschlüssel-Werten, die sowohl aus der DB (`NULL`) als auch
aus einem HTML-Formular (`''`) stammen können, IMMER auf Gleichwertigkeit normalisieren, bevor
mit `===` verglichen wird -- sonst trifft der Vergleich für genau den Fall nie zu, der in der DB
als `NULL` steht.

### Rechnungsposition bearbeiten ("Speichern") -> "Seite nicht gefunden" (18.10.2026)
Patrick wollte in einer Rechnung die Position "Beitragsbefreiung für Pilotmitglieder Q3" von
-6,00 € auf -4,00 € anpassen -- Klick auf "Speichern" landete statt auf der Rechnung auf der
echten App-404-Seite ("Seite nicht gefunden", Stecker-Icon), obwohl die Route
(`POST /portal/billing/invoices/:id/items/:itemId/update`) im Code eindeutig existierte und die
Bearbeiten-Seite selbst (GET) ganz normal lud.

**Ursache:** `Router::dispatch()` (`webapp/src/Router.php`) wandelt `:param`-Platzhalter per
`preg_replace('/:([a-z_]+)/', ...)` in Named-Capture-Groups um -- `[a-z_]+` matcht aber NUR
Kleinbuchstaben. Bei `:itemId` endet das Matching deshalb schon bei "item" (dem ersten
Großbuchstaben "I"), die restlichen Zeichen "Id" bleiben als LITERALER Text im fertigen Muster
stehen. Das Ergebnis-Muster verlangt also wortwörtlich `.../items/<beliebiger-Wert>Id/update`
-- eine UUID wie `eccafccd-...-a5051a` endet nie auf "Id", die Route konnte deshalb NIE matchen,
unabhängig vom tatsächlichen Wert im Pfad. `preg_match()` liefert dabei `0` (kein Fehler, kein
Warning) -- der `foreach`-Loop in `dispatch()` findet dadurch für JEDEN Request auf diese Route
schlicht keinen Treffer und fällt auf die normale 404-Seite zurück, genau wie bei einer
tatsächlich nicht existierenden URL. Betraf nicht nur diese eine Route, sondern ALLE Routen mit
einem camelCase-Parameternamen: `:itemId` (3 Routen: Rechnungsposition bearbeiten/löschen,
Zusatzposition löschen) und `:invoiceId` (Gutschrift als erledigt markieren) -- vermutlich nie
aufgefallen, weil diese vier Aktionen bisher kaum benutzt wurden.

**Fix:** `[a-z_]+` auf `[a-zA-Z_]+` erweitert -- erfasst jetzt den kompletten Parameternamen,
unabhängig von Groß-/Kleinschreibung. Die Pattern-Logik wurde dabei in eine eigene, public
static Methode `Router::buildPattern()` ausgelagert, damit sie ohne Request-/Superglobals-Kontext
automatisiert testbar ist (`tests/router_test.php`, 4 neue Tests inkl. genau diesem Fall).

**Merksatz:** Ein Zeichenklassen-Muster wie `[a-z_]+` zum Zerlegen von selbst gewählten
Bezeichnern (hier: Routen-Parameternamen) ist nur so robust wie die tatsächlich verwendete
Namenskonvention -- sobald irgendwo (auch nur in einer von vielen Routen) von der Konvention
abgewichen wird (hier: camelCase statt durchgehend lowercase), bricht das lautlos, mit `0` statt
einem Fehler. Bei Routing-/Parsing-Mustern für selbst vergebene Namen lieber von Anfang an
großzügig fassen (`[a-zA-Z0-9_]+` o.ä.) statt die Namenskonvention stillschweigend vorauszusetzen.

### "Teilnahme ab" auf der Rechnung stimmte bei 8 von 11 Rechnungen nicht mit EDA überein (18.10.2026)
Nach Einführung des "Teilnahme ab TT.MM.JJJJ"-Hinweises unter dem Zählpunkt (bei unterjährigem
