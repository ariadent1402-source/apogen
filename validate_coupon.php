<?php
require_once 'config.php';
$data = json_decode(file_get_contents('php://input'), true);
$code = $data['code'] ?? '';

if (empty($code)) {
    echo json_encode(['error' => 'کد تخفیف را وارد کنید']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM coupon_codes WHERE code = ? AND active = 1 AND (valid_until IS NULL OR valid_until > NOW())");
$stmt->bind_param("s", $code);
$stmt->execute();
$result = $stmt->get_result();
$coupon = $result->fetch_assoc();

if (!$coupon) {
    echo json_encode(['error' => 'کد تخفیف نامعتبر یا منقضی شده است']);
    exit;
}

echo json_encode([
    'success' => true,
    'discount_type' => $coupon['discount_type'],
    'discount_value' => $coupon['discount_value']
]);
?>