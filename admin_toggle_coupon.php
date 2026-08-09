<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'شناسه کد تخفیف الزامی است']);
    exit;
}

$result = $conn->query("SELECT active FROM coupon_codes WHERE id = $id");
if ($result->num_rows === 0) {
    echo json_encode(['error' => 'کد تخفیف یافت نشد']);
    exit;
}
$row = $result->fetch_assoc();
$newStatus = $row['active'] == 1 ? 0 : 1;

$stmt = $conn->prepare("UPDATE coupon_codes SET active = ? WHERE id = ?");
$stmt->bind_param("ii", $newStatus, $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'وضعیت کد تخفیف تغییر کرد']);
} else {
    echo json_encode(['error' => 'خطا در تغییر وضعیت']);
}
$stmt->close();
?>