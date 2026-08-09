<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$exam_id = intval($data['exam_id'] ?? 0);
$lessons = $data['lessons'] ?? [];
// [{lesson_name, from_question, to_question, sort_order}]

if (!$exam_id) { echo json_encode(['error' => 'شناسه آزمون نامعتبر']); exit; }
if (empty($lessons)) { echo json_encode(['error' => 'تعریف درس الزامی است']); exit; }

$conn->begin_transaction();
try {
    // حذف دروس قبلی و اختصاص مجدد
    $del = $conn->prepare("DELETE FROM exam_lessons WHERE exam_id = ?");
    $del->bind_param("i", $exam_id);
    $del->execute();
    $del->close();

    $ins = $conn->prepare("INSERT INTO exam_lessons (exam_id, lesson_name, from_question, to_question, sort_order) VALUES (?,?,?,?,?)");
    foreach ($lessons as $idx => $lesson) {
        $name  = trim($lesson['lesson_name'] ?? '');
        $from  = intval($lesson['from_question'] ?? 0);
        $to    = intval($lesson['to_question'] ?? 0);
        $order = intval($lesson['sort_order'] ?? $idx);
        if (!$name || !$from || !$to) continue;
        $ins->bind_param("isiii", $exam_id, $name, $from, $to, $order);
        $ins->execute();
        $lesson_db_id = $conn->insert_id;

        // اختصاص خودکار سوال‌ها به درس
        $upq = $conn->prepare("UPDATE exam_questions SET lesson_id=? WHERE exam_id=? AND question_number BETWEEN ? AND ?");
        $upq->bind_param("iiii", $lesson_db_id, $exam_id, $from, $to);
        $upq->execute();
        $upq->close();
    }
    $ins->close();

    $conn->commit();
    echo json_encode(['success'=>true, 'message'=>'دروس ذخیره و سوال‌ها اختصاص داده شدند']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => $e->getMessage()]);
}
