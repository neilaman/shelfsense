<?php
require __DIR__ . '/includes/bootstrap.php';
$me = user();
$title = 'Track Ticket';
$t = strtoupper(trim($_GET['ticket'] ?? '')); $found = null; $type = null;
if ($t !== '') {
    $r = q('SELECT id, ticket_no, status, created_at, updated_at, reporter_id AS owner_id, IF(charge_status IN (\'pending\',\'paid\',\'waived\'), responsible_id, NULL) AS responsible_id FROM SS_damage_reports WHERE ticket_no=?', [$t])->fetch(); $type = 'report';
    if (!$r) { $r = q('SELECT id, ticket_no, status, created_at, updated_at, requester_id AS owner_id, NULL AS responsible_id FROM SS_book_requests WHERE ticket_no=?', [$t])->fetch(); $type = 'request'; }
    // only the people on a ticket, and library staff, can look it up
    if ($r && (is_staff() || $r['owner_id'] == $me['id'] || ($r['responsible_id'] && $r['responsible_id'] == $me['id']))) $found = $r;
}
require __DIR__ . '/includes/header.php';
?>
<h1>Track a Ticket</h1>
<p>Enter a ticket number from your reports or requests. You can only look up your own tickets.</p>
<form method="get">
  <label for="ticket">Ticket number</label>
  <input id="ticket" name="ticket" value="<?= e($t) ?>" placeholder="DMG-2026-XXXXXX or REQ-2026-XXXXXX" required>
  <button type="submit">Check status</button>
</form>
<?php if ($t !== ''): if ($found): ?>
  <h2><?= e($found['ticket_no']) ?></h2>
  <p>Type: <?= $type === 'report' ? 'Damage report' : 'Book request' ?></p>
  <p>Status: <strong><?= e(label($found['status'])) ?></strong></p>
  <p>Submitted: <?= e($found['created_at']) ?> | Last updated: <?= e($found['updated_at']) ?></p>
  <p><a href="<?= url('ticket.php?type=' . $type . '&id=' . $found['id']) ?>">Open the ticket and discussion</a></p>
<?php else: ?><p>No ticket with that number was found on your account.</p><?php endif; endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
