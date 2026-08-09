<?php
require_once 'admin_auth.php';
checkAdminAuth();

$field_id = isset($_GET['field_id']) ? intval($_GET['field_id']) : 0;
$sql = "SELECT id, name, background_image FROM flashcard_subjects";
if ($field_id > 0) {
    $sql .= " WHERE field_id = $field_id";
}
$sql .= " ORDER BY name";
$result = $conn->query($sql);
$subjects = [];
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}
echo json_encode($subjects);
?>