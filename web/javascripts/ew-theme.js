/**
 * EliteWave360 colour modes. Loaded on every page by include/css_js.php.
 * The saved mode is applied before paint by include/ew_theme_boot.php; this file handles changes.
 *
 * Any element with data-ew-set-theme="<mode>" switches mode on click (e.g. the cards on
 * profile_settings.php). Elements with data-ew-theme-current show the current mode's name.
 * Fires document event "ew:theme" ({ mode, dark }). Charts pick up new colours on the next page load.
 */
(function () {
  'use strict';
  var KEY = 'ew-theme';
  var NAMES = {
    'light': 'Elite Light', 'navy-night': 'Navy Night', 'graphite': 'Graphite', 'midnight': 'Midnight',
    'dusk': 'Dusk', 'contrast': 'High Contrast', 'system': 'System'
  };
  var root = document.documentElement;
  var info = window.EW_THEME || { mode: 'light', ready: false, dark: false };
  if (!info.ready) {
    return;
  }
  var mql = null;
  try { mql = window.matchMedia('(prefers-color-scheme: dark)'); } catch (e) {}

  function isDarkFor(mode) {
    return mode !== 'light' && (mode !== 'system' || !!(mql && mql.matches));
  }

  function sync() {
    var opts = document.querySelectorAll('[data-ew-set-theme]');
    for (var i = 0; i < opts.length; i++) {
      var on = opts[i].getAttribute('data-ew-set-theme') === info.mode;
      opts[i].setAttribute('aria-checked', on ? 'true' : 'false');
      if (opts[i].getAttribute('role') === 'radio') { opts[i].tabIndex = on ? 0 : -1; }
    }
    var labels = document.querySelectorAll('[data-ew-theme-current]');
    for (var j = 0; j < labels.length; j++) {
      labels[j].textContent = NAMES[info.mode] || info.mode;
    }
  }

  function apply(mode, save) {
    if (!NAMES[mode]) { return; }
    info.mode = mode;
    info.dark = isDarkFor(mode);
    root.setAttribute('data-ew-theme', mode);
    root.classList.toggle('dark-theme', info.dark);
    var logoLight = document.querySelector('.ew-header-logo--light');
    var logoDark = document.querySelector('.ew-header-logo--dark');
    if (logoLight && logoDark) {
      logoLight.style.display = info.dark ? 'none' : '';
      logoDark.style.display = info.dark ? 'block' : 'none';
    }
    if (info.inlineSheet) { info.inlineSheet(info.dark); }
    if (info.chartDefaults) { info.chartDefaults(info.dark, mode); }
    if (save) {
      try { localStorage.setItem(KEY, mode); } catch (e) {}
    }
    sync();
    var ev;
    try {
      ev = new CustomEvent('ew:theme', { detail: { mode: mode, dark: info.dark } });
    } catch (e) {
      ev = document.createEvent('CustomEvent');
      ev.initCustomEvent('ew:theme', false, false, { mode: mode, dark: info.dark });
    }
    document.dispatchEvent(ev);
  }

  document.addEventListener('click', function (e) {
    var opt = e.target.closest ? e.target.closest('[data-ew-set-theme]') : null;
    if (!opt) { return; }
    e.preventDefault();
    apply(opt.getAttribute('data-ew-set-theme'), true);
    var live = document.getElementById('ewThemeLive');
    if (live) { live.textContent = (NAMES[info.mode] || info.mode) + ' is on. Saved on this browser. Printing and PDFs always use Elite Light.'; }
  });

  // Arrow keys move between mode cards (radio group behaviour).
  document.addEventListener('keydown', function (e) {
    var cur = e.target.closest ? e.target.closest('[data-ew-set-theme][role="radio"]') : null;
    if (!cur) { return; }
    var keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
    if (!keys[e.key]) { return; }
    e.preventDefault();
    var all = Array.prototype.slice.call(document.querySelectorAll('[data-ew-set-theme][role="radio"]'));
    var next = all[(all.indexOf(cur) + keys[e.key] + all.length) % all.length];
    next.focus();
    apply(next.getAttribute('data-ew-set-theme'), true);
  });

  // "System" follows the computer live.
  if (mql) {
    var onOs = function () { if (info.mode === 'system') { apply('system', false); } };
    if (mql.addEventListener) { mql.addEventListener('change', onOs); } else if (mql.addListener) { mql.addListener(onOs); }
  }

  // Another tab changed the mode.
  window.addEventListener('storage', function (e) {
    if (e.key === KEY && e.newValue && e.newValue !== info.mode && NAMES[e.newValue]) { apply(e.newValue, false); }
  });

  sync();
})();
