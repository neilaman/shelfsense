<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$type = ($_GET['type'] ?? 'report') === 'request' ? 'request' : 'report';
$tbl = $type === 'report' ? 'SS_damage_reports' : 'SS_book_requests';
$ownerCol = $type === 'report' ? 'reporter_id' : 'requester_id';
$statuses = $type === 'report' ? REPORT_STATUS : REQUEST_STATUS;
$st = $_GET['status'] ?? ''; $s = trim($_GET['q'] ?? ''); $mine = isset($_GET['mine']);
$w = ['1=1']; $a = [];
if (!is_staff() || $mine) {
    if ($type === 'report') { $w[] = "(t.reporter_id=? OR (t.responsible_id=? AND t.charge_status IN ('pending','paid','waived')))"; array_push($a, user()['id'], user()['id']); }
    else { $w[] = "t.$ownerCol=?"; $a[] = user()['id']; }
}
if (in_array($st, $statuses)) { $w[] = 't.status=?'; $a[] = $st; }
if ($st === 'unassigned') { $w[] = 't.assigned_to IS NULL AND t.status NOT IN ("' . implode('","', DONE_STATUS) . '")'; }
if ($s !== '') {
    $w[] = $type === 'report' ? '(t.ticket_no LIKE ? OR b.title LIKE ?)' : '(t.ticket_no LIKE ? OR t.title LIKE ?)';
    array_push($a, "%$s%", "%$s%");
}
if ($type === 'report') {
    $sql = "SELECT t.id, t.ticket_no, t.status, t.created_at, t.severity, t.charge_amount, t.charge_status, b.title AS item, CONCAT(u.first_name,' ',u.last_name) AS owner, CONCAT(sa.first_name,' ',sa.last_name) AS assignee
            FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id JOIN SS_users u ON u.id=t.reporter_id LEFT JOIN SS_users sa ON sa.id=t.assigned_to";
} else {
    $sql = "SELECT t.id, t.ticket_no, t.status, t.created_at, t.priority AS severity, t.estimated_price, t.title AS item, CONCAT(u.first_name,' ',u.last_name) AS owner, CONCAT(sa.first_name,' ',sa.last_name) AS assignee
            FROM SS_book_requests t JOIN SS_users u ON u.id=t.requester_id LEFT JOIN SS_users sa ON sa.id=t.assigned_to";
}
$rows = q("$sql WHERE " . implode(' AND ', $w) . ' ORDER BY t.created_at DESC LIMIT 200', $a)->fetchAll();
$title = is_staff() ? ($type === 'report' ? 'Damage Reports' : 'Book Requests') : 'My Tickets';
require __DIR__ . '/includes/header.php';
?>
<h1><?= e($title) ?></h1>
<p>
  <a href="<?= url('tickets.php?type=report') ?>">Damage reports</a> |
  <a href="<?= url('tickets.php?type=request') ?>">Book requests</a> |
  <a href="<?= url($type === 'report' ? 'report-new.php' : 'request-new.php') ?>">+ New <?= $type ?></a>
</p>
<form method="get">
  <input type="hidden" name="type" value="<?= $type ?>">
  <label for="q">Search</label> <input id="q" name="q" value="<?= e($s) ?>" placeholder="Ticket no. or title">
  <label for="status">Status</label>
  <select id="status" name="status"><option value="">All</option>
    <?php if (is_staff()): ?><option value="unassigned" <?= $st === 'unassigned' ? 'selected' : '' ?>>Unassigned (open)</option><?php endif; ?>
    <?php foreach ($statuses as $x): ?><option value="<?= $x ?>" <?= $st === $x ? 'selected' : '' ?>><?= e(label($x)) ?></option><?php endforeach; ?></select>
  <?php if (is_staff()): ?><label><input type="checkbox" name="mine" <?= $mine ? 'checked' : '' ?>> Only mine</label><?php endif; ?>
  <button type="submit">Filter</button>
</form>
<table>
  <thead><tr><th>Ticket</th><th>Book</th><?php if (is_staff()): ?><th>From</th><th>Assigned to</th><?php endif; ?><th><?= $type === 'report' ? 'Severity' : 'Priority' ?></th><th>Status</th><?php if ($type === 'report'): ?><th>Charge</th><?php else: ?><th>Est. price</th><?php endif; ?><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= url("ticket.php?type=$type&id={$r['id']}") ?>"><?= e($r['ticket_no']) ?></a></td>
      <td><?= e($r['item']) ?></td>
      <?php if (is_staff()): ?><td><?= e($r['owner']) ?></td><td><?= e($r['assignee'] ?: 'Unassigned') ?></td><?php endif; ?>
      <td><?= e($r['severity'] ? label($r['severity']) : 'Not rated yet') ?></td><td><?= e(label($r['status'])) ?></td><?php if ($type === 'report'): ?><td><?= e(charge_text($r['charge_amount'], $r['charge_status'], is_staff())) ?></td><?php else: ?><td><?= $r['estimated_price'] !== null ? e(money($r['estimated_price'])) : '-' ?></td><?php endif; ?><td><?= e(substr($r['created_at'], 0, 10)) ?></td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8">Nothing here yet.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
