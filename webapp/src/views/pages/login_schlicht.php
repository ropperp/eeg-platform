<?php
// Login im Design "Schlicht" (Patrick, 10.12.2026: der Glas-Look wirkt "nach KI"). Kein Glas, kein
// Verlauf, kein Leuchten -- Formular direkt auf der Seite, linksbündig, daneben eine Zeichnung.
// Ein Zugang wird bewusst nicht hier angelegt (siehe login_glass.php): die Energiegemeinschaft
// erstellt ihn nach dem Beitritt. Erwartet optional: $error. Hülle: layouts/auth_schlicht.php.
$beitretenUrl = marketingUrl('/beitreten');
$kontaktUrl = marketingUrl('/kontakt');
$pageTitle = 'Anmelden';
ob_start();
?>
        <h1>Anmelden</h1>
        <p class="ls-lead">Mitgliederportal Ihrer Energiegemeinschaft.</p>

        <?php if (!empty($error)): ?>
          <div class="ls-alert ls-alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (($_GET['success'] ?? '') === 'password_reset'): ?>
          <div class="ls-alert ls-alert-ok" role="status">Passwort wurde geändert. Bitte melden Sie sich mit dem neuen Passwort an.</div>
        <?php endif; ?>

        <form method="post" action="/portal/login" class="ls-form">
          <?= csrfField() ?>
          <div class="ls-field">
            <label for="email">E-Mail-Adresse</label>
            <input type="email" id="email" name="email" required autocomplete="username" autofocus
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
          <div class="ls-field">
            <div class="ls-labelrow">
              <label for="password">Passwort</label>
              <a href="/portal/forgot-password">Vergessen?</a>
            </div>
            <input type="password" id="password" name="password" required autocomplete="current-password">
          </div>
          <button type="submit" class="ls-btn">Anmelden</button>
        </form>

        <div data-passkey-login-wrap hidden>
          <div class="ls-or">oder</div>
          <button type="button" class="ls-btn ls-btn-line" data-passkey-login data-csrf="<?= htmlspecialchars(csrfToken()) ?>">Mit Passkey anmelden</button>
          <p data-passkey-msg role="alert" class="ls-inline-msg"></p>
        </div>

        <div class="ls-aside">
          <p><strong>Noch keinen Zugang?</strong> Den legt Ihre Energiegemeinschaft an, sobald Ihr
            Beitritt bestätigt ist. Sie bekommen dann eine E-Mail, in der Sie Ihr Passwort festlegen.</p>
          <p><a href="<?= htmlspecialchars($beitretenUrl) ?>">Beitrittserklärung ausfüllen</a> ·
             <a href="<?= htmlspecialchars($kontaktUrl) ?>">Kontakt zur Plattform</a></p>
        </div>
<?php
$authForm = ob_get_clean();
$authScripts = '<script src="/assets/js/passkey.js" defer></script>';
require __DIR__ . '/../layouts/auth_schlicht.php';
