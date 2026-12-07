/* ===== Simple charts (no library): doughnut and horizontal bars. Markup: <div data-chart='{"type":"doughnut","labels":[],"values":[]}'> ===== */
(function () {
  'use strict';

  var COLORS = ['#2fa4e7', '#ffc107', '#198754', '#dc3545', '#6f42c1', '#20c997', '#fd7e14', '#6c757d'];
  var NS = 'http://www.w3.org/2000/svg';

  function el(tag, attrs, text) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) { e.setAttribute(k, attrs[k]); });
    if (text != null) e.textContent = text;
    return e;
  }

  function doughnut(host, cfg, total) {
    var svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('viewBox', '0 0 36 36'); svg.setAttribute('class', 'chart-doughnut'); svg.setAttribute('aria-hidden', 'true');
    var offset = 0;
    cfg.values.forEach(function (v, i) {
      if (!v) return;
      var pct = v / total * 100, c = document.createElementNS(NS, 'circle');
      c.setAttribute('cx', '18'); c.setAttribute('cy', '18'); c.setAttribute('r', '15.9155'); c.setAttribute('fill', 'none');
      c.setAttribute('stroke', COLORS[i % COLORS.length]); c.setAttribute('stroke-width', '6');
      c.setAttribute('stroke-dasharray', pct + ' ' + (100 - pct)); c.setAttribute('stroke-dashoffset', String(25 - offset));
      svg.appendChild(c); offset += pct;
    });
    var t = document.createElementNS(NS, 'text');
    t.setAttribute('x', '18'); t.setAttribute('y', '19.5'); t.setAttribute('text-anchor', 'middle'); t.setAttribute('class', 'chart-total'); t.textContent = total;
    svg.appendChild(t);

    var legend = el('ul', { 'class': 'chart-legend list-unstyled m-0' });
    cfg.labels.forEach(function (label, i) {
      var li = el('li');
      li.appendChild(el('span', { 'class': 'chart-dot', style: 'background:' + COLORS[i % COLORS.length] }));
      li.appendChild(document.createTextNode(' ' + label + ': '));
      li.appendChild(el('strong', {}, cfg.values[i]));
      legend.appendChild(li);
    });

    var wrap = el('div', { 'class': 'chart-wrap' });
    wrap.appendChild(svg); wrap.appendChild(legend);
    host.appendChild(wrap);
  }

  function bars(host, cfg) {
    var max = Math.max.apply(null, cfg.values.concat([1]));
    var list = el('div', { 'class': 'chart-bars' });
    cfg.labels.forEach(function (label, i) {
      var row = el('div', { 'class': 'chart-bar-row' });
      row.appendChild(el('span', { 'class': 'chart-bar-label' }, label));
      var track = el('span', { 'class': 'chart-bar-track' });
      track.appendChild(el('span', { 'class': 'chart-bar-fill', style: 'width:' + (cfg.values[i] / max * 100) + '%;background:' + COLORS[0] }));
      row.appendChild(track);
      row.appendChild(el('strong', { 'class': 'chart-bar-value' }, cfg.values[i]));
      list.appendChild(row);
    });
    host.appendChild(list);
  }

  document.querySelectorAll('[data-chart]').forEach(function (host) {
    var cfg = JSON.parse(host.getAttribute('data-chart'));
    var total = cfg.values.reduce(function (a, b) { return a + b; }, 0);
    if (!cfg.labels.length || (cfg.type === 'doughnut' && !total)) {
      host.appendChild(el('div', { 'class': 'text-muted text-center py-4' }, 'لا توجد بيانات'));
      return;
    }
    if (cfg.type === 'bar') bars(host, cfg); else doughnut(host, cfg, total);
  });
})();
