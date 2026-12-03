<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/customer_orders.php';
require_once BLOOMCO_APP . '/views/components/customer_order.php';
header('Cache-Control: no-store');

$token = $_SESSION['bloomco_track_csrf'] ??= bin2hex(random_bytes(32));
$order = null;
$notice = '';
$error = '';
$input = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $number = strtoupper($input('number'));
    $contact = $input('contact');
    $authorized = $_SESSION['bloomco_track_verified'][$number] ?? 0;
    $validToken = hash_equals($token, $input('csrf'));
    $canLookup = $validToken && $number !== '' && strlen($number) <= 32;
    if ($canLookup && $input('action') === 'cancel' && $authorized > time()) {
        $select = db()->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id IS NULL');
        $select->execute([$number]);
        $order = $select->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($order !== null) {
            if (cancelCustomerOrder(db(), (int)$order['id'])) {
                $order['status'] = 'Cancelled';
                $notice = 'Your order was cancelled.';
            } else {
                $error = 'This order can no longer be cancelled.';
                $select->execute([$number]);
                $order = $select->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        }
    } elseif ($canLookup && $contact !== '' && strlen($contact) <= 254) {
        $lastAttempt = $_SESSION['bloomco_track_attempt'] ?? 0;
        $_SESSION['bloomco_track_attempt'] = time();
        if ($lastAttempt < time()) {
            $select = db()->prepare('SELECT * FROM orders WHERE order_number = ? AND user_id IS NULL');
            $select->execute([$number]);
            $candidate = $select->fetch(PDO::FETCH_ASSOC);
            $email = strtolower($candidate['contact_email'] ?? '');
            $phone = customerPhoneDigits($candidate['recipient_phone'] ?? '');
            if ($candidate && (($email !== '' && hash_equals($email, strtolower($contact)))
                || ($phone !== '' && preg_match('/^\+?[\d\s()-]+$/D', $contact) && hash_equals($phone, customerPhoneDigits($contact))))) {
                $order = $candidate;
                $_SESSION['bloomco_track_verified'][$number] = time() + 900;
                $_SESSION['bloomco_receipt_orders'][$number] = true;
            }
        } else {
            $error = 'Wait a moment before trying again.';
        }
    }
    if ($order === null && $error === '') {
        $error = 'No guest order matched those details.';
    }
}

require BLOOMCO_APP . '/views/customer/track.php';
