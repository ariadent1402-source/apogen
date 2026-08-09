<?php
require_once 'config.php';
require_once 'security_middleware.php';
$user_id = requireAuth();

$data       = json_decode(file_get_contents('php://input'), true);
$session_id = intval($data['session_id'] ?? 0);
$exam_id    = intval($data['exam_id']    ?? 0);
$answers    = $data['answers'] ?? [];
$time_spent = intval($data['time_spent'] ?? 0);

if (!$session_id || !$exam_id) { echo json_encode(['error'=>'داده ناقص']); exit; }

// تایید مالکیت
$sess = $conn->prepare("SELECT * FROM exam_sessions WHERE id=? AND user_id=? AND exam_id=?");
$sess->bind_param("iii", $session_id, $user_id, $exam_id);
$sess->execute();
$session = $sess->get_result()->fetch_assoc();
$sess->close();
if (!$session) { echo json_encode(['error'=>'جلسه نامعتبر']); exit; }
if ($session['status'] === 'submitted') { echo json_encode(['success'=>true,'already_submitted'=>true]); exit; }

$conn->begin_transaction();
try {
    // ذخیره پاسخ‌های نهایی
    if (!empty($answers)) {
        $stmt = $conn->prepare("INSERT INTO exam_answers (session_id,exam_id,user_id,question_id,selected_option,is_marked,answered_at,time_spent)
            VALUES(?,?,?,?,?,?,NOW(),?)
            ON DUPLICATE KEY UPDATE selected_option=VALUES(selected_option),is_marked=VALUES(is_marked),answered_at=NOW(),time_spent=VALUES(time_spent)");
        foreach ($answers as $a) {
            $qid=$a['question_id']?intval($a['question_id']):0;
            $sel=isset($a['selected_option'])&&$a['selected_option']!==null?intval($a['selected_option']):null;
            $marked=intval($a['is_marked']??0);
            $ts=intval($a['time_spent']??0);
            if(!$qid)continue;
            $stmt->bind_param("iiiiiii",$session_id,$exam_id,$user_id,$qid,$sel,$marked,$ts);
            $stmt->execute();
        }
        $stmt->close();
    }

    // بستن جلسه
    $upd = $conn->prepare("UPDATE exam_sessions SET status='submitted', submitted_at=NOW(), time_spent=? WHERE id=?");
    $upd->bind_param("ii", $time_spent, $session_id);
    $upd->execute();
    $upd->close();

    $conn->commit();

    // محاسبه نتیجه سریع
    $exam = $conn->prepare("SELECT * FROM exams WHERE id=?");
    $exam->bind_param("i",$exam_id); $exam->execute();
    $examData = $exam->get_result()->fetch_assoc(); $exam->close();

    $qStmt=$conn->prepare("SELECT eq.id,eq.correct_answer,eq.score,eq.negative_score,eq.lesson_id,ea.selected_option FROM exam_questions eq LEFT JOIN exam_answers ea ON ea.question_id=eq.id AND ea.session_id=? WHERE eq.exam_id=?");
    $qStmt->bind_param("ii",$session_id,$exam_id); $qStmt->execute();
    $rows=$qStmt->get_result()->fetch_all(MYSQLI_ASSOC); $qStmt->close();

    $correct=0;$wrong=0;$unanswered=0;$raw=0;
    foreach($rows as $r){
        $sel=$r['selected_option'];
        if($sel===null||$sel==0){$unanswered++;}
        elseif($sel==$r['correct_answer']){$correct++;$raw+=$r['score'];}
        else{$wrong++;if($examData['negative_score'])$raw-=$r['negative_score'];}
    }
    $total=count($rows);
    $pct=$total>0?round($correct/$total*100,1):0;

    $ins=$conn->prepare("INSERT INTO exam_results (session_id,exam_id,user_id,total_questions,correct,wrong,unanswered,raw_score,final_score,percentage,time_spent,calculated_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE correct=VALUES(correct),wrong=VALUES(wrong),unanswered=VALUES(unanswered),raw_score=VALUES(raw_score),final_score=VALUES(final_score),percentage=VALUES(percentage),calculated_at=NOW()");
    $ins->bind_param("iiiiiiidddi",$session_id,$exam_id,$user_id,$total,$correct,$wrong,$unanswered,$raw,$raw,$pct,$time_spent);
    $ins->execute(); $ins->close();

    echo json_encode(['success'=>true,'result'=>['correct'=>$correct,'wrong'=>$wrong,'unanswered'=>$unanswered,'percentage'=>$pct,'raw_score'=>$raw,'total'=>$total]]);
} catch(Exception $e) {
    $conn->rollback();
    echo json_encode(['error'=>$e->getMessage()]);
}
