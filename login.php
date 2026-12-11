<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('dashboard.php');
check_csrf();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = q('SELECT * FROM SS_users WHERE email=? OR school_id=?', [post('login'), post('login')])->fetch();
    if ($u && $u['status'] === 'suspended') $err = 'This account is suspended. Contact the library.';
    elseif ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        q('UPDATE SS_users SET last_login_at=NOW() WHERE id=?', [$u['id']]);
        log_action('login');
        $next = $_SESSION['next'] ?? ''; unset($_SESSION['next']);
        if ($next && strpos($next, BASE_URL) === 0 && strpos($next, '//') === false) { header('Location: ' . $next); exit; }
        redirect('dashboard.php');
    } else $err = 'Wrong email/ID or password.';
}
$title = 'Log in'; require __DIR__ . '/includes/header.php';
?>
<h1>Log in</h1>
<p>ShelfSense is for the students and faculty of <?= e(setting('school_name')) ?>. Log in with your school account, or register if you do not have one yet.</p>
<?php if ($err): ?><p role="alert"><?= e($err) ?></p><?php endif; ?>
<form method="post">
  <?= csrf() ?>
  <p><label for="login">Email or account ID</label><br><input id="login" name="login" required autofocus></p>
  <p><label for="password">Password</label><br><input id="password" type="password" name="password" required></p>
  <button type="submit">Log in</button>
</form>
<p><a href="<?= url('forgot-password.php') ?>">Forgot your password?</a></p>
<p>No account? <a href="<?= url('register.php') ?>">Register</a></p>
<p>Locked out or suspended? Email the library at <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
