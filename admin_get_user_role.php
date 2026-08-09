<?php
require_once 'admin_auth.php';
checkAdminAuth();

$user_id = $_SESSION['user_id'];

// دریافت نقش کاربر
$roleStmt = $conn->prepare("
    SELECT r.id, r.name as role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.id = ?
");
$roleStmt->bind_param("i", $user_id);
$roleStmt->execute();
$roleResult = $roleStmt->get_result();
$roleData = $roleResult->fetch_assoc();

// دریافت دسترسی‌های کاربر
$permStmt = $conn->prepare("
    SELECT p.name 
    FROM users u
    JOIN role_permissions rp ON u.role_id = rp.role_id
    JOIN permissions p ON rp.permission_id = p.id
    WHERE u.id = ?
");
$permStmt->bind_param("i", $user_id);
$permStmt->execute();
$permResult = $permStmt->get_result();
$permissions = [];
while ($row = $permResult->fetch_assoc()) {
    $permissions[] = $row['name'];
}

echo json_encode([
    'role_id' => $roleData['id'] ?? 0,
    'role_name' => $roleData['role_name'] ?? 'student',
    'permissions' => $permissions
], JSON_UNESCAPED_UNICODE);
?>