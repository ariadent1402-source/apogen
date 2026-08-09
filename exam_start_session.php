<?php
require_once 'config.php';
require_once 'security_middleware.php';
$user_id = requireAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$exam_id = intval($data['exam_id'] ?? 0);
if (!$exam_id) { echo json_encode(['error'=>'شناسه نامعتبر']); exit; }

$now = date('Y-m-d H:i:s');
$ip  = getClientIP();

// بررسی دسترسی کاربر
$access = $conn->prepare("SELECT id, extra_time FROM exam_participants WHERE exam_id=? AND user_id=?");
$access->bind_param("ii", $exam_id, $user_id);
$access->execute();
$participant = $access->get_result()->fetch_assoc();
$access->close();
if (!$participant) { echo json_encode(['error'=>'شما به این آزمون دسترسی ندارید']); exit; }

// بررسی وضعیت آزمون
$eStmt = $conn->prepare("SELECT * FROM exams WHERE id=?");
$eStmt->bind_param("i", $exam_id);
$eStmt->execute();
$exam = $eStmt->get_result()->fetch_assoc();
$eStmt->close();
if (!$exam) { echo json_encode(['error'=>'آزمون یافت نشد']); exit; }

// چک زمان
if ($exam['start_at'] && $now < $exam['start_at']) { echo json_encode(['error'=>'آزمون هنوز شروع نشده است']); exit; }
if ($exam['end_at'] && $now > $exam['end_at'])     { echo json_encode(['error'=>'زمان آزمون به پایان رسیده است']); exit; }

// بررسی جلسه موجود
$sessChk = $conn->prepare("SELECT * FROM exam_sessions WHERE exam_id=? AND user_id=? ORDER BY attempt DESC LIMIT 1");
$sessChk->bind_param("ii", $exam_id, $user_id);
$sessChk->execute();
$existing = $sessChk->get_result()->fetch_assoc();
$sessChk->close();

if ($existing) {
    if ($existing['status'] === 'submitted') {
        if ($existing['attempt'] >= $exam['max_attempts']) {
            echo json_encode(['error'=>'حداکثر دفعات شرکت در آزمون را استفاده کرده‌اید']);
            exit;
        }
    } elseif ($existing['status'] === 'in_progress') {
        // ادامه جلسه موجود
        echo json_encode(['success'=>true,'session_id'=>$existing['id'],'resumed'=>true,
            'started_at'=>$existing['started_at'],
            'duration'=>$exam['duration_minutes'] + ($participant['extra_time']??0)]);
        exit;
    }
}

// ایجاد جلسه جدید
$attempt = $existing ? $existing['attempt'] + 1 : 1;
$ins = $conn->prepare("INSERT INTO exam_sessions (exam_id,user_id,attempt,started_at,ip_address,status) VALUES(?,?,?,NOW(),?,'in_progress')");
$ins->bind_param("iiis", $exam_id, $user_id, $attempt, $ip);
$ins->execute();
$session_id = $conn->insert_id;
$ins->close();

echo json_encode(['success'=>true,'session_id'=>$session_id,'resumed'=>false,
    'started_at'=>$now,
    'duration'=>$exam['duration_minutes'] + ($participant['extra_time']??0)]);
