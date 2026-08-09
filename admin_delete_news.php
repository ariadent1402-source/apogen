<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['error' => 'شناسه خبر الزامی است']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'خبر حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف خبر']);
}
$stmt->close();
?>