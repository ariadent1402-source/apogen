<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId = getExamUserId($conn);
if (!$userId) { echo json_encode([]); exit; }

$stmt = $conn->prepare("SELECT * FROM lesson_progress WHERE user_id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE);
$stmt->close();
