<?php
require_once 'admin_auth.php';
checkAdminAuth();

$page   = max(1, intval($_GET['page'] ?? 1));
$per    = 20;
$offset = ($page - 1) * $per;
$status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where  = [];
$params = [];
$types  = '';

if ($status)  { $where[] = 'e.status = ?';       $params[] = $status; $types .= 's'; }
if ($search)  { $where[] = 'e.title LIKE ?';      $params[] = "%$search%"; $types .= 's'; }

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = $conn->prepare("SELECT COUNT(*) c FROM exams e $whereSQL");
if ($types) $total->bind_param($types, ...$params);
$total->execute();
$totalCount = $total->get_result()->fetch_assoc()['c'];
$total->close();

$stmt = $conn->prepare("SELECT e.*,
    (SELECT COUNT(*) FROM exam_questions WHERE exam_id = e.id) as q_count,
    (SELECT COUNT(*) FROM exam_participants WHERE exam_id = e.id) as participant_count,
    (SELECT COUNT(*) FROM exam_sessions WHERE exam_id = e.id AND status = 'submitted') as submitted_count,
    u.full_name as created_by_name
    FROM exams e
    LEFT JOIN users u ON e.created_by = u.id
    $whereSQL
    ORDER BY e.id DESC LIMIT ? OFFSET ?");

$allParams = array_merge($params, [$per, $offset]);
$allTypes  = $types . 'ii';
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$exams = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'exams' => $exams,
    'total' => $totalCount,
    'pages' => ceil($totalCount / $per),
    'page'  => $page
]);
