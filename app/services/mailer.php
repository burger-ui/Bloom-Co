<?php
declare(strict_types=1);

function bloomcoSendMail(string $to, string $subject, string $body): bool
{
    $from = bloomcoConfig('BLOOMCO_MAIL_FROM');
    if (!$from || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', $subject)) {
        return false;
    }
    $testRecipient = bloomcoConfig('BLOOMCO_MAIL_TEST_RECIPIENT');
    if ($testRecipient && strcasecmp($to, $testRecipient) !== 0) {
        return false;
    }
    try {
        $smtpHost = bloomcoConfig('BLOOMCO_SMTP_HOST');
        if ($smtpHost) {
            return bloomcoSendSmtpMail($smtpHost, $from, $to, $subject, $body);
        }
        return @mail($to, $subject, $body, [
            'From' => $from,
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    } catch (Throwable $exception) {
        error_log('BloomCo mail delivery failed.');
        return false;
    }
}

function bloomcoSendSmtpMail(string $host, string $from, string $to, string $subject, string $body): bool
{
    $port = bloomcoConfig('BLOOMCO_SMTP_PORT') ?: '465';
    $username = bloomcoConfig('BLOOMCO_SMTP_USERNAME');
    $password = bloomcoConfig('BLOOMCO_SMTP_PASSWORD');
    if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || !in_array($port, ['465', '587'], true)
        || !$username || !$password) {
        error_log('BloomCo SMTP settings are incomplete or invalid.');
        return false;
    }

    $scheme = $port === '465' ? 'smtps' : 'smtp';
    $curl = curl_init("{$scheme}://{$host}:{$port}");
    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s O'),
        "From: {$from}",
        "To: {$to}",
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n", 9),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $content = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
    $offset = 0;
    curl_setopt_array($curl, [
        CURLOPT_USERNAME => $username,
        CURLOPT_PASSWORD => $password,
        CURLOPT_USE_SSL => CURLUSESSL_ALL,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_MAIL_FROM => "<{$from}>",
        CURLOPT_MAIL_RCPT => ["<{$to}>"],
        CURLOPT_UPLOAD => true,
        CURLOPT_READFUNCTION => static function ($handle, $stream, int $length) use ($content, &$offset): string {
            $chunk = substr($content, $offset, $length);
            $offset += strlen($chunk);
            return $chunk;
        },
        CURLOPT_INFILESIZE => strlen($content),
        CURLOPT_RETURNTRANSFER => true,
    ]);
    if (curl_exec($curl) !== false) {
        return true;
    }
    error_log('BloomCo SMTP delivery failed (' . curl_errno($curl) . ').');
    return false;
}
