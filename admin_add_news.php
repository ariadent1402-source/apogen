<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$title = $data['title'] ?? '';
$summary = $data['summary'] ?? '';
$content = $data['content'] ?? '';
$image = $data['image'] ?? '';
$slug = $data['slug'] ?? '';
$product_ids = $data['product_ids'] ?? '';
$seo_title = $data['seo_title'] ?? '';
$seo_description = $data['seo_description'] ?? '';
$seo_keywords = $data['seo_keywords'] ?? '';

if (empty($title) || empty($content)) {
    echo json_encode(['error' => 'عنوان و متن خبر الزامی است']);
    exit;
}

if (empty($slug)) {
    $slug = strtolower(str_replace([' ', '?', '.', '،'], '-', $title));
}

$stmt = $conn->prepare("INSERT INTO news (title, summary, content, image, slug, product_ids, seo_title, seo_description, seo_keywords, created_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("sssssssss", $title, $summary, $content, $image, $slug, $product_ids, $seo_title, $seo_description, $seo_keywords);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'خبر با موفقیت اضافه شد']);
} else {
    echo json_encode(['error' => 'خطا در افزودن خبر: ' . $stmt->error]);
}
$stmt->close();
?>