<?php
require_once 'config.php';

$user_id = $_GET['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['error' => 'user_id required']);
    exit;
}

$sql = "SELECT c.id as cart_id, c.product_id, c.quantity, p.title, p.price, p.type 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart = [];
while ($row = $result->fetch_assoc()) {
    $cart[] = $row;
}
echo json_encode($cart);
?>