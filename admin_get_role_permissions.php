<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$role_id = isset($_GET['role_id']) ? intval($_GET['role_id']) : 0;

if ($role_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'شناسه نقش الزامی است']);
    exit;
}

try {
    // 1. دریافت تمام دسترسی‌ها
    $all_permissions = [];
    // برای جلوگیری از خطای description، از `id` و `name` استفاده می‌کنیم
    $res1 = $conn->query("SELECT id, name FROM permissions");
    if ($res1) {
        while ($row = $res1->fetch_assoc()) {
            $all_permissions[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'description' => '' // مقدار پیش‌فرض برای جلوگیری از خطا در فرانت‌اند
            ];
        }
    } else {
        // اگر جدول permissions خالی است یا وجود ندارد
        throw new Exception("جدول permissions وجود ندارد یا خالی است");
    }

    // 2. دریافت دسترسی‌های اختصاص داده شده به این نقش
    $active_permissions = [];
    $res2 = $conn->query("SELECT permission_id FROM role_permissions WHERE role_id = $role_id");
    if ($res2) {
        while ($row = $res2->fetch_assoc()) {
            $active_permissions[] = intval($row['permission_id']);
        }
    }

    // 3. خروجی JSON
    echo json_encode([
        'all_permissions' => $all_permissions,
        'active_permissions' => $active_permissions
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'خطای داخلی سرور: ' . $e->getMessage()]);
}
?>