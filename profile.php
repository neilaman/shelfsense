<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
check_csrf();
$me = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'password') {
        if (!password_verify($_POST['current'] ?? '', $me['password_hash'])) flash('Current password is wrong.');
        elseif (strlen($_POST['new'] ?? '') < 8 || $_POST['new'] !== ($_POST['new2'] ?? '')) flash('New passwords must match and be at least 8 characters.');
        else { q('UPDATE SS_users SET password_hash=? WHERE id=?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $me['id']]); log_action('password_changed'); flash('Password changed.'); }
    } elseif (post('first_name') && post('last_name')) {
        q('UPDATE SS_users SET first_name=?, last_name=?, phone=?, department_id=? WHERE id=?', [post('first_name'), post('last_name'), post('phone') ?: null, (int)post('department_id') ?: null, $me['id']]);
        flash('Profile updated.');
    }
    redirect('profile.php');
}
$depts = q('SELECT * FROM SS_departments ORDER BY name')->fetchAll();
$title = 'Profile'; require __DIR__ . '/includes/header.php';
?>
<h1>My Profile</h1>
<p>Account ID: <?= e($me['school_id']) ?> | Email: <?= e($me['email']) ?> | Role: <?= e(role_label($me['role'])) ?></p>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="profile">
  <p><label for="first_name">First name</label><br><input id="first_name" name="first_name" required value="<?= e($me['first_name']) ?>"></p>
  <p><label for="last_name">Last name</label><br><input id="last_name" name="last_name" required value="<?= e($me['last_name']) ?>"></p>
  <p><label for="phone">Phone</label><br><input id="phone" name="phone" value="<?= e($me['phone']) ?>"></p>
  <p><label for="department_id">Department</label><br><select id="department_id" name="department_id"><option value="">None</option>
    <?php foreach ($depts as $d): ?><option value="<?= $d['id'] ?>" <?= $me['department_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></p>
  <button type="submit">Save profile</button>
</form>
<h2>Change password</h2>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="password">
  <p><label for="current">Current password</label><br><input id="current" type="password" name="current" required></p>
  <p><label for="new">New password</label><br><input id="new" type="password" name="new" required></p>
  <p><label for="new2">Confirm new password</label><br><input id="new2" type="password" name="new2" required></p>
  <button type="submit">Change password</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
