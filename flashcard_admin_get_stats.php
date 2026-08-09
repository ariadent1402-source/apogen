<?php
require_once 'admin_auth.php';
checkAdminAuth();

// سخت‌ترین کارت‌ها (بیشترین خطا)
$hardest = $conn->query("SELECT f.id, f.question, f.answer, COUNT(p.id) as wrong_count 
    FROM flashcards f 
    JOIN flashcard_progress p ON f.id = p.flashcard_id 
    WHERE p.wrong_count > 0 
    GROUP BY f.id 
    ORDER BY wrong_count DESC 
    LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// پرفروش‌ترین پکیج
$bestPackage = $conn->query("SELECT p.title, COUNT(up.id) as sales 
    FROM flashcard_packages p 
    JOIN user_package_purchases up ON p.id = up.package_id 
    GROUP BY p.id 
    ORDER BY sales DESC 
    LIMIT 1")->fetch_assoc();

// میانگین پاسخ صحیح
$avgCorrect = $conn->query("SELECT AVG(correct_count / (correct_count + wrong_count)) * 100 as avg_correct 
    FROM flashcard_progress 
    WHERE correct_count + wrong_count > 0")->fetch_assoc();

echo json_encode([
    'hardest_cards' => $hardest,
    'best_package' => $bestPackage['title'] ?? '-',
    'avg_correct' => round($avgCorrect['avg_correct'] ?? 0, 1) . '%'
]);
?>