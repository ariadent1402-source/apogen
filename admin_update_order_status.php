<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['order_id'] ?? 0;
$status = $data['status'] ?? ''; // pending, paid, failed

if (!$order_id || !in_array($status, ['pending', 'paid', 'failed'])) {
    echo json_encode(['error' => 'اطلاعات ارسالی یا وضعیت سفارش معتبر نیست']);
    exit;
}

$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $order_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'وضعیت سفارش بروزرسانی شد و دسترسی‌ها به صورت خودکار اعمال گردید']);
} else {
    echo json_encode(['error' => 'خطا در بروزرسانی وضعیت سفارش']);
}
$stmt->close();
?>