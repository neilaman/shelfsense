<?php
require __DIR__ . '/includes/bootstrap.php';
check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('name') && filter_var(post('email'), FILTER_VALIDATE_EMAIL) && post('subject') && post('message')) {
        q('INSERT INTO SS_contact_messages(name,email,subject,message) VALUES(?,?,?,?)', [post('name'), post('email'), post('subject'), post('message')]);
        flash('Message sent. The library will get back to you.');
        redirect('contact.php');
    }
    flash('Please fill in every field with a valid email.');
}
$title = 'Contact'; require __DIR__ . '/includes/header.php';
?>
<h1>Contact Us</h1>
<address><?= e(setting('library_name')) ?><br><?= e(setting('address')) ?><br><?= e(setting('phone')) ?><br><?= e(setting('email')) ?></address>
<p>Hours: <?= e(setting('hours')) ?></p>
<form method="post">
  <?= csrf() ?>
  <p><label for="name">Name</label><br><input id="name" name="name" required value="<?= e(user() ? user()['first_name'] . ' ' . user()['last_name'] : '') ?>"></p>
  <p><label for="email">Email</label><br><input id="email" type="email" name="email" required value="<?= e(user()['email'] ?? '') ?>"></p>
  <p><label for="subject">Subject</label><br><input id="subject" name="subject" required></p>
  <p><label for="message">Message</label><br><textarea id="message" name="message" rows="6" required></textarea></p>
  <button type="submit">Send message</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
