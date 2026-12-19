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
| Netz | `#2346ff` | `#7d8cff` | Netz im Energiefluss, Links, Fokusring |
| Sonne | `#ff6a13` | gleich | PV/Einspeisung – nur Fläche/Linie, Text-Variante `#9a3a08` / `#ff8a4c` |

- Grün, Orange und Blau zusammen höchstens ca. 10–15 % der Fläche.
- Gleiche Bedeutung überall: Grün = Gemeinschaft/EEG, Orange = Sonne/Einspeisung, Blau = Netz-Bezug
  (Energiefluss: Netz-Leitung blau bei Bezug, orange bei Einspeisung).
- Kontraste stehen im Kopf von `sand.css`.

## Code

- So einfach wie möglich: keine neue Bibliothek, wenn Browser oder bestehender Code es kann.
- Für Bibliotheken aktuelle Doku über Context7 holen.
- Prüfung: Sub-Agenten `design-reviewer` (Screenshots, Kontrast, KI-Look) und `code-reviewer` (Diff).
