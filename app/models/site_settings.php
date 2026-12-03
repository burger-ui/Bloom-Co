<?php
declare(strict_types=1);

function siteSettingDefinitions(): array
{
    $fields = [
        'site_name' => ['Site name', 'BloomCo'],
        'logo_image' => ['Logo image path or HTTPS URL', 'images/bloomco-logo.jpg', 'image'],
        'home_eyebrow' => ['Homepage intro label', 'Wrapped fresh in small batches'],
        'home_title' => ['Homepage headline', "Elegant Blooms\nfor Every Moment", 'textarea'],
        'home_description' => ['Homepage description', 'Soft pastel stems, clean paper wraps, and a handwritten note tucked into every bundle before it leaves our table.', 'textarea'],
        'home_button' => ['Homepage shop button', 'Shop the Collection'],
        'home_image' => ['Homepage image path or HTTPS URL', 'images/peony.jpg', 'image'],
        'home_image_alt' => ['Homepage image description', 'Pink peony bouquet'],
        'home_catalog_heading' => ['Homepage catalog heading', 'Bestsellers'],
        'shop_title' => ['Shop heading', 'All Bouquets'],
        'occasion_title' => ['Occasions heading', 'Shop by Occasion'],
        'about_title' => ['About heading', 'About BloomCo'],
        'about_story_title' => ['Story section heading', 'Our Story'],
        'about_image' => ['About feature photo', 'images/pink_flowers.jpg', 'image'],
        'about_quote' => ['About page quote', '“The blush peony and rose wraps always arrive crisp and thoughtfully tied—never overly stiff.”', 'textarea'],
        'about_story' => ['About page story', 'We put together calm, unhurried bouquets using peonies, roses, sunflowers, and seasonal stems for everyday celebrations in Biñan, Laguna and nearby areas.', 'textarea'],
        'about_perks' => ['About page shop benefits (one per line)', "Same-day local dispatch for orders placed before 2:00 PM\nFree printed or handwritten message card included\nCustom color or stem requests welcome", 'textarea'],
        'about_care_title' => ['Care section heading', 'Care & Wrapping'],
        'about_care' => ['Care and wrapping text', 'Every bouquet is hydrated before dispatch and wrapped in soft matte paper with ribbon accents and stem care instructions.', 'textarea'],
        'about_care_perks' => ['Care and wrapping points (one per line)', "Fresh stems selected each morning\nProtective kraft outer sleeve for safe travel\nDedicated support for events and milestones", 'textarea'],
        'about_history' => ['Shop history (optional)', '', 'textarea'],
        'about_team' => ['Florist names and introductions (optional)', '', 'textarea'],
        'about_gallery' => ['Past work gallery (one image path per line, optionally followed by | and a caption)', '', 'textarea'],
        'about_promise' => ['Freshness and quality promise', 'We check stems before wrapping and hydrate each bouquet before dispatch.', 'textarea'],
        'contact_title' => ['Contact page heading', 'Contact Us'],
        'contact_description' => ['Studio description', 'Reach out for same-day bouquet availability, custom ribbon palettes, or event pre-orders.', 'textarea'],
        'contact_phone' => ['Shop phone', '+63 917 555 0148'],
        'contact_email' => ['Shop email', 'hello@bloomco.ph'],
        'contact_location' => ['Shop location', 'Biñan, Laguna'],
        'contact_address' => ['Street address (optional)', ''],
        'contact_map' => ['Exact shop map link (HTTPS)', '', 'url'],
        'contact_messenger' => ['Messenger link (HTTPS)', '', 'url'],
        'contact_whatsapp' => ['WhatsApp link (HTTPS)', '', 'url'],
        'contact_viber' => ['Viber link (HTTPS)', '', 'url'],
        'contact_facebook' => ['Facebook link (HTTPS)', '', 'url'],
        'contact_instagram' => ['Instagram link (HTTPS)', '', 'url'],
        'contact_tiktok' => ['TikTok link (HTTPS)', '', 'url'],
        'contact_faq_delivery' => ['FAQ: Delivery', 'Choose an available date and time at checkout. Contact the studio for special delivery requests.', 'textarea'],
        'contact_faq_substitutions' => ['FAQ: Substitutions', 'Contact us if your bouquet needs a specific flower or color so we can confirm availability.', 'textarea'],
        'contact_faq_refunds' => ['FAQ: Refunds', 'Send us your order number and a description of the issue so we can review your request.', 'textarea'],
        'shop_hours' => ['Shop hours', "Mon – Sat: 8:00 AM – 7:00 PM\nSunday: Pre-orders & Pickups", 'textarea'],
        'footer_newsletter' => ['Newsletter heading', 'Newsletter Sign Up'],
        'checkout_title' => ['Checkout heading', 'Payment & Delivery Details'],
        'checkout_delivery_fee' => ['Delivery fee in pesos', '150.00', 'money'],
        'login_title' => ['Account page heading', 'Welcome to BloomCo'],
        'color_background' => ['Page background', '#FAF4EF', 'color'],
        'color_brand' => ['Hero and feature panels', '#43252F', 'color'],
        'color_primary' => ['Primary buttons', '#663747', 'color'],
        'color_primary_hover' => ['Primary button hover', '#482633', 'color'],
        'color_secondary' => ['Secondary buttons', '#61756A', 'color'],
        'color_secondary_hover' => ['Secondary button hover', '#4B6054', 'color'],
        'color_footer' => ['Footer background', '#43252F', 'color'],
        'color_text' => ['Main text', '#231F20', 'color'],
        'color_muted' => ['Secondary text', '#5F5659', 'color'],
    ];

    $definitions = [];
    foreach ($fields as $key => $field) {
        $definitions[$key] = ['label' => $field[0], 'default' => $field[1], 'type' => $field[2] ?? 'text'];
    }
    $definitions['layout_hero'] = [
        'label' => 'Homepage image position', 'default' => 'right', 'type' => 'select', 'group' => 'Layout & typography',
        'options' => ['right' => 'Right', 'left' => 'Left', 'stacked' => 'Below headline'],
    ];
    $definitions['layout_catalog'] = [
        'label' => 'Bouquet columns on desktop', 'default' => 'four', 'type' => 'select', 'group' => 'Layout & typography',
        'options' => ['four' => 'Four', 'three' => 'Three', 'two' => 'Two'],
    ];
    $definitions['layout_headings'] = [
        'label' => 'Heading font', 'default' => 'serif', 'type' => 'select', 'group' => 'Layout & typography',
        'options' => ['serif' => 'Classic serif', 'sans' => 'System sans-serif', 'georgia' => 'Georgia'],
    ];
    $definitions['layout_motion'] = [
        'label' => 'Floating petals', 'default' => 'on', 'type' => 'select', 'group' => 'Layout & typography',
        'options' => ['on' => 'Show', 'off' => 'Hide'],
    ];
    return $definitions;
}

function siteSettings(): array
{
    static $settings;
    if ($settings === null) {
        $definitions = siteSettingDefinitions();
        $settings = array_map(static fn(array $definition) => $definition['default'], $definitions);
        $saved = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        $settings = array_replace($settings, array_intersect_key($saved, $settings));
    }
    return $settings;
}
