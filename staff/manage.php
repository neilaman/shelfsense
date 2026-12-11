<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
check_csrf();
// Generic add/edit/delete for the small lookup and content tables.
$T = [
    'categories'      => ['Book categories',  ['name' => 'Name']],
    'departments'     => ['Departments',      ['name' => 'Name']],
    'shelf_locations' => ['Shelf locations',  ['floor' => 'Floor', 'section' => 'Section', 'shelf_code' => 'Shelf code']],
    'faqs'            => ['FAQs',             ['question' => 'Question', 'answer' => 'Answer', 'sort_order' => 'Order', 'is_published' => 'Published (1 or 0)']],
    'announcements'   => ['Announcements',    ['title' => 'Title', 'body' => 'Body', 'is_published' => 'Published (1 or 0)']],
];
$t = $_GET['t'] ?? 'categories';
if (!isset($T[$t])) $t = 'categories';
[$name, $fields] = $T[$t];
$cols = array_keys($fields);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action'); $rid = (int)post('id');
    $vals = array_map(fn($c) => post($c), $cols);
    try {
        if ($act === 'add' && $vals[0] !== '') {
            q("INSERT INTO SS_$t(" . implode(',', $cols) . ') VALUES(' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
            flash('Added.');
        } elseif ($act === 'save') {
            q("UPDATE SS_$t SET " . implode(',', array_map(fn($c) => "$c=?", $cols)) . ' WHERE id=?', [...$vals, $rid]);
            flash('Saved.');
        } elseif ($act === 'delete') {
            q("DELETE FROM SS_$t WHERE id=?", [$rid]);
            flash('Deleted.');
        }
        log_action("manage_$t", "$act #$rid");
    } catch (PDOException $ex) {
        flash('Could not do that. The item may be in use or a value is duplicated.');
    }
    redirect("staff/manage.php?t=$t");
}
$rows = q("SELECT * FROM SS_$t ORDER BY id")->fetchAll();
$title = $name; require __DIR__ . '/../includes/header.php';
?>
<h1>Content &amp; Lists</h1>
<p>
<?php foreach ($T as $k => $v): ?><a href="<?= url("staff/manage.php?t=$k") ?>"><?= $k === $t ? '<strong>' . e($v[0]) . '</strong>' : e($v[0]) ?></a> | <?php endforeach; ?>
</p>
<h2><?= e($name) ?></h2>
<table>
  <thead><tr><?php foreach ($fields as $l): ?><th><?= e($l) ?></th><?php endforeach; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
    <?php foreach ($cols as $c): ?><td><input name="<?= $c ?>" form="f<?= $r['id'] ?>" value="<?= e($r[$c]) ?>" aria-label="<?= e($fields[$c]) ?>"></td><?php endforeach; ?>
    <td>
      <form id="f<?= $r['id'] ?>" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"></form>
      <button type="submit" name="action" value="save" form="f<?= $r['id'] ?>">Save</button>
      <button type="submit" name="action" value="delete" form="f<?= $r['id'] ?>" onclick="return confirm('Delete this item?')">Delete</button>
    </td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($cols) + 1 ?>">Nothing yet.</td></tr><?php endif; ?>
  </tbody>
</table>
<h3>Add new</h3>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="add">
  <?php foreach ($fields as $c => $l): ?><p><label for="n_<?= $c ?>"><?= e($l) ?></label><br><input id="n_<?= $c ?>" name="<?= $c ?>" <?= $c === $cols[0] ? 'required' : '' ?>></p><?php endforeach; ?>
  <button type="submit">Add</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
