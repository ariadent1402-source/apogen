<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT * FROM news ORDER BY created_at DESC");
$news = [];
while ($row = $result->fetch_assoc()) {
    $news[] = $row;
}
echo json_encode($news);
?>