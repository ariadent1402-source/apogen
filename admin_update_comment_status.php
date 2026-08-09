<?php
require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
$id = isset($input['id']) ? intval($input['id']) : 0;
$status = isset($input['status']) ? $input['status'] : '';

$allowedStatuses = ['pending', 'approved', 'closed'];
if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات نامعتبر است']);
    exit;
}

$stmt = $conn->prepare("UPDATE comments SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $id);

if ($stmt->execute()) {
    $statusLabels = ['pending' => 'در انتظار تایید', 'approved' => 'تاییدشده', 'closed' => 'بسته‌شده'];
    echo json_encode(['success' => true, 'message' => 'وضعیت به «' . $statusLabels[$status] . '» تغییر یافت']);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در بروزرسانی وضعیت']);
}
$stmt->close();
?>
