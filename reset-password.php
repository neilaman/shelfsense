<?php
require __DIR__ . '/includes/bootstrap.php';
check_csrf();
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$r = q('SELECT * FROM SS_password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)])->fetch();
if ($r && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strlen($_POST['password'] ?? '') >= 8 && $_POST['password'] === ($_POST['password2'] ?? '')) {
        q('UPDATE SS_users SET password_hash=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $r['user_id']]);
        q('UPDATE SS_password_resets SET used_at=NOW() WHERE id=?', [$r['id']]);
        flash('Password updated. Log in with your new password.');
        redirect('login.php');
    }
    flash('Passwords must match and be at least 8 characters.');
}
$title = 'Reset password'; require __DIR__ . '/includes/header.php';
?>
<h1>Reset password</h1>
<?php if (!$r): ?><p>This reset link is invalid or expired. <a href="<?= url('forgot-password.php') ?>">Request a new one</a>.</p>
<?php else: ?>
<form method="post">
  <?= csrf() ?><input type="hidden" name="token" value="<?= e($token) ?>">
  <p><label for="password">New password</label><br><input id="password" type="password" name="password" required></p>
  <p><label for="password2">Confirm new password</label><br><input id="password2" type="password" name="password2" required></p>
  <button type="submit">Update password</button>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
