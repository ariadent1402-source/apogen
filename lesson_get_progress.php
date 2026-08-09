<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId   = getExamUserId($conn);
$lessonId = intval($_GET['lesson_id'] ?? 0);

if (!$userId || !$lessonId) {
    echo json_encode(['status' => 'not_started', 'scroll_pct' => 0, 'time_spent' => 0]);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM lesson_progress WHERE user_id = ? AND lesson_id = ?");
$stmt->bind_param('ii', $userId, $lessonId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode(
    $row ?: ['status' => 'not_started', 'scroll_pct' => 0, 'time_spent' => 0],
    JSON_UNESCAPED_UNICODE
);
