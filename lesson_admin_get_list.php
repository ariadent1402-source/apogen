<?php
require_once 'config.php';
require_once 'admin_auth.php';
header('Content-Type: application/json; charset=utf-8');

$stmt = $conn->prepare("
    SELECT l.*,
           ff.name  AS field_name,
           fs.name  AS subject_name,
           fc.name  AS chapter_name,
           ft.name  AS topic_name,
           (SELECT COUNT(*) FROM lesson_comments lc WHERE lc.lesson_id=l.id AND lc.status='approved') AS comment_count
    FROM lessons l
    LEFT JOIN flashcard_fields   ff ON ff.id = l.field_id
    LEFT JOIN flashcard_subjects fs ON fs.id = l.subject_id
    LEFT JOIN flashcard_chapters fc ON fc.id = l.chapter_id
    LEFT JOIN flashcard_topics   ft ON ft.id = l.topic_id
    ORDER BY l.sort_order ASC, l.created_at DESC
");
$stmt->execute();
$lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stats = [
    'total'       => count($lessons),
    'published'   => count(array_filter($lessons, fn($l) => $l['status'] === 'published')),
    'draft'       => count(array_filter($lessons, fn($l) => $l['status'] === 'draft')),
    'total_views' => array_sum(array_column($lessons, 'views')),
];

echo json_encode(['lessons' => $lessons, 'stats' => $stats], JSON_UNESCAPED_UNICODE);
$stmt->close();
