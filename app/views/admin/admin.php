<?php
$e = static fn($value): string => siteEscape((string)$value);
$money = static fn($value): string => '₱' . number_format((float)$value, 2);
$lower = static fn($value): string => mb_strtolower((string)$value, 'UTF-8');
$user = $_SESSION['bloomco_user'] ?? [];
$initial = mb_strtoupper(mb_substr((string)($user['name'] ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8');
$csrfField = '<input type="hidden" name="csrf" value="' . siteEscape($csrf) . '" />';
$postedAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$today = checkoutNow()->format('Y-m-d');
$options = static function (array $choices) use ($e): void {
    foreach ($choices as $choice) {
        echo '<option value="', $e($choice), '">', $e($choice), '</option>';
    }
};
$productStatus = static function (array $product): array {
    if (!(int)$product['is_active']) {
        return ['Hidden', 'hidden'];
    }
    if ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] <= 0) {
        return ['Sold Out', 'soldout'];
    }
    return ['Available', 'available'];
};
$paymentMoves = ['Pending' => ['Paid', 'Failed'], 'Failed' => ['Pending'], 'Paid' => ['Refunded']];
$paymentLabels = ['Paid' => 'Confirm payment', 'Failed' => 'Mark failed', 'Pending' => 'Back to pending', 'Refunded' => 'Mark refunded'];
$orderStatusText = static fn(string $status, string $fulfillment): string => in_array($status, ['Pending', 'Confirmed'], true)
    ? $status : checkoutStatusLabel($status, $fulfillment);
$orderSchedule = static function (array $order): string {
    $slot = CHECKOUT_SLOTS[$order['fulfillment_slot'] ?? ''] ?? (string)($order['fulfillment_slot'] ?? '');
    return trim((string)($order['fulfillment_date'] ?? '') . ' ' . $slot);
};

// Product data for the add/edit drawer. After a failed save, the drawer reopens with what was typed.
$productKeys = ['name', 'subtitle', 'occasion', 'flower_type', 'product_type', 'tag', 'care_instructions',
    'price_php', 'sale_price_php', 'stock_quantity', 'image_path'];
$productData = [];
foreach ($editForms as $product) {
    $row = ['id' => (int)$product['id'], 'is_active' => (int)($product['is_active'] ?? 1)];
    foreach ($productKeys as $key) {
        $row[$key] = (string)($product[$key] ?? '');
    }
    foreach (array_keys($productFlags) as $key) {
        $row[$key] = (int)($product[$key] ?? 0);
    }
    $row['previous_stock'] = $row['stock_quantity'];
    $productData[$row['id']] = $row;
}
$reopenProduct = null;
if ($error !== '' && $postedAction === 'product' && is_string($_POST['id'] ?? null) && isset($productData[(int)$_POST['id']])) {
    $reopenProduct = (int)$_POST['id'];
    foreach ($productKeys as $key) {
        if (is_string($_POST[$key] ?? null)) {
            $productData[$reopenProduct][$key] = $_POST[$key];
        }
    }
    foreach (array_merge(['is_active'], array_keys($productFlags)) as $key) {
        $productData[$reopenProduct][$key] = ($_POST[$key] ?? '') === '1' ? 1 : 0;
    }
    if (is_string($_POST['previous_stock'] ?? null)) {
        $productData[$reopenProduct]['previous_stock'] = $_POST['previous_stock'];
    }
}

// Overview numbers
$liveCount = count(array_filter($products, static fn($p) => (int)$p['is_active'] === 1));
// Total units in stock (visible bouquets that track stock; "Not tracked" ones are skipped)
$totalStock = 0;
foreach ($products as $p) {
    if ((int)$p['is_active'] === 1 && $p['stock_quantity'] !== null) {
        $totalStock += max(0, (int)$p['stock_quantity']);
    }
}

// Top 3 best sellers: count how often each bouquet name appears in the items of recent, non-cancelled orders.
$soldByName = [];
foreach ($orders as $o) {
    if (($o['status'] ?? '') === 'Cancelled') {
        continue;
    }
    $itemsText = (string)($o['items'] ?? '');
    if ($itemsText === '') {
        continue;
    }
    foreach ($products as $p) {
        $pname = (string)$p['name'];
        $plen = mb_strlen($pname, 'UTF-8');
        if ($plen === 0) {
            continue;
        }
        $pos = 0;
        while (($pos = mb_stripos($itemsText, $pname, $pos, 'UTF-8')) !== false) {
            $qty = 1;
            $start = max(0, $pos - 8);
            $before = mb_substr($itemsText, $start, $pos - $start, 'UTF-8');
            $after = mb_substr($itemsText, $pos + $plen, 8, 'UTF-8');
            if (preg_match('/(\d+)\s*[x×]\s*$/iu', $before, $m) || preg_match('/^\s*[x×(]\s*(\d+)/iu', $after, $m)) {
                $qty = max(1, (int)$m[1]);
            }
            $soldByName[$pname] = ($soldByName[$pname] ?? 0) + $qty;
            $pos += $plen;
        }
    }
}
arsort($soldByName);
$bestSellers = [];
foreach (array_slice($soldByName, 0, 3, true) as $pname => $qty) {
    foreach ($products as $p) {
        if ((string)$p['name'] === (string)$pname) {
            $bestSellers[] = ['name' => (string)$pname, 'image' => (string)($p['image_path'] ?? ''), 'qty' => $qty];
            break;
        }
    }
}
$soldOutCount = count(array_filter($products, static fn($p) => (int)$p['is_active'] === 1
    && $p['stock_quantity'] !== null && (int)$p['stock_quantity'] <= 0));
$pendingReviews = count(array_filter($reviews, static fn($r) => !(int)$r['is_approved']));
$awaitingPayment = $orderNumber === '' ? count(array_filter($orders, static fn($o) => $o['payment_status'] === 'Pending'
    && $o['status'] !== 'Cancelled')) : null;
$attention = [
    $can['manage_orders'] ? ['Orders awaiting payment confirmation', $awaitingPayment, '#orders'] : null,
    $can['products'] ? ['Bouquets sold out', $soldOutCount, '#inventory'] : null,
    $can['reviews_messages'] ? ['Reviews waiting for approval', $pendingReviews, '#reviews'] : null,
];
$attention = array_values(array_filter($attention));
$needsAttention = array_filter($attention, static fn($item) => ($item[1] ?? 0) > 0);

if ($sales !== null) {
$salesMoney = static fn(int $cents): string => '₱' . number_format($cents / 100, 2);
$salesChange = static function (?float $pct) use ($e): string {
    if ($pct === null) {
        return '<span class="sr-delta">No sales in the previous period</span>';
    }
    $up = $pct >= 0;
    return '<span class="sr-delta ' . ($up ? 'is-up' : 'is-down') . '">' . ($up ? '▲ ' : '▼ ')
        . $e(number_format(abs($pct), 1)) . '% vs previous period</span>';
};
$salesBars = static function (array $items, callable $format) use ($e): void {
    $max = max(1, ...array_values($items) ?: [1]);
    echo '<ul class="sr-bars">';
    foreach ($items as $label => $value) {
        $width = max($value > 0 ? 2 : 0, (int)round($value / $max * 100));
        echo '<li><span class="sr-bar-label">', $e($label), '</span>',
            '<span class="sr-bar-track" aria-hidden="true"><span class="sr-bar-fill" style="width:', $width, '%"></span></span>',
            '<span class="sr-bar-value">', $e($format($value)), '</span></li>';
    }
    echo '</ul>';
};
$salesFilters = $sales['filters'];
$salesTotals = $sales['totals'];
$salesTrendMax = max(1, ...array_column($sales['trend'], 'net') ?: [1]);
}

$placeholders = [
    'roles' => ['☺', 'Admin Roles',
        'Managing who can sign in as an administrator, staff member, or florist will be available here.', []],
    'audit' => ['☰', 'Audit Logs',
        'A read-only history of what was changed in the dashboard, and by whom, will appear here.', []],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — Admin | <?= siteText('site_name') ?></title>
  <?php renderStorefrontHead(false); ?>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-products.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-manage.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-content.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-dashboard.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-audit.css') ?>" />
  <script src="<?= storeAsset('assets/js/admin-manage.js') ?>" defer></script>
  <script src="<?= storeAsset('assets/js/admin-dashboard.js') ?>" defer></script>
  <script src="<?= storeAsset('assets/js/admin-content.js') ?>" defer></script>
</head>
<body class="ap-body">
<div class="ap-shell">
  <?php renderAdminSidebar('overview'); ?>

  <main class="ap-main ad-scope" id="main">
    <header class="ap-topbar">
      <div class="ap-search">
        <label for="dashSearch" class="ap-sr-only">Search this section</label>
        <input type="search" id="dashSearch" maxlength="100" placeholder="Search this section.." autocomplete="off" />
      </div>
      <div class="ap-user"><span class="ap-avatar" aria-hidden="true"><?= $e($initial) ?></span><span><?= $e($user['name'] ?? 'Admin') ?></span></div>
    </header>

    <?php if ($notice !== ''): ?><p class="ap-alert ap-alert-ok" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error !== '' && $reopenProduct === null): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <!-- Overview -->
    <section class="ad-view" id="overview" data-view aria-labelledby="overviewTitle">
      <header class="ad-head">
        <div>
          <h1 id="overviewTitle">Dashboard</h1>
          <p class="ad-lede">A quick look at orders, sales and anything waiting for you.</p>
        </div>
        <div class="ad-head-actions">
          <a class="ap-btn ap-btn-ghost" href="index.php" target="_blank" rel="noopener">View Store</a>
        </div>
      </header>

      <dl class="ad-metrics">
        <?php if ($can['view_orders']): ?><div><dt>Orders</dt><dd><?= (int)($totals['orders'] ?? 0) ?></dd></div><?php endif; ?>
        <?php if ($can['reports']): ?><div><dt>Paid sales</dt><dd><?= $e($money($totals['paid'] ?? 0)) ?></dd></div><?php endif; ?>
        <div><dt>Bouquets in the store</dt><dd><?= $liveCount ?></dd></div>
        <?php if ($can['products']): ?><div><dt>Total stock</dt><dd><?= number_format($totalStock) ?></dd></div><?php endif; ?>
        <?php if ($can['reviews_messages']): ?><div><dt>Messages</dt><dd><?= (int)$messageCount ?></dd></div><?php endif; ?>
      </dl>

      <div class="ad-grid">
        <section class="ad-panel" aria-labelledby="attnTitle">
          <h2 id="attnTitle">Needs attention</h2>
          <?php if (!$needsAttention): ?>
            <p class="ap-muted">Nothing is waiting for you right now.</p>
          <?php else: ?>
            <ul class="ad-attn">
              <?php foreach ($needsAttention as [$label, $count, $href]): ?>
                <li><a href="<?= $e($href) ?>"><span><?= $e($label) ?></span><span class="ad-count is-alert"><?= (int)$count ?></span></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($awaitingPayment !== null): ?><p class="ap-hint">Order counts cover the latest 50 orders.</p><?php endif; ?>
        </section>

        <?php if ($can['view_orders']): ?>
        <section class="ad-panel" aria-labelledby="recentTitle">
          <h2 id="recentTitle">Latest orders</h2>
          <?php if (!$orders): ?>
            <p class="ap-muted">No orders yet. New orders appear here after checkout.</p>
          <?php else: ?>
            <div class="ap-table-wrap" style="box-shadow:none;border-radius:0">
              <table class="ap-table" style="min-width:0">
                <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Total</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($orders, 0, 5) as $o): ?>
                  <tr>
                    <td><a href="admin.php?order=<?= $e(rawurlencode($o['order_number'])) ?>#orders"><?= $e($o['order_number']) ?></a></td>
                    <td><?= $e($o['customer_name']) ?></td>
                    <td><?= $e($orderStatusText($o['status'], $o['fulfillment'] ?? 'Delivery')) ?></td>
                    <td><?= $e($money($o['total_php'])) ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="ap-hint"><a href="#orders">See all orders</a></p>
          <?php endif; ?>
        </section>
        <?php endif; ?>
      </div>

      <?php if ($can['reports']): ?>
      <section class="ad-panel ad-best" aria-labelledby="bestTitle">
        <h2 id="bestTitle">Top 3 best sellers</h2>
        <?php if (!$bestSellers): ?>
          <p class="ap-muted">No sales yet. Your best sellers will show up here once orders come in.</p>
        <?php else: ?>
          <ol class="ad-best-list">
            <?php foreach ($bestSellers as $rank => $best): ?>
              <li>
                <span class="ad-best-rank"><?= $rank + 1 ?></span>
                <?php if ($best['image'] !== ''): ?><img src="<?= $e($best['image']) ?>" alt="" width="56" height="56" /><?php endif; ?>
                <span class="ad-best-name"><?= $e($best['name']) ?></span>
                <span class="ad-best-qty"><?= (int)$best['qty'] ?> sold</span>
              </li>
            <?php endforeach; ?>
          </ol>
          <p class="ap-hint">Based on the latest 50 orders, not counting cancelled ones.</p>
        <?php endif; ?>
      </section>
      <?php endif; ?>
    </section>

    <!-- Inventory -->
    <?php if ($can['products']): ?>
    <section class="ad-view" id="inventory" data-view aria-labelledby="inventoryTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="inventoryTitle">Inventory</h1>
          <p class="ad-lede">Add bouquets, update prices and stock, and choose what shows in the store.</p>
        </div>
        <div class="ad-head-actions">
          <button type="button" class="ap-btn ap-btn-primary" data-open-product="0">+ Add bouquet</button>
          <a class="ap-btn ap-btn-ghost" href="admin_products.php">Open Products page</a>
        </div>
      </header>
      <div class="ap-table-wrap">
        <table class="ap-table">
          <thead>
            <tr><th scope="col">Image</th><th scope="col">Bouquet</th><th scope="col">Category</th><th scope="col">Price</th>
              <th scope="col">Sale</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach ($products as $product):
              [$statusLabel, $statusClass] = $productStatus($product);
              $onSale = $product['sale_price_php'] !== null && (float)$product['sale_price_php'] < (float)$product['price_php'];
              ?>
            <tr data-row data-search="<?= $e($lower($product['name'] . ' ' . $product['occasion'] . ' ' . $product['tag'] . ' ' . $product['flower_type'])) ?>">
              <td><img class="ap-thumb" src="<?= $e(isSiteImagePath((string)$product['image_path']) ? $product['image_path'] : 'images/peony.jpg') ?>" alt="" width="56" height="56" loading="lazy" /></td>
              <td class="ap-name"><?= $e($product['name']) ?></td>
              <td><?= $e(catalogOccasionLabel((string)$product['occasion'])) ?></td>
              <td><?= $e($money($product['price_php'])) ?></td>
              <td><?php if ($onSale): ?><span class="ap-chip ap-chip-sale"><?= $e($money($product['sale_price_php'])) ?></span><?php else: ?><span class="ap-muted">—</span><?php endif; ?></td>
              <td><?= $product['stock_quantity'] === null ? '<span class="ap-muted">Not tracked</span>' : (int)$product['stock_quantity'] ?></td>
              <td><span class="ap-chip ap-chip-<?= $e($statusClass) ?>"><?= $e($statusLabel) ?></span></td>
              <td class="ap-actions"><button type="button" class="ap-btn ap-btn-ghost" data-open-product="<?= (int)$product['id'] ?>">Edit</button></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="ap-empty" data-empty <?= $products ? 'hidden' : '' ?>><?= $products ? 'No bouquets match your search.' : 'No bouquets yet. Use Add bouquet to create the first one.' ?></p>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="inventory" data-view data-no-search aria-labelledby="inventoryDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="inventoryDeniedTitle">Inventory</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Categories -->
    <?php if ($can['products']): ?>
    <section class="ad-view" id="categories" data-view aria-labelledby="categoriesTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="categoriesTitle">Categories</h1>
          <p class="ad-lede">Rename, show or hide the occasions shoppers can browse by.</p>
        </div>
        <div class="ad-head-actions">
          <a class="ap-btn ap-btn-ghost" href="admin_categories.php">Assign products</a>
        </div>
      </header>
      <section class="ad-panel" aria-labelledby="addCategoryTitle">
        <h2 id="addCategoryTitle">Add a category</h2>
        <form method="post" action="admin.php#categories" class="ad-inline" style="margin-top:.6rem">
          <?= $csrfField ?>
          <input type="hidden" name="action" value="category" />
          <input type="hidden" name="do" value="add" />
          <label class="ap-sr-only" for="newCategory">Category name</label>
          <input type="text" id="newCategory" name="name" maxlength="50" required placeholder="Category name" autocomplete="off" />
          <button type="submit" class="ap-btn ap-btn-primary">Add category</button>
        </form>
      </section>
      <div class="ap-table-wrap">
        <table class="ap-table">
          <thead><tr><th scope="col">Category</th><th scope="col">Bouquets</th><th scope="col">Shown in store</th><th scope="col">Actions</th></tr></thead>
          <tbody>
          <?php foreach ($categories as $category):
              $cid = (int)$category['id'];
              $total = (int)$category['total'];
              $visible = (int)$category['is_visible'] === 1;
              ?>
            <tr data-row data-search="<?= $e($lower($category['name'])) ?>">
              <td>
                <form method="post" action="admin.php#categories" class="ad-inline">
                  <?= $csrfField ?>
                  <input type="hidden" name="action" value="category" />
                  <input type="hidden" name="do" value="rename" />
                  <input type="hidden" name="id" value="<?= $cid ?>" />
                  <label class="ap-sr-only" for="cat-<?= $cid ?>">Name of <?= $e($category['name']) ?></label>
                  <input type="text" id="cat-<?= $cid ?>" name="name" maxlength="50" required value="<?= $e($category['name']) ?>" autocomplete="off" />
                  <button type="submit" class="ap-btn ap-btn-ghost ad-btn-sm">Rename</button>
                </form>
              </td>
              <td><?= $total ?></td>
              <td>
                <form method="post" action="admin.php#categories" class="ad-inline">
                  <?= $csrfField ?>
                  <input type="hidden" name="action" value="category" />
                  <input type="hidden" name="do" value="toggle" />
                  <input type="hidden" name="id" value="<?= $cid ?>" />
                  <span class="ap-chip <?= $visible ? 'ap-chip-available' : 'ap-chip-hidden' ?>"><?= $visible ? 'Visible' : 'Hidden' ?></span>
                  <button type="submit" class="ap-btn ap-btn-ghost ad-btn-sm"><?= $visible ? 'Hide' : 'Show' ?></button>
                </form>
              </td>
              <td class="ap-actions">
                <form method="post" action="admin.php#categories" data-confirm="Delete the category “<?= $e($category['name']) ?>”?">
                  <?= $csrfField ?>
                  <input type="hidden" name="action" value="category" />
                  <input type="hidden" name="do" value="delete" />
                  <input type="hidden" name="id" value="<?= $cid ?>" />
                  <?php if ($total > 0): ?>
                    <button type="button" class="ap-btn am-btn-delete" aria-disabled="true" title="Move its bouquets to another category first">Delete</button>
                  <?php else: ?>
                    <button type="submit" class="ap-btn am-btn-delete">Delete</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="ap-empty" data-empty <?= $categories ? 'hidden' : '' ?>><?= $categories ? 'No categories match your search.' : 'No categories yet. Add one above.' ?></p>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="categories" data-view data-no-search aria-labelledby="categoriesDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="categoriesDeniedTitle">Categories</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Orders -->
    <?php if ($can['view_orders']): ?>
    <section class="ad-view" id="orders" data-view aria-labelledby="ordersTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="ordersTitle">Orders</h1>
          <p class="ad-lede">Confirm payments and move orders forward. Customers are emailed when status changes.</p>
        </div>
        <div class="ad-head-actions">
          <form method="get" action="admin.php#orders" class="ad-inline">
            <label class="ap-sr-only" for="orderLookup">Order number</label>
            <input type="search" id="orderLookup" name="order" maxlength="32" placeholder="Find an order number" value="<?= $e($orderNumber) ?>" style="padding:.5rem .8rem;border:1px solid #c9bfc2;border-radius:10px;font:inherit" />
            <button type="submit" class="ap-btn ap-btn-ghost">Find</button>
            <?php if ($orderNumber !== ''): ?><a class="ap-btn ap-btn-ghost" href="admin.php#orders">Show all</a><?php endif; ?>
          </form>
          <a class="ap-btn ap-btn-ghost" href="admin_orders.php">Open Orders page</a>
        </div>
      </header>
      <div class="ap-table-wrap">
        <table class="ap-table" style="min-width:60rem">
          <thead>
            <tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Schedule</th>
              <th scope="col">Payment</th><th scope="col">Status</th><th scope="col">Total</th></tr>
          </thead>
          <tbody>
          <?php foreach ($orders as $o):
              $oid = (int)$o['id'];
              $status = (string)$o['status'];
              $fulfillment = $o['fulfillment'] ?? 'Delivery';
              $schedule = $orderSchedule($o);
              $nextStatus = adminNextOrderStatus($status);
              $payMoves = ($status === 'Cancelled' || !$can['manage_orders']) ? [] : ($paymentMoves[$o['payment_status']] ?? []);
              $payLabel = $o['payment_status'] === 'Pending' ? 'Unpaid' : $o['payment_status'];
              ?>
            <tr data-row data-search="<?= $e($lower($o['order_number'] . ' ' . $o['customer_name'] . ' ' . $o['payment_method'] . ' ' . $o['items'])) ?>">
              <td><strong><?= $e($o['order_number']) ?></strong><br><small class="ap-muted"><?= $e(substr((string)$o['created_at'], 0, 10)) ?></small></td>
              <td class="ap-name"><?= $e($o['customer_name']) ?></td>
              <td><?= $e($o['items'] ?? '') ?></td>
              <td><?= $e($fulfillment) ?><br><em class="ap-muted"><?= $e($schedule !== '' ? $schedule : 'Schedule pending') ?></em></td>
              <td>
                <span class="ap-chip ap-chip-<?= $e(strtolower($payLabel)) ?>"><?= $e($payLabel) ?></span>
                <small class="ap-muted"><br><?= $e($o['payment_method']) ?></small>
                <?php if ($payMoves): ?>
                  <div class="ad-inline-stack" style="margin-top:.4rem">
                    <?php foreach ($payMoves as $move): ?>
                      <form method="post" action="<?= $e($ordersUrl) ?>"<?= $move === 'Paid' ? ' data-confirm="Confirm that payment for ' . $e($o['order_number']) . ' has been received?"' : '' ?>>
                        <?= $csrfField ?>
                        <input type="hidden" name="action" value="update_payment" />
                        <input type="hidden" name="id" value="<?= $oid ?>" />
                        <input type="hidden" name="current_payment" value="<?= $e($o['payment_status']) ?>" />
                        <input type="hidden" name="payment_status" value="<?= $e($move) ?>" />
                        <button type="submit" class="ap-btn <?= $move === 'Paid' ? 'am-pay-btn' : 'ap-btn-ghost' ?> ad-btn-sm"><?= $e($paymentLabels[$move]) ?></button>
                      </form>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <?php $chip = $status === 'Delivered' ? 'delivered' : ($status === 'Cancelled' ? 'cancelled' : 'progress'); ?>
                <span class="ap-chip <?= $chip === 'progress' ? 'ad-chip-progress' : 'ap-chip-' . $chip ?>"><?= $e($orderStatusText($status, $fulfillment)) ?></span>
                <?php if ($nextStatus !== null && $can['manage_orders']): ?>
                  <form method="post" action="<?= $e($ordersUrl) ?>" style="margin-top:.4rem" data-confirm="Mark order <?= $e($o['order_number']) ?> as <?= $e(checkoutStatusLabel($nextStatus, $fulfillment)) ?>? The customer is emailed.">
                    <?= $csrfField ?>
                    <input type="hidden" name="action" value="advance_order" />
                    <input type="hidden" name="id" value="<?= $oid ?>" />
                    <input type="hidden" name="current_status" value="<?= $e($status) ?>" />
                    <button type="submit" class="ap-btn am-btn-sage ad-btn-sm">Mark <?= $e(checkoutStatusLabel($nextStatus, $fulfillment)) ?></button>
                  </form>
                <?php endif; ?>
              </td>
              <td><?= $e($money($o['total_php'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="ap-empty" data-empty <?= $orders ? 'hidden' : '' ?>><?= $orders ? 'No orders match your search.' : ($orderNumber !== '' ? 'No order has that number.' : 'No orders yet. New orders appear here after checkout.') ?></p>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="orders" data-view data-no-search aria-labelledby="ordersDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="ordersDeniedTitle">Orders</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Website settings -->
    <?php if ($can['content']): ?>
    <section class="ad-view" id="website" data-view aria-labelledby="websiteTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="websiteTitle">Website</h1>
          <p class="ad-lede">Edit the text, images, colors and layout shoppers see. Saved changes show on the store right away.</p>
        </div>
      </header>
      <section class="ad-panel" aria-labelledby="appearanceTitle">
        <h2 id="appearanceTitle">Theme Appearance</h2>
        <p class="ap-hint">Choose how this dashboard looks. It is saved on this device and does not change what shoppers see.</p>
        <fieldset class="ad-theme-opts">
          <legend class="ap-sr-only">Theme</legend>
          <label class="ad-theme-opt ad-theme-opt--light">
            <input type="radio" name="adminTheme" value="light" />
            <span class="ad-theme-card">
              <span class="ad-theme-preview" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ad-theme-row">
                <span class="ad-theme-dot" aria-hidden="true"></span>
                <span class="ad-theme-icon"><?= adminIcon('sun') ?></span>
                <span class="ad-theme-name">Light</span>
              </span>
            </span>
          </label>
          <label class="ad-theme-opt ad-theme-opt--dark">
            <input type="radio" name="adminTheme" value="dark" />
            <span class="ad-theme-card">
              <span class="ad-theme-preview" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ad-theme-row">
                <span class="ad-theme-dot" aria-hidden="true"></span>
                <span class="ad-theme-icon"><?= adminIcon('moon') ?></span>
                <span class="ad-theme-name">Dark</span>
              </span>
            </span>
          </label>
          <label class="ad-theme-opt ad-theme-opt--system">
            <input type="radio" name="adminTheme" value="system" />
            <span class="ad-theme-card">
              <span class="ad-theme-preview" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ad-theme-row">
                <span class="ad-theme-dot" aria-hidden="true"></span>
                <span class="ad-theme-icon"><?= adminIcon('monitor') ?></span>
                <span class="ad-theme-name">Match my device</span>
              </span>
            </span>
          </label>
        </fieldset>
      </section>
      <datalist id="imageChoices"><?php foreach ($images as $image): ?><option value="<?= $e($image) ?>"></option><?php endforeach; ?></datalist>
      <form method="post" action="admin.php#website">
        <?= $csrfField ?>
        <input type="hidden" name="action" value="settings" />
        <?php $firstGroup = true; foreach ($settingGroups as $group => $defs): ?>
          <details class="ad-group"<?= $firstGroup ? ' open' : '' ?>>
            <summary><?= $e($group) ?> <small><?= count($defs) ?> <?= count($defs) === 1 ? 'setting' : 'settings' ?></small></summary>
            <div class="ad-fields">
              <?php foreach ($defs as $key => $def):
                  $type = $def['type'];
                  $value = (string)($settingsForm[$key] ?? $def['default']);
                  $name = 'settings[' . $key . ']';
                  $fid = 'set-' . $key;
                  $wide = $type === 'textarea';
                  ?>
                <div class="ad-field<?= $wide ? ' ad-field-wide' : '' ?>">
                  <label for="<?= $e($fid) ?>"><?= $e($def['label']) ?></label>
                  <?php if ($type === 'textarea'): ?>
                    <textarea id="<?= $e($fid) ?>" name="<?= $e($name) ?>" rows="3" maxlength="2000"><?= $e($value) ?></textarea>
                  <?php elseif ($type === 'select'): ?>
                    <select id="<?= $e($fid) ?>" name="<?= $e($name) ?>" required>
                      <?php foreach ($def['options'] as $optionValue => $optionLabel): ?>
                        <option value="<?= $e($optionValue) ?>"<?= (string)$optionValue === $value ? ' selected' : '' ?>><?= $e($optionLabel) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php elseif ($type === 'color'): ?>
                    <input type="color" id="<?= $e($fid) ?>" name="<?= $e($name) ?>" value="<?= $e($value) ?>" required />
                  <?php elseif ($type === 'image'): ?>
                    <input type="text" id="<?= $e($fid) ?>" name="<?= $e($name) ?>" list="imageChoices" maxlength="255" required value="<?= $e($value) ?>" autocomplete="off" />
                    <span class="ap-hint">Pick a file from the images folder or paste an HTTPS link.</span>
                  <?php elseif ($type === 'url'): ?>
                    <input type="url" id="<?= $e($fid) ?>" name="<?= $e($name) ?>" maxlength="255" value="<?= $e($value) ?>" placeholder="https://" />
                  <?php elseif ($type === 'money'): ?>
                    <input type="text" id="<?= $e($fid) ?>" name="<?= $e($name) ?>" inputmode="decimal" maxlength="11" required value="<?= $e($value) ?>" />
                  <?php else: ?>
                    <input type="text" id="<?= $e($fid) ?>" name="<?= $e($name) ?>" maxlength="255" value="<?= $e($value) ?>" />
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </details>
          <?php $firstGroup = false; ?>
        <?php endforeach; ?>
        <div class="ad-savebar"><button type="submit" class="ap-btn ap-btn-primary">Save website settings</button></div>
      </form>
    </section>
    <?php else: ?>
    <section class="ad-view" id="website" data-view data-no-search aria-labelledby="websiteDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="websiteDeniedTitle">Website</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Checkout settings -->
    <?php if ($can['manage_orders']): ?>
    <section class="ad-view" id="checkout-settings" data-view aria-labelledby="checkoutTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="checkoutTitle">Checkout settings</h1>
          <p class="ad-lede">Manage promo codes, days the shop is closed, and how many orders each time slot can take.</p>
        </div>
      </header>
      <div class="ad-grid">
        <section class="ad-panel" aria-labelledby="promoTitle">
          <h2 id="promoTitle">Promo codes</h2>
          <form method="post" action="admin.php#checkout-settings" class="ad-inline" style="margin-top:.6rem">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="checkout_promo" />
            <label class="ap-sr-only" for="promoCode">Promo code</label>
            <input type="text" id="promoCode" name="code" maxlength="32" required placeholder="Code, e.g. SPRING10" autocomplete="off" />
            <label class="ap-sr-only" for="promoPercent">Percent off</label>
            <input type="number" id="promoPercent" name="percent" min="1" max="100" required placeholder="%" />
            <label class="ad-check"><input type="checkbox" name="active" value="1" checked /> Active</label>
            <button type="submit" class="ap-btn ap-btn-primary ad-btn-sm">Save code</button>
          </form>
          <?php if (!$promoCodes): ?>
            <p class="ap-muted" style="margin-top:1rem">No promo codes yet. Add one above.</p>
          <?php else: ?>
            <ul class="ad-attn">
              <?php foreach ($promoCodes as $index => $promo): ?>
                <li style="padding:.6rem 0">
                  <form method="post" action="admin.php#checkout-settings" class="ad-inline">
                    <?= $csrfField ?>
                    <input type="hidden" name="action" value="checkout_promo" />
                    <input type="hidden" name="code" value="<?= $e($promo['code']) ?>" />
                    <strong style="flex:1 1 7rem"><?= $e($promo['code']) ?></strong>
                    <label class="ap-sr-only" for="pp-<?= $index ?>">Percent off for <?= $e($promo['code']) ?></label>
                    <input type="number" id="pp-<?= $index ?>" name="percent" min="1" max="100" required value="<?= (int)$promo['percent_off'] ?>" />
                    <span>% off</span>
                    <label class="ad-check"><input type="checkbox" name="active" value="1"<?= (int)$promo['is_active'] ? ' checked' : '' ?> /> Active</label>
                    <button type="submit" class="ap-btn ap-btn-ghost ad-btn-sm">Save</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="ad-panel" aria-labelledby="blackoutTitle">
          <h2 id="blackoutTitle">Closed dates</h2>
          <form method="post" action="admin.php#checkout-settings" class="ad-inline" style="margin-top:.6rem">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="checkout_blackout" />
            <input type="hidden" name="blocked" value="1" />
            <label class="ap-sr-only" for="blackoutDate">Date to close</label>
            <input type="date" id="blackoutDate" name="date" min="<?= $e($today) ?>" required />
            <button type="submit" class="ap-btn ap-btn-primary ad-btn-sm">Close this date</button>
          </form>
          <?php if (!$upcomingBlackouts): ?>
            <p class="ap-muted" style="margin-top:1rem">No upcoming closed dates. Shoppers can order for any day.</p>
          <?php else: ?>
            <ul class="ad-attn">
              <?php foreach ($upcomingBlackouts as $date): ?>
                <li style="padding:.6rem 0">
                  <form method="post" action="admin.php#checkout-settings" class="ad-inline" style="justify-content:space-between">
                    <?= $csrfField ?>
                    <input type="hidden" name="action" value="checkout_blackout" />
                    <input type="hidden" name="blocked" value="0" />
                    <input type="hidden" name="date" value="<?= $e($date) ?>" />
                    <strong><?= $e($date) ?></strong>
                    <button type="submit" class="ap-btn ap-btn-ghost ad-btn-sm">Reopen</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

        <section class="ad-panel" aria-labelledby="capacityTitle">
          <h2 id="capacityTitle">Time slot capacity</h2>
          <p class="ap-hint">Each slot takes 10 orders unless you set a different number for that date.</p>
          <form method="post" action="admin.php#checkout-settings" class="ad-inline" style="margin-top:.6rem">
            <?= $csrfField ?>
            <input type="hidden" name="action" value="checkout_capacity" />
            <label class="ap-sr-only" for="capDate">Date</label>
            <input type="date" id="capDate" name="date" min="<?= $e($today) ?>" required />
            <label class="ap-sr-only" for="capSlot">Time slot</label>
            <select id="capSlot" name="slot" required>
              <?php foreach (CHECKOUT_SLOTS as $code => $label): ?><option value="<?= $e($code) ?>"><?= $e($label) ?></option><?php endforeach; ?>
            </select>
            <label class="ap-sr-only" for="capAmount">Orders allowed</label>
            <input type="number" id="capAmount" name="capacity" min="0" max="500" required placeholder="Orders" />
            <button type="submit" class="ap-btn ap-btn-primary ad-btn-sm">Save capacity</button>
          </form>
          <?php if ($customSlots): ?>
            <div class="ap-table-wrap" style="box-shadow:none;border-radius:0;margin-top:.75rem">
              <table class="ap-table" style="min-width:0">
                <thead><tr><th scope="col">Date</th><th scope="col">Time slot</th><th scope="col">Orders allowed</th></tr></thead>
                <tbody>
                <?php foreach ($customSlots as $slot): ?>
                  <tr><td><?= $e($slot['fulfillment_date']) ?></td><td><?= $e(CHECKOUT_SLOTS[$slot['slot_code']] ?? $slot['slot_code']) ?></td><td><?= (int)$slot['capacity'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="checkout-settings" data-view data-no-search aria-labelledby="checkout-settingsDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="checkout-settingsDeniedTitle">Checkout settings</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Reviews -->
    <?php if ($can['reviews_messages']): ?>
    <section class="ad-view" id="reviews" data-view aria-labelledby="reviewsTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="reviewsTitle">Reviews</h1>
          <p class="ad-lede">Customer reviews appear on the homepage only after you publish them. Reviews waiting for approval are listed first.</p>
        </div>
      </header>
      <div class="ap-table-wrap">
        <table class="ap-table ad-table-flat">
          <thead><tr><th scope="col">Customer</th><th scope="col">Rating</th><th scope="col">Review</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
          <tbody>
          <?php foreach ($reviews as $review): $approved = (int)$review['is_approved'] === 1; ?>
            <tr data-row data-search="<?= $e($lower($review['display_name'] . ' ' . $review['comment'])) ?>">
              <td class="ap-name"><?= $e($review['display_name']) ?></td>
              <td><span class="ad-stars"><?= (int)$review['rating'] ?>/5</span></td>
              <td class="ad-message"><?= $e($review['comment']) ?></td>
              <td><span class="ap-chip <?= $approved ? 'ap-chip-available' : 'ap-chip-hidden' ?>"><?= $approved ? 'Published' : 'Waiting' ?></span></td>
              <td>
                <form method="post" action="admin.php#reviews">
                  <?= $csrfField ?>
                  <input type="hidden" name="action" value="review" />
                  <input type="hidden" name="id" value="<?= (int)$review['id'] ?>" />
                  <input type="hidden" name="visible" value="<?= $approved ? '0' : '1' ?>" />
                  <button type="submit" class="ap-btn <?= $approved ? 'ap-btn-ghost' : 'am-btn-sage' ?> ad-btn-sm"><?= $approved ? 'Hide review' : 'Publish review' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="ap-empty" data-empty <?= $reviews ? 'hidden' : '' ?>><?= $reviews ? 'No reviews match your search.' : 'No reviews yet. Signed-in customers can write one from the homepage.' ?></p>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="reviews" data-view data-no-search aria-labelledby="reviewsDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="reviewsDeniedTitle">Reviews</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Messages -->
    <?php if ($can['reviews_messages']): ?>
    <section class="ad-view" id="messages" data-view aria-labelledby="messagesTitle" hidden>
      <header class="ad-head">
        <div>
          <h1 id="messagesTitle">Messages</h1>
          <p class="ad-lede">Showing the latest <?= count($messages) ?> of <?= (int)$messageCount ?> messages from the contact form.</p>
        </div>
      </header>
      <div class="ap-table-wrap">
        <table class="ap-table ad-table-flat">
          <thead><tr><th scope="col">Received</th><th scope="col">From</th><th scope="col">Topic</th><th scope="col">Message</th></tr></thead>
          <tbody>
          <?php foreach ($messages as $message): ?>
            <tr data-row data-search="<?= $e($lower($message['name'] . ' ' . $message['email'] . ' ' . $message['inquiry_type'] . ' ' . $message['message'])) ?>">
              <td><?= $e(substr((string)$message['created_at'], 0, 16)) ?></td>
              <td class="ap-name"><?= $e($message['name']) ?><?php if (!empty($message['email'])): ?><br><a class="ap-muted" href="mailto:<?= $e($message['email']) ?>"><?= $e($message['email']) ?></a><?php else: ?><br><small class="ap-muted">No email given</small><?php endif; ?></td>
              <td><?= $e($message['inquiry_type']) ?></td>
              <td class="ad-message"><?= $e($message['message']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="ap-empty" data-empty <?= $messages ? 'hidden' : '' ?>><?= $messages ? 'No messages match your search.' : 'No messages yet. Contact form messages appear here.' ?></p>
      </div>
    </section>
    <?php else: ?>
    <section class="ad-view" id="messages" data-view data-no-search aria-labelledby="messagesDeniedTitle" hidden>
      <div class="ad-placeholder" role="status"><h1 id="messagesDeniedTitle">Messages</h1><p>Your account does not have permission to view this section. Ask a Super Admin if you need access.</p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Dashboard</a></div></div>
    </section>
    <?php endif; ?>

    <!-- Sales and Reports -->
    <section class="ad-view" id="sales" data-view data-no-search aria-labelledby="salesTitle" hidden>
      <?php if (!$canViewSales): ?>
        <div class="ad-placeholder" role="status"><h1 id="salesTitle">Sales and Reports</h1><p>Your account does not have permission to view sales reports.</p></div>
      <?php else: ?>
      <header class="ad-head">
        <div>
          <h1 id="salesTitle">Sales and Reports</h1>
          <p class="ad-lede">Sales, payment methods, best sellers and discounts for the dates you choose.</p>
        </div>
      </header>

      <form class="ad-panel sr-filters" method="get" action="admin.php#sales">
        <label class="ad-field">From
          <input type="date" name="sales_from" value="<?= $e($salesFilters['from']) ?>" required />
        </label>
        <label class="ad-field">To
          <input type="date" name="sales_to" value="<?= $e($salesFilters['to']) ?>" required />
        </label>
        <label class="ad-field">Bouquet
          <select name="sales_product">
            <option value="">All bouquets</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= (int)$p['id'] ?>"<?= $salesFilters['product'] === (int)$p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="ad-field">Category
          <select name="sales_category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $e($c['name']) ?>"<?= $salesFilters['category'] === (string)$c['name'] ? ' selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="ad-field">Payment method
          <select name="sales_payment">
            <option value="">All methods</option>
            <?php foreach (SALES_PAYMENT_METHODS as $method): ?>
              <option value="<?= $e($method) ?>"<?= $salesFilters['payment'] === $method ? ' selected' : '' ?>><?= $e($method) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="ad-field">Orders to include
          <select name="sales_status">
            <?php foreach (SALES_STATUS_FILTERS as $value => $label): ?>
              <option value="<?= $e($value) ?>"<?= $salesFilters['status'] === $value ? ' selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="sr-filter-actions">
          <button type="submit" class="ap-btn ap-btn-primary">Apply filters</button>
          <a class="ap-btn ap-btn-ghost" href="admin.php#sales">Reset</a>
        </div>
      </form>

      <p class="ap-hint" role="status">
        <?= (int)$salesTotals['orders'] ?> <?= $salesTotals['orders'] === 1 ? 'order' : 'orders' ?> from <?= $e($sales['range_label']) ?>.
        Cancelled orders are not counted. Delivery fees are not included.
        <?php if ($sales['capped']): ?>Reports cover up to one year, so the start date was moved.<?php endif; ?>
      </p>

      <dl class="ad-metrics">
        <div><dt>Gross sales</dt><dd><?= $e($salesMoney($salesTotals['gross'])) ?></dd><?= $salesChange($sales['gross_change']) ?></div>
        <div><dt>Net sales</dt><dd><?= $e($salesMoney($salesTotals['net'])) ?></dd><?= $salesChange($sales['net_change']) ?></div>
        <div><dt>Orders with a discount</dt><dd><?= $e(number_format($sales['discounted_pct'], 1)) ?>%</dd>
          <span class="sr-delta"><?= (int)$salesTotals['discounted_orders'] ?> of <?= (int)$salesTotals['orders'] ?> orders</span></div>
        <div><dt>Top payment method</dt><dd><?= $e($sales['top_payment'] ?? 'None yet') ?></dd>
          <span class="sr-delta"><?= $sales['top_payment'] === null ? 'No orders in this period' : (int)$sales['top_payment_pct'] . '% of orders' ?></span></div>
      </dl>

      <?php if ($salesTotals['orders'] === 0): ?>
        <section class="ad-panel">
          <p class="ap-muted">No orders match these filters. Try a wider date range<?= $salesFilters['status'] === 'paid' ? ', or include orders that are still awaiting payment' : '' ?>.</p>
        </section>
      <?php else: ?>
        <section class="ad-panel" aria-labelledby="trendTitle">
          <h2 id="trendTitle">Net sales over time</h2>
          <div class="sr-trend" role="img" aria-label="Net sales over time, highest <?= $e($salesMoney($salesTrendMax)) ?>">
            <?php foreach ($sales['trend'] as $point): ?>
              <span class="sr-trend-col" title="<?= $e($point['label'] . ': ' . $salesMoney($point['net'])) ?>">
                <span class="sr-trend-bar" style="height:<?= $point['net'] > 0 ? max(3, (int)round($point['net'] / $salesTrendMax * 100)) : 0 ?>%"></span>
              </span>
            <?php endforeach; ?>
          </div>
          <p class="sr-trend-axis"><span><?= $e($sales['trend'][0]['label'] ?? '') ?></span><span><?= $e(end($sales['trend'])['label'] ?? '') ?></span></p>
        </section>

        <div class="ad-grid">
          <section class="ad-panel" aria-labelledby="catTitle">
            <h2 id="catTitle">Net sales by category</h2>
            <?php $salesBars($sales['by_category'], $salesMoney); ?>
          </section>
          <section class="ad-panel" aria-labelledby="payTitle">
            <h2 id="payTitle">Net sales by payment method</h2>
            <?php $salesBars($sales['by_payment'], $salesMoney); ?>
          </section>
        </div>

        <section class="ad-panel" aria-labelledby="unitsTitle">
          <h2 id="unitsTitle">Units sold at regular price and on sale</h2>
          <div class="ap-table-wrap" style="box-shadow:none;border-radius:0">
            <table class="ap-table" style="min-width:0">
              <thead><tr><th scope="col">Category</th><th scope="col">Regular price</th><th scope="col">On sale</th></tr></thead>
              <tbody>
              <?php foreach ($sales['category_units'] as $category => $units): ?>
                <tr><td><?= $e($category) ?></td><td><?= (int)$units['regular'] ?></td><td><?= (int)$units['sale'] ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="ad-panel" aria-labelledby="bestSalesTitle">
          <h2 id="bestSalesTitle">Best sellers</h2>
          <div class="ap-table-wrap" style="box-shadow:none;border-radius:0">
            <table class="ap-table" style="min-width:0">
              <thead><tr><th scope="col">Rank</th><th scope="col">Bouquet</th><th scope="col">Category</th><th scope="col">Units sold</th><th scope="col">Net sales</th></tr></thead>
              <tbody>
              <?php foreach ($sales['best_sellers'] as $rank => $best): ?>
                <tr>
                  <td><?= $rank + 1 ?></td>
                  <td class="ap-name"><?= $e($best['name']) ?></td>
                  <td><?= $e($best['category']) ?></td>
                  <td><?= (int)$best['units'] ?></td>
                  <td><?= $e($salesMoney($best['net'])) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="ad-panel" aria-labelledby="discTitle">
          <h2 id="discTitle">Sale price performance</h2>
          <?php if (!$sales['sale_products']): ?>
            <p class="ap-muted">No bouquets were sold at a sale price in this period.</p>
          <?php else: ?>
            <div class="ap-table-wrap" style="box-shadow:none;border-radius:0">
              <table class="ap-table" style="min-width:0">
                <thead><tr><th scope="col">Bouquet</th><th scope="col">Regular price</th><th scope="col">Sale price</th><th scope="col">Units sold</th><th scope="col">Discount given</th><th scope="col">Net sales</th></tr></thead>
                <tbody>
                <?php foreach ($sales['sale_products'] as $row): ?>
                  <tr>
                    <td class="ap-name"><?= $e($row['name']) ?></td>
                    <td><?= $e($salesMoney($row['regular'])) ?></td>
                    <td><?= $e($salesMoney($row['sale'])) ?></td>
                    <td><?= (int)$row['units'] ?></td>
                    <td><?= $e($salesMoney($row['discount'])) ?></td>
                    <td><?= $e($salesMoney($row['net'])) ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="ad-panel" aria-labelledby="promoTitle">
          <h2 id="promoTitle">Promo code performance</h2>
          <?php if (!$sales['promo_codes']): ?>
            <p class="ap-muted">No promo codes were used in this period.</p>
          <?php else: ?>
            <div class="ap-table-wrap" style="box-shadow:none;border-radius:0">
              <table class="ap-table" style="min-width:0">
                <thead><tr><th scope="col">Promo code</th><th scope="col">Orders</th><th scope="col">Discount given</th><th scope="col">Net sales</th></tr></thead>
                <tbody>
                <?php foreach ($sales['promo_codes'] as $row): ?>
                  <tr>
                    <td class="ap-name"><?= $e($row['code']) ?></td>
                    <td><?= (int)$row['orders'] ?></td>
                    <td><?= $e($salesMoney($row['discount'])) ?></td>
                    <td><?= $e($salesMoney($row['net'])) ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="ap-hint">Promo discounts are shared across the bouquets in each order. With a bouquet or category filter on, you see only that share.</p>
          <?php endif; ?>
        </section>
      <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- Content and Promotions -->
    <section class="ad-view" id="content" data-view data-no-search aria-labelledby="contentTitle" hidden>
      <?php if ($content === null): ?>
        <div class="ad-placeholder" role="status"><h1 id="contentTitle">Content and Promotions</h1><p>Your account does not have permission to edit content and promotions.</p></div>
      <?php elseif (!$content['ready']): ?>
        <div class="ad-placeholder" role="status"><h1 id="contentTitle">Content and Promotions</h1><p>The database needs one more update before this page can be used. Run <code>database/postgresql/admin_upgrade.sql</code> in pgAdmin or psql, then reload.</p></div>
      <?php else:
        $contentBannerSrc = $content['banner_image'] !== '' && is_file(BLOOMCO_PUBLIC . '/' . $content['banner_image']) ? $content['banner_image'] : '';
        $contentToday = checkoutNow()->format('Y-m-d');
      ?>
      <header class="ad-head">
        <div>
          <h1 id="contentTitle">Content and Promotions</h1>
          <p class="ad-lede">Banners, delivery fees, promo codes, site pages and greeting cards in one place.</p>
        </div>
        <div class="ad-head-actions">
          <button type="submit" form="contentForm" class="ap-btn ap-btn-primary">Save All Changes</button>
        </div>
      </header>

      <form id="contentForm" method="post" action="admin.php#content" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
        <input type="hidden" name="action" value="content_save" />
      </form>

      <div class="ct-grid">
        <div class="ct-col">
          <section class="ad-panel" aria-labelledby="ctBannerTitle">
            <h2 id="ctBannerTitle">Home Banners and Seasonal Messages</h2>
            <div class="ct-banner" id="ctBannerPreview">
              <img src="<?= $contentBannerSrc !== '' ? storeAsset($contentBannerSrc) : '' ?>" alt="Current homepage banner"<?= $contentBannerSrc === '' ? ' hidden' : '' ?> />
              <span class="ct-banner-empty"<?= $contentBannerSrc !== '' ? ' hidden' : '' ?>>No banner image yet</span>
              <p class="ct-banner-text" id="ctBannerText"><?= $e($content['headline']) ?></p>
            </div>
            <div class="ct-banner-actions">
              <label class="ap-btn ap-btn-ghost ct-file">Replace Banner
                <input type="file" name="banner" id="ctBannerFile" form="contentForm" accept="image/jpeg,image/png,image/webp" class="ap-sr-only" />
              </label>
              <span class="ap-hint" id="ctBannerName">JPG, PNG or WebP, up to 3 MB.</span>
            </div>
            <label class="ad-field">Headline
              <input type="text" name="banner_headline" id="ctHeadline" form="contentForm" maxlength="<?= CONTENT_HEADLINE_MAX ?>" value="<?= $e($content['headline']) ?>" placeholder="Fresh blooms for every season" />
            </label>
            <div class="ct-switch-row">
              <span id="ctBannerSwitchLabel">Seasonal Announcement Banner</span>
              <label class="ct-switch"><input type="checkbox" name="banner_active" value="1" form="contentForm" aria-labelledby="ctBannerSwitchLabel"<?= $content['banner_active'] ? ' checked' : '' ?> /><i aria-hidden="true"></i><b>Active</b></label>
            </div>
          </section>

          <section class="ad-panel" aria-labelledby="ctDeliveryTitle">
            <h2 id="ctDeliveryTitle">Delivery Fees &amp; Time Slots</h2>
            <div class="ct-two">
              <label class="ad-field">Delivery Fee (&#8369;)
                <input type="text" inputmode="decimal" name="delivery_fee" form="contentForm" value="<?= $e($content['fee']) ?>" required />
              </label>
              <label class="ad-field">Free Delivery Threshold (&#8369;)
                <input type="text" inputmode="decimal" name="free_threshold" form="contentForm" value="<?= $e($content['threshold']) ?>" required />
              </label>
            </div>
            <p class="ap-hint">Set the threshold to 0 to always charge the delivery fee. Pickup is always free.</p>
            <div class="ct-slots">
              <div class="ct-slots-head">
                <span id="ctSlotsLabel">Delivery Time Slots</span>
                <button type="button" class="am-icon-btn ct-icon-btn" id="ctSlotsEdit" aria-expanded="false" aria-controls="ctSlotsEditor" aria-label="Edit delivery time slots">
                  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                </button>
              </div>
              <ul class="ct-chips" id="ctSlotChips" aria-labelledby="ctSlotsLabel">
                <?php foreach ($content['slots'] as $slotCode): if (!preg_match('/\A\d\d:\d\d-\d\d:\d\d\z/', $slotCode)) continue; ?><li><?= $e(contentSlotLabel($slotCode)) ?></li><?php endforeach; ?>
              </ul>
              <input type="hidden" name="slots" id="ctSlotsValue" form="contentForm" value="<?= $e(implode(',', $content['slots'])) ?>" />
              <div class="ct-slot-editor" id="ctSlotsEditor" hidden>
                <div id="ctSlotRows"></div>
                <button type="button" class="ap-btn ap-btn-ghost" id="ctSlotAdd">+ Add slot</button>
                <p class="ap-hint">Up to <?= CONTENT_SLOT_LIMIT ?> slots. Orders already placed keep the time they booked.</p>
              </div>
            </div>
          </section>
        </div>

        <div class="ct-col">
          <section class="ad-panel" aria-labelledby="ctPromoTitle">
            <div class="ct-title-row">
              <h2 id="ctPromoTitle">Promo and Discount Codes</h2>
              <button type="button" class="ap-btn ap-btn-primary" data-ct-open="ctPromoDialog">+ Create Promo</button>
            </div>
            <div class="ap-table-wrap ct-table">
              <table class="ap-table">
                <thead><tr><th scope="col">Code</th><th scope="col">Discount</th><th scope="col">Expiry</th><th scope="col">Active</th><th scope="col"><span class="ap-sr-only">Delete</span></th></tr></thead>
                <tbody>
                <?php if ($content['promos'] === []): ?>
                  <tr><td colspan="5">No promo codes yet. Use Create Promo to add one.</td></tr>
                <?php endif; ?>
                <?php foreach ($content['promos'] as $promo):
                  $expired = $promo['expires_on'] !== null && $promo['expires_on'] < $contentToday; ?>
                  <tr>
                    <th scope="row"><?= $e($promo['code']) ?></th>
                    <td><?= (int)$promo['percent_off'] ?>% Off</td>
                    <td><?php if ($promo['expires_on'] === null): ?>No expiry<?php else: ?><?= $e(date('M j, Y', strtotime($promo['expires_on']))) ?><?php if ($expired): ?> <span class="ap-chip ap-chip-hidden">Expired</span><?php endif; ?><?php endif; ?></td>
                    <td>
                      <form method="post" action="admin.php#content" class="ct-toggle-form">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" /><input type="hidden" name="action" value="content_promo" />
                        <input type="hidden" name="do" value="toggle" /><input type="hidden" name="code" value="<?= $e($promo['code']) ?>" />
                        <input type="hidden" name="active" value="0" />
                        <label class="ct-switch"><input type="checkbox" name="active" value="1" data-ct-autosubmit aria-label="Promo <?= $e($promo['code']) ?> active"<?= (int)$promo['is_active'] === 1 ? ' checked' : '' ?> /><i aria-hidden="true"></i></label>
                        <noscript><button class="ap-btn ap-btn-ghost">Save</button></noscript>
                      </form>
                    </td>
                    <td>
                      <form method="post" action="admin.php#content" data-ct-confirm="Delete promo <?= $e($promo['code']) ?>?">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" /><input type="hidden" name="action" value="content_promo" />
                        <input type="hidden" name="do" value="delete" /><input type="hidden" name="code" value="<?= $e($promo['code']) ?>" />
                        <button class="am-icon-btn ct-icon-btn" aria-label="Delete promo <?= $e($promo['code']) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/></svg></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section class="ad-panel" aria-labelledby="ctPagesTitle">
            <h2 id="ctPagesTitle">Site Pages Editor</h2>
            <p class="ap-hint">About Us and Contact Us text appears below the existing page content. FAQ text replaces the built-in questions when it is not empty.</p>
            <div class="ct-tabs" role="tablist" aria-label="Site pages">
              <button type="button" role="tab" id="ctTabAbout" aria-controls="ctPaneAbout" aria-selected="true" data-ct-tab="about">About Us</button>
              <button type="button" role="tab" id="ctTabContact" aria-controls="ctPaneContact" aria-selected="false" tabindex="-1" data-ct-tab="contact">Contact Us</button>
              <button type="button" role="tab" id="ctTabFaq" aria-controls="ctPaneFaq" aria-selected="false" tabindex="-1" data-ct-tab="faq">FAQ</button>
            </div>
            <div class="ct-toolbar" role="toolbar" aria-label="Text formatting" id="ctToolbar">
              <button type="button" data-cmd="bold" aria-label="Bold"><b>B</b></button>
              <button type="button" data-cmd="italic" aria-label="Italic"><i>I</i></button>
              <button type="button" data-cmd="underline" aria-label="Underline"><u>U</u></button>
              <button type="button" data-cmd="strikeThrough" aria-label="Strikethrough"><s>S</s></button>
              <button type="button" data-cmd="heading" aria-label="Heading">aA</button>
              <span class="ct-sep" aria-hidden="true"></span>
              <button type="button" data-cmd="justifyLeft" aria-label="Align left">&#8676;</button>
              <button type="button" data-cmd="justifyCenter" aria-label="Align center">&#8596;</button>
              <button type="button" data-cmd="justifyRight" aria-label="Align right">&#8677;</button>
              <span class="ct-sep" aria-hidden="true"></span>
              <button type="button" data-cmd="insertUnorderedList" aria-label="Bulleted list">&#8226;&#8801;</button>
              <button type="button" data-cmd="insertOrderedList" aria-label="Numbered list">1.</button>
              <button type="button" data-cmd="link" aria-label="Insert link">&#128279;</button>
              <button type="button" data-cmd="image" aria-label="Insert image">&#128444;</button>
            </div>
            <div class="ct-urlbar" id="ctUrlBar" hidden>
              <label class="ap-sr-only" for="ctUrlInput">Address</label>
              <input type="text" id="ctUrlInput" placeholder="https://… (images can also use images/photo.jpg)" maxlength="500" />
              <button type="button" class="ap-btn ap-btn-primary" id="ctUrlApply">Add</button>
              <button type="button" class="ap-btn ap-btn-ghost" id="ctUrlCancel">Cancel</button>
            </div>
            <?php foreach (['about' => 'About Us', 'contact' => 'Contact Us', 'faq' => 'FAQ'] as $pageKey => $pageName): ?>
              <div class="ct-editor site-richtext" id="ctPane<?= ucfirst($pageKey) ?>" role="tabpanel" aria-labelledby="ctTab<?= ucfirst($pageKey) ?>" data-page="<?= $pageKey ?>"
                   contenteditable="true" aria-label="<?= $e($pageName) ?> text" aria-multiline="true" tabindex="0"<?= $pageKey === 'about' ? '' : ' hidden' ?>><?= $content['pages'][$pageKey] ?></div>
              <input type="hidden" name="page_<?= $pageKey ?>" form="contentForm" value="" />
            <?php endforeach; ?>
          </section>
        </div>
      </div>

      <section class="ad-panel" aria-labelledby="ctCardsTitle">
        <div class="ct-title-row">
          <h2 id="ctCardsTitle">Greeting Card Templates</h2>
          <button type="button" class="ap-btn ap-btn-primary" data-ct-open="ctTemplateDialog" data-ct-mode="add">+ Add Template</button>
        </div>
        <div class="ct-filter" role="group" aria-label="Occasion filter">
          <span>Occasion Filter</span>
          <button type="button" class="ct-pill" data-ct-filter="" aria-pressed="true">All</button>
          <?php foreach (array_values(array_unique(array_column($content['templates'], 'occasion'))) as $occasionName): ?>
            <button type="button" class="ct-pill" data-ct-filter="<?= $e($occasionName) ?>" aria-pressed="false"><?= $e($occasionName) ?></button>
          <?php endforeach; ?>
        </div>
        <?php if ($content['templates'] === []): ?><p class="ap-hint">No templates yet. Customers will see no preset messages at checkout.</p><?php endif; ?>
        <ul class="ct-cards" id="ctCards">
          <?php foreach ($content['templates'] as $template): ?>
            <li class="ct-card" data-occasion="<?= $e($template['occasion']) ?>">
              <strong><?= $e($template['occasion']) ?></strong>
              <p><?= $e($template['message']) ?></p>
              <div class="ct-card-actions">
                <button type="button" class="ap-btn ap-btn-ghost" data-ct-open="ctTemplateDialog" data-ct-mode="edit" data-id="<?= (int)$template['id'] ?>" data-occasion="<?= $e($template['occasion']) ?>" data-message="<?= $e($template['message']) ?>">Edit</button>
                <form method="post" action="admin.php#content" data-ct-confirm="Delete this <?= $e($template['occasion']) ?> template?">
                  <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" /><input type="hidden" name="action" value="content_template" />
                  <input type="hidden" name="do" value="delete" /><input type="hidden" name="id" value="<?= (int)$template['id'] ?>" />
                  <button class="ap-btn ap-btn-ghost am-btn-delete">Delete</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <dialog class="ct-dialog" id="ctPromoDialog" aria-labelledby="ctPromoDialogTitle">
        <form method="post" action="admin.php#content">
          <h2 id="ctPromoDialogTitle">Create Promo</h2>
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" /><input type="hidden" name="action" value="content_promo" /><input type="hidden" name="do" value="create" />
          <label class="ad-field">Code<input type="text" name="code" maxlength="32" pattern="[A-Za-z0-9_\-]{1,32}" placeholder="BLOOM10" required autocomplete="off" /></label>
          <label class="ad-field">Discount (% off)<input type="number" name="percent" min="1" max="100" step="1" required /></label>
          <label class="ad-field">Expiry date (optional)<input type="date" name="expires_on" min="<?= $e($contentToday) ?>" /></label>
          <div class="ct-dialog-actions"><button type="button" class="ap-btn ap-btn-ghost" data-ct-close>Cancel</button><button class="ap-btn ap-btn-primary">Create Promo</button></div>
        </form>
      </dialog>

      <dialog class="ct-dialog" id="ctTemplateDialog" aria-labelledby="ctTemplateDialogTitle">
        <form method="post" action="admin.php#content">
          <h2 id="ctTemplateDialogTitle">Add Template</h2>
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" /><input type="hidden" name="action" value="content_template" />
          <input type="hidden" name="do" value="add" id="ctTemplateDo" /><input type="hidden" name="id" value="" id="ctTemplateId" />
          <label class="ad-field">Occasion<input type="text" name="occasion" id="ctTemplateOccasion" maxlength="50" list="ctOccasions" required /></label>
          <datalist id="ctOccasions"><?php foreach ($content['occasions'] as $occasionName): ?><option value="<?= $e($occasionName) ?>"></option><?php endforeach; ?></datalist>
          <label class="ad-field">Message<textarea name="message" id="ctTemplateMessage" rows="4" maxlength="<?= CHECKOUT_CARD_LIMIT ?>" required></textarea></label>
          <p class="ap-hint">Up to <?= CHECKOUT_CARD_LIMIT ?> characters. Shoppers can pick it as a card message at checkout.</p>
          <div class="ct-dialog-actions"><button type="button" class="ap-btn ap-btn-ghost" data-ct-close>Cancel</button><button class="ap-btn ap-btn-primary" id="ctTemplateSubmit">Add Template</button></div>
        </form>
      </dialog>
      <?php endif; ?>
    </section>

    <!-- Audit Logs -->
    <?php if ($canViewAudit): ?>
    <section class="ad-view audit-view" id="audit" data-view aria-labelledby="auditTitle" hidden>
      <header class="ad-head audit-heading">
        <div><h1 id="auditTitle">Audit Logs</h1><p class="ad-lede">A read-only history of administrator and staff activity.</p></div>
        <a class="audit-export" href="admin.php?<?= $e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>#audit" aria-label="Export filtered audit logs as CSV">↓ &nbsp; Export CSV</a>
      </header>
      <form class="audit-filters" method="get" action="admin.php#audit">
        <input type="hidden" name="section" value="audit" />
        <label class="audit-filter-date">Date Range
          <span class="audit-date-pair">
            <input type="date" name="from" value="<?= $e($auditFrom) ?>" aria-label="Start date" />
            <span class="audit-date-separator">–</span>
            <input type="date" name="to" value="<?= $e($auditTo) ?>" aria-label="End date" />
          </span>
        </label>
        <label>Role
          <select name="role"><option value="All">All Roles</option><?php foreach (['admin'=>'Super Admin','staff'=>'Staff','florist'=>'Florist'] as $value=>$label): ?><option value="<?= $e($value) ?>"<?= $auditRole === $value ? ' selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select>
          <small>Super Admin, Staff, Florist</small>
        </label>
        <label>Action Category
          <select name="category"><option value="All">All Categories</option><?php foreach ($auditCategories as $value): ?><option value="<?= $e($value) ?>"<?= $auditCategory === $value ? ' selected' : '' ?>><?= $e($value) ?></option><?php endforeach; ?></select>
          <small>Product, Category, Order, Account, Settings</small>
        </label>
        <label>Action Type
          <select name="action_type"><option value="All">All Actions</option><?php foreach ($auditActions as $value): ?><option value="<?= $e($value) ?>"<?= $auditAction === $value ? ' selected' : '' ?>><?= $e($value) ?></option><?php endforeach; ?></select>
          <small>Created, Edited, Deleted, Status Changed</small>
        </label>
        <label class="audit-search-label">Search
          <input type="search" name="q" value="<?= $e($auditSearch) ?>" maxlength="100" placeholder="Search logs, users, actions..." />
        </label>
        <div class="audit-filter-actions">
          <button class="ap-btn ap-btn-primary audit-apply" type="submit">Apply</button>
          <a class="ap-btn ap-btn-ghost audit-reset" href="admin.php?section=audit#audit">Reset</a>
        </div>
      </form>
      <div class="audit-table-wrap">
        <table class="audit-table"><thead><tr><th>Timestamp</th><th>User &amp; Role</th><th>Action Type</th><th>Item Affected</th><th>Changes (Old Value → New Value)</th></tr></thead>
          <tbody>
          <?php foreach ($auditRows as $row): ?>
            <tr><td class="audit-timestamp"><?= $e(date('M j, Y H:i:s', strtotime($row['created_at']))) ?></td>
              <td><strong><?= $e($row['user_name']) ?></strong><small><?= $e($row['user_role'] === 'admin' ? 'Super Admin' : ucfirst($row['user_role'])) ?></small></td>
              <td><span class="audit-action-tag"><?= $e($row['action_type']) ?></span><small><?= $e($row['action_category']) ?></small></td>
              <td><?= $e($row['item_affected']) ?></td>
              <td class="audit-change"><span><?= $e($row['old_value'] ?? '—') ?></span><b>→</b><span><?= $e($row['new_value'] ?? '—') ?></span></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if (!$auditRows): ?><p class="audit-empty">No audit activity found for these filters.</p><?php endif; ?>
      </div>
      <footer class="audit-footer"><span>Showing <?= $auditTotal ? (($auditPage - 1) * $auditPerPage + 1) : 0 ?>–<?= min($auditPage * $auditPerPage, $auditTotal) ?> of <?= number_format($auditTotal) ?> entries</span>
        <nav class="audit-pagination" aria-label="Audit log pages">
          <?php $auditBase = $_GET; unset($auditBase['page'], $auditBase['export']); ?>
          <a class="<?= $auditPage <= 1 ? 'is-disabled' : '' ?>" href="admin.php?<?= $e(http_build_query($auditBase + ['page' => max(1, $auditPage - 1)])) ?>#audit" aria-label="Previous page">‹ Previous</a>
          <?php for ($pageNo=max(1,$auditPage-2); $pageNo<=min($auditPages,$auditPage+2); $pageNo++): ?><a class="<?= $pageNo === $auditPage ? 'is-current' : '' ?>" href="admin.php?<?= $e(http_build_query($auditBase + ['page' => $pageNo])) ?>#audit"><?= $pageNo ?></a><?php endfor; ?>
          <a class="<?= $auditPage >= $auditPages ? 'is-disabled' : '' ?>" href="admin.php?<?= $e(http_build_query($auditBase + ['page' => min($auditPages, $auditPage + 1)])) ?>#audit">Next ›</a>
        </nav>
      </footer>
      <aside class="audit-readonly"><strong>♧ &nbsp; Read-Only Notice</strong><span>Audit entries are read-only in the dashboard. They cannot be edited or deleted through the BloomCo admin interface.</span></aside>
    </section>
    <?php else: ?>
    <section class="ad-view" id="audit" data-view aria-labelledby="auditTitle" hidden><div class="ad-placeholder"><h1 id="auditTitle">Audit Logs</h1><p>Your account does not have permission to view audit logs.</p></div></section>
    <?php endif; ?>

    <!-- Remaining placeholder pages -->
    <?php foreach ($placeholders as $id => [$mark, $heading, $text, $links]): if ($id === 'audit') continue; ?>
      <section class="ad-view" id="<?= $e($id) ?>" data-view data-placeholder aria-labelledby="<?= $e($id) ?>Title" hidden>
        <div class="ad-placeholder" role="status"><span class="ad-placeholder-mark" aria-hidden="true"><?= $mark ?></span><h1 id="<?= $e($id) ?>Title"><?= $e($heading) ?></h1><span class="ap-chip ap-chip-hidden">Not available yet</span><p><?= $e($text) ?></p><div class="ad-links"><a class="ap-btn ap-btn-primary" href="#overview">Back to Admin Dashboard</a><?php foreach ($links as $href => $label): ?><a class="ap-btn ap-btn-ghost" href="<?= $e($href) ?>"><?= $e($label) ?></a><?php endforeach; ?></div></div>
      </section>
    <?php endforeach; ?>
  </main>
</div>

<!-- Add / edit bouquet -->
<dialog class="am-drawer ad-scope" id="productDrawer" aria-labelledby="productDrawerTitle"<?= $reopenProduct !== null ? ' data-reopen="' . $reopenProduct . '"' : '' ?>>
  <form method="post" action="admin.php#inventory" id="productForm">
    <?= $csrfField ?>
    <input type="hidden" name="action" value="product" />
    <input type="hidden" name="id" value="0" />
    <input type="hidden" name="previous_stock" value="" />
    <div class="ad-drawer-head">
      <h2 id="productDrawerTitle">Add bouquet</h2>
      <div>
        <button type="submit" class="ap-btn ap-btn-primary">Save changes</button>
        <button type="button" class="ap-btn ap-btn-ghost" data-close-dialog>Cancel</button>
      </div>
    </div>
    <?php if ($error !== '' && $reopenProduct !== null): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <label class="ad-field">Bouquet name
      <input type="text" name="name" maxlength="120" required />
    </label>
    <label class="ad-field">Description
      <textarea name="subtitle" rows="3" maxlength="255" required></textarea>
    </label>
    <label class="ad-field">Category
      <select name="occasion" required><option value="">Choose a category</option><?php $options($productChoices['occasion']); ?></select>
    </label>
    <div class="ad-row">
      <label class="ad-field">Flower type
        <select name="flower_type" required><option value="">Choose</option><?php $options($productChoices['flower_type']); ?></select>
      </label>
      <label class="ad-field">Product type
        <select name="product_type" required><option value="">Choose</option><?php $options($productChoices['product_type']); ?></select>
      </label>
    </div>
    <label class="ad-field">Tag
      <input type="text" name="tag" maxlength="60" required />
    </label>
    <label class="ad-field">Care instructions
      <textarea name="care_instructions" rows="2" maxlength="255" required></textarea>
    </label>
    <div class="ad-row">
      <label class="ad-field">Regular price (₱)
        <input type="text" name="price_php" inputmode="decimal" maxlength="11" required />
      </label>
      <label class="ad-field">Stock quantity
        <input type="number" name="stock_quantity" min="0" step="1" />
      </label>
    </div>
    <p class="ap-hint">Leave stock blank to stop tracking it. At 0, the bouquet shows as Sold Out.</p>
    <label class="ad-field">Sale price (₱)
      <input type="text" name="sale_price_php" inputmode="decimal" maxlength="11" />
    </label>
    <p class="ap-hint">Leave blank for no sale. It must be lower than the regular price.</p>

    <fieldset class="ad-checks">
      <legend>Visibility</legend>
      <label><input type="checkbox" name="is_active" value="1" /> Show in the store (clear to hide)</label>
    </fieldset>
    <fieldset class="ad-checks">
      <legend>Labels</legend>
      <?php foreach ($productFlags as $flag => $label): ?>
        <label><input type="checkbox" name="<?= $e($flag) ?>" value="1" /> <?= $e($label) ?></label>
      <?php endforeach; ?>
    </fieldset>

    <div class="ad-field">
      <label for="productImage">Photo</label>
      <select id="productImage" name="image_path" required>
        <option value="">Choose a photo</option>
        <?php $options($images); ?>
      </select>
      <img id="productPreview" class="ad-preview" src="images/peony.jpg" alt="Selected photo preview" width="96" height="96" />
    </div>
  </form>
</dialog>

<script type="application/json" id="productData"><?= json_encode($productData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
