<?php
require_once 'config.php';
require_once 'admin_auth.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$id   = intval($data['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'id required']); exit; }

$stmt = $conn->prepare("DELETE FROM lessons WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'درسنامه حذف شد'], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
