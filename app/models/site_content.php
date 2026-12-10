<?php
declare(strict_types=1);

/*
 * Content and Promotions storage that lives outside site_settings: the announcement banner, free-delivery
 * threshold, editable time slots, site page text and greeting card templates.
 * Every reader falls back to safe defaults when the tables from
 * database/migrations/bloomco_content_promotions_upgrade.sql have not been created yet.
 */

const CONTENT_SLOT_LIMIT = 8;
const CONTENT_PAGE_LIMIT = 20000;
const CONTENT_DEFAULT_SLOTS = ['09:00-12:00', '12:00-15:00', '15:00-18:00'];

function contentAll(bool $refresh = false): array
{
    static $content;
    if ($content === null || $refresh) {
        try {
            $content = db()->query('SELECT content_key, content_value FROM site_content')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
            $content = [];
        }
    }
    return $content;
}

function contentValue(string $key, string $default = ''): string
{
    return contentAll()[$key] ?? $default;
}

function contentTimeLabel(string $time): string
{
    [$hour, $minute] = array_map('intval', explode(':', $time));
    return sprintf('%d:%02d %s', $hour % 12 === 0 ? 12 : $hour % 12, $minute, $hour < 12 ? 'AM' : 'PM');
}

function contentSlotLabel(string $code): string
{
    [$start, $end] = explode('-', $code);
    return contentTimeLabel($start) . ' – ' . contentTimeLabel($end);
}

/** Validates "HH:MM-HH:MM" codes; returns them sorted and unique. Throws InvalidArgumentException. */
function contentNormalizeSlots(array $codes): array
{
    $clean = [];
    foreach ($codes as $code) {
        $code = trim((string)$code);
        if (!preg_match('/\A([01][0-9]|2[0-3]):([0-5][0-9])-([01][0-9]|2[0-3]):([0-5][0-9])\z/', $code, $m)
            || $m[1] . $m[2] >= $m[3] . $m[4]) {
            throw new InvalidArgumentException('Each time slot needs an end time later than its start time.');
        }
        $clean[$code] = true;
    }
    $clean = array_keys($clean);
    if ($clean === [] || count($clean) > CONTENT_SLOT_LIMIT) {
        throw new InvalidArgumentException('Keep between 1 and ' . CONTENT_SLOT_LIMIT . ' delivery time slots.');
    }
    sort($clean, SORT_STRING);
    return $clean;
}

/** Slot code => display label, used by checkout. */
function contentSlots(): array
{
    $codes = CONTENT_DEFAULT_SLOTS;
    try {
        $saved = contentValue('delivery_slots');
        if ($saved !== '') {
            $codes = contentNormalizeSlots(explode(',', $saved));
        }
    } catch (Throwable) {
        $codes = CONTENT_DEFAULT_SLOTS;
    }
    $slots = [];
    foreach ($codes as $code) {
        $slots[$code] = contentSlotLabel($code);
    }
    return $slots;
}

/** Free-delivery threshold in centavos; 0 means disabled. */
function contentFreeDeliveryCents(): int
{
    $value = contentValue('free_delivery_threshold', '0');
    if (!preg_match('/\A([0-9]{1,8})(?:\.([0-9]{1,2}))?\z/', $value, $m)) {
        return 0;
    }
    return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
}

function contentBanner(): ?array
{
    if (contentValue('banner_active', '0') !== '1') {
        return null;
    }
    $headline = contentValue('banner_headline');
    $image = contentValue('banner_image');
    if ($headline === '' && $image === '') {
        return null;
    }
    $local = preg_match('#\Aimages/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(?:gif|jpe?g|png|webp)\z#i', $image) && is_file(BLOOMCO_PUBLIC . '/' . $image);
    return ['headline' => $headline, 'image' => $local ? $image : ''];
}

/** Occasion => message list for checkout presets, or null if the table is unavailable. */
function contentCardTemplates(): ?array
{
    try {
        return db()->query('SELECT id, occasion, message FROM card_templates ORDER BY occasion, id')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return null;
    }
}

function contentSanitizeHtml(string $html): string
{
    $html = mb_substr($html, 0, CONTENT_PAGE_LIMIT * 2, 'UTF-8');
    $html = strip_tags($html, '<p><br><b><strong><i><em><u><s><strike><ul><ol><li><a><div><span><h2><h3><img>');
    if (trim($html) === '') {
        return '';
    }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="root">' . $html . '</div>');
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    $root = $xp->query("//div[@id='root']")->item(0);
    if (!$root) {
        return '';
    }
    foreach (iterator_to_array($xp->query('//*[@*]')) as $el) {
        if ($el->isSameNode($root)) {
            continue;
        }
        $keep = [];
        if (in_array($el->nodeName, ['p', 'div', 'h2', 'h3', 'li'], true)) {
            $style = $el->getAttribute('style') . ' ' . $el->getAttribute('align');
            if (preg_match('/(?:text-align:\s*|\b)(left|center|right)\b/i', $style, $m)) {
                $keep['class'] = 'ta-' . strtolower($m[1]);
            }
        }
        if ($el->nodeName === 'a') {
            $href = $el->getAttribute('href');
            if (preg_match('#\A(https?://|mailto:)[^\s"<>]{1,500}\z#i', $href)) {
                $keep = ['href' => $href, 'rel' => 'noopener noreferrer'];
            }
        } elseif ($el->nodeName === 'img') {
            $src = $el->getAttribute('src');
            $isHttps = (bool)preg_match('#\Ahttps://[^\s"<>]{1,500}\z#i', $src);
            $isLocal = !$isHttps && function_exists('isSiteImagePath') && isSiteImagePath($src);
            if ($isHttps || $isLocal) {
                $keep = ['src' => $src, 'alt' => mb_substr($el->getAttribute('alt'), 0, 120, 'UTF-8'), 'loading' => 'lazy'];
            }
        }
        while ($el->attributes->length) {
            $el->removeAttributeNode($el->attributes->item(0));
        }
        foreach ($keep as $name => $value) {
            $el->setAttribute($name, $value);
        }
    }
    foreach (iterator_to_array($xp->query('//img[not(@src)]')) as $img) {
        $img->parentNode?->removeChild($img);
    }
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    $out = trim($out);
    return mb_strlen(strip_tags($out), 'UTF-8') > CONTENT_PAGE_LIMIT ? '' : $out;
}

/** Sanitized HTML for a site page ('about', 'contact' or 'faq'). Stored values are sanitized again on output. */
function contentPageHtml(string $page): string
{
    $html = contentValue('page_' . $page);
    return $html === '' ? '' : contentSanitizeHtml($html);
}

function renderAnnouncementBanner(): void
{
    $banner = contentBanner();
    if ($banner === null) {
        return;
    }
    $style = $banner['image'] !== '' ? ' style="background-image:linear-gradient(90deg,rgba(40,20,28,.62),rgba(40,20,28,.18)),url(\'' . storeAsset($banner['image']) . '\')"' : '';
    echo '<aside class="site-announcement', $banner['image'] !== '' ? ' has-image' : '', '"', $style, ' role="region" aria-label="Seasonal announcement">',
        '<p>', htmlspecialchars($banner['headline'], ENT_QUOTES, 'UTF-8'), '</p></aside>';
}
