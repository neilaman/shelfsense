<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('title') && post('author')) {
        q('INSERT INTO SS_books(isbn,title,author,publisher,edition,pub_year,category_id,description,price) VALUES(?,?,?,?,?,?,?,?,?)',
          [post('isbn') ?: null, post('title'), post('author'), post('publisher') ?: null, post('edition') ?: null, (int)post('pub_year') ?: null, (int)post('category_id') ?: null, post('description') ?: null, (float)post('price') > 0 ? (float)post('price') : null]);
        $bid = $GLOBALS['pdo']->lastInsertId();
        add_copies($bid, min(50, max(0, (int)post('copies', 1))), (int)post('shelf_id'));
        log_action('book_added', post('title'));
        flash('Book added.');
        redirect("staff/book-edit.php?id=$bid");
    }
    flash('Title and author are required.');
}
$s = trim($_GET['q'] ?? '');
$rows = q('SELECT b.id, b.title, b.author, b.isbn, c.name AS category,
  (SELECT COUNT(*) FROM SS_book_copies WHERE book_id=b.id) AS copies,
  (SELECT COUNT(*) FROM SS_book_copies WHERE book_id=b.id AND status IN ("damaged","under_repair")) AS damaged
  FROM SS_books b LEFT JOIN SS_categories c ON c.id=b.category_id WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? ORDER BY b.title LIMIT 200', ["%$s%", "%$s%", "%$s%"])->fetchAll();
$cats = q('SELECT * FROM SS_categories ORDER BY name')->fetchAll();
$shelves = q('SELECT * FROM SS_shelf_locations ORDER BY floor, section, shelf_code')->fetchAll();
$title = 'Manage Books'; require __DIR__ . '/../includes/header.php';
?>
<h1>Manage Books</h1>
<form method="get"><label for="q">Search</label> <input id="q" name="q" value="<?= e($s) ?>"> <button type="submit">Search</button></form>
<table>
  <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Damaged / in repair</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['title']) ?></td><td><?= e($r['author']) ?></td><td><?= e($r['isbn']) ?></td><td><?= e($r['category']) ?></td><td><?= (int)$r['copies'] ?></td><td><?= (int)$r['damaged'] ?></td>
    <td><a href="<?= url('staff/book-edit.php?id=' . $r['id']) ?>">Edit</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7">No books.</td></tr><?php endif; ?>
  </tbody>
</table>
<h2>Add a book</h2>
<form method="post">
  <?= csrf() ?>
  <p><label for="title">Title</label><br><input id="title" name="title" required></p>
  <p><label for="author">Author</label><br><input id="author" name="author" required></p>
  <p><label for="isbn">ISBN</label><br><input id="isbn" name="isbn"></p>
  <p><label for="publisher">Publisher</label><br><input id="publisher" name="publisher"></p>
  <p><label for="edition">Edition</label><br><input id="edition" name="edition"></p>
  <p><label for="pub_year">Year published</label><br><input id="pub_year" type="number" name="pub_year" min="1000" max="<?= date('Y') + 1 ?>"></p>
  <p><label for="category_id">Category</label><br><select id="category_id" name="category_id"><option value="">None</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></p>
  <p><label for="description">Description</label><br><textarea id="description" name="description" rows="3"></textarea></p>
  <p><label for="price">Replacement cost (charged for lost or unrecoverable books)</label><br><input id="price" type="number" step="0.01" min="0" name="price"></p>
  <p><label for="copies">Number of copies to add</label><br><input id="copies" type="number" name="copies" min="0" max="50" value="1"></p>
  <p><label for="shelf_id">Shelf location</label><br><select id="shelf_id" name="shelf_id"><option value="">None</option>
    <?php foreach ($shelves as $sh): ?><option value="<?= $sh['id'] ?>"><?= e("{$sh['floor']} - {$sh['section']} ({$sh['shelf_code']})") ?></option><?php endforeach; ?></select></p>
  <button type="submit">Add book</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
