<?php
require_once 'admin_auth.php';
checkAdminAuth();

$user_id = $_GET['user_id'] ?? 0;
if(!$user_id) { echo json_encode([]); exit; }
$stmt = $conn->prepare("SELECT p.title, p.price, up.purchase_date FROM user_purchases up JOIN products p ON up.product_id=p.id WHERE up.user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$purchases = [];
while($row = $result->fetch_assoc()) $purchases[] = $row;
echo json_encode($purchases);
?>