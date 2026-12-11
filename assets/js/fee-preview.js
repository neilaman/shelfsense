/* Live "Total to be charged" on the librarian's review form. The server does the math (staff/fee-preview.php). */
(function () {
  'use strict';
  var box = document.querySelector('[data-fee-preview]');
  if (!box) return;
  var id = box.getAttribute('data-fee-preview');
  var base = (document.querySelector('meta[name="base-url"]') || {}).content || '';
  var typeEl = document.getElementById('damage_type_id'), sevEl = document.getElementById('severity'), sidEl = document.getElementById('responsible_sid');
  var panel = document.getElementById('fee-total-box'), out = document.getElementById('fee-total-amount');
  var working = document.getElementById('fee-total-working'), note = document.getElementById('fee-total-note');
  if (!typeEl || !sevEl || !sidEl || !panel) return;
  var timer = null, seq = 0;

  function update() {
    var mine = ++seq;
    panel.classList.add('is-loading');
    var qs = new URLSearchParams({ id: id, damage_type_id: typeEl.value, severity: sevEl.value, sid: sidEl.value.trim() });
    fetch(base + '/staff/fee-preview.php?' + qs.toString(), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) {
        if (mine !== seq) return;
        out.textContent = d.ready ? d.total : 'Rate the severity';
        working.textContent = d.formula;
        note.textContent = d.note || '';
        panel.classList.toggle('is-ready', !!d.ready);
        panel.classList.remove('is-loading');
      })
      .catch(function () {
        if (mine !== seq) return;
        note.textContent = 'Could not refresh the total. It is still recalculated when you save.';
        panel.classList.remove('is-loading');
      });
  }
  function soon() { clearTimeout(timer); timer = setTimeout(update, 200); }

  typeEl.addEventListener('change', update);
  sevEl.addEventListener('change', update);
  sidEl.addEventListener('input', soon);
  sidEl.addEventListener('change', update);
  update(); // sync with the pre-filled account ID right away
})();
