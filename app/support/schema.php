<?php
declare(strict_types=1);

/**
 * Brings a PostgreSQL database up to date with the admin features (roles, audit logs,
 * content & promotions) by running database/postgresql/admin_upgrade.sql when something is missing.
 */
function bloomcoEnsureAdminSchema(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $missing = $pdo->query("SELECT
        to_regclass('public.role_permissions') IS NULL
        OR to_regclass('public.admin_audit_logs') IS NULL
        OR to_regclass('public.site_content') IS NULL
        OR to_regclass('public.card_templates') IS NULL
        OR NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'is_active')
        OR NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'promo_codes' AND column_name = 'expires_on')
                OR NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'orders' AND column_name = 'internal_notes')
        OR NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'users_role_check' AND pg_get_constraintdef(oid) LIKE '%florist%')")->fetchColumn();
    if (!$missing) {
        $missing = (bool)$pdo->query("SELECT NOT EXISTS (SELECT 1 FROM public.role_permissions WHERE permission_key = 'reviews_messages')
            OR EXISTS (SELECT 1 FROM public.role_permissions WHERE permission_key = 'customers')")->fetchColumn();
    }
    if (!$missing) return;
    $sql = file_get_contents(dirname(__DIR__, 2) . '/database/postgresql/admin_upgrade.sql');
    if ($sql === false) {
        throw new RuntimeException('database/postgresql/admin_upgrade.sql is missing.');
    }
    $pdo->exec($sql);
}
