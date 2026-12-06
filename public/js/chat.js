/* ===== Department chat page ===== */
(function () {
  'use strict';

  var Sec = window.Sec, $ = Sec.$, chatEl = $('chat');
  if (!chatEl) return;

  var box = $('chatMessages'), form = $('chatForm'), bodyInput = $('chatBody');
  var peer = parseInt(chatEl.dataset.peer || '0', 10) || 0;
  var lastMsgId = 0, shown = {}, lastDate = '', firstLoad = true;
  var canSend = chatEl.dataset.canSend === '1';

  function fmtDate(d) { return d === new Date().toISOString().slice(0, 10) ? 'اليوم' : d; }

  function addMessage(m) {
    if (shown[m.id]) return;
    shown[m.id] = true;
    if (m.date !== lastDate) {
      var sep = document.createElement('div');
      sep.className = 'chat-date'; sep.textContent = fmtDate(m.date);
      box.appendChild(sep); lastDate = m.date;
    }
    var row = document.createElement('div');
    row.className = 'chat-msg ' + (m.mine ? 'mine' : 'other'); row.dataset.id = m.id;
    var bubble = document.createElement('div'); bubble.className = 'chat-bubble';
    if (!m.mine && peer === 0) {
      var who = document.createElement('div'); who.className = 'chat-sender'; who.textContent = m.sender || ''; bubble.appendChild(who);
    }
    var text = document.createElement('div'); text.className = 'chat-text'; text.textContent = m.body; bubble.appendChild(text);
    var meta = document.createElement('div'); meta.className = 'chat-meta'; meta.textContent = m.time;
    if (m.can_delete) {
      var del = document.createElement('button');
      del.type = 'button'; del.className = 'chat-del'; del.setAttribute('aria-label', 'حذف الرسالة'); del.innerHTML = '<i class="bi bi-trash" aria-hidden="true"></i>';
      del.addEventListener('click', function () {
        if (!window.confirm('حذف هذه الرسالة؟')) return;
        Sec.json(chatEl.dataset.deleteUrl + '/' + m.id, { method: 'DELETE' }).then(function (r) { if (r.ok) row.remove(); });
      });
      meta.appendChild(del);
    }
    bubble.appendChild(meta); row.appendChild(bubble); box.appendChild(row);
    if (m.id > lastMsgId) lastMsgId = m.id;
  }

  function applyUnread(u) {
    document.querySelectorAll('.chat-conv').forEach(function (btn) {
      var p = parseInt(btn.dataset.peer, 10);
      var n = p === 0 ? u.group : (u.peers[p] || 0);
      if (p === peer) n = 0; // the open conversation is being read
      var badge = btn.querySelector('.chat-unread');
      badge.textContent = n; badge.hidden = !n;
    });
    var others = u.total - (peer === 0 ? u.group : (u.peers[peer] || 0));
    Sec.updateChatBadge(Math.max(others, 0));
  }

  function load() {
    var url = chatEl.dataset.pollUrl + '?peer=' + peer + '&after=' + lastMsgId + '&department=' + chatEl.dataset.department;
    Sec.json(url)
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        var incoming = false;
        d.messages.forEach(function (m) { if (!shown[m.id] && !m.mine) incoming = true; addMessage(m); });
        if (d.messages.length && (atBottom || firstLoad)) box.scrollTop = box.scrollHeight;
        if (incoming && !firstLoad && document.body.dataset.sound === '1') Sec.beep();
        firstLoad = false;
        applyUnread(d.unread);
      });
  }

  function selectPeer(p, title) {
    peer = p; lastMsgId = 0; shown = {}; lastDate = ''; firstLoad = true; box.innerHTML = '';
    $('chatTitle').textContent = title;
    document.querySelectorAll('.chat-conv').forEach(function (b) { b.classList.toggle('active', parseInt(b.dataset.peer, 10) === p); });
    chatEl.classList.add('open-conv');
    history.replaceState(null, '', p ? '?peer=' + p : location.pathname + (chatEl.dataset.department ? '?department=' + chatEl.dataset.department : ''));
    load();
  }

  document.querySelectorAll('.chat-conv').forEach(function (btn) {
    btn.addEventListener('click', function () { selectPeer(parseInt(btn.dataset.peer, 10), btn.dataset.title); });
  });
  var back = $('chatBack');
  if (back) back.addEventListener('click', function () { chatEl.classList.remove('open-conv'); });

  var search = $('chatSearch');
  if (search) search.addEventListener('input', function () {
    var q = search.value.trim().toLowerCase();
    document.querySelectorAll('.chat-conv[data-search]').forEach(function (b) { b.hidden = q && b.dataset.search.toLowerCase().indexOf(q) === -1; });
  });

  if (canSend && form) {
    var send = function () {
      var text = bodyInput.value.trim();
      if (!text) return;
      bodyInput.value = ''; bodyInput.style.height = '';
      Sec.json(chatEl.dataset.sendUrl, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ body: text, peer: peer, department: chatEl.dataset.department })
      }).then(function (r) { return r.ok ? r.json() : Promise.reject(); })
        .then(function (m) { addMessage(m); box.scrollTop = box.scrollHeight; })
        .catch(function () { bodyInput.value = text; window.alert('تعذر إرسال الرسالة'); });
    };
    form.addEventListener('submit', function (e) { e.preventDefault(); send(); });
    bodyInput.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
    bodyInput.addEventListener('input', function () { bodyInput.style.height = 'auto'; bodyInput.style.height = Math.min(bodyInput.scrollHeight, 120) + 'px'; });
  }

  var conv = document.querySelector('.chat-conv[data-peer="' + peer + '"]');
  selectPeer(peer, conv ? conv.dataset.title : $('chatTitle').textContent);
  if (peer === 0) chatEl.classList.remove('open-conv'); // on phones start with the list
  setInterval(function () { if (!document.hidden) load(); }, 3000);
})();
