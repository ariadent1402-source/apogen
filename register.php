<?php
session_start();
require_once 'config.php';

// فقط کاربرانی که کدشان تأیید شده می‌توانند ثبت‌نام کنند
if (!isset($_SESSION['phone_verified'])) {
    echo json_encode(['error' => 'شماره موبایل تأیید نشده است']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$phone = $data['phone'] ?? '';
$password = $data['password'] ?? '';

if (empty($phone) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'شماره موبایل و رمز عبور الزامی است']);
    exit;
}

// بررسی تطابق شماره با شماره تأیید شده
if ($phone != $_SESSION['phone_verified']) {
    echo json_encode(['error' => 'شماره موبایل با شماره تأیید شده مطابقت ندارد']);
    exit;
}

if (!preg_match('/^09[0-9]{9}$/', $phone)) {
    echo json_encode(['error' => 'شماره موبایل نامعتبر']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['error' => 'رمز عبور باید حداقل ۶ کاراکتر باشد']);
    exit;
}

// بررسی یکتایی شماره
$stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['error' => 'این شماره قبلاً ثبت شده است']);
    exit;
}
$stmt->close();

// ذخیره کاربر (رمز به صورت ساده برای تست – در پروژه واقعی هش کنید)
$stmt = $conn->prepare("INSERT INTO users (phone, password) VALUES (?, ?)");
$stmt->bind_param("ss", $phone, $password);
if ($stmt->execute()) {
    $userId = $conn->insert_id;
    // پاک کردن session تأیید
    unset($_SESSION['phone_verified']);
    echo json_encode(['success' => true, 'user_id' => $userId, 'message' => 'ثبت‌نام موفق']);
} else {
    echo json_encode(['error' => 'خطا در ثبت‌نام']);
}
$stmt->close();
?>