<!DOCTYPE html>
<?php $siteDesign = function_exists('platformDesign') ? platformDesign() : 'klassisch'; // Admin -> Einstellungen -> Design ?>
<html lang="de" data-design="<?= $siteDesign ?>" data-hero="<?= (function_exists('heroBannerEnabled') && !heroBannerEnabled()) ? 'aus' : 'an' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Strom für alle') ?></title>
  <?php
  // SEO/Social-Meta: jede Seite kann $pageDescription/$pageCanonical/$pageOgImage/$pageNoindex
  // VOR ob_start() setzen (gleiches Muster wie $pageTitle) -- hier nur sinnvolle Fallbacks, damit
  // keine Seite diese Tags komplett vergisst. $pageCanonical ohne Query-String (z.B. ?success=...
  // nach einem Formular-Submit soll nicht als eigene, separat indexierbare URL gelten).
  $pageDescription = $pageDescription ?? 'Strom für alle -- die Plattform für Erneuerbare-Energie-Gemeinschaften (EEG) in Österreich: Mitgliederverwaltung, automatisierte Abrechnung und Echtzeit-Energiedaten.';
  $pageCanonical = $pageCanonical ?? (AppConfig::get()->marketingBaseUrl() . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
  $pageOgImage = $pageOgImage ?? AppConfig::get()->marketingBaseUrl() . '/assets/images/og-image.png';
  ?>
  <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
  <link rel="canonical" href="<?= htmlspecialchars($pageCanonical) ?>">
  <?php if (!empty($pageNoindex)): ?>
  <meta name="robots" content="noindex, nofollow">
  <?php endif; ?>
  <!-- Open Graph / Twitter Card -- Vorschau, wenn ein Link zu dieser Seite verschickt wird
       (WhatsApp, Slack, Facebook, Twitter/X, ...). -->
  <meta property="og:site_name" content="Strom für alle">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="de_AT">
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? 'Strom für alle') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
  <meta property="og:url" content="<?= htmlspecialchars($pageCanonical) ?>">
  <meta property="og:image" content="<?= htmlspecialchars($pageOgImage) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle ?? 'Strom für alle') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription) ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($pageOgImage) ?>">
  <!-- Favicon: Standard aus dem Blitz-Icon-Teil des Logos ausgeschnitten, transparenter
       Hintergrund (Patrick, 29.10.2026: weißer Kasten im Browser-Tab bei Dark Mode), über
       /admin/templates (favicon-source.png) individuell ersetzbar -- siehe
       generateFaviconAssets()/serveFaviconFile() in index.php, diese Pfade sind dafür PHP-
       Routen, keine echten statischen Dateien unter webapp/public/. favicon.ico bündelt 16/32px
       als PNG-in-ICO (von jedem modernen Browser unterstützt, seit Windows Vista Standard). -->
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon-32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="/assets/images/favicon-16.png">
  <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
  <link rel="manifest" href="/site.webmanifest">
  <link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('/assets/css/app.css')) ?>">
  <?php if ($siteDesign === 'schlicht'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('/assets/css/schlicht.css')) ?>">
  <?php endif; ?>
  <?php if ($siteDesign === 'modern'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('/assets/css/modern.css')) ?>">
  <?php endif; ?>
  <?php if ($siteDesign === 'sand'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('/assets/css/sand.css')) ?>">
  <?php endif; ?>
  <?php if ($siteDesign === 'glas'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('/assets/css/site-glass.css')) ?>">
  <?php endif; ?>
  <script nonce="<?= cspNonce() ?>">(function(){if(localStorage.getItem('darkMode')==='1')document.documentElement.setAttribute('data-theme','dark');})()</script>
  <!-- Markiert synchron (vor dem ersten Malen), dass JS verfügbar ist -- app.css nutzt das,
       um z.B. den Hero-Text erst dann per CSS auszublenden, wenn tatsächlich eine Animation
       (site-animations.js, unten) übernehmen wird. Ohne JS bleibt alles normal sichtbar. -->
  <?php $pageNeeds = pageScriptNeeds($content ?? ''); ?>
  <?php if ($pageNeeds['animations']): ?>
  <script nonce="<?= cspNonce() ?>">document.documentElement.classList.add('js-anim');</script>
  <?php endif; ?>
  <?php if (!empty($extraHead)): ?>
  <?= $extraHead ?>
  <?php endif; ?>
  <script src="<?= htmlspecialchars(assetUrl('/assets/js/ui-actions.js')) ?>" defer></script>
</head>
<body>

<header class="navbar">
  <div class="container inner">
    <a href="<?= htmlspecialchars(marketingUrl('/')) ?>" class="logo">
      <?php if ($siteDesign === 'glas'): // Neuer Look: immer das weiße Logo (Patrick, 14.11.2026) ?>
      <img src="/assets/images/logo-white.png?v=<?= @filemtime(ROOT . '/public/assets/images/logo-white.png') ?: 1 ?>" alt="Strom für alle" class="logo-img logo-img-glass">
      <?php else: ?>
      <img src="<?= htmlspecialchars(logoAssetUrl('light')) ?>" alt="Strom für alle" class="logo-img logo-img-light">
      <img src="<?= htmlspecialchars(logoAssetUrl('dark')) ?>" alt="Strom für alle" class="logo-img logo-img-dark">
      <?php endif; ?>
    </a>
    <!-- Patrick, 01.11.2026 (Handy-Screenshot + Nachbesserung): Hamburger-Menü statt dreizeiligem
         Umbruch. Theme-Umschalter bewusst AUSSERHALB von #main-nav (eigener Nachbesserungs-
         wunsch: "beim Hamburger-Symbol", also immer sichtbar, nicht im aufklappbaren Menü
         versteckt) -- .navbar-controls hält beide zusammen, damit sich am Desktop-Layout
         nichts ändert (dieselbe visuelle Abfolge wie vorher: Umschalter direkt vor den
         Nav-Links). #main-nav selbst ist mobil ein schwebendes, halbtransparentes Dropdown
         (siehe app.css) statt den Seiteninhalt nach unten zu schieben -- schließt sich
         automatisch beim Scrollen (siehe closeMobileNavOnScroll() unten). -->
    <div class="navbar-controls">
      <button id="theme-toggle" data-onclick="toggleDark" title="Hell/Dunkel umschalten" class="theme-toggle-btn">
        <?= icon('moon', 'theme-icon-moon') ?><?= icon('sun', 'theme-icon-sun') ?>
      </button>
      <nav id="main-nav">
      <a href="<?= htmlspecialchars(marketingUrl('/funktionen')) ?>">Funktionen</a>
      <a href="<?= htmlspecialchars(marketingUrl('/faq')) ?>">FAQ</a>
      <a href="<?= htmlspecialchars(marketingUrl('/live')) ?>">Live-Anzeige</a>
      <a href="<?= htmlspecialchars(marketingUrl('/kontakt')) ?>">Kontakt</a>
      <?php if (Auth::check()): ?>
        <a href="<?= htmlspecialchars(portalUrl('/portal/dashboard')) ?>">Portal</a>
        <?php if (Auth::isPlatformAdmin()): ?>
          <a href="<?= htmlspecialchars(portalUrl('/admin')) ?>">Admin</a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars(portalUrl('/portal/logout')) ?>">Abmelden (<?= htmlspecialchars(Auth::userName()) ?>)</a>
      <?php else: ?>
        <a href="<?= htmlspecialchars(portalUrl('/portal/login')) ?>" class="btn btn-primary" style="padding:.4rem .9rem">Anmelden</a>
        <a href="<?= htmlspecialchars(marketingUrl('/beitreten')) ?>" class="btn btn-secondary" style="padding:.4rem .9rem">Informieren und Beitreten</a>
      <?php endif; ?>
      </nav>
      <button id="mobile-nav-toggle" class="mobile-nav-toggle-btn" data-onclick="toggleMobileNav"
              aria-label="Menü öffnen" aria-expanded="false" aria-controls="main-nav">
        <?= icon('list', 'mobile-nav-icon-open') ?><?= icon('x', 'mobile-nav-icon-close') ?>
      </button>
    </div>
  </div>
</header>

<main><?= $content ?></main>

<footer>
  <div class="container">
    <div style="margin-bottom:.75rem">
      <?php // Je EEG verschiedene Dokumente führen auf eine Auswahlseite (mit Suche), plattformweite direkt. ?>
      <a href="/impressum">Impressum</a> ·
      <a href="/statuten">Statuten</a> ·
      <a href="/datenschutz">Datenschutz</a> ·
      <a href="/agb">AGBs</a> ·
      <a href="/widerruf">Widerrufsbelehrung</a> ·
      <a href="/barrierefreiheit">Barrierefreiheit</a> ·
      <a href="/preisliste">Preisliste</a> ·
      <a href="/kontakt">Kontakt</a> ·
      <a href="/funktionen">Funktionen</a> ·
      <a href="/faq">Häufige Fragen</a> ·
      <a href="/energiegemeinschaft-feldkirchen">EEG Feldkirchen</a> ·
      <a href="https://kaerntennetz.at/erneuerbare-energiegemeinschaften-eeg.htm" target="_blank" rel="noopener">Kärnten Netz: Netzgebiet prüfen</a>
    </div>
    Strom für alle · Diplomarbeit HTL Kärnten 2026/27 · Patrick Ropper, Fabian Amlacher, Alexander Brunner
    <div style="margin-top:.5rem"><?= htmlspecialchars(copyrightLine()) ?></div>
  </div>
</footer>

<?php // Optionale Skripte nur bei Bedarf (pageScriptNeeds() in functions.php). ?>
<?php if ($pageNeeds['animations']): ?>
<script src="<?= htmlspecialchars(assetUrl('/assets/js/vendor/gsap.min.js')) ?>" defer></script>
<script src="<?= htmlspecialchars(assetUrl('/assets/js/vendor/ScrollTrigger.min.js')) ?>" defer></script>
<script src="<?= htmlspecialchars(assetUrl('/assets/js/site-animations.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($pageNeeds['password']): ?>
<script src="<?= htmlspecialchars(assetUrl('/assets/js/password-toggle.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($pageNeeds['signature']): ?>
<script src="<?= htmlspecialchars(assetUrl('/assets/js/signature-pad-trim.js')) ?>"></script>
<?php endif; ?>
<script nonce="<?= cspNonce() ?>">
// CSRF-Schutz (OWASP-Audit 13.08.2026): fügt automatisch ein verstecktes Token-Feld in jedes
// method="post"-Formular der Seite ein, statt jede der ~70 Formular-Views einzeln anzufassen.
// Geprüft wird zentral in Router::dispatch() (siehe functions.php: csrfToken()/csrfValid()).
(function () {
  var token = <?= json_encode(csrfToken()) ?>;
  document.querySelectorAll('form[method="post" i]').forEach(function (form) {
    if (form.querySelector('input[name="csrf_token"]')) return;
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'csrf_token';
    input.value = token;
    form.appendChild(input);
  });
})();
function toggleDark() {
  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const next = isDark ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('darkMode', next === 'dark' ? '1' : '0');
  // Icon-Umschaltung (Mond/Sonne) läuft rein über CSS anhand [data-theme], siehe app.css --
  // kein Textaustausch mehr nötig.
}

// Hamburger-Menü (nur mobil sichtbar, siehe app.css) -- "is-open" blendet #main-nav als
// schwebendes Dropdown ein/aus (position:absolute, schiebt also nie den übrigen Seiteninhalt
// nach unten, liegt stattdessen halbtransparent über dem, was gerade darunter ist -- Patrick,
// 01.11.2026: "soll über das Bild drübergehen"). Der Button selbst tauscht per derselben
// Klasse zwischen Listen- und X-Icon (gleiches Muster wie der Mond/Sonne-Umschalter: beide
// Icons sind immer im DOM, CSS blendet je nach Klasse das passende ein).
function toggleMobileNav() {
  const nav = document.getElementById('main-nav');
  const btn = document.getElementById('mobile-nav-toggle');
  const isOpen = nav.classList.toggle('is-open');
  btn.classList.toggle('is-open', isOpen);
  btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  btn.setAttribute('aria-label', isOpen ? 'Menü schließen' : 'Menü öffnen');
}
// Klick außerhalb des geöffneten Menüs schließt es wieder -- erwartetes Verhalten bei jedem
// Dropdown/Mobile-Menü, sonst bliebe es offen, bis man aktiv den Button erneut trifft.
document.addEventListener('click', function (e) {
  const nav = document.getElementById('main-nav');
  const btn = document.getElementById('mobile-nav-toggle');
  if (nav.classList.contains('is-open') && !nav.contains(e.target) && !btn.contains(e.target)) {
    toggleMobileNav();
  }
});
// Patrick, 01.11.2026: "Wenn man [...] weiterscrollen möchte, soll das Menü [...] selbst
// zugehen" -- ein offenes, schwebendes Dropdown, das beim Scrollen über dem Seiteninhalt
// stehen bleibt, wäre verwirrend (zeigt dann nicht mehr an, WO auf der Seite man eigentlich
// ist). { passive: true } ist hier unbedenklich (kein preventDefault() nötig) und vermeidet,
// dass der Scroll-Handler das Scrollen selbst ausbremst.
window.addEventListener('scroll', function () {
  const nav = document.getElementById('main-nav');
  if (nav && nav.classList.contains('is-open')) { toggleMobileNav(); }
}, { passive: true });

// Scroll-Reveal: Elemente mit .reveal/.reveal-grid blenden beim Scrollen sanft ein
// (siehe app.css). Läuft auf jeder Seite, die dieses Layout nutzt, ist aber ein reines
// No-Op, solange keine solchen Elemente vorkommen -- aktuell nur auf der Startseite genutzt.
(function () {
  var targets = document.querySelectorAll('.reveal, .reveal-grid');
  if (!targets.length) return;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion || !('IntersectionObserver' in window)) {
    targets.forEach(function (el) { el.classList.add('is-visible'); });
    return;
  }
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15 });
  targets.forEach(function (el) { observer.observe(el); });
})();
</script>
</body>
</html>
