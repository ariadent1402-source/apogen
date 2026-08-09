<?php
require_once 'config.php';

$user_id = $_GET['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['error' => 'user_id required']);
    exit;
}

$stmt = $conn->prepare("SELECT full_name, national_code, university, entry_year, field_of_study, profile_completed FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['error' => 'User not found']);
    exit;
}
$user = $result->fetch_assoc();

$nameParts = explode(' ', $user['full_name'] ?? '');
$firstName = $nameParts[0] ?? '';
$lastName = $nameParts[1] ?? '';

$profile = [
    'firstName' => $firstName,
    'lastName' => $lastName,
    'nationalCode' => $user['national_code'] ?? '',
    'university' => $user['university'] ?? '',
    'entryYear' => $user['entry_year'] ?? '',
    'fieldOfStudy' => $user['field_of_study'] ?? '',
    'profileCompleted' => (bool)$user['profile_completed']
];

echo json_encode(['success' => true, 'profile' => $profile]);
?>