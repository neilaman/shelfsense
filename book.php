<?php
$title = 'Book Details';
require __DIR__ . '/includes/header.php';
$b = q('SELECT b.*, c.name AS category FROM SS_books b LEFT JOIN SS_categories c ON c.id=b.category_id WHERE b.id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$b) { http_response_code(404); die('Book not found.'); }
$copies = q('SELECT bc.*, s.floor, s.section, s.shelf_code FROM SS_book_copies bc LEFT JOIN SS_shelf_locations s ON s.id=bc.shelf_location_id WHERE bc.book_id=? ORDER BY bc.accession_no', [$b['id']])->fetchAll();
?>
<p><a href="<?= url('catalog.php') ?>">&larr; Back to catalog</a></p>
<h1><?= e($b['title']) ?></h1>
<dl>
  <dt>Author</dt><dd><?= e($b['author']) ?></dd>
  <dt>Category</dt><dd><?= e($b['category']) ?></dd>
  <dt>Publisher</dt><dd><?= e($b['publisher']) ?> <?= e($b['edition']) ?> <?= e($b['pub_year']) ?></dd>
  <dt>ISBN</dt><dd><?= e($b['isbn']) ?></dd>
</dl>
<p><?= nl2br(e($b['description'])) ?></p>
<p><a href="<?= url('report-new.php?book=' . $b['id']) ?>">Report damage on this book</a></p>
<h2>Copies</h2>
<table>
  <thead><tr><th>Accession no.</th><th>Location</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($copies as $c): ?>
    <tr>
      <td><?= e($c['accession_no']) ?></td>
      <td><?= e(trim("{$c['floor']} floor, {$c['section']} ({$c['shelf_code']})", ' ,()')) ?></td>
      <td><?= e(label($c['status'])) ?></td>
      <td><a href="<?= url('report-new.php?book=' . $b['id'] . '&copy=' . urlencode($c['accession_no'])) ?>">Report damage</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p><a href="<?= url('request-new.php?type=additional_copy&book=' . $b['id']) ?>">Request another copy of this book</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
