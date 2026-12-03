<?php
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
if (!isset($_SESSION['bloomco_user'])) {
    header('Location: index.php', true, 303);
    exit;
}

$_SESSION['bloomco_logout_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['logout_token'] ?? null;
    if (is_string($token) && hash_equals($_SESSION['bloomco_logout_token'], $token)) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: index.php', true, 303);
        exit;
    }
    http_response_code(403);
}

require BLOOMCO_APP . '/views/auth/logout.php';
