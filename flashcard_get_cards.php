<?php
require_once 'config.php';
require_once 'flashcard_helpers.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) jsonError('Unauthorized', 401);

$package_id = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;
$topic_id   = isset($_GET['topic_id']) ? intval($_GET['topic_id']) : 0;

if (!$package_id && !$topic_id) jsonError('package_id or topic_id required');

// ===== بررسی مالکیت (خرید) =====
if ($package_id && !userOwnsPackage($conn, $user_id, $package_id)) {
    jsonError('این پکیج توسط شما خریداری نشده است', 403);
}
if ($topic_id && !$package_id && !userOwnsTopic($conn, $user_id, $topic_id)) {
    jsonError('شما به این مبحث دسترسی ندارید', 403);
}

if ($package_id) {
    $sql = "SELECT f.*, p.id as progress_id, p.status, p.next_review, p.is_starred,
                   p.review_count, p.correct_count, p.wrong_count, p.note, p.last_reviewed
            FROM flashcards f
            JOIN package_flashcards pf ON f.id = pf.flashcard_id
            LEFT JOIN flashcard_progress p ON f.id = p.flashcard_id AND p.user_id = ?
            WHERE pf.package_id = ? AND f.is_active = 1
            ORDER BY f.id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $package_id);
} else {
    $sql = "SELECT f.*, p.id as progress_id, p.status, p.next_review, p.is_starred,
                   p.review_count, p.correct_count, p.wrong_count, p.note, p.last_reviewed
            FROM flashcards f
            LEFT JOIN flashcard_progress p ON f.id = p.flashcard_id AND p.user_id = ?
            WHERE f.topic_id = ? AND f.is_active = 1
            ORDER BY f.id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $topic_id);
}

$stmt->execute();
$result = $stmt->get_result();
$cards = [];
while ($row = $result->fetch_assoc()) {
    $row['next_review']   = $row['next_review'] ?? null;
    $row['status']        = $row['status'] ?? 'new';
    $row['is_starred']    = (bool)($row['is_starred'] ?? false);
    $row['review_count']  = (int)($row['review_count'] ?? 0);
    $row['correct_count'] = (int)($row['correct_count'] ?? 0);
    $row['wrong_count']   = (int)($row['wrong_count'] ?? 0);
    $row['note']          = $row['note'] ?? '';
    $cards[] = $row;
}
$stmt->close();
echo json_encode($cards);
