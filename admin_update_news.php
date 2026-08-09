<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$title = $data['title'] ?? '';
$summary = $data['summary'] ?? '';
$content = $data['content'] ?? '';
$image = $data['image'] ?? '';
$slug = $data['slug'] ?? '';
$product_ids = $data['product_ids'] ?? '';
$seo_title = $data['seo_title'] ?? '';
$seo_description = $data['seo_description'] ?? '';
$seo_keywords = $data['seo_keywords'] ?? '';

if (!$id || empty($title) || empty($content)) {
    echo json_encode(['error' => 'شناسه، عنوان و متن خبر الزامی است']);
    exit;
}

if (empty($slug)) {
    $slug = strtolower(str_replace([' ', '?', '.', '،'], '-', $title));
}

$stmt = $conn->prepare("UPDATE news SET 
    title=?, summary=?, content=?, image=?, slug=?, product_ids=?, 
    seo_title=?, seo_description=?, seo_keywords=? 
    WHERE id=?");
$stmt->bind_param("sssssssssi", $title, $summary, $content, $image, $slug, $product_ids, $seo_title, $seo_description, $seo_keywords, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'خبر با موفقیت ویرایش شد']);
} else {
    echo json_encode(['error' => 'خطا در ویرایش خبر: ' . $stmt->error]);
}
$stmt->close();
?>