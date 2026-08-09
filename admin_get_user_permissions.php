<?php
require_once 'admin_auth.php';
checkAdminAuth();

$user_id = $_SESSION['user_id'];
$permissions = getUserPermissions($user_id);

echo json_encode($permissions, JSON_UNESCAPED_UNICODE);
?>