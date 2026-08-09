<?php
session_start();
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$verificationId = $data['verificationId'] ?? null; // در صورت استفاده از verificationId (اختیاری)
$code = $data['code'] ?? '';

if (empty($code)) {
    echo json_encode(['error' => 'کد تأیید الزامی است']);
    exit;
}

// بررسی کد ذخیره شده در session
if (!isset($_SESSION['sms_verification'])) {
    echo json_encode(['error' => 'درخواست نامعتبر، لطفاً دوباره کد را درخواست کنید']);
    exit;
}

$verification = $_SESSION['sms_verification'];
if (time() > $verification['expires']) {
    unset($_SESSION['sms_verification']);
    echo json_encode(['error' => 'کد تأیید منقضی شده است، لطفاً دوباره درخواست کنید']);
    exit;
}

if ($code != $verification['code']) {
    echo json_encode(['error' => 'کد تأیید نامعتبر است']);
    exit;
}

// کد صحیح است
unset($_SESSION['sms_verification']);
$_SESSION['phone_verified'] = $verification['phone'];
echo json_encode(['success' => true, 'message' => 'کد تأیید شد']);
?>