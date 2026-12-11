<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$rows = q("SELECT t.id, t.ticket_no, t.severity, t.charge_amount, t.charge_status, t.paid_at, t.created_at, b.title, dt.name AS damage_type
           FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id JOIN SS_damage_types dt ON dt.id=t.damage_type_id
           WHERE t.responsible_id=? AND t.charge_status IN ('pending','paid','waived') ORDER BY t.created_at DESC", [user()['id']])->fetchAll();
$due = 0; $paid = 0;
foreach ($rows as $r) { if ($r['charge_status'] === 'pending') $due += $r['charge_amount']; if ($r['charge_status'] === 'paid') $paid += $r['charge_amount']; }
$title = 'My Charges'; require __DIR__ . '/includes/header.php';
?>
<h1>My Charges</h1>
<p>Charges staff have applied to you for damaged or lost books. Open a ticket to see how the amount was worked out or to discuss it with the library. <a href="<?= url('fees.php') ?>">How fees work</a></p>
<section id="charge-totals" class="fee-box">
  <p class="fee-amount"><?= e(money($due)) ?> <span class="pill pill-pending">Unpaid</span></p>
  <p>Paid so far: <?= e(money($paid)) ?></p>
</section>
<table>
  <thead><tr><th>Ticket</th><th>Book</th><th>Damage</th><th>Severity</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= url('ticket.php?type=report&id=' . $r['id']) ?>"><?= e($r['ticket_no']) ?></a></td>
      <td><?= e($r['title']) ?></td><td><?= e($r['damage_type']) ?></td><td><?= e($r['severity'] ? label($r['severity']) : '-') ?></td>
      <td><?= e(money($r['charge_amount'])) ?></td><td><span class="pill pill-<?= e($r['charge_status']) ?>"><?= e(label($r['charge_status'])) ?></span></td>
      <td><?= e(substr($r['created_at'], 0, 10)) ?></td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7">You have no charges.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
