<?php
require_once 'admin_auth.php';
checkAdminAuth();

$sql = "SELECT t.*, u.full_name as user_name FROM tickets t LEFT JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC";
$result = $conn->query($sql);
$tickets = [];
while ($row = $result->fetch_assoc()) {
    $tickets[] = $row;
}
echo json_encode($tickets);
?>