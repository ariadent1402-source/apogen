<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$title = $data['title'] ?? '';
$image = $data['image'] ?? '';
$order = $data['order'] ?? 0;
$subtitle = $data['subtitle'] ?? '';
$button_text = $data['button_text'] ?? '';
$button_link = $data['button_link'] ?? '';
$active = $data['active'] ?? 1;

if (!$id || empty($image)) {
    echo json_encode(['error' => 'شناسه و تصویر اسلاید الزامی است']);
    exit;
}

$stmt = $conn->prepare("UPDATE slides SET title=?, subtitle=?, button_text=?, button_link=?, image=?, `order`=?, active=? WHERE id=?");
$stmt->bind_param("sssssiii", $title, $subtitle, $button_text, $button_link, $image, $order, $active, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'اسلاید با موفقیت ویرایش شد']);
} else {
    echo json_encode(['error' => 'خطا در ویرایش اسلاید']);
}
$stmt->close();
?>