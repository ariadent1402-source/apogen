<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$exam_id = intval($data['exam_id'] ?? 0);
if (!$exam_id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

// دریافت تنظیمات آزمون
$stmt = $conn->prepare("SELECT * FROM exams WHERE id = ?");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$exam) { echo json_encode(['error' => 'آزمون یافت نشد']); exit; }

// دریافت کلید پاسخ
$stmt = $conn->prepare("SELECT * FROM exam_questions WHERE exam_id = ? ORDER BY question_number");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$questions = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $q) {
    $questions[$q['question_number']] = $q;
    $questions[$q['id']] = $q; // index by id هم
}
$stmt->close();

// دروس
$stmt = $conn->prepare("SELECT * FROM exam_lessons WHERE exam_id = ? ORDER BY sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// زیرگروه‌ها و ضرایب
$stmt = $conn->prepare("SELECT esg.*, esc.lesson_id, esc.coefficient
    FROM exam_subgroups esg
    LEFT JOIN exam_subgroup_coefficients esc ON esg.id = esc.subgroup_id
    WHERE esg.exam_id = ? ORDER BY esg.sort_order");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$sgRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ساختار زیرگروه‌ها
$subgroups = [];
foreach ($sgRows as $row) {
    if (!isset($subgroups[$row['id']])) {
        $subgroups[$row['id']] = ['id'=>$row['id'],'name'=>$row['name'],'coefficients'=>[]];
    }
    if ($row['lesson_id']) {
        $subgroups[$row['id']]['coefficients'][$row['lesson_id']] = $row['coefficient'];
    }
}

// همه جلسات submitted
$stmt = $conn->prepare("SELECT es.* FROM exam_sessions es WHERE es.exam_id = ? AND es.status = 'submitted' ORDER BY es.user_id, es.attempt DESC");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$processed = 0;
$allScores = []; // برای محاسبه رتبه

foreach ($sessions as $session) {
    $sid     = $session['id'];
    $user_id = $session['user_id'];

    // پاسخ‌های این کاربر
    $stmt = $conn->prepare("SELECT ea.*, eq.correct_answer, eq.score, eq.negative_score, eq.lesson_id, eq.question_number
        FROM exam_answers ea
        JOIN exam_questions eq ON ea.question_id = eq.id
        WHERE ea.session_id = ?");
    $stmt->bind_param("i", $sid);
    $stmt->execute();
    $answers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $correct = 0; $wrong = 0; $unanswered = 0;
    $raw_score = 0;
    $lessonStats = [];

    foreach ($lessons as $l) {
        $lessonStats[$l['id']] = ['correct'=>0,'wrong'=>0,'unanswered'=>0];
    }

    foreach ($answers as $ans) {
        $sel     = $ans['selected_option'];
        $correct_ans = $ans['correct_answer'];
        $score   = floatval($ans['score'] ?? $exam['score_per_correct']);
        $neg     = floatval($ans['negative_score'] ?? $exam['score_per_wrong']);
        $lid     = $ans['lesson_id'];

        if ($sel === null || $sel == 0) {
            $unanswered++;
            if ($lid && isset($lessonStats[$lid])) $lessonStats[$lid]['unanswered']++;
        } elseif ($sel == $correct_ans) {
            $correct++;
            $raw_score += $score;
            if ($lid && isset($lessonStats[$lid])) $lessonStats[$lid]['correct']++;
        } else {
            $wrong++;
            if ($exam['negative_score']) $raw_score -= $neg;
            if ($lid && isset($lessonStats[$lid])) $lessonStats[$lid]['wrong']++;
        }
    }

    $total_q   = count($answers);
    $percentage = $total_q > 0 ? round(($correct / $total_q) * 100, 2) : 0;
    $final_score = $raw_score; // می‌توان تبدیل به 300 یا 100 کرد

    // ذخیره result
    $ins = $conn->prepare("INSERT INTO exam_results
        (session_id, exam_id, user_id, total_questions, correct, wrong, unanswered, raw_score, final_score, percentage, time_spent, calculated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
        correct=VALUES(correct), wrong=VALUES(wrong), unanswered=VALUES(unanswered),
        raw_score=VALUES(raw_score), final_score=VALUES(final_score), percentage=VALUES(percentage), calculated_at=NOW()");
    $ins->bind_param("iiiiiiiddd i",
        $sid, $exam_id, $user_id, $total_q, $correct, $wrong, $unanswered,
        $raw_score, $final_score, $percentage, $session['time_spent']);
    // fix bind
    $ins->close();

    $ins2 = $conn->prepare("INSERT INTO exam_results
        (session_id,exam_id,user_id,total_questions,correct,wrong,unanswered,raw_score,final_score,percentage,time_spent,calculated_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE correct=VALUES(correct),wrong=VALUES(wrong),unanswered=VALUES(unanswered),
        raw_score=VALUES(raw_score),final_score=VALUES(final_score),percentage=VALUES(percentage),calculated_at=NOW()");
    $ins2->bind_param("iiiiiiidddi",
        $sid,$exam_id,$user_id,$total_q,$correct,$wrong,$unanswered,
        $raw_score,$final_score,$percentage,$session['time_spent']);
    $ins2->execute();
    $result_id = $conn->insert_id ?: 0;
    $ins2->close();

    // دریافت result_id
    $rs = $conn->prepare("SELECT id FROM exam_results WHERE session_id=?");
    $rs->bind_param("i", $sid); $rs->execute();
    $result_id = $rs->get_result()->fetch_assoc()['id'] ?? 0;
    $rs->close();

    if ($result_id) {
        // ذخیره کارنامه درسی
        $del = $conn->prepare("DELETE FROM exam_result_lessons WHERE result_id=?");
        $del->bind_param("i", $result_id); $del->execute(); $del->close();
        $insL = $conn->prepare("INSERT INTO exam_result_lessons (result_id,lesson_id,correct,wrong,unanswered,percentage) VALUES(?,?,?,?,?,?)");
        foreach ($lessonStats as $lid => $ls) {
            $ltotal = $ls['correct'] + $ls['wrong'] + $ls['unanswered'];
            $lpct   = $ltotal > 0 ? round($ls['correct']/$ltotal*100,2) : 0;
            $insL->bind_param("iiiid", $result_id, $lid, $ls['correct'], $ls['wrong'], $ls['unanswered'], $lpct);
            // fix: add i for percentage
            $insL->close();
            $insL2 = $conn->prepare("INSERT INTO exam_result_lessons (result_id,lesson_id,correct,wrong,unanswered,percentage) VALUES(?,?,?,?,?,?)");
            $insL2->bind_param("iiiiid", $result_id, $lid, $ls['correct'], $ls['wrong'], $ls['unanswered'], $lpct);
            $insL2->execute();
            $insL2->close();
            $insL = $conn->prepare("INSERT INTO exam_result_lessons (result_id,lesson_id,correct,wrong,unanswered,percentage) VALUES(?,?,?,?,?,?)");
        }
        $insL->close();

        // ذخیره نمرات زیرگروه
        $del2 = $conn->prepare("DELETE FROM exam_result_subgroups WHERE result_id=?");
        $del2->bind_param("i", $result_id); $del2->execute(); $del2->close();
        foreach ($subgroups as $sg) {
            $sg_score = 0;
            foreach ($sg['coefficients'] as $lid => $coef) {
                $ls = $lessonStats[$lid] ?? ['correct'=>0,'wrong'=>0,'unanswered'=>0];
                $ltotal = $ls['correct']+$ls['wrong']+$ls['unanswered'];
                $lpct   = $ltotal > 0 ? $ls['correct']/$ltotal*100 : 0;
                $sg_score += $lpct * $coef;
            }
            // تراز: فرمول ساده (می‌توان بعداً پیچیده‌تر کرد)
            $traz = intval(5000 + ($sg_score - 50) * 67);
            $insSg = $conn->prepare("INSERT INTO exam_result_subgroups (result_id,subgroup_id,score,traz) VALUES(?,?,?,?)");
            $insSg->bind_param("iidi", $result_id, $sg['id'], $sg_score, $traz);
            $insSg->execute();
            $insSg->close();
        }

        $allScores[$user_id] = ['result_id'=>$result_id, 'final_score'=>$final_score];
    }
    $processed++;
}

// محاسبه رتبه (ساده: بر اساس final_score)
if (!empty($allScores)) {
    arsort($allScores); $rank = 1;
    foreach ($allScores as $uid => $rs) {
        $upR = $conn->prepare("UPDATE exam_result_subgroups SET rank=? WHERE result_id=?");
        // رتبه را در جدول نتایج اصلی ذخیره نمی‌کنیم - فعلاً در subgroups است
        $upR->bind_param("ii", $rank, $rs['result_id']);
        // $upR->execute(); // اگر ستون rank در exam_results بود
        $upR->close();
        $rank++;
    }
}

echo json_encode(['success'=>true, 'message'=>"نتایج $processed نفر محاسبه شد"]);
