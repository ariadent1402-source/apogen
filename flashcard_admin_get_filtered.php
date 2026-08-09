<?php
require_once 'admin_auth.php';
checkAdminAuth();

$page      = max(1, intval($_GET['page'] ?? 1));
$per       = max(1, min(100, intval($_GET['per'] ?? 25)));
$offset    = ($page - 1) * $per;
$topic_id   = intval($_GET['topic_id']   ?? 0);
$chapter_id = intval($_GET['chapter_id'] ?? 0);
$subject_id = intval($_GET['subject_id'] ?? 0);
$field_id   = intval($_GET['field_id']   ?? 0);

// ساخت WHERE
$where = [];
$params = [];
$types  = '';

if ($topic_id) {
    $where[] = 'f.topic_id = ?';
    $params[] = $topic_id; $types .= 'i';
} elseif ($chapter_id) {
    $where[] = 'ft.chapter_id = ?';
    $params[] = $chapter_id; $types .= 'i';
} elseif ($subject_id) {
    $where[] = 'fch.subject_id = ?';
    $params[] = $subject_id; $types .= 'i';
} elseif ($field_id) {
    $where[] = 'fs.field_id = ?';
    $params[] = $field_id; $types .= 'i';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// شمارش کل
$countSQL = "SELECT COUNT(*) c FROM flashcards f
    LEFT JOIN flashcard_topics ft ON f.topic_id = ft.id
    LEFT JOIN flashcard_chapters fch ON ft.chapter_id = fch.id
    LEFT JOIN flashcard_subjects fs ON fch.subject_id = fs.id
    LEFT JOIN flashcard_fields ff ON fs.field_id = ff.id
    $whereSQL";
$cStmt = $conn->prepare($countSQL);
if ($types) { $cStmt->bind_param($types, ...$params); }
$cStmt->execute();
$total = $cStmt->get_result()->fetch_assoc()['c'];
$cStmt->close();

// دریافت کارت‌ها
$sql = "SELECT f.*, 
        ff.name as field_name, fs.name as subject_name,
        fch.name as chapter_name, ft.name as topic_name
        FROM flashcards f
        LEFT JOIN flashcard_topics ft ON f.topic_id = ft.id
        LEFT JOIN flashcard_chapters fch ON ft.chapter_id = fch.id
        LEFT JOIN flashcard_subjects fs ON fch.subject_id = fs.id
        LEFT JOIN flashcard_fields ff ON fs.field_id = ff.id
        $whereSQL
        ORDER BY f.topic_id, f.id
        LIMIT ? OFFSET ?";

$allParams = array_merge($params, [$per, $offset]);
$allTypes  = $types . 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'cards' => $cards,
    'total' => $total,
    'pages' => ceil($total / $per),
    'page'  => $page
]);
