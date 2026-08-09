<?php
require_once 'config.php'; // فایل اتصال دیتابیس و تنظیمات پروژه

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
$userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
$targetType = isset($input['target_type']) ? $input['target_type'] : '';
$targetId = isset($input['target_id']) ? intval($input['target_id']) : 0;
$message = isset($input['message']) ? trim($input['message']) : '';

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'برای ثبت نظر باید وارد حساب کاربری خود شوید']);
    exit;
}
if (!in_array($targetType, ['product', 'news'], true) || $targetId <= 0) {
    echo json_encode(['success' => false, 'message' => 'پارامترها نامعتبر است']);
    exit;
}
if ($message === '' || mb_strlen($message, 'UTF-8') < 2) {
    echo json_encode(['success' => false, 'message' => 'متن نظر خالی است']);
    exit;
}
if (mb_strlen($message, 'UTF-8') > 1000) {
    echo json_encode(['success' => false, 'message' => 'متن نظر بیش از حد طولانی است']);
    exit;
}

// بررسی معتبر بودن کاربر
$userCheck = $conn->prepare("SELECT id FROM users WHERE id = ?");
$userCheck->bind_param('i', $userId);
$userCheck->execute();
if ($userCheck->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'کاربر معتبر نیست']);
    exit;
}
$userCheck->close();

// ====== قانون اصلی: برای محصول فقط خریداران، برای خبر فقط کاربران لاگین‌شده (که همینجا چک شد) ======
if ($targetType === 'product') {
    $purchaseCheck = $conn->prepare("SELECT id FROM user_purchases WHERE user_id = ? AND product_id = ? LIMIT 1");
    $purchaseCheck->bind_param('ii', $userId, $targetId);
    $purchaseCheck->execute();
    $hasPurchased = $purchaseCheck->get_result()->num_rows > 0;
    $purchaseCheck->close();

    if (!$hasPurchased) {
        echo json_encode(['success' => false, 'message' => 'فقط کاربرانی که این محصول را خریداری کرده‌اند می‌توانند نظر ثبت کنند']);
        exit;
    }

    // بررسی وجود محصول
    $productCheck = $conn->prepare("SELECT id FROM products WHERE id = ?");
    $productCheck->bind_param('i', $targetId);
    $productCheck->execute();
    if ($productCheck->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'محصول یافت نشد']);
        exit;
    }
    $productCheck->close();
} else {
    // بررسی وجود خبر
    $newsCheck = $conn->prepare("SELECT id FROM news WHERE id = ?");
    $newsCheck->bind_param('i', $targetId);
    $newsCheck->execute();
    if ($newsCheck->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'خبر یافت نشد']);
        exit;
    }
    $newsCheck->close();
}

// ثبت نظر با وضعیت "در انتظار تایید" تا ادمین آن را بررسی کند
$stmt = $conn->prepare("INSERT INTO comments (target_type, target_id, user_id, message, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
$stmt->bind_param('siis', $targetType, $targetId, $userId, $message);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'نظر شما ثبت شد و پس از بررسی نمایش داده می‌شود']);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در ثبت نظر']);
}
$stmt->close();
?>
