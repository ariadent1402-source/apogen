<?php
require_once 'config.php';

// بررسی وجود ستون featured
$checkCol = $conn->query("SHOW COLUMNS FROM products LIKE 'featured'");
if ($checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE products ADD COLUMN featured TINYINT(1) DEFAULT 0");
}

$stmt = $conn->prepare("SELECT * FROM products WHERE active = 1 AND featured = 1 ORDER BY id DESC LIMIT 6");
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
echo json_encode($products);
?>