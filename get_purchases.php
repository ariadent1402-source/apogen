<?php
require_once 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) { echo json_encode(['error' => 'Unauthorized']); exit; }

$stmt = $conn->prepare("
    SELECT
        p.id, p.title, p.description, p.price,
        p.image, p.type, p.exam_link, p.file_url,
        up.purchase_date
    FROM user_purchases up
    JOIN products p ON up.product_id = p.id
    WHERE up.user_id = ?
    ORDER BY up.purchase_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// برای هر محصول، پکیج‌های متصل را بگیر
$result = [];
foreach ($rows as $row) {
    $prod_id = (int)$row['id'];

    $pkgStmt = $conn->prepare("
        SELECT fp.id, fp.title
        FROM product_packages pp
        JOIN flashcard_packages fp ON pp.package_id = fp.id
        WHERE pp.product_id = ? AND fp.is_active = 1
    ");
    $pkgStmt->bind_param("i", $prod_id);
    $pkgStmt->execute();
    $pkgs = $pkgStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pkgStmt->close();

    $row['packages'] = $pkgs;
    $row['flashcard_package_id']  = !empty($pkgs) ? $pkgs[0]['id'] : null;
    $row['package_title']         = !empty($pkgs) ? implode('، ', array_column($pkgs, 'title')) : '';
    $result[] = $row;
}

echo json_encode($result);
