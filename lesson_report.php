<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
$data   = json_decode(file_get_contents('php://input'), true);

$lessonId    = intval($data['lesson_id'] ?? 0);
$type        = trim($data['type']        ?? '');
$textContent = trim($data['text']        ?? '');

if (!$userId || !$lessonId) {
    echo json_encode(['error' => 'invalid']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO lesson_reports (lesson_id, user_id, type, text_content)
    VALUES (?, ?, ?, ?)
");
$stmt->bind_param('iiss', $lessonId, $userId, $type, $textContent);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'گزارش ارسال شد'], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
