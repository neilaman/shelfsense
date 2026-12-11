<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
$rows = q("SELECT l.*, CONCAT(u.first_name,' ',u.last_name) AS who FROM SS_audit_logs l LEFT JOIN SS_users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 300")->fetchAll();
$title = 'Audit Log'; require __DIR__ . '/../includes/header.php';
?>
<h1>Audit Log</h1>
<table>
  <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['who'] ?: 'Guest') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip_address']) ?></td></tr><?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
