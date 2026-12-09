<?php
startBloomcoSession();
requireBloomcoAdmin();

require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/mailer.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/models/catalog.php';

require_once BLOOMCO_APP . '/services/admin.php';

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
$definitions = siteSettingDefinitions();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, adminInput($_POST, 'csrf'))) {
            throw new InvalidArgumentException('The form has expired. Reload the dashboard and try again.');
        }
        $action = adminInput($_POST, 'action');
        if ($action === 'product') {
            adminSaveProduct($pdo, $_POST, $productFields);
            $_SESSION['bloomco_admin_notice'] = 'Bouquet saved.';
            $section = 'inventory';
        } elseif ($action === 'category') {
            $_SESSION['bloomco_admin_notice'] = adminCategory($pdo, $_POST);
            $section = 'categories';
        } elseif ($action === 'settings' && is_array($_POST['settings'] ?? null)) {
            adminSaveSettings($pdo, $_POST['settings'], $definitions);
            $_SESSION['bloomco_admin_notice'] = 'Website settings saved.';
            $section = 'website';
        } elseif ($action === 'advance_order') {
            $_SESSION['bloomco_admin_notice'] = 'Order marked ' . adminAdvanceOrder($pdo, $_POST) . '.';
            $section = 'orders';
        } elseif ($action === 'update_payment') {
            adminUpdatePayment($pdo, $_POST);
            $_SESSION['bloomco_admin_notice'] = 'Payment record updated.';
            $section = 'orders';
        } elseif (in_array($action, ['checkout_promo', 'checkout_blackout', 'checkout_capacity'], true)) {
            adminConfigureCheckout($pdo, $action, $_POST);
            $_SESSION['bloomco_admin_notice'] = 'Checkout setting saved.';
            $section = 'checkout-settings';
        } elseif ($action === 'review') {
            $id = filter_var(adminInput($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $visibility = adminInput($_POST, 'visible');
            if ($id === false || !in_array($visibility, ['0', '1'], true)) {
                throw new InvalidArgumentException('Choose a valid review action.');
            }
            $pdo->prepare('UPDATE customer_reviews SET is_approved = ? WHERE id = ?')->execute([(int)$visibility, $id]);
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

require BLOOMCO_APP . '/views/admin/admin.php';
