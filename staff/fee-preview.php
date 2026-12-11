<?php
// Live fee total for the librarian's review form (JSON). Uses the same computation as saving.
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (!is_staff()) out(['error' => 'staff only'], 403);
$t = q('SELECT id, book_id, damage_type_id, severity, responsible_id FROM SS_damage_reports WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$t) out(['error' => 'not found'], 404);

$dt = (int)($_GET['damage_type_id'] ?? 0);
if (q('SELECT 1 FROM SS_damage_types WHERE id=?', [$dt])->fetch()) $t['damage_type_id'] = $dt;
$sev = $_GET['severity'] ?? '';
$t['severity'] = in_array($sev, ['minor', 'moderate', 'severe'], true) ? $sev : null;

$sid = trim($_GET['sid'] ?? ''); $t['responsible_id'] = null; $note = '';
if ($sid === '') $note = "Add the charged person's account ID to include repeat offenses.";
else {
    $u = q('SELECT id FROM SS_users WHERE school_id=?', [$sid])->fetch();
    if ($u) $t['responsible_id'] = $u['id']; else $note = 'No user has that account ID.';
}
$bd = compute_fee($t);
if ($t['responsible_id']) {
    $pct = rtrim(rtrim(number_format($bd['rep_pct'], 2), '0'), '.');
    $note = $bd['prior'] > 0 ? "Repeat offense: {$bd['prior']} earlier charged report(s), +{$pct}%." : 'No earlier charges for this person.';
}
if ($bd['replacement'] && $bd['price'] <= 0) $note = trim($note . ' No replacement cost is set for this book (Staff > Books).');
out(['ready' => $bd['ready'], 'total' => money($bd['total']), 'amount' => $bd['total'], 'formula' => fee_formula($bd), 'note' => $note]);
