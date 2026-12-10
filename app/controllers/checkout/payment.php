<?php
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/models/customer_cart.php';
require_once BLOOMCO_APP . '/services/mailer.php';

$loggedInUser = $_SESSION['bloomco_user'] ?? null;
$paymentError = '';
$checkoutToken = $_SESSION['bloomco_checkout_token'] ??= bin2hex(random_bytes(32));
$customerName = $loggedInUser['name'] ?? '';
$contactEmail = $loggedInUser['email'] ?? '';
$recipientPhone = '';
$deliveryAddress = '';
$cardNote = '';
$promo = '';
$fulfillment = 'Delivery';
$fulfillmentDate = '';
$fulfillmentSlot = '';
$anonymousSender = false;
$method = 'Cash on Delivery';
$paymentMethods = ['GCash', 'Maya', 'Bank Transfer', 'Cash on Delivery'];
$checkoutDay = checkoutNow();
$dateRange = [$checkoutDay->format('Y-m-d'), $checkoutDay->modify('+30 days')->format('Y-m-d')];
$blackoutDates = db()->prepare('SELECT blackout_date FROM fulfillment_blackouts WHERE blackout_date BETWEEN ? AND ?');
$blackoutDates->execute($dateRange);
$blackouts = $blackoutDates->fetchAll(PDO::FETCH_COLUMN);
$slots = db()->prepare("SELECT s.fulfillment_date, s.slot_code
    FROM fulfillment_slots s
    LEFT JOIN orders o ON o.fulfillment_date = s.fulfillment_date AND o.fulfillment_slot = s.slot_code
        AND o.status <> 'Cancelled'
    WHERE s.fulfillment_date BETWEEN ? AND ?
    GROUP BY s.fulfillment_date, s.slot_code, s.capacity
    HAVING COUNT(o.id) >= s.capacity");
$slots->execute($dateRange);
$fullSlots = [];
foreach ($slots->fetchAll(PDO::FETCH_ASSOC) as $slot) {
    $fullSlots[$slot['fulfillment_date']][] = $slot['slot_code'];
}
// Greeting card messages are managed under Content and Promotions (card_templates table).
$cardPresets = [];
foreach (contentCardTemplates() ?? [
    ['occasion' => 'Birthday', 'message' => 'Happy birthday! Wishing you a wonderful day filled with joy.'],
    ['occasion' => 'Anniversary', 'message' => "Happy anniversary! Here's to many more wonderful moments together."],
    ['occasion' => 'Get Well', 'message' => 'Thinking of you and wishing you a full and speedy recovery.'],
    ['occasion' => 'Sympathy', 'message' => 'Thinking of you and sending heartfelt condolences.'],
] as $template) {
    $label = $template['occasion'];
    for ($n = 2; isset($cardPresets[$label]); $n++) {
        $label = $template['occasion'] . ' ' . $n;
    }
    if (mb_strlen($template['message'], 'UTF-8') <= CHECKOUT_CARD_LIMIT) {
        $cardPresets[$label] = $template['message'];
    }
}
$savedAddresses = [];
if (isset($loggedInUser['id'])) {
    $addresses = db()->prepare('SELECT id, label, recipient_name, phone, address FROM customer_addresses WHERE user_id = ? ORDER BY label');
    $addresses->execute([(int)$loggedInUser['id']]);
    $savedAddresses = $addresses->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = static fn(string $key): string => trim((string)filter_input(INPUT_POST, $key));
    $customerName = $input('customer_name');
    $contactEmail = strtolower($input('contact_email'));
    $recipientPhone = $input('recipient_phone');
    $deliveryAddress = $input('delivery_address');
    $method = $input('payment_method');
    $cardNote = $input('card_note');
    $promo = strtoupper($input('promo'));
    $fulfillment = $input('fulfillment');
    $fulfillmentDate = $input('fulfillment_date');
    $fulfillmentSlot = $input('fulfillment_slot');
    $anonymousSender = $input('anonymous') === '1';
    $pdo = null;

    try {
        if (!hash_equals($checkoutToken, $input('checkout_token'))) {
            throw new DomainException('This checkout has expired. Review your bag and submit again.');
        }
        $phone = checkoutPhone($recipientPhone);
        if ($customerName === '' || mb_strlen($customerName) > 150 || !$phone
            || strlen($contactEmail) > 254 || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid recipient name, contact email and phone number.');
        }
        if (($fulfillment === 'Delivery' && $deliveryAddress === '') || mb_strlen($deliveryAddress) > 1000
            || mb_strlen($cardNote) > CHECKOUT_CARD_LIMIT || !in_array($method, $paymentMethods, true)) {
            throw new DomainException('Review your delivery address, payment method and greeting message.');
        }

        $quantities = checkoutCart($input('cart'));
        $pdo = db();
        $pdo->beginTransaction();
        $totals = checkoutTotals($pdo, $quantities, $promo, $fulfillment, true);
        checkoutReserveSlot($pdo, $fulfillmentDate, $fulfillmentSlot, $totals['products']);

        $orderNumber = 'BLM-' . strtoupper(bin2hex(random_bytes(8)));
        $saveOrder = $pdo->prepare(
            'INSERT INTO orders (order_number, user_id, customer_name, delivery_address, card_note, payment_method,
             total_php, contact_email, recipient_phone, fulfillment, fulfillment_date, fulfillment_slot,
             anonymous_sender, subtotal_php, discount_php, delivery_fee_php, promo_code)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id'
        );
        $saveOrder->execute([
            $orderNumber, $loggedInUser['id'] ?? null, $customerName,
            $fulfillment === 'Delivery' ? $deliveryAddress : '', $cardNote === '' ? null : $cardNote, $method,
            checkoutDecimal($totals['total']), $contactEmail, $phone, $fulfillment, $fulfillmentDate, $fulfillmentSlot,
            (int)$anonymousSender, checkoutDecimal($totals['subtotal']), checkoutDecimal($totals['discount']),
            checkoutDecimal($totals['fee']), $promo === '' ? null : $promo,
        ]);
        $orderId = (int)$saveOrder->fetchColumn();
        $saveItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price_php, stock_deducted)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $deductStock = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');
        foreach ($totals['products'] as $id => $product) {
            $quantity = $quantities[$id];
            $stockTracked = $product['stock_quantity'] !== null;
            $saveItem->execute([$orderId, $id, $product['name'], $quantity, $product['effective_price'], (int)$stockTracked]);
            if ($stockTracked) {
                $deductStock->execute([$quantity, $id]);
            }
        }
        if (isset($loggedInUser['id'])) {
            clearCustomerCart((int)$loggedInUser['id']);
        }
        $pdo->commit();
        unset($_SESSION['bloomco_checkout_token']);
        $_SESSION['bloomco_just_ordered'] = $orderNumber;
        $storeUrl = bloomcoBaseUrl();
        $trackingInstructions = $loggedInUser === null
            ? 'Keep this order number and contact the studio at ' . $storeUrl . '/contact.php if you need help with your guest order.'
            : 'Sign in to view your order at ' . $storeUrl . '/account.php#orders.';
        $emailText = 'BloomCo received order ' . $orderNumber . ".\n\n"
            . 'Total: PHP ' . checkoutDecimal($totals['total']) . "\n"
            . $fulfillment . ': ' . $fulfillmentDate . ', ' . CHECKOUT_SLOTS[$fulfillmentSlot] . " (Philippine time)\n\n"
            . $trackingInstructions;
        bloomcoSendMail($contactEmail, 'BloomCo order ' . $orderNumber, $emailText);
        header('Location: receipt.php?order=' . rawurlencode($orderNumber), true, 303);
        exit;
    } catch (DomainException $exception) {
        $paymentError = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo checkout error ' . $exception->getCode());
        $paymentError = 'Your order could not be saved. Please try again.';
    } finally {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

require BLOOMCO_APP . '/views/checkout/payment.php';
