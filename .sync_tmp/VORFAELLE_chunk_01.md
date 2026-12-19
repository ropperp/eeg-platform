```bash
docker ps | grep traefik
docker compose up -d traefik
```

### www-Subdomain hinzufügen (z.B. www.stromfueralle.at)
Traefik-Seite (10.0.0.250, dieses Repo) ist bereits so konfiguriert, dass der
webapp-Router sowohl `stromfueralle.at` als auch `www.stromfueralle.at` matcht
(`docker compose up -d --build` nach `git pull` reicht hier).

Die SSL-Terminierung passiert aber auf dem **separaten nginx-Proxy-Host (10.0.0.144)**,
der nicht Teil dieses Repos ist. **Nicht** `sudo certbot --nginx --expand -d ... -d www...`
direkt verwenden — der nginx-Plugin-Modus schreibt dabei automatisch in die vhost-Datei und
hat in der Praxis den bestehenden `server_name`-Block zerlegt/dupliziert, wodurch parallel
mehrere Zertifikats-Lineages (`stromfueralle.at`, `stromfueralle.at-0001`,
`www.stromfueralle.at`) entstanden sind und die Hauptdomain ihr Zertifikat verlor. Stattdessen:
```bash
# 1. Zertifikat erweitern OHNE dass certbot die nginx-Config anfasst (certonly!)
sudo certbot certonly --nginx \
  --cert-name stromfueralle.at --expand \
  -d stromfueralle.at -d www.stromfueralle.at -d traefik.stromfueralle.at

# 2. vhost-Datei sichern und explizit selbst schreiben (nicht certbot überlassen)
sudo cp /etc/nginx/sites-available/70_stromfueralle.conf \
        /etc/nginx/sites-available/70_stromfueralle.conf.bak-$(date +%s)
sudo nano /etc/nginx/sites-available/70_stromfueralle.conf
#   server_name stromfueralle.at www.stromfueralle.at;   (in beiden server{}-Blöcken)
#   ssl_certificate/-_key bleiben auf .../live/stromfueralle.at/... (unverändert)

# 3. Testen, laden, verifizieren — ERST DANACH ggf. übrige Zertifikate löschen
sudo nginx -t && sudo systemctl reload nginx
sudo certbot certificates | grep -A6 "Certificate Name: stromfueralle.at$"
curl -vI https://stromfueralle.at 2>&1 | grep -i subject
curl -vI https://www.stromfueralle.at 2>&1 | grep -i subject
```
`--cert-name stromfueralle.at --expand` stellt sicher, dass genau die bestehende Lineage unter
`/etc/letsencrypt/live/stromfueralle.at/` erweitert wird (Pfad in der vhost-Config bleibt gültig)
statt eine neue `-0001`-Lineage anzulegen.

### portal-Subdomain für den Login freischalten (erledigt -- Setup-Referenz, ursprünglich 2026-07-15)
Ziel: Der "Anmelden"-Button auf der Hauptseite verlinkt jetzt auf
`https://portal.stromfueralle.at/portal/login` (App-seitig bereits umgesetzt). Traefik
(10.0.0.250, dieses Repo) hat für `portal.stromfueralle.at` schon einen Router auf dieselbe
webapp — Code-seitig ist also nichts weiter zu tun. Es fehlt aber noch, genau wie bei
`www` oben, die SSL-Terminierung auf dem **nginx-Proxy-Host (10.0.0.144)**:
```bash
# 1. Zertifikat um die portal-Subdomain erweitern (certonly, NICHT --nginx-Plugin-Modus
#    die vhost-Datei anfassen lassen -- siehe Warnung bei "www-Subdomain hinzufügen" oben)
sudo certbot certonly --nginx \
  --cert-name stromfueralle.at --expand \
  -d stromfueralle.at -d www.stromfueralle.at -d traefik.stromfueralle.at -d portal.stromfueralle.at

# 2. vhost-Datei sichern und explizit selbst um einen server{}-Block für portal erweitern
sudo cp /etc/nginx/sites-available/70_stromfueralle.conf \
        /etc/nginx/sites-available/70_stromfueralle.conf.bak-$(date +%s)
sudo nano /etc/nginx/sites-available/70_stromfueralle.conf
#   Am Dateiende die beiden folgenden server{}-Blöcke einfügen (gleiches Zertifikat wie
#   der Hauptblock, .../live/stromfueralle.at/... bleibt unverändert):
#
#   server {
#       listen 443 ssl;
#       server_name portal.stromfueralle.at;
#       ssl_certificate     /etc/letsencrypt/live/stromfueralle.at/fullchain.pem;
#       ssl_certificate_key /etc/letsencrypt/live/stromfueralle.at/privkey.pem;
#       include             /etc/letsencrypt/options-ssl-nginx.conf;
#       ssl_dhparam         /etc/letsencrypt/ssl-dhparams.pem;
#       client_max_body_size 20M;
#       location / {
#           proxy_pass         http://10.0.0.250;
#           proxy_set_header   Host              $host;
#           proxy_set_header   X-Real-IP         $remote_addr;
#           proxy_set_header   X-Forwarded-For   $proxy_add_x_forwarded_for;
#           proxy_set_header   X-Forwarded-Proto https;
#       }
#   }
#   server {
#       listen 80;
#       server_name portal.stromfueralle.at;
#       return 301 https://$host$request_uri;
#   }

# 3. Testen, laden, verifizieren
sudo nginx -t && sudo systemctl reload nginx
curl -vI https://portal.stromfueralle.at/portal/login 2>&1 | grep -i subject
```
Vorher zeigt der Anmelden-Button testweise nur relativ auf `/portal/login`, solange man sich
bereits auf `portal.stromfueralle.at` befindet (schützt vor einer Redirect-Schleife, falls die
Subdomain noch nicht erreichbar ist) — sobald DNS + SSL stehen, greift der absolute Link.

> Wichtig unabhängig von nginx: seit dem Session-Cookie-Fix (siehe "Update"-Abschnitt,
> `.stromfueralle.at`-weite Cookie-Domain) muss auch der Webapp-Container mit dem aktuellen
> Code laufen (`git pull && docker compose up -d --build`), sonst wird eine auf einer Domain
> begonnene Session auf der anderen weiterhin nicht erkannt (wirkt wie "sofort ausgeloggt"
> bzw. Admin-Bereich bleibt scheinbar auf der Hauptdomain hängen).

### Datei-/Profilbild-Upload: 500 im Browser, aber webapp-Access-Log zeigt nur 200/302
Stand 16.07.2026, reproduzierbar bei **jedem** Datei- und Profilbild-Upload, in jedem Browser
(nicht nur groß oder gelegentlich). `docker compose logs webapp` (= nginx-**Access**-Log im
Container) zeigt für den fehlschlagenden Request gar nichts oder nur unbeteiligte GETs — der
Request scheitert also, bevor er im Access-Log landet. Zwei Sackgassen auf dem Weg zur Ursache,
damit sie nicht nochmal verfolgt werden:
- `docker compose logs traefik` ist normalerweise leer, weil Traefik ohne `--accesslog=true`
  (nicht gesetzt in `docker-compose.yml`) grundsätzlich keine einzelnen Requests loggt, nur
  eigene Fehler ab Level ERROR. Kein Hinweis auf einen Traefik-Fehler.
- Fehlendes `proxy_http_version 1.1;` in der nginx-Proxy-Config auf 10.0.0.144 sah zunächst
  nach der Ursache aus (Connection-reset-Meldungen dort), war aber nicht die eigentliche
  Ursache -- dieser Fix ist trotzdem sinnvoll (verhindert HTTP/1.0-Verbindungen zum Backend)
  und bleibt gesetzt, hat das Problem hier aber nicht behoben.

**Tatsächliche Ursache**, sichtbar erst im nginx-**Fehler**-Log INNERHALB des webapp-Containers
(nicht `docker compose logs`, das ist nur der Access-Log-Teil von stdout!):
```bash
docker compose exec webapp cat /var/log/nginx/error.log
```
zeigt:
```
[crit] open() "/var/lib/nginx/tmp/client_body/0000000001" failed (13: Permission denied),
request: "POST /portal/profile/photo HTTP/1.1", host: "portal.stromfueralle.at"
```
`webapp/docker/nginx.conf` setzt `user www-data;` (passend zum PHP-FPM-User), aber das
Alpine-nginx-Paket (`apk add nginx` im Dockerfile) legt `/var/lib/nginx` SAMT `tmp/*` (u.a.
`client_body` -- Zwischenspeicher für POST-Bodies, die den kleinen In-Memory-Puffer von nginx
übersteigen) beim Install mit dem eigenen `nginx`-System-User und Modus 750 an, NICHT
`www-data`. Kleine Requests ohne Datei-Anhang (Login, Formularfelder) bleiben unter dem
Puffer-Limit und brauchen dieses Verzeichnis nie, weshalb der Bug nur bei Uploads auffällt.
nginx scheitert dabei NOCH VOR PHP-FPM und liefert sein eigenes Standard-500 aus, weshalb weder
die App-eigene Fehlerseite noch ein Log-Eintrag im Access-Log auftaucht.

> **Erster Fix-Versuch war unvollständig:** Nur `chown -R www-data:www-data /var/lib/nginx/tmp`
> zu setzen behebt das Problem NICHT zuverlässig. Linux verlangt Ausführungsrecht auf JEDES
> Verzeichnis im Pfad, nicht nur auf das Ziel -- `/var/lib/nginx` selbst (der Elternordner von
> `tmp`) blieb dabei weiterhin `nginx:nginx` mit Modus 750 (keinerlei Rechte für "andere"),
> wodurch `www-data` gar nicht erst hineinkonnte, ganz gleich wie `tmp/` selbst berechtigt war.
> Das erklärt auch das trügerische Verhalten: manche Uploads (deren Body zufällig unter dem
> nginx-Puffer bleibt und `client_body/` nie braucht) funktionierten, andere (die den Puffer
> überschreiten) scheiterten weiterhin mit demselben Permission-denied-Fehler -- unabhängig von
> der tatsächlichen Dateigröße, rein zufällig je nach komprimierter Body-Größe.

**Fix:** in `webapp/Dockerfile` direkt nach dem Storage-Chown ergänzt (bereits im Repo, ab
Commit dieser Doku-Aktualisierung) -- chownt den kompletten Elternordner, nicht nur `tmp`:
```dockerfile
RUN chown -R www-data:www-data /var/lib/nginx
```
Wirkt erst nach einem echten Image-Rebuild (Berechtigungen werden beim `docker build` gesetzt,
nicht zur Laufzeit):
```bash
cd /opt/eeg-platform
git pull origin main
docker compose up -d --build
```
