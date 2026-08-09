<?php
require_once 'config.php';

$stmt = $conn->prepare("SELECT * FROM flashcard_packages WHERE is_active = 1 ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
$packages = [];
while ($row = $result->fetch_assoc()) {
    $packages[] = $row;
}
echo json_encode($packages);
?>