/* ShelfSense: accessible disclosure menus in the site header. */
(function () {
  'use strict';
  var toggles = Array.prototype.slice.call(document.querySelectorAll('[data-nav-dropdown-toggle]'));
  if (!toggles.length) return;

  function menuFor(toggle) { return document.getElementById(toggle.getAttribute('aria-controls')); }
  function close(toggle, refocus) {
    var menu = menuFor(toggle);
    if (!menu || menu.hidden) return;
    menu.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    if (refocus) toggle.focus();
  }
  function closeAll(except, refocus) {
    toggles.forEach(function (toggle) {
      if (toggle !== except) close(toggle, refocus && !except);
    });
  }
  function open(toggle, focusLast) {
    var menu = menuFor(toggle);
    if (!menu) return;
    closeAll(toggle, false);
    menu.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    if (focusLast) {
      var items = menu.querySelectorAll('a, button:not([disabled])');
      if (items.length) items[focusLast === 'last' ? items.length - 1 : 0].focus();
    }
  }

  toggles.forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      if (toggle.getAttribute('aria-expanded') === 'true') close(toggle, false);
      else open(toggle, false);
    });
    toggle.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        open(toggle, event.key === 'ArrowUp' ? 'last' : 'first');
      }
    });
  });

  document.addEventListener('click', function (event) {
    if (event.target.closest && event.target.closest('[data-nav-dropdown]')) return;
    closeAll(null, false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var notificationPanel = document.getElementById('notif-panel');
    if (notificationPanel && !notificationPanel.hidden) return;
    var expanded = toggles.find(function (toggle) { return toggle.getAttribute('aria-expanded') === 'true'; });
    if (expanded) {
      closeAll(null, false);
      expanded.focus();
    }
  });
})();

/* Long announcements scroll inside their own card; make that area reachable by keyboard only when it actually scrolls. */
(function () {
  document.querySelectorAll('.announcement-body').forEach(function (el) {
    if (el.scrollHeight > el.clientHeight + 1) { el.tabIndex = 0; el.classList.add('is-scrollable'); }
  });
})();

/* ShelfSense: notification popup (the entry skeleton lives inline in header.php). */
(function () {
  'use strict';
  var toggle = document.getElementById('notif-toggle');
  var panel = document.getElementById('notif-panel');
  if (!toggle || !panel) return;

  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
  var base = meta('base-url'), csrf = meta('csrf-token');
  var list = document.getElementById('notif-list');
  var badge = document.getElementById('notif-badge');
  var readAll = document.getElementById('notif-readall');
  var open = false;

  function api(method, params) {
    var url = base + '/notifications-api.php', opts = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString();
    else { opts.method = 'POST'; opts.headers['X-CSRF-Token'] = csrf; opts.body = new URLSearchParams(params); }
    return fetch(url, opts).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
  }
  function setBadge(n) {
    n = parseInt(n, 10) || 0;
    badge.textContent = n > 99 ? '99+' : String(n);
    badge.hidden = n <= 0;
    var stat = document.querySelector('[data-unread-value]');
    if (stat) stat.textContent = String(n);
    updateAccountBadge(n);
  }
  // The bell sits inside the account menu, so the account icon also shows a red number (unread + unpaid charges).
  function updateAccountBadge(unread) {
    var b = document.getElementById('account-badge');
    if (!b) return;
    var total = (parseInt(unread, 10) || 0) + (parseInt(b.getAttribute('data-charges'), 10) || 0);
    b.textContent = total > 99 ? '99+' : String(total);
    b.hidden = total <= 0;
    var btn = b.parentNode;
    if (btn && btn.getAttribute('data-label')) btn.setAttribute('aria-label', btn.getAttribute('data-label') + (total > 0 ? ', ' + total + ' need attention' : ''));
  }
  function accountToggle() { return document.querySelector('.account-toggle'); }
  function closeAccountMenu() {
    var m = document.getElementById('account-menu'), t = accountToggle();
    if (m && !m.hidden) { m.hidden = true; if (t) t.setAttribute('aria-expanded', 'false'); }
  }
  function ago(s) {
    if (s < 60) return 'Just now';
    if (s < 3600) return Math.floor(s / 60) + ' min ago';
    if (s < 86400) return Math.floor(s / 3600) + ' h ago';
    if (s < 604800) return Math.floor(s / 86400) + ' d ago';
    return Math.floor(s / 604800) + ' wk ago';
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  function render(items) {
    list.textContent = '';
    if (!items.length) { list.appendChild(el('p', 'notif-empty', 'You are all caught up. No notifications yet.')); return; }
    items.forEach(function (n) {
      var row = el('div', 'notif-item' + (n.is_read ? '' : ' is-unread'));
      var head = el('button', 'notif-item-head');
      head.type = 'button'; head.setAttribute('aria-expanded', 'false');
      head.appendChild(el('span', 'notif-dot'));
      var txt = el('span', 'notif-text');
      txt.appendChild(el('span', 'notif-msg', n.message));
      txt.appendChild(el('span', 'notif-time', ago(n.ago)));
      head.appendChild(txt);
      var more = el('div', 'notif-more'); more.hidden = true;
      if (n.ticket_no) {
        var meta1 = el('p', 'notif-meta');
        meta1.appendChild(el('strong', null, n.ticket_no));
        if (n.subject) meta1.appendChild(document.createTextNode(' \u00b7 ' + n.subject));
        more.appendChild(meta1);
        if (n.status_label) more.appendChild(el('span', 'pill ' + n.status_class, n.status_label));
      } else { more.appendChild(el('p', 'notif-meta', n.message)); }
      if (n.url) { var a = el('a', 'notif-open', 'Open ticket and discussion'); a.href = n.url; more.appendChild(a); }
      head.addEventListener('click', function () {
        var show = more.hidden;
        more.hidden = !show; head.setAttribute('aria-expanded', show ? 'true' : 'false'); row.classList.toggle('is-open', show);
        if (show && !n.is_read) {
          n.is_read = true; row.classList.remove('is-unread');
          api('POST', { action: 'read', id: n.id }).then(function (r) { setBadge(r.unread); }).catch(function () {});
        }
      });
      row.appendChild(head); row.appendChild(more); list.appendChild(row);
    });
  }
  function load() {
    api('GET', {}).then(function (r) { setBadge(r.unread); render(r.items); })
      .catch(function () { list.textContent = ''; list.appendChild(el('p', 'notif-empty', 'Could not load notifications. Try again in a moment.')); });
  }
  function place() {
    var anchor = accountToggle() || toggle;
    var r = anchor.getBoundingClientRect(), vw = document.documentElement.clientWidth, w = Math.min(380, vw - 24);
    panel.style.width = w + 'px';
    panel.style.left = Math.min(Math.max(12, r.right - w), vw - w - 12) + 'px';
    panel.style.top = (r.bottom + 10) + 'px';
  }
  function openPanel() {
    closeAccountMenu();
    open = true; panel.hidden = false; place();
    toggle.setAttribute('aria-expanded', 'true'); load(); panel.focus({ preventScroll: true });
  }
  function closePanel(refocus) {
    open = false; panel.hidden = true; toggle.setAttribute('aria-expanded', 'false');
    if (refocus) (accountToggle() || toggle).focus();
  }
  toggle.addEventListener('click', function (e) { e.stopPropagation(); open ? closePanel(false) : openPanel(); });
  document.addEventListener('click', function (e) { if (open && !panel.contains(e.target) && !toggle.contains(e.target) && !(accountToggle() && accountToggle().contains(e.target))) closePanel(false); });
  document.addEventListener('keydown', function (e) { if (open && e.key === 'Escape') closePanel(true); });
  window.addEventListener('resize', function () { if (open) place(); });
  window.addEventListener('scroll', function () { if (open) place(); }, { passive: true });
  readAll.addEventListener('click', function () {
    api('POST', { action: 'read_all' }).then(function (r) {
      setBadge(r.unread);
      list.querySelectorAll('.notif-item.is-unread').forEach(function (i) { i.classList.remove('is-unread'); });
    }).catch(function () {});
  });
  // Dashboard card (or any element) can open the popup.
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-open-notifs]') : null;
    if (t) { e.preventDefault(); e.stopPropagation(); open ? closePanel(false) : openPanel(); }
  });
  // Keep the badge fresh while the tab is open.
  function refresh() { if (!document.hidden) api('GET', { action: 'count' }).then(function (r) { setBadge(r.unread); }).catch(function () {}); }
  setInterval(refresh, 60000);
  document.addEventListener('visibilitychange', refresh);
})();
