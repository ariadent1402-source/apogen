<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
if (empty($data)) {
    echo json_encode(['error' => 'داده‌ای ارسال نشده']);
    exit;
}

$success = true;
foreach ($data as $key => $value) {
    $stmt = $conn->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    if (!$stmt->execute()) {
        $success = false;
    }
    $stmt->close();
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'تنظیمات با موفقیت ذخیره شد']);
} else {
    echo json_encode(['error' => 'خطا در ذخیره برخی تنظیمات']);
}
?>