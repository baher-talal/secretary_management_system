/* ===== Kanban board: drag & drop (a select box on every card covers touch screens) ===== */
(function () {
  'use strict';

  var Sec = window.Sec, dragged = null;

  function refreshCounts() {
    document.querySelectorAll('.kanban-col').forEach(function (col) {
      var c = col.querySelector('[data-count]');
      if (c) c.textContent = col.querySelectorAll('.kanban-card').length;
    });
  }

  document.querySelectorAll('.kanban-card').forEach(function (card) {
    card.addEventListener('dragstart', function (e) { dragged = card; card.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', card.dataset.id); });
    card.addEventListener('dragend', function () { card.classList.remove('dragging'); });
  });

  document.querySelectorAll('.kanban-col').forEach(function (col) {
    col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', function () { col.classList.remove('drag-over'); });
    col.addEventListener('drop', function (e) {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!dragged) return;
      var card = dragged, status = col.dataset.status;
      col.querySelector('.kanban-body').appendChild(card);
      var sel = card.querySelector('select'); if (sel) sel.value = status;
      refreshCounts();
      Sec.json(card.dataset.moveUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status: status }) })
        .then(function (r) { if (!r.ok) window.location.reload(); })
        .catch(function () { window.location.reload(); });
    });
  });
})();
