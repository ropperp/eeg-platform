<?php
$pageTitle = 'Live-Anzeige — Strom für alle';
$pageDescription = 'Energiefluss und -erzeugung einer Energiegemeinschaft in Echtzeit -- öffentliche Live-Anzeige von Strom für alle.';
$preselect = htmlspecialchars($_GET['eeg'] ?? '');
ob_start();
?>

<div style="padding:3rem 0;background:var(--white);border-bottom:1px solid var(--gray-200)">
  <div class="container" style="text-align:center">
    <h1 style="font-size:1.75rem;margin-bottom:.5rem"><?= icon('lightning') ?> Live-Energiedaten</h1>
    <p style="color:var(--gray-600)">Suchen Sie eine Energiegemeinschaft um ihre aktuellen Daten zu sehen.</p>

    <div class="search-wrap" style="margin-top:1.5rem">
      <div class="form-group" style="margin:0">
        <input type="text" id="eeg-search" placeholder="Gemeinschaft suchen…"
               value="<?= $preselect ?>"
               autocomplete="off" style="font-size:1rem;padding:.75rem 1rem">
      </div>
      <ul class="search-results" id="search-results" style="display:none"></ul>
    </div>
  </div>
</div>

<div class="container" style="padding-top:2rem">
  <div id="dashboard" style="display:none">
    <h2 id="community-name" style="margin-bottom:1.5rem"></h2>

    <div class="grid-3" style="margin-bottom:2rem">
      <div class="card stat-card">
        <div class="stat-value" id="bezug-w">—</div>
        <div class="stat-label">Aktueller Bezug</div>
      </div>
      <div class="card stat-card">
        <div class="stat-value" id="einsp-w">—</div>
        <div class="stat-label">Aktuelle Einspeisung</div>
      </div>
      <div class="card stat-card">
        <div class="stat-value" id="today-kwh">—</div>
        <div class="stat-label">Erzeugung heute (kWh)</div>
      </div>
      <!-- Mitglieder/Zählpunkte (Patrick, 01.11.2026) -- bewusst OHNE die Hochzähl-Animation der
           Startseite: diese Seite aktualisiert alle 5s per Intervall (siehe refresh() unten),
           ein Wert, der bei JEDER kleinen Änderung erneut von 0 hochzählt, wäre unruhig/
           störend statt "professionell" -- die Animation passt für einen einmaligen Reveal beim
           Scrollen (Startseite), nicht für einen fortlaufend aktualisierten Dashboard-Wert.
           Nur die Anzahl, keine Einzeldaten -- siehe Kommentar bei member_count in index.php. -->
      <div class="card stat-card">
        <div class="stat-value" id="member-count">—</div>
        <div class="stat-label">Mitglieder</div>
      </div>
      <div class="card stat-card">
        <div class="stat-value" id="total-meters">—</div>
        <div class="stat-label">Zählpunkte</div>
      </div>
    </div>

    <p id="live-disclaimer" style="display:none;margin:-1rem 0 1.5rem;font-size:.8rem;color:#b45309;text-align:center">
      <?= icon('warning-circle') ?> Hinweis: Nicht alle Zählpunkte sind gerade online. Die angezeigten
      Gesamtwerte können daher geringfügig von der tatsächlichen Situation abweichen.
    </p>
    <p id="demo-disclaimer" style="display:none;margin:-1rem 0 1.5rem;font-size:.8rem;color:#b45309;text-align:center;font-weight:600">
      <?= icon('warning-circle') ?> Hinweis: Ein Teil dieser Werte ist aktuell simuliert (Platzhalterdaten
      zur Veranschaulichung, solange noch nicht alle Mitglieder eine eigene Ausleseeinheit haben) --
      entspricht noch nicht dem tatsächlichen Verbrauch/der tatsächlichen Einspeisung. Die simulierte
      PV-Erzeugung folgt dem aktuellen Wetter und Sonnenstand (Wetterdaten:
      <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo.com</a>).
    </p>

    <!-- Energiefluss-Diagramm (Patrick, 02.10.2026: "Hier wird aber noch kein
         Energieflussdiagramm angezeigt. Da hätte ich auch gern eins") -- dieselbe Komponente wie
         im Obmann-/Mitglied-Portal (partials/energy_flow.php), hier ohne Karten-Titel-Disclaimer
         (die beiden Hinweise oben decken "Zählpunkte offline"/"simulierte Werte" schon ab). -->
    <div class="card" style="margin-bottom:2rem">
      <h3 style="margin-bottom:1rem"><?= icon('lightning') ?> Energiefluss</h3>
      <?php $live = ['einsp_w' => 0, 'bezug_w' => 0]; require __DIR__ . '/../partials/energy_flow_diagram.php'; ?>
    </div>

    <div class="grid-2">
      <div class="card">
        <h3 style="margin-bottom:1rem">Autarkie</h3>
        <div class="gauge-wrap">
          <canvas id="gauge-canvas" width="200" height="120"></canvas>
          <div class="gauge-label" id="autarkie-pct">0%</div>
          <div class="gauge-sub">der Gemeinschaft</div>
        </div>
      </div>
      <div class="card">
        <h3 style="margin-bottom:1rem">Verlauf letzte 2 Stunden</h3>
        <div class="chart-container">
          <canvas id="timeseries-chart"></canvas>
        </div>
      </div>
    </div>

    <p style="margin-top:1.5rem;font-size:.8rem;color:var(--gray-600);text-align:center">
      Daten werden alle 5 Sekunden aktualisiert. Anzeige: aggregierte Gemeinschaftswerte, keine Personendaten.
    </p>
  </div>

  <div id="no-selection" style="text-align:center;padding:4rem;color:var(--gray-600)">
    <div style="font-size:3rem;margin-bottom:1rem"><?= icon('magnifying-glass') ?></div>
    <p>Geben Sie den Namen einer Energiegemeinschaft ein um die Echtzeit-Daten zu sehen.</p>
  </div>

  <!-- Lade-Anzeige während des ersten Abrufs (siehe app.css: .spinner). Patrick, 06.10.2026:
       "dauert das ab und zu 5 Sekunden und maximal manchmal bis zu 10 Sekunden, bis die ganzen
       Werte überhaupt geladen werden [...] bin mir ab und zu selbst nicht sicher: Funktioniert
       die Suche jetzt, oder funktioniert das nicht?" -- nur beim ERSTEN Laden einer EEG gezeigt
       (loadDashboard()), nicht bei den anschließenden automatischen 5-Sekunden-Refreshes, damit
       das Dashboard dabei nicht alle 5s kurz verschwindet. -->
  <div id="live-loading" style="display:none;text-align:center;padding:4rem;color:var(--gray-600)">
    <div class="spinner"></div>
    <p style="margin-top:1rem">Daten werden geladen …</p>
  </div>

  <div id="live-error" style="display:none;text-align:center;padding:4rem;color:var(--bad)">
    <div style="font-size:3rem;margin-bottom:1rem"><?= icon('warning-circle') ?></div>
    <p id="live-error-text"></p>
  </div>
</div>

<script src="<?= htmlspecialchars(assetUrl('/assets/js/vendor/chart.umd.min.js')) ?>"></script>
<script nonce="<?= cspNonce() ?>">
let currentSlug = null;
let chart = null;
let refreshTimer = null;
const flow = window.EnergyFlow.init('eflow');

// ─── Suche ───────────────────────────────────────────────
const searchInput = document.getElementById('eeg-search');
const resultsList = document.getElementById('search-results');

searchInput.addEventListener('input', async () => {
  const q = searchInput.value.trim();
  if (q.length < 2) { resultsList.style.display = 'none'; return; }
  const res = await fetch('/api/communities/search?q=' + encodeURIComponent(q));
  const data = await res.json();
  resultsList.innerHTML = '';
  if (data.length === 0) { resultsList.style.display = 'none'; return; }
  data.forEach(c => {
    const li = document.createElement('li');
    li.textContent = c.name;
    li.addEventListener('click', () => {
      searchInput.value = c.name;
      resultsList.style.display = 'none';
      loadDashboard(c.slug);
    });
    resultsList.appendChild(li);
  });
  resultsList.style.display = 'block';
});

document.addEventListener('click', e => {
  if (!e.target.closest('.search-wrap')) resultsList.style.display = 'none';
});

// Enter im Suchfeld lädt direkt (Patrick, 24.08.2026: Name eingetippt, aber keinen
// Dropdown-Eintrag angeklickt -- Dashboard blieb leer, ohne jeden Hinweis warum). Sucht
// unabhängig vom "input"-Handler noch einmal frisch nach, damit kein Race mit dessen eigenem
// Fetch entsteht -- bei genau einem Treffer oder einer exakten Namensübereinstimmung direkt
// laden, sonst eine klare Fehlermeldung statt stillschweigend nichts zu tun.
searchInput.addEventListener('keydown', async (e) => {
  if (e.key !== 'Enter') return;
  e.preventDefault();
  const q = searchInput.value.trim();
  if (q.length < 2) return;
  const res = await fetch('/api/communities/search?q=' + encodeURIComponent(q));
  const data = await res.json();
  resultsList.style.display = 'none';
  if (data.length === 0) {
    showLiveError('Keine Energiegemeinschaft mit diesem Namen gefunden.');
    return;
  }
  const exact = data.find(c => c.name.toLowerCase() === q.toLowerCase());
  const target = exact || data[0];
  searchInput.value = target.name;
  loadDashboard(target.slug);
});

// ─── Dashboard ────────────────────────────────────────────
async function loadDashboard(slug) {
  currentSlug = slug;
  if (refreshTimer) clearInterval(refreshTimer);
  showLiveLoading();
  await refresh();
  refreshTimer = setInterval(refresh, 5000);
}

// Lade-Anzeige nur vor dem ERSTEN Abruf einer neu ausgewählten EEG (siehe live-loading-Div
// oben) -- die anschließenden automatischen Refreshes laufen im Hintergrund weiter, ohne das
// sichtbare Dashboard zu verdecken.
function showLiveLoading() {
  document.getElementById('dashboard').style.display = 'none';
  document.getElementById('no-selection').style.display = 'none';
  document.getElementById('live-error').style.display = 'none';
  document.getElementById('live-loading').style.display = 'block';
}

// Zeigt eine sichtbare Fehlermeldung statt stillschweigend nichts zu tun (Patrick, 24.08.2026:
// Name eingetippt/ausgewählt, aber die Anzeige blieb einfach leer, ohne jeden Hinweis, ob die
// EEG nicht gefunden wurde, ein Server-Fehler auftrat oder einfach noch nichts eingegeben war).
function showLiveError(msg) {
  document.getElementById('dashboard').style.display = 'none';
  document.getElementById('no-selection').style.display = 'none';
  document.getElementById('live-loading').style.display = 'none';
  document.getElementById('live-error-text').textContent = msg;
  document.getElementById('live-error').style.display = 'block';
}

async function refresh() {
  if (!currentSlug) return;
  try {
    const res = await fetch('/api/live/' + currentSlug);
    if (!res.ok) {
      let msg = 'Diese Energiegemeinschaft konnte nicht geladen werden (Fehler ' + res.status + ').';
      try { const err = await res.json(); if (err.error) msg = err.error; } catch (e) { /* keine JSON-Antwort */ }
      showLiveError(msg);
      return;
    }
    const d = await res.json();

    document.getElementById('live-error').style.display = 'none';
    document.getElementById('live-loading').style.display = 'none';
    document.getElementById('dashboard').style.display = 'block';
    document.getElementById('no-selection').style.display = 'none';
    document.getElementById('bezug-w').textContent = d.bezug_w.toLocaleString('de-AT') + ' W';
    const einspEl = document.getElementById('einsp-w');
    // 0 W sähe nach Störung aus -- Klartext statt Zahl (Patrick, 08.11.2026).
    if (Math.round(d.einspeisung_w) >= 1) {
      einspEl.textContent = d.einspeisung_w.toLocaleString('de-AT') + ' W';
      einspEl.classList.remove('stat-value-text');
    } else {
      einspEl.textContent = 'aktuell keine Einspeisung';
      einspEl.classList.add('stat-value-text');
    }
    document.getElementById('today-kwh').textContent = d.today_kwh.toLocaleString('de-AT') + ' kWh';
    document.getElementById('member-count').textContent = d.member_count.toLocaleString('de-AT');
    document.getElementById('total-meters').textContent = d.total_meters.toLocaleString('de-AT');
    document.getElementById('autarkie-pct').textContent = d.autarkie_pct + '%';
    document.getElementById('live-disclaimer').style.display = (d.active_meters < d.total_meters) ? 'block' : 'none';
    document.getElementById('demo-disclaimer').style.display = d.demo_simulation ? 'block' : 'none';
    flow.update(d.einspeisung_w, d.bezug_w);

    drawGauge(d.autarkie_pct);
    drawChart(d.series);
  } catch (e) {
    showLiveError('Verbindung zu den Live-Daten fehlgeschlagen. Bitte Seite neu laden.');
  }
}

// ─── Gauge ────────────────────────────────────────────────
function drawGauge(pct) {
  const canvas = document.getElementById('gauge-canvas');
  const ctx = canvas.getContext('2d');
  canvas.width = 200; canvas.height = 120;
  ctx.clearRect(0, 0, 200, 120);

  const cx = 100, cy = 110, r = 90, start = Math.PI, end = 2 * Math.PI;

  // Hintergrund
  ctx.beginPath();
  ctx.arc(cx, cy, r, start, end);
  ctx.strokeStyle = '#e5e7eb';
  ctx.lineWidth = 18;
  ctx.stroke();

  // Füllstand
  const fillEnd = start + (pct / 100) * Math.PI;
  ctx.beginPath();
  ctx.arc(cx, cy, r, start, fillEnd);
  ctx.strokeStyle = pct > 80 ? '#16a34a' : pct > 50 ? '#ca8a04' : '#dc2626';
  ctx.lineWidth = 18;
  ctx.stroke();
}

// ─── Zeitreihen-Chart ─────────────────────────────────────
function drawChart(series) {
  const labels = series.map(s => new Date(s.bucket).toLocaleTimeString('de-AT', {hour:'2-digit',minute:'2-digit'}));
  const bezug  = series.map(s => s.bezug_w ?? 0);
  const einsp  = series.map(s => s.einspeisung_w ?? 0);

  if (chart) {
    chart.data.labels = labels;
    chart.data.datasets[0].data = bezug;
    chart.data.datasets[1].data = einsp;
    chart.update('none');
    return;
  }

  // Farben aus den Design-Variablen (app.css, je Design überschreibbar). shortcut: '1a' (10 % Deckkraft) setzt 6-stellige Hex-Werte voraus, bei rgb()-Werten color-mix() nehmen
  var css = getComputedStyle(document.documentElement);
  var cBezug = css.getPropertyValue('--flow-grid-in').trim() || '#dc2626';
  var cEinsp = css.getPropertyValue('--flow-grid-out').trim() || '#16a34a';
  chart = new Chart(document.getElementById('timeseries-chart'), {
    type: 'line',
    data: {
      labels,
      datasets: [
        { label: 'Bezug (W)', data: bezug, borderColor: cBezug, backgroundColor: cBezug + '1a', fill: true, tension: .3, pointRadius: 0 },
        { label: 'Einspeisung (W)', data: einsp, borderColor: cEinsp, backgroundColor: cEinsp + '1a', fill: true, tension: .3, pointRadius: 0 },
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } },
      scales: { y: { beginAtZero: true } }
    }
  });
}

// Vorauswahl aus URL-Parameter
const preselect = '<?= $preselect ?>';
if (preselect) loadDashboard(preselect);
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
