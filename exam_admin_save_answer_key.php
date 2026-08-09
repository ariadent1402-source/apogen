<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$exam_id = intval($data['exam_id'] ?? 0);
$answers = $data['answers'] ?? [];

if (!$exam_id) { echo json_encode(['error' => 'شناسه آزمون نامعتبر']); exit; }
if (empty($answers)) { echo json_encode(['error' => 'پاسخنامه خالی است']); exit; }

$saved = 0; $errors = [];

foreach ($answers as $a) {
    $qnum    = intval($a['question_number'] ?? 0);
    $correct = ($a['correct_answer'] !== '' && $a['correct_answer'] !== null) ? intval($a['correct_answer']) : null;
    $score   = floatval($a['score'] ?? 3);
    $neg     = floatval($a['negative_score'] ?? 1);
    $expl    = $a['explanation']     ?? '';
    $explImg = $a['explanation_img'] ?? '';
    $lid     = !empty($a['lesson_id']) ? intval($a['lesson_id']) : null;
    $tid     = !empty($a['topic_id'])  ? intval($a['topic_id'])  : null;
    $sub     = $a['subtopic']   ?? '';
    $diff    = in_array($a['difficulty'] ?? '', ['easy','medium','hard']) ? $a['difficulty'] : 'medium';

    if (!$qnum) { $errors[] = "شماره سوال نامعتبر"; continue; }

    // چک وجود رکورد
    $chk = $conn->prepare("SELECT id FROM exam_questions WHERE exam_id=? AND question_number=?");
    $chk->bind_param("ii", $exam_id, $qnum);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($exists) {
        $s = $conn->prepare("UPDATE exam_questions SET
            correct_answer=?, score=?, negative_score=?,
            explanation=?, explanation_img=?,
            lesson_id=?, topic_id=?, subtopic=?, difficulty=?
            WHERE exam_id=? AND question_number=?");
        $s->bind_param("iddssiissii",
            $correct, $score, $neg,
            $expl, $explImg,
            $lid, $tid, $sub, $diff,
            $exam_id, $qnum);
    } else {
        $s = $conn->prepare("INSERT INTO exam_questions
            (exam_id, question_number, correct_answer, score, negative_score,
             explanation, explanation_img, lesson_id, topic_id, subtopic, difficulty)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $s->bind_param("iiiddssiiss",
            $exam_id, $qnum, $correct, $score, $neg,
            $expl, $explImg, $lid, $tid, $sub, $diff);
    }
    if ($s->execute()) $saved++;
    else $errors[] = "خطا سوال $qnum: " . $s->error;
    $s->close();
}

echo json_encode(['success' => true, 'saved' => $saved, 'errors' => $errors,
    'message' => "$saved سوال ذخیره شد"]);
