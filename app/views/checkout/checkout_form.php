<?php if (!isset($checkoutToken)) { http_response_code(404); exit; } ?>
<?php if ($paymentError !== ''): ?>
  <p class="status-banner" data-flash data-notice="error" role="alert"><?= siteEscape($paymentError) ?></p>
<?php endif; ?>
<form method="POST" action="payment.php" id="paymentForm">
  <fieldset class="checkout-fields">
    <legend>Delivery or pickup</legend>
    <div class="checkout-options">
      <?php foreach (['Delivery', 'Pickup'] as $option): ?>
        <label><input type="radio" name="fulfillment" value="<?= $option ?>" <?= $option === $fulfillment ? 'checked' : '' ?>> <?= $option ?></label>
      <?php endforeach; ?>
    </div>
  <?php if ($savedAddresses): ?>
    <div class="input-group" id="savedAddressGroup">
      <label for="savedAddress">Use a saved delivery address</label>
      <select id="savedAddress">
        <option value="">Choose an address</option>
        <?php foreach ($savedAddresses as $address): ?>
          <option value="<?= (int)$address['id'] ?>"><?= siteEscape($address['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>
  <div class="input-group">
    <label for="customerName">Recipient name</label>
    <input type="text" id="customerName" name="customer_name" required maxlength="150" value="<?= siteEscape($customerName) ?>" autocomplete="shipping name" />
  </div>
  <div class="input-group">
    <label for="contactEmail">Your email for confirmation and order updates</label>
    <input type="email" id="contactEmail" name="contact_email" required maxlength="254" value="<?= siteEscape($contactEmail) ?>" autocomplete="email" />
  </div>
  <div class="input-group">
    <label for="recipientPhone">Recipient phone</label>
    <input type="tel" id="recipientPhone" name="recipient_phone" required maxlength="40" value="<?= siteEscape($recipientPhone) ?>" autocomplete="shipping tel" />
  </div>
  <div class="input-group" id="deliveryAddressGroup">
    <label for="deliveryAddress">Delivery address</label>
    <input type="text" id="deliveryAddress" name="delivery_address" maxlength="1000" value="<?= siteEscape($deliveryAddress) ?>" autocomplete="shipping street-address" />
  </div>
  <div class="input-group">
    <label for="fulfillmentDate">Delivery or pickup date</label>
    <input type="date" id="fulfillmentDate" name="fulfillment_date" required min="<?= $checkoutDay->format('Y-m-d') ?>" max="<?= $checkoutDay->modify('+30 days')->format('Y-m-d') ?>" value="<?= siteEscape($fulfillmentDate) ?>" />
  </div>
  <div class="input-group">
    <label for="fulfillmentSlot">Time slot (Philippine time)</label>
    <select id="fulfillmentSlot" name="fulfillment_slot" aria-describedby="slotMessage" required>
      <option value="">Select a time slot</option>
      <?php foreach (CHECKOUT_SLOTS as $code => $label): ?>
        <option value="<?= siteEscape($code) ?>" <?= $fulfillmentSlot === $code ? 'selected' : '' ?>><?= siteEscape($label) ?></option>
      <?php endforeach; ?>
    </select>
    <p id="slotMessage" role="status"></p>
  </div>
  </fieldset>
  <fieldset class="checkout-fields">
    <legend>Greeting card</legend>
  <div class="input-group">
    <label for="greetingPreset">Greeting template (optional)</label>
    <select id="greetingPreset">
      <option value="">Choose a template</option>
      <?php foreach ($cardPresets as $label => $message): ?>
        <option value="<?= siteEscape($message) ?>"><?= siteEscape($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="input-group">
    <label for="cardNote">Greeting card message (<?= CHECKOUT_CARD_LIMIT ?> characters max)</label>
    <textarea id="cardNote" name="card_note" rows="3" maxlength="<?= CHECKOUT_CARD_LIMIT ?>"><?= siteEscape($cardNote) ?></textarea>
    <p class="store-counter" data-count-for="cardNote"></p>
    <label class="checkout-anonymous"><input type="checkbox" name="anonymous" value="1" <?= $anonymousSender ? 'checked' : '' ?> /> Keep the sender anonymous on the card</label>
  </div>
  </fieldset>
  <fieldset class="checkout-fields">
    <legend>Payment and discounts</legend>
    <div class="input-group">
      <label for="paymentMethod">Payment method</label>
      <select id="paymentMethod" name="payment_method" aria-describedby="paymentAvailability">
        <?php foreach ($paymentMethods as $option): ?>
          <option value="<?= $option ?>" <?= $option === $method ? 'selected' : '' ?>><?= $option ?></option>
        <?php endforeach; ?>
        <option disabled>Credit/debit card (unavailable)</option>
      </select>
      <small id="paymentAvailability">Online payments are arranged with the shop after your order.</small>
    </div>
  <div class="input-group">
    <label for="promoCode">Promo code (optional)</label>
    <input type="text" id="promoCode" name="promo" maxlength="32" value="<?= siteEscape($promo) ?>" autocomplete="off" />
    <button type="button" class="view-all-link" id="previewPromo">Apply promo code</button>
    <p class="quote-status" id="promoFeedback" role="status"></p>
  </div>
  </fieldset>
  <input type="hidden" name="checkout_token" value="<?= $checkoutToken ?>" />
  <input type="hidden" name="cart" id="checkoutCart" />
  <?php if ($loggedInUser === null): ?>
    <p><a href="login.php">Sign in before checkout</a> to track this order in My Orders.</p>
  <?php endif; ?>
  <button type="submit" class="btn-rose checkout-action">Place order</button>
</form>
