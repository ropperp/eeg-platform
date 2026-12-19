nur vergrößert.

### Netz-Icon: dritter Anlauf -- einfaches Linien-Icon statt gefülltem Silhouetten-Icon (02.10.2026)
Patrick, nach dem zweiten Icon-Versuch (PR #212): "Der Mast schaut immer scheiße aus. Bitte mach
einfach einen schönen Strommasten. Von mir aus einen senkrechten Stab und einen quer oder zwei,
die wie ein Zelt, ein spitzes Zelt, zusammenhängend oben, einen quer."

**Ursache:** Beide bisherigen Versuche waren gefüllte Silhouetten-Icons (massive Flächen), analog
zum Stil der übrigen Phosphor-Icons -- bei einem so schlanken, strebenreichen Motiv wie einem
Hochspannungsmast wirkt eine ausgefüllte Fläche bei 28px aber zwangsläufig wie ein unförmiger
Klecks statt wie ein Mast.

**Fix:** Komplett neu als reines Strich-/Linien-Icon (`stroke`, `fill="none"`, kein
Silhouetten-Pfad mehr) -- exakt Patricks Beschreibung: ein senkrechter Stab (Mitte), zwei
schräge Streben, die oben spitz zusammenlaufen ("Zelt"), plus zwei waagrechte Querbalken.
Deutlich klarer erkennbar als beide Vorversionen, weil es nicht mehr auf Flächen-Kontrast,
sondern auf eine einfache Strichzeichnung setzt -- für ein derart schlankes Motiv die passendere
Technik als ein gefülltes Silhouetten-Icon.

**Merksatz:** nicht jedes Motiv passt zum Silhouetten-Stil des restigen Icon-Sets -- bei dünnen,
strebenartigen Formen (Mast, Antenne, Gerüst) liefert ein Linien-Icon (`stroke` statt `fill`)
bei kleiner Darstellungsgröße zuverlässiger ein erkennbares Ergebnis.

### Netz-Icon: vierter Anlauf -- detailliertes Referenzbild nachgezeichnet (02.10.2026)
Patrick schickte ein Referenzbild eines klassischen Hochspannungsmast-Icons (Gittermast mit
zwei Traversen, Isolator-Girlanden, X-verstrebtem sich verjüngendem Turm) mit der Bitte: "Bitte
verwende die Maße. Beziehungsweise zeichne die jetzt nach, aber in dieser Form."

**Vorgehen:** Das Referenzbild lässt sich nicht direkt in eine 28px-Kachel übernehmen -- bei
voller Detailtreue (mehrere X-Gitterfelder, 3-4 Zacken pro Isolator) wird das Icon bei
tatsächlicher Einsatzgröße zu einem unleserlichen dunklen Klecks (mit Playwright verifiziert,
siehe Screenshot-Vergleich). Lösung: dieselbe Formensprache (Spitze oben, zwei Traversen mit
Isolator-Zacken, X-verstrebter Turm mit zwei Beinen) beibehalten, aber die Wiederholungsanzahl
reduziert (2 Gitterfelder statt 4, 2 Zacken pro Isolator statt 4) -- bei voller Größe optisch
sehr nah am Referenzbild, bei 28px klar als Hochspannungsmast erkennbar statt als Klecks.
Pfad-Koordinaten wurden parametrisch per Python-Skript erzeugt (nicht von Hand abgezählt), um
Mast-Verjüngung, Traversen-Spannweite und Gitterfelder konsistent zu berechnen -- mit Playwright
sowohl in Originalgröße (Vergleich mit dem Referenzbild) als auch in der tatsächlichen
28px/64px-Kreis-Darstellung (alle drei Farbzustände, über die echte Sprite-Datei via `<use>`
über einen lokalen HTTP-Server) verifiziert.

**Merksatz:** bei einem als Vorlage gegebenen Referenzbild immer zuerst klären/prüfen, in
welcher Zielgröße das Ergebnis tatsächlich angezeigt wird -- volle Detailtreue und Lesbarkeit
bei Icon-Größe stehen oft im Widerspruch, die Lösung ist meist eine reduzierte Wiederholungszahl
bei gleicher Formensprache, nicht ein kategorisch anderes Icon.

### Netz-Icon: fünfter Anlauf -- Linien-Icon mit stroke="currentColor" rendert in Safari anders als im Test (02.10.2026)
Patrick, nach PR #214 (Linien-Icon mit `stroke="currentColor"`, in diesem Chat per Playwright/
Chromium verifiziert): "Sieht doch immer anders aus." Auf Nachfrage bestätigt: das Icon sieht in
seinem echten Browser (Safari, siehe Screenshot) anders aus als in den hier gezeigten
Vorschau-Bildern.

**Ursache (vermutet, nicht in Safari selbst nachstellbar -- diese Umgebung hat nur Chromium für
Playwright installiert):** Das Icon aus PR #214 war das ERSTE Icon in der Sprite-Datei, das
`stroke="currentColor"` + `fill="none"` statt des sonst durchgängig verwendeten Musters
`fill="currentColor"` (über die globale `.icon{fill:currentColor}`-Regel in app.css, OHNE eigene
fill/stroke-Attribute auf dem Pfad) nutzt. Safari/WebKit ist bekannt dafür, Cross-Browser-
Eigenheiten bei `<use>` + referenziertem `<symbol>` + eigenen Fill/Stroke-Präsentationsattributen
zu haben (u.a. Vererbung von `currentColor` durch die Use-Shadow-Grenze, Umgang mit
Präsentationsattributen vs. geerbten Werten) -- in dieser Entwicklungsumgebung lässt sich das
nicht gegentesten, da hier nur Chromium (über Playwright) zur Verfügung steht.

**Fix:** Icon komplett auf das bewährte, plattformweit einheitliche Muster umgestellt -- jede
vorher als `stroke`-Linie gezeichnete Strecke wird jetzt rechnerisch in ein gefülltes Rechteck
("Quad") umgewandelt (klassische Stroke-zu-Fill-Konvertierung), Gelenkpunkte bekommen zur
Vermeidung von Kerben an den Verbindungsstellen einen kleinen gefüllten Kreis (rundes Join).
Das Icon besteht dadurch jetzt aus purem `fill`, ganz ohne eigenes `stroke`/`fill`-Attribut auf
dem Pfad -- exakt dasselbe Rendering-Verfahren wie alle anderen, seit Monaten unauffällig
funktionierenden Icons dieser Sprite-Datei (Sonne, Gebäude, etc.).

**Merksatz:** in einem Icon-Set, das durchgängig auf EINE Technik setzt (hier: gefüllte
Silhouetten über eine globale `currentColor`-Fill-Regel), nicht als einziges Icon auf eine
andere Technik (hier: `stroke`) wechseln, auch wenn sie in der eigenen Testumgebung funktioniert
-- Browser-Eigenheiten bei weniger gängigen Kombinationen (hier `<use>` + `stroke` +
`currentColor`-Vererbung) lassen sich ohne Zugriff auf den jeweiligen Browser (hier: Safari)
nicht zuverlässig vorab ausschließen. Bei Unsicherheit das bereits bewährte Verfahren
nachbilden, statt ein neues einzuführen.

### Netz-Icon: sechster Anlauf -- schlichter Holzmast statt Gittermast-Turm (02.10.2026)
Patrick schickte mitten in der Sitzung ein weiteres, schlichteres Referenzbild (ein einzelner
gerader Mast mit zwei Querarmen, Isolator-Knubbeln an den Enden, dünnen Streben darunter) mit:
"Die Masten brauchen unten bitte noch ein paar Beine. Können wir bitte einfach diesen neuen
Mast-Icon vielleicht einfacher [machen]."

**Umsetzung:** Icon komplett neu aufgebaut -- weg vom sich verjüngenden Gittermast-Turm (zwei
Beine, X-verstrebter Korpus) aus den PR #213/#214/#215, hin zu einem einzelnen geraden Mast mit
zwei Querarmen (schmaler oben, breiter unten), kleinen Isolator-Punkten an den Enden und dünnen
V-Streben darunter -- UND, wie gewünscht, ein paar kurze gespreizte Standbeine am unteren Ende.
Erster Entwurf hatte deutlich zu dicke Querarme/Isolatoren (wirkte dadurch klobig/blob-artig,
siehe erster Screenshot-Vergleich dieser Session) -- auf eine durchgängig dünne, gleichmäßige
"Strichstärke" für Mast, Querarme, Streben UND Beine vereinheitlicht, das traf die gewünschte
Leichtigkeit des Referenzbilds deutlich besser.

**Technik unverändert aus dem vorherigen Fix (PR #215):** auch dieses Icon besteht nur aus
gefüllten Flächen (jede Linie als gefülltes Rechteck, jedes Gelenk als kleiner gefüllter Kreis),
kein `stroke`-Attribut -- vermeidet die in PR #215 gefundene Safari-Rendering-Diskrepanz von
Anfang an. In der tatsächlichen 28px/64px-Kreis-Darstellung über die echte Sprite-Datei
verifiziert.

### Beitrittserklärung-PDF: Unterschriften "schweben" neben/über der Linie statt darauf zu sitzen (03.10.2026)
Patrick schickte sein eigenes Test-PDF mit konkretem Feedback: die SEPA-Unterschrift (schwarz
ausgekritzeltes Feld) sitzt zu weit links statt mittig auf ihrer Linie; die Haupt-Unterschrift
unten ("Unterschrift (Kontoinhaber:in / Mitglied)") und das Datum bei "Ort, Datum" schweben
sichtbar über ihrer Linie statt darauf aufzuliegen; zusätzlich sind die Mitglieds-/Rechnungsdaten
oben (Name, Anschrift, Telefon, Geb.-Dat., E-Mail) bei Online-Ausfüllung schlecht lesbar.

**Ursache Positionierung:** Die Unterschrift-Bilder wurden per `\makebox[0pt][l]{\raisebox{...}
[0pt][0pt]{\includegraphics{...}}}` eingebunden -- eine bewusste Technik, damit das Bild über der
Linie "schwebt" statt sie nach unten zu schieben (Breite UND Höhe 0, beeinflusst also den
restlichen Satz nicht). `[l]` verankert das Bild dabei aber am LINKEN Rand der Null-Breiten-Box,
also am Anfang der Linie -- nicht in deren Mitte.

**Ursache Unterschrift-"Schweben":** Die Unterschrift-Canvas im Browser ist immer 600x180px groß,
tatsächlich unterschrieben wird aber nur in einem kleinen Teil davon -- der Rest bleibt
transparent (`clearRect()`, kein weißer Hintergrund im Bitmap). Ohne Zuschnitt landet das ganze,
größtenteils leere 600x180-PNG in der PDF; wie weit die eigentliche Tinte von Bild-Ober-/Unterkante
entfernt ist, hängt dadurch rein vom Zufall ab, wo genau der Unterschreibende innerhalb der
Fläche gezeichnet hat -- nicht von der LaTeX-Positionierung.

**Fix:**
- Neues `\floatsig{<halbe Linienbreite>}{<Anhebung>}{<Bild>}`-Makro (in allen drei betroffenen
  LaTeX-Vorlagen: `beitrittserklaerung_formular.tex`, `bezugsvereinbarung.tex`,
  `einspeisevereinbarung.tex`) -- verschiebt den Null-Breiten-Anker auf die Linienmitte
  (`\hspace`), zentriert das Bild dort (`\makebox[0pt][c]`) und macht die Verschiebung danach
  wieder rückgängig, damit die nachfolgend gezeichnete `\rule` unverändert am linken Rand
  beginnt. Ersetzt den alten, links-verankerten `\makebox[0pt][l]`-Mechanismus überall dort, wo
  er vorkam (auch in den beiden Vertragsvorlagen, nicht nur in der Beitrittserklärung).
- Neue gemeinsame Funktion `trimSignatureCanvas()` (`assets/js/signature-pad-trim.js`): schneidet
  die Unterschrift-Canvas client-seitig auf die tatsächlich gezeichnete Fläche zu (Bounding-Box
  der nicht-transparenten Pixel, plus etwas Rand), BEVOR sie als PNG gespeichert wird --
  eingebunden an allen drei Stellen, an denen eine Unterschrift-Canvas erfasst wird
  (Beitrittsformular, Vertragsunterschrift des Mitglieds, eigene Unterschrift im
  Obmann-Profil/Einstellungen). Dadurch hat das gespeicherte PNG überhaupt erst eine
  aussagekräftige Bounding-Box, auf die sich `\floatsig` sinnvoll zentrieren/andocken lässt.
  **Wichtig:** betrifft nur NEU erfasste Unterschriften -- bereits gespeicherte (wie Patricks
  eigenes Test-PDF) bleiben unbeschnitten, bis neu unterschrieben wird.
- "Ort, Datum"-Zeile: Abstand zwischen Text und Linie von `0.35cm` auf `0.08cm` reduziert.
- Mitglieds-/Rechnungsdaten-Tabelle: Schrift von `\footnotesize` auf `\small` angehoben.

**Merksatz:** eine Null-Größen-Box (`\makebox[0pt]`), die bewusst keinen Platz im Satzspiegel
beansprucht, lässt sich trotzdem frei im Raum positionieren -- `\hspace` VOR der Box verschiebt
nur den (unsichtbaren) Anker, nicht den nachfolgenden Satzfluss, solange man die Verschiebung mit
`\hspace{-...}` danach wieder aufhebt. Und: ein Bild, dessen eigene Bounding-Box viel transparenten
Leerraum um den eigentlichen Inhalt enthält, lässt sich in LaTeX nicht zuverlässig zentrieren --
das Zuschneiden gehört an die Quelle (hier: beim Erfassen im Browser), nicht in die
Positionierungs-Logik der Vorlage.

### Vorlagen-Fixes erreichten den Server nie -- persistentes Volume fror .tex-Dateien seit dem allerersten Start ein (04.10.2026)
Patrick testete den Unterschrift-Fix aus dem vorherigen Vorfall erneut und schickte drei frische
Test-PDFs (Ropper, Ostermann, "wd") sowie die auf seinem Server tatsächlich aktive
