<?php
// Design "Schlicht" (10.12.2026): ebene Seite statt Glas-Karte, siehe layouts/auth_schlicht.php.
if (function_exists('platformDesign') && platformDesign() === 'schlicht') {
    $pageTitle = 'Bestätigung (2FA)';
    ob_start(); ?>
        <h1>Bestätigung</h1>
        <p class="ls-lead">Geben Sie den aktuellen 6-stelligen Code aus Ihrer Authenticator- bzw. Passwörter-App ein.</p>
        <?php if (!empty($error)): ?>
          <div class="ls-alert ls-alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="/portal/login/2fa" class="ls-form">
          <?= csrfField() ?>
          <div class="ls-field">
            <label for="code">6-stelliger Code</label>
            <input type="text" id="code" name="code" required autofocus inputmode="numeric"
                   autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" placeholder="000000" class="ls-code">
          </div>
          <button type="submit" class="ls-btn">Bestätigen</button>
        </form>
        <p class="ls-back"><a href="/portal/login">Abbrechen</a></p>
<?php
    $authForm = ob_get_clean();
    require __DIR__ . '/../layouts/auth_schlicht.php';
    return;
}
// Neuer Look (Glas): gleiche dunkle Karte wie der Login, siehe layouts/auth_glass.php (14.11.2026).
if (function_exists('platformDesign') && platformDesign() === 'glas') {
    $pageTitle = 'Bestätigung (2FA)';
    ob_start(); ?>
    <div class="lg-stage">
      <span class="lg-accent lg-accent-tl" aria-hidden="true"></span>
      <span class="lg-accent lg-accent-br" aria-hidden="true"></span>
      <section class="lg-card">
        <h1><?= icon('lock-key') ?> <span>Bestätigung</span></h1>
        <p class="lg-sub">Geben Sie den aktuellen 6-stelligen Code aus Ihrer Authenticator- bzw. Passwörter-App ein.</p>
        <?php if (!empty($error)): ?>
          <div class="lg-alert lg-alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="/portal/login/2fa" class="lg-form">
          <?= csrfField() ?>
          <label for="code">6-stelliger Code</label>
          <div class="lg-field">
            <input type="text" id="code" name="code" required autofocus inputmode="numeric"
                   autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" placeholder="000000" class="lg-code">
          </div>
          <button type="submit" class="lg-btn">Bestätigen <?= icon('arrow-right') ?></button>
        </form>
        <p class="lg-switch"><a href="/portal/login">Abbrechen</a></p>
      </section>
    </div>
<?php
    $authStage = ob_get_clean();
    require __DIR__ . '/../layouts/auth_glass.php';
    return;
}
?>
<?php
$pageTitle = 'Bestätigung (2FA)';
$pageNoindex = true;
ob_start();
?>

<div style="min-height:80vh;display:flex;align-items:center;justify-content:center">
  <div class="card" style="width:100%;max-width:420px">
    <h1 style="font-size:1.5rem;margin-bottom:.25rem"><?= icon('lock-key') ?> Bestätigung</h1>
    <p style="color:var(--gray-600);font-size:.875rem;margin-bottom:1.5rem">
      Gib den aktuellen 6-stelligen Code aus deiner Authenticator-/Passwörter-App ein.
    </p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/portal/login/2fa">
      <div class="form-group">
        <label for="code">6-stelliger Code</label>
        <input type="text" id="code" name="code" required autofocus inputmode="numeric"
               autocomplete="one-time-code" pattern="[0-9]*" maxlength="6"
               style="letter-spacing:.4em;font-size:1.4rem;text-align:center" placeholder="000000">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.65rem">
        Bestätigen
      </button>
    </form>

    <p style="text-align:center;margin-top:1rem;font-size:.875rem">
      <a href="/portal/login">Abbrechen</a>
    </p>
  </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
