<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);

$title                = trim($data['title'] ?? '');
$description          = $data['description'] ?? '';
$seo_title            = $data['seo_title'] ?? '';
$seo_description      = $data['seo_description'] ?? '';
$slug                 = $data['slug'] ?? '';
$price                = intval($data['price'] ?? 0);
$old_price            = ($data['old_price'] !== '' && $data['old_price'] !== null) ? intval($data['old_price']) : null;
$discount             = intval($data['discount'] ?? 0);
$timer                = $data['timer'] ?? '';
$image                = $data['image'] ?? '';
$type                 = $data['type'] ?? 'product';
$exam_link            = $data['exam_link'] ?? '';
$file_url             = $data['file_url'] ?? '';
$featured             = intval($data['featured'] ?? 0);
$active               = intval($data['active'] ?? 1);
$flashcard_package_id = ($data['flashcard_package_id'] !== '' && $data['flashcard_package_id'] !== null) ? intval($data['flashcard_package_id']) : null;

if (!$title) {
    echo json_encode(['error' => 'عنوان محصول الزامی است']);
    exit;
}

// product_id موقتاً با مقدار 0 درج می‌شود، بعد با id واقعی آپدیت می‌شود
$stmt = $conn->prepare("INSERT INTO products 
    (product_id, title, description, seo_title, seo_description, slug, price, old_price, discount, timer, image, type, exam_link, file_url, featured, active, flashcard_package_id)
    VALUES (0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param(
    "ssssssiisssssiiii",
    $title, $description, $seo_title, $seo_description, $slug,
    $price, $old_price, $discount, $timer, $image, $type,
    $exam_link, $file_url, $featured, $active, $flashcard_package_id
);

if (!$stmt->execute()) {
    echo json_encode(['error' => 'خطا در افزودن: ' . $stmt->error]);
    $stmt->close();
    exit;
}
$new_id = $conn->insert_id;
$stmt->close();

// آپدیت product_id با همان id (چون ستون product_id در این دیتابیس = id است)
$upd = $conn->prepare("UPDATE products SET product_id = ? WHERE id = ?");
$upd->bind_param("ii", $new_id, $new_id);
$upd->execute();
$upd->close();

echo json_encode([
    'success' => true,
    'id'      => $new_id,
    'message' => 'محصول با موفقیت اضافه شد'
]);
