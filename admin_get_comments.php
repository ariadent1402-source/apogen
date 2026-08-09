<?php
require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$type = isset($_GET['type']) ? $_GET['type'] : '';      // 'product' | 'news' | ''
$status = isset($_GET['status']) ? $_GET['status'] : ''; // 'pending' | 'approved' | 'closed' | ''
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];
$types = '';

if ($type === 'product' || $type === 'news') {
    $where .= " AND c.target_type = ?";
    $params[] = $type;
    $types .= 's';
}
if ($status === 'pending' || $status === 'approved' || $status === 'closed') {
    $where .= " AND c.status = ?";
    $params[] = $status;
    $types .= 's';
}

// شمارش کل برای صفحه‌بندی
$countSql = "SELECT COUNT(*) as cnt FROM comments c $where";
$countStmt = $conn->prepare($countSql);
if (!empty($params)) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['cnt'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));

// عنوان محصول/خبر مرتبط با هر نظر با یک کوئری ترکیبی (UNION) از دو جدول
$sql = "SELECT c.id, c.target_type, c.target_id, c.user_id, c.message, c.admin_reply, c.status, c.created_at,
               u.full_name as user_name,
               CASE WHEN c.target_type = 'product' THEN p.title ELSE n.title END as target_title
        FROM comments c
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN products p ON c.target_type = 'product' AND c.target_id = p.id
        LEFT JOIN news n ON c.target_type = 'news' AND c.target_id = n.id
        $where
        ORDER BY c.created_at DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$allParams = $params;
$allTypes = $types . 'ii';
$allParams[] = $perPage;
$allParams[] = $offset;
$stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$result = $stmt->get_result();

$comments = [];
while ($row = $result->fetch_assoc()) {
    $row['message'] = htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8');
    if ($row['admin_reply']) {
        $row['admin_reply'] = htmlspecialchars($row['admin_reply'], ENT_QUOTES, 'UTF-8');
    }
    $comments[] = $row;
}

echo json_encode([
    'comments' => $comments,
    'total' => (int)$total,
    'total_pages' => (int)$totalPages,
    'page' => $page
], JSON_UNESCAPED_UNICODE);

$stmt->close();
$countStmt->close();
?>
