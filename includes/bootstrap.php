<?php
require __DIR__ . '/../config.php';
session_start();

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die(APP_DEBUG ? 'Database error: ' . $e->getMessage() : 'Service unavailable.');
}

const REPORT_STATUS  = ['submitted','under_review','assigned','in_repair','repaired','for_replacement','replaced','rejected','closed'];
const REQUEST_STATUS = ['submitted','under_review','approved','ordered','received','available','rejected','cancelled'];
const DONE_STATUS    = ['repaired','replaced','rejected','closed','available','cancelled'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function label($s) { return ucwords(str_replace('_', ' ', (string)$s)); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function q($sql, $args = []) { global $pdo; $st = $pdo->prepare($sql); $st->execute($args); return $st; }

function user() {
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? q("SELECT * FROM SS_users WHERE id=? AND status='active'", [$_SESSION['uid']])->fetch() : null;
        if (!$u) unset($_SESSION['uid']);
    }
    return $u ?: null;
}
function is_staff() { $u = user(); return $u && in_array($u['role'], ['librarian', 'admin']); }
function require_login() { if (!user()) { $_SESSION['next'] = $_SERVER['REQUEST_URI']; redirect('login.php'); } }
function require_role(...$roles) {
    require_login();
    if (!in_array(user()['role'], $roles)) { http_response_code(403); die('Access denied.'); }
}

function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Invalid form token. Go back and try again.');
}
function flash($m = null) {
    if ($m !== null) { $_SESSION['flash'] = $m; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function post($k, $d = '') { return trim($_POST[$k] ?? $d); }

function setting($k, $d = '') {
    static $s = null;
    if ($s === null) $s = q('SELECT setting_key, setting_value FROM SS_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $s[$k] ?? $d;
}
function log_action($action, $details = '') {
    q('INSERT INTO SS_audit_logs(user_id,action,details,ip_address) VALUES(?,?,?,?)', [user()['id'] ?? null, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}
function notify($uid, $msg, $type = null, $id = null) {
    q('INSERT INTO SS_notifications(user_id,entity_type,entity_id,message) VALUES(?,?,?,?)', [$uid, $type, $id, $msg]);
}
function notify_staff($msg, $type, $id) {
    foreach (q("SELECT id FROM SS_users WHERE role IN ('librarian','admin') AND status='active'")->fetchAll() as $s) notify($s['id'], $msg, $type, $id);
}
function ticket_no($prefix) { return $prefix . '-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3))); }

function upload_attachments($type, $id) {
    if (empty($_FILES['photos']['name'][0])) return;
    $ok = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $fi = new finfo(FILEINFO_MIME_TYPE);
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    foreach (array_slice($_FILES['photos']['tmp_name'], 0, 5) as $i => $tmp) {
        if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK || $_FILES['photos']['size'][$i] > MAX_UPLOAD) continue;
        $mime = $fi->file($tmp);
        if (!isset($ok[$mime])) continue;
        $name = bin2hex(random_bytes(8)) . '.' . $ok[$mime];
        if (move_uploaded_file($tmp, UPLOAD_DIR . $name)) {
            q('INSERT INTO SS_attachments(entity_type,entity_id,file_path,original_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?)',
              [$type, $id, $name, basename($_FILES['photos']['name'][$i]), $mime, $_FILES['photos']['size'][$i], user()['id']]);
        }
    }
}

// Changes a ticket's status, writes history, notifies the owner.
function change_status($type, $id, $new, $remarks = '') {
    $tbl = $type === 'report' ? 'SS_damage_reports' : 'SS_book_requests';
    $own = $type === 'report' ? 'reporter_id' : 'requester_id';
    $row = q("SELECT status, $own AS owner, ticket_no FROM $tbl WHERE id=?", [$id])->fetch();
    if (!$row || $row['status'] === $new) return;
    q("UPDATE $tbl SET status=?, resolved_at=" . (in_array($new, DONE_STATUS) ? 'NOW()' : 'NULL') . " WHERE id=?", [$new, $id]);
    q('INSERT INTO SS_status_history(entity_type,entity_id,old_status,new_status,remarks,changed_by) VALUES(?,?,?,?,?,?)',
      [$type, $id, $row['status'], $new, $remarks, user()['id']]);
    notify($row['owner'], $row['ticket_no'] . ' is now ' . label($new) . '.', $type, $id);
    log_action('status_change', "$type #$id {$row['status']} -> $new");
}

function add_copies($book_id, $n, $shelf_id) {
    for ($i = 0; $i < $n; $i++) {
        q('INSERT INTO SS_book_copies(book_id,accession_no,shelf_location_id) VALUES(?,?,?)', [$book_id, uniqid('T'), $shelf_id ?: null]);
        $cid = $GLOBALS['pdo']->lastInsertId();
        q('UPDATE SS_book_copies SET accession_no=? WHERE id=?', [sprintf('ACC-%06d', $cid), $cid]);
    }
}

// ---------- Fees and penalties ----------
// Format: fee = base fee (by damage type) x severity multiplier x repeat-offense factor.
// Lost/unrecoverable types ("replacement" mode) = book replacement cost + processing fee, then the repeat factor.
function money($n) { return setting('currency', '₱') . number_format((float)$n, 2); }

function severity_levels() {
    static $s = null;
    if ($s === null) $s = q('SELECT severity, label, multiplier, description FROM SS_severity_levels ORDER BY multiplier')->fetchAll(PDO::FETCH_UNIQUE);
    return $s;
}

function compute_fee($t) { // $t needs: id, book_id, damage_type_id, severity (null until a librarian rates it), responsible_id (may be null)
    $dt = q('SELECT * FROM SS_damage_types WHERE id=?', [$t['damage_type_id']])->fetch();
    $replacement = $dt['charge_mode'] === 'replacement';
    $sevRow = !empty($t['severity']) ? (severity_levels()[$t['severity']] ?? null) : null;
    $sev = $sevRow ? (float)$sevRow['multiplier'] : 1.0;
    $ready = $replacement || $sevRow !== null; // a fixed-fee type cannot be computed until severity is rated
    $price = (float)q('SELECT price FROM SS_books WHERE id=?', [$t['book_id']])->fetchColumn();
    $prior = 0;
    if (!empty($t['responsible_id'])) {
        $prior = (int)q("SELECT COUNT(*) FROM SS_damage_reports WHERE responsible_id=? AND id<>? AND charge_status IN ('pending','paid')", [$t['responsible_id'], $t['id']])->fetchColumn();
    }
    $rep = min((float)setting('repeat_cap', 100), (float)setting('repeat_step', 25) * $prior);
    $subtotal = $replacement ? $price + (float)$dt['base_fee'] : (float)$dt['base_fee'] * $sev;
    return [
        'type' => $dt['name'], 'replacement' => $replacement, 'base' => (float)$dt['base_fee'], 'severity' => $t['severity'] ?? null, 'ready' => $ready,
        'sev_mult' => $sev, 'price' => $price, 'prior' => $prior, 'rep_pct' => $rep,
        'subtotal' => $ready ? round($subtotal, 2) : 0.0, 'total' => $ready ? round($subtotal * (1 + $rep / 100), 2) : 0.0,
    ];
}

function fee_formula($b) {
    if (!$b['ready']) return 'Rate the severity first, then the fee can be computed.';
    $rep = $b['rep_pct'] > 0 ? ' x ' . number_format(1 + $b['rep_pct'] / 100, 2) . ' (repeat offense +' . rtrim(rtrim(number_format($b['rep_pct'], 2), '0'), '.') . '%)' : '';
    if ($b['replacement']) return 'Replacement cost ' . money($b['price']) . ' + processing fee ' . money($b['base']) . $rep . ' = ' . money($b['total']);
    return money($b['base']) . ' base (' . $b['type'] . ') x ' . rtrim(rtrim(number_format($b['sev_mult'], 2), '0'), '.') . ' (' . label($b['severity']) . ')' . $rep . ' = ' . money($b['total']);
}

// A system line shown inside a ticket's discussion thread (charges, etc.).
function thread_note($type, $id, $text, $internal = false) {
    q('INSERT INTO SS_comments(entity_type,entity_id,user_id,body,is_internal,is_system) VALUES(?,?,?,?,?,1)', [$type, $id, user()['id'], $text, $internal ? 1 : 0]);
}

// ---------- Notices: badges, counts, status colors ----------
// Small red badge with a number; returns '' when there is nothing to notice.
function badge($n, $label = '', $extra = '') {
    $n = (int)$n;
    if ($n <= 0) return '';
    return '<span class="badge' . ($extra ? ' ' . $extra : '') . '" aria-hidden="true">' . ($n > 99 ? '99+' : $n) . '</span><span class="sr-only"> (' . $n . ' ' . e($label) . ')</span>';
}

// Counts shown in the navbar. Computed once per request.
function nav_counts() {
    static $c = null;
    if ($c !== null) return $c;
    $c = ['unread' => 0, 'charges' => 0, 'rep' => 0, 'req' => 0, 'msgs' => 0, 'pending' => 0];
    $u = user();
    if (!$u) return $c;
    $c['unread'] = (int)q('SELECT COUNT(*) FROM SS_notifications WHERE user_id=? AND is_read=0', [$u['id']])->fetchColumn();
    $c['charges'] = (int)q("SELECT COUNT(*) FROM SS_damage_reports WHERE responsible_id=? AND charge_status='pending'", [$u['id']])->fetchColumn();
    if (is_staff()) {
        $c['rep'] = (int)q("SELECT COUNT(*) FROM SS_damage_reports WHERE assigned_to IS NULL AND status NOT IN ('repaired','replaced','rejected','closed')")->fetchColumn();
        $c['req'] = (int)q("SELECT COUNT(*) FROM SS_book_requests WHERE assigned_to IS NULL AND status NOT IN ('available','rejected','cancelled')")->fetchColumn();
        $c['msgs'] = (int)q("SELECT COUNT(*) FROM SS_contact_messages WHERE status='new'")->fetchColumn();
        $c['pending'] = (int)q("SELECT COUNT(*) FROM SS_damage_reports WHERE charge_status='pending'")->fetchColumn();
    }
    return $c;
}

// CSS class for a status pill (waiting / in progress / finished / negative).
function status_class($s) {
    static $m = ['submitted' => 'st-wait', 'under_review' => 'st-wait', 'assigned' => 'st-work', 'in_repair' => 'st-work', 'for_replacement' => 'st-work',
                 'approved' => 'st-work', 'ordered' => 'st-work', 'received' => 'st-work', 'repaired' => 'st-ok', 'replaced' => 'st-ok',
                 'available' => 'st-ok', 'closed' => 'st-ok', 'rejected' => 'st-bad', 'cancelled' => 'st-bad'];
    return $m[$s] ?? 'st-wait';
}

// "5 min ago" style text from a number of seconds.
function ago_label($s) {
    $s = max(0, (int)$s);
    if ($s < 60) return 'Just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' h ago';
    if ($s < 604800) return floor($s / 86400) . ' d ago';
    return date('M j, Y', time() - $s);
}

// ---------- Roles ----------
function role_label($role) { return ['student' => 'Student', 'faculty' => 'Faculty', 'librarian' => 'Librarian', 'admin' => 'Administrator'][$role] ?? label($role); }
function is_faculty() { $u = user(); return $u && $u['role'] === 'faculty'; }

// ---------- Login gate ----------
// ShelfSense is for school accounts only: everything except these scripts needs a login.
// (Policies stay readable so people can see them before registering; the notification endpoint answers 401 itself.)
$__open = ['login.php', 'register.php', 'forgot-password.php', 'reset-password.php', 'logout.php', 'policy.php', 'notifications-api.php'];
if (!user() && PHP_SAPI !== 'cli' && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), $__open, true)) {
    $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? '';
    redirect('login.php');
}

// A charge is only shown to students/faculty after a librarian has reviewed and released it.
function charge_released($status) { return in_array($status, ['pending', 'paid', 'waived'], true); }
function charge_text($amount, $status, $staff) {
    if ($status === 'none' || ($status === 'draft' && !$staff)) return '-';
    return money($amount) . ' (' . ($status === 'draft' ? 'Draft, hidden from student' : label($status)) . ')';
}
