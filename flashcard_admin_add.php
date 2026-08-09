<?php
error_reporting(0);
ini_set('display_errors', 0);
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) { echo json_encode(['error' => 'داده‌ای ارسال نشده است']); exit; }

$topic_id       = intval($data['topic_id'] ?? 0);
$title          = $data['title'] ?? '';
$question       = $data['question'] ?? '';
$answer         = $data['answer'] ?? '';
$type           = $data['type'] ?? 'simple';
$question_image = $data['question_image'] ?? '';
$answer_image   = $data['answer_image'] ?? '';
$difficulty     = $data['difficulty'] ?? 'medium';
$tags           = $data['tags'] ?? '';
$source         = $data['source'] ?? '';
$exam_tag       = $data['exam_tag'] ?? '';
$reference      = $data['reference'] ?? '';
$importance     = $data['importance'] ?? 'normal';
$is_active      = isset($data['is_active']) ? intval($data['is_active']) : 1;
$insert_after_id = intval($data['insert_after_id'] ?? 0); // افزودن بعد از کارت خاص

if (empty($question) || empty($answer)) {
    echo json_encode(['error' => 'سوال و پاسخ الزامی است']); exit;
}

$stmt = $conn->prepare("INSERT INTO flashcards 
    (topic_id, title, question, answer, type, question_image, answer_image, difficulty, tags, source, exam_tag, reference, importance, is_active) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issssssssssssi",
    $topic_id, $title, $question, $answer, $type,
    $question_image, $answer_image, $difficulty, $tags, $source,
    $exam_tag, $reference, $importance, $is_active);

if ($stmt->execute()) {
    $new_id = $conn->insert_id;
    $msg = 'فلش کارت با موفقیت اضافه شد';
    if ($insert_after_id) $msg .= " (بعد از کارت #$insert_after_id)";
    echo json_encode(['success' => true, 'message' => $msg, 'id' => $new_id]);
} else {
    echo json_encode(['error' => 'خطا در افزودن: ' . $stmt->error]);
}
$stmt->close();
