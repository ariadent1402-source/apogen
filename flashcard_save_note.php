<?php
require_once 'config.php';
require_once 'flashcard_helpers.php';
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) jsonError('Unauthorized', 401);

$data = json_decode(file_get_contents('php://input'), true);
$flashcard_id = intval($data['flashcard_id'] ?? 0);
$note = trim($data['note'] ?? '');

if (!$flashcard_id) jsonError('flashcard_id required');
if (!userOwnsFlashcard($conn, $user_id, $flashcard_id)) jsonError('دسترسی غیرمجاز', 403);

$stmt = $conn->prepare("INSERT INTO flashcard_progress (user_id, flashcard_id, note)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE note = VALUES(note)");
$stmt->bind_param("iis", $user_id, $flashcard_id, $note);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);
