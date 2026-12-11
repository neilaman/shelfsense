<?php
$title = 'Fees & Penalties';
require __DIR__ . '/includes/header.php';
$types = q('SELECT * FROM SS_damage_types ORDER BY charge_mode, base_fee, name')->fetchAll();
$sev = severity_levels();
$step = (float)setting('repeat_step', 25); $cap = (float)setting('repeat_cap', 100);
$fmt = fn($n) => rtrim(rtrim(number_format((float)$n, 2), '0'), '.');
$ex = null;
foreach ($types as $t) if ($t['charge_mode'] === 'fixed' && $t['base_fee'] > 0) { $ex = $t; if ($t['name'] === 'Water damage') break; }
$exSev = isset($sev['moderate']) ? 'moderate' : array_key_first($sev);
?>
<h1>Fees &amp; Penalties</h1>
<section id="fee-intro">
  <p>Reporting damage you find is always free. A fee applies only to the person library staff find responsible for the damage or loss. The amount is worked out the same way for everyone.</p>
</section>

<section id="fee-formula" class="fee-box">
  <h2>How a fee is worked out</h2>
  <p class="fee-amount">Base fee &times; Severity &times; Repeat factor</p>
  <ol>
    <li><strong>Base fee:</strong> set by the type of damage (table below).</li>
    <li><strong>Severity:</strong> after reviewing the report, a librarian rates the damage Minor, Moderate, or Severe. Each level multiplies the base fee. You do not choose the severity yourself.</li>
    <li><strong>Computation:</strong> the librarian computes the fee. A charge appears on your ticket only after that review is done.</li>
    <li><strong>Repeat factor:</strong> each earlier charged offense adds <?= e($fmt($step)) ?>% to the fee, up to <?= e($fmt($cap)) ?>% extra.</li>
    <li><strong>Lost or unrecoverable books</strong> are charged the book's replacement cost plus a processing fee, then the repeat factor.</li>
  </ol>
  <?php if ($ex && isset($sev[$exSev])): $m = (float)$sev[$exSev]['multiplier']; $one = round($ex['base_fee'] * $m * (1 + min($cap, $step) / 100), 2); ?>
  <p><strong>Example:</strong> <?= e($ex['name']) ?>, <?= e(strtolower($sev[$exSev]['label'])) ?>: <?= e(money($ex['base_fee'])) ?> &times; <?= e($fmt($m)) ?> = <strong><?= e(money($ex['base_fee'] * $m)) ?></strong>.
     For a second offense: <?= e(money($ex['base_fee'] * $m)) ?> &times; <?= e(number_format(1 + min($cap, $step) / 100, 2)) ?> = <strong><?= e(money($one)) ?></strong>.</p>
  <?php endif; ?>
</section>

<section id="fee-types">
  <h2>Base fee by type of damage</h2>
  <table>
    <thead><tr><th>Type of damage</th><th>What it covers</th><th>Base fee</th><th>How it is charged</th></tr></thead>
    <tbody>
    <?php foreach ($types as $t): ?>
      <tr><td><?= e($t['name']) ?></td><td><?= e($t['description']) ?></td><td><?= e(money($t['base_fee'])) ?></td>
      <td><?= $t['charge_mode'] === 'replacement' ? 'Replacement cost + this processing fee' : 'Base fee &times; severity' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section id="fee-severity">
  <h2>Severity levels</h2>
  <table>
    <thead><tr><th>Level</th><th>Multiplier</th><th>Meaning</th></tr></thead>
    <tbody>
    <?php foreach ($sev as $k => $lv): ?>
      <tr><td><?= e($lv['label']) ?></td><td>&times; <?= e($fmt($lv['multiplier'])) ?></td><td><?= e($lv['description']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<section id="fee-process">
  <h2>What happens when a fee is applied</h2>
  <ol>
    <li>Staff review the ticket and decide who is responsible and how severe the damage is.</li>
    <li>The charged person is notified and sees the amount and its basis on the ticket.</li>
    <li>You can reply in the ticket's discussion if you think the charge is wrong. Staff can adjust or waive it, and must give a reason.</li>
    <li>Pay at the library. Staff mark the charge as paid and record the receipt number.</li>
  </ol>
  <p>See also the <a href="<?= url('policy.php?p=terms') ?>">Terms of Use</a>.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
