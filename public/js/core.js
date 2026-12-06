/* ===== Core: shared helpers, mobile menu, dark mode, form helpers ===== */
(function () {
  'use strict';

  var Sec = window.Sec = window.Sec || {};
  Sec.$ = function (id) { return document.getElementById(id); };
  Sec.csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; };
  Sec.esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };
  Sec.json = function (url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = Object.assign({ 'Accept': 'application/json' }, options.headers || {});
    if (options.method && options.method !== 'GET') options.headers['X-CSRF-TOKEN'] = Sec.csrf();
    return fetch(url, options);
  };

  var $ = Sec.$;

  /* ---------- Mobile sidebar ---------- */
  var side = $('side'), backdrop = $('sideBackdrop'), toggle = $('menuToggle');

  function setMenu(open) {
    if (!side || !backdrop) return;
    side.classList.toggle('open', open);
    backdrop.classList.toggle('show', open);
    document.body.classList.toggle('overflow-hidden', open);
    if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (toggle) toggle.addEventListener('click', function () { setMenu(!side.classList.contains('open')); });
  if (backdrop) backdrop.addEventListener('click', function () { setMenu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  window.addEventListener('resize', function () { if (window.innerWidth >= 992) setMenu(false); });

  /* ---------- Dark mode ---------- */
  var themeBtn = $('themeToggle');
  function syncThemeIcon() {
    if (!themeBtn) return;
    var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    themeBtn.innerHTML = '<i class="bi ' + (dark ? 'bi-sun' : 'bi-moon-stars') + '" aria-hidden="true"></i>';
  }
  if (themeBtn) {
    syncThemeIcon();
    themeBtn.addEventListener('click', function () {
      var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-bs-theme', next);
      try { localStorage.setItem('theme', next); } catch (e) {}
      syncThemeIcon();
    });
  }

  /* ---------- Forms ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }

    // long operations (backup, import): disable the button so it is not clicked twice
    var busy = form.getAttribute('data-busy');
    if (busy) {
      var btn = form.querySelector('button:not([type="button"])');
      if (btn) { btn.disabled = true; btn.textContent = busy; }
    }
  });

  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  document.querySelectorAll('[data-autohide]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 400);
    }, 4000);
  });

  if (document.querySelector('[data-autoprint]')) setTimeout(function () { window.print(); }, 400);
})();
