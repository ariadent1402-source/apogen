<?php
require_once 'admin_auth.php';
checkAdminAuth();

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per  = 20;
$off  = ($page - 1) * $per;

// کاربران بن‌شده
$banned = $conn->query("SELECT u.id, u.phone, u.full_name, u.ban_reason, u.banned_at, u.ban_expires_at, u.suspicious_count
    FROM users u WHERE u.is_banned = 1 ORDER BY u.banned_at DESC")->fetch_all(MYSQLI_ASSOC);

// کاربران مشکوک (بن نشده ولی suspicious_count > 0)
$suspicious = $conn->query("SELECT u.id, u.phone, u.full_name, u.suspicious_count, u.last_login_ip, u.last_login_at
    FROM users u WHERE u.is_banned = 0 AND u.suspicious_count > 0 ORDER BY u.suspicious_count DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

// آخرین لاگ‌های امنیتی
$total = $conn->query("SELECT COUNT(*) c FROM security_logs")->fetch_assoc()['c'];
$logs = $conn->query("SELECT sl.*, u.phone, u.full_name FROM security_logs sl
    LEFT JOIN users u ON sl.user_id = u.id
    ORDER BY sl.created_at DESC LIMIT $per OFFSET $off")->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'banned'     => $banned,
    'suspicious' => $suspicious,
    'logs'       => $logs,
    'total_logs' => $total,
    'pages'      => ceil($total / $per)
]);
