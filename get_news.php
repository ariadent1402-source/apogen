<?php
require_once 'config.php';
$stmt = $conn->prepare("SELECT id, slug, title, summary, content, image, created_at FROM news ORDER BY created_at DESC LIMIT 10");
$stmt->execute();
$result = $stmt->get_result();
$news = [];
while ($row = $result->fetch_assoc()) {
    $news[] = $row;
}
echo json_encode($news);
?>