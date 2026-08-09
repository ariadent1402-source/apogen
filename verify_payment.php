<?php
require_once 'config.php';
session_start();

$authority = $_GET['Authority'] ?? '';
$status = $_GET['Status'] ?? '';

if ($status != 'OK') {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=cancelled');
    exit;
}
if (empty($authority)) {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=error');
    exit;
}

$user_id = $_SESSION['payment_user_id'] ?? 0;
$amountRials = $_SESSION['payment_amount'] ?? 0;
if (!$user_id || !$amountRials) {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=invalid');
    exit;
}

// محاسبه مبلغ کل سبد خرید به تومان
$stmt = $conn->prepare("SELECT SUM(p.price * c.quantity) as total FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalTomans = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

if ($totalTomans <= 0) {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=empty_cart');
    exit;
}
if ($amountRials != $totalTomans * 10) {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=mismatch');
    exit;
}

// تأیید نهایی با زرین‌پال
$merchant_id = MERCHANT_ID;
$data = ['merchant_id' => $merchant_id, 'amount' => $amountRials, 'authority' => $authority];
$ch = curl_init('https://payment.zarinpal.com/pg/v4/payment/verify.json');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode != 200) {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=verify_error');
    exit;
}
$result = json_decode($response, true);
$code = $result['data']['code'] ?? 0;

if ($code == 100 || $code == 101) {
    $ref_id = $result['data']['ref_id'] ?? 0;
} else {
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=verify_failed');
    exit;
}

// ثبت اطلاعات در دیتابیس
$conn->begin_transaction();
try {
    // بررسی وجود سفارش قبلی برای این کاربر با همین مبلغ (برای جلوگیری از ثبت تکراری)
    $checkOrder = $conn->prepare("SELECT id FROM orders WHERE user_id = ? AND total = ? AND status = 'paid' ORDER BY order_date DESC LIMIT 1");
    $checkOrder->bind_param("ii", $user_id, $totalTomans);
    $checkOrder->execute();
    $existingOrder = $checkOrder->get_result()->fetch_assoc();
    $checkOrder->close();

    if ($existingOrder) {
        // سفارش قبلاً ثبت شده است
        $order_id = $existingOrder['id'];
        // فقط سبد خرید را خالی کن (اگر هنوز پر است)
        $clear = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear->bind_param("i", $user_id);
        $clear->execute();
        $clear->close();
    } else {
        // ثبت سفارش جدید
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'paid')");
        $stmt->bind_param("ii", $user_id, $totalTomans);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();

        // دریافت آیتم‌های سبد خرید
        $cartStmt = $conn->prepare("SELECT product_id, quantity FROM cart WHERE user_id = ?");
        $cartStmt->bind_param("i", $user_id);
        $cartStmt->execute();
        $cartResult = $cartStmt->get_result();

        $productIds = [];
        // برای هر آیتم، قیمت محصول را دریافت و در order_items درج کن
        $oi = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $priceStmt = $conn->prepare("SELECT price FROM products WHERE id = ?");

        while ($item = $cartResult->fetch_assoc()) {
            $product_id = $item['product_id'];
            $quantity = $item['quantity']; // تعداد از سبد خرید
            
            // دریافت قیمت محصول
            $priceStmt->bind_param("i", $product_id);
            $priceStmt->execute();
            $priceResult = $priceStmt->get_result();
            $priceRow = $priceResult->fetch_assoc();
            $price = $priceRow['price'] ?? 0;
            $priceStmt->close(); // بستن و دوباره باز کردن برای دفعات بعد (در حلقه بهتر است دوباره prepare شود)
            // چون در حلقه دوباره prepare می‌کنیم، اشکالی ندارد
            $priceStmt = $conn->prepare("SELECT price FROM products WHERE id = ?");
            
            $oi->bind_param("iiii", $order_id, $product_id, $quantity, $price);
            $oi->execute();
            $productIds[] = $product_id;
        }
        $oi->close();
        $cartStmt->close();
        $priceStmt->close();

        // خالی کردن سبد خرید
        $clear = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear->bind_param("i", $user_id);
        $clear->execute();
        $clear->close();
    }

    // اضافه کردن محصولات به جدول user_purchases (اگر قبلاً نبوده)
    if (!empty($productIds)) {
        $upStmt = $conn->prepare("INSERT IGNORE INTO user_purchases (user_id, product_id, purchase_date) VALUES (?, ?, NOW())");
        foreach ($productIds as $pid) {
            $upStmt->bind_param("ii", $user_id, $pid);
            $upStmt->execute();
        }
        $upStmt->close();
    }

    $conn->commit();

    unset($_SESSION['payment_user_id']);
    unset($_SESSION['payment_amount']);

    header('Location: https://apogengroup.ir/student-panel.html?payment_status=success&ref_id=' . $ref_id);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Payment DB Error: " . $e->getMessage());
    header('Location: https://apogengroup.ir/student-panel.html?payment_status=db_error');
}
?>