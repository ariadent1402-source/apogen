<?php
require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
$id = isset($input['id']) ? intval($input['id']) : 0;
$reply = isset($input['reply']) ? trim($input['reply']) : '';

if ($id <= 0 || $reply === '') {
    echo json_encode(['success' => false, 'message' => 'اطلاعات ناقص است']);
    exit;
}

// پاسخ ادمین ثبت می‌شود و وضعیت نظر به‌صورت خودکار تایید می‌شود
$stmt = $conn->prepare("UPDATE comments SET admin_reply = ?, status = 'approved', replied_at = NOW() WHERE id = ?");
$stmt->bind_param('si', $reply, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'پاسخ با موفقیت ثبت شد']);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در ثبت پاسخ']);
}
$stmt->close();
?>
