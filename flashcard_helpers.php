<?php
/**
 * flashcard_helpers.php
 * توابع مشترک بخش فلش‌کارت - این فایل را در همان پوشه api/ آپلود کنید.
 * جایگزین/اضافه به کنار config.php (چیزی از config.php را تغییر نمی‌دهد).
 */

/**
 * آیا کاربر اجازه دسترسی به این فلش‌کارت خاص را دارد؟
 * شرط: فلش‌کارت باید متعلق به حداقل یک پکیجی باشد که کاربر خریده است.
 * (اگر فلش‌کارتی اصلاً به هیچ پکیجی متصل نباشد، دسترسی رد می‌شود تا محتوای رایگان ناخواسته لو نرود)
 */
function userOwnsFlashcard($conn, $user_id, $flashcard_id) {
    if (!$user_id || !$flashcard_id) return false;

    $stmt = $conn->prepare("
        SELECT 1
        FROM package_flashcards pf
        JOIN user_package_purchases up ON up.package_id = pf.package_id
        WHERE pf.flashcard_id = ? AND up.user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $flashcard_id, $user_id);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

/**
 * آیا کاربر پکیج مشخص‌شده را خریده است؟
 */
function userOwnsPackage($conn, $user_id, $package_id) {
    if (!$user_id || !$package_id) return false;

    $stmt = $conn->prepare("SELECT 1 FROM user_package_purchases WHERE user_id = ? AND package_id = ? LIMIT 1");
    $stmt->bind_param("ii", $user_id, $package_id);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

/**
 * آیا کاربر به مبحث (topic_id) مشخص‌شده دسترسی دارد؟
 * (یعنی این مبحث از طریق حداقل یکی از فلش‌کارت‌هایش در یک پکیج خریداری‌شده قرار دارد)
 */
function userOwnsTopic($conn, $user_id, $topic_id) {
    if (!$user_id || !$topic_id) return false;

    $stmt = $conn->prepare("
        SELECT 1
        FROM flashcards f
        JOIN package_flashcards pf ON pf.flashcard_id = f.id
        JOIN user_package_purchases up ON up.package_id = pf.package_id
        WHERE f.topic_id = ? AND up.user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $topic_id, $user_id);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

function jsonError($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit;
}
