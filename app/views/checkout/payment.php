<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment &amp; Checkout — <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/style.css') ?>" />
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="payment">
  <?php renderCustomerHeader('', true); ?>
  <main id="main" class="store-main">

  <section class="section-wrap page-section">
    <h1 class="section-heading"><?= siteText('checkout_title') ?></h1>
    <div class="info-grid checkout-grid">
      <aside class="info-box checkout-summary" aria-labelledby="summaryTitle">
        <h2 class="section-heading" id="summaryTitle">Order summary</h2>
        <div class="checkout-empty" id="checkoutEmpty">
          <p>Your bag is empty.</p>
          <a class="view-all-link" href="products.php">Browse bouquets</a>
        </div>
        <div id="checkoutTotals" hidden>
          <dl class="checkout-total">
            <dt>Total</dt><dd id="summaryTotal">&mdash;</dd>
          </dl>
          <details class="checkout-breakdown" id="checkoutBreakdown" open>
            <summary>Items and price breakdown</summary>
            <ul class="checkout-preview-items" id="checkoutPreviewItems"></ul>
            <dl class="checkout-totals">
              <dt>Items subtotal</dt><dd id="summarySubtotal">&mdash;</dd>
              <dt>Discounts</dt><dd id="summaryDiscount">&mdash;</dd>
              <dt>Delivery fee</dt><dd id="summaryFee">&mdash;</dd>
            </dl>
          </details>
        </div>
        <p id="quoteMessage" class="quote-status" role="status"></p>
      </aside>
      <div class="info-box checkout-entry">
        <?php require BLOOMCO_APP . '/views/checkout/checkout_form.php'; ?>
      </div>
    </div>
  </section>

  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
  <script type="application/json" id="checkoutData"><?= json_encode([
    'blackouts' => $blackouts,
    'fullSlots' => $fullSlots,
    'today' => $checkoutDay->format('Y-m-d'),
    'clock' => $checkoutDay->format('H:i'),
    'addresses' => $savedAddresses,
  ], JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
  <script src="<?= storeAsset('assets/js/checkout.js') ?>" defer></script>
</body>
</html>
