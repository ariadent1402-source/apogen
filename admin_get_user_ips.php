<?php
require_once 'admin_auth.php';
checkAdminAuth();

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if (!$user_id) { echo json_encode([]); exit; }

$stmt = $conn->prepare("SELECT ip_address, first_seen, last_seen FROM user_ips WHERE user_id=? ORDER BY last_seen DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
$stmt->close();
