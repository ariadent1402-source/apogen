<?php
require_once 'config.php';
session_start();

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;

if (!$user_id) {
    http_response_code(400);
    echo json_encode(['error' => 'کاربر نامشخص']);
    exit;
}

// دریافت مبلغ کل از سبد خرید کاربر (مبلغ به تومان است)
$stmt = $conn->prepare("SELECT SUM(p.price * c.quantity) as total FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$totalTomans = $row['total'] ?? 0;
$stmt->close();

if ($totalTomans <= 0) {
    echo json_encode(['error' => 'سبد خرید خالی است']);
    exit;
}

// تبدیل تومان به ریال (ضرب در 10)
$amountRials = $totalTomans * 10;

// اطلاعات کاربر برای متادیتا
$user_stmt = $conn->prepare("SELECT phone, full_name FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

$mobile = $user['phone'] ?? '';
$email = ''; // اگر ایمیل در پروفایل دارید می‌توانید اضافه کنید

// ارسال درخواست به زرین‌پال (مبلغ به ریال)
$merchant_id = MERCHANT_ID;
$description = "پرداخت سفارش کاربر شماره $user_id";
$callback_url = CALLBACK_URL;

$data = [
    'merchant_id' => $merchant_id,
    'amount' => $amountRials,
    'callback_url' => $callback_url,
    'description' => $description,
    'metadata' => [
        'mobile' => $mobile,
        'email' => $email,
        'order_id' => "ORDER_$user_id"
    ]
];

$jsonData = json_encode($data);

$ch = curl_init('https://payment.zarinpal.com/pg/v4/payment/request.json');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $result = json_decode($response, true);
    if (isset($result['data']['code']) && $result['data']['code'] == 100) {
        $authority = $result['data']['authority'];
        $_SESSION['payment_user_id'] = $user_id;
        $_SESSION['payment_amount'] = $amountRials;
        echo json_encode(['success' => true, 'authority' => $authority, 'payment_url' => 'https://payment.zarinpal.com/pg/StartPay/' . $authority]);
    } else {
        echo json_encode(['error' => 'خطا در ایجاد تراکنش: ' . ($result['errors']['message'] ?? 'کد نامشخص')]);
    }
} else {
    echo json_encode(['error' => 'اتصال به درگاه پرداخت امکان‌پذیر نیست']);
}
?>