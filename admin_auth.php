<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

function checkAdminAuth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    // بررسی اینکه آیا کاربر نقش مدیریتی دارد یا خیر
    $is_admin = $_SESSION['is_admin'] ?? false;
    if (!$is_admin) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    return $_SESSION['user_id'];
}

function getUserPermissions($user_id) {
    global $conn;
    $permissions = [];
    $stmt = $conn->prepare("
        SELECT p.name FROM users u
        JOIN role_permissions rp ON u.role_id = rp.role_id
        JOIN permissions p ON rp.permission_id = p.id
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $permissions[] = $row['name'];
    }
    $stmt->close();
    return $permissions;
}

function hasPermission($permission_name) {
    if (!isset($_SESSION['user_id'])) return false;
    $user_id = $_SESSION['user_id'];
    $permissions = getUserPermissions($user_id);
    return in_array($permission_name, $permissions);
}

function checkSectionPermission($required_permission) {
    $role = $_SESSION['user_role'] ?? '';
    // سوپر ادمین به همه جا دسترسی دارد
    if ($role === 'super_admin') return true;
    return hasPermission($required_permission);
}
?>