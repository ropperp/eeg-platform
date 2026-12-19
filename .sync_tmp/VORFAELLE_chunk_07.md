`location = ...`-Block mit `default_type text/plain;`, weil `.txt` nicht in nginx' `mime.types`
steht und sonst der globale `default_type application/octet-stream;` gegriffen und die Dateien
zum Download statt zur Anzeige angeboten hätte. Zusätzlich drei neue `add_header`-Zeilen im
`server{}`-Block: `Permissions-Policy` (deaktiviert ungenutzte Browser-APIs wie Kamera/Mikro/
Standort), `Cross-Origin-Opener-Policy: same-origin`, `Cross-Origin-Resource-Policy: same-site`
(bewusst "same-site" statt "same-origin", weil sonst `portal.`/`admin.`/`live.stromfueralle.at`
sich gegenseitig keine Ressourcen mehr einbetten dürften).

**Ein gemeldeter Befund als Fehlalarm widerlegt, kein Bug:** der Blackbox-Report bemängelte
fehlende Login-Ratenbegrenzung (13 Fehlversuche ohne erkennbare Bremse). `RateLimiter.php`
(seit dem OWASP-Audit vom 13.08.2026 vorhanden) implementiert tatsächlich beide dort
dokumentierten unabhängigen Zähler korrekt UND beide sind am Login (`POST /portal/login` in
`index.php`) tatsächlich verdrahtet: `isLoginBlocked()` prüft E-Mail-Zähler (Limit 5/15 Min)
ODER IP-Zähler (Limit 20/15 Min), `registerLoginFailure()` erhöht beide. Ein Test mit 13
Versuchen bleibt unter dem IP-Limit von 20 -- und sofern dabei (wie bei einem Blackbox-Test
üblich) unterschiedliche E-Mail-Adressen probiert wurden, erreicht keine einzelne davon je das
Einzel-Limit von 5. Kein Fix nötig, reines Schwellenwert-/Testmethodik-Artefakt, kein fehlender
Code.

Reine Code-Änderungen (Punkt 1 + 3), kein Migrations-/Setup-Skript nötig -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv. Punkt 2's eigentlicher Fix lag außerhalb
dieses Repos (externer Proxy-Host).

> **DMARC behoben (26.09.2026):** `_dmarc.stromfueralle.at TXT "v=DMARC1; p=none;
> rua=mailto:office@stromfueralle.at; fo=1"` gesetzt (bewusst `p=none` -- reiner
> Beobachtungsmodus, blockt nichts. Nach einigen Wochen ohne Auffälligkeiten in den Reports auf
> `p=quarantine`, später `p=reject` hochstufen). Damit ist der komplette externe
> Sicherheits-Review vom 25./26.09.2026 abgeschlossen -- einziger bewusst unverändert
> gebliebener Punkt: `Domain=.stromfueralle.at` beim Session-Cookie (Report schlägt
> `__Host-`-Präfix vor -- würde aber den bereits bewusst gelösten "sofort ausgeloggt beim
> Domain-Wechsel"-Bug zwischen Haupt- und Portal-Domain wieder einführen, siehe
> Auth::start()-Kommentar, NICHT blind übernehmen).

> **F-03/F-07 behoben (26.09.2026, per Nachtest #2 bestätigt):** DKIM eingerichtet (die beiden
> von Microsoft 365 verlangten `selector1._domainkey`/`selector2._domainkey`-CNAMEs stehen im
> DNS, Signatur nachweisbar aktiv -- nur DMARC selbst fehlt noch, siehe oben) und CAA-Record
> (`stromfueralle.at CAA 0 issue "letsencrypt.org"`) gesetzt, beide extern verifiziert.
> **Eine Aussage aus Nachtest #2 stimmt NICHT mit dem überein, was wir selbst per `certbot
> certificates`/`curl` kurz vorher verifiziert hatten:** der Report behauptet, jede Domain
> (`stromfueralle.at`/`www.`/`portal.`) habe jetzt "ihr eigenes, einzelnes Zertifikat" --
> tatsächlich ist es weiterhin EIN gemeinsames Zertifikat (Lineage `stromfueralle.at`) mit allen
> drei Namen im SAN, exakt wie beim F-04-Fix eingerichtet (`CN=stromfueralle.at`, per curl auf
> beiden Domains bestätigt). Diese eine Behauptung im Report also nicht ungeprüft übernehmen --
> möglicherweise eine Fehlinterpretation des Scan-Ergebnisses auf der Report-Seite.

> **F-04 (traefik.stromfueralle.at) behoben (25.09.2026):** die `stromfueralle.at`-Zertifikats-
> Lineage auf dem Proxy-Host (10.0.0.144) enthielt `stromfueralle.at`, `www.stromfueralle.at`,
> `portal.stromfueralle.at` UND `traefik.stromfueralle.at` -- Letzteres hatte aber (siehe
> "www-Subdomain hinzufügen" oben) nie einen eigenen `server{}`-Block bekommen, wurde also von
> irgendeinem anderen vhost auf demselben Host mit dessen (falschem) Zertifikat beantwortet.
> Domain per `sudo certbot certonly --nginx --cert-name stromfueralle.at -d stromfueralle.at
> -d www.stromfueralle.at -d portal.stromfueralle.at` aus der Lineage entfernt (certbot fragt
> dabei explizit "You are also removing previously included domain(s): traefik.stromfueralle.at
> -- Did you intend to make this change?" -- (U)pdate bestätigen). **Stolperstein dabei:** ein
> erster Versuch OHNE `--cert-name` hat NICHT die bestehende Lineage aktualisiert, sondern eine
> zweite, parallele Lineage `stromfueralle.at-0001` angelegt (unbenutzt, da die vhost-Config
> weiterhin auf die ursprüngliche `stromfueralle.at`-Lineage zeigte) -- musste per `certbot
> delete --cert-name stromfueralle.at-0001` erst wieder entfernt werden, bevor der Befehl MIT
> `--cert-name` die eigentlich gewünschte, bestehende Lineage traf. **Merksatz:** beim Ändern
> (nicht nur Erweitern) der Domain-Liste einer bestehenden Zertifikats-Lineage IMMER
> `--cert-name <name>` explizit mitgeben -- sonst vergleicht certbot nur den Domain-NAMEN
> (nicht die Lineage) und legt bei jeder Abweichung stillschweigend eine neue Lineage an, ohne
> die eigentlich gemeinte zu berühren. Danach DNS-Eintrag für `traefik.stromfueralle.at` bei
> helloly gelöscht -- Subdomain löst seither gar nicht mehr auf, kein Zertifikatsfehler mehr
> möglich. `admin.`/`live.stromfueralle.at` bleiben weiterhin außerhalb der Zertifikats-Lineage
> (nie dokumentiert gewesen, unklar ob/wo sie aktuell per HTTPS erreichbar sein sollen -- kein
> Teil dieses Fixes, offene Frage für später).

> **F-10 (öffentliche Live-Anzeige bei wenigen Zählpunkten) -- Patricks bewusste Entscheidung,
> keine Aktion (25.09.2026):** "Da machen wir gar nichts, weil keiner weiß, ja, trotzdem, wem
> die 10 Punkte gehören, und das ist ganz egal. Ich brauche keine Mindestanzahl." Bleibt wie es
> ist -- `/api/live/:slug`/`/live/:slug` zeigt weiterhin die Summe über alle Zählpunkte einer
> EEG, unabhängig von deren Anzahl, kein Schwellenwert eingebaut.

> **Nachtest (25.09.2026) + Korrektur zu HSTS (F-01):** ein zweiter externer Blackbox-Test nach
> obigen Fixes bestätigte F-08 (`robots.txt`/`security.txt`) und F-09 (Permissions-Policy/COOP/
> CORP) als tatsächlich behoben -- UND lieferte damit den Beweis, dass `add_header`-Zeilen aus
> `webapp/docker/nginx.conf` unverändert bis zum Browser durchkommen, weil der externe
> nginx-Proxy Response-Header beim `proxy_pass` einfach weiterreicht. Das widerlegt meine
> vorherige Einschätzung, HSTS müsse auf dem externen Proxy-Host (10.0.0.144) ergänzt werden --
> `add_header Strict-Transport-Security "max-age=31536000" always;` steht jetzt stattdessen
> direkt in `webapp/docker/nginx.conf`, wie die übrigen Security-Header. Bewusst OHNE
> `includeSubDomains` (würde Browser zwingen, JEDE Subdomain nur noch über HTTPS zu laden) und
> ohne `preload` (quasi unumkehrbarer Schritt, eigene bewusste Entscheidung nötig, kein
> Automatismus) -- F-04 ist zwar seither bereinigt (`traefik.stromfueralle.at` komplett aus DNS/
> Zertifikat entfernt, siehe eigener Eintrag oben), aber `admin.`/`live.stromfueralle.at` stehen
> weiterhin NICHT im Zertifikat, also `includeSubDomains` weiterhin nicht ergänzen, bis das
> geklärt ist.

### Rechnungsnummern pro EEG statt plattformweit -- noch am selben Tag wieder verworfen (02.10.2026)
Im Rahmen der Abrechnungs-Fixes vom 02.10.2026 wurde `invoices.rechnungsnummer` zunächst von
einer globalen `UNIQUE`-Constraint auf `UNIQUE(community_id, rechnungsnummer)` umgestellt --
Beweggrund: seit das `RC<Marktpartner-ID>`-Präfix am 26.09.2026 aus der Nummer entfernt wurde
(nur noch "RE-\<Jahr\>\<laufende Nummer\>"), hätte die erste Abrechnung einer zweiten EEG mit
"RE-260001" theoretisch an einer bereits von einer anderen EEG vergebenen Nummer scheitern
können -- und jede EEG ist als eigenständiger Verein ohnehin für ihre eigene, lückenlose
Rechnungsnummerierung verantwortlich (§ 11 UStG).

**Patrick, noch am selben Tag:** "ich als Plattform für Strom für alle [...] könnte [sonst]
nicht unterscheiden, welche Rechnung für die eine Energiegemeinschaft und welche für die andere
ist [...] das werden wir schon plattformweit [...] und nicht für jede Energiegemeinschaft
einzeln wieder von 1 anfangen." Als Plattformbetreiber über mehrere EEGs hinweg ist für ihn die
eindeutige Identifizierbarkeit jeder einzelnen Rechnungsnummer wichtiger als eine für jede EEG
isoliert lückenlose Zählung -- eine bewusste, informierte Entscheidung trotz des damit
verbundenen Nachteils (eine einzelne EEG sieht in ihren eigenen Rechnungsnummern ggf. Lücken,
weil dazwischen Rechnungen anderer EEGs liegen).

**Fix:** `migrate_20261003.sql` setzt die Constraint auf eine einzige, globale
`UNIQUE(rechnungsnummer)` zurück. `Billing::generateDrafts()` ermittelt die laufende Nummer
seither wieder OHNE `community_id`-Filter (plattformweit `MAX(...)` je Jahr), der Advisory-Lock
zur Serialisierung ist ebenfalls global (`invoice_seq_global`) statt pro EEG. Betrifft nur die
Zählung/Eindeutigkeit selbst -- an Format ("RE-\<Jahr\>\<lfd. Nr.\>") und den übrigen
Abrechnungs-Fixes vom 02.10.2026 (Rechnungsdatum/Fälligkeit, PDF-Einfrieren, Lösch-Schutz)
ändert sich nichts.

**Merksatz:** bei einer Mehrmandanten-Plattform zwei unterschiedliche, teils widersprüchliche
Anforderungen an Rechnungsnummern im Kopf behalten -- (a) aus Sicht der einzelnen EEG (eigener
Verein) sollten sie lückenlos und nachvollziehbar sein, (b) aus Sicht des Plattformbetreibers
müssen sie über alle Mandanten hinweg eindeutig UND unterscheidbar sein. Beides gleichzeitig
geht nur mit einem EEG-spezifischen Bestandteil in der Nummer selbst (wie das ursprüngliche
`RC<Marktpartner-ID>`-Präfix) -- ohne einen solchen Bestandteil muss man sich für eines der
beiden entscheiden, wie hier für (b).

### Rechnungsnummern: dritte Kehrtwende am selben Tag -- jetzt pro EEG + RC-Nummer-Suffix (02.10.2026)
Direkt im Anschluss an die zweite Kehrtwende oben (zurück auf plattformweit fortlaufend) kam
noch am selben Tag die dritte: **Patrick:** "Leider machen wir es doch noch mal wieder zurück,
sodass jede Energiegemeinschaft von 1 anfängt. Wir machen das ja im Namen der
Energiegemeinschaft. Oder wir machen es doch mit der [...] RC-Nummer der jeweiligen
Energiegemeinschaft, weil man dann wirklich die [Rechnungen] auseinanderhalten kann. Aber dann
halt wirklich nur die RC-Nummer [...], weil den Namen [...] brauchen wir da nicht dabei."

Die Lösung erfüllt beide bisherigen, scheinbar widersprüchlichen Anforderungen gleichzeitig:
laufende Nummer wieder PRO EEG ab 0001 (jede EEG stellt ja in ihrem eigenen Namen aus, § 11 UStG
verlangt lückenlose Zählung pro ausstellendem Verein) -- UND zusätzlich die Marktpartner-ID
(RC-Nummer, OHNE Namen) als Suffix, z. B. `RE-260001_RC108175`. Da zwei EEGs nie dieselbe
Marktpartner-ID haben, ist die komplette Nummer dadurch automatisch plattformweit eindeutig,
ganz ohne einen gemeinsamen Zähler über alle EEGs hinweg -- Patricks eigentliches Bedürfnis
("als Plattform unterscheiden können, welche Rechnung zu welcher EEG gehört") ist damit
genauso erfüllt wie die lückenlose Pro-EEG-Zählung.

**Fix:** `Billing::generateDrafts()` lädt jetzt die Marktpartner-ID der EEG und bricht mit einer
klaren Fehlermeldung ab, falls sie noch nicht hinterlegt ist (verhindert, dass zwei EEGs ohne
RC-Nummer sich eine kollidierende Nummer teilen könnten). Die laufende Nummer wird wieder PRO
`community_id` ermittelt (MAX über `SUBSTRING(rechnungsnummer FROM ... FOR 4)` statt `RIGHT(...,
4)`, weil `RIGHT` seit dem Suffix die letzten 4 Zeichen der RC-NUMMER statt der laufenden Nummer
geliefert hätte), der Advisory-Lock ebenfalls wieder pro EEG statt global. Die globale
`UNIQUE(rechnungsnummer)`-Constraint aus der zweiten Kehrtwende (`migrate_20261003.sql`) bleibt
unverändert bestehen und wird durch den Suffix nie verletzt -- keine weitere Migration nötig.

**Merksatz, diesmal hoffentlich endgültig:** ein EEG-spezifischer Bestandteil IN der
