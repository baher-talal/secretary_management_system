/* ===== Notifications: bell, toast, sound, chat badge ===== */
(function () {
  'use strict';

  var Sec = window.Sec, $ = Sec.$, body = document.body;
  var audioCtx = null;

  function unlockAudio() {
    try {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (AC && !audioCtx) audioCtx = new AC();
      if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
    } catch (e) {}
  }
  ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.addEventListener(ev, unlockAudio, { passive: true }); });

  /** Two short tones. Browsers allow sound only after the first click/keypress on the page. */
  Sec.beep = function () {
    if (!audioCtx || audioCtx.state !== 'running') return;
    [[880, 0], [660, 0.18]].forEach(function (n) {
      var o = audioCtx.createOscillator(), g = audioCtx.createGain(), t = audioCtx.currentTime + n[1];
      o.type = 'sine'; o.frequency.value = n[0];
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.16);
      o.connect(g); g.connect(audioCtx.destination);
      o.start(t); o.stop(t + 0.18);
    });
  };

  Sec.toast = function (title, text, url) {
    var box = $('toasts');
    if (!box || !window.bootstrap) return;
    var el = document.createElement('div');
    el.className = 'toast'; el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="toast-header"><i class="bi bi-bell-fill ms-2" aria-hidden="true"></i><strong class="me-auto">' + Sec.esc(title) +
      '</strong><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="إغلاق"></button></div>' +
      '<div class="toast-body">' + Sec.esc(text) + (url ? ' <a href="' + Sec.esc(url) + '">فتح</a>' : '') + '</div>';
    box.appendChild(el);
    var t = new bootstrap.Toast(el, { delay: 8000 });
    el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    t.show();
  };

  /** Toast and/or sound according to the user's preferences. */
  Sec.notify = function (title, text, url) {
    if (body.dataset.visual === '1') Sec.toast(title, text, url);
    if (body.dataset.sound === '1') Sec.beep();
  };

  Sec.updateChatBadge = function (n) {
    var b = $('chatBadge');
    if (!b) return;
    b.textContent = n > 99 ? '99+' : n;
    b.hidden = !n;
  };

  var pollUrl = body.dataset.pollUrl, lastId = null, lastChatId = null;

  function renderList(items) {
    var list = $('notifList');
    if (!list) return;
    if (!items.length) { list.innerHTML = '<div class="p-3 text-muted small">لا توجد إشعارات</div>'; return; }
    list.innerHTML = items.map(function (n) {
      return '<a class="list-group-item list-group-item-action' + (n.read ? '' : ' unread') + '" href="' + Sec.esc(n.url) + '">' +
        '<div>' + Sec.esc(n.title) + '</div><div class="small text-muted">' + Sec.esc(n.body) + '</div><div class="small text-muted">' + Sec.esc(n.time) + '</div></a>';
    }).join('');
  }

  function poll() {
    if (!pollUrl || document.hidden) return;
    Sec.json(pollUrl)
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var badge = $('bellCount');
        if (badge) { badge.textContent = d.unread; badge.hidden = !d.unread; }
        renderList(d.items);

        if (!$('chat')) { // the chat page keeps its own counters
          Sec.updateChatBadge(d.chat_unread);
          if (d.chat_latest) {
            if (lastChatId !== null && d.chat_latest.id > lastChatId) {
              Sec.notify(d.chat_latest.from || 'رسالة جديدة', d.chat_latest.body, '/chat' + (d.chat_latest.peer ? '?peer=' + d.chat_latest.peer : ''));
            }
            lastChatId = d.chat_latest.id;
          } else if (lastChatId === null) { lastChatId = 0; }
        }

        if (lastId !== null && d.latest_id > lastId) {
          d.items.filter(function (n) { return n.id > lastId && !n.read; }).reverse()
            .forEach(function (n) { Sec.notify(n.title, n.body, n.url); });
        }
        lastId = d.latest_id;
      })
      .catch(function () {});
  }

  if (pollUrl) {
    poll();
    setInterval(poll, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
  }

  var readAll = $('readAll');
  if (readAll) readAll.addEventListener('click', function () {
    Sec.json(body.dataset.readAllUrl, { method: 'POST' }).then(poll);
  });

  var testBtn = $('testNotify');
  if (testBtn) testBtn.addEventListener('click', function () {
    unlockAudio();
    Sec.toast('تجربة الإشعار', 'هكذا سيظهر التنبيه المرئي.');
    Sec.beep();
  });
})();
