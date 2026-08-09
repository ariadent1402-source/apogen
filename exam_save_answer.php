<?php
require_once 'config.php';
require_once 'security_middleware.php';
$user_id = requireAuth();

$data       = json_decode(file_get_contents('php://input'), true);
$session_id = intval($data['session_id'] ?? 0);
$exam_id    = intval($data['exam_id']    ?? 0);
$answers    = $data['answers'] ?? []; // [{question_id, selected_option, is_marked, time_spent}]
$is_batch   = $data['is_batch'] ?? false; // ذخیره دسته‌ای (auto-save)

if (!$session_id || !$exam_id) { echo json_encode(['error'=>'داده ناقص']); exit; }

// تایید مالکیت
$sess = $conn->prepare("SELECT status FROM exam_sessions WHERE id=? AND user_id=? AND exam_id=?");
$sess->bind_param("iii", $session_id, $user_id, $exam_id);
$sess->execute();
$session = $sess->get_result()->fetch_assoc();
$sess->close();
if (!$session)                           { echo json_encode(['error'=>'جلسه نامعتبر']); exit; }
if ($session['status'] === 'submitted')  { echo json_encode(['error'=>'آزمون تحویل داده شده']); exit; }

$saved = 0;
$stmt = $conn->prepare("INSERT INTO exam_answers (session_id,exam_id,user_id,question_id,selected_option,is_marked,answered_at,time_spent)
    VALUES(?,?,?,?,?,?,NOW(),?)
    ON DUPLICATE KEY UPDATE selected_option=VALUES(selected_option), is_marked=VALUES(is_marked), answered_at=NOW(), time_spent=VALUES(time_spent)");

foreach ($answers as $a) {
    $qid     = intval($a['question_id'] ?? 0);
    $sel     = isset($a['selected_option']) && $a['selected_option'] !== null ? intval($a['selected_option']) : null;
    $marked  = intval($a['is_marked'] ?? 0);
    $tspent  = intval($a['time_spent'] ?? 0);
    if (!$qid) continue;
    $stmt->bind_param("iiiiiii", $session_id, $exam_id, $user_id, $qid, $sel, $marked, $tspent);
    if ($stmt->execute()) $saved++;
}
$stmt->close();

// بروزرسانی last_active جلسه
$upd = $conn->prepare("UPDATE exam_sessions SET last_active=NOW() WHERE id=?");
if (!method_exists($conn,'prepare')) { } // fallback
$upd2 = $conn->prepare("UPDATE exam_sessions SET status='in_progress' WHERE id=? AND status='in_progress'");
$upd2->bind_param("i", $session_id);
$upd2->execute();
$upd2->close();

echo json_encode(['success'=>true,'saved'=>$saved]);
