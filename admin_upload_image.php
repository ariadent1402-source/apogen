<?php
require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'message' => 'فایلی ارسال نشده است']);
    exit;
}

$file = $_FILES['image'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$maxSize = 4 * 1024 * 1024; // 4 مگابایت

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'خطا در آپلود فایل']);
    exit;
}
if (!in_array($file['type'], $allowedTypes, true)) {
    echo json_encode(['success' => false, 'message' => 'فرمت فایل مجاز نیست. فقط jpg, png, webp, gif']);
    exit;
}
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'حجم فایل بیش از حد مجاز (۴ مگابایت) است']);
    exit;
}

// مسیر فیزیکی آپلود - مطابق با مسیری که در فرانت با uploads/ صدا می‌زنید تنظیم کنید
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $ext : 'jpg';
$fileName = 'editor_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
$targetPath = $uploadDir . $fileName;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    // آدرس بازگشتی همانی است که در ادیتور برای تگ <img src="..."> استفاده می‌شود
    echo json_encode(['success' => true, 'url' => 'uploads/' . $fileName]);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در ذخیره فایل روی سرور']);
}
?>
