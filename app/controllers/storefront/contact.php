<?php
startBloomcoSession();
require_once BLOOMCO_APP . '/views/components/storefront.php';
$loggedInUser = $_SESSION['bloomco_user'] ?? null;

$contactStatus = $_SESSION['bloomco_contact_notice'] ?? '';
unset($_SESSION['bloomco_contact_notice']);
$contactType = 'success';
$contactToken = $_SESSION['bloomco_contact_token'] ??= bin2hex(random_bytes(32));
$cName = $cEmail = $cMsg = '';
$inquiryTypes = ['General inquiry', 'Custom bouquet', 'Event order', 'Existing order'];
$inquiryType = 'General inquiry';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cName = trim((string)filter_input(INPUT_POST, 'c_name'));
    $cEmail = trim((string)filter_input(INPUT_POST, 'c_email'));
    $cMsg = trim((string)filter_input(INPUT_POST, 'c_msg'));
    $inquiryType = (string)(filter_input(INPUT_POST, 'inquiry_type') ?? 'General inquiry');
    $submittedToken = (string)filter_input(INPUT_POST, 'contact_token');

    if (!hash_equals($contactToken, $submittedToken)) {
        $contactStatus = 'This form expired. Please submit your message again.';
        $contactType = 'error';
    } elseif ($cName === '' || mb_strlen($cName) > 150 || $cMsg === '' || mb_strlen($cMsg) > 5000
        || !in_array($inquiryType, $inquiryTypes, true)
        || ($cEmail !== '' && (strlen($cEmail) > 254 || !filter_var($cEmail, FILTER_VALIDATE_EMAIL)))) {
        $contactStatus = 'Please enter a name, a message, and a valid email address if you want a reply.';
        $contactType = 'error';
    } else {
        try {
            $save = db()->prepare('INSERT INTO contact_messages (name, email, message, inquiry_type) VALUES (?, ?, ?, ?)');
            $save->execute([$cName, $cEmail === '' ? null : $cEmail, $cMsg, $inquiryType]);
            unset($_SESSION['bloomco_contact_token']);
            $_SESSION['bloomco_contact_notice'] = 'Your message was sent.';
            header('Location: contact.php', true, 303);
            exit;
        } catch (PDOException $e) {
            error_log('BloomCo contact error: ' . $e->getCode());
            $contactStatus = 'Your message could not be saved. Please try again.';
            $contactType = 'error';
        }
    }
}

require BLOOMCO_APP . '/views/storefront/contact.php';
