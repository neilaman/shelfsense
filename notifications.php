<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$rows = q('SELECT n.*, TIMESTAMPDIFF(SECOND, n.created_at, NOW()) AS ago FROM SS_notifications n WHERE n.user_id=? ORDER BY n.created_at DESC, n.id DESC LIMIT 100', [user()['id']])->fetchAll();
q('UPDATE SS_notifications SET is_read=1 WHERE user_id=?', [user()['id']]); // viewing the full list marks everything read
$title = 'Notifications'; require __DIR__ . '/includes/header.php';
?>
<h1>Notifications</h1>
<p class="dash-sub">Tip: click the bell in the navbar to see the latest ones without leaving the page.</p>
<ul class="notif-page-list">
<?php foreach ($rows as $n): ?>
  <li class="notif-row<?= $n['is_read'] ? '' : ' is-unread' ?>">
    <span class="notif-dot" aria-hidden="true"></span>
    <span class="notif-text">
      <?= $n['entity_type'] ? '<a href="' . e(url("ticket.php?type={$n['entity_type']}&id={$n['entity_id']}#thread")) . '">' . e($n['message']) . '</a>' : e($n['message']) ?>
      <span class="notif-time"><?= e(ago_label($n['ago'])) ?><?= $n['is_read'] ? '' : ' &middot; new' ?></span>
    </span>
  </li>
<?php endforeach; if (!$rows): ?><li class="notif-row"><span class="notif-text">No notifications yet.</span></li><?php endif; ?>
</ul>
<?php require __DIR__ . '/includes/footer.php'; ?>
