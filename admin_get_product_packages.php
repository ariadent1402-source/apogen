<?php
require_once 'admin_auth.php';
checkAdminAuth();

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
if (!$product_id) { echo json_encode([]); exit; }

// ابتدا از جدول product_packages (جدید)
$stmt = $conn->prepare("
    SELECT fp.id, fp.title
    FROM product_packages pp
    JOIN flashcard_packages fp ON pp.package_id = fp.id
    WHERE pp.product_id = ?
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$pkgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// اگر جدول جدید خالی بود، از ستون قدیمی flashcard_package_id بخوان
if (empty($pkgs)) {
    $stmt2 = $conn->prepare("SELECT flashcard_package_id FROM products WHERE id = ?");
    $stmt2->bind_param("i", $product_id);
    $stmt2->execute();
    $row = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
    if ($row && $row['flashcard_package_id']) {
        $stmt3 = $conn->prepare("SELECT id, title FROM flashcard_packages WHERE id = ?");
        $stmt3->bind_param("i", $row['flashcard_package_id']);
        $stmt3->execute();
        $pkgs = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt3->close();
    }
}

echo json_encode($pkgs);
