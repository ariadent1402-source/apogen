<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['error' => 'شناسه کاربر الزامی است']);
    exit;
}

// جلوگیری از حذف خود ادمین جاری یا کاربران خاص در صورت نیاز
if ($id == $_SESSION['user_id']) {
    echo json_encode(['error' => 'شما نمی‌توانید حساب کاربری خودتان را حذف کنید']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'کاربر با موفقیت حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف کاربر']);
}
$stmt->close();
?>