<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT * FROM coupon_codes ORDER BY id DESC");
$coupons = [];
while ($row = $result->fetch_assoc()) {
    $coupons[] = $row;
}
echo json_encode($coupons, JSON_UNESCAPED_UNICODE);
?>