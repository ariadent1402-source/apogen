<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$user_id = (int)($data['user_id'] ?? 0);
$subject = $data['subject'] ?? '';
$message = $data['message'] ?? '';

if(!$user_id || empty($subject) || empty($message)) {
    echo json_encode(['error' => 'وارد کردن تمامی فیلدها الزامی است']);
    exit;
}

// ثبت تیکت جدید با فرستنده سیستم به عنوان تیکت از طرف مدیریت به کاربر
$stmt = $conn->prepare("INSERT INTO tickets (user_id, subject, status, created_at) VALUES (?, ?, 'open', NOW())");
$stmt->bind_param("is", $user_id, $subject);
$stmt->execute();
$ticket_id = $stmt->insert_id;

// ثبت اولین پیام در جدول جزئیات پیام‌های تیکت (با فرض وجود جدول ticket_messages)
$msg_stmt = $conn->prepare("INSERT INTO ticket_messages (ticket_id, sender_type, message, created_at) VALUES (?, 'admin', ?, NOW())");
$msg_stmt->bind_param("is", $ticket_id, $message);
$msg_stmt->execute();

echo json_encode(['success' => true, 'message' => 'تیکت مستقیم با موفقیت صادر و به پنل دانشجو ارسال شد.']);
?>