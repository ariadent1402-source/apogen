<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once 'config.php';

$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    http_response_code(400);
    echo json_encode(['error' => 'slug required']);
    exit;
}

// اگر slug عددی بود، با id جستجو کن
if (is_numeric($slug)) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND active = 1");
    $stmt->bind_param("i", $slug);
} else {
    $stmt = $conn->prepare("SELECT * FROM products WHERE slug = ? AND active = 1");
    $stmt->bind_param("s", $slug);
}

$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if ($product) {
    $conn->query("UPDATE products SET view_count = view_count + 1 WHERE id = " . $product['id']);
    echo json_encode($product);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'محصول یافت نشد']);
}
?>