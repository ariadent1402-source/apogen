<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

$title = trim($data['title'] ?? '');
$description = $data['description'] ?? '';
$price = intval($data['price'] ?? 0);
$image = $data['image'] ?? '';
$is_active = isset($data['is_active']) ? intval($data['is_active']) : 1;

if ($title === '') {
    echo json_encode(['error' => 'عنوان پکیج الزامی است']);
    exit;
}

$stmt = $conn->prepare("UPDATE flashcard_packages SET title=?, description=?, price=?, image=?, is_active=? WHERE id=?");
$stmt->bind_param("ssisii", $title, $description, $price, $image, $is_active, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'پکیج با موفقیت ویرایش شد']);
} else {
    echo json_encode(['error' => 'خطا در ویرایش پکیج: ' . $stmt->error]);
}
$stmt->close();
