<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'شناسه نامعتبر']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM flashcards WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'فلش کارت حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف']);
}
$stmt->close();
?>