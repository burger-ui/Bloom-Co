<?php
declare(strict_types=1);
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
require_once BLOOMCO_APP . '/services/mailer.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$csrf = $_SESSION['bloomco_reset_csrf'] ??= bin2hex(random_bytes(32));
$submittedToken = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($submittedToken) && preg_match('/\A[a-f0-9]{64}\z/', $submittedToken) ? $submittedToken : '';
$notice = '';
$error = '';
$showForm = true;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            throw new DomainException('Reload this page and try again.');
        }
        if ($token !== '') {
            $password = $_POST['password'] ?? '';
            if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                throw new DomainException('Choose a password of 8 to 72 bytes.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $find = $pdo->prepare("SELECT user_id FROM password_reset_tokens WHERE token_hash = ?
                    AND expires_at > (CURRENT_TIMESTAMP AT TIME ZONE 'UTC') FOR UPDATE");
                $find->execute([hash('sha256', $token)]);
                $id = $find->fetchColumn();
                if ($id === false) {
                    throw new DomainException('This reset link is invalid or expired.');
                }
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([$id]);
                $pdo->commit();
            } catch (Throwable $exception) {
                $pdo->rollBack();
                throw $exception;
            }
            unset($_SESSION['bloomco_user'], $_SESSION['bloomco_reset_csrf']);
            session_regenerate_id(true);
            $notice = 'Password updated. You can sign in with your new password.';
            $showForm = false;
        } else {
            $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Enter a valid email address.');
            }
            $notice = 'If that email is registered, we’ll send a password reset link.';
            $base = bloomcoBaseUrl();
            $nextRequest = $_SESSION['bloomco_reset_wait'] ?? 0;
            if (time() >= $nextRequest && filter_var($base, FILTER_VALIDATE_URL)
                && (str_starts_with($base, 'https://') || in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))) {
                $_SESSION['bloomco_reset_wait'] = time() + 60;
                $pdo = db();
                $find = $pdo->prepare('SELECT id FROM users WHERE email = ?');
                $find->execute([$email]);
                $id = $find->fetchColumn();
                if ($id !== false) {
                    $resetToken = bin2hex(random_bytes(32));
                    $hash = hash('sha256', $resetToken);
                    $save = $pdo->prepare("INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                        VALUES (?, ?, (CURRENT_TIMESTAMP AT TIME ZONE 'UTC') + INTERVAL '30 minutes')
                        ON CONFLICT (user_id) DO UPDATE SET token_hash = EXCLUDED.token_hash, expires_at = EXCLUDED.expires_at
                        WHERE password_reset_tokens.expires_at <= EXCLUDED.expires_at - INTERVAL '1 minute'");
                    $save->execute([$id, $hash]);
                    if ($save->rowCount() !== 0) {
                        $url = $base . '/reset_password.php?token=' . $resetToken;
                        if (!bloomcoSendMail($email, 'Reset your BloomCo password', "Open this link within 30 minutes to reset your password:\n\n$url")) {
                            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ?')->execute([$id, $hash]);
                        }
                    }
                }
            }
        }
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('BloomCo password reset failed: ' . $exception->getCode());
        $error = 'Password reset is temporarily unavailable.';
    }
}

require BLOOMCO_APP . '/views/auth/reset_password.php';
