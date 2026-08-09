<?php
require_once 'config.php';

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$search = isset($_GET['search']) ? $_GET['search'] : '';
$per_page = 9;
$offset = ($page - 1) * $per_page;

$where = "1=1";
if (!empty($search)) {
    $searchTerm = "%$search%";
    $where .= " AND (title LIKE '$searchTerm' OR content LIKE '$searchTerm' OR summary LIKE '$searchTerm')";
}

$sql = "SELECT * FROM news WHERE $where ORDER BY created_at DESC LIMIT $offset, $per_page";
$result = $conn->query($sql);
$news = [];
while ($row = $result->fetch_assoc()) {
    $news[] = $row;
}

$total = $conn->query("SELECT COUNT(*) as c FROM news WHERE $where")->fetch_assoc()['c'];

echo json_encode([
    'news' => $news,
    'total' => $total,
    'total_pages' => ceil($total / $per_page),
    'current_page' => $page
]);
?>