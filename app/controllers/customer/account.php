<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/customer_orders.php';
require_once BLOOMCO_APP . '/views/components/customer_order.php';
require_once BLOOMCO_APP . '/models/customer_cart.php';

$userId = (int)($_SESSION['bloomco_user']['id'] ?? 0);
if (!$userId) {
    header('Location: login.php');
    exit;
}
$pdo = db();
header('Cache-Control: no-store');
$profile = $pdo->prepare('SELECT u.*, p.phone FROM users u LEFT JOIN account_profiles p ON p.user_id = u.id WHERE u.id = ?');
$profile->execute([$userId]);
$user = $profile->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    unset($_SESSION['bloomco_user']);
    header('Location: login.php');
    exit;
}

$token = $_SESSION['bloomco_account_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['bloomco_account_notice'] ?? '';
unset($_SESSION['bloomco_account_notice']);
$error = '';
$input = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$password = static fn(string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $input('action');
    $destination = 'account.php';
    try {
        if (!hash_equals($token, $input('csrf'))) {
            throw new DomainException('Reload this page and try again.');
        }
        if ($action === 'profile' || $action === 'delete') {
            if (!password_verify($password('current_password'), $user['password_hash'])) {
                throw new DomainException('Enter your current password.');
            }
        }
        switch ($action) {
            case 'profile':
                $name = $input('name');
                $email = strtolower($input('email'));
                $phone = $input('phone');
                $newPassword = $password('new_password');
                if ($name === '' || mb_strlen($name) > 150 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || ($phone !== '' && (strlen($phone) > 40 || strlen(customerPhoneDigits($phone)) < 7))
                    || ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 72 || str_contains($newPassword, "\0")))) {
                    throw new DomainException('Check your name, email, phone, and new password. A new password must be 8 to 72 bytes.');
                }
                $hash = $newPassword === '' ? $user['password_hash'] : password_hash($newPassword, PASSWORD_DEFAULT);
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE id = ?')->execute([$name, $email, $hash, $userId]);
                $pdo->prepare('INSERT INTO account_profiles (user_id, phone) VALUES (?, ?)
                    ON CONFLICT (user_id) DO UPDATE SET phone = EXCLUDED.phone')->execute([$userId, $phone]);
                if ($email !== $user['email'] || $newPassword !== '') {
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([$userId]);
                }
                $pdo->commit();
                $_SESSION['bloomco_user']['name'] = $name;
                $_SESSION['bloomco_user']['email'] = $email;
                $notice = 'Profile updated.';
                break;
            case 'delete':
                if ($user['role'] !== 'customer' || $input('confirm') !== '1') {
                    throw new DomainException('Confirm deletion of your customer account.');
                }
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE customer_reviews SET display_name = 'Former customer' WHERE user_id = ?")->execute([$userId]);
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'")->execute([$userId]);
                $pdo->commit();
                $_SESSION = [];
                session_regenerate_id(true);
                header('Location: index.php', true, 303);
                exit;
            case 'address_save':
                $id = (int)$input('id');
                $label = $input('label');
                $recipient = $input('recipient');
                $phone = $input('phone');
                $address = $input('address');
                if ($label === '' || mb_strlen($label) > 60 || $recipient === '' || mb_strlen($recipient) > 150
                    || strlen($phone) > 40 || strlen(customerPhoneDigits($phone)) < 7
                    || $address === '' || mb_strlen($address) > 1000) {
                    throw new DomainException('Enter a label, recipient, phone number, and delivery address.');
                }
                if ($id) {
                    $pdo->prepare('UPDATE customer_addresses SET label = ?, recipient_name = ?, phone = ?, address = ? WHERE user_id = ? AND id = ?')
                        ->execute([$label, $recipient, $phone, $address, $userId, $id]);
                } else {
                    $pdo->prepare('INSERT INTO customer_addresses (label, recipient_name, phone, address, user_id) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$label, $recipient, $phone, $address, $userId]);
                }
                $notice = 'Delivery address saved.';
                $destination .= '#addresses';
                break;
            case 'address_remove':
                $pdo->prepare('DELETE FROM customer_addresses WHERE user_id = ? AND id = ?')->execute([$userId, (int)$input('id')]);
                $notice = 'Delivery address removed.';
                $destination .= '#addresses';
                break;
            case 'wishlist_add':
                $save = $pdo->prepare('INSERT INTO customer_wishlist (user_id, product_id)
                    SELECT ?, id FROM products WHERE id = ? AND is_active ON CONFLICT (user_id, product_id) DO NOTHING');
                $save->execute([$userId, (int)$input('product_id')]);
                $notice = 'Wishlist updated.';
                $destination .= '#wishlist';
                break;
            case 'wishlist_remove':
                $pdo->prepare('DELETE FROM customer_wishlist WHERE user_id = ? AND product_id = ?')->execute([$userId, (int)$input('product_id')]);
                $notice = 'Bouquet removed from wishlist.';
                $destination .= '#wishlist';
                break;
            case 'cancel':
            case 'reorder':
                $find = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND user_id = ?');
                $find->execute([(int)$input('id'), $userId]);
                $id = $find->fetchColumn();
                if ($id === false) {
                    throw new DomainException('This order could not be found.');
                }
                if ($action === 'cancel') {
                    if (!cancelCustomerOrder($pdo, (int)$id)) {
                        throw new DomainException('This order can no longer be cancelled.');
                    }
                    $notice = 'Your order was cancelled.';
                    $destination .= '#orders';
                } else {
                    $select = $pdo->prepare('SELECT p.id, i.quantity, LEAST(COALESCE(p.stock_quantity, 999), 999) AS max_qty
                        FROM order_items i JOIN products p ON p.id = i.product_id
                        WHERE i.order_id = ? AND p.is_active AND (p.stock_quantity IS NULL OR p.stock_quantity > 0)');
                    $select->execute([(int)$id]);
                    $lines = $select->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lines) {
                        throw new DomainException('The bouquets from this order are currently unavailable.');
                    }
                    $cart = array_column(savedCustomerCart($userId) ?? [], null, 'id');
                    foreach ($lines as $line) {
                        $productId = (int)$line['id'];
                        $quantity = (int)$line['quantity'] + ($cart[$productId]['qty'] ?? 0);
                        $cart[$productId] = ['id' => $productId, 'qty' => min($quantity, (int)$line['max_qty'])];
                    }
                    saveCustomerCart($userId, array_values($cart));
                    $notice = 'Available bouquets from your order were added to your bag.';
                    $destination = 'payment.php';
                }
                break;
            default:
                throw new DomainException('Choose a valid action.');
        }
        $_SESSION['bloomco_account_notice'] = $notice;
        header('Location: ' . $destination, true, 303);
        exit;
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() === '23505') {
            $error = 'That email address is already in use.';
        } else {
            error_log('BloomCo account update failed: ' . $exception->getCode());
            $error = 'This change could not be saved. Try again shortly.';
        }
    }
}

$addresses = $pdo->prepare('SELECT * FROM customer_addresses WHERE user_id = ? ORDER BY label, id');
$addresses->execute([$userId]);
$addresses = $addresses->fetchAll(PDO::FETCH_ASSOC);
$wishlist = $pdo->prepare('SELECT p.id, p.name, p.image_path, p.is_active FROM customer_wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? ORDER BY p.name');
$wishlist->execute([$userId]);
$wishlist = $wishlist->fetchAll(PDO::FETCH_ASSOC);
$orders = $pdo->prepare("SELECT o.*, o.created_at AT TIME ZONE 'Asia/Manila' AS placed_at
    FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC");
$orders->execute([$userId]);
$orders = $orders->fetchAll(PDO::FETCH_ASSOC);
$orderStatuses = array_unique(array_map(
    static fn(array $order): string => checkoutStatusLabel($order['status'], $order['fulfillment']),
    $orders
));
$accountSection = $error === '' ? 'profile' : match ($action ?? '') {
    'address_save', 'address_remove' => 'addresses',
    'wishlist_add', 'wishlist_remove' => 'wishlist',
    'cancel', 'reorder' => 'orders',
    'delete' => 'settings',
    default => 'profile',
};
$csrf = '<input type="hidden" name="csrf" value="' . siteEscape($token) . '">';

require BLOOMCO_APP . '/views/customer/account.php';
