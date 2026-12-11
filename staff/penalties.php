<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('librarian', 'admin');
check_csrf();
$admin = user()['role'] === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) { http_response_code(403); die('Only administrators can change the penalty schedule.'); }
    $act = post('action');
    try {
        if ($act === 'type_save') {
            q('UPDATE SS_damage_types SET name=?, description=?, base_fee=?, charge_mode=? WHERE id=?', [post('name'), post('description') ?: null, max(0, (float)post('base_fee')), post('charge_mode') === 'replacement' ? 'replacement' : 'fixed', (int)post('id')]);
            flash('Damage type saved.');
        } elseif ($act === 'type_add' && post('name') !== '') {
            q('INSERT INTO SS_damage_types(name,description,base_fee,charge_mode) VALUES(?,?,?,?)', [post('name'), post('description') ?: null, max(0, (float)post('base_fee')), post('charge_mode') === 'replacement' ? 'replacement' : 'fixed']);
            flash('Damage type added.');
        } elseif ($act === 'type_delete') {
            q('DELETE FROM SS_damage_types WHERE id=?', [(int)post('id')]);
            flash('Damage type deleted.');
        } elseif ($act === 'sev_save') {
            q('UPDATE SS_severity_levels SET multiplier=?, description=? WHERE severity=?', [max(0, (float)post('multiplier')), post('description') ?: null, post('severity')]);
            flash('Severity level saved.');
        } elseif ($act === 'settings') {
            foreach (['currency' => post('currency') ?: '₱', 'repeat_step' => max(0, (float)post('repeat_step')), 'repeat_cap' => max(0, (float)post('repeat_cap'))] as $k => $v)
                q('INSERT INTO SS_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$k, (string)$v]);
            flash('Repeat-offense rule saved.');
        }
        log_action('penalty_schedule', $act);
    } catch (PDOException $ex) {
        flash('Could not do that. The damage type may be used by existing reports, or the name is duplicated.');
    }
    redirect('staff/penalties.php');
}
$types = q('SELECT * FROM SS_damage_types ORDER BY charge_mode, base_fee, name')->fetchAll();
$sev = severity_levels();
$title = 'Penalty Schedule'; require __DIR__ . '/../includes/header.php';
$dis = $admin ? '' : ' disabled';
?>
<h1>Penalty Schedule</h1>
<p>Fee = base fee x severity multiplier x repeat factor. Lost or unrecoverable types use the book's replacement cost plus the processing fee. <?= $admin ? '' : 'Only administrators can change this schedule.' ?> Students see the same table on <a href="<?= url('fees.php') ?>">Fees &amp; Penalties</a>.</p>

<section id="types"><h2>Base fee by damage type</h2>
  <table>
    <thead><tr><th>Name</th><th>Description</th><th>Base fee</th><th>Charge mode</th><?php if ($admin): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($types as $t): $f = 'ty' . $t['id']; ?>
      <tr>
        <td><input name="name" form="<?= $f ?>" value="<?= e($t['name']) ?>" aria-label="Name"<?= $dis ?>></td>
        <td><input name="description" form="<?= $f ?>" value="<?= e($t['description']) ?>" aria-label="Description"<?= $dis ?>></td>
        <td><input name="base_fee" form="<?= $f ?>" type="number" step="0.01" min="0" value="<?= e($t['base_fee']) ?>" aria-label="Base fee"<?= $dis ?>></td>
        <td><select name="charge_mode" form="<?= $f ?>" aria-label="Charge mode"<?= $dis ?>><option value="fixed" <?= $t['charge_mode'] === 'fixed' ? 'selected' : '' ?>>Base x severity</option><option value="replacement" <?= $t['charge_mode'] === 'replacement' ? 'selected' : '' ?>>Replacement cost + fee</option></select></td>
        <?php if ($admin): ?><td>
          <form id="<?= $f ?>" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"></form>
          <button type="submit" name="action" value="type_save" form="<?= $f ?>">Save</button>
          <button type="submit" name="action" value="type_delete" form="<?= $f ?>" onclick="return confirm('Delete this damage type?')">Delete</button>
        </td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($admin): ?>
  <h3>Add a damage type</h3>
  <form method="post"><?= csrf() ?><input type="hidden" name="action" value="type_add">
    <p><label for="n_name">Name</label><br><input id="n_name" name="name" required></p>
    <p><label for="n_desc">Description</label><br><input id="n_desc" name="description"></p>
    <p><label for="n_fee">Base fee</label><br><input id="n_fee" type="number" step="0.01" min="0" name="base_fee" value="0.00"></p>
    <p><label for="n_mode">Charge mode</label><br><select id="n_mode" name="charge_mode"><option value="fixed">Base x severity</option><option value="replacement">Replacement cost + fee</option></select></p>
    <button type="submit">Add</button>
  </form>
  <?php endif; ?>
</section>

<section id="severity"><h2>Severity multipliers</h2>
  <table>
    <thead><tr><th>Level</th><th>Multiplier</th><th>Meaning</th><?php if ($admin): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($sev as $k => $lv): $f = 'sv' . $k; ?>
      <tr><td><?= e($lv['label']) ?></td>
        <td><input name="multiplier" form="<?= $f ?>" type="number" step="0.01" min="0" value="<?= e($lv['multiplier']) ?>" aria-label="Multiplier"<?= $dis ?>></td>
        <td><input name="description" form="<?= $f ?>" value="<?= e($lv['description']) ?>" aria-label="Meaning"<?= $dis ?>></td>
        <?php if ($admin): ?><td><form id="<?= $f ?>" method="post"><?= csrf() ?><input type="hidden" name="severity" value="<?= e($k) ?>"></form><button type="submit" name="action" value="sev_save" form="<?= $f ?>">Save</button></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section id="repeat"><h2>Repeat offenses and currency</h2>
  <form method="post"><?= csrf() ?><input type="hidden" name="action" value="settings">
    <p><label for="repeat_step">Extra % per earlier charged offense</label><br><input id="repeat_step" type="number" step="0.01" min="0" name="repeat_step" value="<?= e(setting('repeat_step', 25)) ?>"<?= $dis ?>></p>
    <p><label for="repeat_cap">Maximum extra % (cap)</label><br><input id="repeat_cap" type="number" step="0.01" min="0" name="repeat_cap" value="<?= e(setting('repeat_cap', 100)) ?>"<?= $dis ?>></p>
    <p><label for="currency">Currency symbol</label><br><input id="currency" name="currency" maxlength="5" value="<?= e(setting('currency', '₱')) ?>"<?= $dis ?>></p>
    <?php if ($admin): ?><button type="submit">Save</button><?php endif; ?>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
