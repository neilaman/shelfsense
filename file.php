<?php
// Serves an uploaded photo only to people on the ticket and library staff.
require __DIR__ . '/includes/bootstrap.php';
$me = user();
$a = q('SELECT * FROM SS_attachments WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
$ok = false;
if ($a) {
    if (is_staff()) $ok = true;
    elseif ($a['entity_type'] === 'report') {
        $t = q('SELECT reporter_id, responsible_id, charge_status FROM SS_damage_reports WHERE id=?', [$a['entity_id']])->fetch();
        $ok = $t && ($t['reporter_id'] == $me['id'] || ($t['responsible_id'] && $t['responsible_id'] == $me['id'] && charge_released($t['charge_status'])));
    } else {
        $t = q('SELECT requester_id FROM SS_book_requests WHERE id=?', [$a['entity_id']])->fetch();
        $ok = $t && $t['requester_id'] == $me['id'];
    }
}
$path = $a ? UPLOAD_DIR . basename($a['file_path']) : '';
if (!$ok || !is_file($path)) { http_response_code(404); exit('Not found.'); }
header('Content-Type: ' . $a['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . rawurlencode($a['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
