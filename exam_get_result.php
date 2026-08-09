<?php
require_once 'config.php';
require_once 'security_middleware.php';
$user_id = requireAuth();

$exam_id    = intval($_GET['exam_id']    ?? 0);
$session_id = intval($_GET['session_id'] ?? 0);
if (!$exam_id) { echo json_encode(['error'=>'شناسه نامعتبر']); exit; }

$now = date('Y-m-d H:i:s');

// اطلاعات آزمون + تنظیمات نمایش کارنامه
$eStmt = $conn->prepare("SELECT * FROM exams WHERE id=?");
$eStmt->bind_param("i",$exam_id); $eStmt->execute();
$exam = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
if (!$exam) { echo json_encode(['error'=>'آزمون یافت نشد']); exit; }

// بررسی زمان انتشار نتایج
$resultAvail = !$exam['result_publish_at'] || $now >= $exam['result_publish_at'];
$answerAvail = !$exam['answer_publish_at'] || $now >= $exam['answer_publish_at'];

// دریافت جلسه
$sStmt = $conn->prepare("SELECT * FROM exam_sessions WHERE exam_id=? AND user_id=? ORDER BY attempt DESC LIMIT 1");
$sStmt->bind_param("ii",$exam_id,$user_id); $sStmt->execute();
$session = $sStmt->get_result()->fetch_assoc(); $sStmt->close();
if (!$session||$session['status']!=='submitted') { echo json_encode(['error'=>'نتیجه‌ای یافت نشد']); exit; }

// نتیجه کلی
$rStmt = $conn->prepare("SELECT * FROM exam_results WHERE session_id=?");
$rStmt->bind_param("i",$session['id']); $rStmt->execute();
$result = $rStmt->get_result()->fetch_assoc(); $rStmt->close();

// نتیجه درسی
$lStmt = $conn->prepare("SELECT erl.*, el.lesson_name FROM exam_result_lessons erl JOIN exam_lessons el ON erl.lesson_id=el.id WHERE erl.result_id=?");
$lStmt->bind_param("i",$result['id']??0); $lStmt->execute();
$lessonResults = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC); $lStmt->close();

// نتیجه زیرگروه + رتبه
$sgStmt = $conn->prepare("SELECT ers.*, esg.name as subgroup_name FROM exam_result_subgroups ers JOIN exam_subgroups esg ON ers.subgroup_id=esg.id WHERE ers.result_id=?");
$sgStmt->bind_param("i",$result['id']??0); $sgStmt->execute();
$sgResults = $sgStmt->get_result()->fetch_all(MYSQLI_ASSOC); $sgStmt->close();

// رتبه کاربر
$rankStmt = $conn->prepare("SELECT COUNT(*)+1 as rank FROM exam_results er2 JOIN exam_sessions es2 ON er2.session_id=es2.id WHERE er2.exam_id=? AND er2.final_score>? AND es2.status='submitted'");
$rankStmt->bind_param("id",$exam_id,$result['final_score']??0); $rankStmt->execute();
$rank = $rankStmt->get_result()->fetch_assoc()['rank'] ?? '-'; $rankStmt->close();

// تعداد شرکت‌کنندگان
$countStmt = $conn->prepare("SELECT COUNT(*) c FROM exam_sessions WHERE exam_id=? AND status='submitted'");
$countStmt->bind_param("i",$exam_id); $countStmt->execute();
$totalParticipants = $countStmt->get_result()->fetch_assoc()['c']; $countStmt->close();

// پاسخ‌های کاربر (اگر پاسخنامه منتشر شده)
$userAnswers = [];
if ($answerAvail) {
    $aStmt = $conn->prepare("SELECT ea.question_id, ea.selected_option, eq.correct_answer, eq.question_number, eq.question_text, eq.option_1, eq.option_2, eq.option_3, eq.option_4, eq.explanation, el.lesson_name
        FROM exam_answers ea
        JOIN exam_questions eq ON ea.question_id=eq.id
        LEFT JOIN exam_lessons el ON eq.lesson_id=el.id
        WHERE ea.session_id=? ORDER BY eq.question_number");
    $aStmt->bind_param("i",$session['id']); $aStmt->execute();
    $userAnswers = $aStmt->get_result()->fetch_all(MYSQLI_ASSOC); $aStmt->close();
}

// فایل‌های قابل دانلود
$filesStmt = $conn->prepare("SELECT * FROM exam_files WHERE exam_id=? AND download_when IN ('always','after_exam','after_results','participants_only')");
$filesStmt->bind_param("i",$exam_id); $filesStmt->execute();
$files = $filesStmt->get_result()->fetch_all(MYSQLI_ASSOC); $filesStmt->close();

echo json_encode([
    'exam'              => ['title'=>$exam['title'],'result_publish_at'=>$exam['result_publish_at'],'answer_publish_at'=>$exam['answer_publish_at']],
    'result_available'  => $resultAvail,
    'answer_available'  => $answerAvail,
    'result'            => $resultAvail ? $result : null,
    'lesson_results'    => $resultAvail ? $lessonResults : [],
    'subgroup_results'  => $resultAvail ? $sgResults : [],
    'rank'              => $resultAvail ? $rank : null,
    'total_participants'=> $resultAvail ? $totalParticipants : null,
    'user_answers'      => $userAnswers,
    'files'             => $files,
]);
