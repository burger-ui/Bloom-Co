<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Order <?= siteEscape($number) ?> | <?= siteText('site_name') ?></title>
  <?php if (!$download): ?>
    <link rel="stylesheet" href="assets/css/style.css" />
    <?php renderStorefrontHead(false); ?>
  <?php endif; ?>
  <style>
    body { font-family: system-ui, sans-serif; }
    .receipt { width: min(100% - 2rem, 42rem); margin: 2rem auto; }
    .receipt h1, .receipt h2 { margin: .8rem 0 .35rem; }
    .receipt table { width: 100%; border-collapse: collapse; }
    .receipt th, .receipt td { padding: .4rem .15rem; border-bottom: 1px solid #d6d6d6; text-align: left; }
    .receipt th:last-child, .receipt td:last-child { text-align: right; }
    .receipt nav { display: flex; flex-wrap: wrap; gap: 1rem; margin-block: 1.5rem; }
    .receipt dl { display: grid; grid-template-columns: 1fr auto; gap: .35rem 1rem; margin-block: 1rem; }
    .receipt dd { margin: 0; text-align: right; }
  </style>
</head>
<body>
<?php if (!$download) { renderCustomerHeader(); } ?>
<main id="main" class="receipt<?= $download ? '' : ' receipt-screen' ?>">
  <p><?= siteText('site_name') ?></p>
  <h1><?= $justOrdered ? 'Order placed' : ($isPaid ? 'Payment receipt' : 'Order summary') ?></h1>
  <p>Order <strong><?= siteEscape($number) ?></strong></p>
  <?php if ($guestConfirmation): ?>
    <p>Payment method <?= siteEscape($order['payment_method']) ?>. Keep your order number if you need to contact the studio.</p>
  <?php else: ?>
    <p><?= siteEscape(checkoutStatusLabel($order['status'], $order['fulfillment'])) ?> · Payment <?= siteEscape(strtolower($order['payment_status'])) ?> by <?= siteEscape($order['payment_method']) ?></p>
    <?php if (!$isPaid): ?><p>This summary records your order. Payment has <?php if ($order['payment_status'] === 'Pending'): ?>yet to be confirmed<?php else: ?>a status of <?= siteEscape(strtolower($order['payment_status'])) ?><?php endif; ?>.</p><?php endif; ?>
  <?php endif; ?>
  <h2><?= siteEscape($order['fulfillment']) ?></h2>
  <?php if ($schedule !== ''): ?><p><?= siteEscape($schedule) ?></p><?php endif; ?>
  <p><?= siteEscape($order['customer_name']) ?></p>
  <?php if ($order['delivery_address'] !== ''): ?><p><?= siteEscape($order['delivery_address']) ?></p><?php endif; ?>
  <?php if ($order['card_note'] !== null): ?><p>Greeting card<?= $order['anonymous_sender'] ? ' (anonymous)' : '' ?>: <?= siteEscape($order['card_note']) ?></p><?php endif; ?>
  <h2>Items</h2>
  <table>
    <thead><tr><th scope="col">Product</th><th scope="col">Quantity</th><th scope="col">Line total</th></tr></thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr><td><?= siteEscape($item['product_name']) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= $price((float)$item['unit_price_php'] * (int)$item['quantity']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <dl>
    <dt>Items subtotal</dt><dd><?= $price($subtotal) ?></dd>
    <dt>Discounts</dt><dd><?= $price($order['discount_php']) ?></dd>
    <dt>Delivery fee</dt><dd><?= $price($order['delivery_fee_php']) ?></dd>
    <dt><strong>Total</strong></dt><dd><strong><?= $price($order['total_php']) ?></strong></dd>
  </dl>
  <?php if (!$download): ?>
    <nav>
      <?php if ($guestConfirmation): ?>
        <a href="contact.php">Contact the studio</a>
      <?php else: ?>
        <a href="?order=<?= rawurlencode($number) ?>&amp;download=1">Download <?= $isPaid ? 'receipt' : 'order summary' ?></a>
        <a href="account.php#orders">Go to my orders</a>
      <?php endif; ?>
      <a href="products.php">Continue shopping</a>
    </nav>
  <?php endif; ?>
</main>
<?php if ($justOrdered): ?>
  <script>
    localStorage.removeItem("bloomco_bag");
    sessionStorage.removeItem("bloomco_promo");
    sessionStorage.removeItem("bloomco_greeting");
  </script>
<?php endif; ?>
</body>
</html>
