<?php
declare(strict_types=1);
startBloomcoSession();
header('Cache-Control: no-store');

$destination = match ($_SESSION['bloomco_user']['role'] ?? null) {
    'admin' => 'admin.php#orders',
    'customer' => 'account.php#orders',
    default => 'login.php?orders=1',
};
header('Location: ' . $destination, true, 303);
exit;
