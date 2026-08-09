<?php
require_once 'admin_auth.php';
checkAdminAuth();

$role_id = isset($_GET['role_id']) ? intval($_GET['role_id']) : 0;
if (!$role_id) {
    echo json_encode(['active_permissions' => []]);
    exit;
}

$stmt = $conn->prepare("
    SELECT p.name, p.id
    FROM role_permissions rp
    JOIN permissions p ON rp.permission_id = p.id
    WHERE rp.role_id = ?
");
$stmt->bind_param("i", $role_id);
$stmt->execute();
$result = $stmt->get_result();
$perms = [];
while ($row = $result->fetch_assoc()) {
    // برمی‌گردانیم name به عنوان id تا در admin panel checkbox ها درست تیک بخورند
    $perms[] = ['id' => $row['name'], 'name' => $row['name']];
}
$stmt->close();
echo json_encode(['active_permissions' => $perms]);
