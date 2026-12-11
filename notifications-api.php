<?php
// JSON endpoint for the notification popup (list, count, mark read).
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

$me = user();
if (!$me) out(['error' => 'login'], 401);
$uid = (int)$me['id'];
$unread = fn() => (int)q('SELECT COUNT(*) FROM SS_notifications WHERE user_id=? AND is_read=0', [$uid])->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $tok)) out(['error' => 'csrf'], 403);
    $act = $_POST['action'] ?? '';
    if ($act === 'read') q('UPDATE SS_notifications SET is_read=1 WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $uid]);
    elseif ($act === 'read_all') q('UPDATE SS_notifications SET is_read=1 WHERE user_id=?', [$uid]);
    else out(['error' => 'action'], 400);
    out(['ok' => true, 'unread' => $unread()]);
}

if (($_GET['action'] ?? '') === 'count') out(['unread' => $unread()]);

$rows = q("SELECT n.id, n.message, n.is_read, n.entity_type, n.entity_id, TIMESTAMPDIFF(SECOND, n.created_at, NOW()) AS ago,
           COALESCE(dr.ticket_no, br.ticket_no) AS ticket_no, COALESCE(dr.status, br.status) AS status, COALESCE(b.title, br.title) AS subject
           FROM SS_notifications n
           LEFT JOIN SS_damage_reports dr ON n.entity_type='report' AND dr.id=n.entity_id
           LEFT JOIN SS_books b ON b.id=dr.book_id
           LEFT JOIN SS_book_requests br ON n.entity_type='request' AND br.id=n.entity_id
           WHERE n.user_id=? ORDER BY n.created_at DESC, n.id DESC LIMIT 15", [$uid])->fetchAll();
$items = [];
foreach ($rows as $r) {
    $items[] = [
        'id' => (int)$r['id'], 'message' => $r['message'], 'is_read' => (bool)$r['is_read'], 'ago' => (int)$r['ago'],
        'type' => $r['entity_type'], 'ticket_no' => $r['ticket_no'], 'subject' => $r['subject'],
        'status' => $r['status'], 'status_label' => $r['status'] ? label($r['status']) : null, 'status_class' => $r['status'] ? status_class($r['status']) : null,
        'url' => $r['entity_type'] ? url("ticket.php?type={$r['entity_type']}&id={$r['entity_id']}#thread") : null,
    ];
}
out(['unread' => $unread(), 'items' => $items]);
