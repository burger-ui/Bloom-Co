<?php
declare(strict_types=1);

function resumeBloomcoSession(): void
{
    if (isset($_COOKIE[session_name()])) {
        startBloomcoSession();
    } else {
        header('Cache-Control: private, no-cache');
    }
}

function startBloomcoSession(): void
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if (bloomcoConfig('BLOOMCO_SESSION_STORE') === 'pgsql') {
        require_once BLOOMCO_APP . '/support/postgres_sessions.php';
        session_set_save_handler(new BloomcoPostgresSessions(), true);
    }
    session_start([
        'use_only_cookies' => 1,
        'use_strict_mode' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => (bool) ini_get('session.cookie_secure') || ($https !== '' && $https !== 'off')
            || str_starts_with(bloomcoBaseUrl(), 'https://'),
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
