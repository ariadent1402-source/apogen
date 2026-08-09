<?php
/**
 * flashcard_grant_on_purchase.php
 * اعطای دسترسی به پکیج‌های فلش کارت پس از خرید محصول.
 * از جدول product_packages (چند-به-چند) استفاده می‌کند.
 * 
 * استفاده در verify_payment.php:
 *   require_once 'flashcard_grant_on_purchase.php';
 *   grantFlashcardPackages($conn, $user_id, $product_ids_array);
 */
function grantFlashcardPackages($conn, $user_id, $product_ids) {
    if (!$user_id || empty($product_ids)) return;

    $product_ids = array_values(array_unique(array_map('intval', $product_ids)));
    if (empty($product_ids)) return;

    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $types = str_repeat('i', count($product_ids));

    // روش 1: از جدول product_packages (جدید - چند پکیج به یک محصول)
    $sql = "SELECT DISTINCT pp.package_id
            FROM product_packages pp
            JOIN flashcard_packages fp ON pp.package_id = fp.id
            WHERE pp.product_id IN ($placeholders) AND fp.is_active = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $pkg_ids = [];
    while ($row = $result->fetch_assoc()) {
        $pkg_ids[] = intval($row['package_id']);
    }
    $stmt->close();

    // روش 2: از ستون flashcard_package_id (قدیمی - برای backward compatibility)
    $sql2 = "SELECT DISTINCT flashcard_package_id
             FROM products
             WHERE id IN ($placeholders)
               AND flashcard_package_id IS NOT NULL
               AND flashcard_package_id > 0";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param($types, ...$product_ids);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    while ($row = $result2->fetch_assoc()) {
        $pkg_ids[] = intval($row['flashcard_package_id']);
    }
    $stmt2->close();

    $pkg_ids = array_values(array_unique($pkg_ids));
    if (empty($pkg_ids)) return;

    $ins = $conn->prepare("INSERT IGNORE INTO user_package_purchases (user_id, package_id) VALUES (?, ?)");
    foreach ($pkg_ids as $pkg_id) {
        $ins->bind_param("ii", $user_id, $pkg_id);
        $ins->execute();
    }
    $ins->close();
}
