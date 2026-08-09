<?php
require_once 'admin_auth.php';
checkAdminAuth();

$chapter_id = isset($_GET['chapter_id']) ? intval($_GET['chapter_id']) : 0;
$sql = "SELECT id, name FROM flashcard_topics";
if ($chapter_id > 0) {
    $sql .= " WHERE chapter_id = $chapter_id";
}
$sql .= " ORDER BY name";
$result = $conn->query($sql);
$topics = [];
while ($row = $result->fetch_assoc()) {
    $topics[] = $row;
}
echo json_encode($topics);
?>