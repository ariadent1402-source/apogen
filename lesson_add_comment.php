<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
$data   = json_decode(file_get_contents('php://input'), true);

$lessonId = intval($data['lesson_id'] ?? 0);
$message  = trim($data['message']     ?? '');

if (!$userId || !$lessonId || !$message) {
    echo json_encode(['error' => 'اطلاعات ناقص']);
    exit;
}
if (mb_strlen($message) > 1000) {
    echo json_encode(['error' => 'متن خیلی طولانی است']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO lesson_comments (lesson_id, user_id, message)
    VALUES (?, ?, ?)
");
$stmt->bind_param('iis', $lessonId, $userId, $message);

if ($stmt->execute()) {
    // به‌روزرسانی تعداد نظرات تاییدشده
    $conn->query("
        UPDATE lessons
        SET comment_count = (
            SELECT COUNT(*) FROM lesson_comments
            WHERE lesson_id = $lessonId AND status = 'approved'
        )
        WHERE id = $lessonId
    ");
    echo json_encode(['success' => true, 'message' => 'نظر ثبت شد و پس از تایید نمایش داده می‌شود'], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();
