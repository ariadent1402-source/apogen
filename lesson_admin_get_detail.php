<?php
require_once 'config.php';
require_once 'admin_auth.php';
header('Content-Type: application/json; charset=utf-8');

$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'id required']); exit; }

$stmt = $conn->prepare("
    SELECT l.*,
           ff.name AS field_name, fs.name AS subject_name,
           fc.name AS chapter_name, ft.name AS topic_name
    FROM lessons l
    LEFT JOIN flashcard_fields   ff ON ff.id = l.field_id
    LEFT JOIN flashcard_subjects fs ON fs.id = l.subject_id
    LEFT JOIN flashcard_chapters fc ON fc.id = l.chapter_id
    LEFT JOIN flashcard_topics   ft ON ft.id = l.topic_id
    WHERE l.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();

if (!$lesson) { echo json_encode(['error' => 'not found']); exit; }

foreach (['summary', 'faqs', 'practices'] as $field) {
    $lesson[$field] = json_decode($lesson[$field] ?? '[]', true) ?: [];
}
$lesson['attachments'] = json_decode($lesson['attachments'] ?? '[]', true) ?: [];

$sr = $conn->prepare("SELECT product_id FROM lesson_access_rules WHERE lesson_id = ?");
$sr->bind_param('i', $id);
$sr->execute();
$lesson['access_rules'] = $sr->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($lesson, JSON_UNESCAPED_UNICODE);
