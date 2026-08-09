<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['error' => 'شناسه کد تخفیف الزامی است']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM coupon_codes WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'کد تخفیف حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف کد تخفیف']);
}
$stmt->close();
?>