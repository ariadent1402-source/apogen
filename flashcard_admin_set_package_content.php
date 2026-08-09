<?php
require_once 'admin_auth.php';
checkAdminAuth();

// بدنه‌ی درخواست: { "package_id": 1, "topic_ids": [3,5,9] }
// این مباحث انتخاب‌شده، محتوای کامل پکیج را تشکیل می‌دهند (جایگزین انتخاب قبلی می‌شود).

$data = json_decode(file_get_contents('php://input'), true);
$package_id = intval($data['package_id'] ?? 0);
$topic_ids = $data['topic_ids'] ?? [];

if (!$package_id) { echo json_encode(['error' => 'شناسه پکیج نامعتبر']); exit; }
if (!is_array($topic_ids)) $topic_ids = [];
$topic_ids = array_values(array_unique(array_map('intval', $topic_ids)));

$conn->begin_transaction();
try {
    $stmt = $conn->prepare("DELETE FROM package_flashcards WHERE package_id = ?");
    $stmt->bind_param("i", $package_id);
    $stmt->execute();
    $stmt->close();

    if (count($topic_ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($topic_ids), '?'));
        $types = str_repeat('i', count($topic_ids));

        $sql = "INSERT INTO package_flashcards (package_id, flashcard_id)
                SELECT ?, id FROM flashcards WHERE topic_id IN ($placeholders) AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $bindTypes = "i" . $types;
        $bindParams = array_merge([$package_id], $topic_ids);
        $stmt->bind_param($bindTypes, ...$bindParams);
        $stmt->execute();
        $stmt->close();
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'محتوای پکیج به‌روزرسانی شد']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => 'خطا: ' . $e->getMessage()]);
}
