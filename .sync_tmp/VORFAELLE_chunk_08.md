Rechnungsnummer selbst (nicht eine plattformweite Zählung) ist der einzige Weg, der sowohl
"jede EEG zählt lückenlos in ihrem eigenen Namen" als auch "jede Nummer ist plattformweit
eindeutig/einer EEG zuordenbar" gleichzeitig erfüllt -- genau das war schon das allererste
Format vom 06.08.2026 (nur mit zusätzlichem Namen, den es jetzt nicht mehr braucht).

### Messe-Demo: Fiktive Einspeiser produzieren nachts -- Container lief in UTC statt Europe/Vienna (05.10.2026)
Patrick, kurz nach dem ersten echten Test des neuen Hintergrund-Schalters: "Ich verstehe
eigentlich nicht, warum jetzt die neuen Zugänge einspeisen. Ich weiß zum Beispiel, dass wir über
die Über-Nacht-Einspeisung [...] circa gerade 700 W habe. Ich habe gerade 1.500 W Einspeisung.
Das kann nicht sein, wenn bei den fiktiven Einspeisern nur von 6 bis 22 Uhr eingespeist wird."

**Ursache:** `demo_simulation_tick()` (`mqtt-subscriber/main.py`) las die aktuelle Uhrzeit bisher
über `time.localtime()` -- das liest die Zeitzone DES CONTAINERS, nicht die des Raspberry-Pi-
Hosts. Das Basis-Image `python:3.12-slim` hat kein System-`tzdata`-Paket installiert und nirgends
war `TZ` gesetzt, `time.localtime()` fiel deshalb stillschweigend auf UTC zurück. Bei einem Test
um ca. 21:50 Uhr österreichischer Zeit (CEST, UTC+2) las der Code dadurch "19:50 Uhr" -- laut
`messe_producer_envelope()` (Sonnenuntergang bei 20:00) noch ein kleiner, aber nicht
verschwindender Tageslicht-Faktor (~3,8 %), macht über alle 8 fiktiven Einspeiser aufsummiert
rund 500-550 W zusätzliche "Phantom-Einspeisung" -- passt ziemlich genau zur beobachteten
Differenz (700 W echt gemessen vs. 1.500 W angezeigt gesamt).

**Fix:** `mqtt-subscriber/requirements.txt` um das reine Python-Paket `tzdata` (IANA-Zeitzonen-
datenbank, keine System-/apt-Abhängigkeit, funktioniert unabhängig vom Basis-Image) ergänzt,
`demo_simulation_tick()` berechnet die Uhrzeit jetzt explizit über
`datetime.now(timezone.utc).astimezone(ZoneInfo("Europe/Vienna"))` statt sich auf die
(hier falsch konfigurierte) System-Zeitzone zu verlassen -- berücksichtigt automatisch auch den
Sommer-/Winterzeit-Wechsel.

**Merksatz:** in einem Docker-Container NIE von `time.localtime()`/`datetime.now()` ohne
`tz=`-Argument ausgehen, wenn eine bestimmte Zeitzone (nicht UTC) gemeint ist -- schlanke
Basis-Images (`-slim`, `-alpine`) haben standardmäßig kein `tzdata` installiert und laufen dann
lautlos in UTC, ganz unabhängig davon, in welcher Zeitzone der Host tatsächlich steht. Explizit
`zoneinfo.ZoneInfo(...)` verwenden (ggf. mit dem `tzdata`-Pip-Paket als Fallback) statt sich auf
eine implizit korrekt konfigurierte System-Zeitzone zu verlassen.

### Hero-Banner auf der Startseite lädt sichtbar langsam/grau nach (02.10.2026)
Patrick: "Dieses [Hero-Banner] braucht immer ziemlich lange, bis es geladen wird, wenn ich die
Seite aufrufe. [...] Weil das nämlich ziemlich schlimm aussieht, wenn's erst ein graues Bild ist
und dann langsam erst die Farbe kommt."

**Ursache:** das eigene Hero-Foto (`home.php`) hängt nur als CSS-`background-image` an `.hero` --
solche `url()`-Referenzen entdeckt der Browser-Preload-Scanner erst beim Aufbau der CSSOM
(nachdem das zugehörige `<style>` geparst und die Regel gematcht ist), nicht schon beim ersten,
sehr frühen HTML-Scan wie bei einem `<img src>`. Zusätzlich stand auf der ausliefernden Route
(`/hero-banner-image`, `webapp/public/index.php`) nur `Cache-Control: public, max-age=3600` --
unnötig kurz, obwohl die URL über `?v=<filemtime>` bereits dauerhaft inhalts-versioniert ist
(ändert sich automatisch bei neuem Upload) und unter derselben URL nie andere Bytes liefert.

**Fix:**
- `webapp/src/views/layouts/base.php`: neue, generische `$extraHead`-Konvention -- eine Seite
  kann vor dem `ob_start()` beliebiges zusätzliches `<head>`-Markup setzen, `base.php` gibt es
  (falls vorhanden) direkt vor `</head>` aus.
- `webapp/src/views/pages/home.php`: setzt darüber, wenn ein eigenes Hero-Foto hochgeladen ist,
  `<link rel="preload" as="image" fetchpriority="high" href="...">` auf exakt dieselbe
  `?v=<filemtime>`-URL wie das `background-image` -- der Browser lädt das Bild dadurch parallel
  zu allem anderen, statt erst nach dem CSS-Parsing.
- `webapp/public/index.php` (`/hero-banner-image`): `Cache-Control` von `max-age=3600` auf
  `public, max-age=31536000, immutable` verlängert -- gefahrlos, weil die URL bereits
  inhalts-versioniert ist.

**Merksatz:** ein per CSS-`background-image` eingebundenes, aber inhaltlich wichtiges Bild (hier:
der erste visuelle Eindruck der Startseite) verdient i. d. R. zusätzlich einen
`<link rel="preload">`-Hinweis im `<head>` -- der Preload-Scanner behandelt `background-image`
spürbar später als ein `<img src>` oder ein explizites Preload.

**Nachbesserung (09.10.2026): trotz Preload + langem Cache weiterhin langsam -- die eigentliche
Ursache war die Dateigröße, nicht die Lade-Reihenfolge.** Patrick: "Wenn ich die Seite neu lade,
dauert es immer, bis das Bild lädt. Es lädt von oben runter, ist erst grau [...] Das Bild ist ja
eigentlich gar nicht so groß. Warum dauert das so lange?"

Das Hero-Banner-Upload-Formular (`admin_templates.php`) nutzt einen eigenen Zoom/Verschieben-
Zuschnitt (`rect-crop.js`) auf exakt 1600×640px -- die Zielgröße war also die ganze Zeit schon
klein genug. Der eigentliche Fehler: `canvas.toBlob()` exportierte den Zuschnitt verlustfrei als
PNG (`'image/png'`, ohne Qualitätsstufe möglich). Für ein FOTO (viele Farbverläufe, Bildrauschen,
keine Transparenz nötig) ist ein verlustfreies PNG um ein Vielfaches größer als ein qualitativ
kaum unterscheidbares JPEG -- das erklärt das "lädt von oben runter"-Bild: eine große Datei, die
trotz Preload/Cache beim allerersten Download (bzw. nach einem Hard-Reload) sichtbar Zeit
braucht.

**Fix:** `rect-crop.js` exportiert jetzt standardmäßig als JPEG (`canvas.toBlob(cb, 'image/jpeg',
0.85)`) statt PNG -- über `opts.mimeType`/`opts.quality` weiterhin übersteuerbar, falls ein
künftiger Anwendungsfall doch verlustfreie Transparenz braucht. Der gespeicherte Dateiname
wechselt konsistent von `hero-banner.png` auf `hero-banner.jpg` (Registry in `index.php`,
Formular-Action, `/hero-banner-image`-Route inkl. `Content-Type`, `home.php`) -- die generische
Download-Route (`/admin/templates/:name/download`) leitet den `Content-Type` jetzt von der
tatsächlichen Dateiendung ab statt pauschal von `image/png` für alle `type=image`-Einträge.

**Merksatz:** ein `<canvas>`-Export (`toBlob`/`toDataURL`) für ein FOTO sollte so gut wie immer
`'image/jpeg'` mit einer Qualitätsstufe (z. B. 0,82-0,88) verwenden, nicht das Default-`'image/
png'` -- PNG ist verlustfrei und dadurch für Fotos (im Gegensatz zu Screenshots/Icons/Text)
regelmäßig 5-10x größer, ganz unabhängig davon, wie klein die Zielauflösung bereits ist oder wie
gut Preload/Caching schon eingestellt sind.

### Energiefluss-Animation: Glow-Trail bei der PV-Verbindung unsichtbar (02.10.2026)
Patrick, nach dem ersten Test der neuen rAF-Animation (PR #210): "Dieser Glow dahinter, sodass
es so ein bisschen mehr animiert aussieht, den haben wir jetzt nicht. Wir haben jetzt nur die
Kugel, die da hin- und herschwingt."

**Ursache:** Der schimmernde Trail hinter dem Punkt ist eine `<line>` mit
`stroke="url(#gradient)"`, der Gradient wurde aber ohne explizites `gradientUnits` erzeugt --
Default ist `objectBoundingBox`, ein Verlauf, der sich IMMER an der Bounding-Box der
gezeichneten Form orientiert (Standardrichtung waagrecht, x1=0%/x2=100%). Die PV->EEG-Verbindung
steht layoutbedingt immer exakt SENKRECHT übereinander (PV-Kreis liegt direkt über dem
EEG-Hub) -- die Bounding-Box des Trails hat für diese Verbindung also eine Breite von 0. Laut
SVG-Spezifikation kollabiert ein Gradient mit identischem Start-/Endpunkt (hier: beide
x-Koordinaten fallen bei Breite 0 zusammen) zu einem einzelnen Punkt und wird nur noch einfarbig
(ohne jeden Verlauf/Fade) gerendert -- optisch kaum von "nichts da" zu unterscheiden, vor allem
bei der ohnehin meist recht dezenten obersten Verbindung.

**Fix:** `gradientUnits="userSpaceOnUse"` statt des Defaults, dazu werden `x1/y1/x2/y2` des
Gradients jeden Animations-Frame explizit auf die AKTUELLEN Trail-Endpunkte gesetzt (dieselben
Koordinaten wie die Trail-Linie selbst) -- funktioniert dadurch unabhängig von der
Verbindungsrichtung (senkrecht/waagrecht/schräg). Zusätzlich Trail/Glow kräftiger gemacht
(längerer Trail, größerer Punkt, stärkerer drop-shadow-Blur) und das Netz-Symbol von einem
generischen Stecker-Icon auf ein selbst gezeichnetes Hochspannungsmast-Icon (`ph-pylon`)
umgestellt (Patrick: "können wir auch das Netzsymbol so wie bei mir in der Loxone-App nehmen,
also so einen Strommasten").

**Merksatz:** bei einem SVG-Gradient, der eine PER-JS BEWEGTE Form (Linie/Pfad) einfärbt, NIE auf
den Default `objectBoundingBox` verlassen, sobald die Form auch mal achsenparallel mit
Breite/Höhe 0 vorkommen kann (senkrechte oder waagrechte Linie) -- `userSpaceOnUse` mit jeden
Frame aktualisierten Koordinaten ist die robuste Variante, unabhängig von der Ausrichtung.

### Energiefluss-Animation: "rein dann raus"-Reihenfolge lief doch gleichzeitig + Netz-Icon sah wie ein Windrad aus (02.10.2026)
Patrick, nach einem Live-Test mit echtem Server-Screenshot: "Der Mast sieht aus wie ein Windrad,
und das zuerst rein und dann raus, das ist es noch nicht. Das ist alles gleichzeitig."

**Ursache Reihenfolge:** `makeConnector()` (`assets/js/energy-flow.js`) hat für ALLE drei
Verbindungen hart `phase: 'in'` gesetzt. `applyValues()` hat bei jedem Datenrefresh nur
`conn.netz.phase` passend zum Vorzeichen aktualisiert -- `conn.verbrauch.phase` blieb dadurch für
immer auf dem Erzeugungs-Default `'in'` stehen, obwohl Verbrauch konzeptionell IMMER Phase "raus"
sein muss (ein Mitglied bezieht nur, speist nie zurück in den Pool). PV und Verbrauch liefen
dadurch fälschlich in derselben Phase gleichzeitig, statt dass Verbrauch auf das Eintreffen in
der EEG-Kugel wartet. **Fix:** `makeConnector()` nimmt jetzt eine explizite initiale Phase
entgegen (PV fest `'in'`, Verbrauch fest `'out'`, Netz weiterhin dynamisch durch `applyValues()`
aktualisiert). Mit einem lokalen Playwright-Test verifiziert: PV bewegt sich jetzt allein zuerst,
nach der Pause erst gemeinsam Netz+Verbrauch -- exakt wie beabsichtigt.

**Ursache Icon:** Das erste `ph-pylon`-Icon (PR #211) hatte vier diagonale "Arme" mit kleinen
Endstücken, symmetrisch um die Mastspitze angeordnet -- bei 28px Darstellungsgröße liest sich
das als rotierender Rotor/Windrad statt als Hochspannungsmast. **Fix:** Icon neu gezeichnet ohne
diagonale Elemente -- stattdessen ein klassischer waagrechter Querarm mit zwei kurzen
Isolator-"Tropfen" an den Enden (wie bei einer echten Überlandleitung), auf einem schlicht
verjüngten Mast mit Standfuß. Eine Zwischenfassung ganz ohne Querarm/Isolatoren (nur Mast) wurde
verworfen, weil sie wie ein Verkehrshütchen aussah -- der Querarm ist also kein Zierrat, sondern
das Element, das das Icon überhaupt erst als Strommast erkennbar macht.

**Merksatz:** ein Icon, das bei voller Größe eindeutig aussieht, kann bei der tatsächlichen
Einsatzgröße (hier 28px in einem 64px-Kreis) etwas völlig anderes suggerieren, v.a. bei radial-
symmetrischen Elementen (Rotationsassoziation). Immer in der TATSÄCHLICHEN Zielgröße prüfen, nicht
