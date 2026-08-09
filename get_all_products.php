<?php
require_once 'config.php';

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$search = isset($_GET['search']) ? $_GET['search'] : '';
$per_page = 12;
$offset = ($page - 1) * $per_page;

$where = "active = 1 AND type = 'product'";
if (!empty($search)) {
    $searchTerm = "%$search%";
    $where .= " AND (title LIKE '$searchTerm' OR description LIKE '$searchTerm')";
}

$sql = "SELECT * FROM products WHERE $where ORDER BY id DESC LIMIT $offset, $per_page";
$result = $conn->query($sql);
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

$total = $conn->query("SELECT COUNT(*) as c FROM products WHERE $where")->fetch_assoc()['c'];

echo json_encode([
    'products' => $products,
    'total' => $total,
    'total_pages' => ceil($total / $per_page),
    'current_page' => $page
]);
?>