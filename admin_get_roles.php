<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT id, name FROM roles ORDER BY id ASC");
$roles = [];
while ($row = $result->fetch_assoc()) {
    $roles[] = $row;
}
echo json_encode($roles, JSON_UNESCAPED_UNICODE);
?>