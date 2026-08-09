<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$user_id = intval($data['user_id'] ?? 0);
$action  = $data['action'] ?? 'ban'; // ban | unban
$reason  = trim($data['reason'] ?? 'توسط مدیر سیستم');
$expires = $data['expires_at'] ?? null; // null = دائمی

if (!$user_id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

if ($action === 'ban') {
    $stmt = $conn->prepare("UPDATE users SET is_banned=1, ban_reason=?, banned_at=NOW(), ban_expires_at=? WHERE id=?");
    $stmt->bind_param("ssi", $reason, $expires, $user_id);
    $stmt->execute();
    $stmt->close();
    // غیرفعال کردن همه جلسات
    $s2 = $conn->prepare("UPDATE user_sessions SET is_active=0 WHERE user_id=?");
    $s2->bind_param("i", $user_id); $s2->execute(); $s2->close();
    // لاگ
    $admin_id = $_SESSION['user_id'];
    $log = $conn->prepare("INSERT INTO security_logs (user_id, ip_address, action, detail, severity) VALUES (?,?,?,?,?)");
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $det = "Admin $admin_id banned: $reason";
    $sev = 'high';
    $log->bind_param("issss", $user_id, $ip, 'admin_ban', $det, $sev);
    $log->execute(); $log->close();
    echo json_encode(['success' => true, 'message' => 'کاربر بن شد']);
} else {
    $stmt = $conn->prepare("UPDATE users SET is_banned=0, ban_reason=NULL, banned_at=NULL, ban_expires_at=NULL, suspicious_count=0 WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true, 'message' => 'کاربر آنبن شد']);
}
