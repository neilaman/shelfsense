<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$title = 'Dashboard';
$me = user(); $staff = is_staff(); $uid = $me['id'];
$cnt = nav_counts();

$byStatus = function ($tbl, $col) use ($staff, $uid) {
    $sql = "SELECT status, COUNT(*) n FROM $tbl" . ($staff ? '' : " WHERE $col=?") . ' GROUP BY status';
    return q($sql, $staff ? [] : [$uid])->fetchAll(PDO::FETCH_KEY_PAIR);
};
$rc = $byStatus('SS_damage_reports', 'reporter_id'); $qc = $byStatus('SS_book_requests', 'requester_id');
$doneR = ['repaired', 'replaced', 'rejected', 'closed']; $doneQ = ['available', 'rejected', 'cancelled'];
$openR = 0; foreach ($rc as $s => $n) if (!in_array($s, $doneR)) $openR += $n;
$openQ = 0; foreach ($qc as $s => $n) if (!in_array($s, $doneQ)) $openQ += $n;

$recentR = q('SELECT t.id, t.ticket_no, t.status, t.created_at, b.title FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id' . ($staff ? '' : ' WHERE t.reporter_id=?') . ' ORDER BY t.created_at DESC LIMIT 5', $staff ? [] : [$uid])->fetchAll();
$recentQ = q('SELECT id, ticket_no, status, created_at, title FROM SS_book_requests' . ($staff ? '' : ' WHERE requester_id=?') . ' ORDER BY created_at DESC LIMIT 5', $staff ? [] : [$uid])->fetchAll();

// charges: staff see the latest across everyone, members see the ones charged to them
$chargeSql = "SELECT t.id, t.ticket_no, t.charge_amount, t.charge_status, t.created_at, b.title FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id WHERE " . ($staff ? "t.charge_status<>'none'" : "t.charge_status IN ('pending','paid','waived') AND t.responsible_id=?") . ' ORDER BY t.updated_at DESC LIMIT 5';
$charges = q($chargeSql, $staff ? [] : [$uid])->fetchAll();
$due = $staff
    ? q("SELECT COUNT(*) n, COALESCE(SUM(charge_amount),0) total FROM SS_damage_reports WHERE charge_status='pending'")->fetch()
    : q("SELECT COUNT(*) n, COALESCE(SUM(charge_amount),0) total FROM SS_damage_reports WHERE charge_status='pending' AND responsible_id=?", [$uid])->fetch();
$mine = $staff ? q("SELECT (SELECT COUNT(*) FROM SS_damage_reports WHERE assigned_to=? AND status NOT IN ('repaired','replaced','rejected','closed')) + (SELECT COUNT(*) FROM SS_book_requests WHERE assigned_to=? AND status NOT IN ('available','rejected','cancelled'))", [$uid, $uid])->fetchColumn() : 0;

// stat cards: [label, value, note, href, alert?, extra attrs]
if ($staff) {
    $cards = [
        ['Unassigned damage reports', $cnt['rep'], 'waiting for an owner', url('tickets.php?type=report&status=unassigned'), $cnt['rep'] > 0, ''],
        ['Unassigned book requests', $cnt['req'], 'waiting for an owner', url('tickets.php?type=request&status=unassigned'), $cnt['req'] > 0, ''],
        ['Assigned to me', (int)$mine, 'open tickets', url('tickets.php?type=report&mine=1'), false, ''],
        ['Pending charges', money($due['total']), $due['n'] . ' to collect', url('staff/charges.php?status=pending'), false, ''],
        ['New messages', $cnt['msgs'], 'from the contact form', url('staff/messages.php'), $cnt['msgs'] > 0, ''],
    ];
} else {
    $cards = [
        ['Open damage reports', $openR, 'of ' . array_sum($rc) . ' total', url('tickets.php?type=report'), false, ''],
        ['Open book requests', $openQ, 'of ' . array_sum($qc) . ' total', url('tickets.php?type=request'), false, ''],
        ['Unpaid charges', money($due['total']), $due['n'] ? $due['n'] . ' charge(s) to pay' : 'Nothing due', url('charges.php'), $due['n'] > 0, ''],
        ['Unread notifications', $cnt['unread'], 'click to open', url('notifications.php'), $cnt['unread'] > 0, ' data-open-notifs data-unread-value-card'],
    ];
}
$bars = function ($statuses, $counts, $type) {
    $max = max(1, max($counts ?: [0]));
    $o = '';
    foreach ($statuses as $s) {
        $n = (int)($counts[$s] ?? 0);
        $o .= '<a class="bar-row' . ($n ? '' : ' is-zero') . '" href="' . e(url("tickets.php?type=$type&status=$s")) . '"><span class="bar-label">' . e(label($s)) . '</span>'
            . '<span class="bar-track"><span class="bar-fill ' . status_class($s) . '" style="width:' . round($n / $max * 100) . '%"></span></span><span class="bar-count">' . $n . '</span></a>';
    }
    return $o;
};
require __DIR__ . '/includes/header.php';
?>
<section id="dash-hero" class="dash-hero">
  <div>
    <p class="eyebrow">Dashboard</p>
    <h1>Welcome back, <?= e($me['first_name']) ?></h1>
    <p><span class="pill pill-role"><?= e(label($me['role'])) ?></span> <?= $staff ? 'Here is what needs your attention today.' : 'Here is where your tickets and charges stand.' ?></p>
  </div>
  <div class="dash-actions">
    <?php if ($staff): ?>
      <a class="btn" href="<?= url('tickets.php?type=report&status=unassigned') ?>">Open the queue</a>
      <a class="btn btn-ghost" href="<?= url('staff/books.php') ?>">Manage books</a>
    <?php else: ?>
      <a class="btn" href="<?= url('report-new.php') ?>">Report a damaged book</a>
      <a class="btn btn-ghost" href="<?= url('request-new.php') ?>">Request a book</a>
    <?php endif; ?>
  </div>
</section>

<section class="stat-grid" aria-label="Summary">
<?php foreach ($cards as [$lab, $val, $note, $href, $alert, $attr]): ?>
  <a class="stat-card<?= $alert ? ' is-alert' : '' ?>" href="<?= e($href) ?>"<?= $attr ?>>
    <span class="stat-label"><?= e($lab) ?><?= $alert ? ' <span class="alert-dot" aria-hidden="true"></span>' : '' ?></span>
    <strong class="stat-value"<?= strpos($attr, 'unread') !== false ? ' data-unread-value' : '' ?>><?= e($val) ?></strong>
    <span class="stat-note"><?= e($note) ?></span>
  </a>
<?php endforeach; ?>
</section>

<section class="dash-grid">
  <article class="dash-card">
    <h2><?= $staff ? 'All damage reports' : 'My damage reports' ?></h2>
    <p class="dash-sub">By status</p>
    <div class="bar-list"><?= $bars(REPORT_STATUS, $rc, 'report') ?></div>
  </article>
  <article class="dash-card">
    <h2><?= $staff ? 'All book requests' : 'My book requests' ?></h2>
    <p class="dash-sub">By status</p>
    <div class="bar-list"><?= $bars(REQUEST_STATUS, $qc, 'request') ?></div>
  </article>

  <article class="dash-card">
    <h2>Recent damage reports</h2>
    <ul class="recent-list">
    <?php foreach ($recentR as $r): ?>
      <li><a href="<?= url('ticket.php?type=report&id=' . $r['id']) ?>"><strong><?= e($r['ticket_no']) ?></strong><span><?= e($r['title']) ?></span></a>
        <span class="pill <?= status_class($r['status']) ?>"><?= e(label($r['status'])) ?></span></li>
    <?php endforeach; if (!$recentR): ?><li class="recent-empty">No reports yet. <a href="<?= url('report-new.php') ?>">Report a damaged book</a></li><?php endif; ?>
    </ul>
  </article>
  <article class="dash-card">
    <h2>Recent book requests</h2>
    <ul class="recent-list">
    <?php foreach ($recentQ as $r): ?>
      <li><a href="<?= url('ticket.php?type=request&id=' . $r['id']) ?>"><strong><?= e($r['ticket_no']) ?></strong><span><?= e($r['title']) ?></span></a>
        <span class="pill <?= status_class($r['status']) ?>"><?= e(label($r['status'])) ?></span></li>
    <?php endforeach; if (!$recentQ): ?><li class="recent-empty">No requests yet. <a href="<?= url('request-new.php') ?>">Request a book</a></li><?php endif; ?>
    </ul>
  </article>

  <article class="dash-card dash-wide">
    <h2><?= $staff ? 'Latest charges' : 'My charges' ?></h2>
    <ul class="recent-list">
    <?php foreach ($charges as $r): ?>
      <li><a href="<?= url('ticket.php?type=report&id=' . $r['id']) ?>"><strong><?= e($r['ticket_no']) ?></strong><span><?= e($r['title']) ?></span></a>
        <span class="charge-amt"><?= e(money($r['charge_amount'])) ?></span><span class="pill pill-<?= e($r['charge_status']) ?>"><?= e(label($r['charge_status'])) ?></span></li>
    <?php endforeach; if (!$charges): ?><li class="recent-empty"><?= $staff ? 'No charges have been applied yet.' : 'You have no charges.' ?></li><?php endif; ?>
    </ul>
    <p class="dash-more"><a href="<?= url($staff ? 'staff/charges.php' : 'charges.php') ?>">See all charges</a></p>
  </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
