<?php
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
$loggedInUser = $_SESSION['bloomco_user'] ?? null;
$reviews = db()->query('SELECT display_name, rating, comment FROM customer_reviews WHERE is_approved = 1
    ORDER BY created_at DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);
$reviewNotice = $_SESSION['bloomco_review_notice'] ?? '';
unset($_SESSION['bloomco_review_notice']);
if (!empty($loggedInUser['id'])) {
    $_SESSION['bloomco_review_csrf'] ??= bin2hex(random_bytes(32));
}

require BLOOMCO_APP . '/views/storefront/index.php';
