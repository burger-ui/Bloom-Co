<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/models/customer_cart.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$userId = $_SESSION['bloomco_user']['id'] ?? null;
if (!is_int($userId)) {
    http_response_code(401);
    exit;
}
$data = json_decode(file_get_contents('php://input', false, null, 0, 18000), true, 8);
$token = $data['token'] ?? null;
if (!is_string($token) || !isset($_SESSION['bloomco_cart_token'])
    || !hash_equals($_SESSION['bloomco_cart_token'], $token)) {
    http_response_code(403);
    exit;
}
$items = $data['items'] ?? null;
if (!is_array($items) || !array_is_list($items) || count($items) > 100) {
    http_response_code(422);
    exit;
}
$normalized = [];
foreach ($items as $item) {
    $id = $item['id'] ?? null;
    $qty = $item['qty'] ?? null;
    if (!is_int($id) || $id < 1 || $id > 4294967295 || !is_int($qty) || $qty < 1 || $qty > 999 || isset($normalized[$id])) {
        http_response_code(422);
        exit;
    }
    $normalized[$id] = ['id' => $id, 'qty' => $qty];
}
saveCustomerCart($userId, array_values($normalized));
echo '{"saved":true}';
