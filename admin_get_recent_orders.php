<?php
require_once 'admin_auth.php';
checkAdminAuth();

$sql = "SELECT o.id, o.total, o.order_date, u.full_name as user_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.status = 'paid' 
        ORDER BY o.order_date DESC 
        LIMIT 5";
$result = $conn->query($sql);
$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
echo json_encode($orders);
?>