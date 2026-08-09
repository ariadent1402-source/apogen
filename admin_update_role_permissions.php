<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$role_id = intval($data['role_id'] ?? 0);
$permission_ids = $data['permission_ids'] ?? [];

if (!$role_id) {
    http_response_code(400);
    echo json_encode(['error' => 'شناسه نقش الزامی است']);
    exit;
}

try {
    // حذف دسترسی‌های قبلی
    $conn->query("DELETE FROM role_permissions WHERE role_id = $role_id");

    // افزودن دسترسی‌های جدید
    if (!empty($permission_ids)) {
        $stmt = $conn->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($permission_ids as $perm_id) {
            $stmt->bind_param("ii", $role_id, $perm_id);
            $stmt->execute();
        }
        $stmt->close();
    }

    echo json_encode(['success' => true, 'message' => 'دسترسی‌ها با موفقیت به‌روزرسانی شد']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'خطا در ذخیره دسترسی‌ها: ' . $e->getMessage()]);
}
?>