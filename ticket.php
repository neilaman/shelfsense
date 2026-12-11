<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
check_csrf();
$type = ($_GET['type'] ?? '') === 'request' ? 'request' : 'report';
$id = (int)($_GET['id'] ?? 0);
$me = user();

if ($type === 'report') {
    $t = q("SELECT t.*, b.title AS book_title, b.author AS book_author, bc.accession_no, bc.status AS copy_status, dt.name AS damage_type,
            CONCAT(u.first_name,' ',u.last_name) AS owner_name, u.email AS owner_email, u.school_id AS owner_sid, t.reporter_id AS owner_id,
            CONCAT(ru.first_name,' ',ru.last_name) AS resp_name, ru.school_id AS resp_sid, CONCAT(rv.first_name,' ',rv.last_name) AS reviewer_name
            FROM SS_damage_reports t JOIN SS_books b ON b.id=t.book_id LEFT JOIN SS_book_copies bc ON bc.id=t.copy_id
            JOIN SS_damage_types dt ON dt.id=t.damage_type_id JOIN SS_users u ON u.id=t.reporter_id
            LEFT JOIN SS_users ru ON ru.id=t.responsible_id LEFT JOIN SS_users rv ON rv.id=t.reviewed_by WHERE t.id=?", [$id])->fetch();
    $statuses = REPORT_STATUS;
} else {
    $t = q("SELECT t.*, c.name AS category, CONCAT(u.first_name,' ',u.last_name) AS owner_name, u.email AS owner_email, u.school_id AS owner_sid, t.requester_id AS owner_id
            FROM SS_book_requests t LEFT JOIN SS_categories c ON c.id=t.category_id JOIN SS_users u ON u.id=t.requester_id WHERE t.id=?", [$id])->fetch();
    if ($t) { $t['responsible_id'] = null; $t['resp_name'] = null; $t['resp_sid'] = ''; }
    $statuses = REQUEST_STATUS;
}
if (!$t) { http_response_code(404); die('Ticket not found.'); }
$isOwner = $t['owner_id'] == $me['id'];
$isResp = $t['responsible_id'] && $t['responsible_id'] == $me['id'] && charge_released($t['charge_status'] ?? 'none'); // a drafted charge stays staff-only
if (!is_staff() && !$isOwner && !$isResp) { http_response_code(403); die('Access denied.'); }
$tbl = $type === 'report' ? 'SS_damage_reports' : 'SS_book_requests';
$self = "ticket.php?type=$type&id=$id";
$locked = $t['status'] === ($type === 'report' ? 'closed' : 'cancelled'); // students and faculty cannot post once closed

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'comment' && post('body')) {
        if (!is_staff() && $locked) {
            flash('This ticket is closed. Use the Contact page if you need it reopened.');
        } else {
            $internal = is_staff() && isset($_POST['is_internal']) ? 1 : 0;
            q('INSERT INTO SS_comments(entity_type,entity_id,user_id,body,is_internal) VALUES(?,?,?,?,?)', [$type, $id, $me['id'], post('body'), $internal]);
            if (!$internal) {
                $msg = "New message on {$t['ticket_no']} from {$me['first_name']}";
                $targets = array_unique(array_filter([$t['owner_id'], charge_released($t['charge_status'] ?? 'none') ? $t['responsible_id'] : null]));
                if (is_staff()) { foreach ($targets as $uid) if ($uid != $me['id']) notify($uid, $msg, $type, $id); }
                elseif ($t['assigned_to']) notify($t['assigned_to'], $msg, $type, $id);
                else notify_staff($msg, $type, $id);
            }
            flash($internal ? 'Internal note saved.' : 'Message sent.');
        }
        redirect($self . '#thread-end');
    } elseif ($act === 'cancel' && $type === 'request' && $isOwner && $t['status'] === 'submitted') {
        change_status('request', $id, 'cancelled', 'Cancelled by requester');
        flash('Request cancelled.');
    } elseif ($act === 'manage' && is_staff()) {
        $err = '';
        $assign = (int)post('assigned_to') ?: null;
        if ($type === 'report') {
            // ---- librarian review: copy, damage type, severity, then the fee computation ----
            $sev = post('severity') === '' ? null : (in_array(post('severity'), ['minor', 'moderate', 'severe']) ? post('severity') : $t['severity']);
            $dtId = (int)post('damage_type_id');
            if (!q('SELECT 1 FROM SS_damage_types WHERE id=?', [$dtId])->fetch()) $dtId = (int)$t['damage_type_id'];
            $copyId = (int)post('copy_id') ?: null;
            if ($copyId && !q('SELECT 1 FROM SS_book_copies WHERE id=? AND book_id=?', [$copyId, $t['book_id']])->fetch()) $err = 'That copy does not belong to this book.';
            $resp = null;
            if (!$err && post('responsible_sid') !== '') {
                $ru = q('SELECT id FROM SS_users WHERE school_id=?', [post('responsible_sid')])->fetch();
                if ($ru) $resp = $ru['id']; else $err = 'No user has that account ID. Check the account ID of the person to charge.';
            }
            $bd = compute_fee(array_merge($t, ['severity' => $sev, 'damage_type_id' => $dtId, 'responsible_id' => $resp]));
            $ca = post('charge_action'); $reason = post('fee_reason');
            $pay = post('payment') === 'paid' ? 'paid' : 'pending';
            $cs = 'none'; $amt = 0.0;
            if (!$err && in_array($ca, ['draft', 'release', 'waived'])) {
                if (!$resp) $err = 'Enter the account ID of the person being charged.';
                elseif (!$bd['ready']) $err = 'Rate the severity first. The fee can only be computed after your review.';
            }
            if (!$err && $ca === 'draft') { $amt = $bd['total']; $cs = 'draft'; }
            if (!$err && $ca === 'release') { $amt = $bd['total']; if ($amt <= 0) $err = 'The computed fee is zero, so there is nothing to release.'; else $cs = $pay; }
            if (!$err && $ca === 'waived') { $amt = $bd['total']; $cs = 'waived'; if ($reason === '') $err = 'Give a reason for waiving the charge.'; }
        }
        if ($err) { flash($err); redirect($self); }

        if ($assign != $t['assigned_to']) {
            q("UPDATE $tbl SET assigned_to=? WHERE id=?", [$assign, $id]);
            if ($assign) notify($assign, "{$t['ticket_no']} was assigned to you", $type, $id);
            log_action('assign', "$type #$id to user " . ($assign ?: 'none'));
        }
        $newCopy = null;
        if ($type === 'report') {
            $wasReleased = charge_released($t['charge_status']); $nowReleased = charge_released($cs);
            $paidAt = $cs === 'paid' ? (($t['charge_status'] === 'paid' && $t['paid_at']) ? $t['paid_at'] : date('Y-m-d H:i:s')) : null;
            $relAt = $nowReleased ? (($wasReleased && $t['released_at']) ? $t['released_at'] : date('Y-m-d H:i:s')) : null;
            $reviewed = ($sev !== null || $bd['replacement']) ? ($t['reviewed_at'] ? [$t['reviewed_by'], $t['reviewed_at']] : [$me['id'], date('Y-m-d H:i:s')]) : [$t['reviewed_by'], $t['reviewed_at']];
            q('UPDATE SS_damage_reports SET damage_type_id=?, severity=?, copy_id=?, responsible_id=?, resolution_notes=?, suggested_fee=?, charge_amount=?, charge_status=?, fee_reason=?, payment_ref=?, paid_at=?, released_at=?, reviewed_by=?, reviewed_at=? WHERE id=?',
              [$dtId, $sev, $copyId, $resp, post('resolution_notes') ?: null, $bd['total'], $amt, $cs, $reason ?: null, $cs === 'paid' ? (post('payment_ref') ?: null) : null, $paidAt, $relAt, $reviewed[0], $reviewed[1], $id]);
            $newCopy = $copyId;
            $changed = $cs !== $t['charge_status'] || abs($amt - (float)$t['charge_amount']) > 0.004 || $resp != $t['responsible_id'];
            if ($changed) {
                $who = $resp ? q("SELECT CONCAT(first_name,' ',last_name) FROM SS_users WHERE id=?", [$resp])->fetchColumn() : '';
                if ($cs !== 'none') thread_note('report', $id, 'Fee computation (' . ($nowReleased ? 'released' : 'draft, not visible to the student') . '): ' . fee_formula($bd), true);
                if ($nowReleased) {
                    if ($cs === 'waived') $note = 'Charge of ' . money($amt) . " waived for $who. Reason: $reason";
                    elseif ($cs === 'paid') $note = 'Charge of ' . money($amt) . " marked as paid by $who" . (post('payment_ref') ? ' (ref. ' . post('payment_ref') . ')' : '') . '.';
                    else $note = 'After review, a charge of ' . money($amt) . " was assigned to $who (payment pending)." . ($reason ? " Note: $reason" : '');
                    thread_note('report', $id, $note);
                    if ($resp != $me['id']) notify($resp, ($cs === 'waived' ? 'A charge was waived on ' : 'A charge was added on ') . $t['ticket_no'] . ' after review. Open the ticket to see details or reply.', 'report', $id);
                } elseif ($wasReleased) {
                    thread_note('report', $id, 'The charge was withdrawn.');
                }
                log_action('charge', "report #$id $cs " . $amt);
            }
        } else {
            q('UPDATE SS_book_requests SET admin_remarks=?, priority=? WHERE id=?', [post('admin_remarks') ?: null, in_array(post('priority'), ['low', 'normal', 'high']) ? post('priority') : 'normal', $id]);
        }
        $new = post('status');
        if (in_array($new, $statuses) && $new !== $t['status']) {
            change_status($type, $id, $new, post('remarks'));
            if ($type === 'report' && $newCopy) { // keep the physical copy's status in sync once the copy is confirmed
                $map = ['under_review' => 'damaged', 'assigned' => 'damaged', 'for_replacement' => 'damaged', 'in_repair' => 'under_repair', 'repaired' => 'available', 'rejected' => 'available', 'replaced' => 'withdrawn'];
                if (isset($map[$new])) q('UPDATE SS_book_copies SET status=? WHERE id=?', [$map[$new], $newCopy]);
            }
        }
        flash('Ticket updated.');
    }
    redirect($self);
}

// ---- data for display ----
$history = q('SELECT h.*, CONCAT(u.first_name," ",u.last_name) AS who FROM SS_status_history h JOIN SS_users u ON u.id=h.changed_by WHERE entity_type=? AND entity_id=? ORDER BY h.created_at, h.id', [$type, $id])->fetchAll();
$comments = q('SELECT c.*, CONCAT(u.first_name," ",u.last_name) AS who, u.role FROM SS_comments c JOIN SS_users u ON u.id=c.user_id WHERE entity_type=? AND entity_id=?' . (is_staff() ? '' : ' AND c.is_internal=0') . ' ORDER BY c.created_at, c.id', [$type, $id])->fetchAll();
$items = [];
foreach ($history as $h) $items[] = ['t' => $h['created_at'], 'o' => 0, 'id' => $h['id'], 'k' => 'h', 'r' => $h];
foreach ($comments as $c) $items[] = ['t' => $c['created_at'], 'o' => 1, 'id' => $c['id'], 'k' => 'c', 'r' => $c];
usort($items, fn($a, $b) => [$a['t'], $a['o'], $a['id']] <=> [$b['t'], $b['o'], $b['id']]);
$files = q('SELECT * FROM SS_attachments WHERE entity_type=? AND entity_id=?', [$type, $id])->fetchAll();
$staff = is_staff() ? q("SELECT id, CONCAT(first_name,' ',last_name) AS name FROM SS_users WHERE role IN ('librarian','admin') AND status='active' ORDER BY first_name")->fetchAll() : [];
$assignee = $t['assigned_to'] ? q("SELECT CONCAT(first_name,' ',last_name) FROM SS_users WHERE id=?", [$t['assigned_to']])->fetchColumn() : 'Unassigned';
$linked = $type === 'report' ? q('SELECT id, ticket_no, status FROM SS_book_requests WHERE related_report_id=?', [$id])->fetchAll() : [];
$source = $type === 'request' && $t['related_report_id'] ? q('SELECT id, ticket_no FROM SS_damage_reports WHERE id=?', [$t['related_report_id']])->fetch() : null;
$copies = ($type === 'report' && is_staff()) ? q('SELECT id, accession_no, status FROM SS_book_copies WHERE book_id=? ORDER BY accession_no', [$t['book_id']])->fetchAll() : [];
$dtypes = ($type === 'report' && is_staff()) ? q('SELECT id, name, base_fee, charge_mode FROM SS_damage_types ORDER BY name')->fetchAll() : [];
$bdNow = ($type === 'report' && is_staff()) ? compute_fee($t) : null;
$feeVisible = $type === 'report' && (is_staff() ? $t['charge_status'] !== 'none' : charge_released($t['charge_status']));
$curAction = $type !== 'report' ? 'none' : ['none' => 'none', 'draft' => 'draft', 'waived' => 'waived', 'pending' => 'release', 'paid' => 'release'][$t['charge_status']];
$respDefault = $t['resp_sid'] ?? '';
if ($type === 'report' && $respDefault === '' && $t['date_borrowed']) $respDefault = $t['owner_sid']; // the borrower is the likely responsible person
function who_label($c) { return role_label($c['role']); }
$title = $t['ticket_no']; require __DIR__ . '/includes/header.php';
?>
<p><a href="<?= url("tickets.php?type=$type") ?>">&larr; Back to list</a></p>
<h1><?= e($t['ticket_no']) ?></h1>
<p>Status: <strong><?= e(label($t['status'])) ?></strong> | Handled by: <?= e($assignee) ?> | Submitted <?= e($t['created_at']) ?></p>

<section id="details">
  <h2>Details</h2>
  <dl>
  <?php if ($type === 'report'): ?>
    <dt>Book</dt><dd><?= e($t['book_title']) ?> by <?= e($t['book_author']) ?></dd>
    <dt>Account ID</dt><dd><?= e($t['owner_sid']) ?> (<?= e($t['owner_name']) ?>)<?= is_staff() ? ', ' . e($t['owner_email']) : '' ?></dd>
    <dt>Copy (accession no.)</dt><dd><?= $t['accession_no'] ? e($t['accession_no']) . ' (copy is now: ' . e(label($t['copy_status'])) . ')' : 'To be confirmed by the librarian' ?></dd>
    <dt>Damage type</dt><dd><?= e($t['damage_type']) ?></dd>
    <dt>Date borrowed</dt><dd><?= e($t['date_borrowed'] ?: 'Not borrowed or not given') ?></dd>
    <dt>Severity</dt><dd><?= $t['severity'] ? e(label($t['severity'])) . ($t['reviewer_name'] ? ' (rated by ' . e($t['reviewer_name']) . ')' : '') : 'Pending librarian review' ?></dd>
    <dt>Description</dt><dd><?= nl2br(e($t['description'])) ?></dd>
    <?php if ($t['resolution_notes']): ?><dt>Resolution notes</dt><dd><?= nl2br(e($t['resolution_notes'])) ?></dd><?php endif; ?>
  <?php else: ?>
    <dt>Type</dt><dd><?= e(label($t['request_type'])) ?></dd>
    <dt>Account ID</dt><dd><?= e($t['owner_sid']) ?> (<?= e($t['owner_name']) ?>)<?= is_staff() ? ', ' . e($t['owner_email']) : '' ?></dd>
    <dt>Title</dt><dd><?= e($t['title']) ?></dd>
    <dt>Author</dt><dd><?= e($t['author']) ?></dd>
    <dt>ISBN / Publisher / Edition</dt><dd><?= e($t['isbn']) ?> / <?= e($t['publisher']) ?> / <?= e($t['edition']) ?></dd>
    <dt>Category</dt><dd><?= e($t['category']) ?></dd>
    <dt>Estimated price</dt><dd><?= $t['estimated_price'] !== null ? e(money($t['estimated_price'])) : 'Not given' ?></dd>
    <?php if ($t['course']): ?><dt>Course / subject</dt><dd><?= e($t['course']) ?></dd><?php endif; ?>
    <dt>Priority</dt><dd><?= e(label($t['priority'])) ?></dd>
    <dt>Reason</dt><dd><?= nl2br(e($t['reason'])) ?></dd>
    <?php if ($t['admin_remarks']): ?><dt>Library remarks</dt><dd><?= nl2br(e($t['admin_remarks'])) ?></dd><?php endif; ?>
    <?php if ($source): ?><dt>From damage report</dt><dd><a href="<?= url('ticket.php?type=report&id=' . $source['id']) ?>"><?= e($source['ticket_no']) ?></a></dd><?php endif; ?>
  <?php endif; ?>
  </dl>
  <?php if ($linked): ?><p>Replacement requests: <?php foreach ($linked as $l): ?><a href="<?= url('ticket.php?type=request&id=' . $l['id']) ?>"><?= e($l['ticket_no']) ?></a> (<?= e(label($l['status'])) ?>) <?php endforeach; ?></p><?php endif; ?>
  <?php if ($type === 'report'): ?><p><a href="<?= url('request-new.php?report=' . $id) ?>">Create a replacement request for this book</a></p><?php endif; ?>
  <?php if ($type === 'report' && !is_staff() && !$t['reviewed_at'] && !$feeVisible): ?><p><em>A librarian will review this report. If a fee applies, it will appear on this ticket after the review and you will get a notification.</em></p><?php endif; ?>
</section>

<?php if ($feeVisible): ?>
<section id="fees" class="fee-box">
  <h2>Charge</h2>
  <p class="fee-amount"><?= e(money($t['charge_amount'])) ?> <span class="pill pill-<?= e($t['charge_status']) ?>"><?= $t['charge_status'] === 'draft' ? 'Draft, hidden from the student' : e(label($t['charge_status'])) ?></span></p>
  <dl>
    <dt>Charged to</dt><dd><?= e($t['resp_name']) ?> (<?= e($t['resp_sid']) ?>)</dd>
    <?php if (is_staff()): ?><dt>Computed amount</dt><dd><?= e(money($t['suggested_fee'])) ?></dd><?php endif; ?>
    <?php if ($t['fee_reason']): ?><dt>Note from the librarian</dt><dd><?= nl2br(e($t['fee_reason'])) ?></dd><?php endif; ?>
    <?php if ($t['charge_status'] === 'paid'): ?><dt>Paid</dt><dd><?= e($t['paid_at']) ?><?= $t['payment_ref'] ? ' (ref. ' . e($t['payment_ref']) . ')' : '' ?></dd><?php endif; ?>
  </dl>
  <?php if (!is_staff()): ?><p>See <a href="<?= url('fees.php') ?>">Fees &amp; Penalties</a> for the rules. Think this charge is wrong? Post a message in the discussion below.</p><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($files): ?>
<section id="photos"><h2>Photos</h2>
  <?php foreach ($files as $f): ?><a href="<?= url('file.php?id=' . (int)$f['id']) ?>"><img src="<?= url('file.php?id=' . (int)$f['id']) ?>" alt="<?= e($f['original_name']) ?>" width="160"></a> <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (is_staff()): ?>
<section id="manage"><h2>Manage ticket (staff)</h2>
  <form method="post">
    <?= csrf() ?><input type="hidden" name="action" value="manage">
    <p><label for="status">Status</label><br>
      <select id="status" name="status"><?php foreach ($statuses as $x): ?><option value="<?= $x ?>" <?= $t['status'] === $x ? 'selected' : '' ?>><?= e(label($x)) ?></option><?php endforeach; ?></select></p>
    <p><label for="remarks">Note for the history (optional)</label><br><input id="remarks" name="remarks" maxlength="500"></p>
    <p><label for="assigned_to">Assign to</label><br>
      <select id="assigned_to" name="assigned_to"><option value="">Unassigned</option>
      <?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>" <?= $t['assigned_to'] == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></p>
  <?php if ($type === 'report'): ?>
    <fieldset class="fee-form" data-fee-preview="<?= (int)$id ?>">
      <legend>1. Review</legend>
      <p><label for="copy_id">Copy (accession no.)</label><br>
        <select id="copy_id" name="copy_id"><option value="">Not confirmed yet</option>
        <?php foreach ($copies as $c): ?><option value="<?= $c['id'] ?>" <?= $t['copy_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['accession_no'] . ' (' . label($c['status']) . ')') ?></option><?php endforeach; ?></select></p>
      <p><label for="damage_type_id">Type of damage (fee shown beside each)</label><br>
        <select id="damage_type_id" name="damage_type_id"><?php foreach ($dtypes as $d): ?><option value="<?= $d['id'] ?>" <?= $t['damage_type_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name'] . ' - ' . ($d['charge_mode'] === 'replacement' ? 'replacement cost + ' . money($d['base_fee']) : money($d['base_fee']) . ' base fee')) ?></option><?php endforeach; ?></select></p>
      <p><label for="severity">Severity (decided by the librarian)</label><br>
        <select id="severity" name="severity"><option value="">Not rated yet</option>
        <?php foreach (severity_levels() as $k => $lv): ?><option value="<?= e($k) ?>" <?= $t['severity'] === $k ? 'selected' : '' ?>><?= e($lv['label']) ?> (x<?= e(rtrim(rtrim(number_format($lv['multiplier'], 2), '0'), '.')) ?>): <?= e($lv['description']) ?></option><?php endforeach; ?></select></p>
      <div id="fee-total-box" class="fee-total<?= $bdNow['ready'] ? ' is-ready' : '' ?>" aria-live="polite">
        <span class="fee-total-label">Total to be charged</span>
        <strong id="fee-total-amount" class="fee-total-amount"><?= $bdNow['ready'] ? e(money($bdNow['total'])) : 'Rate the severity' ?></strong>
        <span id="fee-total-working" class="fee-total-working"><?= e(fee_formula($bdNow)) ?></span>
        <small id="fee-total-note" class="fee-total-note"><?= $bdNow['replacement'] && $bdNow['price'] <= 0 ? 'No replacement cost is set for this book (Staff > Books).' : '' ?></small>
      </div>
      <p><label for="resolution_notes">Resolution notes (visible to the people on this ticket)</label><br><textarea id="resolution_notes" name="resolution_notes" rows="3"><?= e($t['resolution_notes']) ?></textarea></p>
    </fieldset>

    <fieldset class="fee-form">
      <legend>2. Decide the charge</legend>
      <p><label for="responsible_sid">Charged person's account ID</label><br><input id="responsible_sid" name="responsible_sid" value="<?= e($respDefault) ?>" placeholder="e.g. 2026-0001"></p>
      <p><label for="charge_action">Decision</label><br>
        <select id="charge_action" name="charge_action">
          <?php foreach (['none' => 'No charge', 'draft' => 'Save the total as a draft (hidden from the student)', 'release' => 'Release the total to the student', 'waived' => 'Waive the charge (student sees it as waived)'] as $k => $v): ?><option value="<?= $k ?>" <?= $curAction === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select><br><small>The amount always comes from the type of damage and severity above. The student sees nothing until you release it.</small></p>
      <p><label for="fee_reason">Note to the student (required when waiving)</label><br><input id="fee_reason" name="fee_reason" maxlength="255" value="<?= e($t['fee_reason']) ?>"></p>
      <p><label for="payment">Payment (after release)</label><br>
        <select id="payment" name="payment"><option value="pending" <?= $t['charge_status'] !== 'paid' ? 'selected' : '' ?>>Pending</option><option value="paid" <?= $t['charge_status'] === 'paid' ? 'selected' : '' ?>>Paid</option></select></p>
      <p><label for="payment_ref">Receipt / reference no. (if paid)</label><br><input id="payment_ref" name="payment_ref" maxlength="60" value="<?= e($t['payment_ref']) ?>"></p>
    </fieldset>
  <?php else: ?>
    <p><label for="priority">Priority</label><br>
      <select id="priority" name="priority"><?php foreach (['low', 'normal', 'high'] as $x): ?><option value="<?= $x ?>" <?= $t['priority'] === $x ? 'selected' : '' ?>><?= label($x) ?></option><?php endforeach; ?></select></p>
    <p><label for="admin_remarks">Remarks (visible to the requester)</label><br><textarea id="admin_remarks" name="admin_remarks" rows="3"><?= e($t['admin_remarks']) ?></textarea></p>
  <?php endif; ?>
    <button type="submit">Save changes</button>
  </form>
</section>
<?php elseif ($type === 'request' && $isOwner && $t['status'] === 'submitted'): ?>
<form method="post" onsubmit="return confirm('Cancel this request?')"><?= csrf() ?><input type="hidden" name="action" value="cancel"><button type="submit">Cancel request</button></form>
<?php endif; ?>

<section id="thread">
  <h2>Discussion</h2>
  <p class="thread-hint">Talk with the library about this ticket. <?= is_staff() ? 'Replies notify ' . e($t['owner_name']) . '.' : 'Librarians and admins will reply here and you will get a notification.' ?></p>
  <ol class="thread-list">
  <?php foreach ($items as $it): $r = $it['r']; ?>
    <?php if ($it['k'] === 'h'): ?>
      <li class="thread-event"><time><?= e($r['created_at']) ?></time> Status changed to <strong><?= e(label($r['new_status'])) ?></strong> by <?= e($r['who']) ?><?= $r['remarks'] ? ': ' . e($r['remarks']) : '' ?></li>
    <?php elseif ($r['is_system']): ?>
      <li class="thread-event<?= $r['is_internal'] ? ' is-internal-event' : '' ?>"><time><?= e($r['created_at']) ?></time> <?= $r['is_internal'] ? '<span class="role-badge role-internal">Staff only</span> ' : '' ?><?= e($r['body']) ?> <span class="thread-by">(<?= e($r['who']) ?>)</span></li>
    <?php else: $staffMsg = in_array($r['role'], ['librarian', 'admin']); ?>
      <li class="thread-msg <?= $staffMsg ? 'is-staff' : 'is-member' ?><?= $r['is_internal'] ? ' is-internal' : '' ?>">
        <div class="thread-meta">
          <strong><?= e($r['who']) ?></strong>
          <span class="role-badge"><?= e(who_label($r)) ?></span>
          <?php if ($r['user_id'] == $t['owner_id']): ?><span class="role-badge role-owner">Opened this ticket</span><?php endif; ?>
          <?php if ($r['is_internal']): ?><span class="role-badge role-internal">Internal note (staff only)</span><?php endif; ?>
          <time><?= e($r['created_at']) ?></time>
        </div>
        <p><?= nl2br(e($r['body'])) ?></p>
      </li>
    <?php endif; ?>
  <?php endforeach; ?>
  </ol>
  <div id="thread-end"></div>

  <?php if (!is_staff() && $locked): ?>
    <p><em>This ticket is closed, so new messages are turned off. Use the <a href="<?= url('contact.php') ?>">Contact page</a> if you need it reopened.</em></p>
  <?php else: ?>
  <form method="post" class="thread-form">
    <?= csrf() ?><input type="hidden" name="action" value="comment">
    <p><label for="body"><?= is_staff() ? 'Reply to the ticket' : 'Write a message to the library' ?></label><br><textarea id="body" name="body" rows="4" required></textarea></p>
    <?php if (is_staff()): ?><p><label><input type="checkbox" name="is_internal"> Internal note (hidden from the student or faculty member)</label></p><?php endif; ?>
    <button type="submit"><?= is_staff() ? 'Send reply' : 'Send message' ?></button>
  </form>
  <?php endif; ?>
</section>
<?php if (is_staff() && $type === 'report'): ?><script src="<?= url('assets/js/fee-preview.js') ?>?v=<?= @filemtime(__DIR__ . '/assets/js/fee-preview.js') ?: 1 ?>" defer></script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
