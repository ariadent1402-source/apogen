<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data      = json_decode(file_get_contents('php://input'), true);
$exam_id   = intval($data['exam_id'] ?? 0);
$subgroups = $data['subgroups'] ?? [];
// [{name, sort_order, coefficients:[{lesson_id, coefficient}]}]

if (!$exam_id) { echo json_encode(['error' => 'شناسه آزمون نامعتبر']); exit; }

$conn->begin_transaction();
try {
    // حذف قبلی‌ها
    $delCoef = $conn->prepare("DELETE esc FROM exam_subgroup_coefficients esc
        JOIN exam_subgroups esg ON esc.subgroup_id = esg.id WHERE esg.exam_id = ?");
    $delCoef->bind_param("i", $exam_id);
    $delCoef->execute();
    $delCoef->close();

    $delSg = $conn->prepare("DELETE FROM exam_subgroups WHERE exam_id = ?");
    $delSg->bind_param("i", $exam_id);
    $delSg->execute();
    $delSg->close();

    $insSg   = $conn->prepare("INSERT INTO exam_subgroups (exam_id, name, sort_order) VALUES (?,?,?)");
    $insCoef = $conn->prepare("INSERT INTO exam_subgroup_coefficients (subgroup_id, lesson_id, coefficient) VALUES (?,?,?)");

    foreach ($subgroups as $idx => $sg) {
        $name  = trim($sg['name'] ?? '');
        $order = intval($sg['sort_order'] ?? $idx);
        if (!$name) continue;

        $insSg->bind_param("isi", $exam_id, $name, $order);
        $insSg->execute();
        $sg_id = $conn->insert_id;

        foreach ($sg['coefficients'] ?? [] as $coef) {
            $lesson_id = intval($coef['lesson_id'] ?? 0);
            $coeff     = floatval($coef['coefficient'] ?? 1);
            if (!$lesson_id) continue;
            $insCoef->bind_param("iid", $sg_id, $lesson_id, $coeff);
            $insCoef->execute();
        }
    }
    $insSg->close();
    $insCoef->close();

    $conn->commit();
    echo json_encode(['success'=>true, 'message'=>'زیرگروه‌ها و ضرایب ذخیره شدند']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => $e->getMessage()]);
}
