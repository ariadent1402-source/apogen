<?php
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;
$profile = $data['profile'] ?? [];

if (!$user_id || empty($profile)) {
    echo json_encode(['error' => 'Invalid data']);
    exit;
}

$firstName = trim($profile['firstName'] ?? '');
$lastName = trim($profile['lastName'] ?? '');
$nationalCode = trim($profile['nationalCode'] ?? '');
$university = $profile['university'] ?? '';
$entryYear = $profile['entryYear'] ?? 0;
$fieldOfStudy = $profile['fieldOfStudy'] ?? '';

if (empty($firstName) || empty($lastName) || empty($nationalCode) || empty($university) || empty($entryYear) || empty($fieldOfStudy)) {
    echo json_encode(['error' => 'تمامی فیلدها اجباری هستند']);
    exit;
}

$fullName = $firstName . ' ' . $lastName;
$stmt = $conn->prepare("UPDATE users SET full_name = ?, national_code = ?, university = ?, entry_year = ?, field_of_study = ?, profile_completed = 1 WHERE id = ?");
$stmt->bind_param("sssssi", $fullName, $nationalCode, $university, $entryYear, $fieldOfStudy, $user_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'profile_completed' => true]);
} else {
    echo json_encode(['error' => 'خطا در ذخیره اطلاعات']);
}
$stmt->close();
?>