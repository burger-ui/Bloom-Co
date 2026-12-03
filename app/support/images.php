<?php
declare(strict_types=1);

function isSiteImagePath(string $value): bool
{
    if (preg_match('~\Aimages/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(?:avif|gif|jpe?g|png|webp)\z~i', $value)) {
        return is_file(BLOOMCO_PUBLIC . '/' . $value);
    }
    return strlen($value) <= 255 && str_starts_with($value, 'https://')
        && filter_var($value, FILTER_VALIDATE_URL) !== false;
}
