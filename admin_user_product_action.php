<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? ''; // add or remove
$user_id = (int)($data['user_id'] ?? 0);
$product_id = (int)($data['product_id'] ?? 0);

if (!$user_id || !$product_id) {
    echo json_encode(['error' => 'اطلاعات ارسالی معتبر نیست']);
    exit;
}

if ($action === 'add') {
    // بررسی عدم وجود دسترسی از قبل در جدول user_purchases
    $check = $conn->prepare("SELECT id FROM user_purchases WHERE user_id = ? AND product_id = ?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'کاربر از قبل به این محصول دسترسی دارد']);
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO user_purchases (user_id, product_id, purchase_date) VALUES (?, ?, NOW())");
    $stmt->bind_param("ii", $user_id, $product_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'محصول با موفقیت به پنل دانشجو اضافه شد']);
    } else {
        echo json_encode(['error' => 'خطا در افزودن محصول: ' . $stmt->error]);
    }
    $stmt->close();
} elseif ($action === 'remove') {
    $stmt = $conn->prepare("DELETE FROM user_purchases WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'دسترسی کاربر به محصول با موفقیت سلب شد']);
    } else {
        echo json_encode(['error' => 'خطا در حذف دسترسی: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['error' => 'عملیات نامعتبر']);
}
?>