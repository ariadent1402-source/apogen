<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$user_id = intval($data['user_id'] ?? 0);
$role_id = intval($data['role_id'] ?? 0);

if (!$user_id || !$role_id) {
    echo json_encode(['error' => 'شناسه کاربر و نقش الزامی است']);
    exit;
}

// جلوگیری از تغییر نقش خود ادمین
if ($user_id == $_SESSION['user_id']) {
    echo json_encode(['error' => 'شما نمی‌توانید نقش خودتان را تغییر دهید']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET role_id = ? WHERE id = ?");
$stmt->bind_param("ii", $role_id, $user_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'نقش کاربر با موفقیت تغییر کرد']);
} else {
    echo json_encode(['error' => 'خطا در تغییر نقش: ' . $stmt->error]);
}
$stmt->close();
?>