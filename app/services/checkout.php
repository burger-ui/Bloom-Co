<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/config/database.php';
require_once BLOOMCO_APP . '/models/site_settings.php';

const CHECKOUT_DELIVERY_CENTS = 15000;
const CHECKOUT_CARD_LIMIT = 180;
const CHECKOUT_SLOTS = [
    '09:00-12:00' => '9:00 AM – 12:00 PM',
    '12:00-15:00' => '12:00 PM – 3:00 PM',
    '15:00-18:00' => '3:00 PM – 6:00 PM',
];

function checkoutNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
}

function checkoutStatusLabel(string $status, string $fulfillment): string
{
    return match ($status) {
        'Pending', 'Confirmed' => 'Order Placed',
        'Out for Delivery' => $fulfillment === 'Pickup' ? 'Ready for Pickup' : $status,
        'Delivered' => $fulfillment === 'Pickup' ? 'Picked Up' : $status,
        default => $status,
    };
}

function checkoutPhone(string $phone): ?string
{
    $phone = preg_replace('/[\s().-]/', '', $phone);
    if (preg_match('/\A09\d{9}\z/', $phone)) {
        return '+63' . substr($phone, 1);
    }
    return preg_match('/\A\+?[1-9]\d{7,14}\z/', $phone) ? $phone : null;
}

function checkoutCents(string $amount): int
{
    return (int)str_replace('.', '', $amount);
}

function checkoutDeliveryCents(): int
{
    $fee = siteSettings()['checkout_delivery_fee'];
    if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $fee)) {
        return CHECKOUT_DELIVERY_CENTS;
    }
    [$pesos, $cents] = array_pad(explode('.', $fee, 2), 2, '');
    return (int)$pesos * 100 + (int)str_pad($cents, 2, '0');
}

function checkoutDecimal(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function checkoutCart(string $json): array
{
    $cart = json_decode($json, true, 8);
    if (!is_array($cart) || count($cart) < 1 || count($cart) > 100 || !array_is_list($cart)) {
        throw new DomainException('Add bouquets to your bag before placing an order.');
    }

    $quantities = [];
    foreach ($cart as $line) {
        $id = $line['id'] ?? null;
        $quantity = $line['qty'] ?? null;
        if (!is_int($id) || $id < 1 || $id > 4294967295 || !is_int($quantity)
            || $quantity < 1 || $quantity > 999 || isset($quantities[$id])) {
            throw new DomainException('Review the items and quantities in your bag.');
        }
        $quantities[$id] = $quantity;
    }
    ksort($quantities, SORT_NUMERIC);
    return $quantities;
}

function checkoutTotals(PDO $db, array $quantities, string $promo, string $fulfillment, bool $lock = false): array
{
    if (!in_array($fulfillment, ['Delivery', 'Pickup'], true)) {
        throw new DomainException('Choose delivery or pickup.');
    }
    $find = $db->prepare(
        'SELECT id, name, price_php, stock_quantity, available_tomorrow,
            LEAST(sale_price_php, price_php) AS effective_price
         FROM products WHERE id = ? AND is_active' . ($lock ? ' FOR UPDATE' : '')
    );
    $products = [];
    $subtotal = 0;
    $saleDiscount = 0;
    foreach ($quantities as $id => $quantity) {
        $find->execute([$id]);
        $product = $find->fetch(PDO::FETCH_ASSOC);
        if (!$product || ($product['stock_quantity'] !== null && $quantity > (int)$product['stock_quantity'])) {
            throw new DomainException('A bouquet in your bag has insufficient stock or is unavailable. Review your bag.');
        }
        $subtotal += checkoutCents($product['price_php']) * $quantity;
        $saleDiscount += (checkoutCents($product['price_php']) - checkoutCents($product['effective_price'])) * $quantity;
        $products[$id] = $product;
    }
    $promoDiscount = 0;
    if ($promo !== '') {
        if (!preg_match('/\A[A-Z0-9_-]{1,32}\z/', $promo)) {
            throw new DomainException('Enter a valid promo code.');
        }
        $lookup = $db->prepare('SELECT percent_off FROM promo_codes WHERE code = ? AND is_active');
        $lookup->execute([$promo]);
        $percent = $lookup->fetchColumn();
        if (!$percent) {
            throw new DomainException('That promo code is unavailable.');
        }
        $promoDiscount = intdiv(($subtotal - $saleDiscount) * (int)$percent + 50, 100);
    }
    $fee = $fulfillment === 'Delivery' ? checkoutDeliveryCents() : 0;
    $discount = $saleDiscount + $promoDiscount;
    $total = $subtotal - $discount + $fee;
    if ($subtotal > 999999999999 || $total > 999999999999) {
        throw new DomainException('This order exceeds the checkout limit.');
    }
    return compact('products', 'subtotal', 'discount', 'fee', 'total');
}

function checkoutReserveSlot(PDO $db, string $date, string $slot, array $products): void
{
    $now = checkoutNow();
    $scheduled = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($slot, 0, 5), $now->getTimezone());
    if (!isset(CHECKOUT_SLOTS[$slot]) || !$scheduled || $scheduled->format('Y-m-d') !== $date
        || $scheduled <= $now || $date > $now->modify('+30 days')->format('Y-m-d')) {
        throw new DomainException('Choose a future delivery or pickup slot within 30 days.');
    }
    $blackout = $db->prepare('SELECT 1 FROM fulfillment_blackouts WHERE blackout_date = ?');
    $blackout->execute([$date]);
    if ($blackout->fetchColumn()) {
        throw new DomainException('The shop is unavailable on that date. Choose another date.');
    }
    foreach ($products as $product) {
        if ($product['available_tomorrow'] && $date === $now->format('Y-m-d')) {
            throw new DomainException('A bouquet in your bag is available from tomorrow. Choose a later date.');
        }
    }
    $create = $db->prepare('INSERT INTO fulfillment_slots (fulfillment_date, slot_code)
                            VALUES (?, ?) ON CONFLICT (fulfillment_date, slot_code) DO NOTHING');
    $create->execute([$date, $slot]);
    $lock = $db->prepare('SELECT capacity FROM fulfillment_slots
                          WHERE fulfillment_date = ? AND slot_code = ? FOR UPDATE');
    $lock->execute([$date, $slot]);
    $capacity = (int)$lock->fetchColumn();
    // The slot lock serializes bookings for this date and time.
    $bookings = $db->prepare("SELECT COUNT(*) FROM orders WHERE fulfillment_date = ?
                              AND fulfillment_slot = ? AND status <> 'Cancelled'");
    $bookings->execute([$date, $slot]);
    if ((int)$bookings->fetchColumn() >= $capacity) {
        throw new DomainException('That time slot is full. Choose another time.');
    }
}

