<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data = json_decode(file_get_contents('php://input'), true);
$role_id       = intval($data['role_id'] ?? 0);
$permission_ids = $data['permission_ids'] ?? []; // آرایه‌ای از name های permission (مثل: manage_flashcards)

if (!$role_id) {
    echo json_encode(['error' => 'شناسه نقش نامعتبر است']);
    exit;
}

$conn->begin_transaction();
try {
    // حذف همه دسترسی‌های فعلی این نقش
    $stmt = $conn->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $stmt->close();

    if (count($permission_ids) > 0) {
        foreach ($permission_ids as $perm_name) {
            $perm_name = trim($perm_name);
            if (!$perm_name) continue;

            // اگر permission با این name وجود ندارد، بساز
            $check = $conn->prepare("SELECT id FROM permissions WHERE name = ? LIMIT 1");
            $check->bind_param("s", $perm_name);
            $check->execute();
            $row = $check->get_result()->fetch_assoc();
            $check->close();

            if ($row) {
                $perm_id = $row['id'];
            } else {
                // ایجاد permission جدید
                $ins = $conn->prepare("INSERT INTO permissions (name, display_name, description) VALUES (?, ?, '')");
                $ins->bind_param("ss", $perm_name, $perm_name);
                $ins->execute();
                $perm_id = $conn->insert_id;
                $ins->close();
            }

            $ins2 = $conn->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            $ins2->bind_param("ii", $role_id, $perm_id);
            $ins2->execute();
            $ins2->close();
        }
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'دسترسی‌ها با موفقیت بروزرسانی شد']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => 'خطا: ' . $e->getMessage()]);
}
