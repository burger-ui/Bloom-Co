<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/checkout.php';

header('Cache-Control: private, no-store');
header('Referrer-Policy: same-origin');
$number = $_GET['order'] ?? null;
if (!is_string($number) || !preg_match('/\ABLM-[A-Z0-9]{1,28}\z/', $number)) {
    http_response_code(404);
    exit('Order not found.');
}

$userId = $_SESSION['bloomco_user']['id'] ?? null;
$download = isset($_GET['download']);
$justOrdered = !$download && ($_SESSION['bloomco_just_ordered'] ?? null) === $number;
$guestConfirmation = $userId === null;
if ($guestConfirmation && !$justOrdered) {
    http_response_code(404);
    exit('Order not found.');
}

$find = db()->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id IS NOT DISTINCT FROM ?');
$find->execute([$number, $userId]);
$order = $find->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$find = db()->prepare('SELECT product_name, quantity, unit_price_php FROM order_items WHERE order_id = ? ORDER BY product_name');
$find->execute([$order['id']]);
$items = $find->fetchAll(PDO::FETCH_ASSOC);
if ($justOrdered) {
    unset($_SESSION['bloomco_just_ordered']);
}
if ($download) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $number . '-receipt.html"');
}

$price = static fn($value) => '₱' . number_format((float)$value, 2);
$subtotal = $order['subtotal_php'] ?? $order['total_php'];
$schedule = $order['fulfillment_date'] ? trim($order['fulfillment_date'] . ' '
    . (CHECKOUT_SLOTS[$order['fulfillment_slot']] ?? $order['fulfillment_slot'] ?? '')) : '';
$isPaid = $order['payment_status'] === 'Paid';

require BLOOMCO_APP . '/views/customer/receipt.php';
