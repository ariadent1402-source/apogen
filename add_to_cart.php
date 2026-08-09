<?php
require_once 'config.php';
session_start();

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;
$product_id = $data['product_id'] ?? 0;
$quantity = $data['quantity'] ?? 1;

if (!$user_id || !$product_id) {
    http_response_code(400);
    echo json_encode(['error' => 'اطلاعات ناقص']);
    exit;
}

// بررسی وجود محصول در سبد
$stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->bind_result($cid, $qty);
    $stmt->fetch();
    $newQty = $qty + $quantity;
    $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $update->bind_param("ii", $newQty, $cid);
    $update->execute();
    $update->close();
    echo json_encode(['success' => true, 'message' => 'تعداد بروزرسانی شد']);
} else {
    $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
    $insert->bind_param("iii", $user_id, $product_id, $quantity);
    $insert->execute();
    $insert->close();
    echo json_encode(['success' => true, 'message' => 'محصول به سبد اضافه شد']);
}
$stmt->close();
?>