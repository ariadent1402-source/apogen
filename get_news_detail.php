<?php
error_reporting(0);
require_once 'config.php';

$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    http_response_code(400);
    echo json_encode(['error' => 'slug required']);
    exit;
}

if (is_numeric($slug)) {
    $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->bind_param("i", $slug);
} else {
    $stmt = $conn->prepare("SELECT * FROM news WHERE slug = ?");
    $stmt->bind_param("s", $slug);
}

$stmt->execute();
$result = $stmt->get_result();
$news = $result->fetch_assoc();

if (!$news) {
    http_response_code(404);
    echo json_encode(['error' => 'خبر یافت نشد']);
    exit;
}

$conn->query("UPDATE news SET view_count = view_count + 1 WHERE id = " . $news['id']);

// دریافت محصولات مرتبط با خبر
$related_products = [];
if (!empty($news['product_ids'])) {
    $ids = explode(',', $news['product_ids']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT id, title, slug, image, price FROM products WHERE id IN ($placeholders) AND active = 1");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $related_products[] = $row;
    }
}
$news['related_products'] = $related_products;

echo json_encode($news);
?>