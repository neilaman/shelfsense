<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('status'), ['new', 'read', 'replied'])) {
    q('UPDATE SS_contact_messages SET status=? WHERE id=?', [post('status'), (int)post('id')]);
    redirect('staff/messages.php');
}
$rows = q('SELECT * FROM SS_contact_messages ORDER BY created_at DESC LIMIT 200')->fetchAll();
$title = 'Messages'; require __DIR__ . '/../includes/header.php';
?>
<h1>Contact Messages</h1>
<?php foreach ($rows as $m): ?>
<article>
  <h2><?= e($m['subject']) ?> [<?= e(label($m['status'])) ?>]</h2>
  <p>From <?= e($m['name']) ?> (<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>) on <?= e($m['created_at']) ?></p>
  <p><?= nl2br(e($m['message'])) ?></p>
  <form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $m['id'] ?>">
    <label for="s<?= $m['id'] ?>">Mark as</label>
    <select id="s<?= $m['id'] ?>" name="status"><?php foreach (['new', 'read', 'replied'] as $x): ?><option value="<?= $x ?>" <?= $m['status'] === $x ? 'selected' : '' ?>><?= label($x) ?></option><?php endforeach; ?></select>
    <button type="submit">Update</button></form>
</article>
<?php endforeach; if (!$rows): ?><p>No messages.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
