<?php
require_once 'config.php';
require_once 'flashcard_helpers.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) jsonError('Unauthorized', 401);

$data = json_decode(file_get_contents('php://input'), true);
$flashcard_id = intval($data['flashcard_id'] ?? 0);

if (!$flashcard_id) jsonError('flashcard_id required');
if (!userOwnsFlashcard($conn, $user_id, $flashcard_id)) jsonError('دسترسی غیرمجاز', 403);

// اگر رکورد پیشرفت هنوز وجود ندارد، اول بساز
$stmt = $conn->prepare("INSERT IGNORE INTO flashcard_progress (user_id, flashcard_id, is_starred) VALUES (?, ?, 1)");
$stmt->bind_param("ii", $user_id, $flashcard_id);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("UPDATE flashcard_progress SET is_starred = NOT is_starred WHERE user_id = ? AND flashcard_id = ?");
$stmt->bind_param("ii", $user_id, $flashcard_id);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("SELECT is_starred FROM flashcard_progress WHERE user_id = ? AND flashcard_id = ?");
$stmt->bind_param("ii", $user_id, $flashcard_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode(['success' => true, 'is_starred' => (bool)($row['is_starred'] ?? false)]);
