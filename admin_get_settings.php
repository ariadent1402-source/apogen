<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT * FROM settings");
$settings = [];
while ($row = $result->fetch_assoc()) {
    $settings[$row['key']] = $row['value'];
}
echo json_encode($settings);
?>