<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
check_csrf();
$keys = ['school_name' => 'School name', 'library_name' => 'Library name', 'address' => 'Address', 'email' => 'Contact email', 'phone' => 'Phone', 'hours' => 'Opening hours'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($keys as $k => $l) q('INSERT INTO SS_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$k, post($k)]);
    log_action('settings_updated');
    flash('Settings saved.');
    redirect('staff/settings.php');
}
$title = 'Settings'; require __DIR__ . '/../includes/header.php';
?>
<h1>Site Settings</h1>
<form method="post">
  <?= csrf() ?>
  <?php foreach ($keys as $k => $l): ?><p><label for="<?= $k ?>"><?= e($l) ?></label><br><input id="<?= $k ?>" name="<?= $k ?>" value="<?= e(setting($k)) ?>"></p><?php endforeach; ?>
  <button type="submit">Save settings</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
