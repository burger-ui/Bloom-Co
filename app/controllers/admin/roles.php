<?php
declare(strict_types=1);
startBloomcoSession();
requireBloomcoAdmin();
if (($_SESSION['bloomco_user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Only a Super Admin can manage accounts and role permissions.');
}
// Only a signed-in Super Admin reaches this point, so show what failed instead of a blank HTTP 500.
set_exception_handler(static function (Throwable $failure): void {
    error_log('BloomCo roles page failed: ' . $failure);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "Admin & User Roles could not load.\n\n", get_class($failure), ': ', $failure->getMessage(), "\n", basename($failure->getFile()), ' line ', $failure->getLine(), "\n";
});
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/admin.php';
require_once BLOOMCO_APP . '/views/admin/sidebar.php';

$pdo = db();

/**
 * Older databases may not have the roles migration applied yet (users.is_active, the florist role,
 * role_permissions). Bring them up to date so this page opens instead of failing with HTTP 500.
 */
function rolesEnsureSchema(PDO $pdo): void
{
    $has = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $has->execute(['users', 'is_active']);
    if ((int)$has->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1');
    }
    $type = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'")->fetchColumn();
    if (is_string($type) && str_starts_with(strtolower($type), 'enum(') && (!str_contains($type, "'staff'") || !str_contains($type, "'florist'"))) {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('customer','admin','staff','florist') NOT NULL DEFAULT 'customer'");
    }
    // A role_permissions table with different columns (made by hand or by an older version) is kept as a backup and replaced.
    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'role_permissions'")->fetchAll(PDO::FETCH_COLUMN);
    if ($columns !== [] && array_diff(['role', 'permission_key', 'is_enabled'], array_map('strtolower', $columns)) !== []) {
        $pdo->exec('RENAME TABLE role_permissions TO role_permissions_backup_' . date('YmdHis'));
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS role_permissions (
        role ENUM('admin','staff','florist') NOT NULL,
        permission_key VARCHAR(60) NOT NULL,
        is_enabled TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (role, permission_key)
    ) ENGINE=InnoDB");
    if ((int)$pdo->query('SELECT COUNT(*) FROM role_permissions')->fetchColumn() < 24) {
        $keys = ['dashboard_reports', 'products_categories', 'manage_orders', 'view_orders', 'customers', 'content_promotions', 'admin_roles', 'audit_logs'];
        $seed = $pdo->prepare('INSERT IGNORE INTO role_permissions (role, permission_key, is_enabled) VALUES (?, ?, ?)');
        foreach (['admin', 'staff', 'florist'] as $role) {
            foreach ($keys as $key) {
                $seed->execute([$role, $key, $role === 'admin' || ($role === 'florist' && $key === 'view_orders') ? 1 : 0]);
            }
        }
    }
}

try {
    rolesEnsureSchema($pdo);
} catch (Throwable $exception) {
    error_log('BloomCo roles schema check failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Admin & User Roles needs a database update. In phpMyAdmin, run database/migrations/bloomco_roles_upgrade.sql on bloomco_store, then reload this page.');
}
$_SESSION['bloomco_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['bloomco_admin_csrf'];
$notice = $_SESSION['bloomco_admin_notice'] ?? '';
unset($_SESSION['bloomco_admin_notice']);
$error = '';
$roles = ['admin' => 'Super Admin', 'staff' => 'Staff', 'florist' => 'Florist'];
$permissions = [
    'dashboard_reports' => ['Dashboard & Reports', 'View sales overview, performance KPIs, and charts.'],
    'products_categories' => ['Products & Categories', 'Add, edit, archive products and manage categories.'],
    'manage_orders' => ['Manage & Process Orders', 'Confirm payments, update status, cancel, and process refunds.'],
    'view_orders' => ['View Orders Only', 'Read-only order view with no status changes or refunds.'],
    'customers' => ['Customers Management', 'View customer profiles, order history, and account status.'],
    'content_promotions' => ['Content & Promotions', 'Edit banners, promo codes, delivery fees, and pages.'],
    'admin_roles' => ['Admin & User Roles', 'Manage admin accounts, roles, and access permissions.'],
    'audit_logs' => ['Audit Logs', 'View system audit trails and user activities.'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
            throw new InvalidArgumentException('The form expired. Please reload and try again.');
        }
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_account') {
            $id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
            $name = trim((string)($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $role = (string)($_POST['role'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($id === false || $id < 0 || $name === '' || mb_strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || !isset($roles[$role])) throw new InvalidArgumentException('Complete all required fields using a valid role and email.');
            if ($id === 0) {
                if (strlen($password) < 8 || strlen($password) > 72) throw new InvalidArgumentException('New accounts need a password of at least 8 characters.');
                $q = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role,is_active) VALUES (?,?,?,?,?)');
                $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$active]);
                adminWriteAudit($pdo, 'Account', 'Admin Account Created', $name . ' <' . $email . '>', null, $roles[$role] . ', ' . ($active ? 'Active' : 'Inactive'));
                $_SESSION['bloomco_admin_notice'] = 'Admin account created.';
            } else {
                if ($id === (int)$_SESSION['bloomco_user']['id'] && ($role !== 'admin' || !$active)) throw new InvalidArgumentException('You cannot deactivate or change your own Super Admin role.');
                $beforeStmt = $pdo->prepare('SELECT full_name,email,role,is_active FROM users WHERE id=? AND role <> "customer"');
                $beforeStmt->execute([$id]);
                $before = $beforeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($password !== '') {
                    if (strlen($password) < 8 || strlen($password) > 72) throw new InvalidArgumentException('Password must be at least 8 characters.');
                    $q = $pdo->prepare('UPDATE users SET full_name=?,email=?,role=?,is_active=?,password_hash=? WHERE id=? AND role <> "customer"');
                    $q->execute([$name,$email,$role,$active,password_hash($password,PASSWORD_DEFAULT),$id]);
                } else {
                    $q = $pdo->prepare('UPDATE users SET full_name=?,email=?,role=?,is_active=? WHERE id=? AND role <> "customer"');
                    $q->execute([$name,$email,$role,$active,$id]);
                }
                if ($before) {
                    $describe = static fn(string $n, string $m, string $r, int $a): string => $n . ' <' . $m . '>, ' . ($roles[$r] ?? $r) . ', ' . ($a ? 'Active' : 'Inactive');
                    $oldText = $describe((string)$before['full_name'], (string)$before['email'], (string)$before['role'], (int)$before['is_active']);
                    $newText = $describe($name, $email, $role, $active);
                    if ($password !== '') $newText .= ', password changed';
                    if ($oldText !== $newText) {
                        adminWriteAudit($pdo, 'Account', 'Admin Account Updated', $name . ' <' . $email . '>', $oldText, $newText);
                    }
                }
                $_SESSION['bloomco_admin_notice'] = 'Admin account updated.';
            }
        } elseif ($action === 'delete_account') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1 || $id === (int)$_SESSION['bloomco_user']['id']) throw new InvalidArgumentException('You cannot delete your own account.');
            $q = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role="admin" AND is_active=1');
            $q->execute();
            $current = $pdo->prepare('SELECT role,is_active FROM users WHERE id=?');
            $current->execute([$id]); $target = $current->fetch(PDO::FETCH_ASSOC);
            if ($target && $target['role'] === 'admin' && (int)$target['is_active'] === 1 && (int)$q->fetchColumn() <= 1) {
                throw new InvalidArgumentException('At least one active Super Admin account must remain.');
            }
            $nameStmt = $pdo->prepare('SELECT full_name,email,role FROM users WHERE id=? AND role <> "customer"');
            $nameStmt->execute([$id]);
            $removed = $nameStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            $pdo->prepare('DELETE FROM users WHERE id=? AND role <> "customer"')->execute([$id]);
            if ($removed) {
                adminWriteAudit($pdo, 'Account', 'Admin Account Deleted', $removed['full_name'] . ' <' . $removed['email'] . '>', ($roles[$removed['role']] ?? $removed['role']), null);
            }
            $_SESSION['bloomco_admin_notice'] = 'Admin account deleted.';
        } elseif ($action === 'save_permissions') {
            $oldPermissions = [];
            foreach ($pdo->query('SELECT role,permission_key,is_enabled FROM role_permissions')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $oldPermissions[$row['role']][$row['permission_key']] = (int)$row['is_enabled'];
            }
            $pdo->beginTransaction();
            $q = $pdo->prepare('INSERT INTO role_permissions(role,permission_key,is_enabled) VALUES(?,?,?)
                ON DUPLICATE KEY UPDATE is_enabled=VALUES(is_enabled)');
            foreach (['staff','florist'] as $role) foreach ($permissions as $key => $_) {
                $q->execute([$role,$key,isset($_POST['permissions'][$role][$key]) ? 1 : 0]);
            }
            $pdo->commit();
            foreach (['staff','florist'] as $role) {
                $enabledBefore = $enabledAfter = [];
                foreach ($permissions as $key => $meta) {
                    if (!empty($oldPermissions[$role][$key])) $enabledBefore[] = $meta[0];
                    if (isset($_POST['permissions'][$role][$key])) $enabledAfter[] = $meta[0];
                }
                if ($enabledBefore !== $enabledAfter) {
                    adminWriteAudit($pdo, 'Permissions', 'Role Permissions Updated', $roles[$role],
                        $enabledBefore === [] ? 'No permissions' : implode(', ', $enabledBefore),
                        $enabledAfter === [] ? 'No permissions' : implode(', ', $enabledAfter));
                }
            }
            $_SESSION['bloomco_admin_notice'] = 'Role permissions saved.';
        } else throw new InvalidArgumentException('Unknown action.');
        header('Location: admin_roles.php', true, 303); exit;
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
      catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = ($e->errorInfo[1] ?? 0) === 1062 ? 'That email address is already in use.' : 'The database could not save your changes.';
        error_log('BloomCo role management error: '.$e->getCode());
      }
}
$accounts = $pdo->query("SELECT id,full_name,email,role,is_active,created_at FROM users WHERE role <> 'customer' ORDER BY role='admin' DESC, full_name")->fetchAll(PDO::FETCH_ASSOC);
$permissionRows = $pdo->query('SELECT role,permission_key,is_enabled FROM role_permissions')->fetchAll(PDO::FETCH_ASSOC);
$permissionState = [];
foreach ($permissionRows as $row) $permissionState[$row['role']][$row['permission_key']] = (int)$row['is_enabled'];
require BLOOMCO_APP . '/views/admin/roles.php';
