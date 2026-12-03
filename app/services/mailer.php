<?php
declare(strict_types=1);

function bloomcoSendMail(string $to, string $subject, string $body): bool
{
    $from = bloomcoConfig('BLOOMCO_MAIL_FROM');
    if (!$from || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', $subject)) {
        return false;
    }
    try {
        return @mail($to, $subject, $body, [
            'From' => $from,
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    } catch (Throwable $exception) {
        error_log('BloomCo mail delivery failed.');
        return false;
    }
}
