<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);

$title           = trim($data['title'] ?? '');
$description     = $data['description'] ?? '';
$seo_title       = $data['seo_title'] ?? '';
$seo_description = $data['seo_description'] ?? '';
$slug            = $data['slug'] ?? '';
$price           = intval($data['price'] ?? 0);
$old_price       = ($data['old_price'] !== '' && $data['old_price'] !== null) ? intval($data['old_price']) : null;
$discount        = intval($data['discount'] ?? 0);
$timer           = $data['timer'] ?? '';
$image           = $data['image'] ?? '';
$type            = in_array($data['type'] ?? '', ['product','course']) ? $data['type'] : 'product';
$exam_link       = $data['exam_link'] ?? '';
$file_url        = $data['file_url'] ?? '';
$featured        = intval($data['featured'] ?? 0);
$active          = intval($data['active'] ?? 1);
$package_ids     = $data['flashcard_package_ids'] ?? []; // آرایه از package id ها
// سازگاری با فرم قدیمی که یک پکیج می‌فرستاد
if (empty($package_ids) && !empty($data['flashcard_package_id'])) {
    $package_ids = [(int)$data['flashcard_package_id']];
}
$package_ids = array_values(array_unique(array_filter(array_map('intval', $package_ids))));

if (!$title) { echo json_encode(['error' => 'عنوان محصول الزامی است']); exit; }

// 16 ستون — product_id موقتاً 0
// type definition: s s s s s i i i s s s s s i i  = 15 متغیر
$stmt = $conn->prepare("INSERT INTO products
    (product_id, title, description, seo_title, seo_description, slug,
     price, old_price, discount, timer, image, type,
     exam_link, file_url, featured, active)
    VALUES (0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

// s s s s s i i i s s s s s i i  → 15 متغیر
$stmt->bind_param(
    "ssssssiisssssii",
    $title, $description, $seo_title, $seo_description, $slug,
    $price, $old_price, $discount,
    $timer, $image, $type,
    $exam_link, $file_url,
    $featured, $active
);

if (!$stmt->execute()) {
    echo json_encode(['error' => 'خطا در افزودن: ' . $stmt->error]);
    $stmt->close();
    exit;
}
$new_id = $conn->insert_id;
$stmt->close();

// آپدیت product_id با همان id
$upd = $conn->prepare("UPDATE products SET product_id = ? WHERE id = ?");
$upd->bind_param("ii", $new_id, $new_id);
$upd->execute();
$upd->close();

// ثبت پکیج‌های فلش کارت در جدول product_packages
if (!empty($package_ids)) {
    // آپدیت flashcard_package_id با اولین پکیج (برای نمایش در لیست)
    $first_pkg = $package_ids[0];
    $conn->prepare("UPDATE products SET flashcard_package_id = ? WHERE id = ?")->execute() || null;
    $fp = $conn->prepare("UPDATE products SET flashcard_package_id = ? WHERE id = ?");
    $fp->bind_param("ii", $first_pkg, $new_id);
    $fp->execute();
    $fp->close();

    $ins = $conn->prepare("INSERT IGNORE INTO product_packages (product_id, package_id) VALUES (?, ?)");
    foreach ($package_ids as $pkg_id) {
        $ins->bind_param("ii", $new_id, $pkg_id);
        $ins->execute();
    }
    $ins->close();

    // اعطای دسترسی به خریداران قبلی (اگر محصول قبلاً خریداری شده)
    foreach ($package_ids as $pkg_id) {
        $sync = $conn->prepare("
            INSERT IGNORE INTO user_package_purchases (user_id, package_id)
            SELECT o.user_id, ?
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = ? AND o.status = 'paid'
        ");
        $sync->bind_param("ii", $pkg_id, $new_id);
        $sync->execute();
        $sync->close();
    }
}

echo json_encode(['success' => true, 'id' => $new_id, 'message' => 'محصول با موفقیت اضافه شد']);
