<?php
require_once 'admin_auth.php';
checkAdminAuth();

$package_id = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;
if (!$package_id) {
    echo json_encode([]);
    exit;
}

// دریافت topic_id های متمایز از طریق flashcards موجود در پکیج
$stmt = $conn->prepare("
    SELECT DISTINCT f.topic_id as id, ft.name as topic_name
    FROM package_flashcards pf
    JOIN flashcards f ON pf.flashcard_id = f.id
    JOIN flashcard_topics ft ON f.topic_id = ft.id
    WHERE pf.package_id = ?
    ORDER BY ft.name
");
$stmt->bind_param("i", $package_id);
$stmt->execute();
$result = $stmt->get_result();
$topics = [];
while ($row = $result->fetch_assoc()) {
    $topics[] = ['id' => $row['id'], 'topic_id' => $row['id'], 'name' => $row['topic_name']];
}
$stmt->close();
echo json_encode($topics);
