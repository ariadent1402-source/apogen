<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
$data   = json_decode(file_get_contents('php://input'), true);

$lessonId = intval($data['lesson_id'] ?? 0);
$isFav    = intval($data['is_fav']    ?? 0);

if (!$userId || !$lessonId) {
    echo json_encode(['error' => 'invalid']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO lesson_progress (user_id, lesson_id, is_fav, status)
    VALUES (?, ?, ?, 'not_started')
    ON DUPLICATE KEY UPDATE is_fav = VALUES(is_fav)
");
$stmt->bind_param('iii', $userId, $lessonId, $isFav);

if ($stmt->execute()) {
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
