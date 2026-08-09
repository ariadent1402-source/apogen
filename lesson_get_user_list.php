<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
if (!$userId) { echo json_encode([]); exit; }

$stmt = $conn->prepare("
    SELECT
        l.id, l.title, l.brief, l.thumbnail,
        l.read_time, l.difficulty, l.is_important, l.tags,
        l.has_video, l.has_pdf, l.has_audio,
        l.sort_order, l.access_type,
        ff.name AS field_name,
        fs.name AS subject_name,
        fc.name AS chapter_name,
        ft.name AS topic_name,
        l.field_id, l.subject_id, l.chapter_id, l.topic_id,
        (SELECT COUNT(*) FROM question_bank qb WHERE qb.topic_id = l.topic_id) AS quiz_count,
        (SELECT COUNT(*) FROM flashcards f WHERE f.topic_id = l.topic_id AND f.is_active = 1) AS fc_count,
        CASE
            WHEN l.access_type = 'free'      THEN 1
            WHEN l.access_type = 'all_users' THEN 1
            WHEN EXISTS (
                SELECT 1 FROM lesson_access_rules lar
                JOIN user_purchases up ON up.product_id = lar.product_id
                WHERE lar.lesson_id = l.id AND up.user_id = ?
            ) THEN 1
            ELSE 0
        END AS has_access
    FROM lessons l
    LEFT JOIN flashcard_fields   ff ON ff.id = l.field_id
    LEFT JOIN flashcard_subjects fs ON fs.id = l.subject_id
    LEFT JOIN flashcard_chapters fc ON fc.id = l.chapter_id
    LEFT JOIN flashcard_topics   ft ON ft.id = l.topic_id
    WHERE l.status = 'published'
    ORDER BY l.field_id, l.subject_id, l.sort_order, l.id
");
$stmt->bind_param('i', $userId);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE);
$stmt->close();
