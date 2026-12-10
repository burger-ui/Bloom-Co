<?php
declare(strict_types=1);

const ADMIN_ORDER_TRANSITIONS = [
    'Pending' => ['Confirmed', 'Preparing'],
    'Confirmed' => ['Preparing'],
    'Preparing' => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered'],
];
const ADMIN_ORDER_CANCELLABLE = ['Pending', 'Confirmed', 'Preparing', 'Out for Delivery'];
const ADMIN_CARD_EDITABLE = ['Pending', 'Confirmed', 'Preparing'];

function adminOrdersHaveNotes(PDO $pdo): bool
{
    static $has;
    return $has ??= (bool)$pdo->query("SELECT 1 FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'orders' AND column_name = 'internal_notes'")->fetch();
}

function adminOrderId(array $input): int
{
    $id = filter_var(adminInput($input, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException('Choose a valid order.');
    }
    return $id;
}

function adminOrderContact(PDO $pdo, int $id): ?array
{
    $lookup = $pdo->prepare("SELECT o.order_number, o.fulfillment, o.user_id,
        COALESCE(NULLIF(o.contact_email, ''), u.email) AS email
        FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
    $lookup->execute([$id]);
    return $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Moves an order forward to a status chosen from the dropdown. Returns the customer-facing label. */
function adminSetOrderStatus(PDO $pdo, array $input): string
{
    $id = adminOrderId($input);
    $current = adminInput($input, 'current_status');
    $next = adminInput($input, 'status');
    if (!in_array($next, ADMIN_ORDER_TRANSITIONS[$current] ?? [], true)) {
        throw new InvalidArgumentException('Choose a valid order update.');
    }
    $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
    $update->execute([$next, $id, $current]);
    if ($update->rowCount() !== 1) {
        throw new InvalidArgumentException('The order changed. Review its latest status and try again.');
    }
    $order = adminOrderContact($pdo, $id);
    $label = checkoutStatusLabel($next, $order['fulfillment'] ?? 'Delivery');
    if ($order && $order['email']) {
        $help = $order['user_id'] === null
            ? 'Contact the studio if you have questions about this order.'
            : 'Sign in to view your order in My Orders.';
        bloomcoSendMail($order['email'], 'BloomCo order update',
            "Order {$order['order_number']} is now {$label}.\n\n$help");
    }
    return $label;
}

/** Cancels an order, returns stock, and marks a paid order as refunded. Returns the notice text. */
function adminCancelOrder(PDO $pdo, array $input): string
{
    $id = adminOrderId($input);
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT status, payment_status FROM orders WHERE id = ? FOR UPDATE');
        $find->execute([$id]);
        $order = $find->fetch(PDO::FETCH_ASSOC);
        if (!$order || !in_array($order['status'], ADMIN_ORDER_CANCELLABLE, true)) {
            throw new InvalidArgumentException('This order can no longer be cancelled.');
        }
        $refund = $order['payment_status'] === 'Paid';
        $pdo->prepare("UPDATE orders SET status = 'Cancelled', payment_status = ? WHERE id = ?")
            ->execute([$refund ? 'Refunded' : $order['payment_status'], $id]);
        $pdo->prepare('UPDATE products p SET stock_quantity = p.stock_quantity + t.qty
            FROM (SELECT product_id, SUM(quantity) AS qty FROM order_items
                  WHERE order_id = ? AND stock_deducted IS NOT FALSE GROUP BY product_id) t
            WHERE t.product_id = p.id AND p.stock_quantity IS NOT NULL')
            ->execute([$id]);
        $contact = adminOrderContact($pdo, $id);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
    if (!empty($contact['email'])) {
        bloomcoSendMail($contact['email'], 'BloomCo order cancelled', 'Your order ' . $contact['order_number'] . ' was cancelled.');
    }
    return $refund
        ? 'Order cancelled and payment marked Refunded. Return the money to the customer manually.'
        : 'Order cancelled.';
}

function adminSaveOrderDetails(PDO $pdo, array $input): void
{
    $id = adminOrderId($input);
    $card = adminInput($input, 'card_note');
    $notes = adminInput($input, 'internal_notes');
    if (mb_strlen($card, 'UTF-8') > CHECKOUT_CARD_LIMIT) {
        throw new InvalidArgumentException('The card message must be ' . CHECKOUT_CARD_LIMIT . ' characters or fewer.');
    }
    if (mb_strlen($notes, 'UTF-8') > 1000) {
        throw new InvalidArgumentException('Internal notes must be 1,000 characters or fewer.');
    }
    if (!adminOrdersHaveNotes($pdo)) {
        throw new InvalidArgumentException('Run bloomco_order_management_upgrade.sql before saving order notes.');
    }
    $find = $pdo->prepare('SELECT status, card_note FROM orders WHERE id = ?');
    $find->execute([$id]);
    $order = $find->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        throw new InvalidArgumentException('This order no longer exists.');
    }
    if ($card !== (string)($order['card_note'] ?? '') && !in_array($order['status'], ADMIN_CARD_EDITABLE, true)) {
        throw new InvalidArgumentException('The card message can only be changed before the order goes out.');
    }
    $pdo->prepare('UPDATE orders SET card_note = ?, internal_notes = ? WHERE id = ?')
        ->execute([$card === '' ? null : $card, $notes === '' ? null : $notes, $id]);
}

/** Only cancelled orders can be deleted, so sales records of real orders are never lost. */
function adminDeleteOrder(PDO $pdo, array $input): void
{
    $delete = $pdo->prepare("DELETE FROM orders WHERE id = ? AND status = 'Cancelled'");
    $delete->execute([adminOrderId($input)]);
    if ($delete->rowCount() !== 1) {
        throw new InvalidArgumentException('Only cancelled orders can be deleted.');
    }
}
