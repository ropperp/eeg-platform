/* Hell/Dunkel-Umschalter für die Anmeldeseite (wie im Portal). Ohne Auswahl gilt die Systemeinstellung;
 * die Auswahl wird im Browser unter "sfaTheme" gemerkt (nur für diese Adresse, auth.<DOMAIN>). */
(function () {
  'use strict';
  var root = document.documentElement;
  function stored() { try { return localStorage.getItem('sfaTheme'); } catch (e) { return null; } }
  function save(v) { try { localStorage.setItem('sfaTheme', v); } catch (e) { /* privates Fenster: egal */ } }
  function systemDark() { return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches); }
  function apply(mode) {            // mode: 'light' | 'dark' | null (= System)
    var dark = mode ? mode === 'dark' : systemDark();
    if (mode) root.setAttribute('data-sfa-theme', mode); else root.removeAttribute('data-sfa-theme');
    root.classList.toggle('pf-v5-theme-dark', dark);   // PatternFlys eigene Dunkel-Farben mitziehen
    root.classList.toggle('sfa-is-dark', dark);
    var meta = document.querySelector('meta[name="color-scheme"]');   // native Felder/Haken passend darstellen
    if (meta) meta.setAttribute('content', dark ? 'dark' : 'light');
  }
  var mode = stored();
  if (mode !== 'light' && mode !== 'dark') mode = null;
  apply(mode);
  if (window.matchMedia) {          // ohne eigene Auswahl der Systemeinstellung folgen
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () { if (!stored()) apply(null); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    apply(mode);                    // Meta-Tag steht erst jetzt im DOM
    var header = document.getElementById('kc-header');
    if (!header) return;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.id = 'sfa-theme-toggle';
    btn.setAttribute('aria-label', 'Hell/Dunkel umschalten'); btn.title = 'Hell/Dunkel umschalten';
    btn.innerHTML =
      '<svg class="sfa-moon" viewBox="0 0 256 256" aria-hidden="true"><path d="M233.54 142.23a8 8 0 0 0-8-2 88.08 88.08 0 0 1-109.8-109.8 8 8 0 0 0-10-10 104.84 104.84 0 0 0-52.91 37A104 104 0 0 0 136 224a103.1 103.1 0 0 0 62.52-20.88 104.84 104.84 0 0 0 37-52.91 8 8 0 0 0-1.98-7.98Z"/></svg>' +
      '<svg class="sfa-sun" viewBox="0 0 256 256" aria-hidden="true"><path d="M120 40V16a8 8 0 0 1 16 0v24a8 8 0 0 1-16 0Zm72 88a64 64 0 1 1-64-64 64.07 64.07 0 0 1 64 64Zm-16 0a48 48 0 1 0-48 48 48.05 48.05 0 0 0 48-48ZM58.34 69.66a8 8 0 0 0 11.32-11.32l-16-16a8 8 0 0 0-11.32 11.32Zm0 116.68-16 16a8 8 0 0 0 11.32 11.32l16-16a8 8 0 0 0-11.32-11.32ZM192 72a8 8 0 0 0 5.66-2.34l16-16a8 8 0 0 0-11.32-11.32l-16 16A8 8 0 0 0 192 72Zm5.66 114.34a8 8 0 0 0-11.32 11.32l16 16a8 8 0 0 0 11.32-11.32ZM48 128a8 8 0 0 0-8-8H16a8 8 0 0 0 0 16h24a8 8 0 0 0 8-8Zm80 80a8 8 0 0 0-8 8v24a8 8 0 0 0 16 0v-24a8 8 0 0 0-8-8Zm112-88h-24a8 8 0 0 0 0 16h24a8 8 0 0 0 0-16Z"/></svg>';
    btn.addEventListener('click', function () {
      var next = root.classList.contains('sfa-is-dark') ? 'light' : 'dark';
      save(next); apply(next);
    });
    header.appendChild(btn);
  });
})();
