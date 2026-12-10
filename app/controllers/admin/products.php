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
$notice = $_SESSION['bloomco_products_notice'] ?? '';
unset($_SESSION['bloomco_products_notice']);
$error = '';
$action = '';
$pdo = db();

function productAdminStatus(array $product): array
{
    if (!(int)$product['is_active']) {
        return ['Hidden', 'hidden'];
    }
    if ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] <= 0) {
        return ['Sold Out', 'soldout'];
    }
    return ['Available', 'available'];
}

function productAdminOnSale(array $product): bool
{
    return $product['sale_price_php'] !== null && (float)$product['sale_price_php'] < (float)$product['price_php'];
}


$productFields = [
    'name' => ['Bouquet name', 120],
    'occasion' => ['Category', 50],
    'flower_type' => ['Flower type', 50],
    'product_type' => ['Product type', 50],
    'tag' => ['Tag', 60],
    'subtitle' => ['Description', 255],
    'care_instructions' => ['Care instructions', 255],
    'price_php' => ['Regular price', 11],
    'image_path' => ['Image', 255],
];
$flagKeys = ['is_featured', 'is_best_seller', 'is_florist_pick', 'available_tomorrow'];

$pick = static function (string $key, int $max): string {
    $value = $_GET[$key] ?? null;
    return is_string($value) ? mb_substr(trim($value), 0, $max, 'UTF-8') : '';
};
$filters = [
    'q' => $pick('q', 100),
    'category' => $pick('category', 50),
    'stock' => in_array($pick('stock', 20), ['available', 'sold-out', 'hidden'], true) ? $pick('stock', 20) : '',
    'sort' => in_array($pick('sort', 20), ['price-asc', 'price-desc'], true) ? $pick('sort', 20) : 'newest',
];
$activeFilters = array_filter(
    $filters,
    static fn(string $value, string $key): bool => $value !== '' && !($key === 'sort' && $value === 'newest'),
    ARRAY_FILTER_USE_BOTH
);

$listUrl = static function (array $extra = []) use ($activeFilters): string {
    $query = http_build_query(array_merge($activeFilters, $extra));
    return 'admin_products.php' . ($query === '' ? '' : '?' . $query);
};


$editId = null;
if (is_string($_GET['edit'] ?? null) && ctype_digit($_GET['edit']) && strlen($_GET['edit']) < 10) {
    $editId = (int)$_GET['edit'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, adminInput($_POST, 'csrf'))) {
            throw new InvalidArgumentException('The form has expired. Reload the page and try again.');
        }
        $action = adminInput($_POST, 'action');
        if ($action === 'save') {
            $productId = (int)adminInput($_POST, 'id');
            $beforePrice = null;
            if ($productId > 0) {
                $beforeStmt = $pdo->prepare('SELECT price_php FROM products WHERE id = ?');
                $beforeStmt->execute([$productId]);
                $beforePrice = $beforeStmt->fetchColumn();
            }
            adminSaveProduct($pdo, $_POST, $productFields);
            $afterStmt = $productId > 0
                ? $pdo->prepare('SELECT price_php FROM products WHERE id = ?')
                : $pdo->prepare('SELECT price_php FROM products WHERE name = ? ORDER BY id DESC LIMIT 1');
            $afterStmt->execute([$productId > 0 ? $productId : adminInput($_POST, 'name')]);
            $afterPrice = $afterStmt->fetchColumn();
            adminWriteAudit($pdo, 'Product', $productId === 0 ? 'Product Created' : 'Product Updated', adminInput($_POST, 'name'),
                $beforePrice === false || $beforePrice === null ? null : '₱' . number_format((float)$beforePrice, 2),
                $afterPrice === false ? null : '₱' . number_format((float)$afterPrice, 2));
            $_SESSION['bloomco_products_notice'] = 'Product saved.';
        } elseif ($action === 'toggle_visibility') {
            $id = filter_var(adminInput($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new InvalidArgumentException('Choose a valid product.');
            }
            $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            $stateStmt = $pdo->prepare('SELECT name, is_active FROM products WHERE id = ?');
            $stateStmt->execute([$id]);
            $state = $stateStmt->fetch(PDO::FETCH_ASSOC);
            if ($state) {
                $nowActive = (int)$state['is_active'] === 1;
                adminWriteAudit($pdo, 'Product', 'Product Visibility Changed', (string)$state['name'], $nowActive ? 'Hidden' : 'Visible', $nowActive ? 'Visible' : 'Hidden');
            }
            $_SESSION['bloomco_products_notice'] = 'Product visibility changed.';
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
        header('Location: ' . $listUrl(), true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo product management database error: ' . $exception->getCode());
        http_response_code(500);
        $error = 'The database could not save your changes. Try again.';
    }
    if ($action === 'save') {
  
        $editId = is_string($_POST['id'] ?? null) ? (int)$_POST['id'] : 0;
    }
}

$where = [];
$params = [];
if ($filters['q'] !== '') {
    $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
    $where[] = '(name LIKE ? OR tag LIKE ? OR flower_type LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($filters['category'] !== '') {
    $where[] = 'occasion = ?';
    $params[] = $filters['category'];
}
if ($filters['stock'] === 'available') {
    $where[] = 'is_active = 1 AND (stock_quantity IS NULL OR stock_quantity > 0)';
} elseif ($filters['stock'] === 'sold-out') {
    $where[] = 'is_active = 1 AND stock_quantity = 0';
} elseif ($filters['stock'] === 'hidden') {
    $where[] = 'is_active = 0';
}
$orderBy = match ($filters['sort']) {
    'price-asc' => 'price_php ASC, id ASC',
    'price-desc' => 'price_php DESC, id ASC',
    default => 'created_at DESC, id DESC',
};
$list = $pdo->prepare('SELECT * FROM products' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY ' . $orderBy . ' LIMIT 200');
$list->execute($params);
$products = $list->fetchAll(PDO::FETCH_ASSOC);
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

$categories = catalogOccasions(false);
$productChoices = [
    'occasion' => $categories,
    'flower_type' => catalogFlowerTypes(),
    'product_type' => catalogProductTypes(),
];

$images = [];
foreach (new DirectoryIterator(BLOOMCO_PUBLIC . '/images') as $image) {
    if ($image->isFile() && isSiteImagePath('images/' . $image->getFilename())) {
        $images[] = 'images/' . $image->getFilename();
    }
}
sort($images, SORT_NATURAL | SORT_FLAG_CASE);

$form = null;
if ($editId !== null) {
    $blank = array_fill_keys(array_keys($productFields), '') + [
        'id' => 0, 'sale_price_php' => '', 'stock_quantity' => '', 'previous_stock' => '',
        'is_active' => 1, 'is_featured' => 0, 'is_best_seller' => 0, 'is_florist_pick' => 0, 'available_tomorrow' => 0,
    ];
    if ($error !== '' && $action === 'save') {
 
        $form = $blank;
        foreach (array_keys($blank) as $key) {
            if (is_string($_POST[$key] ?? null)) {
                $form[$key] = $_POST[$key];
            }
        }
        foreach (array_merge(['is_active'], $flagKeys) as $key) {
            $form[$key] = ($_POST[$key] ?? '') === '1' ? 1 : 0;
        }
        $form['id'] = (int)$form['id'];
    } elseif ($editId === 0) {
        $form = $blank;
    } else {
        $find = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $find->execute([$editId]);
        $row = $find->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $form = array_merge($blank, array_map(static fn($value) => $value ?? '', $row));
            $form['previous_stock'] = $row['stock_quantity'] === null ? '' : (string)$row['stock_quantity'];
        } else {
            $error = $error !== '' ? $error : 'That product no longer exists.';
        }
    }
}

require BLOOMCO_APP . '/views/admin/products.php';
