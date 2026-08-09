<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = $data['ticket_id'] ?? 0;
$reply_text = $data['message'] ?? '';
$status = $data['status'] ?? 'in_progress'; // open, in_progress, closed

if (!$ticket_id || empty($reply_text)) {
    echo json_encode(['error' => 'شناسه تیکت و متن پاسخ الزامی است']);
    exit;
}

$stmt = $conn->prepare("UPDATE tickets SET admin_reply = ?, status = ? WHERE id = ?");
$stmt->bind_param("ssi", $reply_text, $status, $ticket_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'پاسخ ادمین با موفقیت روی تیکت ثبت شد']);
} else {
    echo json_encode(['error' => 'خطا در ثبت پاسخ روی تیکت']);
}
$stmt->close();
?>