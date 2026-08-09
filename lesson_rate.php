<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
$data   = json_decode(file_get_contents('php://input'), true);

$lessonId = intval($data['lesson_id'] ?? 0);
$rating   = intval($data['rating']    ?? 0);

if (!$userId || !$lessonId || $rating < 1 || $rating > 5) {
    echo json_encode(['error' => 'اطلاعات نامعتبر']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO lesson_ratings (user_id, lesson_id, rating)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE rating = VALUES(rating)
");
$stmt->bind_param('iii', $userId, $lessonId, $rating);

if ($stmt->execute()) {
    $conn->query("
        UPDATE lessons SET
            avg_rating   = (SELECT AVG(rating)   FROM lesson_ratings WHERE lesson_id = $lessonId),
            rating_count = (SELECT COUNT(*)       FROM lesson_ratings WHERE lesson_id = $lessonId)
        WHERE id = $lessonId
    ");
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
