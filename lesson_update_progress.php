<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
$data   = json_decode(file_get_contents('php://input'), true);

$lessonId  = intval($data['lesson_id']  ?? 0);
$status    = $data['status']            ?? 'in_progress';
$timeSpent = intval($data['time_spent'] ?? 0);
$scrollPct = intval($data['scroll_pct'] ?? 0);

if (!$userId || !$lessonId) {
    echo json_encode(['error' => 'invalid']);
    exit;
}

$validStatus = ['not_started', 'in_progress', 'done'];
if (!in_array($status, $validStatus)) $status = 'in_progress';

$stmt = $conn->prepare("
    INSERT INTO lesson_progress (user_id, lesson_id, status, time_spent, scroll_pct, last_read)
    VALUES (?, ?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE
        status     = IF(VALUES(status) = 'done' OR status = 'done', 'done', VALUES(status)),
        time_spent = GREATEST(time_spent, VALUES(time_spent)),
        scroll_pct = GREATEST(scroll_pct, VALUES(scroll_pct)),
        last_read  = NOW()
");
$stmt->bind_param('iisii', $userId, $lessonId, $status, $timeSpent, $scrollPct);

if ($stmt->execute()) {
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
