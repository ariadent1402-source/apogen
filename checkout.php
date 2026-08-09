<?php
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;

if (!$user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'کاربر نامشخص']);
    exit;
}

// دریافت آیتم‌های سبد
$stmt = $conn->prepare("SELECT c.product_id, c.quantity, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cartItems = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $cartItems[] = $row;
    $total += $row['price'] * $row['quantity'];
}
$stmt->close();

if (empty($cartItems)) {
    echo json_encode(['error' => 'سبد خرید خالی است']);
    exit;
}

// ایجاد سفارش جدید
$stmt = $conn->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("ii", $user_id, $total);
$stmt->execute();
$order_id = $conn->insert_id;
$stmt->close();

// ثبت آیتم‌های سفارش
foreach ($cartItems as $item) {
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiii", $order_id, $item['product_id'], $item['quantity'], $item['price']);
    $stmt->execute();
    $stmt->close();
}

// پاک کردن سبد خرید
$stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'order_id' => $order_id, 'total' => $total]);
?>