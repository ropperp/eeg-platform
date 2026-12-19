   `GET /portal/eda/imports/:id/quality` + View `eda_import_quality.php` -- damit lassen sich
   auch Juli und August (längst hochgeladen) nachträglich prüfen, ohne sie erneut hochzuladen.
   Für den Demo-Zugang komplett gesperrt (`denyDemoPage()`, zeigt echte Mitgliedernamen).

Die "Datenqualität"-Spalte in der Importliste zeigt jetzt ebenfalls L1/L2/L3 als drei getrennte
Badges statt der bisherigen "belastbar"-Zusammenfassung. Für eine komplette Quartalsabrechnung
(3 Monatsdateien) prüft Patrick damit einfach alle drei Monatsimporte einzeln durch -- eine
eigene quartalsübergreifende Aggregatsicht gibt es bewusst (noch) nicht, da jeder Monatsimport
ohnehin schon die komplette Aufschlüsselung für genau seinen Zeitraum liefert.

Reine Code-Änderung (keine neue Tabelle/Spalte -- `eda_measurements.quality` existiert bereits
seit Projektbeginn), kein Migrations-/Setup-Skript nötig -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv.

> **Nachbesserung (01.10.2026): EDA-Mehrmonats-/Quartalsexport führt zu irreführender
> "Monat"-Anzeige -- entdeckt bei Patricks erstem echten Q3-Testlauf.** Patrick hatte statt der
> üblichen drei Monatsdateien EINE Datei mit frei gewähltem Zeitraum (01.07.-30.09.2026, ganzes
> Quartal auf einmal) aus dem EDA-Portal exportiert und hochgeladen -- der neue Detailbericht
> zeigte daraufhin 16 L3-Einträge, ALLE mit "Monat: September 2026", was auf den ersten Blick wie
> ein Darstellungsfehler aussah. **Tatsächliche Ursache, per direkter Analyse der hochgeladenen
> XLSX bestätigt:** EDA liefert bei einem selbst gewählten Mehrmonats-/Quartalszeitraum pro
> Zählpunkt NUR EINE Zeile für den KOMPLETTEN Zeitraum (`Zeitraum`-Spalte z. B.
> "02.07.2026-30.09.2026" statt einer eigenen Zeile je Kalendermonat), mit oft gemischter
> Datenqualität in einer Zelle ("L1,L2,L3") -- der Parser wertet das schon seit jeher korrekt auf
> den schlechtesten enthaltenen Wert ab (`_worst_quality()`), genau wie von der Datei selbst in
> der Spaltenbeschreibung verlangt ("L1 und L2 abrechnungs-relevant, L3 nicht"). `eda_measurements.
> time` speichert dabei das BIS-Datum des gesamten Zeitraums (hier 30.09., daher "September") --
> kein Bug, aber bei einer derart breiten Zeile irreführend, weil sie fälschlich nahelegt, nur der
> September sei betroffen, obwohl die Zeile den ganzen Quartalszeitraum repräsentiert. Kein
> Einfluss auf den Rechnungsbetrag selbst (`Billing::generateDrafts()` summiert ohnehin nur über
> den ganzen Zeitraum, egal ob als eine große oder drei kleinere Zeilen gespeichert) -- betrifft
> ausschließlich die Darstellung/Granularität der Datenqualitätsprüfung.
>
> **Fix:** `edaQualityReport()` erkennt jetzt selbst, ob der abgefragte Zeitraum mehr als ~35 Tage
> umfasst (`is_multi_month`); ist das der Fall, wird statt eines einzelnen (irreführenden)
> Monatsnamens die ECHTE Zeitspanne angezeigt ("Juli – September 2026" bzw. Spaltenüberschrift
> "Zeitraum" statt "Monat"), zusätzlich ein erklärender Warnhinweis im Bericht selbst, der
> empfiehlt, für eine monatsgenaue Aufschlüsselung stattdessen die einzelnen Monate getrennt zu
> exportieren/hochzuladen.
>
> **Empfehlung an Patrick für die laufende Q3-Abrechnung:** Juli und August zusätzlich/stattdessen
> einzeln als Monatsdateien hochladen (beide über einen Monat alt, sehr wahrscheinlich schon
> L1/L2) -- zeigt dann klar, dass nur der aktuelle Monat (September, naturgemäß noch nicht final
> abgeschlossen) die Freigabe blockiert, statt scheinbar das ganze Quartal. Die Freigabe selbst
> bleibt so oder so korrekt gesperrt, bis auch September nachweislich keine L3-Werte mehr hat --
> das ändert sich durch getrennte Monatsdateien nicht, nur die Übersichtlichkeit, WAS genau noch
> fehlt.
>
> Reine Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten
> `git pull && docker compose up -d --build` aktiv.

> **Zweite Nachbesserung (01.10.2026): monatsgenaue Datenqualität -- die Information war die
> ganze Zeit schon in der Datei, wurde nur nicht gelesen.** Patrick, direkt im Anschluss an die
> obige Empfehlung: "Sieht man in der Monatsreport von den drei Monaten nicht auch die einzelnen
> Monate [...] wo man heraussehen kann, welcher Monat oder welcher Tag jetzt wirklich schuld ist
> via L3?" Per direkter `pandas`-Analyse der von Patrick hochgeladenen Quartalsdatei bestätigt:
> die **„Detailübersicht"**-Sheet (Abschnitt „Energiedaten je Zählpunkt", Spalten „Jahr"/„Monat")
> enthält -- unabhängig davon, ob ein Einzelmonat oder ein ganzes Quartal exportiert wurde --
> IMMER eine eigene Zeile je Zählpunkt UND Kalendermonat, jede mit eigener Datenqualität. Für
> Patricks konkrete Datei: **jeder einzelne Zählpunkt zeigte Juli="L1,L2" und August="L1,L2"
> (sauber), nur September="L1,L2,L3"** -- die Empfehlung aus der ersten Nachbesserung (Juli/
> August separat exportieren, um das zu sehen) war also technisch richtig, aber unnötig: dieselbe
> Information steckt schon in der EINEN bereits hochgeladenen Quartalsdatei, nur in einem
> bisher ungenutzten Sheet-Abschnitt.
> ```bash
> cd /opt/eeg-platform
> git pull origin main
> docker compose exec -T timescaledb psql -U eeg -d eeg_platform < database/migrate_20261001.sql
> docker compose up -d --build
> ```
> **Fix:** neue Tabelle `eda_measurement_quality_monthly` (Zählpunkt + Kalendermonat + Qualität +
> Vollständigkeit, UPSERT bei jedem Import). `eda-parser/parser.py`s `_parse_detailuebersicht()`
> liest jetzt zusätzlich diese Monatszeilen aus (`LoadResult.monthly_quality`), `import_to_db()`
> schreibt sie in die neue Tabelle. `edaQualityReport()` (PHP) bevorzugt diese Tabelle, sobald sie
> für den abgefragten Zeitraum Einträge hat -- zeigt dann pro L2/L3-Eintrag den ECHTEN, exakten
> Kalendermonat statt nur der groben Zeitraum-Angabe aus der ersten Nachbesserung oben (die als
> Fallback für ältere Importe von VOR diesem Update bestehen bleibt, weil für die noch keine
> monatsgenauen Daten in der DB existieren). Ein TAGESGENAUER Stand (Patricks "oder welcher Tag")
> liefert EDA in keinem der beiden Sheets -- nur Monatsgranularität ist möglich.
>
> **Für Patricks laufende Q3-Abrechnung:** einfach dieselbe bereits hochgeladene Quartalsdatei
> nach diesem Update erneut hochladen (Duplikat-Überschreiben ist erlaubt, solange der Zeitraum
> noch nicht abgerechnet ist) -- zeigt dann sofort korrekt "nur September betroffen" an, ohne
> dass Juli/August zusätzlich einzeln exportiert werden müssen.
>
> Reine Code-/Migrations-Änderung, kein weiteres Setup-Skript nötig -- mit dem nächsten
> `git pull && docker compose up -d --build` (bzw. der obigen Migration) aktiv.

> **Dritte Nachbesserung (01.10.2026): Absturz beim ersten echten Test, weil die Migration auf
> Patricks Server noch fehlte -- plus ein zweiter, dabei entdeckter Bug (Demo-Zählpunkte lösten
> immer eine falsche "Fehlender Zählpunkt"-Warnung aus).** Patrick hat die oben beschriebene
> Quartalsdatei direkt erneut hochgeladen, bevor `migrate_20261001.sql` tatsächlich auf seinem
> Server gelaufen war (das fehlte in der letzten Anweisung an ihn) -- der Import-Lauf stürzte
> deshalb mit `psycopg2.errors.UndefinedTable: relation "eda_measurement_quality_monthly" does
> not exist` ab. Kein Datenverlust: `import_to_db()` erreicht `conn.commit()` erst ganz am Ende,
> die Exception kam mitten in der neuen Monats-Insert-Schleife, PostgreSQL verwirft die
> komplette, noch nicht committete Transaktion automatisch beim Verbindungsende -- der Import war
> schlicht nie passiert, nichts Halbes/Kaputtes blieb in der DB zurück. Fix: einfach die Migration
> nachholen (siehe Befehl oben) und die Datei erneut hochladen.
>
> **Zweiter Fund, aus derselben Fehlermeldung:** der Traceback zeigte u. a. `Fehlender
> Zählpunkt: DEMO-EINSPEISER1-001` und `Fehlender Zählpunkt: DEMO-VERBRAUCHER1-001` --
> die beiden fiktiven Demo-Zählpunkte (siehe Update vom 05./06.09.2026) sind bei uns zwar
> `active = true`, tauchen aber naturgemäß NIE in einem echten EDA-Export auf. Die "aktiv"-Abfrage
> in `eda-parser/parser.py` (Grundlage der "Fehlender Zählpunkt"-Warnung) hatte bisher keinen
> `is_demo`-Filter -- hätte also bei JEDEM künftigen echten EDA-Import dauerhaft zwei
> Fehlalarm-Warnungen erzeugt. Fix: `AND m.is_demo = false` in dieser Abfrage ergänzt (gleiches
> Muster wie `Billing.php`/die Mitgliederstatistik, die Demo-Mitglieder bereits an anderer Stelle
> ausschließen). Die übrigen beiden in Patricks Lauf gemeldeten Zählpunkte
> (`AT007000095600000010190002587601A`, `AT0070000956010000000000000001464`) sind echte,
> bestehende Zählpunkte -- das ist die Warnung wie vorgesehen, kein Bug; wert, dass Patrick selbst
> kurz prüft, ob diese beiden Mitglieder/Zählpunkte im Exportzeitraum tatsächlich fehlen sollten.
>
> Reine Code-Änderung, kein weiteres Migrations-/Setup-Skript nötig -- mit dem nächsten
> `git pull && docker compose up -d --build` aktiv.

### Externer Sicherheits-Scan (25.09.2026): drei echte Lücken gefunden und behoben, ein
### gemeldeter Befund als Fehlalarm widerlegt
Patrick hat auf eigene Initiative zwei kostenlose externe Scanner (Cookiebot Mobile-Scan,
Sitechecker.pro "Website Safety Report") sowie später einen ausführlichen KI-generierten
Blackbox-Sicherheitsreport gegen `stromfueralle.at` laufen lassen und die Ergebnisse geteilt.
Drei reale Lücken bestätigt und noch am selben Tag behoben:

**1. Session-Cookie hatte in Produktion NIE das `Secure`-Flag.** Ursache: `webapp` terminiert
selbst nie TLS (das macht ausschließlich der externe nginx-Proxy, 10.0.0.144) und bekam den
`X-Forwarded-Proto https`-Header vom Proxy bisher nie an PHP weitergereicht --
`$_SERVER['HTTPS']` (geprüft in `Auth::start()`s `session_set_cookie_params(['secure' =>
isset($_SERVER['HTTPS'])...])`) war dadurch serverseitig IMMER leer, obwohl die Seite für jeden
Besucher ausschließlich über HTTPS läuft. **Fix:** neue `map $http_x_forwarded_proto
$fastcgi_https {...}`-Direktive + `fastcgi_param HTTPS $fastcgi_https;` in
`webapp/docker/nginx.conf` (bewusst als `map` statt fix `on`, damit lokale Entwicklung über
`docker-compose.override.yml` -- kein `X-Forwarded-Proto` dort -- weiterhin ohne Secure-Cookie-
über-Klartext-HTTP-Problem funktioniert). Live per `curl` verifiziert: `Set-Cookie: eeg_session=
...; secure; HttpOnly; SameSite=Lax`.

**2. nginx-/PHP-Version wurden an jeden Besucher/Scanner verraten -- auf ZWEI unabhängigen
Ebenen.** `webapp/docker/nginx.conf` bekam `server_tokens off;`, `webapp/docker/php.ini`
`expose_php = Off` (kein `X-Powered-By: PHP/x.y.z` mehr). **Wichtiger Zwischenfund:** die von
Sitechecker gemeldete `nginx/1.22.1` stammte entgegen meiner ersten (falschen) Vermutung NICHT
von `webapp` (das läuft auf `nginx/1.30.4`, per `docker compose exec webapp nginx -v` bestätigt),
sondern vom externen nginx-Proxy (10.0.0.144) selbst -- ein Reverse Proxy generiert seinen
`Server`-Header standardmäßig selbst aus der EIGENEN `server_tokens`-Einstellung, reicht NICHT
automatisch den Header des Backends durch. Auf 10.0.0.144 stand `server_tokens off;` in
`/etc/nginx/nginx.conf` bereits, aber ausgerechnet dort **auskommentiert** -- Fix war ein simples
Entkommentieren + `nginx -t && systemctl reload nginx` auf dem Proxy-Host, kein Repo-Code.

**3. `robots.txt`/`security.txt` fehlten, drei zusätzliche Security-Header fehlten.** Neue
`webapp/public/robots.txt` (sperrt Crawler pauschal aus `/portal/`, `/admin/`, `/api/`) und
`webapp/public/.well-known/security.txt` (RFC 9116, Kontakt `office@stromfueralle.at`, gültig
bis 25.09.2027) -- beide brauchen in `webapp/docker/nginx.conf` je einen eigenen
