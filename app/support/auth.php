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
    require_once __DIR__ . '/schema.php';
    bloomcoEnsureAdminSchema(db());
    $stmt = db()->prepare('SELECT role, is_active FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($account && (int)$account['is_active'] === 1 && in_array($account['role'], ['admin', 'staff', 'florist'], true)) {
        $_SESSION['bloomco_user']['role'] = $account['role'];
        return;
    }
    unset($_SESSION['bloomco_user'], $_SESSION['bloomco_admin_csrf']);
    session_regenerate_id(true);
    http_response_code(403);
    exit('Administrator access is required.');
}

/** True when the signed-in administrator holds the permission. Super Admins hold every permission. */
function bloomcoHasPermission(string $permission): bool
{
    $user = $_SESSION['bloomco_user'] ?? [];
    if (($user['role'] ?? '') === 'admin') return true;
    $stmt = db()->prepare('SELECT is_enabled FROM role_permissions WHERE role = ? AND permission_key = ?');
    $stmt->execute([(string)($user['role'] ?? ''), $permission]);
    return (int)$stmt->fetchColumn() === 1;
}

function requireBloomcoPermission(string $permission): void
{
    if (!bloomcoHasPermission($permission)) {
        bloomcoDenyAccess();
    }
}

/** Sends someone without access back to the dashboard with a message instead of a bare error page. */
function bloomcoDenyAccess(string $message = 'Your account does not have permission to open that page.'): void
{
    $_SESSION['bloomco_admin_notice'] = $message;
    header('Location: admin.php#overview', true, 303);
    exit;
}

/** What the signed-in staff member may see and do, used by the sidebar and every admin page. */
function bloomcoAdminAccess(): array
{
    static $access = null;
    if ($access !== null) return $access;
    $manage = bloomcoHasPermission('manage_orders');
    return $access = [
        'super_admin' => (($_SESSION['bloomco_user']['role'] ?? '') === 'admin'),
        'reports' => bloomcoHasPermission('dashboard_reports'),
        'products' => bloomcoHasPermission('products_categories'),
        'manage_orders' => $manage,
        'view_orders' => $manage || bloomcoHasPermission('view_orders'),
        'content' => bloomcoHasPermission('content_promotions'),
        'reviews_messages' => bloomcoHasPermission('reviews_messages'),
        'audit' => bloomcoHasPermission('audit_logs'),
        'roles' => (($_SESSION['bloomco_user']['role'] ?? '') === 'admin'),
    ];
}
