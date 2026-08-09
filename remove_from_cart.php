<?php
require_once 'config.php';
$data = json_decode(file_get_contents('php://input'), true);
$cart_id = $data['cart_id'] ?? 0;

if ($cart_id) {
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ?");
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'شناسه سبد نامعتبر']);
}
?>