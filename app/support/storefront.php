<?php
declare(strict_types=1);

function siteEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function siteText(string $key): string
{
    return siteEscape(siteSettings()[$key]);
}

function siteLines(string $key): string
{
    return nl2br(siteText($key), false);
}

function storeAsset(string $file): string
{
    return siteEscape($file . '?v=' . filemtime(BLOOMCO_PUBLIC . '/' . $file));
}

function siteHttpsUrl(string $key): ?string
{
    $url = trim(siteSettings()[$key]);
    return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
}
