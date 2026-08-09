<?php
require_once 'config.php';

$type = $_GET['type'] ?? 'all';
if ($type === 'all') {
    $stmt = $conn->prepare("SELECT * FROM products WHERE active = 1");
} else {
    $stmt = $conn->prepare("SELECT * FROM products WHERE type = ? AND active = 1");
    $stmt->bind_param("s", $type);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
echo json_encode($products);
?>