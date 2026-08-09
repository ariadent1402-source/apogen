<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data    = json_decode(file_get_contents('php://input'), true);
$action  = $data['action'] ?? '';
$exam_id = intval($data['exam_id'] ?? 0);

if (!$exam_id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

switch ($action) {
    case 'list':
        $stmt = $conn->prepare("SELECT ep.*, u.phone, u.full_name,
            es.status as session_status, es.started_at, es.submitted_at,
            er.percentage, er.final_score
            FROM exam_participants ep
            JOIN users u ON ep.user_id = u.id
            LEFT JOIN exam_sessions es ON es.exam_id = ep.exam_id AND es.user_id = ep.user_id
            LEFT JOIN exam_results er ON er.session_id = es.id
            WHERE ep.exam_id = ?
            ORDER BY u.full_name");
        $stmt->bind_param("i", $exam_id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmt->close();
        break;

    case 'add':
        // افزودن یک یا چند کاربر
        $user_ids = $data['user_ids'] ?? [];
        if (empty($user_ids)) { echo json_encode(['error' => 'شناسه کاربر الزامی']); exit; }
        $ins = $conn->prepare("INSERT IGNORE INTO exam_participants (exam_id, user_id) VALUES (?,?)");
        $added = 0;
        foreach ($user_ids as $uid) {
            $uid = intval($uid); if (!$uid) continue;
            $ins->bind_param("ii", $exam_id, $uid);
            if ($ins->execute()) $added++;
        }
        $ins->close();
        echo json_encode(['success'=>true, 'message'=>"$added نفر اضافه شدند"]);
        break;

    case 'add_all_purchasers':
        // افزودن همه خریداران یک محصول
        $product_id = intval($data['product_id'] ?? 0);
        if (!$product_id) { echo json_encode(['error' => 'شناسه محصول نامعتبر']); exit; }
        $sync = $conn->prepare("INSERT IGNORE INTO exam_participants (exam_id, user_id)
            SELECT ?, user_id FROM user_purchases WHERE product_id = ?");
        $sync->bind_param("ii", $exam_id, $product_id);
        $sync->execute();
        $count = $sync->affected_rows;
        $sync->close();
        echo json_encode(['success'=>true, 'message'=>"$count نفر از خریداران اضافه شدند"]);
        break;

    case 'remove':
        $user_id = intval($data['user_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM exam_participants WHERE exam_id=? AND user_id=?");
        $stmt->bind_param("ii", $exam_id, $user_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success'=>true, 'message'=>'شرکت‌کننده حذف شد']);
        break;

    case 'extend_time':
        $user_id    = intval($data['user_id'] ?? 0);
        $extra_time = intval($data['extra_time'] ?? 0);
        $stmt = $conn->prepare("UPDATE exam_participants SET extra_time=? WHERE exam_id=? AND user_id=?");
        $stmt->bind_param("iii", $extra_time, $exam_id, $user_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success'=>true, 'message'=>"$extra_time دقیقه وقت اضافه ثبت شد"]);
        break;

    case 'reset':
        $user_id = intval($data['user_id'] ?? 0);
        $conn->begin_transaction();
        try {
            // دریافت session ids
            $sess = $conn->prepare("SELECT id FROM exam_sessions WHERE exam_id=? AND user_id=?");
            $sess->bind_param("ii", $exam_id, $user_id);
            $sess->execute();
            $sessions = $sess->get_result()->fetch_all(MYSQLI_ASSOC);
            $sess->close();
            foreach ($sessions as $s) {
                $sid = $s['id'];
                $conn->prepare("DELETE FROM exam_answers WHERE session_id=?")->execute() || null;
                $d1 = $conn->prepare("DELETE FROM exam_answers WHERE session_id=?");
                $d1->bind_param("i", $sid); $d1->execute(); $d1->close();
                $d2 = $conn->prepare("DELETE FROM exam_results WHERE session_id=?");
                $d2->bind_param("i", $sid); $d2->execute(); $d2->close();
                $d3 = $conn->prepare("DELETE FROM exam_result_lessons WHERE result_id IN (SELECT id FROM exam_results WHERE session_id=?)");
                // already deleted above
            }
            $d4 = $conn->prepare("DELETE FROM exam_sessions WHERE exam_id=? AND user_id=?");
            $d4->bind_param("ii", $exam_id, $user_id); $d4->execute(); $d4->close();
            $conn->commit();
            echo json_encode(['success'=>true, 'message'=>'آزمون این کاربر ریست شد']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'delete_result':
        $user_id = intval($data['user_id'] ?? 0);
        $stmt = $conn->prepare("SELECT id FROM exam_sessions WHERE exam_id=? AND user_id=? ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("ii", $exam_id, $user_id);
        $stmt->execute();
        $sess = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($sess) {
            $sid = $sess['id'];
            $d1 = $conn->prepare("DELETE FROM exam_result_subgroups WHERE result_id IN (SELECT id FROM exam_results WHERE session_id=?)");
            $d1->bind_param("i", $sid); $d1->execute(); $d1->close();
            $d2 = $conn->prepare("DELETE FROM exam_result_lessons WHERE result_id IN (SELECT id FROM exam_results WHERE session_id=?)");
            $d2->bind_param("i", $sid); $d2->execute(); $d2->close();
            $d3 = $conn->prepare("DELETE FROM exam_results WHERE session_id=?");
            $d3->bind_param("i", $sid); $d3->execute(); $d3->close();
            echo json_encode(['success'=>true, 'message'=>'نتیجه حذف شد']);
        } else echo json_encode(['error'=>'جلسه‌ای یافت نشد']);
        break;

    default:
        echo json_encode(['error' => 'عملیات نامعتبر']);
}
