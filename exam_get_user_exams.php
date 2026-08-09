<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    $input   = json_decode(file_get_contents('php://input'), true) ?? [];
    $user_id = intval($input['user_id'] ?? $_GET['user_id'] ?? 0);
}

if (!$user_id) {
    echo json_encode(['error'=>'Unauthorized', 'active'=>[], 'upcoming'=>[], 'ended'=>[]]);
    exit;
}

$now = date('Y-m-d H:i:s');

$tableRes = $conn->query("SHOW TABLES LIKE 'exam_participants'");
$hasParticipants = $tableRes->num_rows > 0;

$tableRes2 = $conn->query("SHOW TABLES LIKE 'exam_sessions'");
$hasSessions = $tableRes2->num_rows > 0;

$tableRes3 = $conn->query("SHOW TABLES LIKE 'exam_results'");
$hasResults = $tableRes3->num_rows > 0;

if ($hasParticipants) {
    $stmt = $conn->prepare("
        SELECT e.*
        FROM exams e
        JOIN exam_participants ep ON ep.exam_id = e.id AND ep.user_id = ?
        WHERE e.status IN ('published','active','ended')
        ORDER BY e.start_at DESC
    ");
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare("
        SELECT * FROM exams
        WHERE status IN ('published','active','ended')
        ORDER BY start_at DESC
    ");
}
$stmt->execute();
$exams = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($exams as &$e) {
    $e['session_id']     = null;
    $e['session_status'] = null;
    $e['started_at']     = null;
    $e['submitted_at']   = null;
    $e['percentage']     = null;
    $e['final_score']    = null;
    $e['correct']        = null;
    $e['wrong']          = null;
    $e['unanswered']     = null;
    $e['extra_time']     = 0;
    $e['pdf_questions']  = $e['pdf_questions'] ?? null;
    $e['pdf_answers']    = $e['pdf_answers'] ?? null;

    if ($hasSessions) {
        $ss = $conn->prepare("SELECT * FROM exam_sessions WHERE exam_id=? AND user_id=? ORDER BY attempt DESC LIMIT 1");
        $ss->bind_param("ii", $e['id'], $user_id);
        $ss->execute();
        $sess = $ss->get_result()->fetch_assoc();
        $ss->close();

        if ($sess) {
            $e['session_id']     = $sess['id'];
            $e['session_status'] = $sess['status'];
            $e['started_at']     = $sess['started_at'];
            $e['submitted_at']   = $sess['submitted_at'];

            if ($hasResults) {
                $rs = $conn->prepare("SELECT * FROM exam_results WHERE session_id=? LIMIT 1");
                $rs->bind_param("i", $sess['id']);
                $rs->execute();
                $result = $rs->get_result()->fetch_assoc();
                $rs->close();
                if ($result) {
                    $e['percentage']  = $result['percentage'];
                    $e['final_score'] = $result['final_score'];
                    $e['correct']     = $result['correct'];
                    $e['wrong']       = $result['wrong'];
                    $e['unanswered']  = $result['unanswered'];
                }
            }
        }
    }

    if ($hasParticipants) {
        $ep = $conn->prepare("SELECT extra_time FROM exam_participants WHERE exam_id=? AND user_id=?");
        $ep->bind_param("ii", $e['id'], $user_id);
        $ep->execute();
        $epRow = $ep->get_result()->fetch_assoc();
        $ep->close();
        $e['extra_time'] = $epRow['extra_time'] ?? 0;
    }

    $isFloating = !empty($e['is_floating']);
    if ($isFloating) {
        $canEnter = (!$e['start_at'] || $now >= $e['start_at'])
                 && (!$e['end_at']   || $now <= $e['end_at']);
    } else {
        $canEnter = ($e['status'] === 'active')
                 || ($e['start_at'] && $now >= $e['start_at']
                     && (!$e['end_at'] || $now <= $e['end_at']));
    }

    $e['can_enter']        = $canEnter;
    $e['time_remaining']   = $e['end_at'] ? max(0, strtotime($e['end_at']) - time()) : null;
    $e['is_submitted']     = ($e['session_status'] === 'submitted');
    $e['result_available'] = !$e['result_publish_at'] || $now >= $e['result_publish_at'];
    $e['answer_available'] = !$e['answer_publish_at'] || $now >= $e['answer_publish_at'];
}
unset($e);

$active = []; $upcoming = []; $ended = [];
foreach ($exams as $e) {
    if ($e['is_submitted'] || ($e['end_at'] && $now > $e['end_at'])) {
        $ended[] = $e;
    } elseif ($e['can_enter']) {
        $active[] = $e;
    } else {
        $upcoming[] = $e;
    }
}

echo json_encode(['active'=>$active, 'upcoming'=>$upcoming, 'ended'=>$ended]);