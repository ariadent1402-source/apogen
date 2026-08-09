<?php
require_once 'admin_auth.php';
checkAdminAuth();

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="orders_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

function excelEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sql = "SELECT o.id, u.full_name, u.phone, o.total, o.order_date, o.status 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.order_date DESC";
$result = $conn->query($sql);

echo "\xEF\xBB\xBF"; // BOM برای یونیکد
echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1">';

$headers = ["شناسه سفارش", "نام کاربر", "شماره موبایل", "مبلغ کل (تومان)", "تاریخ سفارش", "وضعیت"];
echo '<tr>';
foreach ($headers as $h) {
    echo '<th>' . excelEscape($h) . '</th>';
}
echo '</tr>';

while ($row = $result->fetch_assoc()) {
    $status_text = 'در انتظار';
    if ($row['status'] === 'paid') $status_text = 'پرداخت شده';
    elseif ($row['status'] === 'failed') $status_text = 'ناموفق';

    echo '<tr>';
    echo '<td>' . excelEscape($row['id']) . '</td>';
    echo '<td>' . excelEscape($row['full_name'] ?? '-') . '</td>';
    echo '<td>' . excelEscape($row['phone'] ?? '-') . '</td>';
    echo '<td>' . excelEscape(number_format($row['total'])) . '</td>';
    echo '<td>' . excelEscape($row['order_date']) . '</td>';
    echo '<td>' . excelEscape($status_text) . '</td>';
    echo '</tr>';
}

echo '</table>';
echo '</body></html>';
?>
