<?php
require_once 'admin_auth.php';
checkAdminAuth();

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
if (!$exam_id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

// آمار کلی آزمون
$stmt = $conn->prepare("SELECT
    COUNT(DISTINCT es.user_id) as participant_count,
    COUNT(DISTINCT CASE WHEN es.status='submitted' THEN es.user_id END) as submitted_count,
    ROUND(AVG(er.percentage),2) as avg_percentage,
    ROUND(AVG(er.final_score),2) as avg_score,
    ROUND(MAX(er.final_score),2) as max_score,
    ROUND(MIN(er.final_score),2) as min_score,
    ROUND(AVG(er.time_spent),0) as avg_time
    FROM exam_sessions es
    LEFT JOIN exam_results er ON er.session_id = es.id
    WHERE es.exam_id = ? AND es.status = 'submitted'");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$overall = $stmt->get_result()->fetch_assoc();
$stmt->close();

// تحلیل هر سوال
$stmt = $conn->prepare("SELECT
    eq.question_number, eq.correct_answer, eq.difficulty,
    COUNT(ea.id) as total_answers,
    SUM(CASE WHEN ea.selected_option = eq.correct_answer THEN 1 ELSE 0 END) as correct_count,
    SUM(CASE WHEN ea.selected_option IS NULL OR ea.selected_option = 0 THEN 1 ELSE 0 END) as unanswered_count,
    SUM(CASE WHEN ea.selected_option != eq.correct_answer AND ea.selected_option IS NOT NULL AND ea.selected_option != 0 THEN 1 ELSE 0 END) as wrong_count,
    SUM(CASE WHEN ea.selected_option = 1 THEN 1 ELSE 0 END) as opt1,
    SUM(CASE WHEN ea.selected_option = 2 THEN 1 ELSE 0 END) as opt2,
    SUM(CASE WHEN ea.selected_option = 3 THEN 1 ELSE 0 END) as opt3,
    SUM(CASE WHEN ea.selected_option = 4 THEN 1 ELSE 0 END) as opt4,
    ROUND(AVG(ea.time_spent),1) as avg_time_spent
    FROM exam_questions eq
    LEFT JOIN exam_answers ea ON ea.question_id = eq.id
    WHERE eq.exam_id = ?
    GROUP BY eq.id
    ORDER BY eq.question_number");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$question_analysis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// محاسبه ضریب سختی و ضریب تمایز برای هر سوال
foreach ($question_analysis as &$q) {
    $total = $q['total_answers'] ?: 1;
    $q['difficulty_index'] = round($q['correct_count'] / $total * 100, 1); // درصد صحیح
    $q['wrong_percent']    = round($q['wrong_count'] / $total * 100, 1);
    $q['unanswered_percent'] = round($q['unanswered_count'] / $total * 100, 1);
}
unset($q);

// تحلیل دروس
$stmt = $conn->prepare("SELECT
    el.lesson_name,
    COUNT(DISTINCT erl.result_id) as participant_count,
    ROUND(AVG(erl.percentage),2) as avg_percentage,
    ROUND(MAX(erl.percentage),2) as max_percentage,
    ROUND(MIN(erl.percentage),2) as min_percentage
    FROM exam_lessons el
    LEFT JOIN exam_result_lessons erl ON erl.lesson_id = el.id
    WHERE el.exam_id = ?
    GROUP BY el.id
    ORDER BY el.sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$lesson_analysis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// تحلیل زیرگروه‌ها
$stmt = $conn->prepare("SELECT
    esg.name as subgroup_name,
    ROUND(AVG(ers.score),2) as avg_score,
    ROUND(AVG(ers.traz),0) as avg_traz,
    ROUND(MAX(ers.traz),0) as max_traz,
    ROUND(MIN(ers.traz),0) as min_traz
    FROM exam_subgroups esg
    LEFT JOIN exam_result_subgroups ers ON ers.subgroup_id = esg.id
    WHERE esg.exam_id = ?
    GROUP BY esg.id
    ORDER BY esg.sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$subgroup_analysis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// لیست شرکت‌کنندگان با نمره (برای export)
$stmt = $conn->prepare("SELECT
    u.full_name, u.phone, u.national_code,
    er.correct, er.wrong, er.unanswered,
    er.percentage, er.final_score, er.time_spent,
    es.started_at, es.submitted_at
    FROM exam_sessions es
    JOIN users u ON es.user_id = u.id
    LEFT JOIN exam_results er ON er.session_id = es.id
    WHERE es.exam_id = ? AND es.status = 'submitted'
    ORDER BY er.final_score DESC");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$participants_report = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'overall'            => $overall,
    'question_analysis'  => $question_analysis,
    'lesson_analysis'    => $lesson_analysis,
    'subgroup_analysis'  => $subgroup_analysis,
    'participants'       => $participants_report
]);
