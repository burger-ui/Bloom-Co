<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Track an order | <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/customer-account.css">
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="track">
  <?php renderCustomerHeader('track.php', true); ?>
  <main id="main" class="customer-account tracking-page">
    <div class="tracking-feature">
      <h1 class="section-heading">Track a guest order</h1>
      <p>Use the order number from your confirmation email or receipt.</p>
      <a class="store-text-link" href="account.php#orders">Go to my orders</a>
    </div>
    <?php if ($notice): ?><p class="status-banner" data-flash data-notice="success" role="status"><?= siteEscape($notice) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="status-banner" data-flash data-notice="error" role="alert"><?= siteEscape($error) ?></p><?php endif; ?>
    <form method="post" class="customer-panel customer-form">
      <input type="hidden" name="csrf" value="<?= siteEscape($token) ?>">
      <label>Order number <input name="number" required maxlength="32" placeholder="BLM-…" autocapitalize="characters" spellcheck="false" value="<?= siteEscape($input('number')) ?>"></label>
      <label>Checkout email or recipient phone <input name="contact" required maxlength="254"></label>
      <button class="btn-rose" type="submit">Find order</button>
    </form>
    <?php if ($order !== null): ?>
      <section class="customer-panel">
        <?php renderCustomerOrder($order, customerOrderItems(db(), (int)$order['id'])); ?>
        <a href="receipt.php?order=<?= rawurlencode($order['order_number']) ?>&amp;download=1">Download receipt</a>
        <?php if (in_array($order['status'], ['Pending', 'Confirmed'], true)): ?>
          <form method="post" class="customer-form">
            <input type="hidden" name="csrf" value="<?= siteEscape($token) ?>">
            <input type="hidden" name="number" value="<?= siteEscape($order['order_number']) ?>">
            <button type="submit" name="action" value="cancel" class="btn-rose">Cancel order</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
