<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$userId = (int)($_SESSION['bloomco_user']['id'] ?? 0);
if ($userId < 1) {
    header('Location: login.php', true, 303);
    exit;
}

$token = $_POST['csrf'] ?? null;
$displayName = is_string($_POST['display_name'] ?? null) ? trim($_POST['display_name']) : '';
$comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);

$notice = 'Check your review details and try again.';
if (!is_string($token) || !hash_equals($_SESSION['bloomco_review_csrf'] ?? '', $token) || $token === '') {
    $notice = 'Your form expired. Try again.';
} elseif ($displayName !== '' && mb_strlen($displayName) <= 150 && $comment !== '' && mb_strlen($comment) <= 1200 && $rating !== false) {
    try {
        db()->prepare('INSERT INTO customer_reviews (user_id, display_name, rating, comment)
            VALUES (?, ?, ?, ?) ON CONFLICT (user_id) DO UPDATE SET display_name = EXCLUDED.display_name,
            rating = EXCLUDED.rating, comment = EXCLUDED.comment, is_approved = FALSE, created_at = CURRENT_TIMESTAMP')
            ->execute([$userId, $displayName, $rating, $comment]);
        $notice = 'Thank you. Your review will appear once the shop approves it.';
    } catch (PDOException $exception) {
        error_log('BloomCo review save failed: ' . $exception->getCode());
        $notice = 'Your review could not be saved. Try again shortly.';
    }
}

$_SESSION['bloomco_review_notice'] = $notice;
header('Location: index.php#reviews', true, 303);
