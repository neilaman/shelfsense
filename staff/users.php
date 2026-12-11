<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
check_csrf();
$me = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'update') {
        $uid = (int)post('uid');
        if ($uid === (int)$me['id']) flash('You cannot change your own role or status here.');
        else {
            q('UPDATE SS_users SET role=?, status=? WHERE id=?', [in_array(post('role'), ['student', 'faculty', 'librarian', 'admin']) ? post('role') : 'student', post('status') === 'suspended' ? 'suspended' : 'active', $uid]);
            log_action('user_updated', "#$uid role=" . post('role') . ' status=' . post('status'));
            flash('User updated.');
        }
    } elseif (post('action') === 'create') {
        if (post('school_id') && post('first_name') && post('last_name') && filter_var(post('email'), FILTER_VALIDATE_EMAIL) && strlen($_POST['password'] ?? '') >= 8
            && !q('SELECT 1 FROM SS_users WHERE email=? OR school_id=?', [post('email'), post('school_id')])->fetch()) {
            q('INSERT INTO SS_users(school_id,first_name,last_name,email,password_hash,role) VALUES(?,?,?,?,?,?)',
              [post('school_id'), post('first_name'), post('last_name'), post('email'), password_hash($_POST['password'], PASSWORD_DEFAULT), in_array(post('role'), ['student', 'faculty', 'librarian', 'admin']) ? post('role') : 'student']);
            log_action('user_created', post('email'));
            flash('User created.');
        } else flash('Check the form: all fields required, unique email/ID, password 8+ characters.');
    }
    redirect('staff/users.php');
}
$s = trim($_GET['q'] ?? ''); $role = $_GET['role'] ?? '';
$w = '(school_id LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)'; $a = array_fill(0, 4, "%$s%");
if (in_array($role, ['student', 'faculty', 'librarian', 'admin'])) { $w .= ' AND role=?'; $a[] = $role; }
$rows = q("SELECT * FROM SS_users WHERE $w ORDER BY created_at DESC LIMIT 200", $a)->fetchAll();
$title = 'Users'; require __DIR__ . '/../includes/header.php';
?>
<h1>Users</h1>
<form method="get">
  <label for="q">Search</label> <input id="q" name="q" value="<?= e($s) ?>">
  <label for="role">Role</label> <select id="role" name="role"><option value="">All</option><?php foreach (['student', 'faculty', 'librarian', 'admin'] as $x): ?><option value="<?= $x ?>" <?= $role === $x ? 'selected' : '' ?>><?= role_label($x) ?></option><?php endforeach; ?></select>
  <button type="submit">Filter</button>
</form>
<table>
  <thead><tr><th>Account ID</th><th>Name</th><th>Email</th><th>Last login</th><th>Role</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['school_id']) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['last_login_at'] ?: 'Never') ?></td>
      <td><select name="role" form="uf<?= $r['id'] ?>" aria-label="Role"><?php foreach (['student', 'faculty', 'librarian', 'admin'] as $x): ?><option value="<?= $x ?>" <?= $r['role'] === $x ? 'selected' : '' ?>><?= role_label($x) ?></option><?php endforeach; ?></select></td>
      <td><select name="status" form="uf<?= $r['id'] ?>" aria-label="Status"><option value="active" <?= $r['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $r['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option></select></td>
      <td><form id="uf<?= $r['id'] ?>" method="post"><?= csrf() ?><input type="hidden" name="action" value="update"><input type="hidden" name="uid" value="<?= $r['id'] ?>"></form><button type="submit" form="uf<?= $r['id'] ?>">Save</button></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<h2>Create a user</h2>
<form method="post">
  <?= csrf() ?><input type="hidden" name="action" value="create">
  <p><label for="school_id">Account ID</label><br><input id="school_id" name="school_id" required></p>
  <p><label for="first_name">First name</label><br><input id="first_name" name="first_name" required></p>
  <p><label for="last_name">Last name</label><br><input id="last_name" name="last_name" required></p>
  <p><label for="email">Email</label><br><input id="email" type="email" name="email" required></p>
  <p><label for="crole">Role</label><br><select id="crole" name="role"><option value="student">Student</option><option value="faculty">Faculty</option><option value="librarian">Librarian</option><option value="admin">Admin</option></select></p>
  <p><label for="password">Temporary password</label><br><input id="password" type="password" name="password" required></p>
  <button type="submit">Create user</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
