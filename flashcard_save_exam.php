<?php
require_once 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) { echo json_encode(['error' => 'Unauthorized']); exit; }

$data = json_decode(file_get_contents('php://input'), true);
$title          = trim($data['title'] ?? 'آزمون فلش کارت');
$total          = intval($data['total_questions'] ?? 0);
$correct        = intval($data['correct_answers'] ?? 0);
$wrong          = intval($data['wrong_answers'] ?? 0);
$answers        = $data['answers'] ?? []; // [['flashcard_id'=>1,'is_correct'=>true],...]

if (!$total) { echo json_encode(['error' => 'داده آزمون ناقص']); exit; }

$stmt = $conn->prepare("INSERT INTO flashcard_exams (user_id, title, total_questions, correct_answers, wrong_answers) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("isiii", $user_id, $title, $total, $correct, $wrong);
$stmt->execute();
$exam_id = $conn->insert_id;
$stmt->close();

if ($exam_id && count($answers)) {
    $stmt = $conn->prepare("INSERT INTO flashcard_exam_answers (exam_id, flashcard_id, is_correct) VALUES (?, ?, ?)");
    foreach ($answers as $a) {
        $fc_id    = intval($a['flashcard_id'] ?? 0);
        $is_corr  = empty($a['is_correct']) ? 0 : 1;
        if ($fc_id) $stmt->bind_param("iii", $exam_id, $fc_id, $is_corr) && $stmt->execute();
    }
    $stmt->close();
}

echo json_encode(['success' => true, 'exam_id' => $exam_id]);
