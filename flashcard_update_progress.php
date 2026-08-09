<?php
require_once 'config.php';
require_once 'flashcard_helpers.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) jsonError('Unauthorized', 401);

$data = json_decode(file_get_contents('php://input'), true);
$flashcard_id = intval($data['flashcard_id'] ?? 0);
$is_correct = !empty($data['is_correct']);

if (!$flashcard_id) jsonError('flashcard_id required');
if (!userOwnsFlashcard($conn, $user_id, $flashcard_id)) jsonError('دسترسی غیرمجاز', 403);

// دریافت پیشرفت فعلی
$stmt = $conn->prepare("SELECT * FROM flashcard_progress WHERE user_id = ? AND flashcard_id = ?");
$stmt->bind_param("ii", $user_id, $flashcard_id);
$stmt->execute();
$progress = $stmt->get_result()->fetch_assoc();
$stmt->close();

$review_count  = $progress['review_count'] ?? 0;
$correct_count = $progress['correct_count'] ?? 0;
$wrong_count   = $progress['wrong_count'] ?? 0;

if ($is_correct) {
    $correct_count++;
    $wrong_count = 0;
} else {
    $wrong_count++;
    $correct_count = 0;
}

// محاسبه زمان مرور بعدی (Spaced Repetition)
$intervals = [1, 3, 7, 15, 30];
$intervalIndex = min($review_count, count($intervals) - 1);
$daysToAdd = $is_correct ? $intervals[$intervalIndex] : 1;
$nextReview = date('Y-m-d H:i:s', strtotime("+$daysToAdd days"));

// تعیین وضعیت جدید (بر اساس تعداد مرور بعد از این بار)
$newReviewCount = $review_count + 1;
if ($is_correct && $newReviewCount >= 5 && $correct_count >= 3) {
    $newStatus = 'mastered';
} elseif ($is_correct && $newReviewCount >= 2 && $correct_count >= 1) {
    $newStatus = 'review';
} else {
    $newStatus = 'learning';
}

if ($progress) {
    $stmt = $conn->prepare("UPDATE flashcard_progress SET
        status = ?, next_review = ?, review_count = review_count + 1,
        correct_count = ?, wrong_count = ?, last_reviewed = NOW()
        WHERE id = ?");
    $stmt->bind_param("ssiii", $newStatus, $nextReview, $correct_count, $wrong_count, $progress['id']);
    $stmt->execute();
    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO flashcard_progress (user_id, flashcard_id, status, next_review, review_count, correct_count, wrong_count, last_reviewed)
        VALUES (?, ?, ?, ?, 1, ?, ?, NOW())");
    $stmt->bind_param("iissii", $user_id, $flashcard_id, $newStatus, $nextReview, $correct_count, $wrong_count);
    $stmt->execute();
    $stmt->close();
}

// به‌روزرسانی تاریخچه مطالعه روزانه (برای آمار و Heatmap)
$today = date('Y-m-d');
$corr = $is_correct ? 1 : 0;
$wrng = $is_correct ? 0 : 1;
$stmt = $conn->prepare("INSERT INTO flashcard_study_history (user_id, study_date, total_cards, correct, wrong)
    VALUES (?, ?, 1, ?, ?) ON DUPLICATE KEY UPDATE total_cards = total_cards + 1, correct = correct + ?, wrong = wrong + ?");
$stmt->bind_param("isiiii", $user_id, $today, $corr, $wrng, $corr, $wrng);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'next_review' => $nextReview, 'status' => $newStatus]);
