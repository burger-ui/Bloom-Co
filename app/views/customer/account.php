<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My account | <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="<?= storeAsset('assets/css/customer-account.css') ?>">
  <script src="<?= storeAsset('assets/js/account.js') ?>" defer></script>
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="account">
  <?php renderCustomerHeader('', true); ?>
  <main id="main" class="customer-account account-page" data-account-section="<?= $accountSection ?>">
    <div class="account-masthead account-cover">
      <div class="account-masthead-copy">
        <h1 class="section-heading">My account</h1>
        <p class="account-welcome">Welcome back, <?= siteEscape($user['full_name']) ?>.</p>
        <div class="account-masthead-actions">
          <a href="products.php" class="account-secondary-button">Continue shopping</a>
          <a href="track.php" class="account-cover-link">Track a guest order</a>
        </div>
      </div>
      <img class="account-cover-photo" src="<?= siteText('home_image') ?>" alt="">
    </div>
    <div class="account-layout">
      <aside class="account-sidebar">
        <div class="account-identity">
          <span class="account-monogram" aria-hidden="true"><?= siteEscape(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
          <div><strong><?= siteEscape($user['full_name']) ?></strong><span><?= siteEscape($user['email']) ?></span></div>
        </div>
        <nav class="customer-nav account-nav" aria-label="Account sections">
          <a href="#profile"><span class="account-nav-mark" aria-hidden="true">◉</span>Profile</a>
          <a href="#addresses"><span class="account-nav-mark" aria-hidden="true">⌂</span>Addresses <span class="account-nav-count" aria-hidden="true"><?= count($addresses) ?></span></a>
          <a href="#wishlist"><span class="account-nav-mark" aria-hidden="true">♡</span>Wishlist <span class="account-nav-count" aria-hidden="true"><?= count($wishlist) ?></span></a>
          <a href="#orders"><span class="account-nav-mark" aria-hidden="true">▤</span>Orders <span class="account-nav-count" aria-hidden="true"><?= count($orders) ?></span></a>
          <a href="#settings"><span class="account-nav-mark" aria-hidden="true">⚙</span>Account settings</a>
        </nav>
        <a class="account-signout" href="logout.php">Sign out</a>
      </aside>
      <div class="account-content">
        <?php if ($notice): ?><p class="account-notice" data-flash data-notice="success" role="status"><?= siteEscape($notice) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="account-notice" data-flash data-notice="error" role="alert"><?= siteEscape($error) ?></p><?php endif; ?>
        <section id="profile" class="customer-panel account-view">
          <h2>Profile</h2>
          <form method="post" class="customer-form account-profile-form">
            <?= $csrf ?>
            <fieldset class="account-fields">
              <legend>Personal details</legend>
              <div class="account-field-grid">
                <label>Full name <input name="name" autocomplete="name" maxlength="150" required value="<?= siteEscape($user['full_name']) ?>"></label>
                <label>Email <input name="email" type="email" autocomplete="email" maxlength="254" required value="<?= siteEscape($user['email']) ?>"></label>
                <label>Phone <input name="phone" type="tel" autocomplete="tel" maxlength="40" value="<?= siteEscape($user['phone'] ?? '') ?>"></label>
              </div>
            </fieldset>
            <fieldset class="account-fields">
              <legend>Password</legend>
              <div class="account-field-grid">
                <div class="account-password-field">
                  <label for="account-current-password">Current password</label>
                  <div class="account-password-control">
                    <input id="account-current-password" name="current_password" type="password" autocomplete="current-password" required aria-describedby="account-password-help">
                    <button type="button" data-password-toggle="account-current-password" aria-controls="account-current-password" hidden>Show</button>
                  </div>
                </div>
                <div class="account-password-field">
                  <label for="account-new-password">New password (optional)</label>
                  <div class="account-password-control">
                    <input id="account-new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72">
                    <button type="button" data-password-toggle="account-new-password" aria-controls="account-new-password" hidden>Show</button>
                  </div>
                </div>
              </div>
              <p id="account-password-help" class="account-field-help">Enter your current password to save profile changes.</p>
            </fieldset>
            <button type="submit" class="btn-rose" name="action" value="profile">Save profile</button>
          </form>
        </section>
        <section id="addresses" class="customer-panel account-view">
          <h2>Delivery addresses</h2>
          <?php if (!$addresses): ?><p class="account-empty">No saved delivery addresses yet.</p><?php endif; ?>
          <?php foreach (array_merge($addresses, [['id'=>0, 'label'=>'', 'recipient_name'=>'', 'phone'=>'', 'address'=>'']]) as $address): ?>
            <details class="account-saved-row" name="account-addresses">
              <summary><span class="account-row-title"><?= $address['id'] ? siteEscape($address['label']) : 'Add delivery address' ?></span>
                <?php if ($address['id']): ?><span class="account-row-meta"><?= siteEscape($address['recipient_name']) ?></span><?php endif; ?>
              </summary>
              <form method="post" action="account.php#addresses" class="customer-form">
                <?= $csrf ?>
                <input type="hidden" name="id" value="<?= (int)$address['id'] ?>">
                <label>Label <input name="label" required maxlength="60" value="<?= siteEscape($address['label']) ?>"></label>
                <label>Recipient <input name="recipient" required maxlength="150" value="<?= siteEscape($address['recipient_name']) ?>"></label>
                <label>Phone <input name="phone" type="tel" required maxlength="40" value="<?= siteEscape($address['phone']) ?>"></label>
                <label>Address <textarea name="address" required maxlength="1000"><?= siteEscape($address['address']) ?></textarea></label>
                <div class="customer-actions">
                  <button type="submit" class="btn-rose" name="action" value="address_save">Save address</button>
                  <?php if ($address['id']): ?><button type="submit" class="account-secondary-button" name="action" value="address_remove" formnovalidate>Remove</button><?php endif; ?>
                </div>
              </form>
            </details>
          <?php endforeach; ?>
        </section>
        <section id="wishlist" class="customer-panel account-view">
          <h2>Wishlist</h2>
          <?php if (!$wishlist): ?><p class="account-empty">No bouquets saved yet. <a href="products.php">Browse bouquets</a></p><?php endif; ?>
          <?php foreach ($wishlist as $product): ?>
            <form method="post" class="customer-actions account-wishlist-item">
              <?= $csrf ?><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <?php if (isSiteImagePath($product['image_path'])): ?>
                <img class="account-wishlist-image" src="<?= siteEscape($product['image_path']) ?>" alt="" loading="lazy">
              <?php endif; ?>
              <span><?= siteEscape($product['name']) ?><?= $product['is_active'] ? '' : ' (unavailable)' ?></span>
              <button type="submit" class="account-secondary-button" name="action" value="wishlist_remove">Remove</button>
            </form>
          <?php endforeach; ?>
          <form method="post" class="customer-form">
            <?= $csrf ?>
            <label>Bouquet <select name="product_id" required><option value="">Choose a bouquet</option>
              <?php foreach (storefrontCatalog() as $product): ?><option value="<?= (int)$product['id'] ?>"><?= siteEscape($product['name']) ?></option><?php endforeach; ?>
            </select></label>
            <button type="submit" class="btn-rose" name="action" value="wishlist_add">Save to wishlist</button>
          </form>
        </section>
        <section id="orders" class="customer-panel account-view">
          <h2>My orders</h2>
          <?php if (!$orders): ?>
            <div class="account-empty">You haven’t placed an order yet. <a href="products.php">Browse bouquets</a></div>
          <?php else: ?>
            <div class="account-order-filters customer-form" hidden>
              <label>Find an order <input type="search" id="account-order-search" placeholder="Search by order number"></label>
              <label>Status <select id="account-order-status">
                <option value="">All statuses</option>
                <?php foreach ($orderStatuses as $status): ?><option><?= siteEscape($status) ?></option><?php endforeach; ?>
              </select></label>
              <label>Sort by <select id="account-order-sort">
                <option value="newest">Most recent</option>
                <option value="oldest">Oldest first</option>
              </select></label>
            </div>
            <p id="account-order-count" class="account-field-help" role="status"></p>
            <div id="account-order-no-results" class="account-empty" hidden>
              <p>No orders match your search.</p>
              <button type="button" class="account-secondary-button" id="account-order-reset">Clear filters</button>
            </div>
          <?php endif; ?>
          <div id="account-order-list">
          <?php foreach ($orders as $order): ?>
            <?php
            $status = checkoutStatusLabel($order['status'], $order['fulfillment']);
            $tone = match ($order['status']) {
                'Cancelled' => 'error',
                'Delivered' => 'success',
                'Pending' => 'warning',
                default => 'info',
            };
            ?>
            <details id="order-<?= (int)$order['id'] ?>" class="account-saved-row" name="account-orders" data-order-row data-order-date="<?= siteEscape($order['created_at']) ?>" data-order-status="<?= siteEscape($status) ?>" data-order-search="<?= siteEscape($order['order_number'] . ' ' . $status) ?>">
              <summary><span class="account-row-title"><?= siteEscape($order['order_number']) ?></span>
                <span class="account-row-meta"><?= siteEscape(substr($order['created_at'], 0, 10)) ?></span>
                <span class="account-order-status" data-notice="<?= $tone ?>"><?= siteEscape($status) ?></span>
              </summary>
              <?php renderCustomerOrder($order, customerOrderItems($pdo, (int)$order['id'])); ?>
              <form method="post" action="account.php#orders" class="customer-actions">
                <?= $csrf ?><input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <a href="receipt.php?order=<?= rawurlencode($order['order_number']) ?>&amp;download=1">Download receipt</a>
                <button type="button" class="account-secondary-button" data-account-copy="<?= siteEscape($order['order_number']) ?>" hidden>Copy order number</button>
                <button type="submit" name="action" value="reorder" class="btn-rose">Reorder</button>
                <?php if (in_array($order['status'], ['Pending', 'Confirmed'], true)): ?>
                  <button type="submit" class="account-secondary-button" name="action" value="cancel">Cancel order</button>
                <?php endif; ?>
              </form>
              <p class="account-field-help" data-account-copy-feedback role="status"></p>
            </details>
          <?php endforeach; ?>
          </div>
        </section>
        <section id="settings" class="customer-panel account-view">
          <h2>Account settings</h2>
          <div class="customer-actions">
            <a class="account-secondary-button" href="reset_password.php">Reset password</a>
            <a class="account-secondary-button" href="logout.php">Sign out</a>
          </div>
          <?php if ($user['role'] === 'customer'): ?>
          <details class="customer-panel account-danger">
            <summary>Delete account</summary>
            <p>This permanently removes your sign-in, saved addresses and wishlist. BloomCo keeps past order records.</p>
            <form method="post" action="account.php#settings" class="customer-form">
              <?= $csrf ?>
              <label>Current password <input name="current_password" type="password" autocomplete="current-password" required></label>
              <label><span><input type="checkbox" name="confirm" value="1" required> Permanently delete my account</span></label>
              <button type="submit" name="action" value="delete" class="btn-rose">Delete account</button>
            </form>
          </details>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
