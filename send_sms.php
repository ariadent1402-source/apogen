<?php
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$phone = $data['phone'] ?? '';

if (empty($phone) || !preg_match('/^09[0-9]{9}$/', $phone)) {
    echo json_encode(['error' => 'شماره موبایل نامعتبر']);
    exit;
}

// تولید کد ۶ رقمی تصادفی
$otpCode = sprintf("%06d", mt_rand(1, 999999));

// ذخیره کد در session یا دیتابیس موقت (برای تأیید بعدی)
session_start();
$_SESSION['sms_verification'] = [
    'phone' => $phone,
    'code' => $otpCode,
    'expires' => time() + 120 // ۲ دقیقه اعتبار
];

// ارسال درخواست به sms.ir
$apiKey = SMS_API_KEY;
$templateId = SMS_TEMPLATE_ID;

// طبق مستندات sms.ir، برای ارسال سریع باید به آدرس زیر POST بزنیم
$url = 'https://api.sms.ir/v1/send/verify';

$postData = [
    'mobile' => $phone,
    'templateId' => (int)$templateId,
    'parameters' => [
        ['name' => 'OTP', 'value' => $otpCode]
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
    'X-API-KEY: ' . $apiKey
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $result = json_decode($response, true);
    if (isset($result['status']) && $result['status'] == 1) {
        // ذخیره verificationId برای استفاده در verify_sms.php (اختیاری)
        $verificationId = $result['data']['verificationId'] ?? null;
        echo json_encode(['success' => true, 'verificationId' => $verificationId]);
    } else {
        echo json_encode(['error' => 'خطا در ارسال پیامک: ' . ($result['message'] ?? 'خطای ناشناخته')]);
    }
} else {
    echo json_encode(['error' => 'اتصال به سامانه پیامک امکان‌پذیر نیست']);
}
?>