<?php
require_once 'admin_auth.php';
checkAdminAuth();

// به دلیل عدم وجود جدول کاربرد، اطلاعات اصلی کوپن‌ها را نمایش می‌دهیم تا بخش لود شود
$sql = "SELECT id, code, discount_type, discount_value, valid_until, active FROM coupon_codes ORDER BY id DESC";
$result = $conn->query($sql);

$report = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $report[] = [
            'id' => $row['id'],
            'code' => $row['code'],
            'discount_type' => ($row['discount_type'] == 'percentage' ? 'درصدی' : 'مبلغ ثابت'),
            'discount_value' => $row['discount_value'],
            'valid_until' => $row['valid_until'] ?? 'بدون انقضا',
            'status' => ($row['active'] == 1 ? 'فعال' : 'غیرفعال')
        ];
    }
}

echo json_encode($report, JSON_UNESCAPED_UNICODE);
?>