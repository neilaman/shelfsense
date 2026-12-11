<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
check_csrf();
$pre = ['type' => $_GET['type'] ?? 'new_book', 'title' => '', 'author' => '', 'isbn' => '', 'publisher' => '', 'edition' => '', 'category_id' => '', 'report' => 0];
if (!empty($_GET['book'])) {
    $b = q('SELECT * FROM SS_books WHERE id=?', [(int)$_GET['book']])->fetch();
    if ($b) $pre = array_merge($pre, ['title' => $b['title'], 'author' => $b['author'], 'isbn' => $b['isbn'], 'publisher' => $b['publisher'], 'edition' => $b['edition'], 'category_id' => $b['category_id']]);
}
if (!empty($_GET['report'])) {
    $r = q('SELECT dr.id, b.* FROM SS_damage_reports dr JOIN SS_books b ON b.id=dr.book_id WHERE dr.id=?', [(int)$_GET['report']])->fetch();
    if ($r) $pre = array_merge($pre, ['type' => 'replacement', 'report' => $r['id'], 'title' => $r['title'], 'author' => $r['author'], 'isbn' => $r['isbn'], 'publisher' => $r['publisher'], 'edition' => $r['edition'], 'category_id' => $r['category_id']]);
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!post('title') || !post('author') || !post('reason')) $err = 'Title, author, and reason are required.';
    else {
        $tn = ticket_no('REQ');
        $allowed = ['new_book', 'replacement', 'additional_copy'];
        if (is_faculty()) $allowed[] = 'course_material';
        $type = in_array(post('request_type'), $allowed) ? post('request_type') : 'new_book';
        $price = post('estimated_price') !== '' ? max(0, round((float)post('estimated_price'), 2)) : null;
        q('INSERT INTO SS_book_requests(ticket_no,requester_id,request_type,title,author,isbn,publisher,edition,category_id,estimated_price,course,reason,related_report_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
          [$tn, user()['id'], $type, post('title'), post('author'), post('isbn') ?: null, post('publisher') ?: null, post('edition') ?: null,
           (int)post('category_id') ?: null, $price, is_faculty() ? (post('course') ?: null) : null, post('reason'), (int)post('related_report_id') ?: null]);
        $id = $GLOBALS['pdo']->lastInsertId();
        q('INSERT INTO SS_status_history(entity_type,entity_id,old_status,new_status,changed_by) VALUES("request",?,NULL,"submitted",?)', [$id, user()['id']]);
        upload_attachments('request', $id);
        notify_staff("New book request $tn", 'request', $id);
        log_action('request_created', $tn);
        flash("Request submitted. Your ticket number is $tn.");
        redirect("ticket.php?type=request&id=$id");
    }
    $pre = array_merge($pre, ['type' => post('request_type'), 'title' => post('title'), 'author' => post('author'), 'isbn' => post('isbn'), 'publisher' => post('publisher'), 'edition' => post('edition'), 'category_id' => post('category_id'), 'report' => post('related_report_id')]);
}
$cats = q('SELECT * FROM SS_categories ORDER BY name')->fetchAll();
$title = 'Request a Book'; require __DIR__ . '/includes/header.php';
?>
<h1>Request a Book</h1>
<?php if ($err): ?><p role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf() ?><input type="hidden" name="related_report_id" value="<?= (int)$pre['report'] ?>">
  <p><label for="request_type">Request type</label><br>
    <select id="request_type" name="request_type">
      <?php foreach (['new_book' => 'New book (not in the library)', 'replacement' => 'Replacement for a damaged book', 'additional_copy' => 'Additional copy of an existing book'] + (is_faculty() ? ['course_material' => 'Course material / reading list'] : []) as $k => $v): ?>
      <option value="<?= $k ?>" <?= $pre['type'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></p>
  <p><label for="title">Title</label><br><input id="title" name="title" required value="<?= e($pre['title']) ?>"></p>
  <p><label for="author">Author</label><br><input id="author" name="author" required value="<?= e($pre['author']) ?>"></p>
  <p><label for="isbn">ISBN (optional)</label><br><input id="isbn" name="isbn" value="<?= e($pre['isbn']) ?>"></p>
  <p><label for="publisher">Publisher (optional)</label><br><input id="publisher" name="publisher" value="<?= e($pre['publisher']) ?>"></p>
  <p><label for="edition">Edition (optional)</label><br><input id="edition" name="edition" value="<?= e($pre['edition']) ?>"></p>
  <p><label for="category_id">Category</label><br>
    <select id="category_id" name="category_id"><option value="">Select</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $pre['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></p>
  <p><label for="estimated_price">Estimated price (optional, in <?= e(setting('currency', '₱')) ?>)</label><br><input id="estimated_price" type="number" name="estimated_price" step="0.01" min="0" value="<?= e(post('estimated_price')) ?>"></p>
<?php if (is_faculty()): ?>
  <p><label for="course">Course or subject this supports (optional)</label><br><input id="course" name="course" maxlength="120" value="<?= e(post('course')) ?>"></p>
<?php endif; ?>
  <p><label for="reason">Why do you need this book?</label><br><textarea id="reason" name="reason" rows="4" required></textarea></p>
  <p><label for="photos">Supporting photos (optional)</label><br><input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></p>
  <button type="submit">Submit request</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
