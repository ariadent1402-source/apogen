<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$title = $data['title'] ?? '';
$image = $data['image'] ?? '';
$order = $data['order'] ?? 0;
$subtitle = $data['subtitle'] ?? '';
$button_text = $data['button_text'] ?? '';
$button_link = $data['button_link'] ?? '';

if (empty($image)) {
    echo json_encode(['error' => 'تصویر اسلاید الزامی است']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO slides (title, subtitle, button_text, button_link, image, `order`, active) VALUES (?, ?, ?, ?, ?, ?, 1)");
$stmt->bind_param("sssssi", $title, $subtitle, $button_text, $button_link, $image, $order);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'اسلاید با موفقیت اضافه شد']);
} else {
    echo json_encode(['error' => 'خطا در افزودن اسلاید']);
}
$stmt->close();
?>