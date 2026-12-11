<?php
$title = 'Catalog';
require __DIR__ . '/includes/header.php';
$s = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
$w = ['1=1']; $a = [];
if ($s !== '') { $w[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)'; array_push($a, "%$s%", "%$s%", "%$s%"); }
if ($cat) { $w[] = 'b.category_id=?'; $a[] = $cat; }
$where = implode(' AND ', $w);
$total = q("SELECT COUNT(*) FROM SS_books b WHERE $where", $a)->fetchColumn();
$rows = q("SELECT b.*, c.name AS category,
  (SELECT COUNT(*) FROM SS_book_copies WHERE book_id=b.id) AS copies,
  (SELECT COUNT(*) FROM SS_book_copies WHERE book_id=b.id AND status='available') AS avail
  FROM SS_books b LEFT JOIN SS_categories c ON c.id=b.category_id WHERE $where ORDER BY b.title LIMIT $per OFFSET " . (($page - 1) * $per), $a)->fetchAll();
$cats = q('SELECT * FROM SS_categories ORDER BY name')->fetchAll();
$pages = max(1, ceil($total / $per));
?>
<h1>Book Catalog</h1>
<form method="get" role="search">
  <label for="q">Search</label> <input id="q" type="search" name="q" value="<?= e($s) ?>" placeholder="Title, author, or ISBN">
  <label for="cat">Category</label>
  <select id="cat" name="cat"><option value="0">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <button type="submit">Search</button>
</form>
<p><?= (int)$total ?> result(s)</p>
<table>
  <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Copies available</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= url('book.php?id=' . $r['id']) ?>"><?= e($r['title']) ?></a></td>
      <td><?= e($r['author']) ?></td><td><?= e($r['category']) ?></td>
      <td><?= (int)$r['avail'] ?> of <?= (int)$r['copies'] ?></td>
      <td><a href="<?= url('book.php?id=' . $r['id']) ?>">View</a></td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5">No books found.</td></tr><?php endif; ?>
  </tbody>
</table>
<nav aria-label="Pages">
  <?php if ($page > 1): ?><a href="?q=<?= urlencode($s) ?>&cat=<?= $cat ?>&page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
  Page <?= $page ?> of <?= $pages ?>
  <?php if ($page < $pages): ?><a href="?q=<?= urlencode($s) ?>&cat=<?= $cat ?>&page=<?= $page + 1 ?>">Next</a><?php endif; ?>
</nav>
<?php require __DIR__ . '/includes/footer.php'; ?>
