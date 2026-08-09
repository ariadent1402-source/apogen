<?php
session_start();
require_once 'config.php';
require_once 'security_middleware.php';

$data     = json_decode(file_get_contents('php://input'), true);
$phone    = trim($data['phone'] ?? '');
$password = $data['password'] ?? '';

if (empty($phone) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'شماره موبایل و رمز عبور الزامی است']);
    exit;
}

$ip = getClientIP();

// ===== ثبت تلاش ورود برای جلوگیری از brute-force =====
$attemptKey = 'login_attempt_' . md5($ip . $phone);
$attempts   = $_SESSION[$attemptKey] ?? 0;
if ($attempts >= 10) {
    logSecurity($conn, null, 'brute_force', "phone: $phone | IP: $ip", 'high');
    http_response_code(429);
    echo json_encode(['error' => 'تعداد تلاش‌های ناموفق زیاد است. لطفاً چند دقیقه دیگر امتحان کنید.']);
    exit;
}

// ===== دریافت کاربر =====
$stmt = $conn->prepare("SELECT id, phone, password, full_name, national_code, university, entry_year, role_id, profile_completed, is_banned, ban_reason, ban_expires_at FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION[$attemptKey] = $attempts + 1;
    logSecurity($conn, null, 'login_fail_notfound', "phone: $phone", 'low');
    echo json_encode(['error' => 'کاربر یافت نشد']);
    exit;
}
$user = $result->fetch_assoc();
$stmt->close();

// ===== چک رمز عبور =====
if ($password !== $user['password']) {
    $_SESSION[$attemptKey] = $attempts + 1;
    logSecurity($conn, $user['id'], 'login_fail_password', "IP: $ip", 'medium');
    echo json_encode(['error' => 'رمز عبور اشتباه است']);
    exit;
}

// ===== چک بن بودن =====
if ($user['is_banned']) {
    $expires = $user['ban_expires_at'];
    if (!$expires || strtotime($expires) > time()) {
        logSecurity($conn, $user['id'], 'login_banned', "IP: $ip", 'high');
        echo json_encode([
            'error'  => 'banned',
            'reason' => $user['ban_reason'] ?: 'اکانت شما توسط مدیر سیستم مسدود شده است.'
        ]);
        exit;
    } else {
        // بن منقضی شده — رفع بن خودکار
        $unban = $conn->prepare("UPDATE users SET is_banned=0, ban_reason=NULL, ban_expires_at=NULL WHERE id=?");
        $unban->bind_param("i", $user['id']);
        $unban->execute();
        $unban->close();
    }
}

// ===== چک تعداد IP =====
// ثبت IP جدید
$stmtIp = $conn->prepare("INSERT INTO user_ips (user_id, ip_address) VALUES (?, ?) ON DUPLICATE KEY UPDATE last_seen=NOW()");
$stmtIp->bind_param("is", $user['id'], $ip);
$stmtIp->execute();
$stmtIp->close();

// تعداد IP های ۳۰ روز گذشته
$stmtCount = $conn->prepare("SELECT COUNT(DISTINCT ip_address) c FROM user_ips WHERE user_id=? AND first_seen >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmtCount->bind_param("i", $user['id']);
$stmtCount->execute();
$ipCount = $stmtCount->get_result()->fetch_assoc()['c'];
$stmtCount->close();

if ($ipCount > MAX_IPS_PER_USER) {
    // افزایش suspicious_count
    $upSusp = $conn->prepare("UPDATE users SET suspicious_count = suspicious_count + 1 WHERE id=?");
    $upSusp->bind_param("i", $user['id']);
    $upSusp->execute();
    $upSusp->close();

    logSecurity($conn, $user['id'], 'too_many_ips', "IP count: $ipCount | new IP: $ip", 'high');

    // چک آستانه بن خودکار
    $stmtSusp = $conn->prepare("SELECT suspicious_count FROM users WHERE id=?");
    $stmtSusp->bind_param("i", $user['id']);
    $stmtSusp->execute();
    $suspCount = $stmtSusp->get_result()->fetch_assoc()['suspicious_count'];
    $stmtSusp->close();

    if ($suspCount >= SUSPICIOUS_THRESHOLD) {
        autoban($conn, $user['id'], 'ورود از بیش از ' . MAX_IPS_PER_USER . ' IP مختلف در ۳۰ روز');
        echo json_encode([
            'error'  => 'banned',
            'reason' => 'اکانت به دلیل ورود از آدرس‌های IP متعدد به صورت خودکار مسدود شد.'
        ]);
        exit;
    }
}

// ===== دریافت نقش =====
$role_name = 'student';
$is_admin  = false;
if (!empty($user['role_id'])) {
    $roleStmt = $conn->prepare("SELECT name FROM roles WHERE id=?");
    $roleStmt->bind_param("i", $user['role_id']);
    $roleStmt->execute();
    if ($roleRow = $roleStmt->get_result()->fetch_assoc()) {
        $role_name = $roleRow['name'];
        $is_admin  = ($role_name !== 'student');
    }
    $roleStmt->close();
}

// ===== ثبت session =====
$_SESSION['user_id']   = $user['id'];
$_SESSION['user_role'] = $role_name;
$_SESSION['is_admin']  = $is_admin;
$_SESSION['user_name'] = $user['full_name'] ?? $phone;

// ایجاد session امن (جلوگیری از ورود همزمان)
createUserSession($conn, $user['id']);

// پاک کردن شمارنده تلاش‌های ناموفق
unset($_SESSION[$attemptKey]);

// بروزرسانی آخرین ورود
$upLogin = $conn->prepare("UPDATE users SET last_login_ip=?, last_login_at=NOW() WHERE id=?");
$upLogin->bind_param("si", $ip, $user['id']);
$upLogin->execute();
$upLogin->close();

unset($user['password'], $user['is_banned'], $user['ban_reason'], $user['ban_expires_at']);
$user['role']     = $role_name;
$user['is_admin'] = $is_admin;

echo json_encode(['success' => true, 'user' => $user]);
