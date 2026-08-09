<?php
require_once 'admin_auth.php';
checkAdminAuth();

$user_id = (int)($_GET['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode(['error' => 'شناسه کاربر الزامی است']);
    exit;
}

// دریافت اطلاعات اصلی کاربر
$stmt = $conn->prepare("SELECT id, full_name, phone, national_code, university, field_of_study FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode(['error' => 'کاربر پیدا نشد']);
    exit;
}

// دریافت محصولات خریداری شده از جدول صحیح `user_purchases`
$p_stmt = $conn->prepare("SELECT p.id, p.title, up.purchase_date FROM user_purchases up JOIN products p ON up.product_id = p.id WHERE up.user_id = ?");
$p_stmt->bind_param("i", $user_id);
$p_stmt->execute();
$user['purchased_list'] = $p_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($user, JSON_UNESCAPED_UNICODE);
?>