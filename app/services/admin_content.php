<?php
declare(strict_types=1);

/* Content and Promotions: data for the dashboard section and the save actions behind it. */

const CONTENT_BANNER_MAX_BYTES = 3145728;
const CONTENT_HEADLINE_MAX = 120;

function adminContentMoney(string $value, string $label): string
{
    if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $value)) {
        throw new InvalidArgumentException($label . ' must be an amount of 0 or more with up to two decimal places.');
    }
    return $value;
}

function adminContentLoad(PDO $pdo): array
{
    $content = contentAll(true);
    $data = [
        'ready' => true,
        'headline' => $content['banner_headline'] ?? '',
        'banner_active' => ($content['banner_active'] ?? '0') === '1',
        'banner_image' => $content['banner_image'] ?? '',
        'fee' => siteSettings()['checkout_delivery_fee'],
        'threshold' => $content['free_delivery_threshold'] ?? '0',
        'slots' => array_keys(contentSlots()),
        'pages' => ['about' => contentPageHtml('about'), 'contact' => contentPageHtml('contact'), 'faq' => contentPageHtml('faq')],
        'promos' => [],
        'templates' => [],
        'occasions' => [],
    ];
    try {
        $pdo->query('SELECT 1 FROM site_content LIMIT 1');
        $data['has_expiry'] = true;
        try {
            $data['promos'] = $pdo->query('SELECT code, percent_off, is_active, expires_on FROM promo_codes ORDER BY is_active DESC, code')->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            $data['has_expiry'] = false;
            $data['promos'] = $pdo->query('SELECT code, percent_off, is_active, NULL AS expires_on FROM promo_codes ORDER BY is_active DESC, code')->fetchAll(PDO::FETCH_ASSOC);
        }
        $data['templates'] = $pdo->query('SELECT id, occasion, message FROM card_templates ORDER BY occasion, id')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $data['ready'] = false;
    }
    $names = $pdo->query('SELECT name FROM categories ORDER BY position, name')->fetchAll(PDO::FETCH_COLUMN);
    $data['occasions'] = array_values(array_unique(array_merge($names, array_column($data['templates'], 'occasion'))));
    return $data;
}

function adminContentSet(PDO $pdo, string $key, string $value): void
{
    $pdo->prepare('INSERT INTO site_content (content_key, content_value) VALUES (?, ?) ON CONFLICT (content_key) DO UPDATE SET content_value = EXCLUDED.content_value')
        ->execute([$key, $value]);
}

/** Validates and stores an uploaded banner; returns the new site path, or null when no file was sent. */
function adminContentBannerUpload(?array $file): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!is_int($file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
        throw new InvalidArgumentException($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'The banner must be 3 MB or smaller.' : 'The banner could not be uploaded. Try again.');
    }
    if ($file['size'] > CONTENT_BANNER_MAX_BYTES) {
        throw new InvalidArgumentException('The banner must be 3 MB or smaller.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new InvalidArgumentException('The banner must be a JPG, PNG or WebP image.');
    }
    $directory = BLOOMCO_PUBLIC . '/images/banners';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new InvalidArgumentException('The banner folder could not be created.');
    }
    $name = 'banner-' . bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new InvalidArgumentException('The banner could not be saved. Check that public/images/banners is writable.');
    }
    return 'images/banners/' . $name;
}

function adminContentDeleteBanner(string $path): void
{
    if (preg_match('#\Aimages/banners/banner-[a-f0-9]{16}\.(?:jpg|png|webp)\z#', $path) && is_file(BLOOMCO_PUBLIC . '/' . $path)) {
        @unlink(BLOOMCO_PUBLIC . '/' . $path);
    }
}

/** The "Save All Changes" action. Validates everything first, then writes in one transaction. */
function adminContentSave(PDO $pdo, array $input, ?array $file): array
{
    $headline = adminInput($input, 'banner_headline');
    if (mb_strlen($headline, 'UTF-8') > CONTENT_HEADLINE_MAX) {
        throw new InvalidArgumentException('The banner headline must be ' . CONTENT_HEADLINE_MAX . ' characters or fewer.');
    }
    $active = adminInput($input, 'banner_active') === '1' ? '1' : '0';
    $fee = adminContentMoney(adminInput($input, 'delivery_fee'), 'Delivery fee');
    $threshold = adminContentMoney(adminInput($input, 'free_threshold'), 'Free delivery threshold');
    $slots = contentNormalizeSlots(explode(',', adminInput($input, 'slots')));
    $pages = [];
    foreach (['about', 'contact', 'faq'] as $page) {
        $raw = adminInput($input, 'page_' . $page);
        $clean = contentSanitizeHtml($raw);
        if (trim($raw) !== '' && $clean === '' && trim(strip_tags($raw)) !== '') {
            throw new InvalidArgumentException('The ' . ($page === 'faq' ? 'FAQ' : ucfirst($page)) . ' page text is too long. Keep it under 20,000 characters.');
        }
        $pages[$page] = $clean;
    }

    $before = contentAll(true);
    $newImage = adminContentBannerUpload($file);
    try {
        $pdo->beginTransaction();
        adminContentSet($pdo, 'banner_headline', $headline);
        adminContentSet($pdo, 'banner_active', $active);
        if ($newImage !== null) {
            adminContentSet($pdo, 'banner_image', $newImage);
        }
        adminContentSet($pdo, 'free_delivery_threshold', $threshold);
        adminContentSet($pdo, 'delivery_slots', implode(',', $slots));
        foreach ($pages as $page => $html) {
            adminContentSet($pdo, 'page_' . $page, $html);
        }
        $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value')
            ->execute(['checkout_delivery_fee', $fee]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($newImage !== null) {
            adminContentDeleteBanner($newImage);
        }
        throw $exception;
    }
    if ($newImage !== null) {
        adminContentDeleteBanner($before['banner_image'] ?? '');
    }

    $changes = [];
    if (($before['banner_headline'] ?? '') !== $headline || ($before['banner_active'] ?? '0') !== $active || $newImage !== null) { $changes[] = 'banner'; }
    if (($before['free_delivery_threshold'] ?? '0') !== $threshold || siteSettings()['checkout_delivery_fee'] !== $fee) { $changes[] = 'delivery fees'; }
    if (($before['delivery_slots'] ?? implode(',', CONTENT_DEFAULT_SLOTS)) !== implode(',', $slots)) { $changes[] = 'time slots'; }
    foreach ($pages as $page => $html) {
        if (($before['page_' . $page] ?? '') !== $html) { $changes[] = $page . ' page'; }
    }
    return $changes;
}

function adminContentPromo(PDO $pdo, array $input): string
{
    $do = adminInput($input, 'do');
    $code = strtoupper(adminInput($input, 'code'));
    if (!preg_match('/\A[A-Z0-9_-]{1,32}\z/', $code)) {
        throw new InvalidArgumentException('Promo codes use letters, numbers, hyphens and underscores (up to 32).');
    }
    if ($do === 'create') {
        $percent = filter_var(adminInput($input, 'percent'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        $expiry = adminInput($input, 'expires_on');
        if ($percent === false) {
            throw new InvalidArgumentException('Enter a discount from 1% to 100%.');
        }
        if ($expiry !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry);
            if (!$parsed || $parsed->format('Y-m-d') !== $expiry || $expiry < checkoutNow()->format('Y-m-d')) {
                throw new InvalidArgumentException('Choose an expiry date of today or later, or leave it blank.');
            }
        }
        $exists = $pdo->prepare('SELECT 1 FROM promo_codes WHERE code = ?');
        $exists->execute([$code]);
        if ($exists->fetchColumn()) {
            throw new InvalidArgumentException('A promo code named ' . $code . ' already exists.');
        }
        $pdo->prepare('INSERT INTO promo_codes (code, percent_off, is_active, expires_on) VALUES (?, ?, 1, ?)')
            ->execute([$code, $percent, $expiry === '' ? null : $expiry]);
        return 'Promo ' . $code . ' created.';
    }
    if ($do === 'toggle') {
        $active = adminInput($input, 'active') === '1' ? 1 : 0;
        $pdo->prepare('UPDATE promo_codes SET is_active = ? WHERE code = ?')->execute([$active, $code]);
        return 'Promo ' . $code . ($active ? ' is active.' : ' is turned off.');
    }
    if ($do === 'delete') {
        $pdo->prepare('DELETE FROM promo_codes WHERE code = ?')->execute([$code]);
        return 'Promo ' . $code . ' deleted. Past orders keep their discount.';
    }
    throw new InvalidArgumentException('Choose a valid promo action.');
}

function adminContentTemplate(PDO $pdo, array $input): string
{
    $do = adminInput($input, 'do');
    $id = filter_var(adminInput($input, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($do === 'delete') {
        if ($id === false) {
            throw new InvalidArgumentException('Choose a template to delete.');
        }
        $pdo->prepare('DELETE FROM card_templates WHERE id = ?')->execute([$id]);
        return 'Greeting card template deleted.';
    }
    $occasion = adminInput($input, 'occasion');
    $message = preg_replace('/\s+/u', ' ', adminInput($input, 'message')) ?? '';
    if ($occasion === '' || mb_strlen($occasion, 'UTF-8') > 50) {
        throw new InvalidArgumentException('Enter an occasion of 50 characters or fewer.');
    }
    if ($message === '' || mb_strlen($message, 'UTF-8') > CHECKOUT_CARD_LIMIT) {
        throw new InvalidArgumentException('The card message must be 1 to ' . CHECKOUT_CARD_LIMIT . ' characters.');
    }
    if ($do === 'add') {
        $pdo->prepare('INSERT INTO card_templates (occasion, message) VALUES (?, ?)')->execute([$occasion, $message]);
        return 'Greeting card template added.';
    }
    if ($do === 'edit' && $id !== false) {
        $pdo->prepare('UPDATE card_templates SET occasion = ?, message = ? WHERE id = ?')->execute([$occasion, $message, $id]);
        return 'Greeting card template updated.';
    }
    throw new InvalidArgumentException('Choose a valid template action.');
}
