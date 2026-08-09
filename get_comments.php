<?php
require_once 'config.php'; // فایل اتصال دیتابیس و تنظیمات پروژه

header('Content-Type: application/json; charset=utf-8');

$targetType = isset($_GET['target_type']) ? $_GET['target_type'] : '';
$targetId = isset($_GET['target_id']) ? intval($_GET['target_id']) : 0;

if (!in_array($targetType, ['product', 'news'], true) || $targetId <= 0) {
    echo json_encode(['success' => false, 'message' => 'پارامترها نامعتبر است']);
    exit;
}

// فقط نظرات تاییدشده یا بسته‌شده (که قبلا تایید شده بودند) به کاربر نمایش داده می‌شود، نه نظرات در انتظار بررسی
$stmt = $conn->prepare("SELECT c.id, c.message, c.admin_reply, c.status, c.created_at, u.full_name as user_name
                        FROM comments c
                        LEFT JOIN users u ON c.user_id = u.id
                        WHERE c.target_type = ? AND c.target_id = ? AND c.status IN ('approved','closed')
                        ORDER BY c.created_at DESC");
$stmt->bind_param('si', $targetType, $targetId);
$stmt->execute();
$result = $stmt->get_result();

$comments = [];
while ($row = $result->fetch_assoc()) {
    $row['message'] = htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8');
    if ($row['admin_reply']) $row['admin_reply'] = htmlspecialchars($row['admin_reply'], ENT_QUOTES, 'UTF-8');
    // نام کامل کاربر برای حفظ حریم خصوصی کمی خلاصه نمایش داده می‌شود (مثلا: علی ر.)
    if (!empty($row['user_name'])) {
        $parts = explode(' ', trim($row['user_name']));
        if (count($parts) > 1) {
            $row['user_name'] = $parts[0] . ' ' . mb_substr($parts[1], 0, 1, 'UTF-8') . '.';
        }
    } else {
        $row['user_name'] = 'کاربر';
    }
    $comments[] = $row;
}

// آیا کامنت‌گذاری برای این مورد هنوز باز است؟
$isClosed = false;
foreach ($comments as $c) { if ($c['status'] === 'closed') { /* بسته بودن یک نظر به‌تنهایی به‌معنی بسته‌بودن کل بخش نیست */ } }

echo json_encode(['success' => true, 'comments' => $comments], JSON_UNESCAPED_UNICODE);
$stmt->close();
?>
