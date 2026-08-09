<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT * FROM slides ORDER BY `order` ASC");
$slides = [];
while ($row = $result->fetch_assoc()) {
    $slides[] = $row;
}
echo json_encode($slides);
?>