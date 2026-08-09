<?php
require_once 'admin_auth.php';
checkAdminAuth();

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 25;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

$where = "WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $searchTerm = "%$search%";
    $where .= " AND (u.phone LIKE ? OR u.full_name LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if ($product_id > 0) {
    $where .= " AND u.id IN (SELECT user_id FROM user_purchases WHERE product_id = ?)";
    $params[] = $product_id;
    $types .= "i";
}

$sql = "SELECT u.id, u.full_name, u.phone, u.national_code, u.university, u.field_of_study, u.created_at, r.name as role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        $where 
        ORDER BY u.id DESC 
        LIMIT $offset, $per_page";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = [];

while ($row = $result->fetch_assoc()) {
    // دریافت محصولات خریداری شده کاربر
    $purchased = [];
    $pStmt = $conn->prepare("SELECT p.title FROM user_purchases up JOIN products p ON up.product_id = p.id WHERE up.user_id = ?");
    $pStmt->bind_param("i", $row['id']);
    $pStmt->execute();
    $pResult = $pStmt->get_result();
    while ($p = $pResult->fetch_assoc()) {
        $purchased[] = $p['title'];
    }
    $row['purchased_titles'] = !empty($purchased) ? implode('، ', $purchased) : null;
    $users[] = $row;
}

// محاسبه تعداد کل برای صفحه‌بندی
$countSql = "SELECT COUNT(*) as total FROM users u $where";
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'] ?? 0;

echo json_encode([
    'users' => $users,
    'total_pages' => ceil($total / $per_page),
    'total' => $total
], JSON_UNESCAPED_UNICODE);
?>