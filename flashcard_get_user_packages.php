<?php
require_once 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) { echo json_encode(['error' => 'Unauthorized']); exit; }

// روش 1: از جدول user_package_purchases (ثبت‌شده هنگام خرید)
$stmt = $conn->prepare("
    SELECT DISTINCT fp.*
    FROM user_package_purchases upp
    JOIN flashcard_packages fp ON upp.package_id = fp.id
    WHERE upp.user_id = ? AND fp.is_active = 1
    ORDER BY fp.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$packages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// روش 2: اگر از طریق product_packages هنوز در user_package_purchases نیست، sync کن
$syncStmt = $conn->prepare("
    INSERT IGNORE INTO user_package_purchases (user_id, package_id)
    SELECT ?, pp.package_id
    FROM user_purchases up
    JOIN product_packages pp ON up.product_id = pp.product_id
    JOIN flashcard_packages fp ON pp.package_id = fp.id
    WHERE up.user_id = ? AND fp.is_active = 1
");
$syncStmt->bind_param("ii", $user_id, $user_id);
$syncStmt->execute();
$syncStmt->close();

// اگر sync چیزی اضافه کرد، دوباره بخوان
$stmt2 = $conn->prepare("
    SELECT DISTINCT fp.*
    FROM user_package_purchases upp
    JOIN flashcard_packages fp ON upp.package_id = fp.id
    WHERE upp.user_id = ? AND fp.is_active = 1
    ORDER BY fp.id DESC
");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$packages = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

echo json_encode($packages);
