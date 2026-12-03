<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/services/checkout.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
startBloomcoSession();
$token = (string)filter_input(INPUT_POST, 'checkout_token');
if (!isset($_SESSION['bloomco_checkout_token']) || !hash_equals($_SESSION['bloomco_checkout_token'], $token)) {
    http_response_code(403);
    echo json_encode(['message' => 'Refresh checkout and try again.']);
    exit;
}
session_write_close();

try {
    $cart = checkoutCart((string)filter_input(INPUT_POST, 'cart'));
    $promo = strtoupper(trim((string)filter_input(INPUT_POST, 'promo')));
    $fulfillment = (string)filter_input(INPUT_POST, 'fulfillment');
    $totals = checkoutTotals(db(), $cart, $promo, $fulfillment);
    unset($totals['products']);
    echo json_encode($totals);
} catch (DomainException $exception) {
    http_response_code(422);
    echo json_encode(['message' => $exception->getMessage()]);
} catch (PDOException $exception) {
    error_log('BloomCo checkout quote error ' . $exception->getCode());
    http_response_code(503);
    echo json_encode(['message' => 'The quote is temporarily unavailable.']);
}
