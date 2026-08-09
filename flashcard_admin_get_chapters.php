<?php
require_once 'admin_auth.php';
checkAdminAuth();

$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$sql = "SELECT id, name FROM flashcard_chapters";
if ($subject_id > 0) {
    $sql .= " WHERE subject_id = $subject_id";
}
$sql .= " ORDER BY name";
$result = $conn->query($sql);
$chapters = [];
while ($row = $result->fetch_assoc()) {
    $chapters[] = $row;
}
echo json_encode($chapters);
?>