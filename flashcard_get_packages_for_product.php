<?php
require_once 'admin_auth.php';
checkAdminAuth();

$stmt = $conn->prepare("SELECT * FROM flashcard_packages ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
$packages = [];
while ($row = $result->fetch_assoc()) {
    $packages[] = $row;
}
echo json_encode($packages);
