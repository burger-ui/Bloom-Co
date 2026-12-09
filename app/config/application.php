<?php
declare(strict_types=1);

function bloomcoConfig(string $key): ?string
{
    $environment = getenv($key);
    if ($environment !== false) {
        return $environment;
    }

    static $local;
    if ($local === null) {
        $path = BLOOMCO_ROOT . '/.env';
        $local = is_file($path) ? @parse_ini_file($path, false, INI_SCANNER_RAW) : [];
        if ($local === false) {
            throw new RuntimeException('Could not read the BloomCo .env file.');
        }
    }

    return $local[$key] ?? null;
}

function bloomcoBaseUrl(): string
{
    $configured = bloomcoConfig('BLOOMCO_BASE_URL');
    if ($configured) {
        return rtrim($configured, '/');
    }
    $deployment = getenv('VERCEL_URL');
    if ($deployment !== false && filter_var($deployment, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        return 'https://' . $deployment;
    }
    return 'http://localhost/BloomCo';
}
