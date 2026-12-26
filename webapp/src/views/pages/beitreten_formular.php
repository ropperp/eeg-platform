<?php
$pageTitle = 'Online-Beitrittserklärung — ' . $community['name'];
$pageDescription = 'Online-Beitrittserklärung für ' . $community['name'] . ' -- werden Sie Mitglied dieser Energiegemeinschaft.';
// Formularseite mit evtl. vorbefüllten Eingaben nach einem fehlgeschlagenen Absenden (siehe $d
// unten) -- kein sinnvoller Suchergebnis-Treffer, der Link selbst darf aber weiterhin geteilt
// werden (Vorschau über og:/twitter:-Tags bleibt deshalb aktiv).
$pageNoindex = true;
$d = $_POST ?? [];
$mpid = strtolower($community['marktpartner_id']);
// Papierformular wird von der Plattform erzeugt (gleiche Zustimmungstexte wie hier, siehe
// /:rc/beitrittserklaerung.pdf in index.php).
$downloadPdf = '/' . $mpid . '/beitrittserklaerung.pdf';
$hasDownloadPdf = in_array($mpid, communitiesWithLegalPages(), true);
// Lieferantenpflichten (§ 69 ElWG): Informationsblatt anzeigen + bestätigen, Rechnungsintervall wählen.
$supplierDuties = communitySupplierDuties($community['id']);
$infoblattDoc = $supplierDuties ? legalDocument($community, 'infoblatt') : null;
ob_start();
?>

<div class="legal" style="max-width:900px">
  <h1>Online-Beitrittserklärung</h1>
  <div class="legal-meta"><?= htmlspecialchars($community['name']) ?></div>

  <?php if ($hasDownloadPdf): ?>
    <p style="margin-bottom:1.5rem">
      <a href="<?= htmlspecialchars($downloadPdf) ?>" class="btn" style="background:var(--gray-100);color:var(--gray-700)" download>
        <?= icon('file-text') ?> Beitrittsformular herunterladen (falls Sie es lieber ausdrucken &amp; per Post/E-Mail schicken möchten)
      </a>
    </p>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error" style="margin-bottom:1.5rem"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" action="/<?= htmlspecialchars($mpid) ?>/beitreten/formular" id="beitritt-form">
    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Persönliche Daten</h3>
      <div class="grid-2">
        <div class="form-group">
          <label>Anrede</label>
          <select name="salutation">
            <option value="">—</option>
            <?php foreach (['Herr','Frau','Divers'] as $s): ?>
              <option value="<?= $s ?>" <?= ($d['salutation'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php
          $titelVorVal = $d['titel_vor'] ?? '';
          $titelVorOther = $titelVorVal !== '' && !in_array($titelVorVal, titelVorOptionen(), true);
          $titelNachVal = $d['titel_nach'] ?? '';
          $titelNachOther = $titelNachVal !== '' && !in_array($titelNachVal, titelNachOptionen(), true);
        ?>
        <div class="form-group">
          <label>Titel vorgestellt</label>
          <select name="titel_vor" id="titel-vor-select" data-onchange="toggleTitelOther" data-arg-0="vor">
            <option value="" <?= $titelVorVal === '' ? 'selected' : '' ?>>keiner</option>
            <?php foreach (titelVorOptionen() as $opt): ?>
              <option value="<?= htmlspecialchars($opt) ?>" <?= $titelVorVal === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
            <option value="__other__" <?= $titelVorOther ? 'selected' : '' ?>>anderer …</option>
          </select>
          <input type="text" name="titel_vor_other" id="titel-vor-other" placeholder="z.B. Hofrat"
                 style="margin-top:.5rem;<?= $titelVorOther ? '' : 'display:none' ?>"
                 value="<?= $titelVorOther ? htmlspecialchars($titelVorVal) : '' ?>">
        </div>
        <div class="form-group">
          <label>Titel nachgestellt</label>
          <select name="titel_nach" id="titel-nach-select" data-onchange="toggleTitelOther" data-arg-0="nach">
            <option value="" <?= $titelNachVal === '' ? 'selected' : '' ?>>keiner</option>
            <?php foreach (titelNachOptionen() as $opt): ?>
              <option value="<?= htmlspecialchars($opt) ?>" <?= $titelNachVal === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
            <?php endforeach; ?>
            <option value="__other__" <?= $titelNachOther ? 'selected' : '' ?>>anderer …</option>
          </select>
          <input type="text" name="titel_nach_other" id="titel-nach-other" placeholder="z.B. MBA"
                 style="margin-top:.5rem;<?= $titelNachOther ? '' : 'display:none' ?>"
                 value="<?= $titelNachOther ? htmlspecialchars($titelNachVal) : '' ?>">
        </div>
        <div class="form-group">
          <label>Vorname <span style="color:#ef4444">*</span></label>
          <input type="text" name="first_name" required value="<?= htmlspecialchars($d['first_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Nachname <span style="color:#ef4444">*</span></label>
          <input type="text" name="last_name" required value="<?= htmlspecialchars($d['last_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Geburtsdatum</label>
          <input type="date" name="geburtsdatum" value="<?= htmlspecialchars($d['geburtsdatum'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="company_name">Firma (nur bei Unternehmen)</label>
          <input type="text" name="company_name" id="company_name" maxlength="200" value="<?= htmlspecialchars($d['company_name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="uid_number">UID-Nummer (nur bei Unternehmen)</label>
          <input type="text" name="uid_number" id="uid_number" maxlength="20" placeholder="ATU12345678" value="<?= htmlspecialchars($d['uid_number'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>E-Mail <span style="color:#ef4444">*</span></label>
          <input type="email" name="email" required value="<?= htmlspecialchars($d['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Telefon</label>
          <input type="tel" name="phone" value="<?= htmlspecialchars($d['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Stromlieferant</label>
          <input type="text" name="stromlieferant" value="<?= htmlspecialchars($d['stromlieferant'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Adresse</h3>
      <div class="grid-2">
        <div class="form-group" style="grid-column:1/-1">
          <label>Straße &amp; Hausnummer <span style="color:#ef4444">*</span></label>
          <input type="text" name="address" required value="<?= htmlspecialchars($d['address'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>PLZ <span style="color:#ef4444">*</span></label>
          <input type="text" name="zip" required value="<?= htmlspecialchars($d['zip'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Ort <span style="color:#ef4444">*</span></label>
          <input type="text" name="city" required value="<?= htmlspecialchars($d['city'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Teilnahme an der Energiegemeinschaft</h3>

      <div class="form-group">
        <label>
          <input type="checkbox" name="bezug_gewuenscht" id="bezug_gewuenscht" value="1" style="width:auto;display:inline-block;margin-right:.4rem"
                 <?= !empty($d['bezug_gewuenscht']) ? 'checked' : '' ?>>
          Ich möchte Strom aus der Energiegemeinschaft beziehen
        </label>
      </div>
      <div class="grid-2" id="bezug-fields" style="display:none;margin-bottom:1rem">
        <div class="form-group">
          <label>Zählpunktnummer (33-stellig)</label>
          <input type="text" name="bezug_zaehlpunkt" id="bezug_zaehlpunkt" class="zaehlpunkt-input" placeholder="AT..." value="<?= htmlspecialchars($d['bezug_zaehlpunkt'] ?? '') ?>">
          <div class="zaehlpunkt-feedback" style="font-size:.78rem;margin-top:.35rem;min-height:1.1em"></div>
        </div>
        <div class="form-group">
          <label>Jahresverbrauch (kWh), falls bekannt</label>
          <input type="text" name="bezug_jahresverbrauch_kwh" value="<?= htmlspecialchars($d['bezug_jahresverbrauch_kwh'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="einspeisung_gewuenscht" id="einspeisung_gewuenscht" value="1" style="width:auto;display:inline-block;margin-right:.4rem"
                 <?= !empty($d['einspeisung_gewuenscht']) ? 'checked' : '' ?>>
          Ich möchte Strom in die Energiegemeinschaft einspeisen
        </label>
      </div>
      <div class="grid-2" id="einspeisung-fields" style="display:none">
        <div class="form-group">
          <label>Zählpunktnummer (33-stellig)</label>
          <input type="text" name="einspeisung_zaehlpunkt" id="einspeisung_zaehlpunkt" class="zaehlpunkt-input" placeholder="AT..." value="<?= htmlspecialchars($d['einspeisung_zaehlpunkt'] ?? '') ?>">
          <div class="zaehlpunkt-feedback" style="font-size:.78rem;margin-top:.35rem;min-height:1.1em"></div>
        </div>
        <div class="form-group">
          <label>Anlagenleistung (kWp), falls bekannt</label>
          <input type="text" name="einspeisung_kwp" value="<?= htmlspecialchars($d['einspeisung_kwp'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Geplante Einspeisung (kWh/Jahr)</label>
          <input type="text" name="einspeisung_geplante_kwh" value="<?= htmlspecialchars($d['einspeisung_geplante_kwh'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Weitere Informationen</h3>
      <div class="grid-2">
        <div class="form-group">
          <label>Stromspeicher</label>
          <select name="speicher_status">
            <?php $sp = $d['speicher_status'] ?? ''; ?>
            <option value="">—</option>
            <option value="ja" <?= $sp === 'ja' ? 'selected' : '' ?>>Ja</option>
            <option value="nein" <?= $sp === 'nein' ? 'selected' : '' ?>>Nein</option>
            <option value="geplant" <?= $sp === 'geplant' ? 'selected' : '' ?>>Geplant</option>
          </select>
        </div>
        <div class="form-group">
          <label>Speichergröße (kWh)</label>
          <input type="text" name="speicher_kwh" value="<?= htmlspecialchars($d['speicher_kwh'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>
            <input type="checkbox" name="andere_eeg" value="1" style="width:auto;display:inline-block;margin-right:.4rem"
                   <?= !empty($d['andere_eeg']) ? 'checked' : '' ?>>
            Bereits Mitglied in einer anderen EEG/BEG
          </label>
        </div>
        <div class="form-group">
          <label>Name/ID der anderen EEG (falls zutreffend)</label>
          <input type="text" name="andere_eeg_name" value="<?= htmlspecialchars($d['andere_eeg_name'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Bankverbindung (für SEPA-Lastschrift/Überweisung)</h3>
      <p id="company-payment-hint" class="alert alert-warning" style="font-size:.85rem;margin-bottom:1rem" hidden>
        Bei einem Firmenkonto ist ein SEPA-Lastschrifteinzug nicht möglich. Sie erhalten Ihre Rechnungen
        deshalb zur Zahlung per Überweisung.
        <span id="company-iban-optional">Eine Bankverbindung brauchen wir nur, wenn Sie Strom einspeisen
        (für die Auszahlung der Einspeisevergütung).</span>
      </p>
      <p id="private-payment-hint" style="font-size:.8rem;color:var(--gray-600);margin-bottom:1rem">
        Pflichtangabe: wir brauchen Ihre Bankverbindung sowohl für die Auszahlung von
        Einspeisevergütungen als auch für den Einzug von Mitgliedsbeitrag/Rechnungsbeträgen per
        SEPA-Lastschrift.
      </p>
      <div class="grid-2">
        <div class="form-group">
          <label>IBAN <span style="color:#ef4444" id="iban-required-star">*</span></label>
          <input type="text" name="member_iban" id="member_iban" required placeholder="AT61 1904 3002 3457 3201" value="<?= htmlspecialchars($d['member_iban'] ?? '') ?>">
          <div id="iban-feedback" style="font-size:.78rem;margin-top:.35rem;min-height:1.1em"></div>
        </div>
        <div class="form-group">
          <label>BIC</label>
          <input type="text" name="member_bic" placeholder="OPSKATWW" value="<?= htmlspecialchars($d['member_bic'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Kontoinhaber:in (nur ausfüllen, falls abweichend von obigen Namen)</label>
          <input type="text" name="kontoinhaber" placeholder="nur bei Abweichung, z.B. anderer Vorname am Konto" value="<?= htmlspecialchars($d['kontoinhaber'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Adresse Kontoinhaber:in</label>
          <input type="text" name="konto_adresse" placeholder="falls abweichend von obiger Adresse" value="<?= htmlspecialchars($d['konto_adresse'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Rechtliche Zustimmungen &amp; Erklärungen</h3>
      <p style="font-size:.8rem;color:var(--gray-600);margin-bottom:1rem">
        Alle sechs Punkte sind Pflicht, bevor die Beitrittserklärung übermittelt werden kann.
        Unter jedem Punkt steht der vollständige Wortlaut, dem Sie mit dem Anhaken zustimmen.
      </p>
      <?php
      // Titel + Langfassung aus der einzigen Quelle webapp/src/consent_texts.php. Die Version
      // geht als verstecktes Feld mit -- der Server speichert sie nur, wenn sie beim Absenden
      // noch aktuell ist (sonst hätte jemand einen älteren Text gesehen als gespeichert wird).
      $consentVersionShown = consentCurrentVersionFor($community);
      foreach (consentFields() as $field => $title):
      ?>
        <div class="form-group consent-item" style="margin-bottom:.9rem">
          <label style="display:flex;align-items:flex-start;gap:.5rem;font-weight:400">
            <input type="checkbox" name="<?= $field ?>" value="1" required style="width:auto;margin-top:.2rem"
                   aria-describedby="<?= $field ?>-volltext"
                   <?= !empty($d[$field]) ? 'checked' : '' ?>>
            <strong style="font-size:.9rem"><?= htmlspecialchars($title) ?></strong>
          </label>
          <div id="<?= $field ?>-volltext" class="consent-volltext"
               style="font-size:.82rem;line-height:1.5;color:var(--gray-700);margin:.3rem 0 0 1.6rem">
            <?= consentHtml(consentText($consentVersionShown, $field, 'lang', $community)) ?>
          </div>
        </div>
      <?php endforeach; ?>
      <input type="hidden" name="consent_version" value="<?= htmlspecialchars($consentVersionShown) ?>">
      <p style="font-size:.75rem;color:var(--gray-600);margin-top:.25rem">
        Fassung vom <?= consentValidFromDisplay($consentVersionShown) ?> (Version <?= htmlspecialchars($consentVersionShown) ?>) --
        alle Fassungen: <a href="/<?= htmlspecialchars($mpid) ?>/zustimmungen" target="_blank">stromfueralle.at/<?= htmlspecialchars($mpid) ?>/zustimmungen</a>
      </p>
      <p style="font-size:.8rem;margin-top:.75rem">
        Bitte lesen Sie vorab
        <a href="/<?= htmlspecialchars($mpid) ?>/statuten" target="_blank">Statuten</a>,
        <a href="/<?= htmlspecialchars($mpid) ?>/datenschutz" target="_blank">Datenschutzerklärung</a>,
        <a href="/<?= htmlspecialchars($mpid) ?>/agb" target="_blank">AGBs</a>,
        <a href="/<?= htmlspecialchars($mpid) ?>/widerruf" target="_blank">Widerrufsbelehrung</a> und
        <a href="/<?= htmlspecialchars($mpid) ?>/preisliste" target="_blank">Preisliste</a>
        — Ihre Eingaben bleiben dabei in diesem Browser erhalten.
      </p>
    </div>

    <?php if ($supplierDuties): ?>
    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Informationsblatt &amp; Rechnungsintervall</h3>
      <?php if ($infoblattDoc): ?>
        <p style="font-size:.8rem;color:var(--gray-600);margin-bottom:.75rem">
          Bitte lesen Sie das Informationsblatt, bevor Sie die Beitrittserklärung abschließen
          (<a href="/<?= htmlspecialchars($mpid) ?>/alb" target="_blank">Allgemeine Lieferbedingungen</a>).
        </p>
        <details open style="margin-bottom:1rem">
          <summary style="cursor:pointer;font-weight:600">Informationsblatt anzeigen</summary>
          <div class="legal" style="margin-top:.75rem;max-height:24rem;overflow:auto;border:1px solid var(--gray-200);border-radius:8px;padding:1rem">
            <?= $infoblattDoc['html'] ?>
          </div>
        </details>
        <input type="hidden" name="infoblatt_hash" value="<?= htmlspecialchars(hash('sha256', $infoblattDoc['html'])) ?>">
        <label style="display:flex;align-items:flex-start;gap:.5rem;font-weight:400;margin-bottom:1.25rem">
          <input type="checkbox" name="infoblatt_bestaetigt" value="1" required style="width:auto;margin-top:.2rem"
                 <?= !empty($d['infoblatt_bestaetigt']) ? 'checked' : '' ?>>
          <strong style="font-size:.9rem">Ich habe das Informationsblatt gelesen.</strong>
        </label>
      <?php else: ?>
        <div class="alert alert-error" style="margin-bottom:1rem">Das Informationsblatt dieser Energiegemeinschaft liegt noch nicht vor -- die Beitrittserklärung kann derzeit nicht abgeschlossen werden.</div>
      <?php endif; ?>
      <fieldset style="border:0;padding:0;margin:0">
        <legend style="font-weight:600;margin-bottom:.35rem">Wie oft möchten Sie eine Rechnung erhalten?</legend>
        <label style="display:flex;align-items:center;gap:.5rem;font-weight:400">
          <input type="radio" name="invoice_interval" value="quarterly" required style="width:auto" <?= ($d['invoice_interval'] ?? '') === 'quarterly' ? 'checked' : '' ?>> vierteljährlich
        </label>
        <label style="display:flex;align-items:center;gap:.5rem;font-weight:400">
          <input type="radio" name="invoice_interval" value="yearly" required style="width:auto" <?= ($d['invoice_interval'] ?? '') === 'yearly' ? 'checked' : '' ?>> jährlich
        </label>
        <p style="font-size:.78rem;color:var(--gray-600);margin-top:.35rem">Sie können zwischen vierteljährlicher und jährlicher Rechnung wählen.</p>
      </fieldset>
    </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">Unterschrift Beitrittserklärung</h3>
      <p style="font-size:.8rem;color:var(--gray-600);margin-bottom:.75rem">Bitte unterschreiben Sie mit Maus oder Finger im Feld unten, auf der gestrichelten Linie.</p>
      <div class="sig-pad-wrap">
        <canvas id="sig-pad" width="600" height="180" style="border:1px solid var(--gray-200);border-radius:8px;width:100%;max-width:600px;height:180px;touch-action:none;background:#fff"></canvas>
        <div class="sig-pad-guide"></div>
      </div>
      <div style="margin-top:.5rem">
        <button type="button" class="btn" style="background:var(--gray-100);color:var(--gray-700);font-size:.8rem" data-onclick="clearSignature" data-arg-0="sig-pad">Löschen</button>
      </div>
      <input type="hidden" name="signature_image" id="signature_image">
    </div>

    <div class="card" id="sepa-card" style="margin-bottom:1.5rem">
      <h3 style="margin-bottom:1rem">SEPA-Lastschriftmandat</h3>
      <p style="font-size:.8rem;color:var(--gray-600);margin-bottom:.75rem">
        Zusätzlich zur Beitrittserklärung benötigen wir Ihre gesonderte Unterschrift für das
        SEPA-Lastschriftmandat (Einzug von Mitgliedsbeitrag und Rechnungsbeträgen).
      </p>
      <p style="font-size:.82rem;line-height:1.5;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:.75rem;margin-bottom:.9rem">
        <?= htmlspecialchars(sepaMandateText($community)) ?>
      </p>
      <div class="sig-pad-wrap">
        <canvas id="sepa-sig-pad" width="600" height="180" style="border:1px solid var(--gray-200);border-radius:8px;width:100%;max-width:600px;height:180px;touch-action:none;background:#fff"></canvas>
        <div class="sig-pad-guide"></div>
      </div>
      <div style="margin-top:.5rem">
        <button type="button" class="btn" style="background:var(--gray-100);color:var(--gray-700);font-size:.8rem" data-onclick="clearSignature" data-arg-0="sepa-sig-pad">Löschen</button>
      </div>
      <input type="hidden" name="sepa_signature_image" id="sepa_signature_image">
    </div>

    <div style="display:flex;gap:1rem">
      <button type="submit" class="btn btn-primary" id="submit-btn">Beitrittserklärung übermitteln</button>
    </div>
  </form>
</div>

<script nonce="<?= cspNonce() ?>">
// Titel-Dropdown "anderer …" blendet das Freitextfeld ein (resolveTitelField() in
// functions.php löst es beim Speichern auf).
function toggleTitelOther(which) {
  document.getElementById('titel-' + which + '-other').style.display =
    document.getElementById('titel-' + which + '-select').value === '__other__' ? 'block' : 'none';
}
(function() {
  const STORAGE_KEY = 'beitritt_draft_<?= $mpid ?>';
  const SIGNATURE_FIELDS = ['signature_image', 'sepa_signature_image'];
  // Nie im Browser zwischenspeichern: Bankdaten, Geburtsdatum und die Bestätigung des Informationsblatts
  // (muss bei jedem Beitritt neu und bewusst gegeben werden, Nachweis nach § 69 ElWG).
  const NEVER_STORE = ['member_iban', 'member_bic', 'kontoinhaber', 'konto_adresse', 'geburtsdatum', 'infoblatt_hash', 'infoblatt_bestaetigt'];

  function makeSignaturePad(canvasId) {
    const canvas = document.getElementById(canvasId);
    const ctx = canvas.getContext('2d');
    ctx.strokeStyle = '#111827';
    ctx.lineWidth = 2;
    ctx.lineJoin = 'round';
    ctx.lineCap = 'round';
    let drawing = false;
    const state = { hasSignature: false };

    function pos(e) {
      const rect = canvas.getBoundingClientRect();
      const scaleX = canvas.width / rect.width;
      const scaleY = canvas.height / rect.height;
      const point = e.touches ? e.touches[0] : e;
      return { x: (point.clientX - rect.left) * scaleX, y: (point.clientY - rect.top) * scaleY };
    }
    function start(e) {
      e.preventDefault();
      drawing = true;
      state.hasSignature = true;
      const p = pos(e);
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
    }
    function move(e) {
      if (!drawing) return;
      e.preventDefault();
      const p = pos(e);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
    }
    function stop() { drawing = false; }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    window.addEventListener('mouseup', stop);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', stop);

    return {
      canvas, ctx, state,
      clear() { ctx.clearRect(0, 0, canvas.width, canvas.height); state.hasSignature = false; }
    };
  }

  const sigPad = makeSignaturePad('sig-pad');
  const sepaSigPad = makeSignaturePad('sepa-sig-pad');
  window.clearSignature = function(id) {
    (id === 'sepa-sig-pad' ? sepaSigPad : sigPad).clear();
  };

  const form = document.getElementById('beitritt-form');
  const fields = Array.from(form.querySelectorAll('input[name], select[name]'))
    .filter(f => !SIGNATURE_FIELDS.includes(f.name) && !NEVER_STORE.includes(f.name));

  function saveDraft() {
    const data = {};
    fields.forEach(f => { data[f.name] = f.type === 'checkbox' ? f.checked : f.value; });
    try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(data)); } catch (e) {}
  }

  function restoreDraft() {
    let raw;
    try { raw = sessionStorage.getItem(STORAGE_KEY); } catch (e) { return; }
    if (!raw) return;
    let data;
    try { data = JSON.parse(raw); } catch (e) { return; }
    fields.forEach(f => {
      if (!(f.name in data)) return;
      if (f.type === 'checkbox') f.checked = !!data[f.name];
      else if (data[f.name]) f.value = data[f.name];
    });
  }

  // Nur bei frischem Aufruf aus dem Browser-Speicher wiederherstellen — nach einem
  // Validierungsfehler zeigt PHP die zuletzt abgeschickten Werte bereits selbst an.
  const serverHasData = <?= empty($d) ? 'false' : 'true' ?>;
  if (!serverHasData) restoreDraft();
  fields.forEach(f => { f.addEventListener('input', saveDraft); f.addEventListener('change', saveDraft); });
  // Nach dem Absenden ist der Entwurf nicht mehr nötig (bei einem Fehler zeigt PHP die Werte selbst).
  form.addEventListener('submit', () => { try { sessionStorage.removeItem(STORAGE_KEY); localStorage.removeItem(STORAGE_KEY); } catch (e) {} });

  function updateConditional() {
    document.getElementById('bezug-fields').style.display = document.getElementById('bezug_gewuenscht').checked ? 'grid' : 'none';
    document.getElementById('einspeisung-fields').style.display = document.getElementById('einspeisung_gewuenscht').checked ? 'grid' : 'none';
  }
  document.getElementById('bezug_gewuenscht').addEventListener('change', updateConditional);
  document.getElementById('einspeisung_gewuenscht').addEventListener('change', updateConditional);
  updateConditional();
  toggleTitelOther('vor');
  toggleTitelOther('nach');

  // IBAN: Prüfziffer per Mod-97 (ISO 7064) validieren und in 4er-Blöcken anzeigen,
  // analog zur serverseitigen Prüfung in validateIban() (webapp/public/index.php).
  function ibanChecksumValid(rawIban) {
    const iban = rawIban.replace(/\s+/g, '').toUpperCase();
    if (!/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/.test(iban)) return false;
    const rearranged = iban.slice(4) + iban.slice(0, 4);
    let numeric = '';
    for (const ch of rearranged) {
      numeric += /[A-Z]/.test(ch) ? String(ch.charCodeAt(0) - 55) : ch;
    }
    let remainder = 0;
    for (let i = 0; i < numeric.length; i += 7) {
      remainder = Number(String(remainder) + numeric.substr(i, 7)) % 97;
    }
    return remainder === 1;
  }
  function formatIbanGroups(rawIban) {
    const iban = rawIban.replace(/\s+/g, '').toUpperCase();
    return iban.match(/.{1,4}/g)?.join(' ') ?? '';
  }
  function updateIbanFeedback() {
    const input = document.getElementById('member_iban');
    const feedback = document.getElementById('iban-feedback');
    const raw = input.value.trim();
    if (raw === '') { feedback.textContent = ''; return; }
    const grouped = formatIbanGroups(raw);
    if (ibanChecksumValid(raw)) {
      feedback.innerHTML = '<span style="color:var(--ok);display:inline-flex;align-items:center;gap:.3rem"><svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/phosphor-sprite.svg#ph-check-circle"></use></svg> ' + grouped + ' — IBAN gültig</span>';
    } else {
      feedback.innerHTML = '<span style="color:var(--bad);display:inline-flex;align-items:center;gap:.3rem"><svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/phosphor-sprite.svg#ph-x-circle"></use></svg> ' + grouped + ' — IBAN ungültig (Prüfsumme stimmt nicht)</span>';
    }
  }
  document.getElementById('member_iban').addEventListener('input', updateIbanFeedback);
  updateIbanFeedback();

  // Zählpunktnummer: manche Netzbetreiber-Portale (z.B. Kelag) zeigen die 33-stellige Nummer
  // mit Leerzeichen zur Lesbarkeit an -- kopiert ein Mitglied das 1:1, sollen die Leerzeichen
  // NICHT als Zeichen mitzählen. Erst grün, wenn wirklich 33 Buchstaben/Ziffern (ohne
  // Leerzeichen) eingetragen sind; bei erkannten Leerzeichen ausdrücklich zum Entfernen
  // auffordern, statt sie automatisch selbst zu entfernen (Patrick, 03.09.2026).
  function updateZaehlpunktFeedback(input) {
    const feedback = input.parentElement.querySelector('.zaehlpunkt-feedback');
    const raw = input.value;
    if (raw.trim() === '') { feedback.textContent = ''; return; }
    if (/\s/.test(raw)) {
      feedback.innerHTML = '<span style="color:var(--bad);display:inline-flex;align-items:center;gap:.3rem"><svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/phosphor-sprite.svg#ph-x-circle"></use></svg> Bitte alle Leerzeichen aus der Zählpunktnummer entfernen.</span>';
      return;
    }
    const clean = raw.toUpperCase();
    if (/^AT[A-Z0-9]{31}$/.test(clean)) {
      feedback.innerHTML = '<span style="color:var(--ok);display:inline-flex;align-items:center;gap:.3rem"><svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/phosphor-sprite.svg#ph-check-circle"></use></svg> 33 Zeichen — gültig</span>';
    } else {
      feedback.innerHTML = '<span style="color:var(--bad);display:inline-flex;align-items:center;gap:.3rem"><svg class="icon" aria-hidden="true" focusable="false"><use href="/assets/icons/phosphor-sprite.svg#ph-x-circle"></use></svg> ' + clean.length + ' von 33 Zeichen</span>';
    }
  }
  document.querySelectorAll('.zaehlpunkt-input').forEach(function(input) {
    input.addEventListener('input', function() { updateZaehlpunktFeedback(input); });
    updateZaehlpunktFeedback(input);
  });

  form.addEventListener('submit', function(e) {
    if (!sigPad.state.hasSignature) {
      e.preventDefault();
      alert('Bitte unterschreiben Sie die Beitrittserklärung im Unterschriftsfeld.');
      return;
    }
    if (!isCompany() && !sepaSigPad.state.hasSignature) {
      e.preventDefault();
      alert('Bitte unterschreiben Sie zusätzlich das SEPA-Lastschriftmandat.');
      return;
    }
    document.getElementById('signature_image').value = trimSignatureCanvas(sigPad.canvas);
    document.getElementById('sepa_signature_image').value = isCompany() ? '' : trimSignatureCanvas(sepaSigPad.canvas);
  });

  // UID-Nummer = Firmenmitglied: kein SEPA-Mandat (Firmenkonten gehen nicht per Lastschrift),
  // Zahlung per Überweisung. IBAN nur noch für die Auszahlung bei Einspeisung Pflicht.
  const uidInput = document.getElementById('uid_number');
  const einspeisungBox = document.getElementById('einspeisung_gewuenscht');
  function isCompany() { return uidInput.value.trim() !== ''; }
  function updateCompanyMode() {
    const company = isCompany();
    const ibanNeeded = !company || einspeisungBox.checked;
    document.getElementById('company-payment-hint').hidden = !company;
    document.getElementById('company-iban-optional').hidden = einspeisungBox.checked;
    document.getElementById('private-payment-hint').hidden = company;
    document.getElementById('sepa-card').hidden = company;
    document.getElementById('member_iban').required = ibanNeeded;
    document.getElementById('iban-required-star').hidden = !ibanNeeded;
  }
  uidInput.addEventListener('input', updateCompanyMode);
  einspeisungBox.addEventListener('change', updateCompanyMode);
  updateCompanyMode();
})();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
