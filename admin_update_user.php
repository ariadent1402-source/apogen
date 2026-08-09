<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;
$password = $data['password'] ?? '';
$full_name = $data['full_name'] ?? '';

if (!$user_id) {
    echo json_encode(['error' => 'شناسه کاربر الزامی است']);
    exit;
}

if (!empty($password)) {
    // هش کردن رمز عبور برای امنیت دیتابیس شما
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashed_password, $user_id);
    $stmt->execute();
    $stmt->close();
}

if (!empty($full_name)) {
    $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE id = ?");
    $stmt->bind_param("si", $full_name, $user_id);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(['success' => true, 'message' => 'اطلاعات کاربر با موفقیت بروزرسانی شد']);
?>