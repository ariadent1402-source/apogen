<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['error' => 'شناسه نقش الزامی است']);
    exit;
}

// جلوگیری از حذف نقش super_admin (id=1)
if ($id == 1) {
    echo json_encode(['error' => 'نقش super_admin قابل حذف نیست']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM roles WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'نقش حذف شد']);
} else {
    echo json_encode(['error' => 'خطا در حذف نقش']);
}
$stmt->close();
?>