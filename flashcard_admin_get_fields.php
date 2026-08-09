<?php
require_once 'admin_auth.php';
checkAdminAuth();

$result = $conn->query("SELECT id, name FROM flashcard_fields ORDER BY name");
$fields = [];
while ($row = $result->fetch_assoc()) {
    $fields[] = $row;
}
echo json_encode($fields);
?>