<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
check_csrf();
$id = (int)($_GET['id'] ?? 0);
$b = q('SELECT * FROM SS_books WHERE id=?', [$id])->fetch();
if (!$b) { http_response_code(404); die('Book not found.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'book' && post('title') && post('author')) {
        q('UPDATE SS_books SET isbn=?,title=?,author=?,publisher=?,edition=?,pub_year=?,category_id=?,description=?,price=? WHERE id=?',
          [post('isbn') ?: null, post('title'), post('author'), post('publisher') ?: null, post('edition') ?: null, (int)post('pub_year') ?: null, (int)post('category_id') ?: null, post('description') ?: null, (float)post('price') > 0 ? (float)post('price') : null, $id]);
        log_action('book_edited', "#$id");
        flash('Book saved.');
    } elseif (post('action') === 'copies') {
        $ok = ['available', 'borrowed', 'damaged', 'under_repair', 'lost', 'withdrawn'];
        foreach ($_POST['status'] ?? [] as $cid => $st) if (in_array($st, $ok)) q('UPDATE SS_book_copies SET status=?, shelf_location_id=? WHERE id=? AND book_id=?', [$st, (int)($_POST['shelf'][$cid] ?? 0) ?: null, (int)$cid, $id]);
        flash('Copies updated.');
    } elseif (post('action') === 'add_copies') {
        add_copies($id, min(50, max(1, (int)post('n', 1))), (int)post('shelf_id'));
        flash('Copies added.');
    }
    redirect("staff/book-edit.php?id=$id");
}
$cats = q('SELECT * FROM SS_categories ORDER BY name')->fetchAll();
$shelves = q('SELECT * FROM SS_shelf_locations ORDER BY floor, section, shelf_code')->fetchAll();
$copies = q('SELECT * FROM SS_book_copies WHERE book_id=? ORDER BY accession_no', [$id])->fetchAll();
$shelfOpts = function ($sel) use ($shelves) {
    $o = '<option value="">None</option>';
    foreach ($shelves as $sh) $o .= '<option value="' . $sh['id'] . '"' . ($sel == $sh['id'] ? ' selected' : '') . '>' . e("{$sh['floor']} - {$sh['section']} ({$sh['shelf_code']})") . '</option>';
    return $o;
};
$title = 'Edit Book'; require __DIR__ . '/../includes/header.php';
?>
<p><a href="<?= url('staff/books.php') ?>">&larr; All books</a></p>
<h1>Edit: <?= e($b['title']) ?></h1>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="book">
  <p><label for="title">Title</label><br><input id="title" name="title" required value="<?= e($b['title']) ?>"></p>
  <p><label for="author">Author</label><br><input id="author" name="author" required value="<?= e($b['author']) ?>"></p>
  <p><label for="isbn">ISBN</label><br><input id="isbn" name="isbn" value="<?= e($b['isbn']) ?>"></p>
  <p><label for="publisher">Publisher</label><br><input id="publisher" name="publisher" value="<?= e($b['publisher']) ?>"></p>
  <p><label for="edition">Edition</label><br><input id="edition" name="edition" value="<?= e($b['edition']) ?>"></p>
  <p><label for="pub_year">Year published</label><br><input id="pub_year" type="number" name="pub_year" value="<?= e($b['pub_year']) ?>"></p>
  <p><label for="category_id">Category</label><br><select id="category_id" name="category_id"><option value="">None</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $b['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></p>
  <p><label for="description">Description</label><br><textarea id="description" name="description" rows="3"><?= e($b['description']) ?></textarea></p>
  <p><label for="price">Replacement cost (charged for lost or unrecoverable books)</label><br><input id="price" type="number" step="0.01" min="0" name="price" value="<?= e($b['price']) ?>"></p>
  <button type="submit">Save book</button>
</form>

<h2>Copies</h2>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="copies">
  <table>
    <thead><tr><th>Accession no.</th><th>Status</th><th>Shelf location</th></tr></thead>
    <tbody>
    <?php foreach ($copies as $c): ?>
      <tr><td><?= e($c['accession_no']) ?></td>
      <td><select name="status[<?= $c['id'] ?>]" aria-label="Status of <?= e($c['accession_no']) ?>"><?php foreach (['available', 'borrowed', 'damaged', 'under_repair', 'lost', 'withdrawn'] as $x): ?><option value="<?= $x ?>" <?= $c['status'] === $x ? 'selected' : '' ?>><?= label($x) ?></option><?php endforeach; ?></select></td>
      <td><select name="shelf[<?= $c['id'] ?>]" aria-label="Shelf of <?= e($c['accession_no']) ?>"><?= $shelfOpts($c['shelf_location_id']) ?></select></td></tr>
    <?php endforeach; if (!$copies): ?><tr><td colspan="3">No copies yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <button type="submit">Save copies</button>
</form>
<h3>Add copies</h3>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="add_copies">
  <label for="n">How many</label> <input id="n" type="number" name="n" min="1" max="50" value="1">
  <label for="shelf_id">Shelf</label> <select id="shelf_id" name="shelf_id"><?= $shelfOpts('') ?></select>
  <button type="submit">Add</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
