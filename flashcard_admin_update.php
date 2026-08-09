<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'شناسه نامعتبر']);
    exit;
}

$topic_id = intval($data['topic_id'] ?? 0);
$title = $data['title'] ?? '';
$question = $data['question'] ?? '';
$answer = $data['answer'] ?? '';
$type = $data['type'] ?? 'simple';
$question_image = $data['question_image'] ?? '';
$answer_image = $data['answer_image'] ?? '';
$difficulty = $data['difficulty'] ?? 'medium';
$tags = $data['tags'] ?? '';
$source = $data['source'] ?? '';
$exam_tag = $data['exam_tag'] ?? '';
$reference = $data['reference'] ?? '';
$importance = $data['importance'] ?? 'normal';
$is_active = isset($data['is_active']) ? intval($data['is_active']) : 1;

$stmt = $conn->prepare("UPDATE flashcards SET 
    topic_id=?, title=?, question=?, answer=?, type=?, question_image=?, answer_image=?, 
    difficulty=?, tags=?, source=?, exam_tag=?, reference=?, importance=?, is_active=? 
    WHERE id=?");
$stmt->bind_param("issssssssssssii", $topic_id, $title, $question, $answer, $type, 
    $question_image, $answer_image, $difficulty, $tags, $source, $exam_tag, $reference, $importance, $is_active, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'فلش کارت با موفقیت ویرایش شد']);
} else {
    echo json_encode(['error' => 'خطا در ویرایش: ' . $stmt->error]);
}
$stmt->close();
?>