<?php
require_once 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) { echo json_encode(['error' => 'Unauthorized']); exit; }

// آمار امروز
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT total_cards, correct, wrong FROM flashcard_study_history WHERE user_id = ? AND study_date = ?");
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$todayRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

// تعداد کارت‌های تسلط‌یافته
$stmt = $conn->prepare("SELECT COUNT(*) c FROM flashcard_progress WHERE user_id = ? AND status = 'mastered'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mastered = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
$stmt->close();

// تاریخچه ۳۶۵ روز گذشته برای heatmap و محاسبه streak واقعی
$stmt = $conn->prepare("SELECT study_date, total_cards, correct, wrong FROM flashcard_study_history
    WHERE user_id = ? AND study_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY) ORDER BY study_date");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$history = [];
$studyDates = [];
while ($row = $res->fetch_assoc()) {
    $history[] = $row;
    $studyDates[$row['study_date']] = true;
}
$stmt->close();

// محاسبه streak واقعی (روزهای متوالی مطالعه تا امروز/دیروز)
$streak = 0;
$cursor = new DateTime($today);
if (!isset($studyDates[$today])) {
    $cursor->modify('-1 day'); // اگر امروز هنوز مطالعه نکرده، از دیروز شروع کن
}
while (isset($studyDates[$cursor->format('Y-m-d')])) {
    $streak++;
    $cursor->modify('-1 day');
}

echo json_encode([
    'today_total'   => (int)($todayRow['total_cards'] ?? 0),
    'today_correct' => (int)($todayRow['correct'] ?? 0),
    'today_wrong'   => (int)($todayRow['wrong'] ?? 0),
    'mastered'      => (int)$mastered,
    'streak'        => $streak,
    'heatmap'       => $history,
]);
