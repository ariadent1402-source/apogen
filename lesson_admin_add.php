<?php
require_once 'config.php';
require_once 'admin_auth.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
if (empty($data['title'])) { echo json_encode(['error' => 'title required']); exit; }

$slug = trim($data['slug'] ?? '');
if (!$slug) $slug = 'lesson-' . time();

// بررسی تکراری نبودن slug
$sc = $conn->prepare("SELECT id FROM lessons WHERE slug = ?");
$sc->bind_param('s', $slug);
$sc->execute();
if ($sc->get_result()->num_rows > 0) $slug = $slug . '-' . time();
$sc->close();

$summary     = json_encode($data['summary']    ?? [], JSON_UNESCAPED_UNICODE);
$faqs        = json_encode($data['faqs']        ?? [], JSON_UNESCAPED_UNICODE);
$practices   = json_encode($data['practices']   ?? [], JSON_UNESCAPED_UNICODE);
$attachments = json_encode($data['attachments'] ?? [], JSON_UNESCAPED_UNICODE);

$title     = $data['title'];
$field_id  = $data['field_id']   ? intval($data['field_id'])   : null;
$subj_id   = $data['subject_id'] ? intval($data['subject_id']) : null;
$chap_id   = $data['chapter_id'] ? intval($data['chapter_id']) : null;
$topic_id  = $data['topic_id']   ? intval($data['topic_id'])   : null;
$brief     = $data['brief']      ?? '';
$content   = $data['content']    ?? '';
$thumb     = $data['thumbnail']  ?? '';
$video     = $data['video_url']  ?? '';
$audio     = $data['audio_url']  ?? '';
$pdf       = $data['pdf_url']    ?? '';
$refs      = $data['references'] ?? '';
$author    = $data['author']     ?? '';
$rt        = intval($data['read_time']    ?? 10);
$sort      = intval($data['sort_order']   ?? 0);
$imp       = intval($data['is_important'] ?? 0);
$tags      = $data['tags']       ?? '';
$fc_pkg    = $data['flashcard_package_id'] ? intval($data['flashcard_package_id']) : null;
$pub       = !empty($data['published_at']) ? $data['published_at'] : null;
$seo_t     = $data['seo_title']        ?? '';
$seo_d     = $data['seo_description']  ?? '';
$seo_k     = $data['seo_keywords']     ?? '';
$has_video = $video ? 1 : 0;
$has_pdf   = $pdf   ? 1 : 0;
$has_audio = $audio ? 1 : 0;

// ===== validate ENUM — مقادیر خالی را به default تبدیل کن =====
$validDiff   = ['easy', 'medium', 'hard'];
$validStatus = ['draft', 'review', 'published'];
$validAcc    = ['product', 'all_users', 'free'];
$diff     = in_array($data['difficulty']   ?? '', $validDiff)   ? $data['difficulty']   : 'medium';
$status   = in_array($data['status']       ?? '', $validStatus) ? $data['status']       : 'draft';
$acc_type = in_array($data['access_type']  ?? '', $validAcc)    ? $data['access_type']  : 'product';

$stmt = $conn->prepare("
    INSERT INTO lessons
        (title, slug, field_id, subject_id, chapter_id, topic_id,
         brief, content, summary, faqs, practices,
         thumbnail, video_url, audio_url, pdf_url, attachments, references_text,
         author, read_time, difficulty, sort_order, is_important, tags,
         flashcard_package_id, has_video, has_pdf, has_audio,
         status, access_type, published_at,
         seo_title, seo_description, seo_keywords)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");
// ss iiii sssss ssssss s isii s iiii sss sss = 33
$stmt->bind_param(
    'ssiiiissssssssssssisiisiiiissssss',
    $title, $slug, $field_id, $subj_id, $chap_id, $topic_id,
    $brief, $content, $summary, $faqs, $practices,
    $thumb, $video, $audio, $pdf, $attachments, $refs,
    $author, $rt, $diff, $sort, $imp, $tags,
    $fc_pkg, $has_video, $has_pdf, $has_audio,
    $status, $acc_type, $pub,
    $seo_t, $seo_d, $seo_k
);

if ($stmt->execute()) {
    $newId = $conn->insert_id;
    saveAccessRules($conn, $newId, $data['access_rules'] ?? []);
    echo json_encode(['success' => true, 'id' => $newId, 'message' => 'درسنامه اضافه شد'], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['error' => $conn->error], JSON_UNESCAPED_UNICODE);
}
$stmt->close();

function saveAccessRules($conn, $lessonId, $rules) {
    $conn->query("DELETE FROM lesson_access_rules WHERE lesson_id = $lessonId");
    if (!$rules) return;
    $ins = $conn->prepare("INSERT IGNORE INTO lesson_access_rules(lesson_id, product_id) VALUES(?, ?)");
    foreach ($rules as $r) {
        $pid = intval($r['product_id'] ?? 0);
        if ($pid) { $ins->bind_param('ii', $lessonId, $pid); $ins->execute(); }
    }
    $ins->close();
}
