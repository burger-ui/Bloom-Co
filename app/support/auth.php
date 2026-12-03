<?php
declare(strict_types=1);

function startBloomcoSession(): void
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    session_start([
        'use_only_cookies' => 1,
        'use_strict_mode' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => (bool) ini_get('session.cookie_secure') || ($https !== '' && $https !== 'off'),
    ]);
}

function requireBloomcoAdmin(): void
{
    $user = $_SESSION['bloomco_user'] ?? null;
    if ($user === null) {
        header('Location: login.php?admin=1');
        exit;
    }
    if (($user['role'] ?? '') === 'admin') {
        $role = db()->prepare('SELECT role FROM users WHERE id = ?');
        $role->execute([$user['id']]);
        if ($role->fetchColumn() === 'admin') {
            return;
        }
        unset($_SESSION['bloomco_user'], $_SESSION['bloomco_admin_csrf']);
        session_regenerate_id(true);
    }
    http_response_code(403);
    exit('Administrator access is required.');
}
