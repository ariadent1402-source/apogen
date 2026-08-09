<?php
require_once 'admin_auth.php';
checkAdminAuth();

$sql = "SELECT o.id, o.user_id, o.total, o.status, o.order_date, u.full_name as user_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC";
        
$result = $conn->query($sql);
$orders = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $order_id = intval($row['id']);
        
        // استخراج نام اقلام خریداری شده از جدول واسط order_items دیتابیس شما
        $items_sql = "SELECT p.title FROM order_items oi 
                      JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = $order_id";
        $items_result = $conn->query($items_sql);
        
        $titles = [];
        if ($items_result) {
            while ($item = $items_result->fetch_assoc()) {
                $titles[] = $item['title'];
            }
        }
        
        // همگام‌سازی کامل با متغیر product_title در فایل فرانت‌اَند شما
        $row['product_title'] = !empty($titles) ? implode(' + ', $titles) : 'محصول عمومی';
        $orders[] = $row;
    }
}

echo json_encode($orders, JSON_UNESCAPED_UNICODE);
?>