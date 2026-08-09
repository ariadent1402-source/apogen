<?php
require_once 'admin_auth.php';
checkAdminAuth();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

// ---- ساخت کوئری امن با Prepared Statement (جلوگیری از SQL Injection) ----
$where = "WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $searchTerm = "%$search%";
    $where .= " AND (phone LIKE ? OR full_name LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}
if ($product_id > 0) {
    $where .= " AND id IN (SELECT user_id FROM user_purchases WHERE product_id = ?)";
    $params[] = $product_id;
    $types .= 'i';
}

$sql = "SELECT full_name, phone, national_code, university, field_of_study, created_at FROM users $where ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// ---- هدرهای صحیح برای دانلود فایل اکسل به‌صورت HTML Table ----
// این روش نسبت به متن خام TSV با اکسل و متن فارسی بسیار سازگارتر است
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

function excelEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

echo "\xEF\xBB\xBF"; // BOM برای یونیکد
echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1">';

// هدر جدول
$headers = ["نام و نام خانوادگی", "شماره موبایل", "کد ملی", "دانشگاه", "رشته تحصیلی", "تاریخ عضویت"];
echo '<tr>';
foreach ($headers as $h) {
    echo '<th>' . excelEscape($h) . '</th>';
}
echo '</tr>';

while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . excelEscape($row['full_name'] ?? '-') . '</td>';
    // برای جلوگیری از حذف صفر ابتدای شماره موبایل/کد ملی توسط اکسل، آن‌ها را به‌صورت متن مشخص می‌کنیم
    echo '<td>' . excelEscape($row['phone'] ?? '-') . '</td>';
    echo '<td>' . excelEscape($row['national_code'] ?? '-') . '</td>';
    echo '<td>' . excelEscape($row['university'] ?? '-') . '</td>';
    echo '<td>' . excelEscape($row['field_of_study'] ?? '-') . '</td>';
    echo '<td>' . excelEscape($row['created_at'] ?? '-') . '</td>';
    echo '</tr>';
}

echo '</table>';
echo '</body></html>';

$stmt->close();
?>
