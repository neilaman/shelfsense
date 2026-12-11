<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('dashboard.php');
check_csrf();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['school_id', 'first_name', 'last_name'] as $f) if (!post($f)) $err[] = 'Fill in all required fields.';
    if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    if (strlen($_POST['password'] ?? '') < 8) $err[] = 'Password must be at least 8 characters.';
    if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) $err[] = 'Passwords do not match.';
    if (q('SELECT 1 FROM SS_users WHERE email=? OR school_id=?', [post('email'), post('school_id')])->fetch()) $err[] = 'That email or account ID is already registered.';
    if (!$err) {
        $role = post('role') === 'faculty' ? 'faculty' : 'student';
        q('INSERT INTO SS_users(school_id,first_name,last_name,email,password_hash,role,department_id,phone) VALUES(?,?,?,?,?,?,?,?)',
          [post('school_id'), post('first_name'), post('last_name'), post('email'), password_hash($_POST['password'], PASSWORD_DEFAULT), $role, (int)post('department_id') ?: null, post('phone') ?: null]);
        flash('Account created. You can log in now.');
        redirect('login.php');
    }
}
$depts = q('SELECT * FROM SS_departments ORDER BY name')->fetchAll();
$title = 'Register'; require __DIR__ . '/includes/header.php';
?>
<h1>Create an account</h1>
<?php foreach (array_unique($err) as $m): ?><p role="alert"><?= e($m) ?></p><?php endforeach; ?>
<form method="post">
  <?= csrf() ?>
  <p><label for="school_id">Account ID (your school ID number)</label><br><input id="school_id" name="school_id" required value="<?= e(post('school_id')) ?>"></p>
  <p><label for="first_name">First name</label><br><input id="first_name" name="first_name" required value="<?= e(post('first_name')) ?>"></p>
  <p><label for="last_name">Last name</label><br><input id="last_name" name="last_name" required value="<?= e(post('last_name')) ?>"></p>
  <p><label for="email">Email</label><br><input id="email" type="email" name="email" required value="<?= e(post('email')) ?>"></p>
  <p><label for="role">I am a</label><br>
    <select id="role" name="role"><option value="student"<?= post('role') !== 'faculty' ? ' selected' : '' ?>>Student</option><option value="faculty"<?= post('role') === 'faculty' ? ' selected' : '' ?>>Faculty (teacher)</option></select></p>
  <p><label for="department_id">Department</label><br>
    <select id="department_id" name="department_id"><option value="">Select</option>
    <?php foreach ($depts as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></p>
  <p><label for="phone">Phone (optional)</label><br><input id="phone" name="phone" value="<?= e(post('phone')) ?>"></p>
  <p><label for="password">Password (min. 8 characters)</label><br><input id="password" type="password" name="password" required></p>
  <p><label for="password2">Confirm password</label><br><input id="password2" type="password" name="password2" required></p>
  <button type="submit">Register</button>
</form>
<p>Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
