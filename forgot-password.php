<?php
require __DIR__ . '/includes/bootstrap.php';
check_csrf();
$link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = q('SELECT id FROM SS_users WHERE email=?', [post('email')])->fetch();
    if ($u) {
        $token = bin2hex(random_bytes(32));
        q('INSERT INTO SS_password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))', [$u['id'], hash('sha256', $token)]);
        // TODO: email this link with PHPMailer once a mail server is set up.
        if (APP_DEBUG) $link = url('reset-password.php?token=' . $token);
    }
    flash('If that email is registered, a reset link has been sent.');
}
$title = 'Forgot password'; require __DIR__ . '/includes/header.php';
?>
<h1>Forgot your password?</h1>
<form method="post">
  <?= csrf() ?>
  <p><label for="email">Email</label><br><input id="email" type="email" name="email" required></p>
  <button type="submit">Send reset link</button>
</form>
<?php if ($link): ?><p>Debug mode (no mail server): <a href="<?= e($link) ?>">reset link</a></p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
