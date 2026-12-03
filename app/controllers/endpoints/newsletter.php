<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$email = $_POST['email'] ?? null;
$email = is_string($email) ? trim($email) : '';
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['message' => 'Enter a valid email address.']);
    exit;
}

try {
    db()->prepare('INSERT INTO newsletter_subscribers (email) VALUES (?) ON DUPLICATE KEY UPDATE id = id')
        ->execute([$email]);
    echo json_encode(['message' => 'Subscribed to BloomCo updates!']);
} catch (PDOException $exception) {
    error_log('BloomCo newsletter database error: ' . $exception->getCode());
    http_response_code(503);
    echo json_encode(['message' => 'Subscriptions are temporarily unavailable. Try again shortly.']);
}
