<?php
require_once 'admin_auth.php';
checkAdminAuth();

$sql = "SELECT f.*, 
        fc.name as field_name, fs.name as subject_name, fs.background_image,
        fch.name as chapter_name, ft.name as topic_name
        FROM flashcards f
        LEFT JOIN flashcard_topics ft ON f.topic_id = ft.id
        LEFT JOIN flashcard_chapters fch ON ft.chapter_id = fch.id
        LEFT JOIN flashcard_subjects fs ON fch.subject_id = fs.id
        LEFT JOIN flashcard_fields fc ON fs.field_id = fc.id
        ORDER BY f.id DESC";
$result = $conn->query($sql);
$cards = [];
while ($row = $result->fetch_assoc()) {
    $cards[] = $row;
}
echo json_encode($cards);
?>