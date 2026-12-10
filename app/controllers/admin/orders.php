<?php
startBloomcoSession();
requireBloomcoAdmin();
// Managing orders needs "Manage & Process Orders". "View Orders Only" can open the page but not change anything.
$canManageOrders = bloomcoHasPermission('manage_orders');
if (!$canManageOrders && !bloomcoHasPermission('view_orders')) {
    http_response_code(403);
    exit('You do not have permission to access this feature.');
}

require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/mailer.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/services/admin.php';
require_once BLOOMCO_APP . '/services/admin_orders.php';
require_once BLOOMCO_APP . '/views/admin/sidebar.php';

$_SESSION['bloomco_admin_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['bloomco_admin_csrf'];
$notice = $_SESSION['bloomco_admin_notice'] ?? '';
unset($_SESSION['bloomco_admin_notice']);
$error = '';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, adminInput($_POST, 'csrf'))) {
            throw new InvalidArgumentException('The form has expired. Reload the page and try again.');
        }
        if (!$canManageOrders) {
            http_response_code(403);
            exit('Your role can view orders but not change them.');
        }
        $action = adminInput($_POST, 'action');
        $orderId = (int)adminInput($_POST, 'id');
        $orderLabel = $orderId > 0 ? adminOrderAuditLabel($pdo, $orderId) : 'Order';
        if ($action === 'set_status') {
            $newStatus = adminSetOrderStatus($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Order Status Changed', $orderLabel, adminInput($_POST, 'current_status'), $newStatus);
            $_SESSION['bloomco_admin_notice'] = 'Order marked ' . $newStatus . '.';
        } elseif ($action === 'payment') {
            adminUpdatePayment($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Payment Status Changed', $orderLabel, adminInput($_POST, 'current_payment'), adminInput($_POST, 'payment_status'));
            $_SESSION['bloomco_admin_notice'] = 'Payment record updated.';
        } elseif ($action === 'cancel') {
            $_SESSION['bloomco_admin_notice'] = adminCancelOrder($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Order Cancelled', $orderLabel);
        } elseif ($action === 'details') {
            $beforeStmt = $pdo->prepare('SELECT card_note' . (adminOrdersHaveNotes($pdo) ? ', internal_notes' : '') . ' FROM orders WHERE id = ?');
            $beforeStmt->execute([$orderId]);
            $before = $beforeStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            adminSaveOrderDetails($pdo, $_POST);
            $changed = [];
            if ((string)($before['card_note'] ?? '') !== adminInput($_POST, 'card_note')) $changed[] = 'Greeting card message';
            if ((string)($before['internal_notes'] ?? '') !== adminInput($_POST, 'internal_notes')) $changed[] = 'Internal notes';
            if ($changed !== []) adminWriteAudit($pdo, 'Order', 'Order Details Updated', $orderLabel, null, implode(', ', $changed) . ' edited');
            $_SESSION['bloomco_admin_notice'] = 'Order details saved.';
        } elseif ($action === 'delete') {
            adminDeleteOrder($pdo, $_POST);
            adminWriteAudit($pdo, 'Order', 'Order Deleted', $orderLabel, 'Cancelled', null);
            $_SESSION['bloomco_admin_notice'] = 'Order deleted.';
        } else {
            throw new InvalidArgumentException('Unknown order action.');
        }
        header('Location: admin_orders.php', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo order management database error: ' . $exception->getCode());
        http_response_code(500);
        $error = 'The database could not save your changes. Try again.';
    }
}

$notesColumn = adminOrdersHaveNotes($pdo) ? 'o.internal_notes' : 'NULL';
$orders = $pdo->query("SELECT o.id, o.order_number, o.customer_name, o.contact_email, o.recipient_phone,
    o.delivery_address, o.card_note, o.anonymous_sender, $notesColumn AS internal_notes,
    o.payment_method, o.payment_status, o.total_php, o.status, o.created_at,
    o.fulfillment, o.fulfillment_date, o.fulfillment_slot,
    (SELECT GROUP_CONCAT(CONCAT(i.quantity, ' × ', i.product_name) ORDER BY i.product_name SEPARATOR '||')
     FROM order_items i WHERE i.order_id = o.id) AS items
    FROM orders o ORDER BY o.created_at DESC, o.id DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);

$orderData = array_map(static function (array $o) use ($canManageOrders): array {
    $canManage = $canManageOrders;
    $fulfillment = $o['fulfillment'] ?? 'Delivery';
    return [
        'id' => (int)$o['id'],
        'number' => $o['order_number'],
        'name' => $o['customer_name'],
        'email' => (string)$o['contact_email'],
        'phone' => (string)$o['recipient_phone'],
        'address' => (string)$o['delivery_address'],
        'card' => (string)($o['card_note'] ?? ''),
        'anonymous' => (bool)$o['anonymous_sender'],
        'notes' => (string)($o['internal_notes'] ?? ''),
        'method' => $o['payment_method'],
        'payment' => $o['payment_status'],
        'total' => '₱' . number_format((float)$o['total_php'], 2),
        'status' => $o['status'],
        'statusLabel' => checkoutStatusLabel($o['status'], $fulfillment),
        'fulfillment' => $fulfillment,
        'date' => (string)$o['fulfillment_date'],
        'slot' => CHECKOUT_SLOTS[$o['fulfillment_slot'] ?? ''] ?? (string)($o['fulfillment_slot'] ?? ''),
        'items' => $o['items'] === null ? [] : explode('||', $o['items']),
        'canCancel' => $canManage && in_array($o['status'], ADMIN_ORDER_CANCELLABLE, true),
        'canEditCard' => $canManage && in_array($o['status'], ADMIN_CARD_EDITABLE, true),
    ];
}, $orders);

$today = checkoutNow()->format('Y-m-d');

require BLOOMCO_APP . '/views/admin/orders.php';
