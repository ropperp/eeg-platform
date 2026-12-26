# Changelog

Alle nennenswerten Änderungen an der EEG-Plattform, versioniert nach
[Semantic Versioning](https://semver.org/lang/de/): **MAJOR.MINOR.PATCH**.

- **PATCH** (z. B. 0.9.0 → 0.9.1): Bugfix, keine neuen Funktionen.
- **MINOR** (z. B. 0.9.0 → 0.10.0): neue, rückwärtskompatible Funktion.
- **MAJOR** (z. B. 0.x → 1.0.0): großer Umbau bzw. der erste echte Produktivstart.

`0.x`-Versionen = vor dem echten Produktivstart (noch in Entwicklung/Test). Die Version `1.0.0`
markiert den ersten produktiven Echtbetrieb.

Jeder Eintrag entspricht einem Git-**Tag** (`vX.Y.Z`). So lässt sich jederzeit ein bestimmter,
getesteter Stand deployen oder dorthin zurückrollen (siehe „Bestimmte Version deployen" in
`SETUP.md`/`README.md`).

---

## [Unreleased]

Änderungen, die noch keinem Versions-Tag zugeordnet sind, sammeln sich hier.

### Neu
- Online-Beitritt: Felder **Firma** und **UID-Nummer**. Mit UID-Nummer erscheint ein Hinweis, dass Firmenkonten
  nicht per Lastschrift gehen; IBAN und SEPA-Mandat bleiben trotzdem Pflicht.
- **„Firma geprüft“** (Neuanmeldung und Mitglied bearbeiten): erst nach der händischen UID-Prüfung zahlt das
  Mitglied per Überweisung auf Rechnung, fällt aus Sammellastschrift und SEPA-Vorabinfo, die Rechnung zeigt die
  Überweisungsbitte, der Bezugsvertrag den Überweisungs-Absatz, die Rechnungsliste den Knopf
  „bezahlt (Überweisung)“. Bis dahin gilt das unterschriebene Mandat wie bei allen.

### Behoben
- Doppeltes Absenden: POST-Formulare gehen nur einmal raus (Sperre in `ui-actions.js`), ein doppelt
  abgeschickter Beitrittsantrag (gleiche E-Mail, 10 Minuten) wird nicht zweimal angelegt.
- Beitritt: E-Mail-Format wird am Server geprüft, Eingaben sind am Server auf 200 Zeichen begrenzt.
- Passwörter nur aus Leerzeichen werden abgelehnt (`passwordPolicyError()`).
- Emoji in Namen erzeugen keine LaTeX-Fehler mehr im PDF (`texEscape()` lässt sie weg).

## [0.12.0] – 2026-12-21

### ESP und Stabilität (20./21.12.2026)
- ESP-Firmware 1.4.0: Messwerte alle 5 s lesen, gebündelt alle 30 s senden (Puffer bei Verbindungsabbruch); Selbstheilung gegen Hänger (Loop-Watchdog, Setup-Portal-Neuversuch, Neustart ohne MQTT, täglicher Neustart). mqtt-subscriber nimmt Einzel- und Bündelformat an. **Erst Plattform aktualisieren, dann Firmware-Release.**
- mosquitto loggt ins rotierte Docker-Log statt in eine nie rotierte Datei.
- Täglicher 03:00-Neustart des Pi abgeschaltet; Vorfall Netz-Aussetzer in `docs/VORFAELLE.md`.
- mqtt-subscriber speichert WLAN-Passwörter ohne `APP_SECRET` nicht und loggt keine Roh-Nachrichten mehr.

### Fünftes Design „Sand“ (19.12.2026)
- Neues auswählbares Design „Sand“ (Platform-Admin → Einstellungen → Design): Sandton, Logo-Grün `#19c37d` für Aktionen,
  Blau für das Netz, Orange für die Sonne; flach, ohne Verläufe, Zahlen mit gleich breiten Ziffern. `assets/css/sand.css`.
- Energiefluss-Farben kommen aus CSS-Variablen (`--flow-*`), damit jedes Design sie setzen kann; bestehende Designs
  unverändert. Zwei feste Farben auf der Startseite (Pilotprojekt) ebenfalls auf Variablen umgestellt.
- Sand: Backoffice heller (Seite `#f8f6f2`, weiße Datenkarten), öffentliche Seiten Sand; Diagramme Blau = Netz,
  Orange = Sonne (`--chart-*`, auch Verbrauch/Einspeisung im Mitgliederbereich). Hero mit dem bestehenden Banner als
  `<picture>` (Handy 4:5, Desktop 16:9), Überschrift links, dünne animierte Energiefluss-Linie (aus bei reduzierter Bewegung).
- Startseite: Abschnitt „So funktioniert's“ und drei Bildbereiche mit Platzhaltern unter `public/images/` (alle Designs).
- Logo: Standard-Logos jetzt mit transparentem Grund, eigene helle Variante für den Dunkelmodus (`logo-dark.png`).
- nginx: `.webp`/`.avif` werden wie andere statische Dateien gecacht.
- Design-Regeln in `docs/DESIGN.md`. **Migration nötig:** `database/migrate_20261219.sql` (siehe Betriebshandbuch).

### Online-Beitrittserklärung wieder einseitig (15.12.2026)
- Durch den längeren Kurztext der AGB-Zustimmung in v3 rutschte nur die grüne Fußzeile der Online-Beitrittserklärung
  (PDF) auf eine zweite Seite. Zustimmungen jetzt in 7,6 pt mit engeren Abständen, SEPA-Kasten und Abschnittsabstände
  kompakter; es bleibt ca. 1 cm Reserve. Die PDF wird bei jedem Aufruf neu erzeugt, also gilt das auch für bereits
  eingereichte Anträge. **Auf dem Server:** liegt `beitrittserklaerung_formular.tex` in `/opt/eeg/latex-templates/`, gewinnt
  diese Datei gegen die neue (siehe CLAUDE.md, LaTeX-Vorlagen) -- löschen und `latex-service` neu bauen.

### P1-Schlüssel nicht mehr per Vollmacht – Zustimmungen v3 (12.12.2026)
- Kärnten Netz bestätigt: eine gesammelte P1-Freischaltung durch die EEG mit Vollmacht ist nicht mehr möglich. Jedes
  Mitglied beantragt die Freischaltung selbst im Kundenportal des Netzbetreibers und gibt den zählerspezifischen
  Schlüssel an die EEG weiter; auf Wunsch hilft der Vorstand.
- Neue Zustimmungsfassung **v3** (Stand 12.12.2026, aktuell für neue Beitritte): die Vollmacht enthält keinen P1-/Schlüssel-
  Punkt mehr; die Zustimmung zur Ausleseeinheit (AGB § 7) nennt, dass das Mitglied die Freischaltung selbst beantragt und den
  Schlüssel übermittelt. Alle übrigen Zustimmungen wortgleich wie v2. v2, v1-online, v1-offline und v2-ohne-ae bleiben
  unverändert (Archiv `/<rc>/zustimmungen`); Bestandsmitglieder behalten ihre Fassung, keine Migration.
- AGB § 7 Abs. 2 und Datenschutzerklärung (Schlüssel der Kundenschnittstelle, Netzbetreiber) angepasst, Stand je
  12.12.2026. Gilt für die Standardfassungen im Code; hat die EEG unter `/portal/dokumente` eine eigene Fassung
  gespeichert, bleibt diese maßgeblich und muss dort angepasst werden.
- Entfernt: Export „Sammelliste P1-Freischaltung (CSV)“ (Knopf in der Mitgliederliste, Route `/portal/p1-sammelliste.csv`).
  Schlüssel-Eingabe und -Speicherung im Portal bleiben.

### Viertes Design „Modern“ und Schalter für den Hero-Banner (11.12.2026)
- Neues Design **Modern** (Admin → Einstellungen → Design): tiefgrüne Seitenleiste, weiße Flächen mit feinen Linien,
  kräftige enge Überschriften in der Systemschrift, Sonnengelb als einziger Akzent (aktiver Menüpunkt, Hauptknopf auf
  der Startseite, Reiter-Unterstrich), flache Häuser-Illustration. Bewusst ohne Glas, Verläufe und Leuchten. Hell und
  dunkel. Technik: `assets/css/modern.css`, nur bei aktivem Design geladen. Anmeldeseite = Aufbau von „Klassisch“.
- Neuer Schalter **Hero-Banner auf der Startseite** (`platform_settings.hero_banner`, Standard an, gilt für alle vier
  Designs): an = Foto der Energiegemeinschaft (sonst mitgelieferte Landschaft) hinter dem Kopfbereich, auch bei
  „Schlicht“ wieder; aus = ruhiger Kopfbereich je Design (Klassisch: helle Fläche, Neuer Look: Glasfläche, Schlicht:
  Strichzeichnung, Modern: tiefgrüne Fläche mit Illustration). App-API: `hero_banner` in
  `POST /api/v1/admin/settings/design` und `GET /api/v1/admin/settings`.
- **Migration nötig:** `database/migrate_20261211.sql` (Wert `modern` erlaubt, Spalte `hero_banner`).

### Design „Schlicht“ jetzt für die ganze Plattform (11.12.2026)
- Das Design „Schlicht“ (bisher nur Anmeldeseiten) gilt jetzt auch für die öffentliche Website und für Portal und
  Verwaltung (Obmann, Mitglied, Platform-Admin): Papierton, flache Flächen mit 1-px-Linien, Serifenüberschriften,
  Logo-Grün, Seitenleiste mit grünem Balken beim aktiven Eintrag, Startseiten-Kopf mit Strichzeichnung. Hell und
  dunkel. Technik: `assets/css/schlicht.css` (überschreibt nur Farbvariablen und einzelne Bauteile aus `app.css`),
  wird in `layouts/base.php` und `layouts/portal.php` nur bei aktivem Design geladen. Keine neue Migration; Umschalten
  unter Admin → Einstellungen → Design, „Klassisch“ und „Neuer Look“ bleiben unverändert.

### Keycloak-Anmeldeseite im Design „Schlicht“ (11.12.2026)
- Die Anmeldeseite `auth.<DOMAIN>` (Keycloak-Theme `stromfueralle`) war noch im blauen Glas-Look. Jetzt schlichte
  Optik wie das Portal: Papierton, schmale Spalte mittig auf der Seite ohne Karte, Serifenüberschrift, Knopf in
  Logo-Grün, hell/dunkel nach Systemeinstellung; Titel „Anmelden“ statt „Willkommen zurück“. Keycloaks blauer
  Streifen über dem Titel und blaue Akzente im Dunkelmodus entfallen. Alle Knöpfe (Anmelden, Passkey, Google)
  haben die volle Spaltenbreite mit mittigem Text.
- **Hell/Dunkel-Umschalter** (Mond/Sonne oben rechts, `js/sfa-theme.js`): Standard ist **hell** (beiger Papierton),
  auch wenn das Gerät auf dunkel steht; die Auswahl wird im Browser gemerkt (gilt nur für `auth.<DOMAIN>`, getrennt
  vom Portal). Keycloaks eigene Dunkel-Umschaltung ist dafür abgeschaltet (`darkMode=false`).
- **Passwortzeile:** Feld und Augen-Knopf bilden einen gemeinsamen Rahmen im Stil der anderen Felder.
- Nur Theme-Dateien (`keycloak/themes/stromfueralle/login/`), keine Realm-Änderung. Nach dem Update den
  Keycloak-Container neu bauen (`docker compose up -d --build keycloak`).

### Drittes Design „Schlicht“: Anmeldeseiten ohne KI-Optik (10.12.2026)
- **Anlass:** Der Glas-Login wirkt „nach KI“ (Fabian). Typische Merkmale: Glas-Karte, Verläufe, Leuchten,
  Icons in den Feldern, alles mittig. Als Gegenentwurf gibt es jetzt ein drittes Design **Schlicht**
  (Admin → Einstellungen → Design).
- **Look:** Papierton statt Blauverlauf, Formular direkt auf der Seite (keine Karte), linksbündig, Serifen-
  überschrift (Systemschrift, kein Webfont), deutliche Feldrahmen ohne Icons, Knopf in Logo-Grün, daneben eine
  Strichzeichnung (Häuser mit gemeinsamer Leitung). Hell/Dunkel automatisch (Systemeinstellung bzw. Umschalter).
  „Noch keinen Zugang?“ ist ein sachlicher Absatz mit Link zur Beitrittserklärung statt einer Dreh-Karte.
- **Umfang:** Login, Passwort vergessen, neues Passwort, 2FA-Bestätigung, auch mit Passkey-Knopf. Portal und
  Website bleiben wie im klassischen Design. Neu: `layouts/auth_schlicht.php`, `pages/login_schlicht.php`,
  `assets/css/login-schlicht.css`, `migrate_20261210.sql` (Erweiterung der Design-Auswahl), App-API
  `portal_design` akzeptiert `schlicht`.

## [0.11.1] – 2026-11-22

### Statuten-Generator: Deckblatt und Inhaltsverzeichnis
- Statuten-PDF beginnt mit einem Deckblatt („STATUTEN des Vereins“, Typ und Name getrennt, Rechtsgrundlage
  „Lokale/Regionale Erneuerbare-Energie-Gemeinschaft gemäß § 79 EAG und §§ 66 ff ElWG“, Lokal-/Regional-ID mit
  Netzebene im Klartext, Netzbetreiber), danach Inhaltsverzeichnis. Entwurfs-Kopfzeile bleibt auch auf dem Deckblatt.
- Test: Vorlage enthält keinen Verweis mehr auf das ElWOG 2010.

## [0.11.0] – 2026-11-21

### Statuten-Generator (nicht öffentlich, Einladungslink)
- Admin → **Statuten-Einladungen** (`/admin/statuten-einladungen`, nur Platform-Admin): Einladung mit Bezeichnung,
  Gültigkeit (Standard 30 Tage) und optionaler Vorbelegung (Nahebereich, Netzbetreiber, Bundesland) anlegen. Der
  Link wird nur einmal angezeigt (in der DB nur SHA-256 des 256-Bit-Tokens), „Neuen Link erzeugen“, Widerrufen,
  Fassungen ansehen, Entwurf bearbeiten, neue Fassung erzeugen, Freigeben (PDF ohne Entwurfs-Kopfzeile).
- `/statuten/{token}` ohne Login: Fragebogen A–F mit Zwischenspeichern und serverseitigen Prüfregeln (VerG,
  ElWG, UStG). Neu gegenüber der Spezifikation: **erwarteter Jahresumsatz** und Umsatzsteuer-Wahl
  (Kleinunternehmergrenze 55.000 €, Regelbesteuerung mit U12 und 5 Jahren Bindung), Hinweise zu § 22 VerG
  (Jahresabschluss ab 1 Mio €, Abschlussprüfer ab 3 Mio €). Nach „Statuten erzeugen“ ist der Link 90 Tage nur Download.
- PDFs über den latex-service: `statuten.tex` (§§ 1–18, Querverweise nur per `\label`/`\ref`,
  „Erneuerbare-Energie-Gemeinschaft gemäß § 79 EAG und §§ 66 ff ElWG“), `statuten_anzeige.tex` (Checkliste
  Vereinsanzeige, Finanzamt, Umsatzsteuer), Protokollvorlage der Gründungsversammlung über `protokoll.tex`.
- Rate-Limit je IP für die Links, `noindex`, kein Caching. Löschkonzept: Cron `scripts/statute_cleanup.php` (12 Monate).
- Migration `database/migrate_20261121d.sql`, ADR 0008, `docs/STATUTEN_GENERATOR.md`, `docs/DSGVO.md`.
- Tests: Prüfregeln und Token-Zustände (Unit), Zugriff mit/ohne/falschem Token und Löschkonzept (Integration),
  Admin-Ablauf und Interessenten-Link (E2E).

## [0.10.0] – 2026-11-21
Umfasst alle Änderungen seit 0.9.1 (die älteren Einträge stehen darunter) und die Umstellung auf das ElWG.

### ElWG-Rechtstexte und Lieferantenpflichten nach § 69 (21.11.2026)
- Texte: „nicht auf Gewinn ausgerichteter Verein“ statt „gemeinnützig“ (Website, llms.txt, schema.org). Statuten
  unverändert, nur Hinweis auf die §§ 65 ff ElWG darüber. Impressum und Verträge verweisen auf das ElWG
  (§ 66, § 70 Abs 6 Z 4 Regionalbereich, § 71). AGB: Haftung gegenüber Verbrauchern nach § 6 Abs 1 Z 9 KSchG.
- Verträge: neue Vorlagen mit ElWG-Verweisen. Unterschriebene Verträge bleiben in der eingefrorenen Altfassung
  (`*_elwog2010.tex`, `members.contract_*_template`), neue Unterschriften halten die aktuelle Fassung fest.
- Datenschutz: Hosting-Anbieter aus der Konfiguration (kein Anbieter = „eigener Server in Österreich“), Speicherdauern je
  Kategorie (Abrechnung 7 Jahre, Echtzeitwerte 400 Tage). stromfueralle.at läuft nicht über Cloudflare (geprüft).
- Impressum: Anschrift und Rechtsform aus Admin → Einstellungen; Dashboard-Hinweis „Impressum unvollständig“.
- Marketing: Netzgebühr-Ersparnis und Stand der Netztarife konfigurierbar (Fußnote), nichts mehr fest im Text.
- Neu (optional, pro Gemeinschaft, Standard aus): Lieferantenpflichten § 69 ElWG: Lieferbedingungen und Informationsblatt
  (`/rc…/alb`, `/rc…/infoblatt`), Bestätigung des Informationsblatts beim Online-Beitritt mit Nachweis, Rechnungsintervall
  je Mitglied, Rechnung mit abgesetzten Energiewerten und Vertragspartner, Mitteilung über Änderungen (mind. 1 Monat Vorlauf).
- Rechnungsintervall je Mitglied: vierteljährlich oder jährlich (`migrate_20261121c.sql`). Neues Skript `scripts/dateien_inventar.sh` (Dateiliste mit Datum und Prüfsumme).
- Migration: `database/migrate_20261121b.sql` (vor dem Update einspielen). Schritte: `docs/BETRIEBSHANDBUCH.md`.

### Fix: Passkeys in Safari, Abmelden in der Steuerzentrale, Kachel-Kontrast (19.11.2026)
- Steuerzentrale: „Abmelden“ kam nie bei Keycloak an. Die CSP `form-action 'self'` ließ den Browser die Weiterleitung des
  Formulars zu `auth.` still blockieren; die Keycloak-Sitzung blieb, und die Konsole meldete sofort wieder an. Jetzt ist
  die Keycloak-Adresse als Formularziel erlaubt.
- Passkey-Knöpfe (Steuerzentrale, Portal-Login, Profil) holen die Challenge schon beim Laden: Safari startet
  die Abfrage nur direkt aus dem Klick, nach einer Server-Anfrage verwarf es den Aufruf manchmal still.
- Steuerzentrale: Abmelden nach Passkey-Anmeldung meldete über die Keycloak-Sitzung sofort wieder an; jetzt Login-Seite.
- Steuerzentrale: Formulare aus einem veralteten Tab (Sitzung abgelaufen oder im Portal abgemeldet) zeigten `{"error":"Nicht angemeldet"}`; jetzt Login-Seite mit Hinweis, die Aktion wird nicht ausgeführt.
- Admin-Dashboard: Kachel „Steuerzentrale“ im Glas-Design (hell) wieder lesbar, Text an die neue Anmeldung angepasst.

### Anmeldedienst Keycloak, Schritt 4: Steuerzentrale über Keycloak (19.11.2026)
- `admin.<DOMAIN>` meldet über Keycloak an: wer im Portal angemeldet ist, ist ohne Eingabe drin (nur `platform_admin`).
- Abmelden in Portal oder Steuerzentrale meldet überall ab (Backchannel, Sperrliste in `/data/revoked.json`).
- Passkey bleibt Notzugang (`/?passkey=1`, automatisch bei Keycloak-Ausfall). Ohne `KC_KONSOLE_CLIENT_SECRET` wie bisher.
- E2E Keycloak jetzt 49 Prüfungen (SSO Portal → Konsole und zurück, keine Rolle → kein Zugang, Abmelden beidseitig).

### Anmeldedienst Keycloak, Schritt 2: Portal-Anmeldung über Keycloak (19.11.2026)
- Schalter `AUTH_PROVIDER` (`keycloak-test` nur über `/portal/login?keycloak=1`, `keycloak` für alle).
  Anmeldung mit OIDC/PKCE, Login-Seite im Glas-Design (Theme `stromfueralle`), Abmelden überall inkl.
  Backchannel, Rückfall auf die bisherige Anmeldung, wenn Keycloak ausfällt.
- Automatischer Abgleich Portal -> Keycloak über Trigger und Warteschlange (`migrate_20261121.sql`,
  `KeycloakSync`, Cron `bin/keycloak_sync.php`): Passwort, E-Mail, Sperre, 2FA, Neuanlage, Löschen, Admin-Rolle.
- Profil: Karte „Anmeldung“ mit Google verknüpfen/lösen und Passkeys für die Anmeldung.
- `scripts/keycloak_realm_update.sh` bringt den bestehenden Realm auf diesen Stand; Keycloak-Kontoseite aus.
- Tests: `tests/keycloak_jwt_test.php`, E2E `tests/e2e/keycloak_run.sh` jetzt 41 Prüfungen (Browser-Ablauf,
  Abgleich, Backchannel, Testmodus, Ausfall).

### Anmeldedienst Keycloak, Schritt 1: Dienst und Übernahme der Konten (18.11.2026)
- Neuer Container `keycloak` (`auth.<DOMAIN>`, Compose-Profil `keycloak`, eigene Datenbank), Realm als Datei
  mit Clients für Portal, App und Steuerzentrale, Google-Login (standardmäßig aus), Brute-Force-Schutz.
- **Stille Übernahme der Passwörter:** Argon2id direkt, bcrypt über die eigene Erweiterung `bcrypt-legacy`
  (BouncyCastle aus Keycloak, keine Fremdbibliothek); beim ersten Login stellt Keycloak auf Argon2 um.
  2FA (TOTP) wird übernommen. `webapp/bin/keycloak_import_users.php`, `scripts/keycloak_setup.sh`.
- Öffentlich nur Plattform-Realm und Login-Dateien, Admin-Konsole nur per SSH-Tunnel.
- Für Mitglieder ändert sich noch nichts. ADR 0007 ersetzt ADR 0004. E2E-Test gegen echtes Keycloak in der CI.

### Fix: Passkey-Button im Portal-Login (17.11.2026)
- „Mit Passkey anmelden“ fehlte im Glas-Login: `passkey.js` wurde wegen eines PHP-Tags in einem Nowdoc nie
  geladen (Fehler aus #296). Behoben; neuer statischer Test und E2E-Check, E2E läuft im Glas-Design.

### Sichtbarkeit bei Suchmaschinen und KI (17.11.2026)
Umsetzung der Befunde eines externen Sichtbarkeits-Checks (SEO 90, GEO 73, AEO 11):
- **Eigene Seiten pro Funktion:** `/funktionen` mit Abrechnung, Mitgliederverwaltung, Echtzeit-Daten, Umstieg;
  Seite der Pilot-EEG `/energiegemeinschaft-feldkirchen`; jeweils eigener Titel, Beschreibung, Brotkrümel.
- **FAQ** (`/faq`, 11 Fragen inkl. Kosten auf Anfrage, Umstieg, Echtzeit in Kärnten, Beitritt), als FAQPage ausgezeichnet.
- **Startseite:** echte Mitglieder- und Zählpunktzahl serverseitig im HTML (KI-Crawler lasen „0“), Live-Werte vor dem
  Nachladen „–“ statt 0; Beschreibung auf 150 Zeichen; durchgehend „Sie“; neue Abschnitte Umstieg, Mitgestalten, FAQ.
- **schema.org:** Plattform (SoftwareApplication) und Verein (NGO, Adresse/ZVR/Kontakt aus der DB) getrennt und verknüpft.
- `llms.txt` neu (Einordnung Plattform/Verein, Kosten, Umstieg), Sitemap um 7 Seiten erweitert, Menü „Funktionen“/„FAQ“.
- Tests: Längen/Verweise/Wortanzahl der Inhalte, schema.org, E2E aller neuen Seiten.

### Steuerzentrale admin.stromfueralle.at (17.11.2026)
- **Neuer Container `konsole`** (`konsole/`, Port 8090, direkt vom nginx-Proxy, nicht über Traefik): Status aller
  Dienste, letzte Logzeilen, Neustart einzelner Dienste aus einer festen Liste, Aktionsprotokoll.
- **Wartungsmodus mit Text und voraussichtlichem Ende:** Traefik schickt die öffentlichen Hosts dann auf eine
  Wartungsseite (HTTP 500, `Retry-After`; 503 würde der nginx-Proxy durch seine Ausfall-Seite ersetzen), unabhängig davon, ob die Webapp läuft. Den Text liefert
  `/wartung.json` auch der Wartungsseite am nginx-Proxy.
- **Anmeldung nur per Passkey** eines Platform-Admins (dieselben wie im Portal), funktioniert dank lokaler
  Schlüssel-Kopie auch bei Datenbank-Ausfall. Signierte `__Host-`-Cookies, CSRF.
- Traefik liest jetzt den Ordner `docker/traefik/` statt einer Einzeldatei; Router `admin.` entfernt.
- Nachtrag: Wartungsseite antwortet mit 500 statt 503, sonst ersetzt der nginx-Proxy sie durch seine
  Ausfall-Seite („Kurzschluss“). Konsole und Wartungsseite im Design der Plattform (Logo, Markenfarben,
  Dienste als Karten mit Status). Kachel „Steuerzentrale“ im Admin-Dashboard (öffnet in neuem Tab).
- Entscheidung: `docs/adr/0006-steuerzentrale.md`. Tests: `tests/konsole_test.php`, `tests/e2e/konsole_run.sh`
  (echtes Docker + Traefik, auch in der CI).

### Protokolle von Mitgliederversammlungen (17.11.2026)
- **Neuer Bereich „Mitgliederversammlungen“** für Obleute (`/portal/versammlungen`): Protokoll mit Datum der
  Versammlung (nicht Druckdatum), Uhrzeit, Ort, Anwesenden, Vorsitz, Protokollführung, Beschlussfähigkeit und
  Tagesordnungspunkten mit Besprochenem, Beschluss und Abstimmung (dafür/dagegen/Enthaltung).
- **Unterschriften vor Ort oder per Link:** nach der Freigabe ist der Inhalt gesperrt; jede eingetragene Person
  unterschreibt am Gerät oder über einen persönlichen Einmal-Link (14 Tage, nur Hash gespeichert). Wenn alle
  unterschrieben haben, wird das PDF erzeugt und abgelegt; Mitglieder laden es unter „Meine Dokumente“ (abschaltbar).
- **Fertige Protokolle hochladen** (z. B. eingescannte Papierprotokolle) als PDF.
- **Gemeinsamer „Strom für alle“-Briefkopf** (`latex-service/templates/briefkopf.tex`) mit Name, Adresse und
  ZVR der EEG; Vorlagen binden ihn per `%%INCLUDE:briefkopf%%` ein (`service.js`). Rechnung und Verträge
  folgen in einem eigenen Schritt.
- Tabellen `assemblies`, `assembly_items`, `assembly_signers` mit RLS (`migrate_20261119.sql`); Tests: Unit,
  Integration (Ablauf, Sperren, Mandantentrennung) und E2E.

### EDA-Import als eigener Container, End-to-End-Tests, Admin ohne EEG (16.11.2026)
- **Container `eda-worker`** (`eda-parser/worker.py`, `eda-parser/Dockerfile`): Upload und Postfach-Abruf legen
  einen Job in `eda_import_jobs` an (`migrate_20261118.sql`), der Worker ruft die unveränderten Parser auf.
  Ein großer Import blockiert keine Web-Anfrage mehr; die Upload-Seite zeigt den Fortschritt und lädt selbst
  nach. Dieselbe Datei läuft nie doppelt (SHA-256), abgestürzte Jobs werden bis zu dreimal wiederholt.
  Audit-Einträge mit identischem Wortlaut. Der Postfach-Abruf wartet auf das Ergebnis und bleibt unverändert.
- **Webapp-Image ohne Python/pandas:** 473 MB → 172 MB. Die Webapp hat keine Zugangsdaten des
  Dienstkontos mehr, nur noch die RLS-Rolle.
- **Platform-Admin ohne gewählte EEG** bekam auf 43 Obmann-Seiten (Mitglieder, Abrechnung, Einstellungen …)
  einen Serverfehler (500). Jetzt Weiterleitung auf `/admin` mit Hinweis, eine EEG in der Rollenwahl zu wählen
  (`Auth::requireManagerCommunity()`).
- **End-to-End-Tests** (`tests/e2e/`, `make test-e2e`, CI-Job `e2e`): ganzer Stack in Docker, 35 Prüfungen --
  Login inkl. Session-Erneuerung, 2FA-Pflicht, Logout, CSRF, Rollenrechte, Mandantentrennung per HTTP,
  App-API mit Token, Beitrittsformular, EDA-Import (ungültige und gültige synthetische Datei) über den Worker.
  Dazu 10 Worker-Tests in Python (u. a. zwei Worker übernehmen nie denselben Job) und 2 RLS-Integrationstests.

### Weniger JavaScript, responsive Hero-Bilder, gepinnte Images (16.11.2026)
- **Skripte nur bei Bedarf:** GSAP + ScrollTrigger + Animationen (~120 KB) nur noch auf Seiten mit Hero
  (Startseite), Passwort-Skript nur bei Passwortfeldern, Unterschrift-Skript nur bei Unterschrift. Die
  Layouts entscheiden anhand des Seiteninhalts (`pageScriptNeeds()`), keine Kennzeichen pro Seite nötig.
  Nicht kritische Skripte mit `defer`. Alle Layout-Assets über `assetUrl()` (kein `time()`-Cache-Busting).
- **Hero-Bild responsiv:** `/hero-banner-image?w=960|1920&f=webp|jpg` (feste Varianten), Startseite per
  Media-Query + `image-set()` mit JPEG-Rückfall, responsives Preload. Handy lädt ~60 KB WebP statt
  ~380 KB JPEG. gd im Image jetzt mit WebP (`libwebp`).
- **Images gepinnt:** PHP 8.4.27, Python 3.12.16, Node 20.20.2, Traefik v3.7.19, Redis 7.4.12, Mosquitto 2.1.2
  jeweils mit Digest. Python-Pakete des EDA-Parsers aus `eda-parser/requirements.txt` (vorher ungepinnt,
  die Datei war veraltet). Dependabot schlägt monatlich gruppierte Updates vor (Docker, Compose, pip, npm,
  GitHub Actions).
- **Geprüft im Browser** (Playwright, `tests/browser/csp.js`): alle Rollen und ~60 Seiten ohne
  CSP-Verletzung/JS-Fehler; Hero-Variante je Bildschirmbreite, Animation und Passwort-Auge funktionieren.

### Neue Code-Struktur: Routendateien, Controller/Service/Repository, ADRs (16.11.2026)
- **Routen ausgelagert:** `webapp/public/index.php` 11.907 → 1.363 Zeilen; die 273 Routen liegen in
  `webapp/routes/{public,portal,admin,api}.php`. Rein mechanisch verschoben, mit Vorher/Nachher-Vergleich
  aller 105 parameterlosen GET-Seiten (anonym + angemeldet, echte DB): identisch.
- **Support-Tickets als Vorlage extrahiert:** `SupportController` (Web), `Api\SupportApiController` (App),
  `Domain\Support\SupportTicketService` (Regeln), `Infrastructure\Database\PdoSupportTicketRepository`
  (SQL), `Infrastructure\Mail\MailSupportNotifier`. Anlegen/Antworten war zwischen Web und App doppelt
  implementiert, jetzt eine Stelle. Ablauf-Vergleich (Web Mitglied + Verwaltung + App-API, Fehlerfälle,
  DB-Endzustand) vorher/nachher identisch. 5 Unit- und 2 RLS-Integrationstests.
- **Composer/PSR-4** (`webapp/composer.json`, `App\` → `src/`) ohne Laufzeit-Abhängigkeiten; Fallback-Loader
  `src/autoload.php`, CI prüft `composer validate` und den echten Composer-Autoloader.
- **Doku:** `docs/ARCHITEKTUR.md` (Datenfluss, Struktur, Regeln für neuen Code), `docs/adr/` (5 ADRs).
- CSP- und Zustimmungstext-Tests prüfen jetzt auch `webapp/routes/`.

### Zentrale Konfiguration und Fehlerseite ohne technische Details (16.11.2026)
- **`webapp/src/AppConfig.php`** ist die einzige Quelle für Hauptdomain, Portal-Host, öffentliche URLs,
  Session-Cookie-Domain und Kontakt-Rückfalladresse (aus `DOMAIN`, optional `PORTAL_HOST`/`CONTACT_EMAIL`).
  `portalUrl()`, `marketingUrl()`, Passwort-Reset-Link, Domain-Weiterleitungen, Canonical-/OG-URLs und
  sieben `office@…`-Rückfälle nutzen sie. Mit `DOMAIN=stromfueralle.at` unverändertes Verhalten; mit
  `DOMAIN=localhost` keine Domain-Trennung (lokale Entwicklung). Cookie-Domain prüft jetzt exakt
  (`evilstromfueralle.at` bekam vorher ebenfalls `.stromfueralle.at`). Rechts- und Zustimmungstexte
  bleiben bewusst unverändert (versionierte Fassungen).
- **Fehlerseite:** zeigt nur noch eine Fehlernummer, die auch im Log steht (`docker compose logs webapp |
  grep <nummer>`). Die rohe Meldung (SQL, Pfade) bekamen vorher alle angemeldeten Nutzer; jetzt nur mit
  `APP_ENV=development` oder `APP_DEBUG=1`.

### Mandantentrennung erzwungen, eigenes DB-Dienstkonto, gzip/Cache korrigiert, CI ausgebaut (16.11.2026)
- **RLS in Produktion Pflicht:** neues `APP_ENV` (Standard `production`). Ohne `APP_DB_USER`/`APP_DB_PASSWORD`
  bricht die Webapp mit klarer Meldung ab, statt still als Superuser `DB_USER` zu verbinden (RLS wäre dann
  wirkungslos). Lokal setzt `docker-compose.override.yml` `APP_ENV=development`.
- **Healthcheck prüft die Rolle:** `webapp/bin/db_role_check.php` meldet `unhealthy`, wenn die Laufzeit-Rolle
  Superuser ist, `BYPASSRLS` hat, RLS-Tabellen besitzt oder sich nicht anmelden kann (health_monitor alarmiert).
- **Dienstkonto `eeg_worker`** für mqtt-subscriber und EDA-Parser: `BYPASSRLS`, aber kein Superuser und keine
  Schema-Änderungen. Vorher liefen beide als `DB_USER`, der im Postgres-Image Superuser ist; die
  Superuser-Zugangsdaten lagen dadurch auch im Webapp-Container. Rollen-SQL jetzt in
  `scripts/sql/runtime_roles.sql` (Setup-Skript und Tests nutzen dieselbe Datei).
- **gzip:** nginx komprimierte dynamisches HTML trotz gegenteiligem Kommentar (text/html wird bei `gzip on`
  immer komprimiert) -- jetzt `gzip off` für PHP (BREACH), statische Dateien weiter komprimiert.
- **Cache:** `immutable` (1 Jahr) nur noch für Assets mit `?v=`; ohne Versionsparameter 1 h mit
  Nachfrage. Vorher blieben z. B. `passkey.js` oder GSAP bis zu 30 Tage veraltet. Neuer Helfer `assetUrl()`.
- **Security-Header auf statischen Dateien:** nginx erbt `add_header` nicht in locations mit eigenem
  `add_header` -- CSS/JS kamen ohne `nosniff`/HSTS. Header jetzt in `webapp/docker/security-headers.conf`.
- **CI:** neue Jobs `static` (PHPStan Level 5 mit Baseline, `docker compose config`, Shell-Syntax),
  `integration` (echte TimescaleDB: 8 RLS-Tests + Python-Messwertpuffer als `eeg_worker`) und `http`
  (Image bauen, 11 Header-Tests). Lokal: `make test-integration`, `tests/http/headers_test.sh`.

### Strengere Content-Security-Policy: keine Inline-Skripte mehr ohne Nonce (17.11.2026)
- **Vorher:** `script-src 'unsafe-inline'` -- jedes eingeschleuste `<script>` oder `<img onerror=…>` wäre
  gelaufen, sobald irgendwo ein Text unmaskiert ausgegeben worden wäre (klassischer XSS-Weg).
- **Jetzt:** `script-src 'self' 'nonce-…'` (Nonce pro Antwort neu gewürfelt) und `script-src-attr 'none'`:
  nur Skripte aus eigenen Dateien oder mit dem Nonce laufen, `on…=`-Attribute und `javascript:`-Links sind
  ganz verboten. `style-src` bleibt (viele `style=""`-Attribute, Styles führen keinen Code aus).
- **Umbau:** 35 Inline-Skripte bekommen den Nonce (`nonce="<?= cspNonce() ?>"`), 126 Inline-Handler
  (Bestätigungsabfragen, Sortieren/Filtern, Dialoge, Hell/Dunkel …) wurden durch `data-…`-Attribute ersetzt,
  die das neue `assets/js/ui-actions.js` ohne `eval` ausführt; 3 `javascript:history.back()`-Links -> `data-back`.
- **Die CSP kommt jetzt aus PHP** (`functions.php: cspPolicy()`), nicht mehr aus `webapp/docker/nginx.conf`
  (zwei CSP-Header würde der Browser zusammenschneiden und die alte lockere Policy gewänne wieder mit).
- **Tests:** `tests/csp_static_test.php` (7 Tests) verbietet im CI jeden Rückfall (on*-Attribut,
  `javascript:`, Inline-Skript ohne Nonce, CSP in nginx); `tests/browser/csp.js` besucht 40+ Seiten aller
  Rollen auf CSP-Verletzungen/JS-Fehler, prüft dass ein eingeschleustes Skript/`onerror` blockiert wird und
  dass die ersetzten Bedienelemente funktionieren.
- **Regel für neuen Code:** keine `onclick=` & Co., kein `<script>` ohne `nonce`, kein `javascript:` --
  stattdessen `data-confirm`, `data-onclick="funktion"` usw. (Übersicht im Kopf von `ui-actions.js`).

### Passkey-Anmeldung (17.11.2026)
- **„Mit Passkey anmelden“** unter dem Passwort-Formular (klassisches und Glas-Design): Fingerabdruck,
  Gesicht oder Geräte-PIN statt Passwort -- z. B. iPhone, MacBook (Passwörter-App/iCloud-Schlüsselbund),
  Windows Hello, Sicherheitsschlüssel. Ein Passkey mit Benutzerprüfung ersetzt Passwort **und** 2FA und
  lässt sich nicht auf einer gefälschten Seite eingeben. Das Passwort bleibt als Alternative bestehen.
- **Verwaltung im Profil** („Passkeys“): hinzufügen (mit eigenem Namen), Liste mit Datum und letzter
  Benutzung, entfernen; höchstens 10 je Konto. Für „Ins Portal des Kunden“ gesperrt wie alle Profil-Aktionen.
- **Technik:** `webapp/src/WebAuthn.php` (ohne Fremdbibliothek: CBOR-Leser, ES256/RS256, Prüfung von
  Challenge, Herkunft, rpIdHash, Anwesenheit/Benutzerprüfung, Signatur, Zähler gegen kopierte Schlüssel).
  Gespeichert wird nur der öffentliche Schlüssel (`user_passkeys`, `migrate_20261117.sql`). Die Challenge
  gilt einmal und 5 Minuten; Anfragen sind je IP begrenzt. Ein Passkey gilt für die Hauptdomain und alle
  Unterdomains (portal., admin., …).
- **Tests:** 9 neue PHP-Tests mit per openssl nachgebautem Authenticator (Erfolg, falsche Challenge/Domain/
  Herkunft/Flags/Signatur/Zähler); Browser-Test `tests/browser/passkey.js` mit virtuellem Authenticator
  (Registrieren, Anmelden in beiden Designs, entfernter/unbekannter Passkey abgelehnt, Passwort-Login ok).

### Container gehärtet, Traefik auf v3 festgelegt (15.11.2026)
- **`no-new-privileges` + weniger Linux-Rechte:** webapp, redis, mosquitto und latex-service dürfen sich
  nicht mehr über setuid-Programme Rechte holen und verlieren Rechte, die sie nie brauchen (rohe
  Netzwerkpakete, Geräteknoten, chroot, Datei-Capabilities, Audit). Bewusst kein `cap_drop: ALL` -- nginx/
  php-fpm, Redis und Mosquitto starten als root und wechseln selbst zu ihrem Dienstbenutzer.
- **traefik:** nur noch `NET_BIND_SERVICE` (Port 80), Dateisystem schreibgeschützt (nur `/tmp` im
  Arbeitsspeicher, das `/letsencrypt`-Volume bleibt beschreibbar).
- **mqtt-subscriber:** läuft als unprivilegierter Benutzer (10001), ohne jedes Linux-Recht, mit
  schreibgeschütztem Dateisystem (Heartbeat-Datei in `/tmp`), keine `.pyc`-Dateien.
- **Traefik `v3` statt `latest`:** ein Neubau springt nicht mehr unbemerkt auf eine neue Hauptversion.
- **Unverändert:** die Datenbank (TimescaleDB-Image braucht seine Rechte für `postgres`-Benutzerwechsel),
  Mosquitto-Ports 1883/8883 (ESP32-Geräte im LAN nutzen sie).

### Messwerte: gesammelt schreiben, zusammenfassen, komprimieren (16.11.2026)
- **MQTT-Dienst schreibt gesammelt:** statt je Nachricht eine eigene Transaktion (bei 20+ Zählern im
  5-Sekunden-Takt über ein Dutzend pro Sekunde, jede mit Schreib-Sync auf dem Pi) sammelt
  `mqtt-subscriber/measurement_buffer.py` die Livewerte und schreibt sie höchstens einmal pro Sekunde in
  EINER Transaktion (1000 Nachrichten = 1 Transaktion statt 1000). Zeitstempel ist der Eingang der
  Nachricht; bei einem Datenbankausfall bleiben die Werte im Speicher (bis 20.000) und werden nachgeholt;
  beim Beenden (`docker stop`) wird der Rest noch geschrieben.
- **15-Minuten-Zusammenfassung** `esp_15min` (Mittel/Spitze der Leistung, letzter Zählerstand) -- wird
  alle 10 Minuten aus den fertigen Fenstern gefüllt, bei der ersten Ausführung tageweise für die
  Vorgeschichte nachgeholt. Normale Tabelle, überlebt das Aufräumen der Rohdaten.
- **TimescaleDB-Richtlinien** für `esp_measurements` (`migrate_20261116.sql`): Komprimierung nach 7 Tagen,
  Rohdaten nach 400 Tagen löschen (die Zusammenfassung bleibt). In abgesicherten Blöcken: geht eine
  Anweisung nicht (z. B. Komprimierung zusammen mit Row-Level-Security), gibt es nur eine Meldung und
  nichts wird verändert.

### PHP 8.4, Cent-genaue Rundung, AES-GCM, EDA-Link nur von EDA (15.11.2026)
- **PHP 8.4 statt 8.2** (Basis-Image `php:8.4-fpm-alpine`): 8.2 bekommt ab 31.12.2026 keine
  Sicherheitsupdates mehr, 8.4 bis Ende 2028. Die CI läuft jetzt unter PHP 8.4 und wertet jede
  „Deprecated“-/Warnung-Meldung als Fehler.
- **Eurobeträge runden in jeder PHP-Version gleich:** PHP 8.4 hat `round()` intern geändert (bei halben
  Cent, z. B. 0,285 €, kann ein Cent Unterschied entstehen). Neue Funktion `moneyRound()` bildet das
  bisherige Verhalten exakt nach (an 400.000 Zufallswerten gegen das alte `round()` geprüft, keine
  Abweichung) und wird bei allen Rechnungsbeträgen, Steuer und Mahngebühren verwendet.
- **Gespeicherte Zugangsdaten mit AES-256-GCM** (Manipulationsschutz, HKDF-Schlüssel) statt AES-CBC.
  Alte Werte bleiben lesbar; `scripts/migrate_reencrypt_secrets_v2.php` stellt sie einmalig um.
- **EDA-Mail-Import** lädt nur noch von `https://…eda-portal.at` (auch bei Weiterleitungen) -- vorher
  wurde als Rückfall jeder Link der Mail abgerufen.

### Kästen: jeder behält seine Höhe, schmale stapeln sich (15.11.2026)
- **Fehler behoben:** Ein schmaler Kasten (z. B. „Aktuelle Leistung“) neben einem hohen (Energiefluss)
  wurde auf dessen Höhe gestreckt und wirkte wie ein großes leeres Quadrat. Jetzt behält jeder Kasten
  seine eigene Höhe, und der nächste Kasten rutscht in die Lücke darunter -- zwei schmale lassen sich
  so neben einem hohen **übereinander stapeln** (Mauerwerk-Anordnung, 4-px-Raster per JavaScript;
  ohne JavaScript bleibt es bei normalen Reihen). Die selbst gezogene Höhe gilt weiter als Mindesthöhe.
  Ersetzt die Regel „Kästen einer Reihe werden gleich hoch“ vom selben Tag.

### Sicherheit und Effizienz (15.11.2026)
- **Passwörter: Argon2id statt bcrypt** (Salt wie bisher automatisch, bewusst langsam: 64 MiB Speicher,
  3 Durchläufe). Bestehende Passwörter bleiben gültig und werden beim nächsten Login unbemerkt
  umgestellt (`password_needs_rehash`) -- so lassen sich die Parameter künftig ohne Passwort-Neuvergabe
  erhöhen. Nur an einer Stelle (`hashPassword()` in `functions.php`).
- **Gleiche Antwortzeit** bei „Konto gibt es nicht“ und „falsches Passwort“ (vorher ~100 ms schneller,
  daran ließ sich erkennen, welche E-Mail-Adressen ein Konto haben).
- **Passwort-vergessen-/Einladungs-Links nur noch als Hash gespeichert** (`reset_token` = SHA-256). Wer
  die Datenbank liest, kann damit kein Konto mehr übernehmen. `migrate_20261115.sql` entfernt noch
  offene Klartext-Codes.
- **Passwort vergessen: Bremse** (höchstens 3 Mails pro Adresse und 10 pro IP-Adresse und Stunde,
  vorher unbegrenzt -- man konnte fremde Postfächer mit Reset-Mails fluten). Die Seite antwortet sofort,
  der Mailversand läuft danach (`fastcgi_finish_request`), dadurch auch gleiche Antwortzeit.
- **Profilbilder:** der Inhalt wird beim Hochladen als echtes Bild geprüft (nicht nur die Endung), und
  ausgeliefert wird nur noch, was wirklich ein Bild ist -- alles andere als Download mit gesperrter
  Ausführung. Vorher hätte eine als `foto.jpg` hochgeladene HTML-Datei im Portal Skripte ausführen können,
  sobald jemand ihre Adresse direkt öffnet.
- **Traefik ohne Docker-Socket:** kein Dienst nutzt Traefik-Labels mehr (alle Router stehen in
  `dynamic.yml`), der Socket-Zugriff -- auch `:ro` ein Vollzugriff auf den Server -- entfällt.
- **opcache** eingeschaltet (vorher wurde `index.php` mit ~11.700 Zeilen bei jedem Seitenaufruf neu
  eingelesen und übersetzt); **statische Dateien** (CSS/JS/SVG) werden komprimiert, dynamische Seiten
  bewusst nicht (BREACH).

### Texte sauber zentriert (15.11.2026)
- **Energiefluss:** Wert/Beschriftung unter den Kreisen sind jetzt um die Kreismitte zentriert --
  „aktuell keine Einspeisung“ stand vorher deutlich zu weit rechts (Portal und öffentliche
  Live-Seite).
- **Kennzahl-Kacheln:** lange Wörter wie „Energiegemeinschaften“ werden in schmalen Kacheln am
  Handy getrennt statt über den Rand nach rechts zu ragen.
- Neues Prüfskript `tests/browser/zentrierung.js`: misst auf den Startseiten jeden zentrierten
  Text (Laptop/Tablet/Handy) und meldet Versatz oder Überstand in Pixeln.

### Kästen anordnen wie das Ergebnis, Höhe ziehen (15.11.2026)
- **„Anordnen“ zeigt die Kästen in echter Größe** -- die Bedienleiste (Griff, ↑, ↓, Auge) schwebt
  über dem Kasten und verändert kein Maß; ausgeblendete Kästen verschwinden auch im
  Bearbeiten-Modus und stehen oben unter „Ausgeblendet“ zum Wieder-Einblenden.
- **Höhe ziehen** am unteren Rand, Breite am rechten Rand, beides an der Ecke (auch per
  Pfeiltasten). Kleiner als der Inhalt geht nicht -- dort ist Schluss.
- **Kästen einer Reihe werden gleich hoch**, damit es kompakt zusammenpasst.
- Gilt für alle Startseiten (Admin, Obmann, Mitglied) -- jedes Mitglied stellt sich seine
  Startseite selbst ein; in der Kundenansicht wird sie nur angezeigt.

### Monatswerte bei Quartalsdateien, EDA-Postfach, Kundenansicht, Admin-Übersicht (14.11.2026)
- **Quartals-Export richtig auf Monate verteilt:** eine EDA-Datei über mehrere Monate (z. B. Q3
  in einer Datei) wird beim Import anhand der Detailübersicht auf die einzelnen Monate
  aufgeteilt -- vorher stand die ganze Menge im letzten Monat (September). Summe/Abrechnung
  unverändert. Schon importierte Dateien: einmalig `parser.py --resplit --apply`.
  Einspeiser werden exakt über „Erzeugung minus Restüberschuss“ aufgeteilt (Differenz zweier
  Spalten, nur bei passender Summe); `--resplit` darf bereits aufgeteilte Zeiträume neu aufteilen.
- **Bereits abgerechnete Monate bleiben unverändert:** eine EDA-Datei über mehrere Monate (z. B.
  Juli–Oktober) importiert nur die Monate, die noch in keinem abgeschlossenen Abrechnungslauf
  liegen; die übrigen werden mit Warnung übersprungen.
- **Fix:** Die Sperre gegen das Überschreiben bereits abgerechneter Zeiträume griff wegen eines
  Zeitzonen-Vergleichs nie -- jetzt wirksam.
- **EDA-Postfach** prüft auch schon gelesene Mails (vorher wurden gelesene nie importiert), merkt
  sich Erledigtes selbst (`eda_mail_processed`), überspringt schon importierte Dateien, alle
  5 Minuten; Anzeige „letzter Check“ + zuletzt verarbeitete Mails unter Einstellungen →
  EDA-Automatik, Zeitstempel im Log.
- **Detailexport ohne Duplikate:** überlappende Viertelstundenwerte werden überschrieben statt
  doppelt gespeichert (eindeutiger Index, vorhandene Duplikate werden einmalig entfernt; doppelte
  Stunde der Zeitumstellung zusammengefasst).
- **„Ins Portal des Kunden“** (Mitglied-Details, Obmann und Admin): das Portal so sehen und
  bedienen wie das Mitglied, mit Balken „Zurück zur Verwaltung“. Gesperrt bleiben
  Vertragsunterschrift, Passwort/2FA/Profil, API-Schlüssel und Support-Nachrichten im Namen des
  Mitglieds. Start und Ende stehen im Aktivitätslog.
- **Mitgliedersuche** nach Name, Geburtsdatum (07.03.1980 / 7.3.1980 / 1980-03-07), Adresse,
  KdNr, E-Mail oder Zählpunkt -- beim Obmann in der Mitgliederliste, beim Admin neu unter
  „Mitglieder“ (alle EEGs, `/admin/members`).
- **Rolle „Admin“ zeigt immer die Plattform-Übersicht** (vorher das Obmann-Dashboard der EEG, an
  der die Admin-Rolle hing). Neu darin: Mitglied suchen, Kennzahlen (aktive Mitglieder,
  Zählpunkte mit Live-Daten), offene Aufgaben je EEG (Beitrittsanträge, Postfach, Support,
  Zählpunkte ohne Mitglied, letzter EDA-Import), Systemstatus (EDA-Postfach, Sicherung,
  Betriebsart), Schnellzugriff.
- **Energiefluss (Live):** Hinweis auf simulierte Werte und die „Netz“-Erklärung als ausklappbare
  i-Punkte statt langer Textblöcke.
- **Startseiten-Kästen:** am Laptop am rechten Rand breiter/schmäler ziehen (1/3, 1/2, 2/3, voll;
  auch per Pfeiltasten), Kästen stehen dann nebeneinander; Laptop und Handy haben je eine eigene
  Anordnung.

### Startseiten-Kästen selbst anordnen (14.11.2026)
- **Admin-, Obmann- und Mitglieder-Startseite** bestehen jetzt aus einzelnen Kästen (Widgets),
  die jeder für sich anordnen kann: Knopf „Anordnen“ → Kästen mit der Maus ziehen oder mit ↑/↓
  verschieben (Handy, Tastatur), mit dem Auge aus- und wieder einblenden, „Standard“ setzt
  zurück. Funktioniert im klassischen und im neuen Look, hell und dunkel.
- **Im Konto gespeichert** (neue Tabelle `user_dashboard_layouts`, `migrate_20261114.sql`) --
  gilt also auf jedem Gerät. Jede Änderung wird nach einer halben Sekunde automatisch gespeichert
  (`POST /portal/dashboard-layout`). Demo-Zugänge speichern nur für die laufende Sitzung.
- Neu eingebaute Kästen erscheinen bei allen automatisch (am Ende), ohne bestehende Anordnungen
  zu zerstören; Kästen ohne Inhalt (z. B. Live-Werte ohne Ausleseeinheit) fallen weg.
- Neue Datei `src/dashboard_widgets.php`, 5 neue Tests.

### Login-Animation wie im Video, weißes Logo im neuen Look, Handy-Kopfzeile (14.11.2026)
- **Dreh-Animation** Anmelden ↔ Registrieren jetzt wie im Video-Vorbild: die beiden leuchtenden
  Eckdreiecke fahren in die Kartenmitte und setzen sich zu einem Quadrat mit Schrägstrich
  zusammen (Inhalt blendet aus, Lichtring pulsiert), die Karte dreht sich dahinter, danach
  fahren die Dreiecke zurück in ihre Ecken. „Bewegung reduzieren“ wird respektiert.
- **Logo im neuen Look immer weiß** (Website, Portal, alle Anmelde-Seiten, hell und dunkel):
  neue Dateien `assets/images/logo-white.png` und `logo-mark-white.png` (aus dem bisherigen
  Logo erzeugt, transparenter Hintergrund). Im klassischen Design bleibt das farbige Logo.
- **Portal-Kopfzeile am Handy:** statt des Schriftzugs nur das Logo-Zeichen (offener Kreis mit
  Blitz) -- weiß im neuen Look, farbig im klassischen; Rollenwahl, Hell/Dunkel und Profilbild
  passen dadurch in eine Zeile (vorher ragte das Profilbild über den Rand).

### Bugfix: Anmeldung im neuen Look schlug mit „Sitzung abgelaufen“ fehl (14.11.2026)
Patrick: nach dem Umschalten auf den neuen Look kam beim Anmelden immer die Seite „Sitzung
abgelaufen“, auch nach Neuladen. Ursache: die neue Glas-Anmeldeseite nutzt nicht `base.php`,
dessen Skript jedes POST-Formular automatisch mit dem CSRF-Token versieht -- das Formular ging
ohne Token ab und der zentrale CSRF-Schutz (`Router::dispatch()`) lehnte es ab.
- Neue Hilfsfunktion `csrfField()` (verstecktes Token-Feld); alle Formulare der Anmelde-Seiten
  im neuen Look tragen es jetzt. Gemeinsame Hülle `layouts/auth_glass.php` für Login, Passwort
  vergessen, neues Passwort und 2FA.
- **Passwort vergessen, neues Passwort und 2FA-Bestätigung** jetzt ebenfalls als dunkle
  Glas-Karte wie der Login (nur im neuen Look; klassisch unverändert).
- Kopfzeile der Website: bei mittleren Breiten (Tablet, schmales Fenster, 641-1000 px) brachen
  „Live-Anzeige“ und „Informieren und Beitreten“ mehrzeilig um -- jetzt kleinere Abstände statt Umbruch.

### Neuer Look auch für Website und Login (14.11.2026)
- **Anmeldeseite** im Stil eines Video-Vorbilds („Glassy Login“, in Blau): dunkle Glas-Karte mit
  abgeschrägten Ecken und leuchtenden Eck-Akzenten vor Lichtstreifen. „Registrieren“ dreht die
  Karte um (mit kurz aufleuchtendem Orb) -- dort steht, dass die Energiegemeinschaft den Zugang
  anlegt, ein Knopf „Zur Energiegemeinschaft anmelden“ (→ /beitreten) und klein der Link zum
  Plattform-Kontakt. Direkt aufrufbar über `/portal/login#registrieren`.
  (`pages/login_glass.php`, `assets/css/login-glass.css`)
- **Öffentliche Website** (Startseite und alle Unterseiten) im Glas-Look: dunkler
  Blau-Türkis-Verlauf, schwebende Glas-Kopf- und Fußzeile, Inhalte auf hellen Milchglas-Flächen,
  Hero als abgerundete Bildfläche (`assets/css/site-glass.css`). Linkfarbe auf Kontrast geprüft.
- Beides hängt am bestehenden Schalter Admin → Einstellungen → Design; „Klassisch“ zeigt
  Website und Login wie bisher.

### Rollenwahl mit Kurznamen, Abrechnung am Handy (14.11.2026)
- **Rollenwahl in der Kopfzeile:** Bei mehreren Rollen steht nur noch das Auswahlfeld (der
  ausgeschriebene EEG-Name daneben brach am Handy über vier Zeilen um). Beschriftungen kurz:
  „Admin“, EEG-Kurzname für den Obmann (z.B. „EEG Strompool FE SW“, `communityShortName()`),
  „Vorname Nachname“ für Mitgliedskonten -- der volle Name steht im Tooltip. 5 neue Tests.
- **Abrechnung am Handy:** Abrechnungsläufe und Rechnungsliste als Karten (Status oben rechts,
  große Knöpfe), Zusatzpositionen hängen an ihrem Lauf; Gutschriften-Daten umbrechend.
  Karten-Regeln greifen nicht mehr in verschachtelte Tabellen durch.

### Mitgliederverwaltung am Handy (13.11.2026)
Patrick: am Handy waren Mitgliederliste und Mitgliedsdaten kaum bedienbar -- für schnelle
Anfragen (z.B. beim Netzbetreiber) musste der Laptop her.
- **Mitgliederliste:** unter 700 px Breite eine Karte pro Mitglied (Name, KdNr, E-Mail, Status,
  Zählpunkte, offener Betrag, Zählerstatus) statt einer 900 px breiten Tabelle; ganze Karte
  antippbar, große Knöpfe „Details“/„Bearb.“. Filter hinter einem „Filter“-Knopf.
- **Suche** findet jetzt auch Kundennummer und Zählpunktnummer (auch am Desktop).
- **Mitgliedsdetail:** neue **Schnellinfo** am Handy -- Adresse, Telefon (antippen = anrufen),
  E-Mail, alle aktiven Zählpunkt- und Zählernummern mit Kopieren-Knopf, „Alles kopieren“ als
  fertiger Textblock. Zählpunkte als Karten, Stammdaten umbrechend, Knopfleiste oben umbrechend.
- Allgemein: Rasterspalten (`.grid-2/3/4`) dürfen schmäler werden als ihr Inhalt -- lange
  Nummern schoben Karten bisher über den Bildschirmrand. Desktop-Ansicht unverändert.

### Diagramme im neuen Look (13.11.2026)
Patrick: zum Glas-Design auch die Diagramme aus dem Video-Vorbild.
- **Obmann-Dashboard:** Säulendiagramm „Energie in der Gemeinschaft“ (Bezug aus der Gemeinschaft
  und Erzeugung je Monat, Umschalter 3/6/12 Monate), Ring „Autarkie“ (Anteil des Verbrauchs aus
  der Gemeinschaft im letzten Monat mit Daten, dazu Verbrauch/aus der EEG/aus dem Netz) und
  Kreisdiagramm „Zählpunkte“ nach Art (ohne Demo-Zählpunkte).
- **Mitglieder-Dashboard:** „Ihr Verlauf“ (eigener Bezug/eigene Erzeugung je Monat) und Ring
  „Aus der Gemeinschaft“ (Anteil des eigenen Verbrauchs); ersetzt im neuen Look die schmalen
  Balken „Verlauf der letzten Monate“.
- Werte aus den EDA-Daten (Monatswerte nur L1/L2 wie die Abrechnung, Monatsgrenzen in
  österreichischer Zeit). Reines HTML/SVG ohne externes Paket (`src/charts.php`,
  `assets/js/glass-charts.js`), Animation respektiert „Bewegung reduzieren“, 7 neue Tests.
- Nur im neuen Look sichtbar; das klassische Dashboard bleibt unverändert.

### Umschaltbares Portal-Design „Neuer Look“ (Glas) (13.11.2026)
Patrick: Dashboard-Design aus einem Video nachbauen, als Plattform-Admin-Einstellung zum Hin- und
Herschalten zwischen neuem Look und dem bisherigen Dashboard.
- Neuer Reiter **Design** unter Admin → Einstellungen: „Neuer Look“ oder „Klassisch“ (Standard),
  mit Vorschau. Gilt für das ganze Portal (Admin, Obmänner, Mitglieder), Hell/Dunkel in beiden.
- Neuer Look (`assets/css/glass.css`, nur geladen wenn aktiv): Blau-Türkis-Verlauf, schwebende
  dunkle Glas-Kopfzeile und -Seitenleiste, helle Milchglas-Inhaltsfläche, Glas-Kacheln mit
  Anheben beim Darüberfahren, Pillen-Knöpfe und Pillen-Reiter. Farben auf WCAG-AA-Kontrast geprüft.
- Klassisches Design unverändert (`app.css`).
- App-API: `POST /api/v1/admin/settings/design`, `portal_design` in `GET /api/v1/admin/settings`.
- Migration `database/migrate_20261113.sql` (`platform_settings.portal_design`).

### Allgemeiner Plattform-Teil vor der EEG-Auswahl, Plattform-Kontakt und -Impressum (08.11.2026)
Patrick: unter Kontakt fehlten die allgemeinen Daten der Plattform -- wer eine Energiegemeinschaft
gründen oder auf die Plattform bringen will, landete nur bei der Auswahl der bestehenden EEGs.
- `/kontakt`: zuerst der Plattformbetreiber (Text unter `/portal/dokumente` → „Plattform: Kontakt“)
  mit eigenem Kontaktformular an office@stromfueralle.at (Anliegen u. a. „Energiegemeinschaft
  gründen / auf die Plattform bringen“), darunter die Auswahl der Energiegemeinschaften.
- `/impressum`: zuerst das Impressum der Plattform („Plattform: Impressum“), darunter die
  Impressen der Energiegemeinschaften.
- `/datenschutz`: Teil 1 (allgemeiner Plattform-Teil) steht jetzt VOR der Auswahl, mit
  Sprunglink zur Auswahl. Zweck, Rechtsgrundlage, Herkunft/Weitergabe und Speicherdauer gelten
  für alle EEGs und sind in den allgemeinen Teil gewandert; im Teil der EEG bleiben
  Verantwortlicher, Netzbetreiber und Ausleseeinheit. Neu: Verantwortlicher für Website und
  allgemeines Kontaktformular ist der Plattformbetreiber.
- AGB, Statuten, Widerruf, Preisliste: kurzer allgemeiner Hinweis mit Links zu Kontakt,
  Impressum und Datenschutz der Plattform vor der Auswahl.
- Kontaktformular als gemeinsamer Baustein (`partials/contact_form.php`, `handleContactForm()`).
- Migration `database/migrate_20261108b.sql` (Dokumentart „kontakt“).

### Messe-Demo: Einspeisung nach echtem Wetter, „aktuell keine Einspeisung“ statt 0 W (08.11.2026)
Patrick: im November bei Nebel zeigte die Simulation mittags 11-12 kW Einspeisung -- jeder, der
rausschaut, sieht, dass das nicht stimmen kann. Und „0 W“ wirkt, als wäre etwas kaputt.
- Simulierte PV-Einspeisung (`mqtt-subscriber/main.py`) rechnet jetzt mit der aktuellen
  Einstrahlung von Open-Meteo (alle 10 min, kein API-Schlüssel) und dem echten Sonnenstand
  (heute in Feldkirchen ca. 07:00-16:35 statt fix 06-20 Uhr). Bei Nebel zusätzlich gedrosselt,
  nachts exakt 0 W ohne Rauschen. Ohne Wetterdaten: vorsichtige Schätzung aus dem Sonnenstand.
- Standort einstellbar über `MESSE_DEMO_LAT`/`MESSE_DEMO_LON` (`.env`), Standard Feldkirchen in Kärnten.
- Energiefluss, öffentliche Live-Seite und Startseite zeigen bei 0 W „aktuell keine Einspeisung“,
  die Mitglieder-Kachel „aktuell kein Bezug und keine Einspeisung“.
- Demo-Hinweis nennt die Wetterquelle (Open-Meteo.com, Quellenangabe laut deren Nutzungsbedingungen).

### Rechtstexte pro Energiegemeinschaft, Auswahlseiten, EEG ohne Ausleseeinheit (08.11.2026)
Patrick: Unterlagen, die je Energiegemeinschaft verschieden sind, soll der Obmann selbst pflegen
können -- nicht nur der Plattform-Admin. Andere EEGs schicken vielleicht nur ein Word-Dokument,
das eingebaut wird, oder wollen es selbst in der Hand haben.
- **Neue Seite `/portal/dokumente`** (Menüpunkt „Dokumente“ beim Obmann, „Rechtstexte“ beim
  Platform-Admin): Reiter für AGB, Statuten, Datenschutz (EEG-Teil), Widerruf, Impressum,
  Zustimmungen und Infoblatt. Text-Editor mit Überschriften, Listen, Fett/Kursiv und Links; Text
  aus Word lässt sich direkt einfügen, Word-Formatierungen werden entfernt. Speichern
  veröffentlicht sofort, jede Fassung bleibt im Verlauf und lässt sich wiederherstellen (oder
  zurück auf die mitgelieferte Standardfassung). Serverseitig wird jeder Text auf eine feste
  Liste erlaubter HTML-Elemente bereinigt (`sanitizeLegalHtml()`), auch beim Ausliefern.
- **Zustimmungstexte pro EEG:** der Obmann kann eine eigene Fassung der sechs Zustimmungen
  speichern (Version `<rc>-<n>`), sie gilt sofort für neue Beitritte; bereits unterschriebene
  Beitrittserklärungen behalten ihre Fassung. `/<rc>/zustimmungen` zeigt alle Fassungen.
- **Infoblatt pro EEG** als PDF hochladen (`/<rc>/infoblatt.pdf`).
- **Datenschutz zweiteilig:** Teil 1 allgemeiner Plattform-Teil (pflegt der Platform-Admin, gilt
  für alle EEGs), Teil 2 Ergänzungen der jeweiligen EEG (pflegt der Obmann). `/datenschutz` zeigt
  die EEG-Auswahl mit Suche und darunter immer den allgemeinen Teil.
- **Fußzeile:** Impressum, Statuten, Datenschutz, AGB, Widerruf, Preisliste und Kontakt führen
  jetzt auf Auswahlseiten (EEG wählen, mit Suche) statt fest auf RC108175. Barrierefreiheit ist
  plattformweit (`/barrierefreiheit`, alte Adresse leitet um).
- Alle Seiten unter `/<rc>/...` (Beitreten, Kontakt, Preisliste, Rechtstexte) funktionieren
  jetzt für jede EEG, nicht nur RC108175. Die bisherigen RC108175-Texte sind unverändert als
  Standardfassung hinterlegt (`views/legal_defaults/`), die Statuten wortgleich.
- **EEG ohne Ausleseeinheit:** neuer Schalter beim Anlegen/Bearbeiten einer EEG
  (`communities.uses_ausleseeinheit`, auch in der App-API). Ist er aus, verschwinden
  Ausleseeinheit, P1-Schlüssel, Sammelliste, ESP-/Zähler-Status, Live-Energiefluss, Live-Kacheln,
  Live-Daten-API, Messe-Demo und Preislisten-Zeile; neue Beitritte nutzen die Zustimmungsfassung
  `v2-ohne-ae` (Vollmacht ohne P1-Kundenschnittstelle).
- Kontaktseite einer EEG nutzt deren Kontakt-E-Mail/Telefon/Adresse; Nachrichten gehen an die
  Kontakt-E-Mail der EEG.
- Migration `database/migrate_20261108.sql` (Tabellen `legal_documents`, `consent_versions`,
  Spalte `communities.uses_ausleseeinheit`).

### Einstellungen in Reitern, Copyright-Zeile (08.11.2026)
Patrick: die Einstellungen sind zu unübersichtlich -- lieber Reiter zum Hin- und Herspringen
(Vorbild: seine HTL-Wahl-Seite), mit einer schönen Animation; dazu unten "© 2026 Strom für alle".
- **Admin-Einstellungen** (`/admin/mail-settings`) in vier Reitern: *Allgemein* (Testmodus/
  Echtbetrieb), *Ausleseeinheiten & MQTT*, *E-Mail (Microsoft)* (Azure, Vorschau, Vorlagen,
  Test-Mail) und *EDA*. **EEG-Einstellungen** (`/portal/settings`) in *Stammdaten & Bank*,
  *Tarif & Steuer*, *Logo & Unterschrift* und *Live-Daten-API*. Inhalte und Formulare unverändert,
  nur neu gruppiert; die Stammdaten bleiben ein einziges Formular in einem Reiter.
- Wiederverwendbare Komponente (`views/partials/tabs_nav.php`, `assets/js/tabs.js`, CSS in
  `app.css`): Unterstreichung gleitet zum aktiven Reiter, Inhalt blendet je nach Richtung von
  links/rechts ein (ohne Animation bei "Bewegung reduzieren"). Der offene Reiter bleibt nach dem
  Speichern erhalten (sessionStorage) und ist per Link adressierbar (`#email`, `#eda`, ...).
  Tastatur: Pfeiltasten, Pos1/Ende; auf dem Handy waagrecht scrollbar. Kontrast hell/dunkel AA.
- **Copyright-Zeile** "© 2026 Strom für alle" unten auf allen Portal-Seiten und in der Fußzeile
  der Website (ab 2027 automatisch "© 2026–2027").

### Sicherung aller Vorlagen als ZIP, Infoblatt neu kompiliert (08.11.2026)
Patrick: per Klick alle PDFs und LaTeX-Dateien mit dem heutigen Datum herunterladen, um sie im
OneDrive-Ordner der EEG abzulegen und bei Verlust wieder hochladen zu können.
- **Neuer Button "Sicherung herunterladen" unter `/admin/templates`** (nur Platform-Admin):
  ZIP `stromfueralle-sicherung-JJJJ-MM-TT.zip` mit gleichnamigem Ordner, darin jede verwaltete
  Datei in der gerade wirksamen Fassung (LaTeX-Vorlagen, Infoblatt, Logos, Hero-Banner,
  Favicon-Quelle), zusätzlich die Statuten als PDF und eine `LIESMICH.txt` (Herkunft
  individuell/Standard, Stand, Anleitung zum Wiederherstellen). Jeder Download steht im
  Audit-Log. Ein direkter Schreibzugriff auf den OneDrive-Ordner ist vom Server aus nicht möglich
  -- das ZIP wird ganz normal im Browser heruntergeladen und dort abgelegt.
- Die neue Papierformular-Vorlage `beitrittserklaerung_leer.tex` ist jetzt ebenfalls unter
  `/admin/templates` aufgeführt (herunter-/hochladbar, in der Sicherung enthalten); ein Upload
  verwirft die zwischengespeicherten PDFs sofort.
- **Infoblatt neu kompiliert** (Sitz St. Nikolai, Stand November 2026). Die beiden Grafiken
  (`icon-white.png`, `EEG Grafik.png`) wurden in voller Auflösung aus dem bisherigen PDF
  extrahiert und liegen jetzt in `docs/vorlagen/` -- das Infoblatt lässt sich damit künftig
  direkt aus dem Repo kompilieren. Auch die im Image mitgelieferte Standard-Fassung ist aktualisiert.

### Rechtsdokumente, Beitrittserklärung, Vollmacht P1 (07.11.2026)
Umsetzung des Auftrags "Rechtsdokumente, Beitrittserklärung, Vollmacht P1" (Patrick,
07.11.2026). Migration: `database/migrate_20261107.sql`; Update-Schritte siehe
`docs/BETRIEBSHANDBUCH.md` (Eintrag 07.11.2026).

**Zustimmungstexte: eine einzige Quelle.** Offline-Formular, Online-Formular und Online-PDF
hatten drei verschiedene Textfassungen. Jetzt steht der Wortlaut aller sechs Zustimmungen
ausschließlich in `webapp/src/consent_texts.php`, versioniert (`v2` aktuell, gültig ab
07.11.2026; `v1-online`/`v1-offline` als bisherige Fassungen), je mit Kurz- und Langfassung,
Platzhalter für RC-Nummer und Vereinsname aus den EEG-Stammdaten.
- **Online-Formular:** unter jeder Checkbox steht die vollständige Langfassung (vorher nur die
  Kurzfassung). Die angezeigte Version geht mit; wurden die Texte geändert, während das Formular
  offen war, werden die Haken zurückgesetzt und die neue Fassung angezeigt.
- **Online-PDF:** Kurzfassung DER Fassung, die der jeweilige Antrag akzeptiert hat (alte Anträge
  zeigen weiter den damals gezeigten Text), darunter Versionshinweis mit Datum und Links auf
  Zustimmungen, Statuten, AGB, Preisliste und Datenschutz.
- **Neue Seite `/rc<RC>/zustimmungen`:** vollständiger Wortlaut aller Fassungen.
- **Gespeichert wird die akzeptierte Fassung** (`consent_version` an Antrag und Mitglied).
  Bestand per Migration: Online-Anträge und daraus aufgenommene Mitglieder -> `v1-online`, alle
  übrigen Mitglieder -> `v1-offline`. Niemand wird angeschrieben oder zu etwas aufgefordert.
- Ein Test (`tests/consent_texts_test.php`) schlägt fehl, sobald der Wortlaut wieder in einer
  Vorlage oder View fest eingetragen wird.

**Vollmacht v2 mit P1-Passus** (Freischaltung der Kundenschnittstelle samt zählerspezifischem
Schlüssel), **Datenschutz-Punkt als Kenntnisnahme** statt Einwilligung (Rechtsgrundlage
Art. 6 Abs. 1 lit. b/c/f DSGVO), AGB-Punkt mit Hinweis auf die verpflichtende Ausleseeinheit.

**Offline-Beitrittserklärung wird jetzt von der Plattform erzeugt** (`/rc<RC>/beitrittserklaerung.pdf`,
neue latex-service-Vorlage `beitrittserklaerung_leer.tex`, Langfassung aus derselben Quelle,
Logo als Vektorgrafik, passt auf eine Seite). Ersetzt die statische
`docs/vorlagen/Beitrittserklaerung.tex` bzw. das daraus kompilierte PDF; die alte Adresse leitet
weiter. Korrigiert: Sitz **St. Nikolai** (vorher "Feldkirchen in Kärnten"), Datenschutz-Link mit
RC-Nummer, neue Kopfzeile ("per E-Mail ... oder persönlich abgeben. Online-Beitritt:
stromfueralle.at/beitreten"). Die Statuten blieben unverändert.

**SEPA-Mandat:** fehlender Satz "Ich erkläre ausdrücklich, hinsichtlich des angegebenen Kontos
berechtigt zu sein, ein SEPA-Lastschrift-Mandat zu erteilen." ergänzt -- auch im Online-Formular,
wo bisher gar kein Mandatstext stand. Gemeinsame Quelle `sepaMandateText()`.

**Bugfix Zeitzone:** Im PDF stand "Online eingereicht 19:59", beim SEPA-Mandat aber "21:59".
Ursache: `sepa_signed_at` wurde als Ortszeit OHNE Zeitzone geschrieben (`date('Y-m-d H:i:s')`),
Postgres las das als UTC. Jetzt `now()` wie bei `signed_at`; die Migration korrigiert bestehende
Werte, die genau um 0,5-2,5 h abweichen. Derselbe Fehler steckte im Ablaufdatum von API-Keys
(jetzt mit Zeitzonen-Offset). Neue Hilfsfunktion `fmtVienna()` formatiert DB-Zeitstempel
ausdrücklich in Europe/Vienna; zusätzlich `date_default_timezone_set()` im Bootstrap.

**Bugfix IP-Adresse:** Gespeichert wurde immer `172.19.0.3` (Traefik). Neue Funktion
`clientIp()`: wertet `X-Forwarded-For` nur aus, wenn die Verbindung von einem vertrauenswürdigen
Proxy kommt, und liest ihn von rechts (der erste Eintrag ist vom Client fälschbar), Rückfall auf
`X-Real-IP`/`REMOTE_ADDR`. Traefik übernimmt die Header jetzt vom nginx-Proxy
(`forwardedHeaders.trustedIPs`, Variable `TRUSTED_PROXY_IP`, Standard 10.0.0.144). Gilt für
Beitrittserklärung, Vertragsunterschriften und das Login-Rate-Limit (das zählte bisher alle
Besucher unter derselben Traefik-IP). Bestehende Datensätze bleiben unverändert.

**AGB:** § 2 neu (Voraussetzungen, Beitritt online/schriftlich, Anmeldung beim Netzbetreiber
per Vollmacht, Pflicht zur Ausleseeinheit), § 7 Abs. 2 (Freischaltung durch Mitglied oder per
Vollmacht durch die EEG), neuer Abs. 7 (Folgen bei Nichtbetrieb). Stand 7. November 2026.
**Datenschutzerklärung:** zählerspezifischer P1-Schlüssel (Zweck, verschlüsselte Speicherung,
Zugriff, Löschung), Kärnten Netz als Herkunft. Stand 7. November 2026.

**P1-Schlüssel je Zählpunkt** (neu, gab es noch nicht): 32 Hex-Zeichen, verschlüsselt gespeichert
(`encryptSecret()`, Schlüssel aus `APP_SECRET`). Nur Obmann/Admin sehen und bearbeiten ihn
(Mitgliedsdetail -> Zählpunkt -> "P1-Schlüssel"); Anzeigen erst auf Klick, jeder Abruf im
Audit-Log. Mitglieder sehen nur "hinterlegt: ja/nein" (Dashboard und App-API). Beim Austritt
löscht ein DB-Trigger den Schlüssel automatisch. **Sammelliste P1-Freischaltung** (CSV, Button in
der Mitgliederliste): alle aktiven Zählpunkte ohne Schlüssel mit Name, Anschrift, Zählpunkt-,
Zählernummer, Beitrittsdatum und ob die erteilte Vollmacht P1 bereits umfasst (erst ab `v2`).
Spalten zentral in `p1SammellisteColumns()`, damit sich das Format leicht an die noch
ausstehenden Vorgaben von Kärnten Netz anpassen lässt.

**Generische Dokument-Pfade:** `/datenschutz`, `/agb`, `/statuten`, `/preisliste`, `/widerruf`,
`/impressum`, `/barrierefreiheit` zeigen eine Auswahlseite aller aktiven EEGs (mit Suchfeld,
keine automatische Weiterleitung). Unbekannte Dokumente -> 404.

**Beitrittsseiten:** Hinweis auf die verpflichtende Ausleseeinheit (AGB § 7, ca. € 30,–, in
Entwicklung) auf `/beitreten` und `/rc<RC>/beitreten`, Suchfeld auf `/beitreten`, Download des
Papierformulars auf `/rc<RC>/beitreten`.

### Fix: Weißer Kasten um das Icon in Safaris Adressleisten-Vorschlägen/Favoriten (02.11.2026)
Patrick, extra in einem privaten Tab getestet (um Caching auszuschließen) und mit Chrome
verglichen: "in Chrome wird es richtig angezeigt" -- nur in Safari zeigte die
Adressleisten-/Verlaufs-Vorschlagszeile weiterhin einen weißen Kasten ums Logo, obwohl
favicon.ico/-16/-32/icon-192/icon-512 nachweislich transparent sind (per `curl` geprüft:
Alpha-Kanal vorhanden, Eckpixel komplett durchsichtig).

**Ursache:** Safari verwendet für diese größeren Vorschau-Kacheln (Adressleisten-Vorschläge,
Favoriten, "Zum Home-Bildschirm") nicht das kleine `favicon.ico`, sondern IMMER das größere
`apple-touch-icon.png` -- unabhängig von dessen eigener Transparenz. Dieses wird aber von
`generateFaviconAssets()` bewusst undurchsichtig erzeugt (iOS füllt transparente Bereiche beim
"Zum Home-Bildschirm hinzufügen" sonst selbst mit Schwarz, siehe Kommentar im Code) und war
bisher auf reines Weiß geflättet -- das stach im Dark Mode wie ein kaputter/transparenter
Platzhalter hervor.

**Fix:** Nicht mehr auf Weiß geflättet, sondern auf dasselbe dunkle Neutral, das auch das
übrige Dark-Theme der Seite für Eingabefelder/Code verwendet (`#0f172a`, siehe `app.css`).
Komplett transparent lassen ging NICHT (iOS-Einschränkung, siehe oben) -- die naheliegende
Alternative Marken-Grün (`#16a34a`) wurde VERWORFEN, nachdem eine Kontrastprüfung zeigte: das
Logo selbst ist ein ähnlicher Grünton, Kontrast zu Marken-Grün nur 1,01:1 (praktisch
unsichtbar) gegenüber 5,49:1 beim gewählten dunklen Neutral. `generateFaviconAssets()` sowie
die mitgelieferte Standard-Fassung (`webapp/assets-default/apple-touch-icon.png`) entsprechend
angepasst.

**Wichtig für den Server:** Wie beim LaTeX-Vorlagen-Vorfall vom 18.10.2026 (siehe weiter oben
in dieser Datei) überdeckt ein bereits einmal hochgeladenes/generiertes `apple-touch-icon.png`
im persistenten Volume (`/opt/eeg/latex-templates/apple-touch-icon.png`) jeden Code-Deploy --
ein reines `git pull && docker compose up -d --build` ändert an der bereits generierten Datei
NICHTS. Nach diesem Deploy entweder die Favicon-Quelle unter `/admin/templates` einmal neu
hochladen (regeneriert alle Favicon-Dateien inkl. des neuen apple-touch-icon.png automatisch)
ODER `/opt/eeg/latex-templates/apple-touch-icon.png` auf dem Server löschen (dann greift die im
Image mitgelieferte, jetzt korrigierte Standard-Fassung).

### Bugfix: Rohes SVG-Markup statt Häkchen-Icon bei "Eingezogen"/"Überwiesen" (01.11.2026)
Patrick, Screenshot aus `/portal/billing/invoices`: bei Rechnungen mit Zahlungsstatus
"Eingezogen"/"Überwiesen" stand in der Zahlung-Spalte der rohe SVG-Code
(`<svg class="icon" ...><use href="...#ph-check"></use></svg> Überwiesen`) statt des
Häkchen-Icons.

**Ursache:** `$paymentMeta['ueberwiesen']`/`['eingezogen']` bauen ihr Label aus
`icon('check') . ' Überwiesen'` zusammen (`icon()` liefert fertiges SVG-HTML). Die Ausgabe
dieses Labels wurde aber zusätzlich durch `htmlspecialchars()` geschickt -- das maskiert das
enthaltene SVG-HTML zu sichtbarem Text, statt es zu rendern. Alle anderen Icon-Ausgaben in
derselben Datei (z. B. die "Versendet"-Badge direkt darüber) werden bewusst OHNE
`htmlspecialchars()` ausgegeben, genau weil sie trusted HTML (aus `icon()`) enthalten, nicht
rohen Nutzertext.

**Fix:** `htmlspecialchars()` beim Badge-Label entfernt (`billing_invoices.php`). Unbedenklich,
auch im Fallback-Zweig (`$paymentMeta[$ps] ?? [$ps, 'gray']`): `payment_status` hat einen
harten DB-Constraint (`invoices_payment_status_check`, nur `offen`/`eingezogen`/`ueberwiesen`/
`fehlgeschlagen`), der Fallback ist also mit echten Daten nie erreichbar.

### Bugfix: Privater Netzbezug reiner Einspeiser floss in Community-Live-Summe ein (01.11.2026)
Patrick, am Beispiel seines Vaters (reiner Einspeiser in der EEG, kein Bezugsvertrag -- bezieht
seinen eigenen Strom ganz normal und direkt von der Kelag, nie über die Energiegemeinschaft):
"Wenn er mal aus dem Netz bezieht, wird das eigentlich auch auf der Plattform angezeigt? Das darf
ja gar nicht angezeigt werden."

**Ursache:** Ein bidirektionaler Smart-Meter misst an einem reinen Einspeise-Zählpunkt
(`metering_points.type = 'producer'`) trotzdem echte `power_bezug_w`-Werte, sobald das Haus
mehr verbraucht als die PV gerade liefert -- technisch korrekt, aber dieser Bezug kommt privat
von dessen eigenem Energieversorger, nie über die EEG. Alle Live-Anzeige-Aggregationen
(`communityLivePower()`, der Fallback-Query von `/api/live/:slug`, und vor allem
`refresh_live_stats_for_community()` im mqtt-subscriber, dessen vorberechnete Werte fast immer
tatsächlich gelesen werden) summierten `power_bezug_w` bisher über ALLE Zählpunkte einer
Community, ohne nach `type` zu unterscheiden -- der private Bezug eines reinen Einspeisers
floss dadurch in jede Community-weite Bezugssumme (Obmann-Dashboard, öffentliche Live-Anzeige,
`/api/v1/live`) ein und suggerierte fälschlich, er würde über die EEG laufen.

**Fix:** Dieselbe Unterscheidung wie in `Billing::generateDrafts()` (die Abrechnung selbst war
nie betroffen, da EDA-basiert und schon immer korrekt nach `mp_type IN ('consumer','prosumer')`
für Bezug bzw. `IN ('producer','prosumer')` für Einspeisung filtert) jetzt auch bei der
Live-Anzeige: `power_bezug_w` zählt nur noch für Zählpunkte vom Typ `consumer`/`prosumer`,
`power_einspeisung_w` nur für `producer`/`prosumer`. Die eigene "Aktuelle Leistung"-Kachel eines
Mitglieds (`memberCurrentNetPowerW()`, `/portal/api/current-power`, der `own`-Teil von
`/api/v1/live`) bleibt bewusst unverändert -- dort sieht ein Mitglied nur seine eigenen,
echten Zählerdaten, ohne jede Zuordnung zur EEG, das ist korrekt und nicht irreführend.

### API: `/api/v1/live` liefert jetzt "zaehlerdaten" (eigene) und "gemeinschaft" (EEG-relevante) getrennt (01.11.2026)
Patrick: "Weiteres können wir umsetzen, dass jeder Kunde über die API-Schnittstelle die
Möglichkeit hat, seine Live-Daten ... auszulesen ... Auch wenn ein Kunde jetzt nur einspeist,
kann er seine Bezugsleistung trotzdem über die API-Schnittstelle abrufen: einmal seine
wirklichen Zählerdaten, einmal die Daten über die Energiegemeinschaft."

Bei einem persönlichen Mitglied-API-Key (`member_api_keys`, über `/portal/my/api-keys`
erzeugt) liefert `GET /api/v1/live` jetzt zusätzlich zu den bisherigen Top-Level-Feldern zwei
neue Objekte:
- `zaehlerdaten`: die echten, unveränderten Messwerte des eigenen Zählers (`bezug_w`,
  `einspeisung_w`, plus neu `energy_bezug_wh`/`energy_einspeisung_wh` -- die aktuellen
  Zählerstände) -- unabhängig vom Vertrag, weil ein bidirektionaler Smart-Meter physikalisch
  misst, egal was vereinbart ist.
- `gemeinschaft`: dieselben vier Werte, aber nur soweit sie tatsächlich über die
  Energiegemeinschaft laufen -- dieselbe Unterscheidung wie im gleichzeitigen
  Live-Anzeige-Bugfix oben (`type IN ('consumer','prosumer')` für Bezug, `IN ('producer',
  'prosumer')` für Einspeisung). Bei einem reinen Einspeiser ist `gemeinschaft.bezug_w` also
  bewusst immer 0, selbst wenn `zaehlerdaten.bezug_w` gerade echten privaten Netzbezug zeigt --
  genau die Unterscheidung, die Patrick für seinen Vater wollte.

Bestehende Top-Level-Felder (`bezug_w`/`einspeisung_w`) unverändert (= weiterhin die eigenen,
unveränderten Zählerdaten) -- rückwärtskompatibel für bestehende Node-RED-Skripte. Bei einem
Community-weiten Key (Obmann/Platform-Admin, kein `member_id`) sind beide neuen Felder `null`.

**Bewusst nicht Teil dieser Änderung:** Blind-/Scheinleistung/-energie. Patricks
Architektur-Entscheidung dazu: EEG-relevante Daten (Wirkleistung/Wirkenergie) weiterhin per
MQTT, alles andere für lokale Anwendungen künftig direkt vom ESP über eine eigene, neue
HTTP-API am Gerät selbst -- nicht über die Plattform. Details, offene Hardware-Fragen (ob das
Telegramm diese OBIS-Werte überhaupt enthält) und Status: `docs/ESP_IDEEN.md`, Punkt 7.

### Nav-Reihenfolge: Anmelden vor Informieren und Beitreten (01.11.2026)
Patrick: "erst den Anmeldebutton, dann 'Informieren', 'Beitreten'". Reihenfolge in
`layouts/base.php` getauscht -- gilt einheitlich für Desktop-Navbar und Hamburger-Menü (beide
nutzen dieselbe Markup-Reihenfolge).

### Hamburger-Menü: Nachbesserung (01.11.2026, gleicher Tag)
Patrick nach dem ersten Hamburger-Menü-Wurf: "sieht schon gut aus", vier konkrete
Nachbesserungen gewünscht:

- **Theme-Umschalter bleibt immer sichtbar neben dem Hamburger-Icon**, statt im aufklappbaren
  Menü zu verschwinden. Dafür jetzt außerhalb von `#main-nav` in einem neuen Wrapper
  `.navbar-controls`, der ihn zusammen mit Nav und Hamburger-Button hält -- auf Desktop ändert
  sich dadurch visuell nichts (Umschalter sitzt weiterhin direkt vor den Nav-Links).
- **Dropdown statt volle-Breite-Liste:** `#main-nav` ist mobil jetzt `position:absolute`
  (nimmt am Seitenlayout gar nicht mehr teil), rechtsbündig unter dem Hamburger-Button
  verankert, `width: min(62vw, 300px)` -- "ein bisschen nach links, bis zur Mitte des
  Bildschirms, aber nicht über die ganze Breite". Buttons darin wieder in natürlicher Breite
  statt gestreckt.
- **Schwebt halbtransparent über dem Seiteninhalt** ("soll über das Bild drübergehen"):
  `rgba(...,.88)`-Hintergrund mit `backdrop-filter: blur(10px)`, eigene Dark-Mode-Variante.
  Ein-/Ausklappen per `opacity`/`transform`-Übergang (ein `display`-Sprung lässt sich nicht
  animieren) -- "visibility" mit verzögertem Transition-Ende sorgt dafür, dass das unsichtbare
  Menü im geschlossenen Zustand keine Klicks mehr abfängt.
- **Schließt sich automatisch beim Scrollen** -- ein offenes, schwebendes Dropdown, das beim
  Scrollen stehen bleibt, würde verdecken, wo auf der Seite man gerade ist.

Per Playwright bei 390px Viewportbreite über einem simulierten Hero-Hintergrund verifiziert:
Transparenz/Weichzeichner sichtbar, kein horizontaler Overflow, automatisches Schließen beim
Scrollen bestätigt, Light- und Dark-Mode geprüft.

### Hamburger-Menü für die mobile Navbar (01.11.2026)
Patrick, per Handy-Screenshot: "Live-Anzeige"/"Kontakt"/Hell-Dunkel-Umschalter/"Informieren und
Beitreten"/"Anmelden" brachen mobil auf bis zu drei Zeilen um -- "sieht noch nicht so
professionell aus". Auf Nachfrage ("sollen wir etwas weglassen oder was soll ich machen")
empfohlen: Hamburger-Menü statt Weglassen oder Umbrechen, bestätigt.

- Neuer Button (nur mobil sichtbar, `≤640px`) neben dem Logo, öffnet/schließt `#main-nav` als
  volle-Breite-Liste darunter statt es dauerhaft umbrechen zu lassen -- Logo + Button bleiben
  dabei immer in einer Zeile. Icon wechselt zwischen Liste/X (gleiches Muster wie der
  Mond/Sonne-Umschalter: beide Icons immer im DOM, CSS blendet je nach Klasse das passende ein).
  Klick außerhalb des geöffneten Menüs schließt es wieder.
- Auf Desktop (`>640px`) unverändert wie bisher -- Button ist dort unsichtbar, Nav-Links
  bleiben inline in der Kopfzeile.
- Bewusst nur `layouts/base.php` (öffentliche Marketing-Seiten) angefasst, nicht
  `layouts/portal.php` -- der Portal-Bereich hat mit dem Sidebar-Toggle bereits ein eigenes,
  funktionierendes mobiles Navigationsmuster.
- Per Playwright bei 390px Viewportbreite (iPhone-Größe) verifiziert: kein horizontaler
  Overflow, sauberes Ein-/Ausklappen in Light- und Dark-Mode.

### Mitgliederzahl + Zählpunkte in der Live-Anzeige (01.11.2026)
Patrick: "wäre cool, irgendwo im Bereich unserer Energiegemeinschaft [...] Live-Daten zu sehen,
wie viele Mitglieder wir sind. Einfach die Zählpunkte auflisten und auch solche Animationen,
wie etwas hochzählt [...] bei dem Echtzeitbezug und der Einspeisung".

Die Hochzähl-Animation für Bezug/Einspeisung/Autarkie gibt es auf der Startseite ("Unser
Pilotprojekt") bereits seit Längerem (GSAP-Countup beim Scrollen ins Bild, siehe
`site-animations.js`) und funktioniert live nachweislich korrekt -- vermutlich einfach noch
nicht aufgefallen, weil der Abschnitt erst weiter unten auf der Seite liegt.

- **`/api/live/:slug`** liefert jetzt zusätzlich `member_count` (aktive, nicht-Demo-Mitglieder
  der Community -- reine Anzahl, keine Einzeldaten, DSGVO-unbedenklich für eine öffentliche
  Seite). `total_meters` (Zählpunkte) gab es als Feld bereits, wurde aber bisher nirgends
  angezeigt.
- **Startseite:** zwei neue Kacheln "Mitglieder"/"Zählpunkte" unterhalb der bestehenden
  Live-Kennzahlen, mit derselben Hochzähl-Animation beim Scrollen ins Bild.
- **`/live`-Seite:** dieselben zwei Werte als zusätzliche Stat-Cards -- bewusst OHNE
  Hochzähl-Animation, weil diese Seite alle 5 Sekunden per Intervall aktualisiert; ein Wert, der
  bei jeder kleinen Änderung erneut von 0 hochzählt, wäre unruhig statt professionell. Die
  Animation passt für einen einmaligen Reveal beim Scrollen (Startseite), nicht für einen
  fortlaufend aktualisierten Dashboard-Wert.

### "Anmelden"-Button praktisch unlesbar: zwei CSS-Spezifitäts-Bugs (01.11.2026)
Patrick, nach erneuter Google-Barrierefreiheitsprüfung + eigenem Augenschein: "der Kontrast ist
jetzt katastrophal... man sieht weder im Light- noch im Dark-Mode den Schriftzug im
Anmeldebutton". Per Live-Check (Playwright gegen stromfueralle.at) bestätigt: der Navbar-
"Anmelden"-Button zeigte tatsächlich `color: rgb(75, 85, 99)` (Light) bzw. `rgb(148, 163, 184)`
(Dark) -- NICHT das in `.btn-primary` vorgesehene Weiß.

**Ursache:** zwei CSS-Spezifitäts-Kollisionen, beide schon länger latent vorhanden:
1. `.navbar nav a { color: var(--gray-600); ... }` (Spezifität 0-1-2: eine Klasse + zwei
   Typselektoren) gewann gegen `.btn-primary { color: var(--on-color) }` (Spezifität 0-1-0) --
   CSS-Spezifität zählt Selektor-BESTANDTEILE, nicht "gefühlte" Genauigkeit. Betraf JEDEN
   `<a class="btn ...">` innerhalb der Navbar.
2. `[data-theme="dark"] a { color: #86efac; }` (eigener Fix vom 29.10.2026 für normale Links im
   Dark Mode) traf aus demselben Grund zusätzlich im Dark Mode zu, da Buttons ebenfalls
   `<a>`-Elemente sind.

Kontrastwerte: 1,51:1 (Light) bzw. 1,96:1 (Dark) -- WCAG AA verlangt 4,5:1. War schon VOR dem
Kontrast-Fix vom 29.10.2026 kaputt (2,29:1 auf dem damals helleren `--green`-Hintergrund, auch
schon unter dem Grenzwert), wurde durch das dunklere `--green-dark` als Hintergrund aber
unabsichtlich von "schlecht lesbar" zu "praktisch unsichtbar" verschärft -- der damalige Fix
hatte weißen Text für `.btn-primary` ungeprüft vorausgesetzt, statt den tatsächlich gerenderten
Wert zu messen.

**Fix:** `.navbar nav a:not(.btn)` bzw. `[data-theme="dark"] a:not(.btn)` -- Buttons bestimmen
ihre Textfarbe jetzt wieder selbst, unabhängig vom umgebenden Kontext. Der gemeinsame
`margin-left` für den Abstand zwischen den Nav-Elementen bleibt für alle `<a>`-Kinder (Links
UND Buttons) erhalten, nur Farbe/Schriftgröße sind jetzt auf reine Textlinks beschränkt.
Live via Playwright verifiziert: Button-Text jetzt in beiden Modi `rgb(255, 255, 255)` auf
`rgb(21, 128, 61)` (5,02:1).

**Beim selben Durchgang zwei weitere, unabhängig gefundene Kontrastverstöße behoben** (beim
letzten Audit übersehen, weil nur generische `a`/`.btn-primary`/`.legal .price` geprüft wurden,
nicht die Hero-spezifischen Button-Varianten):
- `.hero .btn-white` ("Live-Anzeige"): `var(--green)` auf Weiß nur 3,3:1, im Dark Mode (Hero-
  Button-Hintergrund wird dort dunkles Blaugrau statt Weiß) sogar nur 4,44:1 -- beides unter
  4,5:1. Jetzt `var(--green-dark)` (Light, 5,02:1) bzw. `#86efac` (Dark, 10,42:1).
- `.hero .btn-outline` ("Anmelden" im Hero): transparenter Button direkt auf dem Hero-FOTO --
  Kontrast hing dadurch vom jeweils hochgeladenen Bild an exakt dieser Stelle ab (z.B. ein
  helles Pflaster/heller Himmel), nicht zuverlässig vorhersagbar. Jetzt ein dunkler
  Scrim-Hintergrund (60% Deckkraft) direkt hinter dem Button statt nur transparent -- rechnerisch
  verifiziert: selbst im theoretisch schlechtesten Fall (Bildinhalt an der Textstelle reinweiß)
  bleiben noch 5,7:1 Kontrast, unabhängig vom tatsächlichen Bildinhalt.

Alle vier Fixes zusätzlich per Playwright-Screenshot (Light/Dark, inkl. eines bewusst
weißen Worst-Case-Hero-Hintergrunds) visuell bestätigt.

### Favicon mit transparentem Hintergrund + eigener Upload (30.10.2026)
Patrick: das Favicon (Browser-Tab-Icon) hatte einen weißen quadratischen Hintergrund -- sticht
im Dark Mode des Browsers unschön ab. Wunsch: ein Upload-Feld, über das sich ein Bild ohne
Hintergrund hochladen lässt, damit es in Hell- und Dunkelmodus gut aussieht.

- **Standard-Favicon jetzt transparent.** Gleicher Blitz-Icon-Ausschnitt wie bisher, aber der
  bis dahin durchgehend weiße Hintergrund (das Quell-Logo hatte selbst keine echte Transparenz)
  ist jetzt entfernt -- wirkt ohne jedes weitere Zutun sofort nach dem Deploy.
- **Eigener Favicon-Upload** unter `/admin/templates` ("Favicon / Browser-Tab-Icon") --
  gleiches Drag&Drop-Prinzip wie Logo/Hero-Banner/Infoblatt. Aus der hochgeladenen Quellgrafik
  werden alle benötigten Größen automatisch erzeugt (`favicon.ico`, 16px/32px, Apple-Touch-Icon
  180px, Android/PWA-Icons 192px/512px) -- `generateFaviconAssets()`/`buildIcoFromPngs()` in
  `index.php`, läuft einmalig beim Upload, nicht bei jedem Seitenaufruf.
- **apple-touch-icon.png bewusst weiterhin undurchsichtig** (auf Weiß geflättet): iOS füllt
  transparente Bereiche beim Hinzufügen zum Home-Bildschirm selbst mit Schwarz statt sie
  durchscheinen zu lassen -- anders als im Browser-Tab, wo Transparenz überall gut funktioniert.
- **Technisch:** `favicon.ico`/`favicon-16.png`/`favicon-32.png`/`apple-touch-icon.png`/
  `icon-192.png`/`icon-512.png` sind jetzt PHP-Routen statt echter statischer Dateien unter
  `webapp/public/` (gleiches Muster wie `/logo-:variant.png`/`/hero-banner-image`) -- sonst
  würde nginx sie weiterhin direkt ausliefern und ein Admin-Upload hätte nie sichtbaren Effekt.
  Inklusive der am 29.10.2026 gefundenen Expires/Pragma-Absicherung von Anfang an mit dabei.

### Logo/Hero-Banner luden bei jedem Seitenaufruf neu (29.10.2026)
Patrick, nach dem Deploy des PageSpeed-Audits: "das Logo oben in der Kopfzeile lädt die ganze
Zeit lang langsamer nach bei jedem Aufruf" + allgemein spürbar langsamere Navigation zwischen
Seiten (Preisliste, Datenschutz, AGBs).

**Ursache:** `Auth::start()` (läuft vor JEDER Route in `index.php`) ruft `session_start()`
auf -- PHPs Standard-Session-Cache-Limiter "nocache" setzt dabei automatisch `Expires: Thu, 19
Nov 1981...` (ein Datum in der Vergangenheit) und `Pragma: no-cache`, BEVOR die eigentliche
Route läuft. `header('Cache-Control: ...')` in den Logo-/Hero-Banner-Routen ERSETZT zwar den
vorherigen Cache-Control-Wert (PHP ersetzt gleichnamige Header standardmäßig), Expires/Pragma
sind aber ANDERE Headernamen und blieben bestehen -- viele Browser werten diese
widersprüchlichen, bereits abgelaufenen Werte trotz des eigentlich cachefreundlichen
Cache-Control aus und laden die Datei dadurch bei jedem Seitenaufruf neu. Betraf
`/logo-:variant.png` (jede Seite, da im Header eingebunden) und `/hero-banner-image` --
vermutlich der eigentliche, nie behobene Grund hinter dem bereits am 02.10.2026 dokumentierten
"Bild braucht lange, bis es geladen wird" (der damalige Fix mit langem Cache-Control allein
reichte offenbar nicht konsequent).

**Fix:** `header_remove('Expires')`/`header_remove('Pragma')` vor dem eigenen
`Cache-Control` in allen betroffenen Routen (`/logo-:variant.png`, `/hero-banner-image`,
Mitglieds-/Nutzer-Profilbilder im Portal). Isoliert gegen PHPs Session-Cache-Limiter-Verhalten
verifiziert (vorher: Expires/Pragma trotz gesetztem Cache-Control weiterhin in der Antwort;
nachher: sauber entfernt).

Die allgemein langsamere Navigation zwischen den Rechtsseiten ist damit NICHT erklärt -- das
betrifft HTML-Seiten, die bewusst nicht gecacht werden sollen, und war mit hoher
Wahrscheinlichkeit nur der kalte Start direkt nach `docker compose up -d --build` (PHP-OPcache,
Redis-/DB-Verbindungen müssen sich erst neu aufbauen) -- sollte sich von selbst erledigt haben.

### PageSpeed-Insights-Audit (Performance, Barrierefreiheit, KI-Lesbarkeit)
Patrick, 29.10.2026: echten Lighthouse-Bericht (pagespeed.web.dev) für stromfueralle.at geteilt
-- Mobile-Performance 75/100, Desktop 88/100, Barrierefreiheit 91/100. Konkrete Funde behoben:

- **Hero-Banner-Foto: 1,91 MB → 244 KB.** Größter Einzelposten ("Bildübermittlung verbessern --
  geschätzte Einsparung von 1.830 KiB", Hauptursache für LCP >12s auf Mobile). Die unter
  `/admin/templates` hochgeladene `hero-banner.jpg` war trotz Dateiendung/Content-Type in
  Wahrheit ein verlustfrei kodiertes PNG (1600x640px) -- der frühere rect-crop.js-Fix
  (09.10.2026, Export als JPEG) wirkt nur auf NEUE Uploads über den Zuschneide-Dialog, nicht auf
  diese schon vorher hochgeladene Datei. Jetzt serverseitig abgesichert: `/hero-banner-image`
  erkennt und konvertiert bei Bedarf automatisch zu JPEG (Qualität 82, max. 1920px Breite,
  Ergebnis gecacht neben dem Original) -- unabhängig vom tatsächlichen Upload-Format, auch für
  die schon vorhandene Datei, ohne dass Patrick etwas erneut hochladen muss.
  **Nachbesserung (gleicher Tag):** Direkt nach dem Deploy lieferte `/hero-banner-image` HTTP
  500, das Hero-Foto verschwand komplett -- die `gd`-PHP-Extension (für `imagecreatefromstring()`
  & Co.) war im `webapp`-Container nie installiert (`webapp/Dockerfile` installierte bisher nur
  pdo/pdo_pgsql/curl/zip/redis). Ein Aufruf einer undefinierten Funktion ist ein Fatal Error, den
  `@` nicht unterdrückt -- anders als die übrigen `@`-abgesicherten Stellen in derselben
  Funktion. Jetzt behoben: `gd` (inkl. JPEG/PNG-Unterstützung über `libjpeg-turbo`/`libpng`/
  `freetype`) im Dockerfile ergänzt, UND zusätzlich eine harte `function_exists()`-Absicherung
  im Code selbst -- fehlt die Extension aus irgendeinem Grund doch (z.B. bei einem Deploy ohne
  frisches Image), liefert die Route das Originalbild unverändert aus, statt die ganze Seite mit
  HTTP 500 abzureißen.
- **Fehlendes `<main>`-Element ergänzt** (Best-Practices-Fehler "Dokument hat keine
  Hauptmarkierung") in `layouts/base.php`.
- **WCAG-Kontrastverstöße behoben** ("Kontrastverhältnis von Hintergrund- und Vordergrundfarben
  ist nicht ausreichend"): die Markenfarbe `--green` (#16a34a) hat auf Weiß nur 3,3:1 Kontrast,
  WCAG AA verlangt für normal großen Text 4,5:1 -- betraf Links, Preisangaben in Tabellen und den
  "Anmelden"-Button. Für diese Fälle jetzt `--green-dark` (#15803d, 5,02:1 auf Weiß); im Dark
  Mode kippt das Verhältnis (green-dark auf dunklem Hintergrund nur ~2,9-3,6:1) -- dort greift
  wie beim bestehenden `.badge-green`/`.alert-success`-Muster das helle `#86efac`.
  `--green` bleibt unverändert für großen/fetten Text (Kennzahlen, Icons), wo nur 3:1 nötig ist.
- **`llms.txt` ergänzt:** Lighthouse hat seit Kurzem eine eigene "Agentisches Browsing"-Kategorie
  mit einer dedizierten Prüfung dafür -- vorherige Einschätzung (SEO-Audit 24.10.2026, geringe
  Praxisrelevanz) damit überholt. WebMCP und `ai-catalog.json` (ebenfalls Teil dieser neuen
  Kategorie) bewusst NICHT umgesetzt -- beide noch zu experimentell/unklar dokumentiert.

### Behoben (Mobile-Darstellung, Preisangabe)
Patrick, 24.10.2026, per Screenshot: "muss rauszoomen, um alle Funktionen zu sehen" + "vom Rand
wischen" auf dem Handy, Mond/Sonne-Symbol nicht auf Höhe der übrigen Nav-Buttons, Preis der
Ausleseeinheit uneinheitlich (Preisliste 30 €, Startseite/AGB noch 20 €).

- **Preis der Ausleseeinheit vereinheitlicht:** Startseite und AGB zeigten noch "ca. € 20,–",
  obwohl die Preisliste schon länger "ca. 30,00 €" ausweist -- beide Stellen jetzt auf 30 €
  korrigiert.
- **Mond/Sonne-Umschalter auf halber Höhe zu den Nav-Links.** `.navbar nav` hatte entgegen dem
  Anschein kein `display:flex` -- `<button>` und `<a>` liefen als normale Inline-Elemente
  nebeneinander, deren Boxen sich je nach UA-Default-Styling nicht automatisch auf derselben
  Grundlinie treffen. Nebeneffekt des Fixes: eine seit längerem vorhandene, aber bisher
  wirkungslose `@media`-Regel (flex-wrap/justify-content fürs mobile Umbrechen) griff dadurch
  auch noch nie -- jetzt schon.
- **Mobile: Seite musste rausgezoomt/seitlich gescrollt werden, um alles zu sehen.** `html`/`body`
  hatten keinerlei Schutz gegen horizontalen Overflow -- ein einzelnes zu breites Element (langer
  Text im EEG-/Rollen-Auswahl-`<select>`, eine Tabelle ohne eigenen Scroll-Container) zog dadurch
  die GESAMTE Seite in die Breite. Jetzt `overflow-x: hidden` auf `html`/`body` als globaler
  Schutz, zusätzlich: Tabellen bekommen auf Mobile einen eigenen horizontalen Scroll-Bereich
  (`display:block; overflow-x:auto`, Spaltenausrichtung dabei bewusst NICHT über `thead`/`tbody`
  erzwungen -- das hätte zwei getrennte, unabhängig spaltenbreite Tabellen-Kontexte erzeugt und
  Kopf-/Datenzeilen gegeneinander verschoben, lokal mit einem Playwright-Rendertest verifiziert);
  der EEG-/Rollen-Auswahl-`<select>` im Portal-Header ist jetzt zusätzlich per `max-width`
  begrenzt.

### SEO & Rechtliches (DACH-Pflichtangaben)
Patrick, 24.10.2026: Checkliste typischer Pflicht-/Standardangaben für Websites in Österreich/
Deutschland geprüft und umgesetzt, soweit es sich um Code-/Content-Änderungen handelt.

- **Favicon.** Aus dem Blitz-Icon-Teil des Logos ausgeschnitten (`webapp/public/assets/images/
  logo.png`) und in mehreren Größen erzeugt -- `favicon.ico` (16/32px als PNG-in-ICO),
  `favicon-16.png`/`favicon-32.png`, `apple-touch-icon.png` (iOS), `icon-192.png`/`icon-512.png`
  + `site.webmanifest` (Android/PWA "Zum Startbildschirm hinzufügen"). Vorher existierte gar kein
  Favicon.
- **Meta-Description, Canonical-URL, Open-Graph/Twitter-Card auf jeder Seite.** Neues
  `$pageDescription`-Muster in `webapp/src/views/layouts/base.php` (gleiches Prinzip wie das
  bestehende `$pageTitle`) -- jede öffentliche Seite setzt jetzt eine eigene, inhaltlich
  passende Beschreibung; ein generischer Fallback greift, falls doch einmal vergessen. Neues
  eigenes Vorschaubild (`assets/images/og-image.png`) für die Linkvorschau beim Teilen (WhatsApp,
  Slack, Facebook, Twitter/X). Rein transaktionale Seiten (Login, Passwort-Reset, 404,
  Beitritts-Formular, Portal-Bereich) bekommen zusätzlich `<meta name="robots" content="noindex,
  nofollow">`, damit sie nicht in Suchergebnissen landen.
- **Sitemap.xml**, neu unter `/sitemap.xml`, verlinkt zusätzlich in `robots.txt`
  (`Sitemap: https://stromfueralle.at/sitemap.xml`).
- **Widerrufsbelehrung** (`/rc108175/widerruf`, neu) für den Online-Beitritt über das
  Beitrittsformular -- Fernabsatzvertrag gemäß Fern- und Auswärtsgeschäfte-Gesetz (FAGG),
  orientiert am gesetzlichen Muster (Anlage 1 zu § 4 Abs. 1 FAGG) inkl. Muster-Widerrufsformular.
  Im Beitrittsformular selbst bei der bereits bestehenden Checkbox "Beginn vor Ablauf der
  Rücktrittsfrist" verlinkt.
- **Barrierefreiheitserklärung** (`/rc108175/barrierefreiheit`, neu) -- ehrlicher Stand (noch
  keine formelle Prüfung erfolgt), Ziel WCAG 2.1 AA, inkl. Meldemöglichkeit für Barrieren. Nennt
  explizit die bekannten Darstellungsprobleme auf mobilen Geräten als offenen Punkt.
  Beide neuen Seiten in der Footer-Navigation (`base.php`) und `sitemap.xml` verlinkt.
- **Echtes Kontaktformular** auf `/rc108175/kontakt` (zusätzlich zur bestehenden E-Mail-Adresse)
  -- auch explizit für Datenschutz-Anfragen (Auskunft/Berichtigung/Löschung) nutzbar. Versand per
  `Mailer`-Klasse (gleiche Microsoft-Graph-Anbindung wie überall sonst); schlägt der Mailversand
  fehl (z. B. Graph nicht konfiguriert), wird das nur geloggt, der Besucher sieht trotzdem die
  Erfolgsmeldung -- ein Formular-Absender darf nie an einer internen Mail-Konfiguration scheitern
  (gleiches Prinzip wie bei bestehenden internen Benachrichtigungen). Unsichtbares Honeypot-Feld
  als einfacher Spam-Schutz, zusätzlich zum ohnehin bestehenden CSRF-Schutz.
- **Bereits vorhanden und geprüft, keine Änderung nötig:** Impressum, Datenschutzerklärung, AGB
  (alle schon vollständig), keine Google Fonts (nur System-Schriften, kein externer Request),
  kein Tracking-/Statistik-Tool (daher aktuell auch kein Cookie-Banner nötig), 404-Seite,
  Alt-Texte für Bilder (gute Abdeckung, rein dekorative Bilder korrekt mit `alt=""`).
- **Noch offen:** AVV (Auftragsverarbeitungsvertrag) ist kein Website-Element, sondern ein
  Vertrag zwischen Plattformbetreiber und EEG bzw. Subdienstleistern -- organisatorisch zu
  klären, nicht im Code umsetzbar. Mobile Darstellung: bekannte Probleme laut Patrick, noch zu
  untersuchen (separater Punkt).

### Sicherheit
Alle Punkte aus einem OWASP-Audit der Login-/Session-/Berechtigungs-Architektur (13.08.2026),
umgesetzt mit dem Ziel "durchgehend sicher und funktionierend, keine Daten weg, kein Mitglied
muss sich neu registrieren" (Patrick). Jeder Punkt ist bewusst so gebaut, dass er ohne Zutun im
alten (unsicheren) Zustand weiterläuft, bis das jeweilige einmalige Setup-Skript ausgeführt
wurde -- siehe `docs/DEPLOY_OWASP_AUDIT.md` für die genaue Reihenfolge.

- **Row-Level Security greift jetzt tatsächlich (kritischster Befund).** Die Webapp verband
  bisher mit derselben Rolle, die auch Schema-Besitzer ist -- Postgres wertet
  Row-Level-Security-Policies für den Tabellenbesitzer grundsätzlich NIE aus, unabhängig von
  `FORCE ROW LEVEL SECURITY`. Die längst vorhandenen `community_isolation`-Policies griffen
  dadurch nie: ein kompromittierter Webapp-Prozess hätte Daten JEDER EEG lesen können, nicht
  nur der eigenen. Neue, eingeschränkte Laufzeit-Rolle (`scripts/db_runtime_role_setup.sh`,
  `APP_DB_USER`/`APP_DB_PASSWORD`) besitzt keine einzige Tabelle -- für sie gelten die Policies
  normal. `webapp/src/DB.php`, `eda-parser/parser.py`, `mqtt-subscriber/main.py` bevorzugen die
  neue Rolle, fallen aber automatisch auf die bisherige zurück, solange das Skript nicht
  gelaufen ist. Live an einer nativen PostgreSQL-16-Instanz verifiziert: als Tabellenbesitzer
  waren trotz gesetztem `app.community_id` Zeilen fremder Communities sichtbar (Bug bestätigt),
  als neue Rolle korrekt nur die eigenen (Fix bestätigt). Nebenbefund: `invoice_items` hatte
  `ENABLE ROW LEVEL SECURITY`, aber nie eine Policy (in `init.sql` übersehen) -- nachgetragen
  in `database/migrate_20260822.sql`, sonst wären Rechnungspositionen mit der neuen Rolle für
  jede Rechnung leer geblieben.
- **TOTP-Secrets (2FA) werden jetzt verschlüsselt gespeichert.** Lagen bisher im Klartext in
  `users.totp_secret` -- ein DB-Dump/-Leak hätte die 2FA-Codes aller Nutzer direkt kompromittiert,
  ganz ohne deren Passwort zu brauchen. Neue/geänderte Secrets werden ab sofort mit derselben
  AES-256-CBC-Funktion verschlüsselt, die schon fürs ESP-WLAN-Passwort verwendet wird
  (`encryptSecret()`). Damit bestehende 2FA-Nutzer sich nicht neu einrichten müssen: die
  Login-Prüfung (`totpSecretFromStorage()`) erkennt automatisch, ob ein gespeichertes Secret
  noch Klartext oder schon verschlüsselt ist, und funktioniert für beide -- unabhängig davon,
  ob/wann das einmalige Nachverschlüsselungs-Skript (`scripts/migrate_encrypt_totp_secrets.php`)
  bereits gelaufen ist.
- **Brute-Force-Schutz für Login und 2FA-Codeeingabe.** Bisher unbegrenzt viele Versuche möglich.
  Neue `RateLimiter`-Klasse (Redis-Zähler, 15-Minuten-Fenster) sperrt nach 5 Fehlversuchen pro
  E-Mail bzw. 20 pro IP beim Login, 5 pro Konto bei der 2FA-Codeeingabe. Fail-open bei
  Redis-Ausfall (Redis ist ohnehin schon fürs Session-Backend nötig, kein neuer Single Point of
  Failure) -- ein Ausfall sperrt niemanden versehentlich aus.
- **CSRF-Schutz für alle ~70 POST-Formulare.** Bisher nur `SameSite=Lax` auf dem Session-Cookie.
  Zentrale Prüfung in `Router::dispatch()` (ein Ort statt jedes einzelnen Handlers); das Token
  wird automatisch per kleinem Skript am Ende von `layouts/base.php`/`layouts/portal.php` in
  jedes Formular eingefügt, ohne dass ~70 View-Dateien einzeln angefasst werden mussten.
- **Redis-Passwort + `session.use_strict_mode`.** Redis (Session-Speicher) lief bisher komplett
  unauthentifiziert -- jeder mit Zugriff aufs interne Docker-Netz hätte Sessions lesen/fälschen
  können. `scripts/redis_secure_setup.sh` richtet ein Passwort ein (`REDIS_PASSWORD`), bestehende
  Sessions bleiben dabei erhalten. `session.use_strict_mode = 1` (OWASP-Härtung gegen
  Session-Fixation) ergänzt.
- **Security-Header (nginx).** `X-Frame-Options`, `X-Content-Type-Options`,
  `Referrer-Policy`, `Content-Security-Policy` (mit bewusstem `'unsafe-inline'` für
  Style/Script, da die App durchgehend auf Inline-Styles/-Scripts setzt -- ein strengeres CSP
  hätte einen großen Refactor gebraucht).
- **Optionaler Passwort-Leak-Check (HaveIBeenPwned, k-Anonymität).** Bei Passwort-Änderung
  (`/portal/password`) und -Reset (`/portal/reset-password`) wird geprüft, ob das gewählte
  Passwort in bekannten Datenlecks auftaucht (nur die ersten 5 Zeichen des SHA-1-Hashes werden
  übertragen, das Passwort selbst verlässt den Server nie). Fail-open: ist die API nicht
  erreichbar, gilt das Passwort als unbedenklich -- ein Passwort-Wechsel darf nie an einer
  externen API scheitern.
- **PHP2Shell (CVE-2026-109618/-109619, 21.10.2026) behoben.** Kritische, unauthentifizierte
  RCE-Lücke im PHP-Kern selbst (CVSS 9.2, aktiv ausgenutzt, Details siehe `docs/VORFAELLE.md`).
  Zunächst Interims-Mitigation (`webapp/docker/php.ini`: `session.upload_progress.enabled =
  Off`), da das offizielle `php:8.2-fpm-alpine`-Image die gepatchte PHP-Version erst einige
  Stunden nach Veröffentlichung auslieferte. Nach Bestätigung von PHP 8.2.35 im neu gebauten
  Image (`docker compose exec webapp php -v`) auf den echten Fix umgestellt und die
  Interims-Mitigation wieder entfernt.

### Behoben
- **Mitgliederdetails/-Dateien/-Verträge/-Avatar nach dem RLS-Fix nicht mehr auffindbar
  (Vorfall 17.08.2026).** Direkte Nebenwirkung des RLS-Fixes oben: `requireMemberAccess()` und
  mehrere Routen (`/portal/members/:id`, `/portal/members/:id/avatar`,
  `/portal/members/:id/contract/bezug`+`einspeisung`, `/portal/members/:id/contract-status`)
  fragten `members` per ID ab, BEVOR die RLS-Community gesetzt wurde -- unter der alten
  Tabellenbesitzer-Rolle folgenlos (RLS griff nie), mit der neuen eingeschränkten Rolle lieferte
  das für JEDES Mitglied "nicht gefunden", weil die Zeile ohne gesetzte Community für RLS
  unsichtbar ist. Fix: Manager setzen zuerst die eigene aktive Community (bereits aus der
  Session bekannt), Platform-Admins (dürfen jede EEG verwalten) versuchen jede Community
  einzeln, bis das Mitglied gefunden ist. Live gegen eine native PostgreSQL-16-Instanz
  verifiziert (Bug reproduziert, Fix für beide Zweige bestätigt, auch über zwei Communities
  hinweg für Platform-Admin).
- **Header-Logo verschwunden.** `webapp/public/logo-light.png`/`logo-dark.png` waren nie in Git
  eingecheckt (vermutlich früher manuell auf den Server kopiert) -- ein voller Image-Rebuild
  verliert sie deshalb. Jetzt aus dem bereits vorhandenen `assets/images/logo.png` befüllt und
  eingecheckt, damit das nicht wieder passiert.
- **Beide ESPs gleichzeitig "offline" (Vorfall 17.08.2026, Fortsetzung des RLS-Fixes).** Kein
  Hardware-/Netzwerkproblem: `mqtt-subscriber` lief seit dem Vortag ebenfalls mit der neuen
  eingeschränkten DB-Rolle, setzte aber vor keiner einzigen Abfrage/Schreibaktion die
  RLS-Community -- jede Live-Nachricht wurde dadurch als "unbekannte Zählernummer" behandelt
  und weder Status noch Messwerte gespeichert. Anders als bei der Webapp ist das hier kein
  Henne-Ei-Problem, das sich pro Route lösen lässt: der Dienst verarbeitet Nachrichten für ALLE
  Communities gleichzeitig und braucht dafür ohnehin einen community-übergreifenden Blick (z.B.
  `get_all_device_targets()` für die MQTT-Fernkonfiguration). `mqtt-subscriber` und (aus
  demselben Grund vorsorglich, bevor der nächste Monatsimport es getroffen hätte) `eda-parser`
  verbinden deshalb bewusst weiterhin als Schema-Besitzer (`DB_USER`) statt der eingeschränkten
  Rolle -- beide sind vertrauenswürdige interne Batch-/Hintergrundprozesse ohne direkten
  HTTP-Zugriff von außen, RLS bietet dort keinen zusätzlichen Schutz gegen eine realistische
  Bedrohung. Die Webapp selbst bleibt auf der eingeschränkten Rolle.
- **Deploy-Reihenfolge `redis_secure_setup.sh` vs. `docker compose up -d --build`
  vertauscht** -- siehe eigener Eintrag oben unter „Redis-Passwort", Ursache eines kompletten
  Login-Ausfalls direkt nach diesem Update.

### Neu / Funktionen
- **App-Programmierschnittstelle für eine künftige Mitglieder-App (`/api/v1/login` + Daten-
  Endpunkte).** Grundlage für eine native iOS/Android-Begleit-App: eigener Login-Flow
  (E-Mail/Passwort, optional 2FA, Mehrfach-Mitgliedschaft-Auswahl) mit kurzlebigen,
  selbst-signierten Zugriffstoken (15 Min, `webapp/src/AppApiAuth.php` -- bewusst kein
  externes JWT-Paket, nur HMAC+JSON wie schon bei TOTP) und rotierenden Refresh-Token (30
  Tage, `app_sessions`-Tabelle, `database/migrate_20260830.sql`). Datenendpunkte
  (`/api/v1/dashboard`, `/consumption`, `/invoices`, `/invoices/:id/pdf`, `/metering-points`)
  liefern JSON bzw. die Rechnung als PDF, jeweils per RLS auf die eigenen Daten beschränkt.
  Wiederverwendet den bestehenden Brute-Force-Schutz (`RateLimiter`, gleicher Zähler wie der
  Web-Login) und die TOTP-Logik 1:1. Der zentrale CSRF-Schutz (siehe oben) gilt bewusst NICHT
  für `/api/*` -- CSRF ist ein Cookie-Angriff, `/api/*` nutzt ausschließlich
  Bearer-Token-Auth ohne Cookie, ein Blanket-Check hätte die neuen Endpunkte sonst immer
  ausgesperrt. Technische Referenz: `docs/APP_API.md`.
- **Monats-Abrechnungsläufe + automatische Prüfung auf fehlende Monate.** Ein Abrechnungslauf
  kann jetzt neben einem Quartal (`2026-Q1`) auch für einen einzelnen Monat (`2026-07`) angelegt
  werden -- praktisch für Testläufe oder EEGs, die monatlich statt quartalsweise abrechnen.
  Wichtiger: die Plattform prüft jetzt automatisch, ob für **jeden Kalendermonat** im
  Abrechnungszeitraum überhaupt schon ein EDA-Import vorliegt (`Billing::missingMonths()`) --
  bei einem Quartal also alle drei Monate. Fehlt einer, erscheint in der Abrechnungsübersicht
  ein roter Hinweis ("fehlt: 2026-08") und die endgültige Freigabe bleibt gesperrt, damit nie
  versehentlich ein vergessener Monat mit 0 statt den echten Werten verrechnet wird. Dafür
  liest `eda-parser/parser.py` den im Datei-Kopf deklarierten "Auswertungszeitraum" (immer ein
  voller Kalendermonat) jetzt separat aus und speichert ihn als `eda_imports.period_from`/
  `period_to` -- zuverlässiger als die zuvor verwendete Ableitung aus den (teils unterjährig
  verkürzten) Teilnahmezeiträumen einzelner Zählpunkte.
- **EDA-Monatsexport-Import auf das echte Dateiformat umgestellt.** `eda-parser/parser.py`
  erwartete bisher eine geratene, nie an einer echten Datei getesteten Struktur (Sheets
  „Übersicht"/„Energiedaten", 15-Min-Zeitreihen in 4-Spalten-Blöcken je Zählpunkt). Anhand
  eines echten EDA-Energiedatenreports (Monatsexport) komplett neu geschrieben: liest jetzt die
  tatsächlichen Sheets „Gesamtübersicht" (bereits fertig zugeteilte, abrechnungsrelevante
  Energiemenge je Zählpunkt und Monat) und „Detailübersicht" (Restüberschuss/Überschuss als
  Zusatzinfo). Header-Zeile und Spalten werden dynamisch per Namenssuche gefunden statt fixer
  Zeilennummern -- robuster gegenüber kleinen Formatänderungen. Da EDA pro Monat nur eine Zeile
  je Zählpunkt liefert, braucht ein Quartals-Abrechnungslauf jetzt drei separate Monatsimporte;
  `Billing::generateDrafts()` summiert die Werte automatisch über den Quartalszeitraum, keine
  Änderung an der Abrechnungslogik selbst nötig. Zusätzlich: Energierichtung (VERBRAUCH/
  ERZEUGUNG) bestimmt den Zählpunkt-Typ jetzt eindeutig statt geraten; veraltete, nie
  angebundene 60-Tage-Logik (`check_billing_readiness()`) entfernt; Hinweistexte in
  `eda_upload.php` korrigiert. Details: `docs/AUFTEILUNGSSCHLUESSEL.md`,
  `docs/EDA_DATENQUALITAET.md`, `docs/ESP_IDEEN.md`.
- **Neuigkeiten-Punkt beim Rollen-Umschalter für Mehrfach-Rollen-Accounts.** Wer wie Patrick
  gleichzeitig Platform-Admin UND Obmann einer EEG ist, sah bisher nicht, dass in der gerade
  NICHT aktiven Rolle etwas Neues wartet (z. B. ein neues Support-Ticket beim Obmann, während
  man gerade als Platform-Admin unterwegs ist). Der Rollen-Auswahl-Dropdown in der Kopfzeile
  zeigt jetzt einen roten Punkt, sobald mindestens eine der eigenen Rollen offene
  Postfach-Benachrichtigungen oder ungelesene Support-Nachrichten hat; die betroffene Rolle
  ist zusätzlich direkt in der Dropdown-Liste markiert (🔴 davor).
- **"Einladung erneut senden" für Mitglieder, die sich noch nie eingeloggt haben.** In der
  Mitgliederliste erscheint bei der Spalte "Zuletzt angemeldet" jetzt ein Button
  ("Einladung erneut senden"), sobald ein Mitglied ein Login-Konto hat, sich aber noch nie
  angemeldet hat (z. B. weil die ursprüngliche Willkommens-Mail im Spam landete oder der
  24-Stunden-Link inzwischen abgelaufen ist) -- versendet dieselbe Willkommens-Mail wie beim
  Anlegen, mit neuem, wieder 24 Stunden gültigem Erstlogin-Link (neue Route
  `POST /portal/members/:id/resend-invite`). Bereits aktive Mitglieder sehen den Button nicht
  mehr (und die Route lehnt den Versand serverseitig ab, sobald `last_login_at` gesetzt ist --
  dafür gibt es die bestehende "Passwort zurücksetzen"-Funktion auf der Detailseite). Ein
  abgelaufener oder bereits genutzter Link zeigte schon vorher korrekt "Link ist ungültig oder
  abgelaufen, bitte neuen Link anfordern" (`reset_password.php`) -- das war schon vorhanden.
- **Ungelesen-Badge für Support-Tickets im Obmann-Sidebar.** Bisher zeigte der Support-Tickets-
  Menüpunkt nur die Anzahl offener Tickets (gelb). Jetzt ein roter Badge mit der Anzahl
  ungelesener Mitglieder-Nachrichten (neue Spalte `support_tickets.manager_read_at`, gesetzt
  beim Öffnen der Ticket-Detailseite) -- verschwindet automatisch, sobald ein Manager das
  jeweilige Ticket öffnet, auch wenn danach eine neue Mitglieder-Nachricht eintrifft. Zusätzlich
  ein kleiner roter Punkt je ungelesenem Ticket in der Ticket-Übersichtsliste.
- **Mitgliederliste zeigt bei EEGs ohne eigene Verträge die Zählpunktnummer statt Vertragsstatus.**
  Ist `contracts_enabled` für eine EEG deaktiviert (die Beitrittserklärung genügt als Vertrag +
  SEPA-Mandat, siehe bestehender Schalter unter Platform-Admin → EEG-Einstellungen), zeigen die
  Spalten "Bezugsvertr."/"Einspeisevertr." dort nicht mehr Vertragsstatus, sondern die letzten
  8 Stellen der Zählpunktnummer für Bezug bzw. Einspeisung (oder „—", falls noch kein
  entsprechender Zählpunkt hinterlegt ist). EEGs mit aktiven Verträgen sehen weiterhin die
  bisherige Vertragsstatus-Anzeige, unverändert.
- **Zählpunkte schon beim Anlegen eines neuen Mitglieds erfassbar.** Bisher fragte das
  Anlage-Formular gar nicht nach Zählpunkten -- die mussten immer erst nachträglich auf der
  Mitglieds-Detailseite ergänzt werden. Neue, optionale Sektion "Zählpunkte" im
  Mitglied-anlegen-Formular: zwei Checkboxen ("Bezieht Strom" / "Speist ein") blenden bei Bedarf
  die passenden Felder ein (Zählpunktnummer, Zählernummer, sowie Jahresverbrauch bzw. Leistung
  PV-Anlage/geplante Einspeisung) -- praktisch beim manuellen Anlegen aus einer offline
  unterschriebenen Beitrittserklärung, wenn diese Angaben schon vorliegen. Dieselbe
  Zählernummer für beide Richtungen (Prosumer mit einem physischen Zähler) ist dabei
  ausdrücklich kein Fehler.
- **"Zuletzt angemeldet" je Mitglied sichtbar.** Neue Spalte in der Mitgliederliste sowie
  Anzeige auf der Mitglieds-Detailseite: Datum/Uhrzeit des letzten Logins (`users.last_login_at`,
  wurde bereits bei jedem Login aktualisiert, war bisher aber nirgends in der Oberfläche zu
  sehen), sonst "Noch nicht angemeldet" (Login-Konto vorhanden, aber noch nie benutzt) bzw. „—"
  (kein Login-Konto). Hilfreich, um zu erkennen, ob ein neu angelegtes Mitglied sich überhaupt
  schon eingeloggt hat (z.&nbsp;B. bevor eine SEPA-Vereinbarung o.&nbsp;Ä. erwartet wird).
- **Pre-Launch-Hinweis-Popup für Mitglieder.** Beim Login (Mitglieder-Ansicht, nicht für
  Obmänner/Platform-Admins) erscheint jetzt bei jedem Login ein Hinweis, dass sich die
  Plattform noch in der Entwicklungs-/Vorbereitungsphase befindet und sich Inhalte jederzeit
  ändern können -- mit Link zum Support-Bereich für Vorschläge. Verschwommener Hintergrund,
  restliche Seite erst nach Klick auf "Gelesen, weiter zur Plattform" nutzbar
  (`/portal/ack-prelaunch`, Session-Flag wird bei jedem Login zurückgesetzt).
- **Hinweis auf Live-Dashboards, wenn nicht alle Zählpunkte online sind.** Die "Live-Leistung"-
  Kachel im Obmann-Dashboard und das öffentliche Live-Dashboard (`/live`) zeigen jetzt einen
  Hinweistext, sobald mindestens ein bekannter Zählpunkt gerade nicht meldet -- die angezeigten
  Gesamtwerte könnten dann geringfügig von der tatsächlichen Situation abweichen.
- **Zählpunkt-Typ "Bezug + Einspeisung (ein Zähler)" jetzt auch im normalen Zählpunkt-Formular
  wählbar** (bisher nur über die separate "Zählpunkte ohne Zuordnung"-Seite) -- für den
  seltenen Fall eines einzelnen, offiziell bidirektionalen Zählpunkts.
- **Geteilte Zählernummer für Bezug + Einspeisung eines Prosumers korrekt unterstützt.**
  In Österreich haben Bezug und Einspeisung eines Prosumers unterschiedliche
  Zählpunktnummern (AT...), teilen sich aber denselben physischen Zähler/dieselbe
  13-stellige Zählernummer -- eine vorherige Version dieses Changelogs beschrieb hier
  fälschlich eine Validierung, die genau das blockiert hätte ("eine Zählernummer darf nur
  einem aktiven Zählpunkt zugeordnet sein"); das war nach Rückfrage falsch und wurde nie
  produktiv genutzt. Korrigiert: Dieselbe Zählernummer darf jetzt auf zwei aktiven
  Zählpunkten (Typ Bezug + Typ Einspeisung) desselben Mitglieds eingetragen werden, es
  erscheint dabei nur eine informative Postfach-Meldung. Der `mqtt-subscriber` behandelt
  eine ESP-Nachricht weiterhin als EIN physisches Gerät und teilt sie automatisch korrekt
  auf beide Zählpunkte auf (Bezugs-Zählpunkt bekommt nur die Bezugsrichtung, Einspeise-
  Zählpunkt nur die Einspeiserichtung, jeweils mit der anderen Richtung auf 0), damit beim
  Aufsummieren über die Zählpunkte eines Mitglieds/der Community keine Seite doppelt
  gezählt wird.
- **Live-Leistungsanzeigen aktualisieren sich jetzt per Fetch alle 5s statt per Seiten-Reload.**
  Betrifft die "Aktuelle Leistung"-Kachel im Mitglieder-Dashboard (neuer Endpunkt
  `/portal/api/current-power`), die "Live-Leistung"-Kachel im Obmann-Dashboard (neuer Endpunkt
  `/portal/api/live-power`, gemeinsame Grundlage `communityLivePower()`) und das öffentliche
  Live-Dashboard (`/live`, Intervall von 10s auf 5s verkürzt, passend zum 5s-ESP-Sendeintervall).
- **Testphase-Reset für Live-ESP-Messdaten pro Mitglied.** Neuer Button "Live-Messdaten
  zurücksetzen (Testphase)" bei den Zählpunkten eines Mitglieds (`/portal/members/:id/reset-live-data`):
  löscht alle `esp_measurements`-Zeilen und setzt Online-/WLAN-Status für alle Zählpunkte
  dieses einen Mitglieds zurück -- bewusst pro Mitglied, nicht für die ganze EEG auf einmal.
  Nur sichtbar/ausführbar im Testmodus (Platform-Admin → Plattform-Technik); verschwindet
  automatisch, sobald eine EEG auf Echtbetrieb umgestellt wird, damit niemand aus Versehen
  echte Live-Daten löscht.
- **Mitglieder-Dashboard: Tausenderpunkt bei den kWh/W-Anzeigen entfernt.** War auf Wunsch von
  Patrick verwirrend ("2.000" ließ sich auf den ersten Blick nicht sicher von "2,0" unterscheiden).
  Betrifft nur die Verbrauchs-/Erzeugungszahlen (Aktuelle Leistung, Bezug/Erzeugung, Live-
  Einspeisung, Monatsverlauf) -- Euro-Beträge (Rechnungssaldo) behalten die übliche
  Tausenderpunkt-Formatierung.
- **Mitglieder-Dashboard: "Aktuelle Leistung" + selbst berechnete Live-Einspeisung in die
  Gemeinschaft.** Neue Kachel "Aktuelle Leistung" zeigt die aktuelle Netto-Leistung des
  Mitglieds (positiv = wird bezogen, negativ = wird eingespeist, aus dem jeweils neuesten
  ESP-Messwert je Zählpunkt). Für Mitglieder mit Einspeisung (Erzeuger/Prosumer) zusätzlich
  eine neue Kachel "Einspeisung in die Gemeinschaft (Live-Schätzung)" mit wählbarem Zeitraum
  (letzte 1/3/6/12/24 Stunden, heute, diese Woche/Monat/Jahr, bestimmter Tag oder Zeitraum) --
  berechnet, wie viel der eigenen Einspeisung im gewählten Fenster tatsächlich von anderen
  Mitgliedern verbraucht wurde (proportionale Aufteilung von `min(Gesamt-Bezug,
  Gesamt-Einspeisung)` je Viertelstunden-Fenster nach eigenem Erzeugungsanteil,
  `ownEinspeisungInGemeinschaftKwh()`). **Immer zuerst je Viertelstunden-Fenster gematcht, erst
  danach über den gewählten Zeitraum aufsummiert** -- nie umgekehrt (Bezug/Einspeisung erst über
  Stunden/Tage aufsummieren und danach ein Minimum bilden), sonst würde z. B. an einem
  Sonnentag die tagsüber hohe Einspeisung rechnerisch den nächtlichen Netzbezug "ausgleichen",
  obwohl beides nie zeitgleich auftrat. Energie je Fenster wird aus der Differenz der
  kumulativen Zählerstände (`energy_bezug_wh`/`energy_einspeisung_wh`, dieselben Register wie
  der Smart Meter) gebildet statt aus gemittelter Momentanleistung -- exakter und robust
  gegenüber kurzen ESP-Ausfällen. Bewusst nur eine ergänzende, klar als Schätzung
  gekennzeichnete Live-Kennzahl aus den ESP-Messwerten -- die bestehenden EDA-Monatswerte
  ("Bezug aus der Gemeinschaft"/"Eigene Erzeugung") bleiben unverändert die für die Rechnung
  maßgebliche Quelle (siehe Abgrenzung in `docs/AUFTEILUNGSSCHLUESSEL.md`).
- **Live-Fehleranzeige für Mitglieder mit ESP-/Zähler-Problem.** Bisher gab es keine Möglichkeit,
  auf einen Blick zu sehen, bei wie vielen Mitgliedern gerade ein ESP offline ist oder der Zähler
  (P1-Signal) nicht erreichbar ist -- man musste jedes Mitglied einzeln aufrufen. Neuer roter
  Zähler-Badge auf dem "Mitglieder"-Menüpunkt in der Sidebar (Anzahl betroffener Mitglieder,
  verschwindet automatisch, sobald das Problem behoben ist -- kein "gelesen"-Status wie bei
  Postfach-Nachrichten, da es sich um einen Live-Zustand handelt). Neue Spalte "Zähler" in der
  Mitgliederliste (rot "Fehler" / grün "OK" / grau "noch keine Daten") mit eigenem Filter und
  Sortierung. Das Postfach-Badge in der Sidebar ist jetzt ebenfalls rot statt gelb, da dort u. a.
  echte Fehlermeldungen (unbekannte Zählernummer, SSID-Wechsel) landen.
- **ESP32-Firmware an neue Hardware ohne BC547-Transistor angepasst.** Der Transistor (R1/R2/
  R3/Diode) wurde aus dem Aufbau entfernt, RJ12 Pin 5 liegt jetzt direkt auf RX2. Der
  Transistor hat das P1-Signal invertiert -- das übernimmt jetzt die Software
  (`invert=true` in `P1Serial.begin()`). Pegelanpassung war seine zweite Aufgabe: noch nicht
  verifiziert, ob die P1-Schnittstelle ohne ihn eine für den ESP32-GPIO unbedenkliche Spannung
  liefert (siehe Warnhinweis im Sketch/README).
- **Konfigurierbare ESP-Offline-Schwelle + strukturiertere Plattform-Einstellungen.** Ein ESP
  galt bisher unabhängig davon als online, wie lange die letzte Meldung her war -- ein
  hängengebliebenes Gerät hätte theoretisch für immer als online angezeigt werden können.
  Neue Einstellung „Als offline anzeigen nach (Minuten ohne Meldung)" (Standard 5) unter
  Platform-Admin → E-Mail-Einstellungen → neuer Abschnitt „ESP32 / Ausleseeinheiten". Diese
  Seite ist jetzt außerdem in „Plattform-Technik" und „E-Mail (Microsoft Graph)" unterteilt.
- **MQTT-Broker mit TLS + Benutzername/Passwort statt offen/anonym.** Mosquitto verlangte
  bisher gar keine Anmeldung und lief unverschlüsselt -- neues Skript
  `scripts/mqtt_secure_setup.sh` erzeugt ein selbstsigniertes Zertifikat (Port 8883, 10 Jahre
  gültig) und zufällige Zugangsdaten, schreibt die Passwort-Datei und startet die betroffenen
  Container neu; wird bei einer Neuinstallation automatisch von `scripts/setup.sh` mit
  aufgerufen. Die ESP32-Firmware wechselt automatisch auf TLS (`WiFiClientSecure`), sobald der
  konfigurierte MQTT-Port auf 8883 steht. **Achtung beim Rollout:** danach verlieren bereits
  laufende Geräte die Verbindung, bis Benutzername/Passwort im `/config`-Formular nachgetragen
  werden.
- **ESP32: eigenes Live-Daten-Intervall.** Bezug/Einspeisung wurden über dieselbe Variable wie
  der ESP-Online-Heartbeat gedrosselt (fix 30 s) -- jetzt ein eigenes, unabhängiges Feld
  `live-daten-intervall` im `/config`-Formular, Standard 5 s.
- **WLAN-Passwort-Versand überarbeitet: nur noch bei echtem WLAN-Wechsel/Boot statt bei jedem
  Heartbeat.** Ein Zwischenstand hatte das WLAN-Passwort testweise bei jedem periodischen
  Heartbeat mitgeschickt (Fix für "kam gar nicht an"), das war Patrick auf Dauer zu häufig auf
  der Leitung, auch wenn TLS (Port 8883) es ohnehin verschlüsselt. Jetzt sendet die Firmware
  das Passwort nur noch beim MQTT-(Re-)Connect (`mqttReconnect()`) -- das deckt "einmal pro
  Boot" UND "bei einem WLAN-Wechsel" ab, weil ein Wechsel über das Config-Formular immer zu
  `ESP.restart()` führt. SSID/IP kommen weiterhin bei jedem Heartbeat mit. Plattformseitig
  (`mqtt-subscriber`) behält `metering_points` den zuletzt bekannten SSID/IP/Passwort-Wert bei,
  bis tatsächlich ein neuer ankommt (kein Überschreiben durch fehlende Felder), und meldet eine
  **neue Postfach-Benachrichtigung bei echtem SSID-Wechsel** (`typ = 'ssid_geaendert'`) --
  bewusst NICHT bei einer reinen IP-Adressänderung, die passiert routinemäßig per DHCP und wäre
  keine Meldung wert.
- **Benachrichtigung bei unbekannter Zählernummer.** Sendet ein Gerät MQTT-Daten für eine
  Zählernummer, die keinem Zählpunkt der jeweiligen EEG zugeordnet ist, erscheint jetzt eine
  offene Meldung im Postfach (`/portal/postfach`) -- bisher landete das nur unsichtbar im
  Container-Log. Nur eine offene Meldung je Zählernummer, kein Spam bei jeder Nachricht.
- **Sidebar bleibt beim Scrollen sichtbar (sticky), Icon-Sprite-Cache-Busting, Dark-Mode-Fix.**
  Das Portal-Menü links scrollt jetzt nicht mehr mit dem Seiteninhalt mit, sondern bleibt wie der
  Header stehen (Desktop; die mobile horizontale Icon-Leiste bleibt unverändert). `icon()` hängt
  jetzt einen `filemtime()`-Cache-Buster an die Sprite-URL an -- neu hinzugefügte Icons (z. B. das
  Support-Symbol) waren sonst erst nach einem Hard-Refresh sichtbar, weil Browser die alte
  Sprite-Datei weiter aus dem Cache lieferten. Außerdem: die Code-Schnipsel in der hellblauen
  Info-Box unter „API-Zugänge" (`GET /api/v1/live`) blieben im Dark Mode versehentlich dunkel
  eingefärbt und bissen sich mit dem hellen Kasten -- jetzt bewusst immer hell.
- **Support-Ticket-System für Mitglieder.** Neuer Bereich „Support" im Mitgliederportal
  (`/portal/my/support`): Mitglieder melden Probleme oder Feature-Vorschläge als Ticket statt
  per E-Mail, Obmänner/Platform-Admins sehen und beantworten alle Tickets ihrer Community unter
  `/portal/support` (Statuswechsel offen/in Bearbeitung/geschlossen, Thread mit Antworten). Bei
  jedem neuen Ticket geht eine Benachrichtigung an eine konfigurierbare Adresse (Platform-Admin →
  E-Mail-Einstellungen, Standard `office@stromfueralle.at`). Neue Tabellen `support_tickets`/
  `support_ticket_messages` mit Row-Level-Security (`migrate_20260821.sql`).
- **ESP32-Firmware: WLAN-Diagnose + Zähler-Erreichbarkeit tatsächlich mitgeschickt.** Die
  Firmware sendet jetzt beim MQTT-Status-Heartbeat zusätzlich SSID/IP (jeder Heartbeat) und das
  WLAN-Passwort (nur beim Boot/Reconnect) sowie `meter_ok` -- ob zuletzt ein gültiges
  P1-Telegramm vom Smart Meter empfangen wurde, getrennt vom WLAN/MQTT-Online-Status des ESP
  selbst. Damit lässt sich Inselbetrieb/Stromausfall beim Mitglied (Zähler nicht erreichbar, ESP
  aber online) von einem Plattform-/ESP-Problem unterscheiden -- neue Spalten
  `metering_points.meter_reachable`/`meter_last_seen_at` (`migrate_20260820.sql`), Anzeige in
  `member_detail.php` und als Warn-Badge im Manager-Dashboard. Zusätzlich prüft die Firmware vor
  jedem Publish, ob die im `/config`-Formular eingetragene Zählernummer mit der tatsächlich aus
  dem P1-Telegramm gelesenen übereinstimmt -- ein Tippfehler in der Konfiguration hätte sonst
  Daten unbemerkt dem falschen Zählpunkt zugeordnet.
- **ESB → ESP umbenannt.** Die Ausleseeinheit heißt ESP (ESP32), nicht „ESB" -- eine falsche
  Abkürzung aus einer früheren Session. `metering_points.esb_online`/`esb_last_seen_at` →
  `esp_online`/`esp_last_seen_at` (`migrate_20260817.sql` benennt bereits vorhandene Spalten
  automatisch um, falls schon eingespielt), UI-Texte, Variablen und `docs/ESB_IDEEN.md` →
  `docs/ESP_IDEEN.md` entsprechend angepasst.
- **Eigenes Hero-Banner-Foto statt SVG-Illustration, per Admin-Upload mit Zuschnitt.**
  Unter `/admin/templates` lässt sich jetzt ein eigenes Foto für den Hero-Bereich der
  Startseite hochladen (neuer Registry-Eintrag `hero-banner.png`, gleiche
  Custom-Datei-mit-Fallback-Logik wie Logo/LaTeX-Vorlagen). Damit ein beliebig großes/
  proportioniertes Foto nie verzerrt oder mit Rand erscheint, gibt es dafür eine eigene
  Zuschneiden-Oberfläche (`rect-crop.js`, Schwester-Skript zum bestehenden quadratischen
  Profilbild-Zuschnitt `avatar-crop.js`): Zoom-Regler + Ziehen, der Ausschnitt füllt beim
  Speichern immer exakt 1600 × 640 Pixel (Seitenverhältnis des Hero-Bereichs). Ohne eigenes
  Foto bleibt die mitgelieferte SVG-Illustration unverändert bestehen. Keine neue Migration
  nötig — rein dateibasiert, wie die übrigen Einträge unter Dateien.
- **Emoji-Sweep abgeschlossen (Phase 2): komplettes Portal-/Admin-Backoffice auf
  Phosphor-Icons.** Aufbauend auf Phase 1 (Startseite) sind jetzt auch alle Emojis im
  Mitgliederbereich, der Abrechnung/Rechnungen, den Dateien/Dokumenten, dem
  Beitritts-/Vertragsflow und dem kompletten Admin-Bereich (~38 Dateien, ~190 Stellen)
  durch `icon()` ersetzt. Sprite um 17 weitere Icons ergänzt (u. a. wrench, paperclip,
  folder-open, sign-out, eye, hourglass, flask). `<option>`-Werte in `<select>`-Feldern
  bleiben bewusst reiner Text (Browser rendern dort kein Markup); die client-seitige
  IBAN-Live-Validierung und die Upload-Statusanzeige nutzen jetzt dieselbe SVG-Sprite-
  Referenz per `innerHTML` statt Emoji. Eine bewusste Ausnahme bleibt bestehen: das
  ⚠️-Symbol im Markdown-Export des Audit-Logs, da dort reiner Text ausgegeben wird.
- **Icon-System (Phosphor, selbst gehostet) + dezente Hero-Animation auf der Startseite
  (Phase 1).** Die generischen Emojis im Theme-Toggle, im Sidebar-Menü und auf der Startseite
  sind durch ein einheitliches Phosphor-Icon-Sprite ersetzt (`webapp/public/assets/icons/`,
  neue Helferfunktion `icon()` in `functions.php`) — kein externer CDN-Request, Icon-Farbe folgt
  automatisch dem Theme (`currentColor`, inkl. Dark Mode). Auf der öffentlichen Startseite blendet
  GSAP (self-hosted unter `assets/js/vendor/`, `site-animations.js`) den Hero-Text jetzt sanft ein;
  Portal/Admin bleiben bewusst unverändert und animationsfrei, damit schnelles, wiederholtes
  Arbeiten (Mitgliederlisten, Rechnungen) nicht ausgebremst wird. Progressive-Enhancement-sicher:
  ohne JS bzw. falls GSAP nicht lädt, bleibt der Hero-Text normal sichtbar. Weitere ~42 Dateien mit
  Emojis (Phase 2) folgen nach Rückmeldung.
- **Backup-Übersicht im Admin (`/admin/backups`).** Zeigt, ob die nächtliche Sicherung wirklich
  läuft: Zeitpunkt/Alter der letzten erfolgreichen Sicherung (grün) bzw. eine deutliche Warnung,
  wenn sie **überfällig** ist (> 26 h), dazu alle vorhandenen Sicherungen mit Größe, Alter und dem
  fertigen Wiederherstellungs-Befehl. Das Backup-Verzeichnis ist dafür **nur lesend** (`:ro`) in
  den webapp-Container eingebunden — die Weboberfläche kann Backups anzeigen, aber nie verändern.
- **Getrennte Sicherung von Stammdaten und Messwerten.** `scripts/backup.sh` erzeugt jetzt
  zusätzlich einen kleinen **Stammdaten-Dump** (`eeg_stamm_*.dump`: Mitglieder, Rechnungen,
  Verträge, Zählpunkte, Konfiguration — ohne Messwerte). Damit lassen sich die kritischen Daten
  wiederherstellen, **ohne** die großen Messwerte anzufassen: `restore.sh` erkennt diesen Dump und
  ersetzt gezielt nur die enthaltenen Tabellen, die Messwert-Hypertables bleiben erhalten.
  Beide Dumps werden auf Gültigkeit geprüft; scheitert einer, geht die Alarm-Mail ans Admin-Postfach.
  (Messwerte sind TimescaleDB-Hypertables und lassen sich nicht zuverlässig einzeln dumpen — sie
  stecken weiterhin im vollständigen Dump; Begründung in `docs/BACKUP.md`.)
- **Zwei-Faktor-Authentifizierung (TOTP), pro Konto ein-/ausschaltbar.** Optionaler zweiter Faktor
  beim Login per 6-stelligem Code (RFC 6238, abhängigkeitsfrei; kompatibel mit Apple Passwörter,
  Google Authenticator etc.). Aktivieren/Deaktivieren jederzeit selbst im Profil – beim Einrichten
  wird der Code einmal bestätigt, bevor 2FA scharf geschaltet wird. Login ist dann zweistufig
  (Passwort → Code). Neue Spalten `users.totp_secret`/`totp_enabled` (`migrate_20260816`),
  TOTP-Kernfunktionen mit RFC-Testvektoren abgesichert (9 Tests). **Notfall-Reset** (App verloren):
  `UPDATE users SET totp_enabled=false, totp_secret=NULL WHERE email='…';`.
- **Audit-Log mit Vorher→Nachher-Werten.** Änderungen an Konfiguration/Stammdaten werden jetzt
  feldgenau protokolliert: **wer**, **wann**, **wo** und **welcher Wert von X auf Y** – lesbar
  („IBAN: „—" → „AT…"") und maschinenlesbar (`audit_log.aenderungen` JSONB, `migrate_20260815`).
  Instrumentiert: EEG-Stammdaten, Mitglied-Bearbeitung, E-Mail-Vorlagen und Mail-Konfiguration
  (sensible Werte wie Client-Secret/Logo werden nur als „geändert" vermerkt, nie im Klartext).
  Der bestehende Markdown-Export enthält die Diffs automatisch mit.
- **Jahresübersicht pro Mitglied.** Eine druckbare Zusammenfassung aller Rechnungen eines
  Kalenderjahres (Quartale Q1–Q4) mit Netto/USt/Brutto je Rechnung, Zahlungsstatus/Mahnstufe und
  Jahressummen. Erreichbar für den Obmann (`/portal/members/:id/jahresuebersicht`, Button am
  Mitglied) und für das Mitglied selbst im Portal (unter „Meine Dokumente"). Jahr per Klick
  wechselbar, „Drucken / als PDF speichern" über den Browser (keine eigene LaTeX-Vorlage nötig).
- **Rücklastschrift + Mahnwesen.** Wird ein SEPA-Einzug von der Bank zurückgebucht, meldet der
  Obmann die **Rücklastschrift** (Rechnung wieder offen). Danach lässt sich stufenweise mahnen:
  **Stufe 1 Zahlungserinnerung → 2 = 1. Mahnung → 3 = letzte Mahnung**, je mit E-Mail
  (Vorlage `mahnung`, im Admin editierbar) und optionaler, je EEG konfigurierbarer **Mahngebühr**
  (`communities.mahngebuehr_eur`), die sich aufsummiert. Die Mail nennt den offenen Brutto-Betrag,
  die Gebühren, den Gesamtbetrag, eine Zahlungsfrist und die EEG-IBAN zur Überweisung. Neue
  Spalten `invoices.mahnstufe`, `mahn_gebuehr_summe_eur`, `letzte_mahnung_at`, `ruecklastschrift_at`
  (`migrate_20260814`); Aktionen direkt in der Rechnungsliste.
- **Container-Healthchecks + Selbstheilung & Alarm.** Jetzt hat **jeder** Container einen
  Healthcheck (auch `traefik` per `--ping` und der `mqtt-subscriber` per Heartbeat-Datei) —
  `docker compose ps` zeigt für alle `healthy`/`unhealthy` statt nur „Up". Neuer Wächter
  `scripts/health_monitor.sh` (als Cron auf dem Host): startet einen unhealthy/gestoppten Dienst
  1–2× automatisch neu und alarmiert bei anhaltendem Problem das Admin-Postfach
  (`scripts/health_alert.php`, gleiche Microsoft-Graph-Anbindung wie der Backup-Alarm),
  mit 6-h-Cooldown gegen Mail-/Neustart-Fluten.
- **Dark-Mode-Kontrast der Aktions-Buttons behoben.** Getönte Buttons (grün/blau/amber/rot)
  waren als feste Inline-Farben gesetzt und schalteten im Dark Mode nicht mit (heller Button auf
  dunklem Grund, schlechter Kontrast). Neue Klassen `.btn-tint-*` mit eigener Hell- und
  Dunkel-Variante; alle betroffenen Buttons (Mitglied-Aktionen, Zahlungsstatus, Freigeben/Ablehnen …)
  darauf umgestellt.
- **Formelle E-Mail-Anrede + Anrede-Modus je Mitglied.** Alle Mitglieder-Mails (Einladung,
  Vertrag, Deaktivierung, SEPA-Vorabinfo) verwenden jetzt `{{anrede}} {{nachname}}`
  („Sehr geehrter Herr Lorenz") statt „Hallo {{vorname}}". Neues Feld **E-Mail-Anrede** am
  Mitglied (`members.email_anrede_mode`: automatisch / Herr / Frau / **Familie**) – einstellbar
  in der Mitglieder-Bearbeitung und beim Freigeben einer Online-Beitrittserklärung. Löst den
  Fall, dass z. B. die Ehefrau die Mails liest, der Vertrag aber auf den Mann läuft
  („Sehr geehrte Familie Lorenz"). Das Geschlecht der Person bleibt davon unberührt, der
  Nachname immer der des Vertragspartners. Passwort-Reset bleibt bewusst ohne Namen
  („Liebes Mitglied"). Alle Vorlagen auf die neue Fassung umgestellt (`migrate_20260813`).
- **E-Mail-Vorschau je Vorlage (Smartphone + Laptop):** in den E-Mail-Einstellungen zeigt eine
  Live-Vorschau, wie eine ausgehende Mail aussieht – in Smartphone-Breite (375 px) und
  Laptop-Breite (≈820 px), aktualisiert beim Tippen. **Vorlagen-Auswahl** (Rechnung/Vorabinfo,
  Passwort-Reset, Einladung, Verträge …) mit einem **Test-Nutzer**, der alle Platzhalter
  (`{{vorname}}`, `{{betrag}}`, `{{link}}` …) mit Beispiel-Werten füllt.
- **Signatur-Logo: Größe & Position steuerbar.** Breite/Höhe in Pixel einstellbar
  (`platform_mail_config.signature_logo_width/height`; nur Breite oder Höhe → proportional).
  Mit dem Platzhalter `{{logo}}` lässt sich das Bild an eine beliebige Stelle der Signatur
  setzen (z. B. zwischen Grußformel und Impressum) statt nur ans Ende.
- **Rechnungsliste in Brutto:** die Betrags-Spalte zeigt jetzt immer den Brutto-Betrag
  (bei Kleinunternehmer identisch mit netto, bei Standard inkl. USt) – konsistent mit
  Rechnung, SEPA-Einzug und Vorabinfo.
- **Steuer netto/brutto (USt-Ausweis):** neben der Kleinunternehmerregelung jetzt ein
  Standard-Pfad mit Umsatzsteuer (Default 20 %, je EEG einstellbar). Tarife bleiben netto;
  bei „Standard" weist die Rechnung Netto, USt und Brutto aus, und **SEPA-Einzug wie
  Vorabinfo verwenden den Brutto-Betrag**. Zentral in der getesteten Funktion `taxBreakdown()`
  (7 Tests). Kleinunternehmer bleibt Default — für bestehende EEGs ändert sich nichts.
- **SEPA-Test-XML mit Beispieldaten** (`/portal/billing/sepa-test-xml`, Button in der
  Abrechnung): erzeugt eine `pain.008`-Datei mit Platzhalter-Schuldnern zum Prüfen im
  Bank-/Banking-Tool, **bevor** echte EDA-Daten vorliegen — nutzt die hinterlegte
  Gläubiger-ID/IBAN, ohne DB-Eintrag oder echten Einzug.
- **Logo/Bild in der E-Mail-Signatur:** im Platform-Admin (E-Mail-Einstellungen) hochladbar,
  wird als Inline-Bild (Content-ID) unter jede ausgehende Mail gesetzt — auch bei
  No-Reply-Absendern in Outlook/Gmail zuverlässig sichtbar. In der DB als Base64 gehalten
  (`platform_mail_config.signature_logo_*`), übersteht so einen Geräteumzug.
- **SEPA-Lastschrift-Export (pain.008):** je freigegebenem Abrechnungslauf eine
  Sammellastschrift als XML herunterladbar (`/portal/billing/:id/sepa-xml`). Format pro EEG
  umschaltbar zwischen `pain.008.001.08` (Standard) und `.02` (`communities.sepa_pain_version`),
  Gläubiger-ID in den EEG-Einstellungen. Es werden nur einzuziehende Rechnungen (Saldo > 0) mit
  gültigem Mandat aufgenommen; Mandatsreferenz stammt aus `members.mandatsreferenz`. Reine,
  getestete Generatorfunktion `sepaPain008Xml()` (5 Tests). **Vor dem ersten Echt-Einzug mit dem
  Prüftool der Bank validieren.**
- **Einzug vs. Überweisung nach Vorzeichen + Zahlungsstatus:** unter *Rechnungen* zeigt jede
  freigegebene Rechnung ihren Zahlungsstatus (offen / eingezogen / überwiesen). Positive Salden
  werden per SEPA eingezogen und nach Bankbestätigung als „eingezogen" markiert, negative Salden
  (EEG schuldet dem Mitglied) vom Obmann überwiesen und als „überwiesen" markiert. Fortschritts-
  anzeige „X von Y erledigt" — der Abrechnungsprozess gilt erst als abgeschlossen, wenn alle
  Rechnungen erledigt sind (`invoices.payment_status`, `paid_at`).
- **SEPA-Vorabinformation (Pre-Notification):** bei der Freigabe eines Laufs geht am selben Tag
  an jedes einzuziehende Mitglied eine Mail mit dem Abbuchungsdatum raus (= Rechnungsdatum +
  Vorlauftage der EEG, Default **14**, `communities.sepa_prenotification_days`). Vorlage im
  Platform-Admin editierbar (`sepa_prenotification`), `invoices.prenotified_at` verhindert
  Doppel-Mails.
- **Audit-Log als Markdown exportierbar** (`/admin/log/export`) — wer/wann/was, für spätere
  Auswertung (auch per KI). Konfigurations-/Einstellungsänderungen werden protokolliert.
- **Verträge pro EEG abschaltbar** (`communities.contracts_enabled`): blendet Bezugs-/
  Einspeisevereinbarung überall aus (Mitglieder-Portal, Obmann-Ansichten, Dateien, Vertrags-
  status), wenn eine EEG ohne separate Verträge arbeitet.
- **Preisliste mit Tarif-Historie:** die öffentliche Preisliste zeigt neben dem aktuellen Tarif
  eine Änderungshistorie, damit Mitglieder Preisänderungen nachvollziehen können.
- **SEPA-Mandat: eigenes Unterschriftsdatum je Mitglied.** Neues, optionales Feld
  `members.mandat_unterschrift_datum` (`database/migrate_20261018.sql`) -- im Mitglied-Formular
  unter „Bankverbindung" ("Datum der Mandatsunterschrift, nur ausfüllen wenn abweichend"), im
  Audit-Log protokolliert. `sepaCollectionData()` (`webapp/public/index.php`) nutzt es jetzt als
  erste Stelle der Fallback-Kette für `DtOfSgntr` im SEPA-Export
  (`mandat_unterschrift_datum` → `sepa_mandate_date` → `beitrittsdatum` → `member_since` →
  heute), vorher wurde immer vom Registrierungsdatum ausgegangen. Zusätzlich lehnt
  `sepaPain008Xml()` jetzt jedes Mandat mit einem Unterschriftsdatum in der Zukunft mit einer
  klaren Fehlermeldung ab, statt eine XML-Datei zu erzeugen, die die Bank ohnehin zurückweisen
  würde.
- **Akademische Titel: vorgestellt und nachgestellt getrennt.** Bisher gab es nur EIN
  `titel`-Feld, das überall VOR dem Namen ausgegeben wurde -- bei einem nachgestellten
  akademischen Grad stand dadurch z. B. fälschlich "BA Kerstin Huber" auf der Rechnung statt
  korrekt "Kerstin Huber, BA". Neue, getrennte Felder `members.titel_vor`/`titel_nach` (ebenso
  auf `membership_applications`, `database/migrate_20261018b.sql`, übernimmt bestehende
  `titel`-Werte automatisch und korrigiert Kerstin Huber explizit auf `titel_nach = 'BA'`). Im
  Online-Beitrittsformular und im Mitglied-Formular jeweils zwei Dropdowns ("Titel
  vorgestellt"/"Titel nachgestellt", österreichische Standardtitel + "anderer …"-Freitext).
  Neue zentrale Funktion `formatMemberName()` (`webapp/src/functions.php`, 4 Tests) baut den
  vollständigen Namen ab sofort überall einheitlich zusammen -- Rechnungs-PDF (Adressblock),
  E-Mails, Mitgliederlisten. Bewusst AUSGENOMMEN: der SEPA-Kontoinhaber-/Debtor-Name in der
  pain.008/pain.001-XML bleibt ein einfacher Name (nur `titel_vor`, kein nachgestellter Titel
  mit Komma) -- Banksysteme erwarten dort keine Zusätze.
- **Rechnungslayout aufgeräumt.** Der Kleinunternehmer-Hinweis (§ 6 Abs. 1 Z 27 UStG 1994) stand
  doppelt auf der Rechnung (einmal als eigene Tabellenzeile, einmal im grauen Kasten darunter) --
  jetzt nur noch der graue Kasten. "Summe netto" heißt bei Kleinunternehmern (keine USt, also
  kein Netto/Brutto-Unterschied) jetzt nur noch "Summe"; beim Standard-Steuermodell bleibt
  "Summe netto". Minuszeichen über die ganze Rechnung vereinheitlicht (`rechnungBetragUnicode()`,
  auch die Summenzeile zeigte zunächst noch einen abweichenden einfachen Bindestrich). Die
  anteilige Mitgliedsbeitrags-Zeile zeigt jetzt z. B. "Mitgliedsbeitrag (anteilig, 2 Monate)"
  statt ohne jeden Hinweis auf den verkürzten Zeitraum (kein Zusatz bei vollem Zeitraum) --
  dieselbe Beschriftung greift auch bei einer händisch eingetragenen Zusatzposition, die sich
  erkennbar auf den Mitgliedsbeitrag bezieht (z. B. eine Mitgliedsbeitragsbefreiung).
- **"Teilnahme ab" aus dem echten EDA-Zeitraum statt dem Beitrittsdatum.** Unter jedem Zählpunkt
  erscheint "Teilnahme ab TT.MM.JJJJ", wenn der Zählpunkt erst nach Beginn des
  Abrechnungszeitraums ins EDA-Messsystem aufgenommen wurde -- zunächst aus dem Beitrittsdatum
  des Mitglieds abgeleitet, nach Prüfung der Q3-2026-Entwürfe (Patrick, 18.10.2026: 8 von 11
  Rechnungen stimmten nicht mit dem EDA-Report überein) auf den tatsächlichen, PRO ZÄHLPUNKT
  unterschiedlichen EDA-Teilnahmezeitraum umgestellt (siehe `docs/VORFAELLE.md`). Der
  EDA-Parser (`eda-parser/parser.py`) erfasst dafür neu das Anfangsdatum der "Zeitraum"-Spalte
  der Gesamtübersicht (bisher nur das Enddatum), als reines `DATE` ohne Zeitzonen-Bezug (neue
  Spalten `eda_measurements.teilnahme_von`/`invoice_items.teilnahme_ab`,
  `database/migrate_20261018c.sql`). Bereits importierte Monate müssen dafür einmal erneut
  importiert werden (siehe `docs/BETRIEBSHANDBUCH.md`).
- **Alle Rechnungen eines Abrechnungslaufs als ZIP herunterladen.** Neuer Button "Quartal als
  ZIP" auf `/portal/billing/invoices` (nutzt den dort bereits vorhandenen Quartal-Filter) --
  lädt `Rechnungen_<Quartal/Monat>.zip` mit einer PDF-Datei je Rechnung, eingefrorene
  (freigegebene) Rechnungen aus der gespeicherten Datei, Entwürfe live gerendert. Neue Route
  `/portal/billing/invoices.zip`, neue PHP-Erweiterung `zip` im `webapp`-Image.
- **"netto" weiter aufgeräumt.** Die Jahresübersicht eines Mitglieds (`/portal/.../jahresuebersicht`)
  zeigte bisher immer drei Spalten Netto/USt/Brutto -- bei einem Kleinunternehmer (keine USt,
  netto = brutto) stand die USt-Spalte dadurch in jeder Zeile sinnlos mit 0,00 € da. Zeigt jetzt
  bei Kleinunternehmern nur noch eine einzige "Betrag"-Spalte, bei Standard-Steuermodell
  unverändert alle drei. "(anteilig, X Monate)" heißt bei genau einem Monat jetzt korrekt
  "(anteilig, 1 Monat)" (Einzahl) statt "1 Monate".
- **Ausführungsdatum-Auswahl beim SEPA-XML-Download.** Vor dem Herunterladen der
  SEPA-Sammellastschrift (pain.008, `/portal/billing`) erscheint jetzt ein Pop-up mit 8 wählbaren
  Tagen (statt bisher einem starr aus `+14 Tagen` berechneten Datum). Nicht wählbar sind
  Wochenenden, österreichische gesetzliche Feiertage und TARGET2-Schließtage
  (`isBankingDay()`/`nextBankingDay()`, `webapp/src/functions.php`) -- Ostern dafür selbst per
  Gauß-/Meeus-Algorithmus berechnet (keine externe API/PHP-`calendar`-Erweiterung, siehe
  Begründung bei `sepaSanitize()` unten). Das erste gültige Datum ist vorausgewählt; bei einem
  erneuten Download desselben Abrechnungslaufs das zuletzt gewählte
  (`billing_runs.sepa_collection_date_used`, `database/migrate_20261018d.sql`). Die Auswahl wird
  serverseitig unabhängig vom Frontend erneut geprüft (`validateSepaExecutionDate()`, HTTP 422
  bei einem ungültigen/gesperrten Datum).
- **Dasselbe Pop-up für die SEPA-Sammelüberweisung (pain.001, Gutschriften) -- aber ab heute statt
  erst nach 14 Tagen.** Anders als die Lastschrift braucht eine Überweisung keine
  Vorabankündigungsfrist -- die EEG zahlt dabei selbst aus und kann das sofort tun (Patrick,
  18.10.2026: "ich kann es ja gleich ab heute überweisen ... brauche keine zwei Wochen zu
  warten"). `/portal/billing/gutschriften` zeigt deshalb nicht 8 Kalendertage mit einzelnen
  gesperrten Tagen, sondern direkt 20 tatsächlich wählbare Bankarbeitstage ab heute
  (`bankingDayTiles()`, Wochenenden/Feiertage werden beim Zählen übersprungen statt als gesperrte
  Kachel angezeigt; `validateTransferExecutionDate()` für die serverseitige Prüfung,
  `billing_runs.sepa_transfer_date_used`).
- **Strukturierte Postadresse in SEPA-XML-Dateien (pain.001/pain.008), vorsorglich ergänzt.** Das
  EPC-Regelwerk verlangt ab einem Stichtag (ursprünglich 15.11.2026, vom EPC im September 2026
  verschoben, neuer Termin noch nicht bekannt) für Dbtr/Cdtr entweder eine vollständig
  strukturierte oder zumindest "hybride" Adresse (mindestens Ort + Land als eigene Felder) --
  eine rein unstrukturierte Adresse (nur freier Fließtext) wird die Bank ab diesem Stichtag
  zurückweisen, sobald überhaupt eine Adresse mitgeschickt wird. Neue `sepaPostalAddressXml()`
  (`webapp/src/functions.php`) baut den `<PstlAdr>`-Block mit Straße/PLZ/Ort/Land (Land mangels
  eigenem DB-Feld hart auf "AT" gesetzt, reine Inlands-Plattform) für Dbtr, Cdtr UND InitgPty in
  beiden Dateien; fehlt die Adresse komplett, bleibt der Block einfach weg. Neue
  `splitEegAddress()` zerlegt die bisher einzeilige EEG-Adresse (`communities.address`) in
  Straße/PLZ/Ort. Lokal gegen die echten ISO-20022-XSD-Schemas (pain.001.001.09/pain.008.001.08)
  validiert -- auch mit den neuen Adressfeldern weiterhin fehlerfrei.
- **SEPA-Sammelüberweisung (pain.001) auf das neue Nachrichtenformat pain.001.001.09 umgestellt.**
  Gleicher (aktuell verschobener) EPC-Stichtag wie die strukturierte Postadresse direkt darüber:
  das bisher verwendete `pain.001.001.03` wird dann nicht mehr unterstützt. Drei Änderungen
  gegenüber `.03` (sonst identische Elementreihenfolge, XSD-geprüft): neuer Namespace, `<BICFI>`
  statt `<BIC>` (wie schon bei der Lastschrift seit `pain.008.001.08`), `<ReqdExctnDt>` jetzt mit
  verschachteltem `<Dt>`-Element statt einem direkten Datumswert. Lokal gegen das echte
  `pain.001.001.09`-XSD validiert.

### Behoben
- **Neuigkeiten-Badge in der eingeklappten Sidebar unsichtbar.** Der rote Badge (z. B. bei
  "Support-Tickets") wurde bei eingeklappter Sidebar (nur Icons, 52px breit) komplett
  abgeschnitten -- `.sidebar` hat `overflow-x:hidden`, und für Icon + Abstand + Badge war im
  schmalen Zustand kein Platz mehr. Dadurch war der Hinweis auf Neuigkeiten nur sichtbar, wenn
  man den jeweiligen Menüpunkt bereits geöffnet hatte -- genau das Gegenteil des Sinns eines
  Benachrichtigungs-Badges. Jetzt wird der Badge im eingeklappten Zustand zu einem kleinen
  Punkt ohne Zahl direkt auf dem Icon selbst (`.sidebar.collapsed a .badge`, absolut
  positioniert), bleibt also auch dort sichtbar. **Nachgebessert:** Der Punkt übernahm dabei
  zunächst die blasse Pastellfarbe von `.badge-red`/`.badge-yellow` (gedacht für eine Pille MIT
  Zahl, nicht für einen reinen Punkt) -- im Dark Mode praktisch unsichtbar. Jetzt fixes,
  kräftiges Rot/Orange (`.sidebar.collapsed a .badge-red`/`-yellow`, unabhängig vom Theme).
  Ebenso beim Rollen-Umschalter das 🔴-Emoji vor den Options-Namen wieder entfernt (dessen
  Farbe lässt sich innerhalb einer `<option>` nicht per CSS beeinflussen, wirkte blass/falsch)
  -- der verlässliche Hinweis bleibt der kleine, farblich fixierte Punkt am Dropdown selbst.
- **Dark Mode: Support-Ticket-Nachrichten des Mitglieds unlesbar (weißer Text auf hellem
  Kasten).** Die Nachrichten-Blase für die eigene Nachricht in Support-Ticket-Threads
  (`my_support_detail.php`, `support_ticket_detail.php`) war fix `background:#eff6ff` ohne
  eigene Textfarbe -- im Dark Mode landete die geerbte, fast weiße Body-Textfarbe auf dem
  weiterhin hellen Kasten. Jetzt neue Klasse `.msg-bubble-member` in `app.css` mit eigener
  Dark-Mode-Variante (gleiches Blau-Schema wie `.btn-tint-blue`). Anschließend die ganze
  Plattform nach demselben Muster durchsucht (hartcodierte Hintergrundfarben ohne passende
  Textfarbe) -- keine weiteren Treffer; alle übrigen Fälle sind entweder rein dekorativ (Balken
  ohne Text) oder bewusst fix (Unterschrift-Canvas, PDF/Druck-Vorlagen, E-Mail-Vorschau, die
  einen echten Mail-Client simuliert).
- **ESP32-Firmware: OTA-Hostname war für alle Geräte identisch, führte bei mehreren
  gleichzeitig laufenden Geräten zu mDNS-Namenskonflikt.** `ArduinoOTA.setHostname("p1-smartmeter")`
  war hart codiert und für jedes geflashte Gerät gleich -- beim Testen mit mehreren physischen
  Boards zeigte `dns-sd -B _arduino._tcp` gleichzeitig `p1-smartmeter` UND `p1-smartmeter-2`
  (mDNS löst Namenskollisionen selbst per Auto-Suffix auf, das sich aber je nach Bootreihenfolge
  ändern kann und keinem bestimmten physischen Gerät zuverlässig zuzuordnen ist). Jetzt eindeutig
  je Gerät (`p1-smartmeter-XXXX`, letzte 4 Hex-Stellen der Chip-MAC), gleiches Muster wie der
  bereits vorher korrekt eindeutige Setup-AP-Name (`P1-Setup-XXXX`).
- **Über Microsoft Graph versendete E-Mails landeten nicht im "Gesendete Elemente"-Ordner.**
  `Mailer::send()` rief `sendMail` bisher mit `saveToSentItems: false` auf -- technisch kam
  jede Mail an (HTTP 202), aber im Postfach der konfigurierten `sender_address` war im
  Postausgang nichts zu sehen. Jetzt `saveToSentItems: true`, damit Passwort-Resets,
  Vertrags-/Rechnungs-PDFs, Erstlogin-Einladungen usw. auch über Outlook/OWA nachvollziehbar
  sind.
- **Öffentliches Live-Dashboard: "Erzeugung heute" konnte 0 kWh zeigen, obwohl real eingespeist
  wurde.** Die Tageskennzahl (`/api/live/:slug`) berechnete den Basiswert als ERSTE Messung des
  Tages (`MIN(...) WHERE time >= CURRENT_DATE`) -- bei nur 1-2 Messwerten "heute" (z. B. beim
  manuellen Testen mit `mosquitto_pub`, siehe ESP32-Firmware-README) ergab das MAX = MIN = 0.
  Jetzt wird stattdessen die letzte bekannte Messung VOR dem heutigen Tag als Basis genommen
  (fällt nur dann auf 0 zurück, wenn ein Zählpunkt buchstäblich noch nie zuvor gemeldet hat --
  dann lässt sich "heute" nicht sinnvoll von "insgesamt" trennen).
- **ESP32: OTA-Netzwerkport erschien nicht in der Arduino-IDE.** `ArduinoOTA` war korrekt
  eingerichtet (Hostname/Passwort/Callbacks/`begin()`/`handle()`) -- die wahrscheinlichste
  Ursache lag am standardmäßig aktiven ESP32-Modem-Sleep, der eingehende mDNS-Multicast-Pakete
  verzögert/verwirft und den Port dadurch nur unzuverlässig sichtbar machte. `WiFi.setSleep(false)`
  nach dem WLAN-Connect ergänzt (kostet bei einem dauerhaft am Netzteil hängenden Gerät keinen
  relevanten Strom).
- **Live-Leistungswerte (API + Dashboards) waren um ein Vielfaches zu hoch.** `GET /api/v1/live`,
  das öffentliche Live-Dashboard (`/api/live/:slug`) und die "Community-Gesamtleistung live"-Kachel
  im Obmann-Dashboard summierten `power_bezug_w`/`power_einspeisung_w` über ALLE Messzeilen eines
  2-Minuten-Fensters statt nur den jeweils neuesten Wert pro Zählpunkt zu nehmen -- bei
  5-Sekunden-Sendeintervall (seit der Live-Interval-Änderung) macht das bis zu ~24 Zeilen pro
  Zähler, die aufsummiert wurden. Ein Mitglied sah in Node-RED z.B. 70.000 W statt tatsächlicher
  5,8 kW Einspeisung. Behoben mit `DISTINCT ON (metering_point_id) ... ORDER BY ... time DESC`
  (jeweils nur die neueste Zeile pro Zähler), zusätzlich im Live-Dashboard: die Tageskennzahl
  (`today_kwh`) summierte kumulative Zählerstände über Zeit und Zähler hinweg statt pro Zähler
  Max-Min zu bilden, und die Zeitreihen-Chart-Daten summierten ebenfalls zeilenweise statt
  zuerst pro Bucket/Zähler zu mitteln und dann über die Zähler zu summieren.
- **Rohe Platzhalter in der Passwort-Reset-Mail.** Die Vorlage nutzte `{{anrede}} {{nachname}}`,
  die Reset-Route übergab diese Werte aber nicht — beim Empfänger stand wörtlich
  „{{anrede}} {{nachname}},". Die Werte werden jetzt übergeben (aus dem Mitgliedsdatensatz, sonst
  neutral aus dem Login-Konto). Zusätzlich als generelles Sicherheitsnetz: **unbefüllte
  Platzhalter werden vor dem Versand entfernt**, damit nie wieder Vorlagen-Code in einer Mail
  landet (`stripUnresolvedPlaceholders()`, 4 Tests).
- **E-Mail-Vorlagen SEPA-Vorabinfo & Mahnung im Admin editierbar.** Beide Keys fehlten in der
  Whitelist der Vorlagen-Speicherroute – ein Speichern lief auf HTTP 400. Ergänzt.
- **SEPA-Test-XML: Beispiel-IBANs prüfziffern-gültig.** Die Debtor-IBANs der Testdatei waren
  frei erfunden und wurden vom Bank-Prüftool (zu Recht) als ungültig abgewiesen – jetzt
  Mod-97-korrekte AT-Test-IBANs. Zusätzlich überspringt der echte SEPA-Export Mitglieder mit
  ungültiger IBAN (statt die ganze Sammellastschrift von der Bank zurückweisen zu lassen).
- **SEPA-Sammellastschrift/-Überweisung von der Bank abgelehnt (Vorfall 18.10.2026: Unterstrich
  in der EndToEndId).** George/Sparkasse wies die gesamte Datei zurück, weil die EndToEndId
  (abgeleitet aus der Rechnungsnummer, z. B. `RE-260007_RC108175`) einen Unterstrich enthielt --
  SEPA erlaubt im "Latin Character Set" nur `a-z A-Z 0-9 / - ? : ( ) . , ' +` und Leerzeichen; ein
  einziges unzulässiges Zeichen in EINEM Feld lässt die Bank die komplette Datei verwerfen, nicht
  nur die betroffene Transaktion. Neue zentrale Funktion `sepaSanitize()`
  (`webapp/src/functions.php`) ersetzt Unterstriche durch Bindestriche, transliteriert deutsche
  Umlaute/ß explizit (ä→ae, ö→oe, ü→ue, ß→ss, z. B. "Höfferer"→"Hoefferer") sowie weitere
  Diakritika über eine fest hinterlegte Tabelle (bewusst nicht per `iconv(...,
  'ASCII//TRANSLIT', ...)` -- auf dem Alpine/musl-Basisimage von `webapp` unzuverlässig/teils gar
  nicht verfügbar, dieselbe Klasse von Problem wie zuvor bei den PHP-Erweiterungen `zip`/
  `calendar`), entfernt alle übrigen nicht erlaubten Zeichen und kürzt auf die SEPA-Feldlängen
  (EndToEndId/MsgId/PmtInfId/MndtId 35, Namen 70, Verwendungszweck 140). Jetzt konsequent auf
  JEDES Textfeld in `sepaPain008Xml()` UND `sepaPain001Xml()` angewendet (EndToEndId, MsgId,
  PmtInfId, MndtId, Dbtr-/Cdtr-/InitgPty-Namen, Verwendungszweck, CdtrSchmeId) statt nur
  vereinzelt. Lokal mit den echten ISO-20022-XSD-Schemas (pain.001.001.03/pain.008.001.08)
  gegengeprüft -- beide Beispieldateien validieren fehlerfrei, Summen/Transaktionsanzahl
  unverändert korrekt.
- **Fälligkeitsdatum auf der Rechnung konnte auf ein Wochenende/einen Feiertag fallen.** Bisher
  starr `Rechnungsdatum + Vorlauftage`, ohne Rücksicht auf Bankarbeitstage -- z. B. Q3-2026:
  18.10. + 14 Tage = 01.11. (Sonntag UND Allerheiligen). Wird jetzt automatisch auf den nächsten
  Bankarbeitstag verschoben (`nextBankingDay()`, siehe oben). Betrifft nur künftige, noch nicht
  eingefrorene Rechnungen -- ein bereits eingefrorenes PDF (`pdf_frozen_path`) bleibt unverändert.

### Behoben / Betrieb (Vorfall 23.07.2026)
- **DB-Datenverlust-Fallstrick behoben:** `timescaledb-ha`-Mount auf das echte PGDATA
  (`/opt/eeg/timescaledb:/home/postgres/pgdata`) korrigiert und Image auf feste Digest gepinnt.
  Der bewegliche `:pg16`-Tag hatte PGDATA unbemerkt verschoben, wodurch die DB nach einem
  Container-Neubau leer wirkte.
- **Backup gehärtet** (`scripts/backup.sh`): prüft den Dump auf Gültigkeit (nicht leer, lesbar),
  rotiert (letzte 14), und **alarmiert per E-Mail** ans Admin-Postfach bei Fehlschlag
  (`scripts/backup_alert.php`, Microsoft-Graph-Versand). Cron-Zeitplan auf 02:00 dokumentiert
  inkl. Prüfschritt „ist der Cron wirklich installiert".
- **Neue Doku** `docs/INFRASTRUKTUR_PFADE.md`: vollständige Pfad-/Mount-Übersicht mit Diagramm
  und Erklärung des PGDATA-Fallstricks; in CLAUDE.md + Obsidian verlinkt.
- **Backup-Prüfung repariert:** `backup.sh` verwarf gültige Dumps fälschlich (pg_restore -l über
  eine Pipe schlägt bei custom-format immer fehl); jetzt Prüfung über eine seekbare Datei.
  `backup_alert.php` crashte an nicht definiertem `STDERR` (Aufruf per stdin).
- **Datei-Backup repariert & erweitert:** `backup-storage.sh` sicherte nur `uploads/avatars` +
  `uploads/members` (Ergebnis: leeres 45-Byte-Archiv). Jetzt wird **das komplette**
  `webapp-storage` gesichert (inkl. `pdfs/` mit Verträgen/Rechnungen und den
  Beitrittserklärungen = SEPA-Mandaten), mit Inhalts-Prüfung und Fehler-Alarm.
- **NAS-Sync** (`sync-to-nas.sh`) alarmiert jetzt ebenfalls per E-Mail bei Fehlschlag.
- **Alarm-Empfänger konfigurierbar** (Platform-Admin → E-Mail-Einstellungen, zwei Felder;
  `migrate_20260806`), damit die Alarmierung nach einem Geräteumzug ohne Code-Änderung
  weiterläuft.

## [0.9.1] – 2026-07-23
### Geändert
- **Abrechnungs-Freigabe nach EDA-Datenqualität statt starrer 60-Tage-Frist**: Ein Lauf kann
  freigegeben werden, sobald die Werte belastbar sind (EDA-Monatsbericht meldet den Zeitraum als
  vollständig **und** es liegen keine L3-Ersatzwerte mehr vor) — auch früher als nach 60 Tagen,
  bzw. gesperrt, solange die Daten unvollständig sind. Neue Spalte `billing_runs.eda_status`
  (aus dem Eder-XLSX-Monatsbericht), Auswahl in der Abrechnungsübersicht; `freigabe_nach` bleibt
  nur noch informativ. Siehe `docs/EDA_DATENQUALITAET.md`.
### Behoben
- **Abrechnungs-Datenfilter**: Die EDA-Mengensummen wurden über `quality IN ('L2','L3')`
  gebildet — das schloss die **besten** Werte (L1, gemessen) aus und rechnete die **nicht
  belastbaren** (L3) mit. Korrigiert auf `('L1','L2')`.
### Doku
- `docs/RASPBERRY_STABILITAET.md` an den tatsächlichen Befund angepasst (NVMe über PCIe,
  Root-FS read-write → USB-SATA/read-only ausgeschlossen; persistentes journald empfohlen,
  Verdacht auf OOM/Unterspannung/NVMe-Link/systemd refokussiert).

## [0.9.0] – 2026-07-22
Erster versionierter Meilenstein: die Plattform ist funktional weitgehend vollständig, aber
noch vor dem echten Produktivstart.

### Enthalten (Funktionsumfang zum Zeitpunkt 0.9.0)
- **Mandantenfähigkeit**: mehrere EEGs auf einer Installation, Datentrennung via PostgreSQL
  Row-Level Security.
- **Mitgliederverwaltung**: Anlage manuell und über ein öffentliches Online-Beitrittsformular
  (inkl. IBAN-Prüfziffernvalidierung, Zählpunktübernahme, E-Signatur der Beitrittserklärung).
- **Verträge**: Bezugs-/Einspeisevereinbarung als LaTeX-PDF, E-Signatur-Workflow, Versand per
  Microsoft-Graph-Mail.
- **Abrechnung**: Quartalslauf auf Basis der EDA-Daten, anteiliger Mitgliedsbeitrag bei
  unterjährigem Beitritt, zweistufiger Ablauf (berechnen → Rechnungen einzeln prüfen/anpassen →
  freigeben), manuelle Zusatzpositionen, 60-Tage-Korrekturfenster.
- **Rechnung**: neues 4-spaltiges Layout, Positionen pro Zählpunkt, Kleinunternehmer-/
  UID-Ausweis, SEPA-Vorabankündigung, eigenes EEG-Logo, konfigurierbarer Footer (Kontakt/Bank).
- **Plattform-Admin**: EEG-Verwaltung, Benutzer-/Rollenverwaltung, E-Mail-Einstellungen
  (Microsoft Graph, Signatur, Reply-To), Datei-/Vorlagen-Manager mit Variablen-Referenz.
- **Mitglieder-Portal**: eigene Verträge/Rechnungen/Dateien, API-Zugänge, DSGVO-Datenexport.
- **Betrieb**: Ein-Befehl-Setup (`scripts/setup.sh`), Backup/NAS-Sync, Docker-Log-Rotation,
  Doku zur Raspberry-Stabilität (Watchdog).
- **Qualität**: abhängigkeitsfreie Test-Suite (`tests/`) + GitHub-Actions-CI.

[Unreleased]: https://github.com/ropperp/eeg-platform/compare/v0.9.1...HEAD
[0.9.1]: https://github.com/ropperp/eeg-platform/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/ropperp/eeg-platform/releases/tag/v0.9.0
