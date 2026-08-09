<?php
require_once 'config.php';
require_once 'exam_auth_helper.php';
header('Content-Type: application/json; charset=utf-8');

$userId   = getExamUserId($conn);
$lessonId = intval($_GET['id'] ?? 0);
if (!$lessonId) { echo json_encode(['error' => 'id required']); exit; }

$stmt = $conn->prepare("
    SELECT l.*,
           ff.name AS field_name, fs.name AS subject_name,
           fc.name AS chapter_name, ft.name AS topic_name
    FROM lessons l
    LEFT JOIN flashcard_fields   ff ON ff.id = l.field_id
    LEFT JOIN flashcard_subjects fs ON fs.id = l.subject_id
    LEFT JOIN flashcard_chapters fc ON fc.id = l.chapter_id
    LEFT JOIN flashcard_topics   ft ON ft.id = l.topic_id
    WHERE l.id = ? AND l.status = 'published'
");
$stmt->bind_param('i', $lessonId);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$lesson) {
    echo json_encode(['error' => 'درسنامه یافت نشد', 'access' => false]);
    exit;
}

// ===== بررسی دسترسی =====
$hasAccess = false;
if ($lesson['access_type'] === 'free') {
    $hasAccess = true;
} elseif ($lesson['access_type'] === 'all_users' && $userId) {
    $hasAccess = true;
} elseif ($lesson['access_type'] === 'product' && $userId) {
    $ac = $conn->prepare("
        SELECT 1 FROM lesson_access_rules lar
        JOIN user_purchases up ON up.product_id = lar.product_id
        WHERE lar.lesson_id = ? AND up.user_id = ?
        LIMIT 1
    ");
    $ac->bind_param('ii', $lessonId, $userId);
    $ac->execute();
    $hasAccess = $ac->get_result()->num_rows > 0;
    $ac->close();
}

if (!$hasAccess) {
    echo json_encode([
        'error'  => 'دسترسی ندارید',
        'access' => false,
        'title'  => $lesson['title'],
        'brief'  => $lesson['brief']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== افزایش بازدید =====
$conn->query("UPDATE lessons SET views = views + 1 WHERE id = $lessonId");

// ===== decode JSON fields =====
foreach (['summary', 'faqs', 'practices'] as $f) {
    $lesson[$f] = json_decode($lesson[$f] ?? '[]', true) ?: [];
}
$lesson['attachments'] = json_decode($lesson['attachments'] ?? '[]', true) ?: [];

// ===== بررسی دسترسی فلش‌کارت =====
$lesson['has_fc_access'] = false;
if ($lesson['flashcard_package_id'] && $userId) {
    $fc = $conn->prepare("
        SELECT 1 FROM product_packages pp
        JOIN user_purchases up ON up.product_id = pp.product_id
        WHERE pp.package_id = ? AND up.user_id = ?
        LIMIT 1
    ");
    $fc->bind_param('ii', $lesson['flashcard_package_id'], $userId);
    $fc->execute();
    $lesson['has_fc_access'] = $fc->get_result()->num_rows > 0;
    $fc->close();
}

// ===== فلش‌کارت‌های مبحث =====
$lesson['flashcards'] = [];
$lesson['fc_count']   = 0;
if (!empty($lesson['topic_id'])) {
    if ($lesson['has_fc_access']) {
        $fcq = $conn->prepare("
            SELECT id, question, answer, difficulty
            FROM flashcards
            WHERE topic_id = ? AND is_active = 1
            ORDER BY RAND() LIMIT 10
        ");
        if ($fcq) {
            $fcq->bind_param('i', $lesson['topic_id']);
            $fcq->execute();
            $lesson['flashcards'] = $fcq->get_result()->fetch_all(MYSQLI_ASSOC);
            $fcq->close();
        }
    }
    $fcc = $conn->prepare("SELECT COUNT(*) AS c FROM flashcards WHERE topic_id = ? AND is_active = 1");
    if ($fcc) {
        $fcc->bind_param('i', $lesson['topic_id']);
        $fcc->execute();
        $lesson['fc_count'] = intval($fcc->get_result()->fetch_assoc()['c'] ?? 0);
        $fcc->close();
    }
}

// ===== تست‌های بانک سوال =====
$lesson['quiz_questions'] = [];
$lesson['quiz_count']     = 0;
if (!empty($lesson['topic_id'])) {
    // بررسی وجود ستون topic_id در question_bank
    $colCheck = $conn->query("SHOW COLUMNS FROM question_bank LIKE 'topic_id'");
    if ($colCheck && $colCheck->num_rows > 0) {
        $qq = $conn->prepare("
            SELECT id, question_text, option_1, option_2, option_3, option_4, correct_answer, explanation
            FROM question_bank
            WHERE topic_id = ?
            ORDER BY RAND() LIMIT 3
        ");
        if ($qq) {
            $qq->bind_param('i', $lesson['topic_id']);
            $qq->execute();
            $lesson['quiz_questions'] = $qq->get_result()->fetch_all(MYSQLI_ASSOC);
            $qq->close();
        }
        $qc = $conn->prepare("SELECT COUNT(*) AS c FROM question_bank WHERE topic_id = ?");
        if ($qc) {
            $qc->bind_param('i', $lesson['topic_id']);
            $qc->execute();
            $lesson['quiz_count'] = intval($qc->get_result()->fetch_assoc()['c'] ?? 0);
            $qc->close();
        }
    }
}

// ===== نظرات تاییدشده =====
$cm = $conn->prepare("
    SELECT lc.id, lc.message, lc.admin_reply, lc.created_at,
           u.full_name AS user_name
    FROM lesson_comments lc
    JOIN users u ON u.id = lc.user_id
    WHERE lc.lesson_id = ? AND lc.status = 'approved'
    ORDER BY lc.created_at DESC
    LIMIT 20
");
$cm->bind_param('i', $lessonId);
$cm->execute();
$lesson['comments'] = $cm->get_result()->fetch_all(MYSQLI_ASSOC);
$cm->close();

// ===== درس بعدی =====
$lesson['next_lesson'] = null;
if ($lesson['chapter_id']) {
    $ns = $conn->prepare("
        SELECT id, title, brief FROM lessons
        WHERE chapter_id = ? AND id > ? AND status = 'published'
        ORDER BY sort_order ASC, id ASC
        LIMIT 1
    ");
    $ns->bind_param('ii', $lesson['chapter_id'], $lessonId);
    $ns->execute();
    $lesson['next_lesson'] = $ns->get_result()->fetch_assoc();
    $ns->close();
}

// ===== ثبت پیشرفت اولیه =====
if ($userId) {
    $ip = $conn->prepare("
        INSERT INTO lesson_progress (user_id, lesson_id, status, last_read)
        VALUES (?, ?, 'in_progress', NOW())
        ON DUPLICATE KEY UPDATE
            last_read = NOW(),
            status = IF(status = 'not_started', 'in_progress', status)
    ");
    $ip->bind_param('ii', $userId, $lessonId);
    $ip->execute();
    $ip->close();
}

echo json_encode($lesson, JSON_UNESCAPED_UNICODE);
