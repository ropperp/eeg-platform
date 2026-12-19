> Bindestrich. `TARGET_LABELS["GENERATION"]["kwh_erzeugung_gesamt"]` korrigiert auf
> `"gesamt/überschusserzeugung"` (Substring-Match, kollisionsfrei gegen die drei übrigen
> GENERATION-Spalten verifiziert). **Wer die Gesamterzeugung schon vor diesem Fix importiert
> hat, muss die jeweilige Datei einmal erneut über `/portal/eda/upload-interval` hochladen** --
> überlappende Zeiträume werden automatisch überschrieben.
>
> **Merksatz für ähnliche Fälle:** bei "Parser/Import lief angeblich erfolgreich durch, aber ein
> erwarteter Wert fehlt trotzdem" IMMER zuerst prüfen, ob eine `log.warning()`-Meldung im
> Erfolgsfall überhaupt irgendwo sichtbar gemacht wird (stdout/JSON-Ergebnis, nicht nur stderr) --
> sonst bleibt die eigentliche Ursache (hier: falsch geratener Spaltenname) unsichtbar, obwohl der
> Code sie technisch längst "wusste".

> **Einmalig nach dem Update vom 31.08.2026** (EDA-Intervallparser: GENERATION-Spaltenzuordnung
> für "Meine Einspeisung" grundlegend korrigiert -- der Fix vom 09.09.2026 oben hatte die
> Sichtbarkeit hergestellt, aber die zugrundeliegende Spaltenzuordnung war zusätzlich inhaltlich
> falsch):
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20260911.sql
> docker compose up -d --build
> ```
> Auch nach dem Fix vom 09.09.2026 (Spaltenname korrigiert, keine Warnung mehr, Spalte wird
> gefunden) zeigte "Meine Einspeisung" bei Daniel Ropper weiterhin keine graue Gesamtfläche.
> Patrick hat daraufhin die beiden echten Exportdateien direkt geteilt -- Analyse mit openpyxl
> gegen alle 6 Zählpunkte / 2.688 Zeilen je Zählpunkt zeigte: die Spalte "Erzeugung lt. Messung
> entsprechend dem Teilnahmefaktor und EC-ID" (bisher als `kwh_gemeinschaft`, "nur der über den
> Teilnahmefaktor zugeteilte, reduzierte Anteil") ist in JEDER geprüften Zeile IDENTISCH zu
> "Gesamte gemeinschaftliche Erzeugung" -- entgegen dem Namen also bereits die GESAMTE Erzeugung
> des Zählpunkts, kein reduzierter Anteil. Die ursprünglich für "Gesamterzeugung" angenommene
> Spalte ("Gesamt-/Überschusserzeugung, Gemeinschaftsüberschuss") ist dagegen in JEDER Zeile
> beider Dateien leer -- vom Netzbetreiber nie befüllt. Tatsächlich befüllt und bisher komplett
> ungenutzt: eine vierte Spalte "Restüberschuss bei EG und je ZP" -- in allen 2.688 geprüften
> Zeilen kleiner-gleich der Teilnahmefaktor-Spalte, also der ans Netz abgegebene, NICHT
> gemeinschaftlich genutzte Rest. Neue Berechnung in `eda-parser/parser_interval.py`:
> `kwh_erzeugung_gesamt` = Teilnahmefaktor-Spalte direkt, `kwh_gemeinschaft` (der tatsächlich
> gemeinschaftlich genutzte, gelbe Anteil) = Teilnahmefaktor-Spalte minus Restüberschuss. Gegen
> beide echten Exportdateien verifiziert: 0 Verletzungen von `gemeinschaft <= gesamt`.
> **Wer die Gesamterzeugung schon vor diesem Fix importiert hat (auch nach dem 09.09.2026-Fix),
> muss die jeweilige Datei einmal erneut über `/portal/eda/upload-interval` hochladen** --
> überlappende Zeiträume werden automatisch überschrieben. **Merksatz:** bei EDA-Exportspalten,
> deren Name eine "Reduktion"/"Zuteilung" suggeriert (hier "...entsprechend dem
> Teilnahmefaktor..."), nicht ungeprüft von der Namensbedeutung auf den tatsächlichen Inhalt
> schließen -- ein direkter Blick in eine echte Exportdatei (mehrere Zählpunkte/Zeilen
> vergleichen) ist zuverlässiger als eine plausible Spaltenbeschriftung.

> **Einmalig nach dem Update vom 24.08.2026** (Energiefluss-Grafik neu gezeichnet, geometrisch
> statt mit starren CSS-Connectors -- reine Code-Änderung, kein Migrations-/Setup-Skript nötig):
> `webapp/src/views/partials/energy_flow.php` (gemeinsam genutzt von `manager_dashboard.php` und
> `member_dashboard.php`) zeichnet die Verbindungslinien + animierten Energie-Impulse zwischen
> PV-/Netz-/Verbrauch-Kreisen und dem EEG-Knoten als SVG, per JS aus den tatsächlichen
> Kreis-Positionen/-Radien berechnet (`getBoundingClientRect()`), statt fixer CSS-Connector-Divs
> mit Lücke zum Kreisrand (Patrick, 24.08.2026, nach Vorbild der Fronius-Energiefluss-Darstellung:
> "Die Animation darf nicht erst mehrere Pixel/Abstände außerhalb des Kreises beginnen").
> **Ausschließlich gerade Linien** -- eine erste Fassung hatte die PV-Verbindung noch als
> Bezier-Kurve um den Text "676 W"/"PV-Erzeugung" herumgeführt, das wurde von Patrick im selben
> Update wieder verworfen ("ABSOLUT KEINE KURVEN [...] Die Verbindung soll immer die direkte
> kürzeste gerade Strecke [...] sein"): die Linie läuft jetzt bewusst gerade durch den Text
> hindurch, der Text bleibt unverändert an seiner Position, nur unter der Linie (z-index).
> **Genau EIN Energie-Impuls je aktiver Verbindung** (nicht mehrere gleichzeitig) -- bewegt sich
> von Kreisrand zu Kreisrand (~1s), verschwindet vollständig, macht exakt 0,5s Pause, startet neu
> ("Impuls → Ziel → verschwinden → 0,5 s Pause → Impuls → ..."). Technisch über SVG
> `<animateMotion>`/`<mpath>` mit `begin="0s;<eigene-id>.end+0.5s"` gelöst -- ein
> Standard-SMIL-Idiom für eine sich selbst wiederholende Animation mit Pause zwischen den
> Durchläufen (`repeatCount="indefinite"` kennt keine Pause zwischen Wiederholungen). Richtung
> aus den tatsächlichen Leistungswerten abgeleitet (PV->EEG, EEG->Verbrauch, Netz<->EEG je nach
> Vorzeichen), keine Animation bei 0 W. Farben/Typografie/Kreisgrößen/Layout unangetastet.
> Beide Fassungen vor dem jeweiligen Commit mit Playwright gegen das echte `app.css` gerendert
> und verifiziert -- bei der zweiten Fassung zusätzlich das SMIL-Timing selbst per
> `page.evaluate()`-Polling (nicht nur Screenshots) auf exakt 1s Bewegung + 0,5s Pause geprüft.
> **Netz/Verbrauch strikt waagrecht** (dritte Nachbesserung, selbes Update, Patrick: "das schiefe
> gefällt mir nicht"): beide Linien nehmen jetzt bewusst die Y-Koordinate des EEG-Knotens als
> gemeinsame Höhe (`trimHorizontal()`), statt der individuell gemessenen Kreis-Mitte -- letztere
> konnte durch unterschiedlich hohe Beschriftungen um ein, zwei Pixel abweichen und die Linie
> dadurch leicht schräg wirken lassen. Per `getAttribute('d')`-Vergleich verifiziert (y1 === y2).
>
> **Wichtigster Fund (selbes Update): der eigentliche Grund für die leere öffentliche
> Live-Anzeige war ein TimescaleDB-SkipScan-Bug, nicht (nur) die DB-Rolle** -- siehe "Bekannte
> Probleme" weiter oben für die volle Diagnose und den Fix (JOIN statt `NOT IN (SELECT ...)`
> in `/api/live/:slug`).
>
> **Zusätzlich (selbes Update): Live-Anzeige zeigt bei einem Fehler jetzt eine sichtbare
> Meldung statt stillschweigend nichts zu tun.** `webapp/src/views/pages/live.php` (öffentliche
> `/live`-Suchseite) ließ den Nutzer bisher ohne jeden Hinweis im Unklaren, wenn `/api/live/:slug`
> fehlschlug (Patrick, 24.08.2026: Namen eingetippt, aber Anzeige blieb einfach leer). Zwei Fixes:
> (1) Enter im Suchfeld lädt jetzt direkt bei genau einem Treffer oder exakter
> Namensübereinstimmung, auch ohne auf einen Dropdown-Eintrag zu klicken; (2) ein fehlgeschlagener
> Abruf zeigt jetzt eine Fehlermeldung an (den Fehlertext der Route, falls JSON, sonst
> "Fehler `<Statuscode>`") statt nichts anzuzeigen. Das deckt aber NICHT jeden Fall ab: bei einer
> unbehandelten PHP-Exception in der Route liefert `index.php`s globaler `set_exception_handler`
> eine generische HTML-Fehlerseite statt JSON zurück (deren "Technische Details"-Zeile zusätzlich
> nur für eingeloggte Nutzer sichtbar ist) -- die Live-Seite zeigt in diesem Fall nur "Fehler 500",
> der tatsächliche Exception-Text steht dann ausschließlich in `docker compose logs webapp`
> (`error_log()`-Zeile mit Präfix `[unhandled]`/`[fatal]`).
>
> **Vierte Nachbesserung (selbes Update): Chart.js lokal eingebunden statt vom CDN.** War die
> eigentliche, dritte Ursache für die weiterhin leere Live-Anzeige im Browser (Backend laut
> `curl` bereits korrekt) -- die eigene CSP blockierte das externe `<script>`-Tag. Volle
> Diagnose + Fix siehe "Bekannte Probleme" oben ("Live-Anzeige [...] zeigt keine Daten", Punkt 3).
>
> **Fünfte Nachbesserung (selbes Update): Kreis-Mittelpunkte von Netz/Verbrauch korrekt auf Höhe
> der EEG-Linie ausgerichtet** (Patrick, 24.08.2026: "Bitte die Kreise so weit runter, dass sie
> mit dem Mittelpunkt auf Höhe der Linie sind. [...] so sieht es ja gar nicht gleich aus"). Bisher
> zentrierte `.eflow-middle` (`align-items:center`) die komplette Kreis+Wert+Label-Säule als
> Ganzes -- beim EEG-Hub (nur ein Kreis, kein Text darunter) fällt Kreis-Mitte und Säulen-Mitte
> zusammen, bei Netz/Verbrauch (Kreis + Wert + Label darunter) liegt die Kreis-Mitte dadurch
> spürbar über der Säulen-Mitte, sichtbar als Linie, die nicht durch die Kreis-Mitte lief. Fix:
> Wert+Label (neuer Wrapper `.eflow-text`) per `position:absolute` unterhalb des Kreises aus dem
> Höhen-Fluss herausgenommen -- `.eflow-node` besteht layouttechnisch dadurch nur noch aus dem
> Kreis selbst, exakt wie `.eflow-hub`, wodurch `align-items:center` jetzt wirklich die
> Kreis-MITTELPUNKTE zueinander ausrichtet. Der frei werdende Platz darunter wird über
> `margin-bottom` in rem reserviert (kein Bezug zu den Pixelwerten der Animation). Per Playwright
> geometrisch verifiziert: `getBoundingClientRect()`-Mittelpunkte von Netz-/Hub-/Verbrauch-Kreis
> exakt deckungsgleich (Differenz 0,00px) in beiden getesteten Szenarien.
>
> **Sechste Nachbesserung (selbes Update): synchronisierte Zwei-Phasen-Impulse statt
> unabhängiger Einzel-Verbindungen** (Patrick, 24.08.2026: "was noch cool wäre ist, dass zuerst
> alle Energieflüsse rein in die EEG gehen, und dann nach den 0,5 sec. alle Flüsse raus gehen" --
> mit zwei Beispielen: Einspeisung ins Netz = PV→EEG zuerst, dann gemeinsam EEG→Netz UND
> EEG→Verbrauch; zu wenig Eigendeckung = PV→EEG UND Netz→EEG gemeinsam zuerst, dann
> EEG→Verbrauch). Jede Verbindung kettet ihren Impuls weiterhin per SMIL an ihre EIGENE id
> (`begin="<startOffset>s;<eigene-id>.end+2s"`, dasselbe bewährte Selbstreferenz-Idiom wie zuvor)
> -- "rein"-Verbindungen (PV immer, Netz bei Bezug) bekommen `startOffset=0`,
> "raus"-Verbindungen (Verbrauch immer, Netz bei Einspeisung) `startOffset=1.5`. Da ALLE
> Verbindungen gegen dieselbe Dokument-Zeitachse starten, laufen gleich-phasige Verbindungen
> zwangsläufig exakt synchron, ohne dass eine Verbindung auf eine andere verweisen müsste.
> **Stolperstein dabei:** ein erster Versuch mit einem gemeinsamen, separat per JS erzeugten
> unsichtbaren "Zeitgeber-Element" (ein `<animate>` auf einem verborgenen r=0-Kreis), an das sich
> alle Impulse einer Phase per `begin="zeitgeber-id.begin"` anhängen, blieb in Chromium komplett
> wirkungslos -- die referenzierenden Impulse feuerten nie, mit Playwright-Zeitstempel-Polling
> zweifelsfrei bestätigt (Opacity blieb über 6,5s durchgehend 0). Vermutlich eine Einschränkung
> von Chromiums SMIL-Sync-Base-Auflösung bei Querverweisen zwischen zwei zur Laufzeit per
> `appendChild()` neu eingefügten Elementen. Bewusst NICHT so umgesetzt, stattdessen der oben
> beschriebene Ansatz mit parametrisiertem Start-Offset -- **Merksatz:** SMIL-Selbstreferenz
> (Element verweist auf sein EIGENES `.end`-Ereignis) ist in Chromium robust, Querverweise
> zwischen zwei UNABHÄNGIG erzeugten dynamischen Elementen (`id.begin`/`id.end` eines ANDEREN
> Elements) dagegen nicht verlässlich -- im Zweifel lieber mehrere synchron startende
> Selbstreferenz-Ketten mit identischem Start-Offset statt einer gemeinsamen Zeitgeber-Referenz.
> Per Playwright-`page.evaluate()`-Polling verifiziert: PV+Netz feuern in der Defizit-Szene exakt
> gleichzeitig (identische Opacity-Werte bei jeder Stichprobe), Netz+Verbrauch entsprechend in
> der Überschuss-Szene, beide Phasen exakt alle 3s (0s/3s/6s bzw. 1,5s/4,5s/7,5s).
>
> **Siebte Nachbesserung (selbes Update, danach korrigiert -- siehe Achte Nachbesserung): Logo im
> Dark-Mode zeigte scheinbar weiterhin das Light-Mode-Logo** (Patrick, 24.08.2026: "Kann es sein,
> dass im Darkmode auch das Logo vom light mode genommen wird. Wir haben aber ein eigens.").
> CSS-Umschaltung (`[data-theme="dark"]`) und die PHP-Route `/logo-:variant.png` waren beide
> bereits korrekt. Erste Vermutung -- fehlendes Cache-Busting bei `<img src="/logo-dark.png">`
> (Route setzt `Cache-Control: public, max-age=3600`, URL blieb bei jedem Upload gleich) -- war
> real und sinnvoll (Fix: neue Helper-Funktion `logoAssetUrl()` hängt seither `?v=<filemtime>`
> an, `base.php`/`portal.php` binden das Logo jetzt darüber ein), löste Patricks eigentliches
