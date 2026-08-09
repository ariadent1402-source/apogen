<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['error' => 'داده‌ای ارسال نشده است']);
    exit;
}

$code = strtoupper(trim($data['code'] ?? ''));
$discount_type = $data['discount_type'] ?? 'percentage';
$discount_value = intval($data['discount_value'] ?? 0);
$max_uses = intval($data['max_uses'] ?? 0);
$valid_until = !empty($data['valid_until']) ? $data['valid_until'] : null;
$apply_to = $data['apply_to'] ?? 'all';
$active = 1;

// اعتبارسنجی
if (empty($code) || $discount_value <= 0) {
    echo json_encode(['error' => 'کد و مقدار تخفیف الزامی است']);
    exit;
}

// بررسی تکراری نبودن کد
$check = $conn->prepare("SELECT id FROM coupon_codes WHERE code = ?");
$check->bind_param("s", $code);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['error' => 'این کد قبلاً ثبت شده است']);
    exit;
}

// بررسی وجود ستون‌ها و ایجاد در صورت نیاز
$columns = ['max_uses', 'apply_to'];
foreach ($columns as $col) {
    $checkCol = $conn->query("SHOW COLUMNS FROM coupon_codes LIKE '$col'");
    if ($checkCol->num_rows === 0) {
        if ($col === 'max_uses') {
            $conn->query("ALTER TABLE coupon_codes ADD COLUMN max_uses INT(11) DEFAULT 0");
        } elseif ($col === 'apply_to') {
            $conn->query("ALTER TABLE coupon_codes ADD COLUMN apply_to VARCHAR(50) DEFAULT 'all'");
        }
    }
}

// درج کد تخفیف
$stmt = $conn->prepare("INSERT INTO coupon_codes (code, discount_type, discount_value, max_uses, valid_until, apply_to, active) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssiisss", $code, $discount_type, $discount_value, $max_uses, $valid_until, $apply_to, $active);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'کد تخفیف با موفقیت اضافه شد']);
} else {
    echo json_encode(['error' => 'خطا در افزودن کد تخفیف: ' . $stmt->error]);
}
$stmt->close();
?>