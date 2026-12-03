<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (($argv[1] ?? '') === '--promote') {
    $email = strtolower(trim($argv[2] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        fwrite(STDERR, "Usage: php create_admin.php --promote your@email.com\n");
        exit(1);
    }

    try {
        $promote = db()->prepare("UPDATE users SET role = 'admin' WHERE email = ? AND role = 'customer'");
        $promote->execute([$email]);
        $lookup = db()->prepare('SELECT role FROM users WHERE email = ?');
        $lookup->execute([$email]);
        if ($lookup->fetchColumn() !== 'admin') {
            fwrite(STDERR, "Create the account through the website first.\n");
            exit(1);
        }
        echo "Administrator access granted. Sign out and sign in again to open the dashboard.\n";
    } catch (PDOException $exception) {
        fwrite(STDERR, "Could not grant administrator access. Check the database configuration.\n");
        exit(1);
    }
    exit;
}

$email = strtolower(trim($argv[1] ?? (getenv('BLOOMCO_ADMIN_EMAIL') ?: '')));
$password = getenv('BLOOMCO_ADMIN_PASSWORD');
if ($password === false && !stream_isatty(STDIN)) {
    $password = rtrim(stream_get_contents(STDIN), "\r\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
    || !is_string($password) || strlen($password) < 12 || strlen($password) > 72
    || strpos($password, "\0") !== false) {
    fwrite(STDERR, "Set BLOOMCO_ADMIN_EMAIL and BLOOMCO_ADMIN_PASSWORD (12 to 72 bytes).\n");
    exit(1);
}

try {
    $insert = db()->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
    $insert->execute(['BloomCo Administrator', $email, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Administrator account created. Sign in through login.php.\n";
} catch (PDOException $exception) {
    if (($exception->errorInfo[1] ?? null) === 1062) {
        fwrite(STDERR, "That email is already registered. Use another address or sign into the existing administrator account.\n");
    } else {
        fwrite(STDERR, "Could not create an administrator. Check the database configuration.\n");
    }
    exit(1);
}
