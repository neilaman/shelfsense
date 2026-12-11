<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
$tabs = ['' => 'All', 'draft' => 'Drafts', 'pending' => 'Unpaid', 'paid' => 'Paid', 'waived' => 'Waived'];
$st = $_GET['status'] ?? '';
if (!isset($tabs[$st])) $st = '';
$s = trim($_GET['q'] ?? '');

// totals across every charge, not just the rows on screen
$sum = q("SELECT charge_status, COUNT(*) AS n, COALESCE(SUM(charge_amount),0) AS total FROM SS_damage_reports WHERE charge_status<>'none' GROUP BY charge_status")->fetchAll(PDO::FETCH_UNIQUE);
$n = fn($k) => (int)($sum[$k]['n'] ?? 0);
$total = fn($k) => (float)($sum[$k]['total'] ?? 0);
$countAll = $n('draft') + $n('pending') + $n('paid') + $n('waived');

$w = ["t.charge_status<>'none'"]; $a = [];
if ($st !== '') { $w[] = 't.charge_status=?'; $a[] = $st; }
if ($s !== '') { $w[] = '(t.ticket_no LIKE ? OR u.school_id LIKE ? OR u.last_name LIKE ? OR u.first_name LIKE ?)'; array_push($a, "%$s%", "%$s%", "%$s%", "%$s%"); }
$rows = q("SELECT t.id, t.ticket_no, t.severity, t.charge_amount, t.charge_status, t.paid_at, t.payment_ref, b.title, dt.name AS damage_type, u.school_id, CONCAT(u.first_name,' ',u.last_name) AS who
           FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id JOIN SS_damage_types dt ON dt.id=t.damage_type_id JOIN SS_users u ON u.id=t.responsible_id
           WHERE " . implode(' AND ', $w) . ' ORDER BY t.updated_at DESC LIMIT 300', $a)->fetchAll();
$tabUrl = fn($k) => url('staff/charges.php' . ($k !== '' || $s !== '' ? '?' . http_build_query(array_filter(['status' => $k, 'q' => $s], fn($v) => $v !== '')) : ''));
$title = 'Charges'; require __DIR__ . '/../includes/header.php';
?>
<section class="charges-head">
  <div>
    <p class="eyebrow">Staff</p>
    <h1>Charges</h1>
    <p class="dash-sub">Every charge comes from the type of damage and its severity. Open a ticket to review, release, waive, or record a payment.</p>
  </div>
</section>

<section class="stat-grid" aria-label="Charge totals">
  <a class="stat-card<?= $n('pending') ? ' is-alert' : '' ?>" href="<?= e($tabUrl('pending')) ?>">
    <span class="stat-label">Unpaid</span><strong class="stat-value"><?= e(money($total('pending'))) ?></strong><span class="stat-note"><?= $n('pending') ?> charge(s) to collect</span>
  </a>
  <a class="stat-card" href="<?= e($tabUrl('paid')) ?>">
    <span class="stat-label">Collected</span><strong class="stat-value"><?= e(money($total('paid'))) ?></strong><span class="stat-note"><?= $n('paid') ?> paid</span>
  </a>
  <a class="stat-card" href="<?= e($tabUrl('draft')) ?>">
    <span class="stat-label">Drafts, not released</span><strong class="stat-value"><?= e(money($total('draft'))) ?></strong><span class="stat-note"><?= $n('draft') ?> waiting for your release</span>
  </a>
  <a class="stat-card" href="<?= e($tabUrl('waived')) ?>">
    <span class="stat-label">Waived</span><strong class="stat-value"><?= e(money($total('waived'))) ?></strong><span class="stat-note"><?= $n('waived') ?> waived</span>
  </a>
</section>

<section class="ledger-card">
  <div class="ledger-bar">
    <nav class="filter-tabs" aria-label="Charge status">
      <?php foreach ($tabs as $k => $label): $cnt = $k === '' ? $countAll : $n($k); ?>
        <a href="<?= e($tabUrl($k)) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="tab-count"><?= $cnt ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form method="get" class="ledger-search" role="search">
      <?php if ($st !== ''): ?><input type="hidden" name="status" value="<?= e($st) ?>"><?php endif; ?>
      <label for="q" class="sr-only">Search charges</label>
      <input id="q" type="search" name="q" value="<?= e($s) ?>" placeholder="Ticket, account ID, or name">
      <button type="submit">Search</button>
    </form>
  </div>

  <?php if ($rows): ?>
  <table class="ledger">
    <thead><tr><th>Ticket</th><th>Charged to</th><th>Damage</th><th class="num">Amount</th><th>Status</th><th><span class="sr-only">Open</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Ticket"><div class="cell"><a class="ledger-main" href="<?= url('ticket.php?type=report&id=' . $r['id']) ?>"><?= e($r['ticket_no']) ?></a><span class="ledger-sub"><?= e($r['title']) ?></span></div></td>
        <td data-label="Charged to"><div class="cell"><span class="ledger-main"><?= e($r['who']) ?></span><span class="ledger-sub"><?= e($r['school_id']) ?></span></div></td>
        <td data-label="Damage"><div class="cell"><span class="ledger-main"><?= e($r['damage_type']) ?></span><span class="ledger-sub"><?= e($r['severity'] ? label($r['severity']) : 'Severity not rated') ?></span></div></td>
        <td data-label="Amount" class="num"><strong><?= e(money($r['charge_amount'])) ?></strong></td>
        <td data-label="Status"><div class="cell"><span class="pill pill-<?= e($r['charge_status']) ?>"><?= $r['charge_status'] === 'draft' ? 'Draft' : e(label($r['charge_status'] === 'pending' ? 'unpaid' : $r['charge_status'])) ?></span>
          <?php if ($r['paid_at']): ?><span class="ledger-sub">Paid <?= e(substr($r['paid_at'], 0, 10)) ?><?= $r['payment_ref'] ? ' - ' . e($r['payment_ref']) : '' ?></span><?php endif; ?></div></td>
        <td class="ledger-act"><a class="btn-sm" href="<?= url('ticket.php?type=report&id=' . $r['id']) ?>">Open</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (count($rows) >= 300): ?><p class="dash-sub">Showing the latest 300 charges. Use the search to narrow it down.</p><?php endif; ?>
  <?php else: ?>
  <p class="ledger-empty"><?= $s !== '' || $st !== '' ? 'No charges match this filter.' : 'No charges yet. They appear here after a librarian reviews a damage report and saves a charge.' ?></p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
