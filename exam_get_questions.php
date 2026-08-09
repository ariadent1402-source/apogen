<?php
require_once 'config.php';
require_once 'security_middleware.php';
$user_id = requireAuth();

$session_id = intval($_GET['session_id'] ?? 0);
$exam_id    = intval($_GET['exam_id'] ?? 0);
if (!$session_id || !$exam_id) { echo json_encode(['error'=>'داده ناقص']); exit; }

// تایید مالکیت جلسه
$sess = $conn->prepare("SELECT * FROM exam_sessions WHERE id=? AND user_id=? AND exam_id=?");
$sess->bind_param("iii", $session_id, $user_id, $exam_id);
$sess->execute();
$session = $sess->get_result()->fetch_assoc();
$sess->close();
if (!$session) { echo json_encode(['error'=>'جلسه نامعتبر']); exit; }
if ($session['status'] === 'submitted') { echo json_encode(['error'=>'این آزمون قبلاً تحویل داده شده است']); exit; }

// اطلاعات آزمون
$eStmt = $conn->prepare("SELECT * FROM exams WHERE id=?");
$eStmt->bind_param("i", $exam_id);
$eStmt->execute();
$exam = $eStmt->get_result()->fetch_assoc();
$eStmt->close();

// سوالات (بدون پاسخ صحیح)
$qStmt = $conn->prepare("SELECT id, question_number, question_text, question_image, option_1, option_2, option_3, option_4, option_5, score, negative_score, lesson_id FROM exam_questions WHERE exam_id=? ORDER BY question_number");
$qStmt->bind_param("i", $exam_id);
$qStmt->execute();
$questions = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$qStmt->close();

// پاسخ‌های ثبت‌شده قبلی
$aStmt = $conn->prepare("SELECT question_id, selected_option, is_marked FROM exam_answers WHERE session_id=?");
$aStmt->bind_param("i", $session_id);
$aStmt->execute();
$rawAnswers = $aStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$aStmt->close();
$answers = [];
foreach ($rawAnswers as $a) {
    $answers[$a['question_id']] = ['selected'=>$a['selected_option'],'marked'=>$a['is_marked']];
}

// تصادفی‌سازی (اگر فعال باشد، بر اساس seed ثابت user+session)
if ($exam['shuffle_questions']) {
    $seed = $user_id * 1000 + $session_id;
    mt_srand($seed);
    shuffle($questions);
}

echo json_encode([
    'exam'      => [
        'id'              => $exam['id'],
        'title'           => $exam['title'],
        'duration'        => $exam['duration_minutes'],
        'exam_type'       => $exam['exam_type'],
        'pdf_questions'   => $exam['pdf_questions'],
        'negative_score'  => $exam['negative_score'],
        'allow_back'      => $exam['allow_back'],
        'auto_save'       => $exam['auto_save'],
        'show_timer'      => $exam['show_timer'],
        'options_count'   => $exam['options_count'],
        'shuffle_options' => $exam['shuffle_options'],
    ],
    'session'   => ['id'=>$session_id,'started_at'=>$session['started_at'],'status'=>$session['status']],
    'questions' => $questions,
    'answers'   => $answers,
]);
