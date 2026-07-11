/**
 * ArmorBullet theme — persists light/dark in localStorage across all pages.
 * Key: ab_theme = "dark" | "light"
 */
(function (global) {
  'use strict';

  var STORAGE_KEY = 'ab_theme';

  function safeGet() {
    try {
      return localStorage.getItem(STORAGE_KEY);
    } catch (e) {
      return null;
    }
  }

  function safeSet(value) {
    try {
      localStorage.setItem(STORAGE_KEY, value);
    } catch (e) {
      /* private mode / blocked */
    }
  }

  function resolveTheme() {
    var saved = safeGet();
    if (saved === 'light' || saved === 'dark') {
      return saved;
    }
    // First visit: follow system, default dark for brand
    try {
      if (global.matchMedia && global.matchMedia('(prefers-color-scheme: light)').matches) {
        return 'light';
      }
    } catch (e) {}
    return 'dark';
  }

  function applyTheme(theme, opts) {
    opts = opts || {};
    var dark = theme === 'dark';
    var html = document.documentElement;
    if (dark) {
      html.classList.add('dark');
    } else {
      html.classList.remove('dark');
    }
    safeSet(dark ? 'dark' : 'light');

    // Optional meta theme-color
    var meta = document.querySelector('meta[name="theme-color"]:not([media])');
    if (meta) {
      meta.setAttribute('content', dark ? '#0B0C0A' : '#f5f6f2');
    }

    updateToggleIcons(dark);

    if (opts.notify && typeof global.showToast === 'function') {
      global.showToast(dark ? 'Dark Mode activated.' : 'Light Mode activated.', 'info');
    }

    // Broadcast to other tabs
    try {
      global.dispatchEvent(new CustomEvent('ab-theme-change', { detail: { theme: dark ? 'dark' : 'light' } }));
    } catch (e) {}

    return dark ? 'dark' : 'light';
  }

  function updateToggleIcons(isDark) {
    var sun = document.getElementById('sun-icon');
    var moon = document.getElementById('moon-icon');
    if (sun && moon) {
      sun.classList.toggle('hidden', !isDark);
      moon.classList.toggle('hidden', isDark);
    }
    document.querySelectorAll('.sun-icon-m').forEach(function (el) {
      el.classList.toggle('hidden', !isDark);
    });
    document.querySelectorAll('.moon-icon-m').forEach(function (el) {
      el.classList.toggle('hidden', isDark);
    });
  }

  function initTheme() {
    applyTheme(resolveTheme(), { notify: false });
  }

  function toggleThemeMode() {
    var current = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    var next = current === 'dark' ? 'light' : 'dark';
    applyTheme(next, { notify: true });
  }

  function getTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
  }

  // Sync if user changes theme in another tab
  global.addEventListener('storage', function (e) {
    if (e.key === STORAGE_KEY && (e.newValue === 'dark' || e.newValue === 'light')) {
      applyTheme(e.newValue, { notify: false });
    }
  });

  global.AbTheme = {
    key: STORAGE_KEY,
    resolve: resolveTheme,
    apply: applyTheme,
    init: initTheme,
    toggle: toggleThemeMode,
    get: getTheme,
    updateIcons: updateToggleIcons,
  };

  // Global names used by onclick handlers in markup
  global.initTheme = initTheme;
  global.toggleThemeMode = toggleThemeMode;
  global.updateToggleIcons = updateToggleIcons;

  // Auto-init when DOM ready (icons); class already applied by head boot
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      updateToggleIcons(document.documentElement.classList.contains('dark'));
    });
  } else {
    updateToggleIcons(document.documentElement.classList.contains('dark'));
  }
})(typeof window !== 'undefined' ? window : this);
