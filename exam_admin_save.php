<?php
require_once 'admin_auth.php';
$admin_id = checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id   = intval($data['id'] ?? 0);

$title              = trim($data['title'] ?? '');
$description        = $data['description'] ?? '';
$category           = $data['category'] ?? '';
$level              = $data['level'] ?? '';
$grade              = $data['grade'] ?? '';
$field              = $data['field'] ?? $grade;
$year               = intval($data['year'] ?? date('Y'));
$duration_minutes   = intval($data['duration_minutes'] ?? 60);
$extra_time_minutes = intval($data['extra_time_minutes'] ?? 0);
$max_attempts       = intval($data['max_attempts'] ?? 1);
$question_count     = intval($data['question_count'] ?? 0);
$options_count      = intval($data['options_count'] ?? 4);
$negative_score     = intval($data['negative_score'] ?? 1);
$score_per_correct  = floatval($data['score_per_correct'] ?? 3);
$score_per_wrong    = floatval($data['score_per_wrong'] ?? 1);
$shuffle_questions  = intval($data['shuffle_questions'] ?? 0);
$shuffle_options    = intval($data['shuffle_options'] ?? 0);
$allow_back         = intval($data['allow_back'] ?? 1);
$auto_save          = intval($data['auto_save'] ?? 1);
$show_timer         = intval($data['show_timer'] ?? 1);

// تمیز کردن datetime - اگر خالی بود NULL بشه
$start_at          = !empty($data['start_at'])          ? $data['start_at']          : null;
$end_at            = !empty($data['end_at'])            ? $data['end_at']            : null;
$result_publish_at = !empty($data['result_publish_at']) ? $data['result_publish_at'] : null;
$answer_publish_at = !empty($data['answer_publish_at']) ? $data['answer_publish_at'] : null;

// اصلاح datetime - حذف T و :00 اضافه
foreach (['start_at','end_at','result_publish_at','answer_publish_at'] as $key) {
    if ($$key) {
        $$key = str_replace('T', ' ', $$key);
        if (strlen($$key) == 16) $$key .= ':00';
    }
}

// وضعیت - اطمینان از مقدار معتبر
$validStatus = ['draft','published','active','ended','archived','planned','completed'];
$status = in_array($data['status'] ?? '', $validStatus) ? $data['status'] : 'draft';

// نوع آزمون
$exam_type = in_array($data['exam_type'] ?? '', ['online','pdf']) ? $data['exam_type'] : 'online';

if (!$title) { echo json_encode(['error' => 'عنوان آزمون الزامی است']); exit; }

if ($id) {
    // ویرایش
    $stmt = $conn->prepare("UPDATE exams SET
        title=?, description=?, category=?, level=?, grade=?, field=?, year=?, status=?,
        start_at=?, end_at=?, duration_minutes=?, extra_time_minutes=?, max_attempts=?,
        result_publish_at=?, answer_publish_at=?,
        question_count=?, options_count=?, negative_score=?, score_per_correct=?, score_per_wrong=?,
        shuffle_questions=?, shuffle_options=?, allow_back=?, auto_save=?, show_timer=?,
        exam_type=?, updated_at=NOW()
        WHERE id=?");
    $stmt->bind_param("ssssssisssiiisssiiddiiiiisi",
        $title, $description, $category, $level, $grade, $field, $year, $status,
        $start_at, $end_at, $duration_minutes, $extra_time_minutes, $max_attempts,
        $result_publish_at, $answer_publish_at,
        $question_count, $options_count, $negative_score, $score_per_correct, $score_per_wrong,
        $shuffle_questions, $shuffle_options, $allow_back, $auto_save, $show_timer,
        $exam_type, $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'آزمون ویرایش شد', 'id' => $id]);
    } else {
        echo json_encode(['error' => 'خطا: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    // ایجاد جدید
    $stmt = $conn->prepare("INSERT INTO exams
        (title, description, category, level, grade, field, year, status,
         start_at, end_at, duration_minutes, extra_time_minutes, max_attempts,
         result_publish_at, answer_publish_at,
         question_count, options_count, negative_score, score_per_correct, score_per_wrong,
         shuffle_questions, shuffle_options, allow_back, auto_save, show_timer,
         exam_type, created_by)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssisssiiisssiiddiiiiisi",
        $title, $description, $category, $level, $grade, $field, $year, $status,
        $start_at, $end_at, $duration_minutes, $extra_time_minutes, $max_attempts,
        $result_publish_at, $answer_publish_at,
        $question_count, $options_count, $negative_score, $score_per_correct, $score_per_wrong,
        $shuffle_questions, $shuffle_options, $allow_back, $auto_save, $show_timer,
        $exam_type, $admin_id);
    if ($stmt->execute()) {
        $new_id = $conn->insert_id;
        // اگر نوع PDF بود و question_count > 0 سوالات خودکار بساز
        if ($exam_type === 'pdf' && $question_count > 0) {
            $ins = $conn->prepare("INSERT INTO exam_questions (exam_id, question_number) VALUES (?,?)");
            for ($q = 1; $q <= $question_count; $q++) {
                $ins->bind_param("ii", $new_id, $q);
                $ins->execute();
            }
            $ins->close();
        }
        echo json_encode(['success' => true, 'message' => 'آزمون ایجاد شد', 'id' => $new_id]);
    } else {
        echo json_encode(['error' => 'خطا: ' . $stmt->error]);
    }
    $stmt->close();
}
