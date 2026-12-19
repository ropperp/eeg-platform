# Design-Regeln stromfueralle

Gilt für Website, Anmeldung, Portal und Verwaltung, in **allen** auswählbaren Designs
(Platform-Admin → Einstellungen → Design). Jede Oberflächen-Änderung wird vor dem Fertigmelden in
jedem Design geprüft (1440 px und 390 px, hell und dunkel).

## Design-System

- Designs: `klassisch` (= `app.css`), `glas` (`glass.css`/`site-glass.css`), `schlicht`, `modern`, `sand`
  (je eine Datei unter `webapp/public/assets/css/`). Liste: `PLATFORM_DESIGNS` in `public/index.php`,
  erlaubte DB-Werte: Constraint `platform_settings_portal_design_check` (Migration).
- Farben, Abstände, Radien und Schatten kommen aus den Variablen in `app.css` (`:root`, `[data-theme="dark"]`).
  Ein Design definiert **zuerst** diese Variablen um (`[data-design="…"]`) und danach nur gezielte
  Bauteil-Regeln. Neue Komponenten nutzen `var(--…)`, keine festen Farbwerte.
- Energiefluss und Live-Diagramm: `--flow-sun`, `--flow-use`, `--flow-grid-in` (Netz-Bezug), `--flow-grid-out`
  (Einspeisung) – gelesen von `energy-flow.js` und `live.php`.
- Gut/schlecht in Views (Gutschrift, offener Betrag, Fehlertext): `--ok`, `--bad` statt fester `#16a34a`/`#dc2626`.
- Bestehende Designs bleiben auswählbar. Neues Design = neue Datei + Eintrag in `PLATFORM_DESIGNS`,
  `PLATFORM_DESIGN_NAMES`, Auswahl in `admin_mail_settings.php`, Vorschau `.design-preview-…` in `app.css`,
  Laden in `layouts/base.php` und `layouts/portal.php`, Migration für den Constraint, `docs/APP_API.md`.
- Kein Webfont von fremden Servern (CSP `'self'`, DSGVO): Systemschriften.

## Stil: modern, aber nicht nach KI

- Kein Lila/Blau-Verlauf, keine Glas-Effekte, kein Leuchten, keine Neon-Blobs.
- Keine Emojis als Icons, keine generischen Phrasen, keine erfundenen Zahlen.
- Keine Karten in Karten, nicht alles gleich große Kacheln mit großem Radius, kein farbiger Rand links an
  jeder Karte, Linien statt Schatten.
- Eine Hauptaussage pro Seite, viel Weißraum, ruhige Farben mit einer Akzentfarbe.
- Zahlen mit Einheit, gleich breite Ziffern (`font-variant-numeric: tabular-nums`).
- Lesbarkeit: Kontrast mindestens WCAG AA (Text 4,5 : 1, Bedienelemente/große Schrift 3 : 1), Text ab 16 px,
  Tippflächen am Handy groß genug, kein waagrechtes Scrollen.

## Design „Sand“ (19.12.2026)

| Rolle | Hell | Dunkel | Verwendung |
|---|---|---|---|
| Seite | `#e9e1d5` | `#1c1a17` | Hintergrund, dominiert |
| Fläche | `#f4efe7` | `#26231f` | Karten, Tabellen, Felder, Seitenleiste |
| Text | `#1f1d1a` | `#e9e1d5` | kein reines Schwarz |
| Marke | `#19c37d` (Logo) | gleich | Hauptknöpfe, aktive Navigation, EEG-Knoten – nur als Fläche mit dunkler Schrift |
| Text-Grün | `#0b6e45` | `#19c37d` | grüne Schrift/Icons |
| Netz | `#2346ff` | `#7d8cff` | Netz in Energiefluss und Diagrammen, Fokusring (Links sind Text-Grün, unterstrichen) |
| Sonne | `#ff6a13` | gleich | PV/Einspeisung – nur Fläche/Linie, Text-Variante `#9a3a08` / `#ff8a4c` |

- Grün, Orange und Blau zusammen höchstens ca. 10–15 % der Fläche.
- Gleiche Bedeutung überall: Grün = Gemeinschaft/EEG, Orange = Sonne/Einspeisung, Blau = Netz-Bezug
  (Energiefluss: Netz-Leitung blau bei Bezug, orange bei Einspeisung).
- Kontraste stehen im Kopf von `sand.css`.

### Zwei Bereiche, eine Marke

| Bereich | Layout | Seite | Datenkarten | Text |
|---|---|---|---|---|
| Öffentliche Webseite (Startseite, Infos, Anmeldung) | `layouts/base.php` | Sand `#e9e1d5` | `#f4efe7` | `#1f1d1a` |
| Backoffice (Mitgliederbereich, Verwaltung) | `layouts/portal.php` (`<html data-area="portal">`) | `#f8f6f2` | `#ffffff` | `#1f1d1a` |
| Dunkel: Webseite / Backoffice | | `#1c1a17` / `#161513` | `#26231f` / `#221f1c` | `#e9e1d5` |

- Beides nur über die Variablen in `sand.css` (`[data-area="portal"]` setzt `--gray-50`, `--white`, `--gray-100/200` um),
  keine festen Farben in Views.
- Logo-Grün für Knöpfe und Navigation, in **allen** Diagrammen: Blau = Netz, Orange = Sonne, Logo-Grün = Gemeinschaft.
  Variablen: `--flow-*` (Energiefluss, Live-Diagramm), `--chart-*` (Flächendiagramme Verbrauch/Einspeisung), `--ok`/`--bad`.

### Logo

- Nur Logo-Dateien mit **transparentem** Grund. Standard: `assets/images/logo.png` (dunkle Schrift, für helle Flächen) und
  `assets/images/logo-dark.png` (helle Schrift), das Dockerfile legt sie als `logo-light.png`/`logo-dark.png` ab; per CSS
  (`.logo-img-light`/`.logo-img-dark`) wird je nach Hell/Dunkel umgeschaltet. Ein Upload unter `/admin/templates` gewinnt –
  dort ebenfalls nur transparente PNGs hochladen.
- Kein `mix-blend-mode` als Ersatz für Transparenz.
- Die SVG-Fassungen aus dem Logo-Paket setzen den Schriftzug als `<text>` ohne eingebettete Schrift (sähe je nach Gerät
  anders aus), deshalb PNG.

### Startseite: Bilder

- Hero (nur Sand, wenn ein Hero-Banner hochgeladen und eingeschaltet ist): das bestehende Banner als `<picture>` mit
  WebP-`srcset` (960/1920 px, gleiche Angaben wie der Preload), `fetchpriority="high"`; Ausschnitt per `object-fit`:
  Handy 4:5, Desktop 16:9. Überschrift links oben auf dem Himmel, nur dezenter Verlauf dort. Darüber eine dünne
  Energiefluss-Linie (SVG, Logo-Grün, 16 s pro Durchlauf), bei `prefers-reduced-motion` ohne Bewegung.
  Andere Designs: Banner wie bisher als Hintergrund.
- Weitere Bilder: `loading="lazy"`, `width`/`height` gesetzt, deutscher Alt-Text, WebP unter `public/images/`
  (feste Dateinamen, Austausch ohne Code-Änderung):

| Datei | Größe | Abschnitt |
|---|---|---|
| `public/images/so-funktionierts-nachbarhaeuser.webp` | 1600 × 1000 | „So funktioniert's“ (Nachbarhäuser) |
| `public/images/gemeinschaft-nachbarn-garten.webp` | 1600 × 1000 | „Gemeinschaft“ (Nachbarn im Garten) |
| `public/images/technik-zaehlerkasten-ausleseeinheit.webp` | 1600 × 1000 | „Echtzeit-Energie“ (Zählerkasten mit Ausleseeinheit) |

## Code

- So einfach wie möglich: keine neue Bibliothek, wenn Browser oder bestehender Code es kann.
- Für Bibliotheken aktuelle Doku über Context7 holen.
- Prüfung: Sub-Agenten `design-reviewer` (Screenshots, Kontrast, KI-Look) und `code-reviewer` (Diff).
