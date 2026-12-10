<?php
startBloomcoSession();
requireBloomcoAdmin();

require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/mailer.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/models/catalog.php';

require_once BLOOMCO_APP . '/services/admin.php';
require_once BLOOMCO_APP . '/services/admin_sales.php';
require_once BLOOMCO_APP . '/services/admin_content.php';
require_once BLOOMCO_APP . '/views/admin/sidebar.php';

$_SESSION['bloomco_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['bloomco_admin_csrf'];
$notice = $_SESSION['bloomco_admin_notice'] ?? '';
unset($_SESSION['bloomco_admin_notice']);
$error = '';
$orderNumber = is_string($_GET['order'] ?? null) ? strtoupper(trim($_GET['order'])) : '';
if (strlen($orderNumber) > 32) {
    $orderNumber = '';
}
$ordersUrl = $orderNumber === '' ? 'admin.php#orders' : 'admin.php?order=' . rawurlencode($orderNumber) . '#orders';
$productFields = [
    'name' => ['Bouquet name', 120],
    'occasion' => ['Occasion', 50],
    'flower_type' => ['Flower type', 50],
    'product_type' => ['Product type', 50],
    'tag' => ['Tag', 60],
    'subtitle' => ['Description', 255],
    'care_instructions' => ['Care instructions', 255],
    'price_php' => ['Price in pesos', 11],
    'image_path' => ['Image', 255],
];
$productChoices = ['occasion' => catalogOccasions(false), 'flower_type' => catalogFlowerTypes(), 'product_type' => catalogProductTypes()];
$productFlags = [
    'is_featured' => 'Featured on homepage', 'is_best_seller' => 'Best Seller',
    'is_florist_pick' => 'Florist Pick', 'available_tomorrow' => 'Available Tomorrow',
];

$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    user_name VARCHAR(150) NOT NULL,
    user_role ENUM('admin','staff','florist') NOT NULL,
    action_category VARCHAR(60) NOT NULL,
    action_type VARCHAR(80) NOT NULL,
    item_affected VARCHAR(255) NOT NULL,
    old_value TEXT NULL,
    new_value TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at), INDEX idx_audit_role (user_role),
    INDEX idx_audit_category (action_category), INDEX idx_audit_action (action_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$currentAdmin = $_SESSION['bloomco_user'] ?? [];
if (empty($_SESSION['bloomco_audit_login_logged'])) {
    adminWriteAudit($pdo, 'Account', 'Admin Login', 'Account: ' . (string)($currentAdmin['email'] ?? $currentAdmin['name'] ?? 'Administrator'), null, 'Session started');
    $_SESSION['bloomco_audit_login_logged'] = true;
}
$canViewAudit = ($currentAdmin['role'] ?? '') === 'admin';
if (!$canViewAudit) {
    $auditPermission = $pdo->prepare('SELECT is_enabled FROM role_permissions WHERE role = ? AND permission_key = ?');
    $auditPermission->execute([(string)($currentAdmin['role'] ?? ''), 'audit_logs']);
    $canViewAudit = (int)$auditPermission->fetchColumn() === 1;
}

$canViewSales = ($currentAdmin['role'] ?? '') === 'admin';
if (!$canViewSales) {
    $salesPermission = $pdo->prepare('SELECT is_enabled FROM role_permissions WHERE role = ? AND permission_key = ?');
    $salesPermission->execute([(string)($currentAdmin['role'] ?? ''), 'dashboard_reports']);
    $canViewSales = (int)$salesPermission->fetchColumn() === 1;
}

$canViewContent = ($currentAdmin['role'] ?? '') === 'admin';
if (!$canViewContent) {
    $contentPermission = $pdo->prepare('SELECT is_enabled FROM role_permissions WHERE role = ? AND permission_key = ?');
    $contentPermission->execute([(string)($currentAdmin['role'] ?? ''), 'content_promotions']);
    $canViewContent = (int)$contentPermission->fetchColumn() === 1;
}
$definitions = siteSettingDefinitions();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, adminInput($_POST, 'csrf'))) {
            throw new InvalidArgumentException('The form has expired. Reload the dashboard and try again.');
        }
        $action = adminInput($_POST, 'action');
        $requiredPermission = match ($action) {
            'product', 'category' => 'products_categories',
            'advance_order', 'update_payment', 'checkout_promo', 'checkout_blackout', 'checkout_capacity' => 'manage_orders',
            'settings', 'review', 'content_save', 'content_promo', 'content_template' => 'content_promotions',
            default => '',
        };
        if ($requiredPermission !== '') requireBloomcoPermission($requiredPermission);
        if ($action === 'product') {
            $productId = (int)adminInput($_POST, 'id');
            $beforeProduct = null;
            if ($productId > 0) { $beforeStmt = $pdo->prepare('SELECT price_php FROM products WHERE id = ?'); $beforeStmt->execute([$productId]); $beforeProduct = $beforeStmt->fetchColumn(); }
            adminSaveProduct($pdo, $_POST, $productFields);
            $afterProduct = $pdo->prepare('SELECT price_php FROM products WHERE name = ? ORDER BY id DESC LIMIT 1'); $afterProduct->execute([adminInput($_POST, 'name')]); $afterPrice = $afterProduct->fetchColumn();
            adminWriteAudit($pdo, 'Product', ($productId === 0 ? 'Product Created' : 'Product Updated'), adminInput($_POST, 'name'), $beforeProduct === false || $beforeProduct === null ? null : '₱' . number_format((float)$beforeProduct, 2), $afterPrice === false ? null : '₱' . number_format((float)$afterPrice, 2));
            if (adminInput($_POST, 'stock_quantity') === '0') { adminWriteAudit($pdo, 'Inventory', 'Low Stock Alert', adminInput($_POST, 'name'), null, 'Stock quantity reached 0'); }
            $_SESSION['bloomco_admin_notice'] = 'Bouquet saved.';
            $section = 'inventory';
        } elseif ($action === 'category') {
            $categoryNotice = adminCategory($pdo, $_POST);
            adminWriteAudit($pdo, 'Category', match (adminInput($_POST, 'do')) { 'add' => 'Category Created', 'rename' => 'Category Renamed', 'toggle' => 'Category Visibility Changed', default => 'Category Updated' }, adminInput($_POST, 'name') ?: ('Category #' . adminInput($_POST, 'id')));
            $_SESSION['bloomco_admin_notice'] = $categoryNotice;
            $section = 'categories';
        } elseif ($action === 'settings' && is_array($_POST['settings'] ?? null)) {
            adminSaveSettings($pdo, $_POST['settings'], $definitions);
            adminWriteAudit($pdo, 'Settings', 'Settings Updated', 'Website settings');
            $_SESSION['bloomco_admin_notice'] = 'Website settings saved.';
            $section = 'website';
        } elseif ($action === 'content_save') {
            $changed = adminContentSave($pdo, $_POST, isset($_FILES['banner']) && is_array($_FILES['banner']) ? $_FILES['banner'] : null);
            adminWriteAudit($pdo, 'Content', 'Content Updated', 'Content and Promotions', null, $changed === [] ? 'No changes' : implode(', ', $changed));
            $_SESSION['bloomco_admin_notice'] = $changed === [] ? 'Nothing changed.' : 'Content saved: ' . implode(', ', $changed) . '.';
            $section = 'content';
        } elseif ($action === 'content_promo') {
            $promoNotice = adminContentPromo($pdo, $_POST);
            adminWriteAudit($pdo, 'Promo', match (adminInput($_POST, 'do')) { 'create' => 'Promo Created', 'toggle' => 'Promo Status Changed', default => 'Promo Deleted' }, strtoupper(adminInput($_POST, 'code')));
            $_SESSION['bloomco_admin_notice'] = $promoNotice;
            $section = 'content';
        } elseif ($action === 'content_template') {
            $templateNotice = adminContentTemplate($pdo, $_POST);
            adminWriteAudit($pdo, 'Card Template', match (adminInput($_POST, 'do')) { 'add' => 'Template Added', 'edit' => 'Template Updated', default => 'Template Deleted' }, 'Template ' . (adminInput($_POST, 'id') !== '' ? '#' . adminInput($_POST, 'id') : adminInput($_POST, 'occasion')));
            $_SESSION['bloomco_admin_notice'] = $templateNotice;
            $section = 'content';
        } elseif ($action === 'advance_order') {
            $newStatus = adminAdvanceOrder($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Order Status Changed', 'Order #' . adminInput($_POST, 'id'), adminInput($_POST, 'current_status'), $newStatus);
            $_SESSION['bloomco_admin_notice'] = 'Order marked ' . $newStatus . '.';
            $section = 'orders';
        } elseif ($action === 'update_payment') {
            adminUpdatePayment($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Payment Status Changed', 'Order #' . adminInput($_POST, 'id'), adminInput($_POST, 'current_payment'), adminInput($_POST, 'payment_status'));
            $_SESSION['bloomco_admin_notice'] = 'Payment record updated.';
            $section = 'orders';
        } elseif (in_array($action, ['checkout_promo', 'checkout_blackout', 'checkout_capacity'], true)) {
            adminConfigureCheckout($pdo, $action, $_POST);
            adminWriteAudit($pdo, 'Checkout', 'Checkout Setting Updated', str_replace('checkout_', '', $action));
            $_SESSION['bloomco_admin_notice'] = 'Checkout setting saved.';
            $section = 'checkout-settings';
        } elseif ($action === 'review') {
            $id = filter_var(adminInput($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $visibility = adminInput($_POST, 'visible');
            if ($id === false || !in_array($visibility, ['0', '1'], true)) {
                throw new InvalidArgumentException('Choose a valid review action.');
            }
            $pdo->prepare('UPDATE customer_reviews SET is_approved = ? WHERE id = ?')->execute([(int)$visibility, $id]);
            adminWriteAudit($pdo, 'Review', $visibility === '1' ? 'Review Published' : 'Review Hidden', 'Review #' . $id, $visibility === '1' ? 'Hidden' : 'Published', $visibility === '1' ? 'Published' : 'Hidden');
            $_SESSION['bloomco_admin_notice'] = $visibility === '1' ? 'Review published.' : 'Review hidden.';
            $section = 'reviews';
        } else {
            throw new InvalidArgumentException('Unknown dashboard action.');
        }
        header('Location: ' . ($section === 'orders' ? $ordersUrl : 'admin.php#' . $section), true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo administrator database error: ' . $exception->getCode());
        http_response_code(500);
        $error = 'The database could not save your changes. Try again.';
    }
}

$content = $canViewContent ? adminContentLoad($pdo) : null;
if ($content !== null && $error !== '' && ($_POST['action'] ?? '') === 'content_save') {
   
    $posted = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $content['headline'] = $posted('banner_headline');
    $content['banner_active'] = $posted('banner_active') === '1';
    $content['fee'] = $posted('delivery_fee');
    $content['threshold'] = $posted('free_threshold');
    $content['slots'] = array_values(array_filter(array_map('trim', explode(',', $posted('slots'))), 'strlen'));
    foreach (['about', 'contact', 'faq'] as $page) {
        $content['pages'][$page] = contentSanitizeHtml($posted('page_' . $page));
    }
}
$settings = siteSettings();
$settingGroups = [];
foreach ($definitions as $key => $definition) {
    $prefix = explode('_', $key, 2)[0];
    $group = $definition['group'] ?? match ($prefix) {
        'home' => 'Homepage',
        'shop', 'occasion' => 'Shop & occasions',
        'about' => 'About page',
        'contact', 'footer' => 'Contact & footer',
        'checkout', 'login' => 'Checkout & account',
        'color' => 'Colors',
        'layout', 'font' => 'Layout & typography',
        default => 'Brand',
    };
    $settingGroups[$group][$key] = $definition;
}
$settingsForm = $settings;
if ($error !== '' && is_array($_POST['settings'] ?? null)) {
    foreach ($settings as $key => $value) {
        if (is_string($_POST['settings'][$key] ?? null)) {
            $settingsForm[$key] = $_POST['settings'][$key];
        }
    }
}

$products = $pdo->query('SELECT * FROM products ORDER BY is_active DESC, name')->fetchAll(PDO::FETCH_ASSOC);
$orderSelect = "SELECT o.id, o.order_number, o.customer_name, o.payment_method, o.payment_status, o.total_php, o.status,
    o.created_at AT TIME ZONE 'Asia/Manila' AS created_at,
    o.fulfillment, o.fulfillment_date, o.fulfillment_slot,
    (SELECT STRING_AGG(CONCAT(i.quantity, ' × ', i.product_name), ', ' ORDER BY i.product_name)
     FROM order_items i WHERE i.order_id = o.id) AS items
    FROM orders o";
if ($orderNumber === '') {
    $orderQuery = $pdo->query($orderSelect . ' ORDER BY o.created_at DESC, o.id DESC LIMIT 50');
} else {
    $orderQuery = $pdo->prepare($orderSelect . ' WHERE o.order_number = ?');
    $orderQuery->execute([$orderNumber]);
}
$orders = $orderQuery->fetchAll(PDO::FETCH_ASSOC);
$totals = $pdo->query("SELECT COUNT(*) AS orders, SUM(CASE WHEN payment_status = 'Paid' THEN total_php ELSE 0 END) AS paid FROM orders")->fetch(PDO::FETCH_ASSOC);
$messages = $pdo->query("SELECT name, email, inquiry_type, message, m.created_at AT TIME ZONE 'Asia/Manila' AS created_at
    FROM contact_messages m ORDER BY m.created_at DESC, m.id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$messageCount = $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$promoCodes = $pdo->query('SELECT code, percent_off, is_active FROM promo_codes ORDER BY code')->fetchAll(PDO::FETCH_ASSOC);
$today = checkoutNow()->format('Y-m-d');
$blackoutQuery = $pdo->prepare('SELECT blackout_date FROM fulfillment_blackouts WHERE blackout_date >= ? ORDER BY blackout_date');
$blackoutQuery->execute([$today]);
$upcomingBlackouts = $blackoutQuery->fetchAll(PDO::FETCH_COLUMN);
$slotQuery = $pdo->prepare('SELECT fulfillment_date, slot_code, capacity FROM fulfillment_slots
    WHERE fulfillment_date >= ? AND capacity <> 10 ORDER BY fulfillment_date, slot_code');
$slotQuery->execute([$today]);
$customSlots = $slotQuery->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query('SELECT c.id, c.name, c.is_visible, COUNT(p.id) AS total
    FROM categories c LEFT JOIN products p ON p.occasion = c.name
    GROUP BY c.id, c.name, c.is_visible, c.position ORDER BY c.position, c.name')->fetchAll(PDO::FETCH_ASSOC);
$images = [];
foreach (new DirectoryIterator(BLOOMCO_PUBLIC . '/images') as $image) {
    if ($image->isFile() && isSiteImagePath('images/' . $image->getFilename())) {
        $images[] = 'images/' . $image->getFilename();
    }
}
sort($images, SORT_NATURAL | SORT_FLAG_CASE);

$newProduct = array_fill_keys(array_keys($productFields), '') + ['id' => 0, 'stock_quantity' => null, 'sale_price_php' => null, 'is_active' => 1];
$editForms = array_merge([$newProduct], $products);
$openedProduct = is_string($_POST['id'] ?? null) ? (string)$_POST['id'] : '';
$reviews = $pdo->query('SELECT id, display_name, rating, comment, is_approved FROM customer_reviews
    ORDER BY is_approved, created_at DESC')->fetchAll(PDO::FETCH_ASSOC);


$sales = null;
if ($canViewSales) {
    $salesQuery = [];
    foreach (['from', 'to', 'product', 'category', 'payment', 'status'] as $salesKey) {
        if (isset($_GET['sales_' . $salesKey])) {
            $salesQuery[$salesKey] = $_GET['sales_' . $salesKey];
        }
    }
    $sales = adminSalesReport($pdo, $salesQuery, $products, $categories);
}

$auditFrom = preg_match('/\A\d{4}-\d{2}-\d{2}\z/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-d', strtotime('-7 days'));
$auditTo = preg_match('/\A\d{4}-\d{2}-\d{2}\z/', (string)($_GET['to'] ?? '')) ? $_GET['to'] : date('Y-m-d');
if ($auditFrom > $auditTo) { [$auditFrom, $auditTo] = [$auditTo, $auditFrom]; }
$auditRole = in_array($_GET['role'] ?? 'All', ['All','admin','staff','florist'], true) ? ($_GET['role'] ?? 'All') : 'All';
$auditCategory = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : 'All';
$auditAction = is_string($_GET['action_type'] ?? null) ? trim($_GET['action_type']) : 'All';
$auditSearch = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8') : '';
$auditWhere = ['created_at >= ?', 'created_at < DATE_ADD(?, INTERVAL 1 DAY)'];
$auditParams = [$auditFrom . ' 00:00:00', $auditTo . ' 00:00:00'];
if ($auditRole !== 'All') { $auditWhere[] = 'user_role = ?'; $auditParams[] = $auditRole; }
if ($auditCategory !== 'All' && $auditCategory !== '') { $auditWhere[] = 'action_category = ?'; $auditParams[] = $auditCategory; }
if ($auditAction !== 'All' && $auditAction !== '') { $auditWhere[] = 'action_type = ?'; $auditParams[] = $auditAction; }
if ($auditSearch !== '') { $auditWhere[] = '(user_name LIKE ? OR item_affected LIKE ? OR action_type LIKE ? OR old_value LIKE ? OR new_value LIKE ?)'; for ($i=0;$i<5;$i++) $auditParams[] = '%' . $auditSearch . '%'; }
$auditSqlWhere = implode(' AND ', $auditWhere);
$auditCategories = $pdo->query('SELECT DISTINCT action_category FROM admin_audit_logs ORDER BY action_category')->fetchAll(PDO::FETCH_COLUMN);
$auditActions = $pdo->query('SELECT DISTINCT action_type FROM admin_audit_logs ORDER BY action_type')->fetchAll(PDO::FETCH_COLUMN);
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    requireBloomcoPermission('audit_logs');
    $export = $pdo->prepare('SELECT created_at,user_name,user_role,action_category,action_type,item_affected,old_value,new_value,ip_address FROM admin_audit_logs WHERE ' . $auditSqlWhere . ' ORDER BY created_at DESC,id DESC');
    $export->execute($auditParams);
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="bloomco-audit-logs.csv"');
    $out = fopen('php://output', 'w'); fputcsv($out, ['Timestamp','User','Role','Action Category','Action Type','Item Affected','Old Value','New Value','IP Address']);
    while ($row = $export->fetch(PDO::FETCH_ASSOC)) fputcsv($out, array_values($row)); fclose($out); exit;
}
$auditCountQuery = $pdo->prepare('SELECT COUNT(*) FROM admin_audit_logs WHERE ' . $auditSqlWhere); $auditCountQuery->execute($auditParams); $auditTotal = (int)$auditCountQuery->fetchColumn();
$auditPerPage = 10; $auditPages = max(1, (int)ceil($auditTotal / $auditPerPage)); $auditPage = min($auditPages, max(1, (int)($_GET['page'] ?? 1)));
$auditQuery = $pdo->prepare('SELECT * FROM admin_audit_logs WHERE ' . $auditSqlWhere . ' ORDER BY created_at DESC,id DESC LIMIT ' . $auditPerPage . ' OFFSET ' . (($auditPage - 1) * $auditPerPage));
$auditQuery->execute($auditParams); $auditRows = $auditQuery->fetchAll(PDO::FETCH_ASSOC);

require BLOOMCO_APP . '/views/admin/admin.php';
