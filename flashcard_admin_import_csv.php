<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data     = json_decode(file_get_contents('php://input'), true);
$csv_data = $data['csv_data'] ?? '';
$topic_id = intval($data['topic_id'] ?? 0);

if (empty($csv_data) || !$topic_id) {
    echo json_encode(['error' => 'داده و شناسه مبحث الزامی است']);
    exit;
}

$lines   = explode("\n", $csv_data);
$success = 0;
$failed  = 0;
$errors  = [];

foreach ($lines as $lineNum => $line) {
    $line = trim($line);
    if (empty($line)) continue;

    // جداکننده اول علامت سوال (?)، سپس Tab، سپس کاما
    if (substr_count($line, '?') >= 1) {
        // آخرین علامت سوال جداکننده است
        // (سوال ممکن است خودش علامت سوال داشته باشد، پس آخرین ? را جدا می‌کنیم)
        $lastQ = strrpos($line, '?');
        $question = trim(substr($line, 0, $lastQ + 1)); // سوال شامل علامت سوال
        $rest     = trim(substr($line, $lastQ + 1));
        // اگر بعد از ? کاما یا فاصله بود، آن را هم حذف کن
        $rest = ltrim($rest, " \t,|");
        $parts = [$question, $rest];
    } elseif (strpos($line, "\t") !== false) {
        $parts = explode("\t", $line, 3);
    } else {
        $parts = explode(",", $line, 3);
    }

    if (count($parts) >= 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
        $question   = trim($parts[0]);
        $answer     = trim($parts[1]);
        $title      = isset($parts[2]) ? trim($parts[2]) : '';
        $difficulty = 'medium';

        $stmt = $conn->prepare("INSERT INTO flashcards (topic_id, title, question, answer, difficulty, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("issss", $topic_id, $title, $question, $answer, $difficulty);
        if ($stmt->execute()) {
            $success++;
        } else {
            $failed++;
            $errors[] = "خطا در خط " . ($lineNum + 1) . ": " . $stmt->error;
        }
        $stmt->close();
    } else {
        $failed++;
        $errors[] = "خط " . ($lineNum + 1) . " قابل پردازش نیست: " . mb_substr($line, 0, 40);
    }
}

echo json_encode([
    'success' => true,
    'message' => "{$success} کارت با موفقیت وارد شد، {$failed} کارت ناموفق",
    'errors'  => $errors
]);
