<?php
/**
 * EliteWave360 colour modes: applies the saved mode before any CSS paints (no white flash).
 * Included first from include/css_js.php.
 *
 * Dark modes apply on every signed-in app page. They stay off (Light) for:
 *   - signed-out pages (login, public tracking),
 *   - print / PDF / mail / export pages (by file name),
 *   - any page that sets $ew_theme_ready = false before including css_js.php.
 *
 * Modes: light, navy-night, graphite, midnight, dusk, contrast, system.
 * Saved in localStorage "ew-theme". The old key "ew-txn-theme" is migrated once and removed.
 */
if (!isset($ew_theme_ready)) {
    $ew_theme_self = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $ew_theme_ready = !empty($_SESSION['user_id'])
        && !preg_match('/(pdf|print|mail|export|excel|download|letterhead)/i', $ew_theme_self);
}
$ew_theme_page_ready = !empty($ew_theme_ready);
?>
<script>
(function () {
  var MODES = ['light', 'navy-night', 'graphite', 'midnight', 'dusk', 'contrast', 'system'];
  /* Chart colours per dark mode: [text, muted, border] */
  var CHART = {
    'navy-night': ['#E8EEF6', '#8FA3BC', '#2A3A52'],
    'graphite':   ['#ECEDEE', '#969AA1', '#34363A'],
    'midnight':   ['#F2F5F9', '#8F9CAD', '#222832'],
    'dusk':       ['#E2E7EF', '#9AA7BA', '#3A4559'],
    'contrast':   ['#FFFFFF', '#D0D0D0', '#8A8A8A']
  };
  var root = document.documentElement;
  var mode = null;
  try {
    mode = localStorage.getItem('ew-theme');
    var old = localStorage.getItem('ew-txn-theme');
    if (old !== null) {
      if (!mode) { mode = old === 'dark' ? 'navy-night' : 'light'; localStorage.setItem('ew-theme', mode); }
      localStorage.removeItem('ew-txn-theme');
    }
  } catch (e) {}
  if (MODES.indexOf(mode) < 0) { mode = 'light'; }
  var ready = <?php echo $ew_theme_page_ready ? 'true' : 'false'; ?>;
  var mql = null;
  try { mql = window.matchMedia('(prefers-color-scheme: dark)'); } catch (e) {}
  var dark = ready && mode !== 'light' && (mode !== 'system' || !!(mql && mql.matches));

  function chartSet(m) { return CHART[m === 'system' ? 'navy-night' : m] || CHART['navy-night']; }

  /* Inline style="..." colours are re-coloured by a stylesheet that is only loaded in dark modes. */
  function inlineSheet(on) {
    var id = 'ewThemeInlineCss';
    var el = document.getElementById(id);
    if (on && !el) {
      el = document.createElement('link');
      el.id = id; el.rel = 'stylesheet'; el.href = 'stylesheets/ew-theme-inline.css?v=20261201';
      (document.head || root).appendChild(el);
    } else if (el) {
      el.disabled = !on;
    }
  }

  /* Global chart defaults (read when charts are created). */
  function chartDefaults(on, m) {
    var c = chartSet(m);
    if (on) {
      window.Apex = window.Apex || {};
      window.Apex.chart = window.Apex.chart || {};
      window.Apex.chart.foreColor = c[1];
      window.Apex.chart.background = 'transparent';
      window.Apex.grid = window.Apex.grid || {};
      window.Apex.grid.borderColor = c[2];
      window.Apex.tooltip = window.Apex.tooltip || {};
      window.Apex.tooltip.theme = 'dark';
    }
    if (on && window.Highcharts && window.Highcharts.setOptions) {
      var axis = { labels: { style: { color: c[1] } }, title: { style: { color: c[1] } }, lineColor: c[2], tickColor: c[2], gridLineColor: c[2] };
      window.Highcharts.setOptions({
        chart: { backgroundColor: 'transparent' },
        title: { style: { color: c[0] } },
        subtitle: { style: { color: c[1] } },
        legend: { itemStyle: { color: c[0] }, itemHoverStyle: { color: c[0] } },
        xAxis: axis, yAxis: axis
      });
    }
  }

  window.EW_THEME = { mode: mode, ready: ready, dark: dark, modes: MODES, inlineSheet: inlineSheet, chartDefaults: chartDefaults };
  if (ready) { root.setAttribute('data-ew-theme', mode); }
  if (dark) {
    root.classList.add('dark-theme');
    inlineSheet(true);
    chartDefaults(true, mode);
    document.addEventListener('DOMContentLoaded', function () { chartDefaults(window.EW_THEME.dark, window.EW_THEME.mode); });
  }

  /* Always print in Light. */
  if (ready) {
    window.addEventListener('beforeprint', function () {
      if (root.classList.contains('dark-theme')) { root.classList.remove('dark-theme'); root.setAttribute('data-ew-print-dark', '1'); inlineSheet(false); }
    });
    window.addEventListener('afterprint', function () {
      if (root.getAttribute('data-ew-print-dark') === '1') { root.removeAttribute('data-ew-print-dark'); root.classList.add('dark-theme'); inlineSheet(true); }
    });
  }
})();
</script>
