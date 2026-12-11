<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
check_csrf();
$me = user();
$err = '';
$books = q('SELECT id, title, author FROM SS_books ORDER BY title')->fetchAll();
$types = q('SELECT * FROM SS_damage_types ORDER BY name')->fetchAll();
$preBook = (int)($_GET['book'] ?? post('book_id', 0));
$copyAcc = trim($_GET['copy'] ?? post('copy_acc'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bid = (int)post('book_id');
    $borrowed = post('date_borrowed');
    if (!q('SELECT 1 FROM SS_books WHERE id=?', [$bid])->fetch()) $err = 'Choose the book you are reporting.';
    elseif (!q('SELECT 1 FROM SS_damage_types WHERE id=?', [(int)post('damage_type_id')])->fetch()) $err = 'Choose the type of damage.';
    elseif (!post('description')) $err = 'Describe the damage.';
    elseif ($borrowed !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $borrowed) || $borrowed > date('Y-m-d'))) $err = 'Date borrowed cannot be in the future.';
    else {
        $copyId = null; // the librarian confirms the exact copy during review, unless it came from a specific copy's page
        if ($copyAcc !== '') { $c = q('SELECT id FROM SS_book_copies WHERE accession_no=? AND book_id=?', [$copyAcc, $bid])->fetch(); $copyId = $c['id'] ?? null; }
        $tn = ticket_no('DMG');
        q('INSERT INTO SS_damage_reports(ticket_no,reporter_id,book_id,copy_id,damage_type_id,severity,date_borrowed,description) VALUES(?,?,?,?,?,NULL,?,?)',
          [$tn, $me['id'], $bid, $copyId, (int)post('damage_type_id'), $borrowed ?: null, post('description')]);
        $id = $GLOBALS['pdo']->lastInsertId();
        q('INSERT INTO SS_status_history(entity_type,entity_id,old_status,new_status,changed_by) VALUES("report",?,NULL,"submitted",?)', [$id, $me['id']]);
        upload_attachments('report', $id);
        notify_staff("New damage report $tn", 'report', $id);
        log_action('report_created', $tn);
        flash("Report submitted. Your ticket number is $tn. A librarian will review it.");
        redirect("ticket.php?type=report&id=$id");
    }
}
$title = 'Report Damage'; require __DIR__ . '/includes/header.php';
?>
<h1>Report a Damaged Book</h1>
<p>Reporting is free. A librarian reviews every report, confirms the exact copy, and decides how severe the damage is. If a fee applies, it shows on your ticket only after that review. See <a href="<?= url('fees.php') ?>">Fees &amp; Penalties</a>.</p>
<?php if ($err): ?><p role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf() ?><input type="hidden" name="copy_acc" value="<?= e($copyAcc) ?>">
  <p><label for="account_id">Account ID</label><br>
    <input id="account_id" value="<?= e($me['school_id'] . ' - ' . $me['first_name'] . ' ' . $me['last_name']) ?>" readonly></p>
  <p><label for="book_id">Book</label><br>
    <select id="book_id" name="book_id" required>
      <option value="">Choose the book</option>
      <?php foreach ($books as $b): ?><option value="<?= $b['id'] ?>" <?= $preBook === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['title'] . ' - ' . $b['author']) ?></option><?php endforeach; ?>
    </select></p>
  <p><label for="date_borrowed">Date borrowed (leave empty if you did not borrow it)</label><br><input id="date_borrowed" type="date" name="date_borrowed" max="<?= date('Y-m-d') ?>" value="<?= e(post('date_borrowed')) ?>"></p>
  <p><label for="damage_type_id">Type of damage</label><br>
    <select id="damage_type_id" name="damage_type_id" required>
      <?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>" <?= (int)post('damage_type_id') === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
    </select></p>
  <p><label for="description">Describe the damage</label><br><textarea id="description" name="description" rows="5" required><?= e(post('description')) ?></textarea></p>
  <p><label for="photos">Photos (up to 5, JPG/PNG/WebP, 3 MB each)</label><br><input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></p>
  <button type="submit">Submit report</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
