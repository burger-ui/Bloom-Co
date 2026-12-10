<?php
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';

$mode = (isset($_GET['mode']) && $_GET['mode'] === 'signup') ? 'signup' : 'signin';
$statusMsg = $_SESSION['bloomco_auth_notice'] ?? '';
unset($_SESSION['bloomco_auth_notice']);
$statusType = 'success';
$needsAdmin = ($_GET['admin'] ?? '') === '1';
$needsOrders = ($_GET['orders'] ?? '') === '1';
$_SESSION['bloomco_auth_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = ($_POST['auth_mode'] ?? '') === 'signup' ? 'signup' : 'signin';
    $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $fullName = is_string($_POST['full_name'] ?? null) ? trim($_POST['full_name']) : '';
    $token = $_POST['auth_token'] ?? null;
    $account = null;
    $statusType = 'error';

    if (!is_string($token) || !hash_equals($_SESSION['bloomco_auth_token'], $token)) {
        http_response_code(403);
        $statusMsg = 'This form expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || $password === ''
        || strlen($password) > 72 || strpos($password, "\0") !== false) {
        $statusMsg = $mode === 'signup' ? 'Enter a valid email and a password of 8 to 72 bytes.' : 'Email or password is incorrect.';
    } else {
        try {
            if ($mode === 'signup') {
                if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 150 || strlen($password) < 8) {
                    $statusMsg = 'Enter your full name and a password of at least 8 characters.';
                } else {
                    $pdo = db();
                    $insert = $pdo->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?) RETURNING id');
                    $insert->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $account = ['id' => (int) $insert->fetchColumn(), 'full_name' => $fullName, 'email' => $email, 'role' => 'customer'];
                }
            } else {
                $select = db()->prepare('SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ?');
                $select->execute([$email]);
                $candidate = $select->fetch(PDO::FETCH_ASSOC);
                if ($candidate && password_verify($password, $candidate['password_hash']) && (int)$candidate['is_active'] === 1) {
                    $account = $candidate;
                } else {
                    $statusMsg = 'Email or password is incorrect.';
                }
            }
        } catch (PDOException $exception) {
            if ($mode === 'signup' && $exception->getCode() === '23505') {
                $statusMsg = 'An account already uses that email. Please sign in.';
            } else {
                error_log('BloomCo authentication database error: ' . $exception->getCode());
                $statusMsg = 'Account access is temporarily unavailable. Please try again.';
            }
        }
    }

    if ($account) {
        session_regenerate_id(true);
        unset($_SESSION['bloomco_auth_token']);
        $_SESSION['bloomco_user'] = [
            'id' => (int) $account['id'],
            'name' => $account['full_name'],
            'email' => $account['email'],
            'role' => $account['role'],
        ];
        $_SESSION['bloomco_auth_notice'] = $mode === 'signup' ? 'Your account has been created.' : 'You are signed in.';
        $destination = match (true) {
            in_array($account['role'], ['admin', 'staff', 'florist'], true) => 'admin.php',
            $needsOrders, $mode === 'signup' => 'account.php',
            default => 'index.php',
        };
        header('Location: ' . $destination . ($needsOrders ? '#orders' : ''), true, 303);
        exit;
    }
}

$guestToken = isset($_SESSION['bloomco_user'])
    ? ($_SESSION['bloomco_logout_token'] ??= bin2hex(random_bytes(32)))
    : null;

require BLOOMCO_APP . '/views/auth/login.php';
