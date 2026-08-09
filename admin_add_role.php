<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$name = trim($data['name'] ?? '');

if (empty($name)) {
    echo json_encode(['error' => 'نام نقش الزامی است']);
    exit;
}

// بررسی تکراری نبودن نام
$check = $conn->prepare("SELECT id FROM roles WHERE name = ?");
$check->bind_param("s", $name);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['error' => 'این نقش قبلاً وجود دارد']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO roles (name) VALUES (?)");
$stmt->bind_param("s", $name);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'نقش جدید اضافه شد']);
} else {
    echo json_encode(['error' => 'خطا در افزودن نقش: ' . $stmt->error]);
}
$stmt->close();
?>