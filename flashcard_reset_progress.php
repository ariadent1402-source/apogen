<?php
require_once 'config.php';
require_once 'flashcard_helpers.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) jsonError('Unauthorized', 401);

$data = json_decode(file_get_contents('php://input'), true);
$package_id = intval($data['package_id'] ?? 0);

if ($package_id) {
    if (!userOwnsPackage($conn, $user_id, $package_id)) jsonError('دسترسی غیرمجاز', 403);
    $stmt = $conn->prepare("
        DELETE p FROM flashcard_progress p
        JOIN package_flashcards pf ON pf.flashcard_id = p.flashcard_id
        WHERE p.user_id = ? AND pf.package_id = ?
    ");
    $stmt->bind_param("ii", $user_id, $package_id);
} else {
    // ریست کل پیشرفت کاربر (همه پکیج‌ها)
    $stmt = $conn->prepare("DELETE FROM flashcard_progress WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => 'پیشرفت با موفقیت ریست شد']);
