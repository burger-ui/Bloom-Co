<?php
declare(strict_types=1);

function renderCustomerOrder(array $order, array $items): void
{
    $fulfillment = $order['fulfillment'] ?? 'Delivery';
    $stages = array_map(static fn(string $stage): string => checkoutStatusLabel($stage, $fulfillment),
        ['Pending', 'Preparing', 'Out for Delivery', 'Delivered']);
    $status = checkoutStatusLabel($order['status'], $fulfillment);
    $current = array_search($status, $stages, true);
    ?>
    <p><strong>Order <?= siteEscape($order['order_number']) ?></strong> · <?= siteEscape($status) ?></p>
    <?php if ($current !== false): ?>
      <ol class="order-steps" aria-label="Order progress">
        <?php foreach ($stages as $index => $stage): ?>
          <li <?= $index === $current ? 'aria-current="step"' : '' ?>><?= siteEscape($stage) ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <p><?= siteEscape($order['fulfillment'] ?? 'Delivery') ?> · <?= siteEscape(trim(($order['fulfillment_date'] ?? '') . ' ' . (CHECKOUT_SLOTS[$order['fulfillment_slot'] ?? ''] ?? $order['fulfillment_slot'] ?? '')) ?: 'Schedule pending') ?></p>
    <p><?= siteEscape($order['customer_name']) ?><?php if (!empty($order['recipient_phone'])): ?> · <?= siteEscape($order['recipient_phone']) ?><?php endif; ?></p>
    <?php if ($order['delivery_address'] !== ''): ?><p><?= siteEscape($order['delivery_address']) ?></p><?php endif; ?>
    <?php if ($order['card_note'] !== null && $order['card_note'] !== ''): ?><p>Card message<br><?= nl2br(siteEscape($order['card_note'])) ?></p><?php endif; ?>
    <ul class="order-lines"><?php foreach ($items as $item): ?>
      <li><?= (int)$item['quantity'] ?> × <?= siteEscape($item['product_name']) ?></li>
    <?php endforeach; ?></ul>
    <p>Total <strong>₱<?= number_format((float)$order['total_php'], 2) ?></strong> · <?= siteEscape($order['payment_status']) ?></p>
    <?php
}
