<?php
require_once 'admin_auth.php';
checkAdminAuth();

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
if (!$exam_id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

// اطلاعات اصلی آزمون
$stmt = $conn->prepare("SELECT e.*, u.full_name as created_by_name FROM exams e LEFT JOIN users u ON e.created_by = u.id WHERE e.id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$exam) { echo json_encode(['error' => 'آزمون یافت نشد']); exit; }

// سوالات
$stmt = $conn->prepare("SELECT eq.*, el.lesson_name FROM exam_questions eq LEFT JOIN exam_lessons el ON eq.lesson_id = el.id WHERE eq.exam_id = ? ORDER BY eq.question_number");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// دروس
$stmt = $conn->prepare("SELECT el.*,
    (SELECT COUNT(*) FROM exam_questions WHERE lesson_id = el.id) as q_count
    FROM exam_lessons el WHERE el.exam_id = ? ORDER BY el.sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// زیرگروه‌ها با ضرایب
$stmt = $conn->prepare("SELECT esg.*, GROUP_CONCAT(CONCAT(esc.lesson_id,':',esc.coefficient) SEPARATOR ',') as coefs
    FROM exam_subgroups esg
    LEFT JOIN exam_subgroup_coefficients esc ON esg.id = esc.subgroup_id
    WHERE esg.exam_id = ? GROUP BY esg.id ORDER BY esg.sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$subgroups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// آمار شرکت‌کنندگان
$stmt = $conn->prepare("SELECT
    (SELECT COUNT(*) FROM exam_participants WHERE exam_id=?) as invited,
    (SELECT COUNT(*) FROM exam_sessions WHERE exam_id=? AND status='submitted') as submitted,
    (SELECT COUNT(*) FROM exam_sessions WHERE exam_id=? AND status='in_progress') as in_progress");
$stmt->bind_param("iii", $exam_id, $exam_id, $exam_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// فایل‌ها
$stmt = $conn->prepare("SELECT * FROM exam_files WHERE exam_id = ? ORDER BY id");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'exam'       => $exam,
    'questions'  => $questions,
    'lessons'    => $lessons,
    'subgroups'  => $subgroups,
    'stats'      => $stats,
    'files'      => $files
]);
