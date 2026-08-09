<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'شناسه نامعتبر']); exit; }

$title                  = $data['title'] ?? '';
$description            = $data['description'] ?? '';
$seo_title              = $data['seo_title'] ?? '';
$seo_description        = $data['seo_description'] ?? '';
$slug                   = $data['slug'] ?? '';
$price                  = intval($data['price'] ?? 0);
$old_price              = $data['old_price'] ? intval($data['old_price']) : null;
$discount               = intval($data['discount'] ?? 0);
$timer                  = $data['timer'] ?? '';
$image                  = $data['image'] ?? '';
$type                   = $data['type'] ?? 'product';
$exam_link              = $data['exam_link'] ?? '';
$file_url               = $data['file_url'] ?? '';
$featured               = intval($data['featured'] ?? 0);
$active                 = intval($data['active'] ?? 1);
$flashcard_package_id   = $data['flashcard_package_id'] ? intval($data['flashcard_package_id']) : null;

if (!$title) { echo json_encode(['error' => 'عنوان الزامی است']); exit; }

$stmt = $conn->prepare("UPDATE products SET
    title=?, description=?, seo_title=?, seo_description=?, slug=?,
    price=?, old_price=?, discount=?, timer=?, image=?, type=?,
    exam_link=?, file_url=?, featured=?, active=?, flashcard_package_id=?
    WHERE id=?");
$stmt->bind_param(
    "ssssssiisssssiiii",
    $title, $description, $seo_title, $seo_description, $slug,
    $price, $old_price, $discount, $timer, $image, $type,
    $exam_link, $file_url, $featured, $active, $flashcard_package_id,
    $id
);

if ($stmt->execute()) {
    // وقتی package به محصول متصل می‌شود، کاربرانی که قبلاً این محصول را خریده‌اند
    // و هنوز در user_package_purchases نیستند را هم اضافه کن
    if ($flashcard_package_id) {
        $sync = $conn->prepare("
            INSERT IGNORE INTO user_package_purchases (user_id, package_id)
            SELECT DISTINCT op.user_id, ?
            FROM order_products op
            JOIN orders o ON op.order_id = o.id
            WHERE op.product_id = ? AND o.status = 'paid'
        ");
        if ($sync) {
            $sync->bind_param("ii", $flashcard_package_id, $id);
            $sync->execute();
            $sync->close();
        }
    }
    echo json_encode(['success' => true, 'message' => 'محصول با موفقیت ویرایش شد']);
} else {
    echo json_encode(['error' => 'خطا در ویرایش: ' . $stmt->error]);
}
$stmt->close();
