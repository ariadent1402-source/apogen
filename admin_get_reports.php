<?php
require_once 'admin_auth.php';
checkAdminAuth();

$period = isset($_GET['period']) ? intval($_GET['period']) : 30;

// --- درآمد کل دوره ---
$rev = $conn->query("SELECT COALESCE(SUM(total_amount),0) as total FROM orders WHERE status='paid' AND order_date >= DATE_SUB(NOW(), INTERVAL {$period} DAY)");
$total_revenue = $rev ? $rev->fetch_assoc()['total'] : 0;

// --- تعداد سفارشات ---
$ord = $conn->query("SELECT COUNT(*) c FROM orders WHERE status='paid' AND order_date >= DATE_SUB(NOW(), INTERVAL {$period} DAY)");
$total_orders = $ord ? $ord->fetch_assoc()['c'] : 0;

// --- کاربران جدید ---
$usr = $conn->query("SELECT COUNT(*) c FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$period} DAY)");
$new_users = $usr ? $usr->fetch_assoc()['c'] : 0;

// --- نرخ تبدیل (سفارشات / کاربران) ---
$conversion_rate = $new_users > 0 ? round($total_orders / $new_users * 100, 1) : 0;

// --- میانگین سبد ---
$avg = $conn->query("SELECT COALESCE(AVG(total_amount),0) avg FROM orders WHERE status='paid' AND order_date >= DATE_SUB(NOW(), INTERVAL {$period} DAY)");
$avg_order_value = $avg ? intval($avg->fetch_assoc()['avg']) : 0;

// --- فروش روزانه (30 روز آخر) ---
$daily = $conn->query("SELECT DATE(order_date) d, COUNT(*) c, SUM(total_amount) rev
    FROM orders WHERE status='paid' AND order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(order_date) ORDER BY d");
$daily_labels = []; $daily_values = [];
if ($daily) while ($row = $daily->fetch_assoc()) { $daily_labels[] = $row['d']; $daily_values[] = intval($row['c']); }

// --- پرفروش‌ترین محصولات ---
$top = $conn->query("SELECT p.title, COUNT(op.id) cnt
    FROM order_products op
    JOIN products p ON op.product_id = p.id
    JOIN orders o ON op.order_id = o.id
    WHERE o.status='paid' AND o.order_date >= DATE_SUB(NOW(), INTERVAL {$period} DAY)
    GROUP BY op.product_id ORDER BY cnt DESC LIMIT 5");
$top_labels = []; $top_values = [];
if ($top) while ($row = $top->fetch_assoc()) { $top_labels[] = mb_substr($row['title'],0,20); $top_values[] = intval($row['cnt']); }

// --- رشد کاربران (12 ماه) ---
$ugrow = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) c FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY m ORDER BY m");
$ug_labels = []; $ug_values = [];
if ($ugrow) while ($row = $ugrow->fetch_assoc()) { $ug_labels[] = $row['m']; $ug_values[] = intval($row['c']); }

// --- درآمد ماهانه (12 ماه) ---
$inc = $conn->query("SELECT DATE_FORMAT(order_date,'%Y-%m') m, SUM(total_amount) rev FROM orders
    WHERE status='paid' AND order_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY m ORDER BY m");
$inc_labels = []; $inc_values = [];
if ($inc) while ($row = $inc->fetch_assoc()) { $inc_labels[] = $row['m']; $inc_values[] = intval($row['rev']); }

echo json_encode([
    'total_revenue'    => $total_revenue,
    'total_orders'     => $total_orders,
    'new_users'        => $new_users,
    'conversion_rate'  => $conversion_rate,
    'avg_order_value'  => $avg_order_value,
    'daily_sales'      => ['labels' => $daily_labels, 'values' => $daily_values],
    'top_products'     => ['labels' => $top_labels,   'values' => $top_values],
    'user_growth'      => ['labels' => $ug_labels,    'values' => $ug_values],
    'monthly_income'   => ['labels' => $inc_labels,   'values' => $inc_values],
]);
