<?php
// Gemeinsame Hülle der Anmelde-Seiten im Design "Schlicht" (Login, Passwort vergessen, neues
// Passwort, 2FA-Bestätigung) -- Patrick, 10.12.2026: der Glas-Look wirkt "nach KI". Deshalb hier
// bewusst das Gegenteil: ebene Flächen, kein Verlauf, kein Leuchten, keine Glas-Karte, keine
// Icons in den Feldern, linksbündig, Serifenüberschrift, eigene Strichzeichnung. Siehe
// assets/css/login-schlicht.css. Nur bei platformDesign() === 'schlicht'.
// Erwartet: $pageTitle, $authForm (HTML der Spalte mit dem Formular), optional $authScripts und
// $authIllustration (false = Zeichnung weglassen).
// WICHTIG: jedes POST-Formular braucht csrfField() -- das Auto-Einfügen per Skript aus
// base.php/portal.php gibt es hier nicht (Vorfall 14.11.2026).
$v = fn(string $f) => @filemtime(ROOT . '/public/assets/' . $f) ?: time();
$authIllustration = $authIllustration ?? true;
?><!DOCTYPE html>
<html lang="de" data-design="schlicht">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Anmelden') ?> – Strom für alle</title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="color-scheme" content="light dark">
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon-32.png">
  <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
  <link rel="stylesheet" href="/assets/css/app.css?v=<?= $v('css/app.css') ?>">
  <link rel="stylesheet" href="/assets/css/login-schlicht.css?v=<?= $v('css/login-schlicht.css') ?>">
  <script nonce="<?= cspNonce() ?>">(function(){try{if(localStorage.getItem('darkMode')==='1')document.documentElement.setAttribute('data-theme','dark');else if(localStorage.getItem('darkMode')==='0')document.documentElement.setAttribute('data-theme','light');}catch(e){}})()</script>
  <script src="/assets/js/ui-actions.js?v=<?= $v('js/ui-actions.js') ?>" defer></script>
</head>
<body class="ls-body">
  <div class="ls-page">
    <header class="ls-head">
      <a href="<?= htmlspecialchars(marketingUrl('/')) ?>" class="ls-logo" aria-label="Strom für alle – zur Startseite">
        <img class="ls-logo-light" src="/assets/images/logo.png?v=<?= $v('images/logo.png') ?>" alt="Strom für alle" width="190" height="40">
        <img class="ls-logo-dark" src="/assets/images/logo-white.png?v=<?= $v('images/logo-white.png') ?>" alt="" width="226" height="40">
      </a>
    </header>

    <main class="ls-main<?= $authIllustration ? '' : ' ls-main-single' ?>">
      <div class="ls-col">
        <?= $authForm ?>
      </div>
<?php if ($authIllustration): ?>
      <figure class="ls-figure" aria-hidden="true">
        <svg viewBox="0 0 560 400" class="ls-draw" focusable="false">
          <!-- Sonne -->
          <circle class="g-sun" cx="470" cy="62" r="26"/>
          <path class="g-line" d="M470 22v-12M470 114v-12M430 62h-12M522 62h-12M441.7 33.7l-8.5-8.5M506.8 98.8l-8.5-8.5M441.7 90.3l-8.5 8.5M506.8 25.2l-8.5 8.5"/>
          <!-- Boden -->
          <path class="g-line" d="M0 340h560"/>
          <!-- Haus links -->
          <path class="g-line" d="M40 340V232l70-52 70 52v108"/>
          <path class="g-line" d="M64 340v-52h30v52"/>
          <path class="g-line" d="M126 262h34v30h-34z"/>
          <!-- Haus Mitte (mit Solarmodulen) -->
          <path class="g-line" d="M215 340V212l76-58 76 58v128"/>
          <path class="g-panel" d="M243 196l48-37 48 37-9 12h-78z"/>
          <path class="g-line" d="M267 208v-33M291 208v-49M315 208v-33M243 196h96"/>
          <path class="g-line" d="M262 340v-56h30v56M311 252h38v34h-38z"/>
          <!-- Haus rechts -->
          <path class="g-line" d="M410 340V250l55-42 55 42v90"/>
          <path class="g-line" d="M436 340v-46h26v46M484 270h24v24h-24z"/>
          <!-- Stromleitung zwischen den Häusern -->
          <path class="g-wire" d="M110 180Q160 214 215 212"/>
          <path class="g-wire" d="M367 212Q392 236 410 250"/>
          <circle class="g-dot" cx="110" cy="180" r="4"/>
          <circle class="g-dot" cx="215" cy="212" r="4"/>
          <circle class="g-dot" cx="367" cy="212" r="4"/>
          <circle class="g-dot" cx="410" cy="250" r="4"/>
        </svg>
        <figcaption>Was vor Ort erzeugt wird, wird vor Ort verbraucht – und fair verrechnet.</figcaption>
      </figure>
<?php endif; ?>
    </main>

    <div class="ls-foot">
      <span><?= htmlspecialchars(copyrightLine()) ?></span>
      <a href="<?= htmlspecialchars(marketingUrl('/impressum')) ?>">Impressum</a>
      <a href="<?= htmlspecialchars(marketingUrl('/datenschutz')) ?>">Datenschutz</a>
    </div>
  </div>
  <?= $authScripts ?? '' ?>
  <script src="/assets/js/password-toggle.js?v=<?= $v('js/password-toggle.js') ?>"></script>
</body>
</html>
