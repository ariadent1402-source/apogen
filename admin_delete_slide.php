<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['error' => 'شناسه اسلاید الزامی است']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM slides WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'اسلاید حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف اسلاید']);
}
$stmt->close();
?>