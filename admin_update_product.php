<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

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

$package_ids = $data['flashcard_package_ids'] ?? [];
if (empty($package_ids) && !empty($data['flashcard_package_id'])) {
    $package_ids = [(int)$data['flashcard_package_id']];
}
$package_ids = array_values(array_unique(array_filter(array_map('intval', $package_ids))));
$first_pkg   = !empty($package_ids) ? $package_ids[0] : null;

if (!$title) { echo json_encode(['error' => 'عنوان الزامی است']); exit; }

// 17 متغیر — type: sssssiiisssssiiii
$stmt = $conn->prepare("UPDATE products SET
    title=?, description=?, seo_title=?, seo_description=?, slug=?,
    price=?, old_price=?, discount=?,
    timer=?, image=?, type=?,
    exam_link=?, file_url=?,
    featured=?, active=?, flashcard_package_id=?
    WHERE id=?");

if (!$stmt) { echo json_encode(['error' => 'prepare error: ' . $conn->error]); exit; }

$stmt->bind_param(
    "sssssiiisssssiiii",
    $title,
    $description,
    $seo_title,
    $seo_description,
    $slug,
    $price,
    $old_price,
    $discount,
    $timer,
    $image,
    $type,
    $exam_link,
    $file_url,
    $featured,
    $active,
    $first_pkg,
    $id
);

if (!$stmt->execute()) {
    echo json_encode(['error' => 'خطا در ویرایش: ' . $stmt->error]);
    $stmt->close();
    exit;
}
$stmt->close();

// بروزرسانی product_packages (چند-به-چند)
$del = $conn->prepare("DELETE FROM product_packages WHERE product_id = ?");
$del->bind_param("i", $id);
$del->execute();
$del->close();

if (!empty($package_ids)) {
    $ins = $conn->prepare("INSERT IGNORE INTO product_packages (product_id, package_id) VALUES (?, ?)");
    foreach ($package_ids as $pkg_id) {
        $ins->bind_param("ii", $id, $pkg_id);
        $ins->execute();

        // اعطای دسترسی به خریداران قبلی این محصول
        $sync = $conn->prepare("
            INSERT IGNORE INTO user_package_purchases (user_id, package_id)
            SELECT o.user_id, ?
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = ? AND o.status = 'paid'
        ");
        $sync->bind_param("ii", $pkg_id, $id);
        $sync->execute();
        $sync->close();
    }
    $ins->close();
}

echo json_encode(['success' => true, 'message' => 'محصول با موفقیت ویرایش شد']);
