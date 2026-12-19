<?php $pageTitle = 'Einstellungen'; ob_start(); ?>

<div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem">
  <a href="/admin" style="color:var(--gray-600);text-decoration:none">← Admin</a>
  <h2 style="margin:0"><?= icon('gear') ?> Einstellungen</h2>
</div>

<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-error" style="margin-bottom:1rem"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success" style="margin-bottom:1rem">Einstellungen gespeichert.</div>
<?php endif; ?>
<?php if (!empty($testSuccess)): ?>
  <div class="alert alert-success" style="margin-bottom:1rem"><?= $testSuccess ?></div>
<?php endif; ?>
<?php if (!empty($testError)): ?>
  <div class="alert alert-error" style="margin-bottom:1rem">Test-Mail fehlgeschlagen: <code style="font-size:.8rem"><?= htmlspecialchars($testError) ?></code></div>
<?php endif; ?>

<?php
$tabsKey = 'admin-einstellungen';
$tabs = [
  'allgemein' => ['label' => 'Allgemein', 'icon' => 'flask'],
  'geraete'   => ['label' => 'Ausleseeinheiten & MQTT', 'icon' => 'broadcast'],
  'email'     => ['label' => 'E-Mail (Microsoft)', 'icon' => 'envelope-simple'],
  'eda'       => ['label' => 'EDA', 'icon' => 'folder-open'],
  'design'    => ['label' => 'Design', 'icon' => 'image'],
];
require __DIR__ . '/../partials/tabs_nav.php';
?>

<section class="tab-panel" id="tab-allgemein" role="tabpanel" aria-labelledby="tabbtn-allgemein" tabindex="0">
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('flask') ?> Testmodus / Echtbetrieb</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Betrifft nur die Vergabe von Kundennummern. Im <strong>Testmodus</strong> füllt eine neu
    angelegte Kundennummer Lücken von gelöschten/deaktivierten Mitgliedern wieder auf (praktisch
    zum Testen). Im <strong>Echtbetrieb</strong> wird eine einmal vergebene Kundennummer nie
    wieder verwendet -- es wird immer die nächsthöhere freie Nummer vergeben.
  </p>
  <form method="post" action="/admin/settings/test-mode">
    <label style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;font-weight:600">
      <input type="checkbox" name="test_mode" value="1" style="width:auto"
             <?= !empty($platformSettings['test_mode']) ? 'checked' : '' ?>>
      Testmodus aktiv
    </label>
    <button type="submit" class="btn btn-primary">Speichern</button>
  </form>
</div>

<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('buildings') ?> Betreiber, Hosting und Netzgebühr</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Diese Angaben erscheinen im Impressum (<code>/impressum</code>, § 5 ECG verlangt eine geografische
    Anschrift), in der Datenschutzerklärung (Hosting-Anbieter als Auftragsverarbeiter) und auf den
    Info-Seiten (Netzgebühr). Sie stehen bewusst nicht im Code.
  </p>
  <form method="post" action="/admin/settings/betreiber">
    <div class="grid-2">
      <div class="form-group">
        <label>Rechtsform des Betreibers</label>
        <input type="text" name="operator_legal_form" maxlength="200" placeholder="z. B. Einzelunternehmen"
               value="<?= htmlspecialchars((string)($platformSettings['operator_legal_form'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>Anschrift des Betreibers</label>
        <textarea name="operator_address" rows="3" maxlength="500" placeholder="Straße Nr.&#10;PLZ Ort"><?= htmlspecialchars((string)($platformSettings['operator_address'] ?? '')) ?></textarea>
      </div>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label>Hosting-Anbieter (leer = eigener Server in Österreich)</label>
        <input type="text" name="hosting_provider" maxlength="200"
               value="<?= htmlspecialchars((string)($platformSettings['hosting_provider'] ?? '')) ?>">
        <small style="color:var(--gray-600)">Nur eintragen, wenn ein Anbieter in der EU die Daten verarbeitet
          (Auftragsverarbeitungsvertrag nach Art. 28 DSGVO nötig). Er erscheint dann in der Datenschutzerklärung.</small>
      </div>
      <div class="form-group">
        <label>Zusatz zum Hosting (optional)</label>
        <input type="text" name="hosting_provider_note" maxlength="500" placeholder="z. B. Rechenzentrum in Deutschland"
               value="<?= htmlspecialchars((string)($platformSettings['hosting_provider_note'] ?? '')) ?>">
      </div>
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label>Ersparnis bei der Netzgebühr (%)</label>
        <input type="text" name="netz_savings_percent" inputmode="decimal" placeholder="leer = keine Zahl im Text"
               value="<?= htmlspecialchars(isset($platformSettings['netz_savings_percent']) ? str_replace('.', ',', (string)$platformSettings['netz_savings_percent']) : '') ?>">
      </div>
      <div class="form-group">
        <label>Stand der Netztarife</label>
        <input type="date" name="netz_tariff_stand"
               value="<?= htmlspecialchars((string)($platformSettings['netz_tariff_stand'] ?? '')) ?>">
        <small style="color:var(--gray-600)">Fußnote: „Netztarife laut Systemnutzungsentgelte-Verordnung, Stand …“</small>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
  </form>
</div>
</section>

<section class="tab-panel" id="tab-geraete" role="tabpanel" aria-labelledby="tabbtn-geraete" tabindex="0" hidden>
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('broadcast') ?> ESP32 / Ausleseeinheiten</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Betrifft, wie die Plattform den Online-Status von ESP32-Ausleseeinheiten anzeigt
    (Mitgliederverwaltung, Manager-Dashboard) -- unabhängig vom Heartbeat-/Live-Daten-Intervall,
    das auf jedem Gerät selbst im <code>/config</code>-Formular eingestellt wird.
  </p>
  <form method="post" action="/admin/settings/esp">
    <div class="form-group" style="max-width:22rem">
      <label>Als offline anzeigen nach (Minuten ohne Meldung)</label>
      <input type="number" name="esp_offline_after_minutes" min="1" max="1440"
             value="<?= htmlspecialchars((string)($platformSettings['esp_offline_after_minutes'] ?? 5)) ?>">
      <small style="color:var(--gray-600)">Ein Gerät gilt trotz zuletzt „online" gemeldetem Status
        als offline, wenn seitdem länger als diese Zeitspanne vergangen ist -- Sicherheitsnetz gegen
        ein hängengebliebenes Gerät, dessen MQTT-Last-Will-Testament nie auslöst. Standard: 5 Minuten.</small>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
  </form>
</div>

<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('lock-key') ?> MQTT-Zugangsdaten</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Zugangsdaten für den Mosquitto-Broker (auf den sich jedes ESP32-Gerät im <code>/config</code>-
    Formular einträgt). Standardmäßig ein zufälliger 24-stelliger Hex-String -- hier kannst du
    stattdessen ein leichter merkbares Passwort festlegen. "Speichern &amp; anwenden" trägt die
    Änderung sofort in die Plattform ein; ein Cron-Job auf dem Server (siehe CLAUDE.md) übernimmt
    sie von dort automatisch auf den echten Broker, in der Regel binnen einer Minute -- die
    Plattform selbst kann Dateien auf dem Server nicht direkt ändern, daher dieser kleine Umweg.
  </p>
  <?php if (isset($_GET['mqtt_success'])): ?>
    <div class="alert alert-success" style="margin-bottom:1rem">Gespeichert -- wird automatisch angewendet (siehe Status unten).</div>
  <?php endif; ?>
  <?php if (!empty($mqttConfig['pending_apply'])): ?>
    <div class="alert alert-warning" style="margin-bottom:1rem"><?= icon('hourglass') ?> Änderung gespeichert, wird in Kürze automatisch auf den Broker angewendet (Cron-Job auf dem Server, meist binnen einer Minute).</div>
  <?php elseif (!empty($mqttConfig['applied_at'])): ?>
    <div class="alert alert-success" style="margin-bottom:1rem"><?= icon('check-circle') ?> Zuletzt angewendet: <?= date('d.m.Y H:i', strtotime($mqttConfig['applied_at'])) ?>.</div>
  <?php endif; ?>
  <form method="post" action="/admin/mqtt-settings">
    <div class="grid-2">
      <div class="form-group">
        <label>Benutzername</label>
        <input type="text" name="mqtt_user" id="mqtt-user-input" value="<?= htmlspecialchars($mqttConfig['mqtt_user'] ?? 'eeg-device') ?>">
      </div>
      <div class="form-group">
        <label>Passwort</label>
        <input type="text" name="mqtt_password" id="mqtt-pass-input" value="<?= htmlspecialchars($mqttConfig['mqtt_password'] ?? '') ?>" placeholder="noch keins gesetzt">
      </div>
    </div>
    <button type="button" class="btn btn-secondary" style="margin-bottom:1rem" data-onclick="suggestMqttPassword">Einfaches Passwort vorschlagen</button>
    <br>
    <button type="submit" class="btn btn-primary">Speichern &amp; anwenden</button>
  </form>
  <div style="margin-top:1rem;padding:.75rem 1rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px">
    <small style="color:var(--gray-600);display:block;margin-bottom:.4rem">Falls der Cron-Job auf dem Server noch nicht eingerichtet ist (einmalige Einrichtung, siehe CLAUDE.md) oder es sofort statt in bis zu einer Minute wirksam werden soll, manuell ausführen:</small>
    <code style="font-size:.8rem;word-break:break-all">cd /opt/eeg-platform &amp;&amp; ./scripts/mqtt_secure_setup.sh --apply</code>
  </div>
  <p style="font-size:.8rem;color:var(--gray-600);margin-top:.75rem">
    Nach dem Anwenden verlieren ALLE bereits im Feld laufenden ESP32-Geräte die Verbindung, bis
    sie das neue Passwort kennen -- entweder von Hand im eigenen <code>/config</code>-Formular,
    oder automatisch per Knopfdruck über die MQTT-Fernkonfiguration direkt darunter (nur Geräte
    mit einer neueren Firmware-Version).
  </p>
</div>

<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('broadcast') ?> MQTT-Fernkonfiguration (Geräte)</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Schickt Host, Port, Benutzername und Passwort an ALLE bereits im Feld laufenden Geräte --
    über deren eigene, bestehende MQTT-Verbindung, ganz ohne dass am Router eines Mitglieds
    irgendein Port offen sein muss (das Gerät baut die Verbindung selbst ausgehend auf, der
    Befehl kommt über genau diese Verbindung zurück). Praktisch z.B. bei einem Umzug auf eine
    andere Domain oder nach einer Passwortänderung oben, statt jedes Gerät einzeln vor Ort oder
    über sein <code>/config</code>-Formular umzustellen. Nur Geräte mit einer Firmware-Version
    ab dieser Funktion reagieren darauf -- ältere Geräte ignorieren die Nachricht einfach und
    müssen weiterhin von Hand umgestellt werden. Ein Gerät, das die neuen Werte nicht erreicht
    (z.B. Tippfehler), fällt nach 5 Minuten automatisch auf die vorherigen zurück.
  </p>
  <?php if (isset($_GET['mqtt_device_success'])): ?>
    <div class="alert alert-success" style="margin-bottom:1rem">Gespeichert -- wird von <code>mqtt-subscriber</code> binnen kurzer Zeit an alle Geräte gesendet.</div>
  <?php endif; ?>
  <?php if (!empty($mqttConfig['device_reconfig_requested_at']) && (empty($mqttConfig['device_reconfig_sent_at']) || strtotime($mqttConfig['device_reconfig_sent_at']) < strtotime($mqttConfig['device_reconfig_requested_at']))): ?>
    <div class="alert alert-warning" style="margin-bottom:1rem"><?= icon('hourglass') ?> Änderung gespeichert, wird in Kürze an alle Geräte gesendet.</div>
  <?php elseif (!empty($mqttConfig['device_reconfig_sent_at'])): ?>
    <div class="alert alert-success" style="margin-bottom:1rem"><?= icon('check-circle') ?> Zuletzt gesendet: <?= date('d.m.Y H:i', strtotime($mqttConfig['device_reconfig_sent_at'])) ?> (<?= (int)($mqttConfig['device_reconfig_sent_count'] ?? 0) ?> Topic(s)).</div>
  <?php endif; ?>
  <form method="post" action="/admin/mqtt-device-reconfig" data-confirm="Wirklich an ALLE im Feld laufenden Geräte senden? Geräte mit einer aelteren Firmware ignorieren die Nachricht, alle anderen wechseln sofort zu diesen Werten.">
    <div class="grid-2">
      <div class="form-group">
        <label>Broker-Domain / IP</label>
        <input type="text" name="device_mqtt_host" value="<?= htmlspecialchars($mqttConfig['device_reconfig_payload']['mqtt_host'] ?? AppConfig::get()->domain) ?>">
      </div>
      <div class="form-group">
        <label>Port</label>
        <input type="number" name="device_mqtt_port" value="<?= htmlspecialchars((string)($mqttConfig['device_reconfig_payload']['mqtt_port'] ?? 8883)) ?>">
      </div>
      <div class="form-group">
        <label>Benutzername</label>
        <input type="text" name="device_mqtt_user" value="<?= htmlspecialchars($mqttConfig['device_reconfig_payload']['mqtt_user'] ?? $mqttConfig['mqtt_user'] ?? 'eeg-device') ?>">
      </div>
      <div class="form-group">
        <label>Passwort</label>
        <input type="text" name="device_mqtt_pass" value="<?= htmlspecialchars($mqttConfig['device_reconfig_payload']['mqtt_pass'] ?? $mqttConfig['mqtt_password'] ?? '') ?>">
        <small style="color:var(--gray-600)">Standardmäßig dasselbe Passwort wie oben unter „MQTT-Zugangsdaten" -- nur ändern, wenn Geräte und Broker unterschiedliche Werte bekommen sollen.</small>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">An alle Geräte senden</button>
  </form>
</div>

<script nonce="<?= cspNonce() ?>">
function suggestMqttPassword() {
  var words = ['sonne', 'baum', 'fluss', 'berg', 'wolke', 'stern', 'wind', 'regen', 'apfel', 'wiese', 'stein', 'feuer', 'strom', 'draht', 'kabel'];
  var pick = function () { return words[Math.floor(Math.random() * words.length)]; };
  var pw = pick() + '-' + pick() + '-' + Math.floor(10 + Math.random() * 90);
  document.getElementById('mqtt-pass-input').value = pw;
}
</script>
</section>

<section class="tab-panel" id="tab-email" role="tabpanel" aria-labelledby="tabbtn-email" tabindex="0" hidden>
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem">Azure-App-Registrierung</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Benötigt eine Azure-AD-App-Registrierung mit Anwendungsberechtigung <code>Mail.Send</code> (Admin-Zustimmung erteilt)
    für die Absenderadresse. Diese Werte werden nur in der Datenbank gespeichert, nie im Repo.
  </p>
  <form method="post" action="/admin/mail-settings" enctype="multipart/form-data">
    <div class="grid-2">
      <div class="form-group">
        <label>Tenant-ID</label>
        <input type="text" name="tenant_id" value="<?= htmlspecialchars($mailConfig['tenant_id'] ?? '') ?>" placeholder="00000000-0000-0000-0000-000000000000">
      </div>
      <div class="form-group">
        <label>Client-ID</label>
        <input type="text" name="client_id" value="<?= htmlspecialchars($mailConfig['client_id'] ?? '') ?>" placeholder="00000000-0000-0000-0000-000000000000">
      </div>
      <div class="form-group">
        <label>Client-Secret</label>
        <input type="password" name="client_secret" placeholder="<?= !empty($mailConfig['client_secret']) ? '•••••••• (gespeichert, leer lassen zum Beibehalten)' : 'Client-Secret eingeben' ?>" autocomplete="new-password">
      </div>
      <div class="form-group">
        <label>Absenderadresse</label>
        <input type="email" name="sender_address" value="<?= htmlspecialchars($mailConfig['sender_address'] ?? '') ?>" placeholder="noreply@stromfueralle.at">
        <small style="color:var(--gray-600)">Muss ein echtes Postfach im selben Tenant sein (Graph sendet "im Namen von").</small>
      </div>
      <div class="form-group">
        <label>Antwort-an-Adresse (Reply-To)</label>
        <input type="email" name="reply_to" value="<?= htmlspecialchars($mailConfig['reply_to'] ?? '') ?>" placeholder="office@stromfueralle.at">
        <small style="color:var(--gray-600)">Optional. Sinnvoll, wenn die Absenderadresse ein unüberwachtes Postfach ist (z.B. noreply@...) --
          Antworten der Kunden landen dann trotzdem in einem tatsächlich gelesenen Postfach. Leer lassen, wenn Antworten
          an die Absenderadresse selbst gehen sollen.</small>
      </div>
      <div class="form-group" style="grid-column:1 / -1">
        <label>Signatur (an jede E-Mail angehängt)</label>
        <textarea name="signature_html" id="signature-html-input" rows="4" data-oninput="updateMailPreview" placeholder="<p>Bei Fragen zu Rechnungen, Verträgen oder Vereinbarungen antworten Sie einfach auf diese E-Mail oder schreiben Sie an office@stromfueralle.at.<br>EEG Strompool Feldkirchen Süd-West</p>"><?= htmlspecialchars($mailConfig['signature_html'] ?? '') ?></textarea>
        <small style="color:var(--gray-600)">Einfaches HTML möglich (z.B. <code>&lt;br&gt;</code>, <code>&lt;strong&gt;</code>). Gilt für
          <strong>alle</strong> E-Mails (Einladung, Passwort-Reset, Vertrags-/Rechnungsversand, Test-Mail) -- eine gemeinsame Signatur statt
          sie in jede einzelne Vorlage einzeln hineinzuschreiben, damit eine spätere Änderung (z.B. neue Telefonnummer) nur an einer
          Stelle gepflegt werden muss. Am einfachsten die gleiche Adresse wie bei "Antwort-an" nennen -- eine zusätzliche, dritte
          Kontaktadresse würde nur verwirren. <strong>Logo einfügen:</strong> schreibe <code>{{logo}}</code> genau an die Stelle,
          an der das Bild erscheinen soll – z.&nbsp;B. <code>Mit freundlichen Grüßen,&lt;br&gt;Ihr Team Stromfueralle&lt;br&gt;{{logo}}&lt;br&gt;&lt;kleines Impressum&gt;</code>.</small>
      </div>
      <div class="form-group" style="grid-column:1 / -1">
        <label>Signatur-Logo / Bild (optional)</label>
        <?php if (!empty($mailConfig['signature_logo_base64'])): ?>
          <div style="margin:.25rem 0 .5rem;padding:.5rem;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:6px;display:inline-block">
            <img src="data:<?= htmlspecialchars($mailConfig['signature_logo_type'] ?: 'image/png') ?>;base64,<?= htmlspecialchars($mailConfig['signature_logo_base64']) ?>"
                 alt="Signatur-Logo" style="max-height:64px;display:block">
          </div>
          <label style="display:block;font-weight:normal;font-size:.85rem;margin:.25rem 0">
            <input type="checkbox" name="signature_logo_remove" value="1"> Logo entfernen
          </label>
        <?php endif; ?>
        <input type="file" name="signature_logo" id="signature-logo-input" accept="image/png,image/jpeg,image/gif" data-onchange="onLogoPicked" data-arg-0="@event">
        <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:.5rem">
          <label style="font-size:.85rem;font-weight:normal">Breite (px)
            <input type="number" name="signature_logo_width" id="signature-logo-width" min="0" max="1000" step="1"
                   value="<?= htmlspecialchars((string)($mailConfig['signature_logo_width'] ?? '')) ?>"
                   placeholder="auto" data-oninput="updateMailPreview" style="width:100px;display:block">
          </label>
          <label style="font-size:.85rem;font-weight:normal">Höhe (px)
            <input type="number" name="signature_logo_height" id="signature-logo-height" min="0" max="1000" step="1"
                   value="<?= htmlspecialchars((string)($mailConfig['signature_logo_height'] ?? '')) ?>"
                   placeholder="auto" data-oninput="updateMailPreview" style="width:100px;display:block">
          </label>
        </div>
        <small style="color:var(--gray-600)">Wird als Inline-Bild eingebettet (auch bei No-Reply-Absendern, zuverlässig in Outlook/Gmail).
          PNG/JPG/GIF, max. 2 MB. <strong>Größe:</strong> nur Breite ODER nur Höhe angeben → skaliert proportional; beide → exakt Breite×Höhe;
          beide leer → Standard (max. 64&nbsp;px hoch). <strong>Position:</strong> schreibe <code>{{logo}}</code> an die gewünschte Stelle im
          Signaturfeld oben (z.&nbsp;B. zwischen Grußformel und Impressum) — ohne Platzhalter kommt das Logo ans Ende.
          Leeres Datei-Feld = bestehendes Logo behalten.</small>
      </div>
      <div class="form-group">
        <label>Backup-Alarm an (Adresse 1)</label>
        <input type="email" name="backup_alert_email_1" value="<?= htmlspecialchars($mailConfig['backup_alert_email_1'] ?? '') ?>" placeholder="office@stromfueralle.at">
        <small style="color:var(--gray-600)">Schlägt das nächtliche Backup fehl, geht eine Warn-Mail an diese Adresse(n). Leer = an den ersten Platform-Admin.</small>
      </div>
      <div class="form-group">
        <label>Backup-Alarm an (Adresse 2)</label>
        <input type="email" name="backup_alert_email_2" value="<?= htmlspecialchars($mailConfig['backup_alert_email_2'] ?? '') ?>" placeholder="patrick.ropper@gmail.com">
        <small style="color:var(--gray-600)">Optionale zweite Empfängeradresse für den Backup-Alarm.</small>
      </div>
      <div class="form-group">
        <label>Neues Support-Ticket an</label>
        <input type="email" name="support_notification_email" value="<?= htmlspecialchars($mailConfig['support_notification_email'] ?? AppConfig::get()->contactEmail) ?>" placeholder="office@stromfueralle.at">
        <small style="color:var(--gray-600)">Meldet ein Mitglied ein Problem oder einen Feature-Vorschlag über „Support" im Mitgliederportal, geht eine kurze Benachrichtigung an diese Adresse.</small>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
  </form>
</div>

<?php
  $logoDataUri = !empty($mailConfig['signature_logo_base64'])
    ? 'data:' . ($mailConfig['signature_logo_type'] ?: 'image/png') . ';base64,' . $mailConfig['signature_logo_base64']
    : '';
  // Labels der Vorlagen (wird weiter unten im Vorlagen-Block wiederverwendet).
  $templateLabel = [
    'password_reset'       => 'Passwort zurücksetzen',
    'invite'                => 'Erstlogin-Einladung',
    'member_deactivated'    => 'Mitglied deaktiviert ("Wirklich löschen")',
    'contract_bezug'        => 'Vertrag: nur Bezugsvereinbarung',
    'contract_einspeisung'  => 'Vertrag: nur Einspeisevereinbarung',
    'contract_both'         => 'Vertrag: Bezug + Einspeisung gemeinsam',
    'sepa_prenotification'  => 'SEPA-Vorabinformation (Pre-Notification)',
    'mahnung'               => 'Zahlungserinnerung / Mahnung',
    'invoice_released'      => 'Rechnung verfügbar (bei Freigabe)',
  ];
  // Vorlagen für die Vorschau (Betreff + Body je key).
  $previewTemplates = [];
  foreach ($mailTemplates as $t) {
    $previewTemplates[$t['key']] = [
      'subject' => $t['subject'],
      'body'    => $t['body_html'],
      'label'   => $templateLabel[$t['key']] ?? $t['key'],
    ];
  }
?>
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.25rem"><?= icon('eye') ?> Vorschau der E-Mail</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:.75rem">
    So sieht eine ausgehende E-Mail aus – live, während du oben tippst. Wähle eine Vorlage, um zu sehen, wie
    Rechnungs-Mail, Passwort-Reset &amp; Co. mit deiner Signatur und dem Logo wirken. Die Platzhalter
    (<code>{{vorname}}</code> usw.) sind mit Beispiel-Werten eines Test-Nutzers gefüllt.
  </p>
  <div style="margin-bottom:1rem">
    <label style="font-size:.85rem;font-weight:600;margin-right:.5rem">Vorlage:</label>
    <select id="preview-template-select" data-onchange="updateMailPreview" style="padding:.35rem .6rem;border:1px solid var(--gray-200);border-radius:6px">
      <option value="">— Beispiel-Text (nur Signatur testen) —</option>
      <?php foreach ($previewTemplates as $key => $tpl): ?>
        <option value="<?= htmlspecialchars($key) ?>"<?= $key === 'sepa_prenotification' ? ' selected' : '' ?>><?= htmlspecialchars($tpl['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:flex-start">
    <div>
      <div style="font-size:.8rem;color:var(--gray-600);margin-bottom:.4rem;font-weight:600"><?= icon('device-mobile') ?> Smartphone (375&nbsp;px)</div>
      <div style="width:375px;max-width:100%;border:1px solid #d1d5db;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)">
        <div style="background:#f3f4f6;border-bottom:1px solid #e5e7eb;padding:10px 14px;font-size:12px;color:#374151">
          <div><strong>Von:</strong> EEG Strompool &lt;noreply@stromfueralle.at&gt;</div>
          <div><strong>Betreff:</strong> <span class="mail-preview-subject"></span></div>
        </div>
        <div class="mail-preview-body" style="padding:16px;background:#fff"></div>
      </div>
    </div>
    <div style="flex:1;min-width:0">
      <div style="font-size:.8rem;color:var(--gray-600);margin-bottom:.4rem;font-weight:600"><?= icon('laptop') ?> Laptop (≈820&nbsp;px)</div>
      <div style="overflow-x:auto;border:1px solid #d1d5db;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08)">
        <div style="width:820px">
          <div style="background:#f3f4f6;border-bottom:1px solid #e5e7eb;padding:12px 24px;font-size:13px;color:#374151">
            <div><strong>Von:</strong> EEG Strompool Feldkirchen Süd-West &lt;noreply@stromfueralle.at&gt;</div>
            <div><strong>Betreff:</strong> <span class="mail-preview-subject"></span></div>
          </div>
          <div class="mail-preview-body" style="padding:24px;background:#fff"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script nonce="<?= cspNonce() ?>">
  const mailPreviewInitialLogo = <?= json_encode($logoDataUri) ?>;
  let mailPreviewLogo = mailPreviewInitialLogo;
  const mailPreviewTemplates = <?= json_encode($previewTemplates, JSON_UNESCAPED_UNICODE) ?>;

  // Test-Nutzer: deckt alle Platzhalter ab, die in den Vorlagen vorkommen können.
  const mailPreviewTestUser = {
    vorname: 'Max',
    anrede: 'Sehr geehrter Herr',
    nachname: 'Mustermann',
    eeg_name: 'EEG Strompool Feldkirchen Süd-West',
    link: <?= json_encode(AppConfig::get()->portalBaseUrl() . '/portal/login', JSON_UNESCAPED_SLASHES) ?>,
    gueltigkeit: '24 Stunden',
    hinweis: '<p style="color:#b45309"><em>Hinweis: Eine zuvor gesendete Fassung wird damit ungültig.</em></p>',
    rechnungsnummer: 'RC108175-2026-Q1-001',
    betrag: '68,55',
    abbuchung: '06.08.2026',
    mandatsreferenz: 'S00001F2026A100',
    creditor_id: 'AT14EEG00000086499',
    mahnstufe_text: 'Zahlungserinnerung',
    gesamt: '73,55',
    gebuehr_zeile: '<br>Mahngebühren: 5,00 €',
    ruecklast_hinweis: ' (die SEPA-Lastschrift wurde von Ihrer Bank zurückgebucht)',
    frist: '20.08.2026',
    iban: 'AT31 2070 2000 0002 5460',
    betrag_text: 'ein offener Betrag von <strong>68,55 €</strong>'
  };

  function mailPreviewFillVars(str) {
    // {{logo}} bewusst NICHT ersetzen -- wird separat als Bild behandelt.
    return String(str).replace(/\{\{(\w+)\}\}/g, (m, k) =>
      (k === 'logo') ? m : (k in mailPreviewTestUser ? mailPreviewTestUser[k] : m));
  }
  function mailPreviewLogoTag() {
    if (!mailPreviewLogo) return '';
    const w = parseInt((document.getElementById('signature-logo-width') || {}).value, 10);
    const h = parseInt((document.getElementById('signature-logo-height') || {}).value, 10);
    const parts = [];
    if (w > 0) parts.push('width:' + w + 'px');
    if (h > 0) parts.push('height:' + h + 'px');
    const style = parts.length ? parts.join(';') : 'max-height:64px';
    return '<img src="' + mailPreviewLogo + '" alt="" style="' + style + '">';
  }
  function buildMailPreview() {
    const sel = document.getElementById('preview-template-select').value;
    let subject, bodyHtml;
    if (sel && mailPreviewTemplates[sel]) {
      subject  = mailPreviewFillVars(mailPreviewTemplates[sel].subject);
      bodyHtml = mailPreviewFillVars(mailPreviewTemplates[sel].body);
    } else {
      subject  = 'Beispiel-E-Mail';
      bodyHtml = '<p>Hallo ' + mailPreviewTestUser.vorname + ',</p>'
        + '<p>dies ist ein Beispieltext, damit du siehst, wie deine Signatur und das Logo darunter wirken.</p>';
    }
    const sig = document.getElementById('signature-html-input').value || '';
    // Genau wie im echten Versand (Mailer::send): Signatur an den Body, dann {{logo}} ersetzen
    // bzw. -- falls kein Platzhalter vorhanden -- das Logo ans Ende hängen.
    let full = bodyHtml + (sig ? '<br><br>' + mailPreviewFillVars(sig) : '');
    const img = mailPreviewLogoTag();
    if (full.indexOf('{{logo}}') !== -1) {
      full = full.split('{{logo}}').join(img);
    } else if (img) {
      full += '<br>' + img;
    }
    return { subject, html: '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#111827">' + full + '</div>' };
  }
  function updateMailPreview() {
    const p = buildMailPreview();
    document.querySelectorAll('.mail-preview-body').forEach(el => { el.innerHTML = p.html; });
    document.querySelectorAll('.mail-preview-subject').forEach(el => { el.textContent = p.subject; });
  }
  function onLogoPicked(e) {
    const f = e.target.files && e.target.files[0];
    if (!f) { mailPreviewLogo = mailPreviewInitialLogo; updateMailPreview(); return; }
    const r = new FileReader();
    r.onload = ev => { mailPreviewLogo = ev.target.result; updateMailPreview(); };
    r.readAsDataURL(f);
  }
  // "Logo entfernen"-Checkbox berücksichtigen, falls vorhanden.
  document.addEventListener('change', e => {
    if (e.target && e.target.name === 'signature_logo_remove') {
      mailPreviewLogo = e.target.checked ? '' : mailPreviewInitialLogo;
      updateMailPreview();
    }
  });
  updateMailPreview();
</script>

<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem">E-Mail-Vorlagen</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Verfügbare Platzhalter je nach Vorlage: <code>{{anrede}}</code> (= „Sehr geehrter Herr" / „Sehr geehrte Frau" /
    „Sehr geehrte Familie", je nach Einstellung am Mitglied), <code>{{nachname}}</code>, <code>{{vorname}}</code>,
    <code>{{link}}</code>, <code>{{gueltigkeit}}</code>,
    <code>{{eeg_name}}</code>, <code>{{hinweis}}</code> (werden beim Versand automatisch ersetzt;
    <code>{{hinweis}}</code> wird bei Vertrags-Mails automatisch mit dem Ungültigkeits-Hinweis befüllt,
    falls eine zuvor gesendete Fassung durch eine korrigierte ersetzt wird, sonst bleibt es leer).
    Der Body darf einfaches HTML enthalten (z. B. <code>&lt;p&gt;</code>).
    Zusätzlich in der SEPA-Vorabinformation: <code>{{rechnungsnummer}}</code>, <code>{{betrag}}</code>,
    <code>{{abbuchung}}</code> (Abbuchungsdatum), <code>{{mandatsreferenz}}</code>, <code>{{creditor_id}}</code>.
    In der Mahnung zusätzlich: <code>{{mahnstufe_text}}</code>, <code>{{gesamt}}</code>, <code>{{gebuehr_zeile}}</code>,
    <code>{{ruecklast_hinweis}}</code>, <code>{{frist}}</code>, <code>{{iban}}</code>.
    In "Rechnung verfügbar" zusätzlich: <code>{{rechnungsnummer}}</code>, <code>{{betrag_text}}</code>
    (fertiger Satzteil "ein offener Betrag von ..." bzw. "eine Gutschrift von ...", je nach Saldo).
  </p>
  <?php $templateLabel = [
    'password_reset'       => 'Passwort zurücksetzen',
    'invite'                => 'Erstlogin-Einladung',
    'member_deactivated'    => 'Mitglied deaktiviert ("Wirklich löschen")',
    'contract_bezug'        => 'Vertrag: nur Bezugsvereinbarung',
    'contract_einspeisung'  => 'Vertrag: nur Einspeisevereinbarung',
    'contract_both'         => 'Vertrag: Bezug + Einspeisung gemeinsam',
    'sepa_prenotification'  => 'SEPA-Vorabinformation (Pre-Notification)',
    'mahnung'               => 'Zahlungserinnerung / Mahnung',
    'invoice_released'      => 'Rechnung verfügbar (bei Freigabe)',
  ]; ?>
  <?php foreach ($mailTemplates as $t): ?>
    <form method="post" action="/admin/mail-templates" style="margin-bottom:1.5rem;padding-bottom:1.5rem;border-bottom:1px solid #e5e7eb">
      <input type="hidden" name="key" value="<?= htmlspecialchars($t['key']) ?>">
      <h4 style="margin-bottom:.5rem;font-size:.95rem"><?= htmlspecialchars($templateLabel[$t['key']] ?? $t['key']) ?></h4>
      <div class="form-group">
        <label>Betreff</label>
        <input type="text" name="subject" value="<?= htmlspecialchars($t['subject']) ?>" required>
      </div>
      <div class="form-group">
        <label>Text (HTML)</label>
        <textarea name="body_html" rows="5" style="width:100%;font-family:monospace;font-size:.85rem" required><?= htmlspecialchars($t['body_html']) ?></textarea>
      </div>
      <button type="submit" class="btn" style="background:var(--gray-100);color:var(--gray-700)">Vorlage speichern</button>
    </form>
  <?php endforeach; ?>
</div>

<div class="card">
  <h3 style="margin-bottom:1rem">Test-E-Mail senden</h3>
  <form method="post" action="/admin/mail-settings/test" style="display:flex;gap:.5rem;align-items:flex-end">
    <div class="form-group" style="margin-bottom:0;flex:1">
      <label>Ziel-Adresse</label>
      <input type="email" name="test_to" required placeholder="test@example.at">
    </div>
    <button type="submit" class="btn" style="background:var(--gray-100);color:var(--gray-700);height:38px">Test-Mail senden</button>
  </form>
</div>
</section>

<section class="tab-panel" id="tab-eda" role="tabpanel" aria-labelledby="tabbtn-eda" tabindex="0" hidden>
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('folder-open') ?> EDA-Automatik</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Postfach, das die monatlichen Exportlinks aus dem EDA-Anwenderportal empfängt (eigene
    Shared Mailbox, zusätzlich zur Absenderadresse oben -- benötigt Anwendungsberechtigung
    <code>Mail.Read</code> für dieselbe Azure-App-Registrierung). Neue EDA-Mails darin (auch schon
    gelesene) werden alle 5 Minuten per Cron automatisch heruntergeladen und importiert (<code>scripts/eda_auto_import.php</code>,
    siehe <code>EdaAutoImporter.php</code>) -- die EDA-Login-Zugangsdaten je EEG werden bei der
    jeweiligen <a href="/admin">EEG selbst</a> hinterlegt.
  </p>
  <?php if (isset($_GET['eda_run'])): ?>
    <div class="alert alert-success" style="margin-bottom:1rem;white-space:pre-line"><?= htmlspecialchars($_GET['eda_run']) ?></div>
  <?php endif; ?>
  <?php if (isset($_GET['eda_run_error'])): ?>
    <div class="alert alert-error" style="margin-bottom:1rem"><?= htmlspecialchars($_GET['eda_run_error']) ?></div>
  <?php endif; ?>
  <form method="post" action="/admin/mail-settings" style="margin-bottom:1rem">
    <div class="form-group" style="max-width:24rem">
      <label>Postfachadresse</label>
      <input type="email" name="eda_import_mailbox_address" value="<?= htmlspecialchars($mailConfig['eda_import_mailbox_address'] ?? '') ?>" placeholder="eda@stromfueralle.at">
      <small style="color:var(--gray-600)">Leer = Automatik deaktiviert.</small>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
  </form>
  <form method="post" action="/admin/mail-settings/eda-import-run">
    <button type="submit" class="btn btn-secondary">Jetzt prüfen</button>
    <small style="color:var(--gray-600);margin-left:.5rem">Liest das Postfach sofort aus, statt auf den nächsten Cron-Durchlauf zu warten.</small>
  </form>
  <?php
    $edaLastRun = $mailConfig['eda_import_last_run_at'] ?? null;
    $edaRecent = [];
    try {
        $edaRecent = DB::fetchAll('SELECT subject, received_at, status, attempts, detail, processed_at FROM eda_mail_processed ORDER BY received_at DESC NULLS LAST LIMIT 10');
    } catch (\Throwable $e) { /* migrate_20261114b.sql noch nicht eingespielt */ }
    $edaStatusLabel = ['importiert' => 'Importiert', 'bereits_importiert' => 'War schon importiert',
        'ignoriert' => 'Ignoriert (kein EDA-Absender)', 'fehler' => 'Fehler', 'download_fehler' => 'Download fehlgeschlagen'];
  ?>
  <div style="margin-top:1.25rem;font-size:.85rem">
    <?php if ($edaLastRun): ?>
      <?php $edaAgeMin = (int)floor((time() - strtotime((string)$edaLastRun)) / 60); ?>
      <p style="margin-bottom:.5rem">
        <strong>Letzter Postfach-Check:</strong> <?= htmlspecialchars(date('d.m.Y H:i', strtotime((string)$edaLastRun))) ?>
        (vor <?= $edaAgeMin ?> Min.)
        <?php if ($edaAgeMin > 20): ?>
          <span class="badge badge-red" style="margin-left:.35rem">Cron läuft offenbar nicht</span>
        <?php endif; ?>
      </p>
    <?php elseif (array_key_exists('eda_import_last_run_at', $mailConfig ?? [])): ?>
      <p style="margin-bottom:.5rem"><strong>Letzter Postfach-Check:</strong> noch keiner -- Cron auf dem Server eingerichtet?</p>
    <?php endif; ?>
    <?php if ($edaRecent): ?>
      <table class="rtable" style="font-size:.82rem">
        <thead><tr><th>Eingang</th><th>Betreff</th><th>Ergebnis</th></tr></thead>
        <tbody>
        <?php foreach ($edaRecent as $r): ?>
          <tr>
            <td data-label="Eingang"><?= $r['received_at'] ? htmlspecialchars(date('d.m. H:i', strtotime((string)$r['received_at']))) : '–' ?></td>
            <td data-label="Betreff"><?= htmlspecialchars((string)$r['subject']) ?></td>
            <td data-label="Ergebnis" title="<?= htmlspecialchars((string)$r['detail']) ?>">
              <?= htmlspecialchars($edaStatusLabel[$r['status']] ?? $r['status']) ?>
              <?php if ($r['status'] === 'download_fehler'): ?>(<?= (int)$r['attempts'] ?>×)<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
</section>

<section class="tab-panel" id="tab-design" role="tabpanel" aria-labelledby="tabbtn-design" tabindex="0" hidden>
<div class="card" style="margin-bottom:1.5rem">
  <h3 style="margin-bottom:.5rem"><?= icon('image') ?> Plattform-Design</h3>
  <p style="color:var(--gray-600);font-size:.85rem;margin-bottom:1rem">
    Aussehen für alle: öffentliche Website (stromfueralle.at), Anmeldeseite und Portal
    (Plattform-Admin, Obmänner, Mitglieder). Inhalte und Funktionen bleiben gleich -- nur die
    Optik ändert sich. Jederzeit zurückschaltbar; Hell/Dunkel gilt in allen.
    Jedes Design gilt für alles: Website, Anmeldung, Portal und Verwaltung. Der Hero-Banner lässt sich unabhängig vom Design ein- und ausschalten.
  </p>
  <?php $currentDesign = $platformSettings['portal_design'] ?? 'klassisch'; ?>
  <form method="post" action="/admin/settings/design">
    <div class="design-choices">
      <?php foreach (['glas' => ['Neuer Look', 'Glas-Optik: schwebende, durchscheinende Flächen auf einem Blau-Türkis-Verlauf, runde Kacheln und Knöpfe.'],
                      'klassisch' => ['Klassisch', 'Das bisherige, schlichte Dashboard in Weiß und Grün.'],
                      'schlicht' => ['Schlicht', 'Ohne Glas und Verläufe: Papierton, flache Flächen, Serifenüberschriften, Strichzeichnung. Für Website, Anmeldung, Portal und Verwaltung.'],
                      'modern' => ['Modern', 'Klar und kräftig: tiefgrüne Seitenleiste, weiße Flächen, enge Fettschrift, gelber Akzent. Ohne Glas, Leuchten und Verläufe.'],
                      'sand' => ['Sand', 'Warm und ruhig: Sandton, Logo-Grün für Aktionen, Blau steht für das Netz, Orange für die Sonne. Flach, ohne Verläufe.']] as $key => [$label, $desc]): ?>
        <label class="design-choice">
          <input type="radio" name="portal_design" value="<?= $key ?>" <?= $currentDesign === $key ? 'checked' : '' ?>>
          <span class="design-preview design-preview-<?= $key ?>" aria-hidden="true">
            <span class="dp-side"></span>
            <span class="dp-main"><span class="dp-card"></span><span class="dp-card"></span><span class="dp-card"></span><span class="dp-wide"></span></span>
          </span>
          <span class="design-choice-text">
            <strong><?= $label ?><?= $currentDesign === $key ? ' <span class="badge badge-green">aktiv</span>' : '' ?></strong>
            <span><?= $desc ?></span>
          </span>
        </label>
      <?php endforeach; ?>
    </div>
    <?php $heroOn = !in_array($platformSettings['hero_banner'] ?? true, [false, 'f', 0, '0', 'false'], true); ?>
    <label style="display:flex;gap:.6rem;align-items:flex-start;margin-top:1.25rem;cursor:pointer">
      <input type="checkbox" name="hero_banner" value="1" <?= $heroOn ? 'checked' : '' ?> style="margin-top:.25rem">
      <span><strong>Hero-Banner auf der Startseite</strong><br>
        <span style="color:var(--gray-600);font-size:.85rem">Foto der Energiegemeinschaft (unter „Vorlagen“ hochgeladen, sonst die mitgelieferte Landschaft) hinter dem Kopfbereich.
        Aus: ruhiger Kopfbereich ohne Bild, passend zum Design. Gilt für alle Designs.</span></span>
    </label>
    <button type="submit" class="btn btn-primary" style="margin-top:1rem">Design übernehmen</button>
  </form>
</div>
</section>

<script src="<?= htmlspecialchars(assetUrl('/assets/js/tabs.js')) ?>"></script>

<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/portal.php';
