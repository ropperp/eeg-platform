Hauptunterschrift, sowie "Für die EEG" und "Fürs Mitglied" in beiden Vertragstypen).

**Merksatz:** bei `\raisebox` um ein `\includegraphics`-Bild IMMER zuerst empirisch (ein
Minimalbeispiel mit farbig markierten Referenzpunkten, kein bloßes Nachdenken über die
LaTeX-Spezifikation) prüfen, in welche Richtung ein positiver Wert tatsächlich wirkt, BEVOR eine
Formel für den nötigen Versatz hergeleitet wird -- ein Vorzeichenfehler bei einer rein additiven
Korrektur fällt nicht durch einen Kompilierfehler auf, sondern nur durch ein doppelt so großes
(statt aufgehobenes) Symptom, das sich leicht mit "die Formel ist nur noch nicht fein genug
kalibriert" verwechseln lässt.

### Öffentliche Live-Anzeige (/api/live/:slug) brauchte 5-10 Sekunden (06.10.2026)
Patrick (nach dem Lade-Spinner-Fix derselben Seite, siehe oben "Signatur-Fix am Server sichtbar
wirkungslos..."-Vorfall für den Spinner selbst): "dass diese Seite echt 5 bis 10 Sekunden laden
muss [...] um ein paar Werte aus einer Datenbank zu holen für den heutigen Tag, oder? Das werden
wir irgendwie irgendwo zwischenspeichern [...] und von mir aus immer die Werte aktualisieren."

**Ursache:** die "Energie heute"-Berechnung in `/api/live/:slug` (`webapp/public/index.php`)
ermittelt den heutigen Energie-Zuwachs als Differenz aus dem aktuellsten Zählerstand ("jetzt")
und dem letzten Zählerstand VOR heute ("basis") -- beide über `DISTINCT ON (metering_point_id)
... ORDER BY metering_point_id, time DESC` ermittelt. Beide Teil-Abfragen hatten aber **keine
oder nur eine einseitige Zeitgrenze**: "jetzt" durchsuchte ohne jede Einschränkung die GESAMTE
Mess-Historie seit Inbetriebnahme, "basis" nur mit einer oberen Grenze (`time < CURRENT_DATE`),
ebenfalls ohne untere Grenze. `esp_measurements` ist ein TimescaleDB-Hypertable, das durch
Messungen alle paar Sekunden pro Zählpunkt kontinuierlich wächst -- ohne untere Zeitgrenze kann
Postgres/TimescaleDB keine Chunks von vornherein ausschließen (Chunk Exclusion) und musste
praktisch die komplette, seit Monaten wachsende Historie jedes einzelnen Zählpunkts durchsuchen,
bei JEDEM Aufruf dieser öffentlichen Route erneut.

**Fix:**
- Beide Teil-Abfragen bekommen eine zusätzliche UNTERE Zeitgrenze (`jetzt`: `time >= now() -
  INTERVAL '2 days'`, `basis`: zusätzlich `time >= CURRENT_DATE - INTERVAL '3 days'`) --
  großzügig genug, um in jedem realistischen Fall exakt dasselbe Ergebnis wie zuvor zu liefern
  (ein Zählpunkt, der so lange gar nichts gemeldet hat, gilt ohnehin schon als "nicht aktiv",
  siehe `active_meters`/`total_meters` weiter unten in derselben Route), ermöglicht Postgres/
  TimescaleDB aber jetzt, alle älteren Chunks von vornherein zu überspringen statt sie zu
  scannen.
- Zusätzlich ein kurzlebiger Redis-Cache (`LiveStatsCache.php`, TTL 3s, unter dem
  5-Sekunden-Poll-Intervall des Frontends) für die komplette JSON-Antwort dieser Route --
  entlastet vor allem den Fall, dass mehrere Besucher dieselbe EEG gleichzeitig ansehen (z.B.
  Messe-/Präsentationsbetrieb, siehe CLAUDE.md "Messe-Demo"): die zweite, dritte, ... Anfrage
  innerhalb desselben kurzen Fensters bekommt die Werte direkt aus Redis statt erneut alle
  Aggregat-Queries laufen zu lassen. Fail-open bei Redis-Ausfall (gleiches Muster wie
  `RateLimiter.php`) -- fällt Redis aus, wird einfach wieder jedes Mal frisch berechnet, kein
  Totalausfall der Live-Anzeige wegen eines reinen Performance-Caches.

**Merksatz:** `DISTINCT ON`/"letzter bekannter Wert pro Gruppe"-Abfragen auf einem TimescaleDB-
Hypertable brauchen IMMER eine explizite untere Zeitgrenze, auch wenn fachlich "irgendwann in
der Vergangenheit" gemeint ist -- sonst scannt die Datenbank bei JEDEM Aufruf die komplette,
stetig wachsende Historie, und die Abfrage wird mit der Zeit immer langsamer, ohne dass sich am
Code je etwas geändert hat (was genau erklärt, warum das hier erst nach Monaten auffiel). Eine
großzügige, aber trotzdem bewusst gewählte Grenze (hier: einige Tage) ändert das fachliche
Ergebnis in der Praxis nicht, aktiviert aber Chunk Exclusion.

### Live-Anzeige trotz Zeitgrenzen+Cache weiterhin "fast 5 Sekunden" (09.10.2026)
Der Zeitgrenzen-/Cache-Fix vom 06.10.2026 (siehe oben) half, reichte Patrick aber nicht: "Das
kann nicht sein, dass es wieder fast 5 Sekunden dauert. Es steht zwar jetzt 'Daten werden
geladen' [...], aber das müsste ein bisschen schneller gehen." Er lieferte dabei selbst die
richtige Architektur: "Die Autarkie kann immer vorberechnet werden und beim Aufruf nur aus
einem gespeicherten Wert herausgelesen werden [...] ob wir da eh alle Minuten vielleicht einen
Wert nehmen [...] dann sind das eh nicht so viele [...] das geht."

**Ursache:** selbst mit Zeitgrenzen bleibt `/api/live/:slug` eine Live-Aggregation über
`esp_measurements` bei JEDEM einzelnen HTTP-Request -- bei vielen Zählpunkten/häufigen
Messungen (alle paar Sekunden pro Zählpunkt) ist das auf der Raspberry-Pi-Hardware des
Produktivservers spürbar, auch wenn jede einzelne Abfrage für sich genommen schon "schnell"
ist. Der Redis-Cache (06.10.2026) half nur gegen GLEICHZEITIGE Anfragen innerhalb desselben
3-Sekunden-Fensters, nicht gegen den eigentlichen Rechenaufwand selbst.

**Fix -- Vorberechnung statt Live-Aggregation:** `mqtt-subscriber` (der ohnehin dauerhaft
laufende Hintergrunddienst, der jede MQTT-Messung schon entgegennimmt) bekommt einen neuen
Hintergrund-Thread `live_stats_loop()`, der alle ~10s für JEDE EEG dieselbe Aggregation
(bezug_w/einspeisung_w/today_wh/autarkie_pct/active_meters/total_meters) einmal zentral
berechnet und in eine neue Tabelle `community_live_stats` schreibt (eine Zeile je EEG, per
UPSERT aktuell gehalten) -- siehe `database/migrate_20261009b.sql`. `/api/live/:slug`
(`webapp/public/index.php`) liest diese fertige Zeile jetzt nur noch, statt die Aggregation bei
jedem Seitenaufruf selbst zu rechnen.

**Verlaufs-Chart:** genau wie von Patrick vorgeschlagen -- `community_power_minutely` hält nur
noch 1 Wert pro Minute (also max. 120 Zeilen für 2 Stunden) statt den kompletten 2-Stunden-
Rohdaten-Bereich bei jedem Aufruf neu zu bucketen. `live_stats_loop()` überschreibt den
aktuellen Minuten-Bucket laufend (letzter Messwert dieser Minute, kein echter Durchschnitt --
für die grobe Verlaufsanzeige bewusst in Kauf genommen) und löscht alles älter als 3 Stunden
gleich mit.

**Sicherheitsnetz:** `/api/live/:slug` prüft `community_live_stats.updated_at` -- ist die Zeile
älter als 2 Minuten oder fehlt sie ganz (z.B. `mqtt-subscriber` gerade erst gestartet oder
abgestürzt), fällt die Route automatisch auf die alte, direkte Live-Berechnung vom 06.10.2026
zurück (unverändert als Fallback erhalten), statt veraltete oder leere Werte auszuliefern.

**Verifiziert** mit einem lokal aufgesetzten PostgreSQL-Testaufbau (gleiches Schema wie
`community_live_stats`/`community_power_minutely`, Beispiel-Messdaten für "jetzt" und "vor
heute"): alle neuen Abfragen (Aggregation, UPSERT, Lesezugriff) liefern die erwarteten Werte.

**Merksatz:** Zeitgrenzen (06.10.2026) beheben einen UNBESCHRÄNKTEN Scan -- sie machen eine
Abfrage aber nicht beliebig billig. Wird dieselbe (wenn auch schon optimierte) Aggregation bei
JEDEM einzelnen Request neu gerechnet, lohnt sich auf begrenzter Hardware (Raspberry Pi) der
nächste Schritt: den Rechenaufwand aus dem Request-Pfad komplett herausnehmen und periodisch im
Hintergrund vorberechnen, wo ohnehin schon ein Dauer-Prozess (hier: `mqtt-subscriber`) läuft.

**Nachbesserung (09.10.2026, Intervall):** erste Fassung lief alle 15s. Patrick: "Da bitte die
Echtzeitdaten schon auch alle 5 Sekunden aktualisieren lassen. Oder von mir aus lassen wir das
alle 10 Sekunden, aber die 15 sind ein bisschen zu viel. Da haben wir wenigstens 6 Zyklen in 1
Minute, sodass die Werte wohl auch Echtzeitdaten heißen können [...] Ich möchte ja schon zu
meinen Mitgliedern fair sein." -- `LIVE_STATS_INTERVAL_S` in `mqtt-subscriber/main.py` auf 10
gesenkt (Kompromiss zwischen "alle 5s" und spürbarer Hintergrundlast auf der Pi-Hardware bei
mehreren EEGs gleichzeitig, von Patrick selbst als Fallback genannt).

### EDA-Auto-Import schrieb trotz korrektem Cron NIE eine Mail als gelesen (10.10.2026)
Trotz korrekt eingerichtetem 15-Minuten-Cron (siehe oben, 09.10.2026) und funktionierendem
Docker/Postgres blieben zwei EDA-Mails (ein Detailreport, ein Energiedatenreport) über einen
vollen Tag unverarbeitet im Postfach liegen -- Patrick: "Die sind aber seit gestern nicht
hochgeladen worden auf die Webseite [...] unter Imports sind immer die vier Detailreports von
mir, die ich hochgeladen habe, und keiner der monatlichen Reports."

**Diagnose:** `/var/log/eeg-eda-import.log` existierte überhaupt nicht (kein einziger Eintrag,
obwohl der Cron seit einem Tag alle 15 Minuten hätte laufen müssen) -- das deutete zunächst auf
ein Cron-/Berechtigungsproblem hin. Der manuelle Testlauf von Hand (`cd /opt/eeg-platform &&
docker compose exec -T webapp php < scripts/eda_auto_import.php`) zeigte aber: Cron, Docker und
die Verzeichnisberechtigungen waren die ganze Zeit in Ordnung -- das Skript lief tatsächlich bis
zum Parser durch (der Import war inhaltlich bereits erfolgreich!), stürzte aber DANACH beim
Protokollieren ab:
```
PDOException: SQLSTATE[42501]: Insufficient privilege: 7 ERROR: new row violates row-level
security policy for table "audit_log"
```

**Ursache:** `EdaAutoImporter.php` läuft als eigenständiger PHP-CLI-Prozess (`scripts/
eda_auto_import.php`), nicht über eine normale HTTP-Request-Lifecycle. `DB.php` dokumentiert
selbst (Klassenkommentar): "Vor jeder Abfrage mit Community-Kontext wird app.community_id
gesetzt [...] Muss vor jeder mandantenspezifischen Abfrage aufgerufen werden" (`DB::
setCommunity()`) -- bei einer normalen Web-Anfrage passiert das irgendwo im Request-Lifecycle
automatisch mit, im CLI-Skript aber nie. Jeder `audit_log`-INSERT mit gesetzter `community_id`
verletzte deshalb die (laut `migrate_20260716.sql`-Kommentar für `audit_log` eigentlich NICHT
vorgesehene, aber auf Patricks Server laut `migrate_20260909.sql` ohnehin aus einer frühen,
abweichenden Schema-Fassung stammende) RLS-Policy -- ein uncaught `PDOException`, der den
kompletten PHP-Prozess beendete, BEVOR `GraphMailReader::markRead()` je erreicht wurde. Die Mail
blieb also für immer ungelesen, und derselbe (vorderste, älteste) Eintrag in der Ungelesen-Liste
wurde bei JEDEM der seitherigen ~96 Cron-Durchläufe (alle 15 Minuten über einen Tag) erneut
versucht und erneut heruntergeladen/geparst -- nur um exakt an derselben Stelle wieder
abzustürzen, ohne dass je eine zweite, eigentlich unproblematische Mail im selben Postfach auch
nur versucht wurde.

**Fix:** `DB::setCommunity($community['id'])` direkt nach dem Auffinden der EEG eingefügt --
genau der im Projekt etablierte Pattern für jede community-gebundene DB-Operation. Zusätzlich
`EdaAutoImporter::run()` robuster gemacht: die Verarbeitung jeder einzelnen Mail läuft jetzt in
einem eigenen try/catch, damit ein unerwarteter Fehler bei EINER Mail nicht mehr alle anderen,
an sich unproblematischen Mails im selben Lauf mitreißt.

**Merksatz:** Ein CLI-Skript, das dieselben Model-/DB-Klassen wie die Webapp nutzt, bekommt NICHT
automatisch denselben Request-Kontext (hier: `app.community_id` für RLS) -- jede
