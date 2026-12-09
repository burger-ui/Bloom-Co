<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/models/order_items.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/services/mailer.php';

function cancelCustomerOrder(PDO $pdo, int $orderId): bool
{
    $pdo->beginTransaction();
    try {
        $cancel = $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ? AND status IN ('Pending', 'Confirmed')");
        $cancel->execute([$orderId]);
        if ($cancel->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $stock = $pdo->prepare('UPDATE products p SET stock_quantity = p.stock_quantity + i.quantity
            FROM order_items i WHERE i.product_id = p.id AND i.order_id = ?
            AND p.stock_quantity IS NOT NULL AND i.stock_deducted IS NOT FALSE');
        $stock->execute([$orderId]);
        $contact = $pdo->prepare("SELECT o.order_number, COALESCE(NULLIF(o.contact_email, ''), u.email) AS email
            FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
        $contact->execute([$orderId]);
        $recipient = $contact->fetch(PDO::FETCH_ASSOC);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
    if (!empty($recipient['email'])) {
        bloomcoSendMail($recipient['email'], 'BloomCo order cancelled', 'Your order ' . $recipient['order_number'] . ' was cancelled.');
    }
    return true;
}

function customerPhoneDigits(string $phone): string
{
    return ltrim(checkoutPhone($phone) ?? '', '+');
}
