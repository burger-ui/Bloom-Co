<?php
$e = static fn($value): string => siteEscape((string)$value);
$user = $_SESSION['bloomco_user'] ?? [];
$initial = mb_strtoupper(mb_substr((string)($user['name'] ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8');
$statusText = static fn(string $status, string $fulfillment): string => match ($status) {
    'Pending' => 'Pending',
    'Confirmed' => 'Confirmed',
    default => checkoutStatusLabel($status, $fulfillment),
};
$hidden = fn(string $action, int $id): string => '<input type="hidden" name="csrf" value="' . siteEscape($csrf) . '" />'
    . '<input type="hidden" name="action" value="' . $action . '" /><input type="hidden" name="id" value="' . $id . '" />';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Orders — Admin Dashboard | <?= siteText('site_name') ?></title>
  <?php renderStorefrontHead(false); ?>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-products.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-manage.css') ?>" />
  <script src="<?= storeAsset('assets/js/admin-manage.js') ?>" defer></script>
</head>
<body class="ap-body" data-today="<?= $e($today) ?>">
<div class="ap-shell">
  <?php renderAdminSidebar('orders'); ?>

  <main class="ap-main am-orders" id="main">
    <header class="ap-topbar">
      <div class="ap-search">
        <label for="orderSearch" class="ap-sr-only">Search orders</label>
        <input type="search" id="orderSearch" maxlength="100" placeholder="Search orders by number, name, phone or item.." autocomplete="off" />
      </div>
      <div class="ap-user"><span class="ap-avatar" aria-hidden="true"><?= $e($initial) ?></span><span><?= $e($user['name'] ?? 'Admin') ?></span></div>
    </header>

    <?php if ($notice !== ''): ?><p class="ap-alert ap-alert-ok" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <section class="am-filters" aria-label="Filter orders">
      <select id="fStatus" aria-label="Order status">
        <option value="">All statuses</option>
        <?php foreach (['Pending', 'Confirmed', 'Preparing', 'Out for Delivery', 'Delivered', 'Cancelled'] as $s): ?>
          <option><?= $e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="fDate" aria-label="Delivery or pickup date">
        <option value="">Any date</option>
        <option value="today">Today</option>
        <option value="tomorrow">Tomorrow</option>
        <option value="week">Next 7 days</option>
        <option value="past">Earlier dates</option>
        <option value="none">No date set</option>
      </select>
      <select id="fPayment" aria-label="Payment method">
        <option value="">All payment methods</option>
        <?php foreach (['GCash', 'Maya', 'Bank Transfer', 'Cash on Delivery'] as $m): ?>
          <option><?= $e($m) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="fType" aria-label="Delivery type">
        <option value="">Delivery and pickup</option>
        <option>Delivery</option>
        <option>Pickup</option>
      </select>
      <button type="button" class="ap-btn am-print" data-print="slips"><?= adminIcon('print') ?> Print Order Slips</button>
      <button type="button" class="ap-btn am-print" data-print="delivery"><?= adminIcon('print') ?> Print Delivery List</button>
      <button type="button" class="ap-btn am-print" data-print="cards"><?= adminIcon('print') ?> Print Card Messages</button>
    </section>

    <p class="ap-count" id="orderCount" role="status">Showing <?= count($orders) ?> of <?= count($orders) ?> orders</p>
    <p class="ap-hint am-print-hint">Printing uses the orders currently shown, so filter first. Cancelled orders are skipped.</p>

    <div class="ap-table-wrap">
      <table class="ap-table">
        <thead>
          <tr>
            <th scope="col">Order ID</th><th scope="col">Customer Name</th><th scope="col">Delivery Type &amp; Date</th>
            <th scope="col">Payment Status</th><th scope="col">Order Status</th><th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody id="orderRows">
        <?php foreach ($orders as $o):
            $id = (int)$o['id'];
            $status = $o['status'];
            $f = $o['fulfillment'] ?? 'Delivery';
            $slot = CHECKOUT_SLOTS[$o['fulfillment_slot'] ?? ''] ?? (string)($o['fulfillment_slot'] ?? '');
            $schedule = trim(($o['fulfillment_date'] ?? '') . ' ' . $slot);
            $next = ADMIN_ORDER_TRANSITIONS[$status] ?? [];
            $search = mb_strtolower(implode(' ', [$o['order_number'], $o['customer_name'], $o['contact_email'], $o['recipient_phone'],
                $o['payment_method'], str_replace('||', ', ', (string)$o['items'])]), 'UTF-8');
            ?>
          <tr data-order-row data-id="<?= $id ?>" data-search="<?= $e($search) ?>" data-status="<?= $e($status) ?>"
              data-date="<?= $e($o['fulfillment_date'] ?? '') ?>" data-method="<?= $e($o['payment_method']) ?>" data-type="<?= $e($f) ?>">
            <td><strong><?= $e($o['order_number']) ?></strong><br><small class="ap-muted"><?= $e(substr((string)$o['created_at'], 0, 10)) ?></small></td>
            <td class="ap-name"><?= $e($o['customer_name']) ?></td>
            <td><?= $e($f) ?><br><em class="ap-muted"><?= $e($schedule !== '' ? $schedule : 'Schedule pending') ?></em></td>
            <td>
              <?php if ($canManageOrders && $o['payment_status'] === 'Pending' && $status !== 'Cancelled'): ?>
                <form method="post" action="admin_orders.php" data-confirm="Confirm that payment for <?= $e($o['order_number']) ?> has been received?">
                  <?= $hidden('payment', $id) ?>
                  <input type="hidden" name="current_payment" value="Pending" />
                  <input type="hidden" name="payment_status" value="Paid" />
                  <button type="submit" class="ap-btn am-pay-btn">Confirm Payment</button>
                </form>
              <?php else:
                $label = $o['payment_status'] === 'Pending' ? 'Unpaid' : $o['payment_status']; ?>
                <span class="ap-chip ap-chip-<?= $e(strtolower($label)) ?>"><?= $e($label) ?></span>
              <?php endif; ?>
              <br><small class="ap-muted"><?= $e($o['payment_method']) ?></small>
            </td>
            <td>
              <?php if ($next && $canManageOrders): ?>
                <form method="post" action="admin_orders.php">
                  <?= $hidden('set_status', $id) ?>
                  <input type="hidden" name="current_status" value="<?= $e($status) ?>" />
                  <label class="ap-sr-only" for="st-<?= $id ?>">Order status for <?= $e($o['order_number']) ?></label>
                  <select id="st-<?= $id ?>" name="status" class="am-status-select" data-autosubmit data-current="<?= $e($status) ?>" data-order="<?= $e($o['order_number']) ?>">
                    <option value="<?= $e($status) ?>" selected><?= $e($statusText($status, $f)) ?></option>
                    <?php foreach ($next as $n): ?><option value="<?= $e($n) ?>"><?= $e($statusText($n, $f)) ?></option><?php endforeach; ?>
                  </select>
                  <noscript><button type="submit" class="ap-btn ap-btn-ghost">Update</button></noscript>
                </form>
              <?php else: ?>
                <span class="ap-chip ap-chip-<?= $status === 'Delivered' ? 'delivered' : ($status === 'Cancelled' ? 'cancelled' : 'unpaid') ?>"><?= $e($statusText($status, $f)) ?></span>
              <?php endif; ?>
            </td>
            <td class="ap-actions">
              <button type="button" class="am-icon-btn" data-open-order="<?= $id ?>" aria-label="View order <?= $e($o['order_number']) ?>"><?= adminIcon('eye') ?></button>
              <?php if ($canManageOrders): ?>
              <button type="button" class="am-icon-btn" data-open-order="<?= $id ?>" data-edit aria-label="Edit order <?= $e($o['order_number']) ?>"><?= adminIcon('edit') ?></button>
              <form method="post" action="admin_orders.php" data-confirm="Permanently delete cancelled order <?= $e($o['order_number']) ?>?">
                <?= $hidden('delete', $id) ?>
                <?php if ($status === 'Cancelled'): ?>
                  <button type="submit" class="am-icon-btn is-danger" aria-label="Delete order <?= $e($o['order_number']) ?>"><?= adminIcon('trash') ?></button>
                <?php else: ?>
                  <button type="button" class="am-icon-btn is-danger" aria-disabled="true" title="Only cancelled orders can be deleted" aria-label="Delete order <?= $e($o['order_number']) ?> (only cancelled orders can be deleted)"><?= adminIcon('trash') ?></button>
                <?php endif; ?>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="ap-empty" id="orderEmpty" <?= $orders ? 'hidden' : '' ?>>No orders match these filters.</p>
    </div>
  </main>
</div>

<dialog class="am-drawer" id="orderDrawer" aria-labelledby="orderDrawerTitle">
  <div class="am-drawer-head">
    <h2 id="orderDrawerTitle">Order Details</h2>
    <button type="button" class="ap-btn ap-btn-ghost" data-close-dialog>Close</button>
  </div>
  <dl class="am-summary" id="orderSummary"></dl>

  <h3>Delivery Details</h3>
  <dl class="am-summary" id="orderDelivery"></dl>

  <form method="post" action="admin_orders.php" id="detailsForm">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
    <input type="hidden" name="action" value="details" />
    <input type="hidden" name="id" value="" />

    <div class="am-field-head">
      <h3><label for="orderCard">Greeting Card Message</label></h3>
      <span>
        <button type="button" class="am-icon-btn" id="cardEdit" aria-label="Edit card message"><?= adminIcon('edit') ?></button>
        <button type="button" class="am-icon-btn" id="cardCopy" aria-label="Copy card message"><?= adminIcon('copy') ?></button>
      </span>
    </div>
    <textarea id="orderCard" name="card_note" rows="4" maxlength="<?= CHECKOUT_CARD_LIMIT ?>" readonly></textarea>
    <p class="ap-hint" id="cardMeta" role="status"></p>

    <button type="submit" class="ap-btn am-btn-danger am-block" form="cancelForm" id="cancelBtn">Cancel Order / Refund</button>

    <h3><label for="orderNotes">Internal Notes / Remarks</label></h3>
    <textarea id="orderNotes" name="internal_notes" rows="4" maxlength="1000" placeholder="<?= $canManageOrders ? 'Add notes....' : 'No notes.' ?>"<?= $canManageOrders ? '' : ' readonly' ?>></textarea>
    <?php if ($canManageOrders): ?><button type="submit" class="ap-btn am-btn-sage am-block">Save</button><?php endif; ?>
  </form>

  <form method="post" action="admin_orders.php" id="cancelForm" data-confirm="Cancel this order? Stock is returned and a paid order is marked Refunded.">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
    <input type="hidden" name="action" value="cancel" />
    <input type="hidden" name="id" value="" />
  </form>
</dialog>

<div id="printArea" aria-hidden="true"></div>
<script type="application/json" id="orderData"><?= json_encode($orderData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
