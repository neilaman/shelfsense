<?php
$title = 'FAQ'; require __DIR__ . '/includes/header.php';
$faqs = q('SELECT * FROM SS_faqs WHERE is_published=1 ORDER BY sort_order, id')->fetchAll();
?>
<h1>Frequently Asked Questions</h1>
<?php foreach ($faqs as $f): ?>
<details><summary><?= e($f['question']) ?></summary><p><?= nl2br(e($f['answer'])) ?></p></details>
<?php endforeach; ?>
<p>Still stuck? <a href="<?= url('contact.php') ?>">Contact us</a>.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
