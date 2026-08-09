<?php
require_once 'admin_auth.php';
checkAdminAuth();

// این endpoint تصویر بک‌گراند یک پکیج را آپدیت می‌کند
// فایل تصویر باید از قبل در uploads/ آپلود شده باشد

$data = json_decode(file_get_contents('php://input'), true);
$package_id = intval($data['package_id'] ?? 0);
$bg_image   = trim($data['bg_image'] ?? '');

if (!$package_id) { echo json_encode(['error' => 'شناسه پکیج نامعتبر']); exit; }

$stmt = $conn->prepare("UPDATE flashcard_packages SET image = ? WHERE id = ?");
$stmt->bind_param("si", $bg_image, $package_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'بک‌گراند پکیج ذخیره شد']);
} else {
    echo json_encode(['error' => $stmt->error]);
}
$stmt->close();
