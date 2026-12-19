Danach zur Kontrolle direkt im Container prüfen (WICHTIG: diesmal auch den Elternordner selbst,
nicht nur seinen Inhalt):
```bash
docker compose exec webapp ls -la /var/lib/nginx/
# /var/lib/nginx selbst UND tmp/ (inkl. client_body/, proxy/, fastcgi/, uwsgi/, scgi/)
# sollten jetzt alle www-data:www-data gehören
```

### Datei-Upload in Safari schlägt mit "request body stream exhausted" fehl (JavaScript-Fehlermeldung im Browser, kein Server-Fehler)
Vorfall 24.08.2026 (Logo-Upload unter `/admin/templates`), Patrick per Screenshot: Safari zeigt
statt der Upload-Seite eine eigene Fehlerseite "Safari kann die Seite nicht öffnen [...] Fehler:
'request body stream exhausted' (NSURLErrorDomain:-1021)". Die Datei kommt dabei NIE beim Server
an -- kein Eintrag in `docker compose logs webapp`, `move_uploaded_file()` läuft nie, die alte
Datei bleibt einfach liegen. Wirkt dadurch leicht wie ein Cache-/Serving-Bug (genau so zuerst
missverstanden -- die alte Datei "kommt einfach nicht weg"), ist aber ein reiner
Browser-/Netzwerk-Fehler, kein PHP-/nginx-Problem.

**Ursache:** ein seit Jahren bekannter, dokumentierter WebKit-Bug. Antwortet der Server auf einen
größeren `multipart/form-data`-POST (Datei-Upload) mit einem klassischen HTTP-3xx-Redirect
(`header('Location: ...')` -- das "POST/Redirect/GET"-Muster, das praktisch jeder Upload-Handler
in diesem Repo bisher verwendet hat), versucht Safari intern, den ursprünglichen Request
nachzuvollziehen -- der dafür nötige Datei-Stream aus `<input type="file">` wurde beim ersten
Senden aber bereits vollständig verbraucht und lässt sich nicht zurückspulen. Andere Browser
(Chrome, Firefox) sind davon nicht betroffen, weshalb es sich isoliert unter Safari zeigt.

**Fix:** neue Hilfsfunktion `uploadRedirect()` (`webapp/public/index.php`, direkt nach
`marketingUrl()`) ersetzt `header('Location: ...'); exit;` in Upload-Handlern durch eine echte
200-OK-Antwort mit einer winzigen HTML-Seite (Meta-Refresh + JS-`location.replace()` als
Fallback) -- kein 3xx-Status mehr, den Safari nachsenden müsste, funktioniert aber in jedem
Browser identisch. Angewendet auf `/admin/templates/:name/upload` (Logos, LaTeX-Vorlagen,
Infoblatt, Hero-Banner -- alle über denselben Handler) und `/portal/settings/logo`
(EEG-eigenes Logo für Rechnungen/Verträge, strukturell derselbe große-Datei-plus-Redirect-Fall).
**Bewusst NICHT** auf die übrigen ~15 kleineren `$_FILES`-Handler im Repo (Profilbilder,
EDA-Excel-Importe, Beitritts-Unterschriften) ausgeweitet -- dort bisher kein Fehlerbericht, und
eine Blanket-Änderung an allen Upload-Routen wäre ein unnötig großer Diff ohne bestätigten
Nutzen; bei einem ähnlichen Fehlerbild dort (Safari, "request body stream exhausted") dasselbe
Muster (`uploadRedirect()` statt `header('Location: ...')`) übertragen.
Reine Code-Änderung, kein Migrations-/Setup-Skript nötig -- mit dem nächsten
`git pull && docker compose up -d --build` aktiv.

> **Nachtrag (24.08.2026, per HAR-Analyse):** die WebKit-Redirect-Theorie oben ist real und der
> Fix bleibt sinnvoll, war aber NICHT die Ursache für Patricks konkreten Fall -- der Fehler trat
> auch in Chrome auf (reines WebKit-Problem hätte das nicht erklärt). Ein vom Browser
> exportiertes HAR (`chrome://net-export` bzw. DevTools-Network-Tab → Rechtsklick → "Save all as
> HAR") zeigte den eigentlichen Widerspruch: `Content-Length: 31830` angekündigt, aber nur
> `bodySize: 371` tatsächlich gesendet (exakt nur das multipart-Gerüst, null Bytes der PNG-Datei
> selbst) -- der Browser ist beim LESEN der Datei von der Festplatte gescheitert, noch bevor
> irgendein Netzwerk-Request überhaupt zum Tragen kam. Ursache: die Datei lag in einem
> iCloud-Drive-Ordner und war dort nur als Platzhalter vorhanden (Dateigröße korrekt bekannt,
> Bytes aber nicht lokal vorhanden) -- kein Bug in diesem Repo. **Merksatz:** bei einem
> Browser-Datei-Lese-Fehler beim Upload (nicht nur Safari) HAR-Export anfordern und
> `Content-Length` gegen `bodySize`/tatsächlich übertragene Bytes vergleichen -- eine massive
> Diskrepanz zeigt ein lokales Datei-Lese-Problem (Cloud-Sync-Platzhalter, Berechtigungen,
> Datei zwischenzeitlich verschoben/gelöscht), keinen Server-/Netzwerk-Fehler.

### Logo-Upload wirkt nie -- zwei fest eingecheckte Platzhalter-Dateien überschatten die PHP-Route (Vorfall 24.08.2026, ECHTE Ursache, gelöst)
Nachdem das iCloud-Problem oben behoben war (Sync eingeschaltet, Upload kam laut Server-seitigem
`md5sum`-Vergleich korrekt an -- `logo-dark.png` und `logo-light.png` waren jetzt zwei
tatsächlich unterschiedliche Dateien unter `/var/www/html/latex-templates/`), zeigte
`https://stromfueralle.at/logo-dark.png` weiterhin das helle Logo -- reproduzierbar auch per
`curl` direkt auf dem Server (kein Browser-Cache im Spiel). `md5sum` von `curl`-Download und der
tatsächlich hochgeladenen Datei stimmten NICHT überein -- der Hash entsprach exakt `logo-light.png`.

**Ursache:** `webapp/public/logo-dark.png` und `logo-light.png` waren als ECHTE, statische
Dateien im Git-Repo eingecheckt (Commit vom 17.08.2026, als Notlösung für ein anderes Problem:
"Header-Logo war nie in Git, ein voller Image-Rebuild hat es verloren" -- beide damals aus
`assets/images/logo.png` befüllt, also von Anfang an byte-identisch). `webapp/docker/nginx.conf`
liefert `*.png`-Anfragen aber bewusst per `try_files $uri /index.php?$query_string;` aus -- prüft
also ZUERST, ob eine echte Datei mit genau diesem Namen unter `public/` existiert, und liefert
diese direkt aus, OHNE jemals `index.php` (und damit die dynamische `/logo-:variant.png`-Route
mit ihrer `adminFilePath()`-Logik für Live-Uploads) zu erreichen. Die beiden 17.08.2026 fest
eingecheckten Dateien haben dieses gesamte dynamische System seither lautlos überschattet --
JEDER Logo-Upload über `/admin/templates` seit diesem Datum landete zwar korrekt unter
`/var/www/html/latex-templates/logo-*.png`, wurde aber NIE ausgeliefert, weil nginx nie so weit
kam. Der Docker-Kommentar in `nginx.conf` (Zeile 55) beschreibt genau diese beiden Pfade explizit
als "dynamische PHP-Routen, keine echten Dateien" -- der stille Widerspruch dazu blieb über einen
Monat unbemerkt, weil zuvor niemand ein tatsächlich abweichendes Dark-Mode-Logo hochgeladen hatte
(die mitgelieferte Standard-Fallback-Logik in `Dockerfile`, Zeilen 34-38, füllt `logo-light.png`
UND `logo-dark.png` ebenfalls beide aus derselben Quellgrafik -- ein frischer Install sieht daher
ohnehin für beide Varianten dasselbe Bild, ganz unabhängig von diesem Bug).

**Fix:** `git rm webapp/public/logo-dark.png webapp/public/logo-light.png` -- die beiden
statischen Platzhalter sind ersatzlos entfernt, `nginx.conf`s `try_files`-Fallback reicht Anfragen
an diese Pfade jetzt wie ursprünglich vorgesehen an `index.php` weiter, wo `adminFilePath()`
korrekt zuerst das Live-Upload-Volume (`/var/www/html/latex-templates/`), sonst die
`Dockerfile`-Standardgrafik prüft. Kein Datenverlust -- die Standard-Fallback-Kopien in
`latex-templates-default/` (Dockerfile, Zeile 37-38) bleiben unverändert bestehen, ein frischer
Install zeigt weiterhin sofort ein Logo. Reine Datei-Löschung, kein Migrations-/Setup-Skript
nötig -- mit dem nächsten `git pull && docker compose up -d --build` aktiv (WICHTIG: ein reines
`git pull` ohne `--build` reicht hier nicht, die beiden Dateien liegen bereits im Docker-Image
und werden erst durch einen echten Image-Rebuild entfernt).

**Diagnose-Weg, der zur eigentlichen Ursache führte** (für ein ähnliches "Upload wirkt nie"-Bild
in Zukunft): (1) `docker compose exec webapp sh -c 'ls -la .../logo-*.png; md5sum .../logo-*.png'`
bestätigte, dass die LIVE-Dateien im Upload-Volume tatsächlich unterschiedlich UND aktuell waren
-- der Upload selbst funktionierte also. (2) `curl -s -o /tmp/x.png ".../logo-dark.png" &&
md5sum /tmp/x.png` (direkt auf dem Server, kein Browser/kein Cache) lieferte trotzdem den Hash
der LIGHT-Datei -- das schloss Browser-Cache und alle client-seitigen Erklärungen endgültig aus
und bewies, dass der Server selbst (unabhängig vom PHP-Code) die falschen Bytes ausliefert.
(3) Erst danach der Blick auf die tatsächliche Dateiebene (`find webapp/public -iname "logo*"`)
zeigte die beiden fest eingecheckten Schattendateien. **Merksatz:** wenn `curl` direkt auf dem
Server schon die falsche Datei liefert, obwohl der PHP-Code korrekt aussieht, IMMER prüfen, ob
nginx den Request per `try_files`/`location`-Block schon VOR der PHP-Route an eine echte,
gleichnamige Datei im `public/`-Verzeichnis abbiegt.

### Logo auf portal.stromfueralle.at komplett unsichtbar (Vorfall 25.08.2026, Nebenwirkung des vorigen Fixes, gelöst)
Direkt nachdem die beiden Schattendateien oben entfernt wurden (Fix für "Logo-Upload wirkt nie"):
`stromfueralle.at` zeigte das Logo jetzt korrekt, aber auf `portal.stromfueralle.at` (Login-Seite
UND eingeloggter Backoffice-Bereich) fehlte es komplett -- keine falsche Grafik, einfach gar
keine. Per HAR-Export (DevTools → Network-Tab → "Save all as HAR") bestätigt: der Bild-Request
`https://portal.stromfueralle.at/logo-light.png?v=...` bekam **302 Found** mit
`Location: https://stromfueralle.at/logo-light.png?v=...` zurück -- eine domainübergreifende
Weiterleitung. Die eigene CSP (`img-src 'self'`, siehe `webapp/docker/nginx.conf`) erlaubt
Bilder aber nur vom selben Origin -- der Browser verweigert es, einer Bild-Weiterleitung auf
eine ANDERE Domain zu folgen, das `<img>` bleibt dadurch leer, ganz ohne sichtbaren Fehler.

**Ursache:** eine bereits bestehende Domain-Trennungs-Logik ganz am Anfang von `index.php`
(noch vor `new Router()`): alles außer `/portal/*` und `/admin/*` wird von
`portal.stromfueralle.at` auf die Hauptdomain umgeleitet (bewusst so gedacht, damit die
Login-/Backoffice-Subdomain nicht versehentlich Marketing-Seiten mit anzeigt). `/logo-light.png`
fällt nicht unter `/portal`/`/admin`, wurde also mit umgeleitet. **Vorher nie aufgefallen, weil
diese Logik nie erreicht wurde:** solange die beiden statischen Schattendateien (siehe oben)
noch existierten, fing nginx den `/logo-*.png`-Request bereits auf Dateisystem-Ebene ab und
lieferte ihn direkt aus -- die Anfrage kam bei `index.php` (und damit bei dieser
Domain-Trennungs-Logik) nie an. Das Entfernen der Schattendateien hat diesen bereits vorher
bestehenden, aber bis dahin folgenlosen Bug erst sichtbar gemacht.

**Fix:** neue Ausnahme `$isSharedAsset` in `webapp/public/index.php` (direkt bei der
Domain-Trennung) schließt `/logo-light.png` und `/logo-dark.png` explizit von der
Portal→Hauptdomain-Weiterleitung aus -- diese beiden Pfade werden jetzt auf JEDER Domain lokal
beantwortet, kein Redirect mehr nötig, da es sich um echte geteilte Assets handelt (von
`base.php` UND `portal.php` eingebunden, siehe `logoAssetUrl()`). `/infoblatt.pdf` und
`/hero-banner-image` bewusst NICHT in die Ausnahme aufgenommen -- die sind ausschließlich in
`home.php`/`legal_beitreten.php` (reine Marketing-Seiten über `base.php`) verlinkt, werden also
nie von der Portal-Subdomain aus angefragt und wären dort ohnehin schon durch dieselbe
Domain-Trennung für die umgebende SEITE selbst nie erreichbar. Reine Code-Änderung, kein
Migrations-/Setup-Skript nötig -- mit dem nächsten `git pull && docker compose up -d --build`
aktiv.

### SSL-Zertifikat fehlt/ungültig auf stromfueralle.at
Diagnose auf dem nginx-Proxy-Host (10.0.0.144):
```bash
sudo certbot certificates                              # Alle Lineages + SAN-Listen prüfen —
                                                         # auf Duplikate wie stromfueralle.at-0001 achten!
ls -la /etc/letsencrypt/live/stromfueralle.at/          # Dateien noch vorhanden?
sudo nginx -t                                           # Config-Syntaxfehler?
sudo journalctl -u certbot.timer --since "-2d"          # Auto-Renewal fehlgeschlagen?
sudo tail -50 /var/log/nginx/error.log
```
Häufigste Ursachen:
