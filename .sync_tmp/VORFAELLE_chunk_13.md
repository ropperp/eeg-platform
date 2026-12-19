Beitritt) prüfte Patrick die Q3-2026-Entwürfe gegen den echten EDA-Energiedatenreport -- bei 8
von 11 Rechnungen stimmte das angezeigte Datum nicht, mehrere lagen genau 1 Tag zu früh. Bei
Lorenz zusätzlich strukturell falsch: Bezugs- und Einspeise-Zählpunkt haben laut EDA
UNTERSCHIEDLICHE Start-Zeitpunkte (08.07. bzw. 07.07.), die Rechnung zeigte aber für beide
Positionen dasselbe Datum.

**Ursache (zwei getrennte Probleme):**
1. Das Datum kam aus `members.member_since` (Beitrittsdatum des Mitglieds) statt aus dem
   tatsächlichen EDA-Teilnahmezeitraum des jeweiligen Zählpunkts -- strukturell falsch, sobald
   der EDA-Zeitraum vom Beitrittsdatum abweicht (z.B. Zählpunkt-Aktivierung erst nach
   Vertragsabschluss) oder zwei Zählpunkte desselben Mitglieds unterschiedlich beginnen.
2. Der EDA-Parser (`eda-parser/parser.py: _parse_gesamtuebersicht()`) liest aus der Spalte
   "Zeitraum" (Format "DD.MM.JJJJ-DD.MM.JJJJ") bisher nur das ENDE ("bis", als Zeitstempel der
   Monatszeile) -- der Anfang ("von") wurde geparst und sofort wieder verworfen, stand also für
   eine korrekte Anzeige gar nicht zur Verfügung.

**Fix:**
- `_parse_gesamtuebersicht()` liest jetzt auch "von" und gibt es als reines `date`-Objekt
  zurück (bewusst OHNE `tz_localize`, anders als "bis" -- genau die Zeitzonen-Falle vermeiden,
  die bei `eda_imports.period_from/period_to` schon einmal zu einem Tag-Versatz geführt hat,
  siehe `Billing::missingMonths()`-Kommentar). Neue Spalte `eda_measurements.teilnahme_von DATE`
  (`migrate_20261018c.sql`), beim Import mitgespeichert.
- `Billing::generateDrafts()` ermittelt je Zählpunkt `MIN(teilnahme_von)` aus dem
  Abrechnungszeitraum und speichert es (nur wenn NACH Zeitraumbeginn) als neue Spalte
  `invoice_items.teilnahme_ab DATE` direkt bei der jeweiligen Bezugs-/Einspeisungsposition --
  nicht mehr eine einzige, fürs ganze Mitglied geltende Fallback-Berechnung.
- `rechnungPositionenLatex()` (`webapp/src/functions.php`) liest `teilnahme_ab` jetzt PRO
  ZEILE aus dem jeweiligen `invoice_items`-Datensatz statt einen einzigen Wert für die ganze
  Liste entgegenzunehmen -- deckt den Lorenz-Fall (unterschiedliche Daten für Bezug/Einspeisung)
  korrekt ab.

**Wichtig beim Einspielen:** bereits importierte Monate (Juli-September 2026) haben
`teilnahme_von = NULL`, weil der alte Parser diesen Wert nie gespeichert hat -- kein
automatischer Backfill möglich (das Rohdatum existiert nur in der ursprünglichen EDA-Datei, nicht
mehr in der DB). Die betroffenen Monate müssen nach dem Update einmal ERNEUT importiert werden
(für noch nicht freigegebene/abgeschlossene Läufe jederzeit möglich, siehe
`_billing_period_finalized()` in `eda-parser/parser.py`) -- danach berechnet "Entwürfe neu
berechnen" korrekte `teilnahme_ab`-Werte.

**Merksatz:** Ein in einer Datenquelle vorhandener Wert, der beim Parsen nur TEILWEISE
übernommen wird (hier: nur "bis" aus einem "von-bis"-Bereich), geht beim Verwerfen des Rests
ENDGÜLTIG verloren -- eine spätere Anzeige braucht dann zwingend einen erneuten Import der
Originaldaten, ein nachträglicher Fix im Anzeige-Code allein reicht nicht. Lieber von Anfang an
alles aus einer strukturiert vorliegenden Datenquelle übernehmen, auch wenn zunächst nur ein Teil
gebraucht wird.

### Ein falsches Zeichen in einem CSS-Kommentar machte fast die gesamte Stylesheet-Datei unwirksam (24.10.2026)
Direkt nach dem Deploy eines Navbar-Ausrichtungs-Fixes (PR #251) meldete Patrick per Screenshot:
Feature-Icons auf der Startseite komplett leer, kein 3-Spalten-Grid mehr (alles einspaltig mit
riesigen Lücken untereinander), keine sichtbaren Card-Rahmen/Schatten. Buttons/Links in der
Navbar selbst sahen dagegen weiterhin unauffällig korrekt aus -- das hat die Diagnose zunächst
erschwert, bis klar wurde, dass GENAU DORT die Ursache lag.

**Ursache:** Im selben PR wurde ein erklärender CSS-Kommentar innerhalb der neuen
`.navbar nav { ... }`-Regel versehentlich mit HTML-Syntax geschlossen (`-->`) statt mit
CSS-Syntax (`*/`):
```css
.navbar nav {
  /* ... Erklärtext ...
     ... erst wirksam -- die setzte flex-Eigenschaften auf einem Element, das noch gar kein
     flex-Container war. -->      <-- falsch, hätte */ sein müssen
  display: flex;
  align-items: center;
}
```
Der Kommentar schließt dadurch technisch nie -- der Parser sucht einfach das nächste
`*/`-Zeichenpaar irgendwo weiter unten in der Datei und verschluckt dabei ALLES dazwischen,
inklusive der eigentlich beabsichtigten schließenden `}` von `.navbar nav` sowie zweier
kompletter Folgeregeln. Moderne Browser unterstützen natives CSS-Nesting (verschachtelte
Selektoren ohne Präprozessor) -- dadurch wurde praktisch die GESAMTE restliche Datei (ca. 500
von 650 Zeilen: Cards, Grid, Feature-Icons, Tabellen, Formulare, Alerts, ...) fälschlich als
verschachtelt unter `.navbar nav` interpretiert und galt damit nur noch für Elemente
*innerhalb* der Navbar -- für alles andere (Feature-Cards, Tabellen, Formulare usw. auf jeder
Seite, die `app.css` nutzt) griff praktisch keine dieser Regeln mehr.

**Diagnose:** Ein Brace-Balance-Check der ganzen Datei (Kommentare vorher sauber entfernt, dabei
Zeilenumbrüche erhalten, um Zeilennummern nicht zu verschieben) zeigte eine einzelne, bis zum
Dateiende offene `{` -- lokalisiert exakt auf die Zeile der betroffenen `.navbar nav`-Regel.
Ein isolierter Playwright-Rendertest mit den echten Projekt-Assets (CSS/JS/Icon-Sprite) hat den
gemeldeten Bug 1:1 reproduziert (`getComputedStyle()` zeigte u.a. `display:block` statt `grid`
für `.grid-3`, `padding:0` statt `1.5rem` für `.card`) und nach dem Fix die korrekte
Wiederherstellung bestätigt.

**Fix:** Ein Zeichen (`-->` → `*/`), siehe PR #252.

**Merksatz:** Ein falsch geschlossener CSS-Kommentar ist kein lokal begrenzter Fehler -- durch
natives CSS-Nesting in modernen Browsern kann ein einzelnes falsches Zeichen irgendwo mitten in
der Datei dazu führen, dass praktisch der gesamte Rest der Stylesheet-Datei plötzlich unter
einem völlig anderen, meist sehr spezifischen Selektor "gefangen" ist und dadurch so gut wie
überall sonst auf der Seite wirkungslos wird -- UND dabei täuschend wenig auffällt, wenn
ausgerechnet die Elemente innerhalb des "gefangenen" Selektors (hier: der Navbar) noch richtig
aussehen. Bei einem derart großflächigen, unerklärlichen Styling-Ausfall nach einer CSS-Änderung
lohnt sich zuerst ein Brace-Balance-Check der ganzen Datei, bevor man einzelne Regeln verdächtigt.
