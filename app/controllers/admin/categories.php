<?php
startBloomcoSession();
requireBloomcoAdmin();
requireBloomcoPermission('products_categories');

require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/mailer.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/models/catalog.php';
require_once BLOOMCO_APP . '/services/admin.php';
require_once BLOOMCO_APP . '/views/admin/sidebar.php';

$_SESSION['bloomco_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['bloomco_admin_csrf'];
$notice = $_SESSION['bloomco_admin_notice'] ?? '';
unset($_SESSION['bloomco_admin_notice']);
$error = '';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, adminInput($_POST, 'csrf'))) {
            throw new InvalidArgumentException('The form has expired. Reload the page and try again.');
        }
        if (adminInput($_POST, 'action') !== 'category') {
            throw new InvalidArgumentException('Unknown category action.');
        }
        $categoryNotice = adminCategory($pdo, $_POST);
        adminWriteAudit($pdo, 'Category', match (adminInput($_POST, 'do')) {
            'add' => 'Category Created', 'rename' => 'Category Renamed', 'toggle' => 'Category Visibility Changed', default => 'Category Updated',
        }, adminInput($_POST, 'name') ?: ('Category #' . adminInput($_POST, 'id')));
        $_SESSION['bloomco_admin_notice'] = $categoryNotice;
        header('Location: admin_categories.php', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo category management database error: ' . $exception->getCode());
        http_response_code(500);
        $error = 'The database could not save your changes. Try again.';
    }
}

$categories = $pdo->query('SELECT c.id, c.name, c.is_visible, COUNT(p.id) AS total
    FROM categories c LEFT JOIN products p ON p.occasion = c.name
    GROUP BY c.id, c.name, c.is_visible, c.position ORDER BY c.position, c.name')->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query('SELECT id, name, occasion FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

require BLOOMCO_APP . '/views/admin/categories.php';
