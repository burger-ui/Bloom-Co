<?php
$adminSections = [
    'overview' => 'Dashboard Overview',
    'inventory' => 'Products',
    'categories' => 'Categories',
    'orders' => 'Orders',
    'messages' => 'Messages',
    'reviews' => 'Reviews',
    'website' => 'Website',
    'checkout-settings' => 'Checkout settings',
];
$statusTone = static fn (string $status): string => match ($status) {
    'Paid', 'Delivered', 'In stock', 'Available', 'Published' => 'success',
    'Failed', 'Cancelled', 'Sold out' => 'danger',
    'Pending', 'Preparing' => 'warning',
    'Confirmed', 'Out for Delivery', 'Refunded' => 'info',
    default => 'neutral',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard | BloomCo</title>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/style.css') ?>" />
  <?php renderStorefrontHead(false); ?>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin.css') ?>" />
  <script src="<?= storeAsset('assets/js/admin.js') ?>" defer></script>
</head>
<body data-page="admin">
  <a class="store-skip-link" href="#admin-main">Skip to content</a>
  <header class="admin-topbar">
    <div class="admin-topbar-inner">
      <a class="admin-brand" href="admin.php"><?= siteText('site_name') ?> <span>Admin Dashboard</span></a>
      <button class="admin-button admin-menu" type="button" aria-expanded="false" aria-controls="admin-nav" hidden>Sections</button>
      <div class="admin-account"><a href="index.php">View store</a><strong>Admin</strong></div>
    </div>
  </header>
  <div class="admin-shell">
    <nav class="admin-nav" id="admin-nav" aria-label="Dashboard sections">
      <?php foreach ($adminSections as $sectionId => $sectionLabel): ?>
        <a href="#<?= $sectionId ?>"><?= $sectionLabel ?></a>
      <?php endforeach; ?>
      <div class="admin-mobile-account"><a href="index.php">View store</a><a href="logout.php">Logout</a></div>
    </nav>
    <main class="admin-main" id="admin-main" tabindex="-1">
      <?php if ($notice !== ''): ?>
        <p class="admin-notice" data-flash data-notice="success" role="status"><?= adminEscape($notice) ?></p>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <p class="admin-notice admin-error" data-flash data-notice="error" role="alert"><?= adminEscape($error) ?></p>
      <?php endif; ?>

      <div id="overview" class="admin-view" data-view>
      <div class="admin-heading">
        <h1>Store dashboard</h1>
        <p>Manage bouquets, orders, and your storefront.</p>
      </div>

      <dl class="admin-metrics" aria-label="Store summary">
        <div><dt>Orders</dt><dd><?= number_format((int)$totals['orders']) ?></dd></div>
        <div><dt>Paid sales</dt><dd>&#8369;<?= number_format((float)$totals['paid'], 2) ?></dd></div>
        <div><dt>Bouquets</dt><dd><?= number_format(count($products)) ?></dd></div>
        <div><dt>Messages</dt><dd><?= number_format((int)$messageCount) ?></dd></div>
      </dl>
      </div>
      <datalist id="admin-images">
        <?php foreach ($images as $image): ?>
          <option value="<?= adminEscape($image) ?>"></option>
        <?php endforeach; ?>
      </datalist>

      <section data-view id="inventory" class="admin-section" aria-labelledby="inventory-title" data-admin-index="products">
        <h2 id="inventory-title">Products</h2>
        <?php
        $forms = [];
        $failedId = $error !== '' && ($_POST['action'] ?? '') === 'product' ? $openedProduct : null;
        foreach ($editForms as $product) {
            $failed = $failedId === (string)$product['id'];
            ob_start(); ?>
            <form method="post" action="admin.php#inventory">
              <?php if ($failed): ?><p class="admin-notice admin-error" role="alert"><?= adminEscape($error) ?></p><?php endif; ?>
              <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
              <input type="hidden" name="action" value="product" />
              <input type="hidden" name="id" value="<?= (int)$product['id'] ?>" />
              <input type="hidden" name="previous_stock" value="<?= adminEscape($product['stock_quantity']) ?>" />
              <div class="admin-fields">
                <?php foreach ($productFields as $key => [$label, $maxLength]): ?>
                  <label>
                    <span><?= adminEscape($label) ?></span>
                    <?php if ($key === 'image_path'): ?>
                      <input name="<?= $key ?>" list="admin-images" value="<?= adminEscape($product[$key]) ?>" maxlength="<?= $maxLength ?>" required />
                    <?php elseif (isset($productChoices[$key])): ?>
                      <?php
                      $value = $key === 'occasion' ? catalogOccasionLabel($product[$key]) : $product[$key];
                      $choices = $productChoices[$key];
                      if ($value !== '' && !in_array($value, $choices, true)) {
                          $choices[] = $value;
                      }
                      ?>
                      <select name="<?= $key ?>" required>
                        <option value="">Select <?= adminEscape(strtolower($label)) ?></option>
                        <?php foreach ($choices as $choice): ?>
                          <option value="<?= adminEscape($choice) ?>" <?= $value === $choice ? 'selected' : '' ?>><?= adminEscape($choice) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php else: ?>
                      <input name="<?= $key ?>" value="<?= adminEscape($product[$key]) ?>" maxlength="<?= $maxLength ?>" <?= $key === 'price_php' ? 'inputmode="decimal"' : '' ?> required />
                    <?php endif; ?>
                  </label>
                <?php endforeach; ?>
                <label>
                  <span>Sale price in pesos (optional)</span>
                  <input name="sale_price_php" inputmode="decimal" maxlength="11" value="<?= adminEscape($product['sale_price_php']) ?>" />
                </label>
                <label>
                  <span>Stock quantity</span>
                  <input type="number" name="stock_quantity" min="0" max="4294967295" step="1" value="<?= adminEscape($product['stock_quantity']) ?>" />
                </label>
                <label class="admin-check"><input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?> /> Show in shop</label>
                <?php foreach ($productFlags as $flag => $label): ?>
                  <label class="admin-check"><input type="checkbox" name="<?= $flag ?>" value="1" <?= !empty($product[$flag]) ? 'checked' : '' ?> /> <?= adminEscape($label) ?></label>
                <?php endforeach; ?>
              </div>
              <button class="btn-rose admin-save" type="submit">Save changes</button>
            </form>
        <?php $forms[(int)$product['id']] = ob_get_clean();
        } ?>
        <details data-admin-detail="Add product" <?= $failedId === '0' ? 'open' : '' ?>>
          <summary class="admin-button admin-primary">+ Add Product</summary>
          <div class="admin-record"><?= $forms[0] ?></div>
        </details>
        <div class="admin-tools" data-admin-controls hidden>
          <label>Search <input data-admin-search type="search" placeholder="Search products.."></label>
          <label>Category <select data-admin-extra="category"><option value="">All categories</option></select></label>
          <label>Stock <select data-admin-filter><option value="">All stock status</option><option>Available</option><option>Sold out</option><option>Hidden</option></select></label>
          <label>Sort by <select data-admin-sort-select></select></label>
        </div>
        <p class="admin-count" data-admin-count role="status" hidden></p>
        <div class="admin-empty" data-admin-empty hidden><strong>No products match.</strong> <button class="admin-button" type="button" data-admin-reset>Clear filters</button></div>
        <?php if (!$products): ?><div class="admin-empty"><strong>No products yet.</strong><p>Use Add Product to create one.</p></div><?php else: ?>
        <div class="admin-table-wrap" data-admin-table>
          <table class="admin-table" aria-label="Products">
            <thead><tr><th>Image</th><th data-admin-sort>Product Name</th><th data-admin-sort>CN</th><th data-admin-sort>Category</th><th data-admin-sort="number">Regular Price</th><th>Sale</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
              <?php
              $status = !$product['is_active'] ? 'Hidden' : ($product['stock_quantity'] !== null && (int)$product['stock_quantity'] === 0 ? 'Sold out' : 'Available');
              $code = 'PR-' . str_pad((string)$product['id'], 3, '0', STR_PAD_LEFT);
              $onSale = $product['sale_price_php'] !== null;
              ?>
              <tr data-admin-item="<?= adminEscape(implode(' ', [$product['name'], $code, catalogOccasionLabel($product['occasion']), $product['flower_type'], $product['product_type']])) ?>" data-admin-status="<?= $status ?>" data-category="<?= adminEscape($product['product_type']) ?>">
                <td data-label="Image"><?php if (isSiteImagePath($product['image_path'])): ?><img class="admin-thumb" src="<?= adminEscape($product['image_path']) ?>" alt="" loading="lazy"><?php endif; ?></td>
                <td data-label="Product Name"><?= adminEscape($product['name']) ?></td>
                <td data-label="CN"><?= $code ?></td>
                <td data-label="Category"><?= adminEscape($product['product_type']) ?></td>
                <td data-label="Regular Price" data-sort-value="<?= adminEscape($product['price_php']) ?>">&#8369;<?= number_format((float)$product['price_php'], 2) ?></td>
                <td data-label="Sale"><span class="admin-switch" <?= $onSale ? 'data-on' : '' ?> role="img" aria-label="<?= $onSale ? 'On sale' : 'Not on sale' ?>"></span></td>
                <td data-label="Status"><span class="admin-status" data-tone="<?= $statusTone($status) ?>"><?= $status ?></span></td>
                <td class="admin-row-action">
                  <details data-admin-detail="Edit <?= adminEscape($product['name']) ?>" <?= $failedId === (string)$product['id'] ? 'open' : '' ?>>
                    <summary class="admin-button">Edit</summary>
                    <div class="admin-record"><?= $forms[(int)$product['id']] ?></div>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>

      <section data-view id="categories" class="admin-section" aria-labelledby="categories-title" data-admin-index="categories">
        <h2 id="categories-title">Categories</h2>
        <form method="post" action="admin.php#categories" class="category-add"><input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>"><input type="hidden" name="action" value="category">
          <label>New category <input name="name" required maxlength="50"></label>
          <button class="btn-rose" name="do" value="add">+ Add Category</button>
        </form>
        <div class="admin-tools" data-admin-controls hidden>
          <label>Search <input type="search" data-admin-search placeholder="Search categories.."></label>
          <label>Visibility <select data-admin-filter><option value="">All</option><option>Visible</option><option>Hidden</option></select></label>
        </div>
        <p class="admin-count" data-admin-count role="status" hidden></p>
        <div class="admin-empty" data-admin-empty hidden><strong>No categories match.</strong> <button class="admin-button" type="button" data-admin-reset>Clear filters</button></div>
        <div class="category-layout">
          <div>
          <?php foreach ($categories as $category): ?>
            <?php $shown = $category['is_visible'] ? 'Visible' : 'Hidden'; ?>
            <div class="category-row" data-admin-item="<?= adminEscape($category['name']) ?>" data-admin-status="<?= $shown ?>">
              <form method="post" action="admin.php#categories"><input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>"><input type="hidden" name="action" value="category"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>">
                <input name="name" value="<?= adminEscape($category['name']) ?>" maxlength="50" required aria-label="Category name">
                <button class="admin-button" name="do" value="rename">Rename</button>
                <span class="category-count"><?= (int)$category['total'] ?> Products</span>
                <button class="category-toggle" name="do" value="toggle" aria-label="<?= $shown ?>, change visibility"><span class="admin-switch" <?= $category['is_visible'] ? 'data-on' : '' ?>></span> <?= $shown ?></button>
                <span title="<?= $category['total'] ? 'Cannot delete categories with assigned products.' : 'Delete category' ?>"><button class="admin-button" name="do" value="delete" <?= $category['total'] ? 'disabled' : '' ?>>Delete</button></span>
              </form>
            </div>
          <?php endforeach; ?>
          </div>
          <form method="post" action="admin.php#categories" class="admin-panel category-assign"><input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>"><input type="hidden" name="action" value="category">
            <h3>Assign products</h3>
            <label>Select category <select name="id" required>
              <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= adminEscape($category['name']) ?></option><?php endforeach; ?>
            </select></label>
            <fieldset><legend>Select products</legend>
              <?php foreach ($products as $product): ?><label><input type="checkbox" name="products[]" value="<?= (int)$product['id'] ?>"> <?= adminEscape($product['name']) ?></label><?php endforeach; ?>
            </fieldset>
            <button class="btn-rose" name="do" value="assign">Save</button>
          </form>
        </div>
      </section>

      <section id="orders" class="admin-section" aria-labelledby="orders-title"<?= $orderNumber === '' ? ' data-admin-index="orders"' : '' ?>>
        <h2 id="orders-title">Orders</h2>
        <p class="admin-help">Look up any order by its full order number or browse the latest 50.</p>
        <form class="admin-tools admin-order-lookup" action="admin.php#orders" method="get">
          <label>Order number <input type="search" name="order" value="<?= adminEscape($orderNumber) ?>" maxlength="32" placeholder="BLM-…" autocapitalize="characters" spellcheck="false" required></label>
          <div class="admin-order-lookup-actions">
            <button class="admin-button" type="submit">Find order</button>
            <?php if ($orderNumber !== ''): ?><a class="admin-button" href="admin.php#orders">Recent orders</a><?php endif; ?>
          </div>
        </form>
      <section data-view id="orders" class="admin-section" aria-labelledby="orders-title" data-admin-index="orders">
        <h2 id="orders-title">Recent orders</h2>
        <p class="admin-help">Review and update the latest 50 orders.</p>
        <div class="admin-tools" data-admin-controls hidden>
          <label>Filter recent orders <input type="search" data-admin-search placeholder="Order number, customer, or bouquet"></label>
          <label>Order status <select data-admin-filter><option value="">All statuses</option></select></label>
          <label>Payment method <select data-admin-extra="method"><option value="">All methods</option></select></label>
          <label>Delivery type <select data-admin-extra="type"><option value="">All types</option></select></label>
          <label class="admin-mobile-sort">Sort by <select data-admin-sort-select></select></label>
          <button class="admin-button admin-print" type="button" onclick="window.print()">Print delivery list</button>
        </div>
        <p class="admin-count" data-admin-count role="status" hidden></p>
        <div class="admin-empty" data-admin-empty hidden>
          <strong>No orders match your search.</strong>
          <button class="admin-button" type="button" data-admin-reset>Clear filters</button>
        </div>
        <?php if (!$orders && $orderNumber !== ''): ?>
          <div class="admin-empty" role="status">No order matched that number.</div>
        <?php elseif (!$orders): ?>
          <div class="admin-empty"><strong>No orders yet.</strong><p>Orders will appear here once a customer checks out.</p></div>
        <?php else: ?>
        <div class="admin-table-wrap" data-admin-table>
          <table class="admin-table" role="table" aria-label="<?= $orderNumber === '' ? 'Recent orders' : 'Order lookup result' ?>">
            <thead role="rowgroup"><tr role="row">
              <th scope="col" role="columnheader" data-admin-sort="date" data-sort-label="Order date" aria-sort="descending">Order ID</th>
              <th scope="col" role="columnheader" data-admin-sort>Customer</th>
              <th scope="col" role="columnheader" data-admin-sort>Payment</th>
              <th scope="col" role="columnheader" data-admin-sort>Delivery Type &amp; Date</th>
              <th scope="col" role="columnheader" data-admin-sort>Status</th>
              <th scope="col" role="columnheader">Details</th>
            </tr></thead>
            <tbody role="rowgroup">
              <?php foreach ($orders as $order): ?>
                <?php $orderStatus = checkoutStatusLabel($order['status'], $order['fulfillment']); ?>
                <tr role="row" data-admin-item="<?= adminEscape(implode(' ', [$order['order_number'], $order['customer_name'], $order['items'], $order['payment_method'], $order['payment_status']])) ?>" data-admin-status="<?= adminEscape($orderStatus) ?>" data-method="<?= adminEscape($order['payment_method']) ?>" data-type="<?= adminEscape($order['fulfillment']) ?>">
                  <td role="cell" data-label="Order" data-sort-value="<?= adminEscape($order['created_at']) ?>">
                    <strong><?= adminEscape($order['order_number']) ?></strong>
                    <span class="admin-meta"><?= adminEscape($order['created_at']) ?></span>
                  </td>
                  <td role="cell" data-label="Customer"><?= adminEscape($order['customer_name']) ?></td>
                  <td role="cell" data-label="Payment" data-sort-value="<?= adminEscape($order['payment_status']) ?>">
                    <span class="admin-status" data-tone="<?= $statusTone($order['payment_status']) ?>"><?= adminEscape($order['payment_status']) ?></span>
                  </td>
                  <td role="cell" data-label="Delivery"><?= adminEscape($order['fulfillment']) ?><span class="admin-meta"><?= adminEscape($order['fulfillment_date']) ?></span></td>
                  <td role="cell" data-label="Status"><span class="admin-status" data-tone="<?= $statusTone($order['status']) ?>"><?= adminEscape($orderStatus) ?></span></td>
                  <td role="cell" class="admin-row-action">
                    <details data-admin-detail="Order <?= adminEscape($order['order_number']) ?>">
                      <summary class="admin-button">View <span class="store-sr-only">order <?= adminEscape($order['order_number']) ?></span></summary>
                      <div class="admin-record">
                        <dl>
                          <div><dt>Customer</dt><dd><?= adminEscape($order['customer_name']) ?></dd></div>
                          <div><dt>Items</dt><dd><?= adminEscape($order['items'] ?: 'No item details recorded.') ?></dd></div>
                          <div><dt>Payment</dt><dd><?= adminEscape($order['payment_method'] . ' · ' . $order['payment_status']) ?></dd></div>
                          <div><dt>Total</dt><dd>&#8369;<?= number_format((float)$order['total_php'], 2) ?></dd></div>
                          <div><dt>Fulfillment</dt><dd><?= adminEscape(trim($order['fulfillment'] . ' ' . $order['fulfillment_date'] . ' ' . $order['fulfillment_slot'])) ?></dd></div>
                          <div><dt>Order status</dt><dd><?= adminEscape($orderStatus) ?></dd></div>
                        </dl>
                        <?php $paymentOptions = ['Pending' => ['Paid', 'Failed'], 'Failed' => ['Pending'], 'Paid' => ['Refunded']][$order['payment_status']] ?? []; ?>
                        <?php if ($paymentOptions): ?>
                          <form class="admin-record-form" method="post" action="<?= adminEscape($ordersUrl) ?>" aria-label="Record verified payment status">
                            <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
                            <input type="hidden" name="action" value="update_payment" />
                            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>" />
                            <input type="hidden" name="current_payment" value="<?= adminEscape($order['payment_status']) ?>" />
                            <label>New payment status <select name="payment_status" required>
                              <option value="">Select a status</option>
                              <?php foreach ($paymentOptions as $paymentOption): ?>
                                <option><?= adminEscape($paymentOption) ?></option>
                              <?php endforeach; ?>
                            </select></label>
                            <button class="admin-button" type="submit">Save payment</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($nextStatus = adminNextOrderStatus($order['status'])): ?>
                          <form class="admin-record-form" method="post" action="<?= adminEscape($ordersUrl) ?>">
                            <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
                            <input type="hidden" name="action" value="advance_order" />
                            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>" />
                            <input type="hidden" name="current_status" value="<?= adminEscape($order['status']) ?>" />
                            <button class="btn-rose" type="submit">Mark <?= adminEscape(checkoutStatusLabel($nextStatus, $order['fulfillment'])) ?></button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </details>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>

      <section data-view id="messages" class="admin-section" aria-labelledby="messages-title" data-admin-index="messages">
        <h2 id="messages-title">Customer messages</h2>
        <p class="admin-help">Browse the latest 50 messages sent through the contact form.</p>
        <div class="admin-tools" data-admin-controls hidden>
          <label>Find a message <input type="search" data-admin-search placeholder="Sender, email, or message"></label>
          <label>Inquiry type <select data-admin-filter><option value="">All inquiries</option></select></label>
          <label class="admin-mobile-sort">Sort by <select data-admin-sort-select></select></label>
        </div>
        <p class="admin-count" data-admin-count role="status" hidden></p>
        <div class="admin-empty" data-admin-empty hidden>
          <strong>No messages match your search.</strong>
          <button class="admin-button" type="button" data-admin-reset>Clear filters</button>
        </div>
        <?php if (!$messages): ?>
          <div class="admin-empty"><strong>No messages yet.</strong><p>Inquiries will appear here when customers use the contact form.</p></div>
        <?php else: ?>
        <div class="admin-table-wrap" data-admin-table>
          <table class="admin-table" role="table" aria-label="Customer messages">
            <thead role="rowgroup"><tr role="row">
              <th scope="col" role="columnheader" data-admin-sort="date" aria-sort="descending">Date</th>
              <th scope="col" role="columnheader" data-admin-sort>Sender</th>
              <th scope="col" role="columnheader" data-admin-sort>Inquiry type</th>
              <th scope="col" role="columnheader">Message</th>
            </tr></thead>
            <tbody role="rowgroup">
              <?php foreach ($messages as $message): ?>
                <tr role="row" data-admin-item="<?= adminEscape(implode(' ', [$message['name'], $message['email'], $message['inquiry_type'], $message['message']])) ?>" data-admin-status="<?= adminEscape($message['inquiry_type']) ?>">
                  <td role="cell" data-label="Date"><?= adminEscape($message['created_at']) ?></td>
                  <td role="cell" data-label="Sender" data-sort-value="<?= adminEscape($message['name']) ?>">
                    <strong><?= adminEscape($message['name']) ?></strong>
                    <span class="admin-meta"><?= adminEscape($message['email']) ?></span>
                  </td>
                  <td role="cell" data-label="Inquiry type"><?= adminEscape($message['inquiry_type']) ?></td>
                  <td role="cell" class="admin-row-action">
                    <details data-admin-detail="Message from <?= adminEscape($message['name']) ?>">
                      <summary class="admin-button">Read <span class="store-sr-only">message from <?= adminEscape($message['name']) ?></span></summary>
                      <div class="admin-record">
                        <dl>
                          <div><dt>Sender</dt><dd><?= adminEscape($message['name']) ?> · <?= adminEscape($message['email']) ?></dd></div>
                          <div><dt>Received</dt><dd><?= adminEscape($message['created_at']) ?></dd></div>
                          <div><dt>Inquiry type</dt><dd><?= adminEscape($message['inquiry_type']) ?></dd></div>
                          <div><dt>Message</dt><dd><?= nl2br(adminEscape($message['message'])) ?></dd></div>
                        </dl>
                      </div>
                    </details>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </section>

      <section data-view id="reviews" class="admin-section" aria-labelledby="reviews-title" data-admin-index="reviews">
        <h2 id="reviews-title">Customer reviews</h2>
        <div class="admin-tools" data-admin-controls hidden>
          <label>Find a review <input type="search" data-admin-search placeholder="Name or comment"></label>
          <label>Visibility <select data-admin-filter><option value="">All reviews</option><option>Published</option><option>Hidden</option></select></label>
        </div>
        <p class="admin-count" data-admin-count role="status" hidden></p>
        <div class="admin-empty" data-admin-empty hidden>
          <strong>No reviews match your search.</strong>
          <button class="admin-button" type="button" data-admin-reset>Clear filters</button>
        </div>
        <?php if (!$reviews): ?><div class="admin-empty"><strong>No reviews yet.</strong><p>Customer feedback will appear here when it is submitted.</p></div><?php endif; ?>
        <div class="admin-stack">
        <?php foreach ($reviews as $review): ?>
          <?php $visibility = $review['is_approved'] ? 'Published' : 'Hidden'; ?>
          <article class="admin-panel admin-review" data-admin-item="<?= adminEscape($review['display_name'] . ' ' . $review['comment']) ?>" data-admin-status="<?= $visibility ?>">
            <header><strong><?= adminEscape($review['display_name']) ?> <span class="admin-meta">· <?= (int)$review['rating'] ?> / 5</span></strong><span class="admin-status" data-tone="<?= $statusTone($visibility) ?>"><?= $visibility ?></span></header>
            <p><?= nl2br(adminEscape($review['comment'])) ?></p>
            <form method="post" action="admin.php#reviews">
              <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
              <input type="hidden" name="action" value="review" />
              <input type="hidden" name="id" value="<?= (int)$review['id'] ?>" />
              <input type="hidden" name="visible" value="<?= $review['is_approved'] ? '0' : '1' ?>" />
              <button class="btn-rose admin-save" type="submit"><?= $review['is_approved'] ? 'Hide review' : 'Publish review' ?></button>
            </form>
          </article>
        <?php endforeach; ?>
        </div>
      </section>

      <section data-view id="website" class="admin-section" aria-labelledby="website-title">
        <h2 id="website-title">Website</h2>
        <form method="post" action="admin.php#website" class="admin-stack">
          <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
          <input type="hidden" name="action" value="settings" />
          <?php foreach ($settingGroups as $group => $fields): ?>
            <details class="admin-panel" <?= $error !== '' && ($_POST['action'] ?? '') === 'settings' ? 'open' : '' ?>>
              <summary><?= adminEscape($group) ?></summary>
              <div class="admin-fields">
                <?php foreach ($fields as $key => $definition): ?>
                  <label>
                    <span><?= adminEscape($definition['label']) ?></span>
                    <?php if ($definition['type'] === 'textarea'): ?>
                      <textarea name="settings[<?= adminEscape($key) ?>]" rows="3" maxlength="2000"><?= adminEscape($settingsForm[$key]) ?></textarea>
                    <?php elseif ($definition['type'] === 'select'): ?>
                      <select name="settings[<?= adminEscape($key) ?>]">
                        <?php foreach ($definition['options'] as $value => $label): ?>
                          <option value="<?= adminEscape($value) ?>" <?= $settingsForm[$key] === (string)$value ? 'selected' : '' ?>><?= adminEscape($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php else: ?>
                      <input type="<?= in_array($definition['type'], ['color', 'url'], true) ? $definition['type'] : 'text' ?>" name="settings[<?= adminEscape($key) ?>]" value="<?= adminEscape($settingsForm[$key]) ?>" maxlength="255" <?= $definition['type'] === 'image' ? 'list="admin-images"' : '' ?> />
                    <?php endif; ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endforeach; ?>
          <button class="btn-rose admin-save" type="submit">Save website settings</button>
        </form>
      </section>

      <section data-view id="checkout-settings" class="admin-section admin-stack" aria-labelledby="checkout-settings-title">
        <h2 id="checkout-settings-title">Checkout settings</h2>
        <div class="admin-panel">
          <h3>Promo codes</h3>
          <?php if ($promoCodes): ?>
            <ul><?php foreach ($promoCodes as $code): ?>
              <li><?= adminEscape($code['code']) ?> · <?= (int)$code['percent_off'] ?>% · <?= $code['is_active'] ? 'Active' : 'Disabled' ?></li>
            <?php endforeach; ?></ul>
          <?php endif; ?>
          <form method="post" action="admin.php#checkout-settings">
            <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
            <input type="hidden" name="action" value="checkout_promo" />
            <div class="admin-fields">
              <label>Code <input name="code" required maxlength="32" pattern="[A-Za-z0-9_\-]+" title="Use letters, numbers, underscores, or hyphens." /></label>
              <label>Percent off <input name="percent" required type="number" min="1" max="100" /></label>
              <label>Status <select name="active"><option value="1">Active</option><option value="0">Disabled</option></select></label>
            </div>
            <button type="submit" class="btn-rose admin-save">Save promo code</button>
          </form>
        </div>
        <div class="admin-panel">
          <h3>Blackout dates</h3>
          <?php if ($upcomingBlackouts): ?><p><?= adminEscape(implode(', ', $upcomingBlackouts)) ?></p><?php endif; ?>
          <form method="post" action="admin.php#checkout-settings">
            <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
            <input type="hidden" name="action" value="checkout_blackout" />
            <div class="admin-fields">
              <label>Date <input type="date" name="date" required /></label>
              <label>Availability <select name="blocked"><option value="1">Block new bookings</option><option value="0">Allow bookings</option></select></label>
            </div>
            <button type="submit" class="btn-rose admin-save">Save date</button>
          </form>
        </div>
        <div class="admin-panel">
          <h3>Time slot capacity</h3>
          <p class="admin-help">The default is 10 orders per slot. Capacity changes apply to new bookings.</p>
          <?php if ($customSlots): ?>
            <ul><?php foreach ($customSlots as $slot): ?>
              <li><?= adminEscape($slot['fulfillment_date'] . ' ' . (CHECKOUT_SLOTS[$slot['slot_code']] ?? $slot['slot_code'])) ?> · <?= (int)$slot['capacity'] ?> orders</li>
            <?php endforeach; ?></ul>
          <?php endif; ?>
          <form method="post" action="admin.php#checkout-settings">
            <input type="hidden" name="csrf" value="<?= adminEscape($csrf) ?>" />
            <input type="hidden" name="action" value="checkout_capacity" />
            <div class="admin-fields">
              <label>Date <input type="date" name="date" required /></label>
              <label>Time slot <select name="slot">
                <?php foreach (CHECKOUT_SLOTS as $slotCode => $slotLabel): ?>
                  <option value="<?= adminEscape($slotCode) ?>"><?= adminEscape($slotLabel) ?></option>
                <?php endforeach; ?>
              </select></label>
              <label>Maximum orders <input type="number" name="capacity" required min="0" max="500" value="10" /></label>
            </div>
            <button type="submit" class="btn-rose admin-save">Save capacity</button>
          </form>
        </div>
      </section>
    </main>
  </div>
  <dialog class="admin-drawer" aria-labelledby="admin-drawer-title" id="admin-drawer">
    <header>
      <h2 id="admin-drawer-title"></h2>
      <button class="admin-button" type="button" data-admin-close autofocus>Close</button>
    </header>
    <div class="admin-drawer-content"></div>
  </dialog>
</body>
</html>