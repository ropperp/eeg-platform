`beitrittserklaerung_formular.tex` mit: "irgendwas passt noch nicht, weil jetzt irgendeine
Zentimeterangabe auch bei der Unterschrift dabei ist." Alle drei PDFs zeigten tatsächlich
"3.25cm2pt" als sichtbaren Klartext direkt über jeder Unterschrift.

**Ursache:** `entrypoint.sh` (latex-service) hat beim ALLERERSTEN Start (leeres Volume
`/opt/eeg/latex-templates`) früher pauschal ALLE mitgelieferten Standard-Vorlagen einmalig ins
Volume kopiert, damit latex-service nicht ohne jede Vorlage dasteht. Das Volume hat seitdem
Vorrang vor der im Image mitgelieferten Fassung -- unabhängig davon, ob ein Admin die jeweilige
Datei je über `/admin/templates` tatsächlich angepasst hat. Jedes künftige
`git pull && docker compose up -d --build` lieferte dadurch zwar ein neues Image mit frischen
Standard-Vorlagen, das Volume blieb aber für IMMER auf dem Stand des allerersten Starts
eingefroren -- `beitrittserklaerung_formular.tex` auf dem Server kannte das neu eingeführte
`\floatsig`-Makro (siehe vorheriger Vorfall) deshalb schlicht nicht. LaTeX behandelt einen
unbekannten Befehl mit Argumenten nicht als Fehler, der die PDF-Erzeugung abbricht, sondern gibt
die Argumente ersatzweise als Klartext aus -- daher "3.25cm2pt" direkt im Dokument statt eines
sofort sichtbaren Fehlers. Betraf vermutlich nicht nur die drei heute geänderten Vorlagen,
sondern grundsätzlich jede .tex-Datei, die seit dem allerersten Start nie über die
Admin-Oberfläche neu hochgeladen wurde -- jeder in der Vergangenheit gemergte Vorlagen-Fix könnte
auf demselben Weg nie auf dem Produktivserver angekommen sein, ohne dass das bisher aufgefallen
wäre.

**Fix:**
- `latex-service/service.js`: neue `resolveTemplatePath()` -- Volume hat Vorrang, fällt aber
  jetzt live auf `templates-default` (im Image) zurück, wenn die angeforderte Datei im Volume
  fehlt. Exakt dasselbe Zwei-Ebenen-Muster wie `adminFilePath()` in `webapp/public/index.php`
  für Logo/Hero-Banner (das Problem existierte dort NICHT, weil dieses Muster dort von Anfang an
  so gebaut war).
- `entrypoint.sh`: das einmalige pauschale Hineinkopieren beim ersten Start entfernt -- mit dem
  neuen Fallback in `service.js` überflüssig (und würde das Problem bei jeder Neuinstallation
  sofort wieder reproduzieren).
- **Einmaliger manueller Schritt auf dem Produktivserver nötig** (kein Code kann das von hier aus
  nachholen): die bereits im Volume eingefrorenen, nie über die Admin-Oberfläche tatsächlich
  angepassten .tex-Dateien müssen einmalig gelöscht werden, damit der neue Fallback überhaupt
  greifen kann -- siehe `docs/BETRIEBSHANDBUCH.md`, Eintrag vom 04.10.2026.

**Merksatz:** ein "Volume hat Vorrang vor Image"-Muster für Admin-Customization braucht IMMER
einen Fallback beim tatsächlichen Lesezugriff (nicht nur eine einmalige Kopier-Aktion beim
Containerstart) -- sonst "versteinert" jede Datei, die auch nur zufällig einmal ins Volume
gelangt ist (und sei es nur, weil ein Setup-Skript sie dorthin kopiert hat), auf dem Stand genau
dieses Zeitpunkts, für immer, ohne dass das irgendwo sichtbar wird. Admin-Customization-Dateien
sollten nur dann im Volume landen, wenn sie tatsächlich über die dafür vorgesehene
Upload-Funktion hochgeladen wurden -- nie durch einen pauschalen Kopiervorgang im Hintergrund.

### Unterschrift-Zuschnitt zweite Runde: Führungslinie im Canvas statt reiner Tinten-Bounding-Box (04.10.2026)
Zusätzlich zum obigen Vorfall wünschte sich Patrick eine konzeptionelle Verbesserung: "wenn ich
mit Ropper unterschreibe, [sollen] die Ps unter die Linie gehen [...] wir können [...] eine Linie
im Unterschriftsfeld machen, auf der man fast ganz unten unterschreibt. Wenn man unter die Linie
kommt, ist es noch unter der Linie."

**Vorherige Fassung (voriger Vorfall):** schnitt die Unterschrift-Canvas auf die Tinten-
Bounding-Box zu und zentrierte diese Box komplett mittig auf die gedruckte Linie. Dadurch sitzt
JEDE Unterschrift gleich mittig, unabhängig davon, ob sie eigentlich eher über oder unter einer
gedachten Grundlinie verläuft -- Unterlängen (z. B. das "p" in "Ropper") wurden dadurch nicht
wie beim echten Unterschreiben auf Papier unterhalb der Linie sichtbar.

**Fix:** sichtbare, gestrichelte Führungslinie im Unterschrift-Canvas (`.sig-pad-wrap`/
`.sig-pad-guide` in app.css, bei 72,22 % der Canvas-Höhe = Pixel 130 von 180 -- als Prozentwert,
nicht fixer Pixelwert, weil `settings.php` denselben 600x180-Canvas bei abweichender CSS-Höhe
anzeigt). Der Zuschnitt (`assets/js/signature-pad-trim.js`) verwendet jetzt ein FESTES Fenster
relativ zu dieser Führungslinie (95px darüber, 35px darunter) statt der dynamischen
Tinten-Bounding-Box -- nur falls die Tinte darüber hinausgeht, wird das Fenster erweitert, damit
nie etwas abgeschnitten wird. Die neue PHP-Funktion `signatureRaise()` berechnet daraus die
`\floatsig`-Anhebung proportional zur jeweiligen Bildhöhe (35/130 ≈ 26,9 % der Höhe) --
dieselbe feste Position der Führungslinie INNERHALB des Zuschnitts landet dadurch bei jedem Bild
exakt auf der gedruckten Linie, Unterlängen erscheinen automatisch darunter.

**Verifiziert** mit einer synthetischen Testunterschrift (wellenförmiger Hauptkörper auf der
Führungslinie + eine Schlaufe, die bewusst unter die Führungslinie reicht, wie ein "p"):
im gerenderten Test-PDF liegt der Hauptkörper exakt auf der gedruckten Linie, die Schlaufe
hängt sichtbar darunter -- genau wie gewünscht.

### Signatur-Fix am Server sichtbar wirkungslos, weil der Browser noch die alte signature-pad-trim.js auslieferte (04.10.2026)
Patrick hatte den Volume-Fix (siehe oben) bereits erfolgreich auf dem Server eingespielt --
"3.25cm2pt" war in seinem nächsten Test-PDF tatsächlich weg. Trotzdem lag die Unterschrift im
nächsten Test (diesmal mit einem nachgezeichneten Rechteck zur genauen Kontrolle) weiterhin
spürbar über der gedruckten Linie, nicht darauf: "Es hat sich noch nichts geändert."

**Ursache:** `webapp/docker/nginx.conf` liefert alle `.js`/`.css`/Bild-Dateien mit
`expires 30d; add_header Cache-Control "public, immutable";` aus -- ein für wiederkehrende
Besucher sehr aggressives Caching, bei dem der Browser die Datei bis zu 30 Tage lang nicht
einmal neu beim Server nachfragt. In `base.php` und `portal.php` hingen die `<script>`-Tags für
`password-toggle.js` und `signature-pad-trim.js` dabei OHNE den im Projekt an anderer Stelle
(`app.css`, Logos, Icon-Sprite, `energy-flow.js`) längst etablierten
`?v=<?= @filemtime(...) ?>`-Cache-Bust-Parameter. Patricks Browser führte dadurch sehr
wahrscheinlich weiterhin eine veraltete Fassung von `signature-pad-trim.js` aus (möglicherweise
sogar noch die Runde-1-Fassung von der vorigen Sitzung, nicht die neue Führungslinien-Logik
dieser Sitzung) -- unabhängig davon, wie oft der Server selbst korrekt neu gebaut wurde.

**Fix:** dieselbe `?v=<?= @filemtime(ROOT . '/public/assets/js/<datei>') ?: time() ?>`-Syntax,
die im Projekt bereits für andere statische Assets verwendet wird, auch für diese beiden
`<script>`-Tags in `base.php` und `portal.php` ergänzt. Dadurch ändert sich die URL automatisch
bei jeder Dateiänderung (der `filemtime()`-Zeitstempel ist Teil der URL) -- der Browser muss die
neue Version zwingend frisch laden, unabhängig vom `immutable`-Cache-Header.

**Merksatz:** diese nginx-Konfiguration cached JEDE `.js`/`.css`-Datei pauschal 30 Tage lang,
`immutable`. Ein neu zu einem Layout hinzugefügtes `<script>`- oder `<link>`-Tag auf eine eigene
(nicht per CDN/Vendor fremd verwaltete) Datei braucht deshalb von Anfang an den
`?v=<?= @filemtime(...) ?: time() ?>`-Cache-Bust -- sonst erreicht jede spätere Änderung an
genau dieser Datei wiederkehrende Besucher für bis zu 30 Tage nicht, ganz unabhängig davon, wie
korrekt der Server-seitige Deploy tatsächlich war. Ein scheinbar wirkungsloser Fix ist deshalb
immer auch ein Grund, diesen Cache-Bust-Parameter auf den beteiligten `<script>`/`<link>`-Tags
zu prüfen, bevor man an der eigentlichen Logik weitersucht.

### Unterschrift dritte Runde: `signatureRaise()` hatte das Vorzeichen vertauscht -- Versatz wurde verdoppelt statt aufgehoben (05.10.2026)
Trotz behobenem Cache-Bug (siehe oben) und bestätigt korrektem Server-Deploy blieb die
Unterschrift in Patricks nächstem Test weiterhin spürbar über der gedruckten Linie ("Es passt
noch immer nicht [...] Zentriert passt es gerade, aber die Höhe passt noch nicht [...] ist jetzt
immer zu hoch"). Diesmal also kein Deploy-/Cache-Problem mehr, sondern tatsächlich die Formel
selbst.

**Ursache (mit einem eigenen `\floatsig`-Minimalbeispiel empirisch verifiziert, nicht nur
hergeleitet):** `\includegraphics` setzt beim Einbetten in den Fließtext die UNTERKANTE des
Bildes auf die aktuelle Grundlinie -- dieselbe Grundlinie, auf der auch die gedruckte `\rule`
steht. Die sichtbare Führungslinie liegt aber ein Stück OBERHALB dieser Bild-Unterkante (siehe
`signature-pad-trim.js`: `SIGNATURE_BELOW_PX=35` von `130`px Fensterhöhe = die Führungslinie
sitzt bei ca. 27&nbsp;% der Bildhöhe, von der Unterkante aus gemessen). Ganz ohne Versatz
(`raise=0`) schwebt die Führungslinie dadurch bereits von sich aus über der gedruckten Linie --
`\raisebox` muss das Bild also nach UNTEN ziehen (negativer Wert), um die Führungslinie auf die
Linie zu bringen, nicht zusätzlich anheben. `signatureRaise()` gab seit seiner Einführung (siehe
vorhergehender Vorfall) aber einen POSITIVEN Wert zurück -- der Versatz wurde dadurch bei jeder
einzelnen bisherigen Testrunde verdoppelt statt aufgehoben.

Verifiziert mit einem eigenständigen `.tex`-Testdokument: ein Bild mit einer farbig markierten
Führungslinie (rot) und Bildrändern (blau=oben, grün=unten) wurde dreimal mit `\floatsig`
platziert -- `raise=0` (Bild-Unterkante/grün exakt auf dem Strich, bestätigt obige Baseline-
Annahme), `raise=+D` (die bisherige Formel-Richtung -- alles schwebt noch höher), `raise=-D`
(invertiertes Vorzeichen -- die rote Führungslinie landet exakt auf dem Strich). Anschließend
mit dem ECHTEN Template (`beitrittserklaerung_formular.tex`) und einer synthetischen
Testunterschrift (Hauptkörper + absichtliche Unterlängen-Schlaufe) gegengeprüft: Hauptkörper
liegt jetzt exakt auf der gedruckten Linie, die Schlaufe hängt sichtbar darunter -- genau das
Zielbild aus der vorigen Sitzung, diesmal mit korrektem Vorzeichen tatsächlich erreicht.

**Fix:** `signatureRaise()` in `webapp/public/index.php` negiert den berechneten Versatz jetzt
(`-1 * $heightCm * 35/130`), statt ihn positiv zurückzugeben. Betraf alle drei Vorlagen
gleichermaßen (Beitrittserklärung inkl. SEPA-Mandat, Bezugsvereinbarung, Einspeisevereinbarung),
da alle denselben Mechanismus nutzen -- mit dem Vorzeichen-Fix ist die Unterschrift jetzt auf
allen dreien automatisch korrekt positioniert, ganz ohne manuelles Eingreifen.

**Zusätzlich (Patrick, 05.10.2026): manuelle Fein-Korrektur pro EEG ergänzt.** "Gib jedem Obmann
die Möglichkeit, das Unterschriftsfeld selbst auf der Beitrittserklärung zu platzieren [...] um
die am besten zu positionieren." Auch wenn der obige Vorzeichen-Fix die automatische
Positionierung bereits korrekt macht, variieren echte Unterschriften (anders als die
synthetische Testunterschrift) in Größe, Neigung und wie weit Ober-/Unterlängen tatsächlich
reichen -- ein kleiner manueller Spielraum pro EEG macht das Ergebnis für jeden Obmann feiner
auf den eigenen Geschmack abstimmbar. Neue Spalte `communities.signature_offset_cm` (NUMERIC,
Default 0, Bereich -3 bis +3cm, siehe `database/migrate_20261006.sql`), einstellbar unter
Obmann-Einstellungen → Stammdaten → "Unterschrift-Position auf PDFs: Fein-Korrektur (cm)" --
positiv hebt zusätzlich an, negativ senkt zusätzlich ab. Wird in `signatureRaise()` einfach zum
automatisch berechneten Versatz addiert (`communitySignatureOffsetCm()`, statisch gecacht pro
Request) und wirkt auf alle vier Unterschriftsplatzierungen (SEPA, Beitrittserklärung-
