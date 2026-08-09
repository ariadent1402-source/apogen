<?php
/**
 * security_middleware.php
 * در ابتدای هر فایل API که نیاز به احراز هویت دارد اضافه کنید:
 *   require_once 'security_middleware.php';
 *   $user_id = requireAuth();
 */

if (!isset($conn)) require_once 'config.php';

define('MAX_IPS_PER_USER',    3);    // حداکثر IP مجاز برای هر کاربر
define('SESSION_TIMEOUT',     7200); // ثانیه = 2 ساعت
define('SUSPICIOUS_THRESHOLD', 5);   // تعداد رویداد مشکوک تا بن خودکار

function getClientIP() {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

function logSecurity($conn, $user_id, $action, $detail = '', $severity = 'low') {
    $ip = getClientIP();
    $stmt = $conn->prepare("INSERT INTO security_logs (user_id, ip_address, action, detail, severity) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $ip, $action, $detail, $severity);
    $stmt->execute();
    $stmt->close();
}

function autoban($conn, $user_id, $reason) {
    $stmt = $conn->prepare("UPDATE users SET is_banned=1, ban_reason=?, banned_at=NOW() WHERE id=?");
    $stmt->bind_param("si", $reason, $user_id);
    $stmt->execute();
    $stmt->close();
    logSecurity($conn, $user_id, 'auto_ban', $reason, 'critical');
}

function requireAuth() {
    global $conn;
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user_id = $_SESSION['user_id'] ?? 0;
    if (!$user_id) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $ip = getClientIP();

    // 1. چک بن بودن کاربر
    $stmt = $conn->prepare("SELECT is_banned, ban_reason, ban_expires_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user['is_banned']) {
        $expires = $user['ban_expires_at'];
        if (!$expires || strtotime($expires) > time()) {
            http_response_code(403);
            echo json_encode(['error' => 'banned', 'reason' => $user['ban_reason'] ?? 'اکانت شما مسدود شده است.']);
            exit;
        } else {
            // بن منقضی شده، رفع بن
            $conn->prepare("UPDATE users SET is_banned=0 WHERE id=?")->execute() || null;
            $up = $conn->prepare("UPDATE users SET is_banned=0, ban_reason=NULL WHERE id=?");
            $up->bind_param("i", $user_id); $up->execute(); $up->close();
        }
    }

    // 2. ثبت و چک IP
    $stmtIp = $conn->prepare("INSERT INTO user_ips (user_id, ip_address) VALUES (?, ?) ON DUPLICATE KEY UPDATE last_seen=NOW()");
    $stmtIp->bind_param("is", $user_id, $ip);
    $stmtIp->execute();
    $stmtIp->close();

    // تعداد IP های مختلف این کاربر در 30 روز گذشته
    $stmtCount = $conn->prepare("SELECT COUNT(DISTINCT ip_address) c FROM user_ips WHERE user_id = ? AND first_seen >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmtCount->bind_param("i", $user_id);
    $stmtCount->execute();
    $ipCount = $stmtCount->get_result()->fetch_assoc()['c'];
    $stmtCount->close();

    if ($ipCount > MAX_IPS_PER_USER) {
        logSecurity($conn, $user_id, 'too_many_ips', "IP count: $ipCount", 'high');

        // افزایش suspicious_count
        $conn->prepare("UPDATE users SET suspicious_count = suspicious_count + 1 WHERE id = ?");
        $up2 = $conn->prepare("UPDATE users SET suspicious_count = suspicious_count + 1 WHERE id = ?");
        $up2->bind_param("i", $user_id); $up2->execute(); $up2->close();

        // چک آستانه بن خودکار
        $stmtSusp = $conn->prepare("SELECT suspicious_count FROM users WHERE id = ?");
        $stmtSusp->bind_param("i", $user_id);
        $stmtSusp->execute();
        $suspCount = $stmtSusp->get_result()->fetch_assoc()['suspicious_count'];
        $stmtSusp->close();

        if ($suspCount >= SUSPICIOUS_THRESHOLD) {
            autoban($conn, $user_id, 'ورود از بیش از ' . MAX_IPS_PER_USER . ' IP مختلف در 30 روز');
            session_destroy();
            http_response_code(403);
            echo json_encode(['error' => 'banned', 'reason' => 'اکانت به دلیل فعالیت مشکوک مسدود شد.']);
            exit;
        }
    }

    // 3. چک ورود همزمان — بروزرسانی session token
    $token = $_SESSION['session_token'] ?? '';
    if ($token) {
        $stmtSess = $conn->prepare("SELECT id FROM user_sessions WHERE session_token = ? AND user_id = ? AND is_active = 1 AND TIMESTAMPDIFF(SECOND, last_active, NOW()) < ?");
        $timeout = SESSION_TIMEOUT;
        $stmtSess->bind_param("sii", $token, $user_id, $timeout);
        $stmtSess->execute();
        $sess = $stmtSess->get_result()->fetch_assoc();
        $stmtSess->close();

        if ($sess) {
            // بروزرسانی last_active
            $upSess = $conn->prepare("UPDATE user_sessions SET last_active=NOW(), ip_address=? WHERE session_token=?");
            $upSess->bind_param("ss", $ip, $token);
            $upSess->execute();
            $upSess->close();
        } else {
            // جلسه منقضی یا ورود همزمان از جای دیگر
            logSecurity($conn, $user_id, 'session_invalid', "IP: $ip", 'medium');
            session_destroy();
            http_response_code(401);
            echo json_encode(['error' => 'session_expired', 'message' => 'جلسه شما منقضی شده یا از دستگاه دیگری وارد شده‌اید.']);
            exit;
        }
    }

    // 4. بروزرسانی last_login
    $upLogin = $conn->prepare("UPDATE users SET last_login_ip=?, last_login_at=NOW() WHERE id=?");
    $upLogin->bind_param("si", $ip, $user_id);
    $upLogin->execute();
    $upLogin->close();

    return $user_id;
}

/**
 * بعد از ورود موفق (در login.php) صدا بزنید:
 * createUserSession($conn, $user_id);
 */
function createUserSession($conn, $user_id) {
    $ip    = getClientIP();
    $ua    = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $token = bin2hex(random_bytes(32));

    // غیرفعال کردن جلسات قدیمی این کاربر از این IP
    $stmt = $conn->prepare("UPDATE user_sessions SET is_active=0 WHERE user_id=? AND ip_address=?");
    $stmt->bind_param("is", $user_id, $ip);
    $stmt->execute();
    $stmt->close();

    // ایجاد جلسه جدید
    $stmt2 = $conn->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent) VALUES (?,?,?,?)");
    $stmt2->bind_param("isss", $user_id, $token, $ip, $ua);
    $stmt2->execute();
    $stmt2->close();

    $_SESSION['session_token'] = $token;
    logSecurity($conn, $user_id, 'login', "IP: $ip", 'low');
    return $token;
}

/**
 * هنگام خروج (logout.php) صدا بزنید:
 */
function destroyUserSession($conn, $user_id) {
    $token = $_SESSION['session_token'] ?? '';
    if ($token) {
        $stmt = $conn->prepare("UPDATE user_sessions SET is_active=0 WHERE session_token=?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->close();
    }
    logSecurity($conn, $user_id, 'logout', '', 'low');
    session_destroy();
}
