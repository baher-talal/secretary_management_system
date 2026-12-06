/* ===== Calendar (no library): month grid + list view. Events come from data-events-url as JSON [{title,start,end,url}] ===== */
(function () {
  'use strict';

  var host = document.getElementById('calendar');
  if (!host) return;

  var DAYS = ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة']; // week starts on Saturday
  var MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  var url = host.getAttribute('data-events-url');
  var view = window.innerWidth < 768 ? 'list' : 'month';
  var cursor = new Date(); cursor.setDate(1); cursor.setHours(0, 0, 0, 0);
  var events = [];

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function hm(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function mk(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function dayIndex(d) { return (d.getDay() + 1) % 7; } // Saturday = 0

  function range() {
    var first = new Date(cursor), start = new Date(first);
    start.setDate(1 - dayIndex(first));
    var last = new Date(first.getFullYear(), first.getMonth() + 1, 0), end = new Date(last);
    end.setDate(last.getDate() + (6 - dayIndex(last)));
    return [start, end];
  }

  function load() {
    var r = range(), end = new Date(r[1]); end.setDate(end.getDate() + 1);
    fetch(url + '?start=' + ymd(r[0]) + '&end=' + ymd(end), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (res) { return res.ok ? res.json() : []; })
      .then(function (data) {
        events = data.map(function (e) { return { title: e.title, url: e.url, start: new Date(e.start), end: new Date(e.end) }; })
          .sort(function (a, b) { return a.start - b.start; });
        render();
      });
  }

  function eventLink(e, withDate) {
    var a = mk('a', 'cal-event', hm(e.start) + ' ' + e.title);
    a.href = e.url; a.title = e.title + ' (' + hm(e.start) + ' - ' + hm(e.end) + ')';
    return a;
  }

  function toolbar() {
    var bar = mk('div', 'cal-toolbar');
    var nav = mk('div', 'btn-group');
    [['prev', 'bi-chevron-right', 'الشهر السابق'], ['next', 'bi-chevron-left', 'الشهر التالي']].forEach(function (b) {
      var btn = mk('button', 'btn btn-outline-secondary btn-sm'); btn.type = 'button'; btn.setAttribute('aria-label', b[2]);
      btn.innerHTML = '<i class="bi ' + b[1] + '" aria-hidden="true"></i>';
      btn.addEventListener('click', function () { cursor.setMonth(cursor.getMonth() + (b[0] === 'next' ? 1 : -1)); load(); });
      nav.appendChild(btn);
    });
    var today = mk('button', 'btn btn-outline-secondary btn-sm', 'اليوم'); today.type = 'button';
    today.addEventListener('click', function () { cursor = new Date(); cursor.setDate(1); cursor.setHours(0, 0, 0, 0); load(); });

    var title = mk('strong', 'cal-title', MONTHS[cursor.getMonth()] + ' ' + cursor.getFullYear());
    var views = mk('div', 'btn-group');
    [['month', 'شهر'], ['list', 'قائمة']].forEach(function (v) {
      var btn = mk('button', 'btn btn-sm ' + (view === v[0] ? 'btn-primary' : 'btn-outline-secondary'), v[1]); btn.type = 'button';
      btn.addEventListener('click', function () { view = v[0]; render(); });
      views.appendChild(btn);
    });

    bar.appendChild(nav); bar.appendChild(today); bar.appendChild(title); bar.appendChild(mk('span', 'flex-grow-1')); bar.appendChild(views);
    return bar;
  }

  function monthView() {
    var grid = mk('div', 'cal-grid');
    DAYS.forEach(function (d) { grid.appendChild(mk('div', 'cal-head', d)); });

    var r = range(), todayKey = ymd(new Date()), byDay = {};
    events.forEach(function (e) { (byDay[ymd(e.start)] = byDay[ymd(e.start)] || []).push(e); });

    for (var d = new Date(r[0]); d <= r[1]; d.setDate(d.getDate() + 1)) {
      var key = ymd(d), cell = mk('div', 'cal-cell' + (d.getMonth() !== cursor.getMonth() ? ' is-other' : '') + (key === todayKey ? ' is-today' : ''));
      cell.appendChild(mk('div', 'cal-num', d.getDate()));
      var list = byDay[key] || [];
      list.slice(0, 3).forEach(function (e) { cell.appendChild(eventLink(e)); });
      if (list.length > 3) {
        var more = mk('button', 'btn btn-link btn-sm p-0', '+' + (list.length - 3) + ' أخرى'); more.type = 'button';
        (function (rest, btn) { btn.addEventListener('click', function () { rest.forEach(function (e) { cell.insertBefore(eventLink(e), btn); }); btn.remove(); }); })(list.slice(3), more);
        cell.appendChild(more);
      }
      grid.appendChild(cell);
    }
    return grid;
  }

  function listView() {
    var wrap = mk('div', 'cal-list'), inMonth = events.filter(function (e) { return e.start.getMonth() === cursor.getMonth(); });
    if (!inMonth.length) { wrap.appendChild(mk('div', 'text-muted text-center py-4', 'لا توجد مواعيد في هذا الشهر')); return wrap; }

    var current = '';
    inMonth.forEach(function (e) {
      var key = ymd(e.start);
      if (key !== current) {
        current = key;
        wrap.appendChild(mk('div', 'cal-list-day' + (key === ymd(new Date()) ? ' is-today' : ''), DAYS[dayIndex(e.start)] + ' ' + e.start.getDate() + ' ' + MONTHS[e.start.getMonth()]));
      }
      var a = mk('a', 'cal-list-item'); a.href = e.url;
      a.appendChild(mk('span', 'cal-list-time', hm(e.start) + ' - ' + hm(e.end)));
      a.appendChild(mk('span', '', e.title));
      wrap.appendChild(a);
    });
    return wrap;
  }

  function render() {
    host.innerHTML = '';
    host.appendChild(toolbar());
    host.appendChild(view === 'month' ? monthView() : listView());
  }

  window.addEventListener('resize', function () { /* keep the user's choice */ });
  load();
})();
