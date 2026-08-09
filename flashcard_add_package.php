<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$title = trim($data['title'] ?? '');
$description = $data['description'] ?? '';
$price = intval($data['price'] ?? 0);
$image = $data['image'] ?? '';
$is_active = isset($data['is_active']) ? intval($data['is_active']) : 1;

if ($title === '') {
    echo json_encode(['error' => 'عنوان پکیج الزامی است']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO flashcard_packages (title, description, price, image, is_active) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("ssisi", $title, $description, $price, $image, $is_active);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'پکیج با موفقیت اضافه شد', 'id' => $conn->insert_id]);
} else {
    echo json_encode(['error' => 'خطا در افزودن پکیج: ' . $stmt->error]);
}
$stmt->close();
