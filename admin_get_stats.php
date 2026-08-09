<?php
require_once 'admin_auth.php';
checkAdminAuth();

$stats['total_users'] = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$stats['total_products'] = $conn->query("SELECT COUNT(*) as c FROM products WHERE active=1")->fetch_assoc()['c'];
$stats['monthly_orders'] = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='paid' AND MONTH(order_date)=MONTH(CURRENT_DATE())")->fetch_assoc()['c'];
$stats['monthly_income'] = $conn->query("SELECT SUM(total) as s FROM orders WHERE status='paid' AND MONTH(order_date)=MONTH(CURRENT_DATE())")->fetch_assoc()['s'] ?? 0;
echo json_encode($stats);
?>