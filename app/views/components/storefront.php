<?php
declare(strict_types=1);
require_once BLOOMCO_APP . '/models/site_settings.php';
require_once BLOOMCO_APP . '/models/catalog.php';
require_once BLOOMCO_APP . '/models/customer_cart.php';
require_once BLOOMCO_APP . '/services/checkout.php';
require_once BLOOMCO_APP . '/support/storefront.php';


function renderAccountMenu(?array $user): void
{
    if (!$user) {
        echo '<a href="login.php" class="store-action">Account</a>';
        return;
    }
    ?>
    <details class="account-menu">
      <summary class="store-action">Account</summary>
      <div class="account-menu-panel">
        <strong><?= siteEscape($user['name']) ?></strong>
        <a href="account.php">My Account</a>
        <a href="account.php#orders">My Orders</a>
        <?php if (($user['role'] ?? null) === 'admin'): ?>
          <a href="admin.php">Admin Dashboard</a>
        <?php endif; ?>
        <a href="logout.php">Sign out</a>
      </div>
    </details>
    <?php
}

function renderCustomerHeader(string $active = '', bool $shopping = false): void
{
    $logo = siteSettings()['logo_image'];
    $useDefaultLogo = $logo === 'images/bloomco-logo.jpg';
    $logoUrl = $useDefaultLogo ? storeAsset('images/bloomco-logo-small.jpg') : siteEscape($logo);
    $links = ['index.php' => 'Home', 'products.php' => 'Shop', 'products.php#occasions' => 'Occasions', 'about.php' => 'About', 'contact.php' => 'Contact'];
    if (isset($_SESSION['bloomco_user']['id'])) {
        $links['track.php'] = 'Track Orders';
    }
    ?>
    <a href="#main" class="store-skip-link">Skip to content</a>
    <header class="store-header">
      <div class="nav-container">
        <a href="index.php" class="store-brand">
          <span class="store-brand-mark<?= $useDefaultLogo ? ' store-brand-mark-cropped' : '' ?>">
            <img src="<?= $logoUrl ?>" alt="" width="38" height="30" decoding="async" />
          </span>
          <span class="store-brand-name"><?= siteText('site_name') ?></span>
        </a>
        <nav class="store-nav" id="storeNav" aria-label="Store navigation">
          <ul class="nav-links">
          <?php foreach ($links as $href => $label): ?>
            <li><a href="<?= $href ?>" <?= $active === $href ? 'class="active" aria-current="page"' : '' ?>><?= $label ?></a></li>
          <?php endforeach; ?>
          </ul>
        </nav>
        <button type="button" class="store-action store-theme-toggle" data-theme-toggle aria-label="Dark mode" aria-pressed="false" hidden>
          <svg class="store-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" /></svg>
          <svg class="store-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" /></svg>
        </button>
        <div class="nav-actions">
          <button type="button" class="store-action store-menu-button" id="storeMenuBtn" aria-controls="storeNav" aria-expanded="false" hidden>Menu</button>
          <?php if ($shopping): ?>
            <a href="products.php#shop" class="store-action store-search-button" id="searchBtn"><span class="store-search-icon" aria-hidden="true"></span><span>Search</span></a>
          <?php endif; ?>
          <?php renderAccountMenu($_SESSION['bloomco_user'] ?? null); ?>
          <?php if ($shopping): ?>
            <button type="button" class="store-action store-bag-button" id="cartBtn" aria-haspopup="dialog">Bag <span id="cartCount" aria-label="0 items">0</span></button>
          <?php endif; ?>
        </div>
      </div>
    </header>
    <?php
}

function renderShoppingTools(): void
{
    ?>
    <dialog class="store-dialog store-search" id="storeSearch" aria-labelledby="storeSearchTitle">
      <div class="store-dialog-header">
        <h2 id="storeSearchTitle">Find your bouquet</h2>
        <button type="button" class="store-close" data-close-dialog aria-label="Close search">&times;</button>
      </div>
      <form class="store-search-form" action="products.php#shop" method="get" role="search">
        <label for="searchInput" class="store-sr-only">Search bouquets</label>
        <input id="searchInput" name="q" type="search" placeholder="Try roses, birthday, or peonies" autocomplete="off" autofocus>
        <button type="submit" class="btn-rose">Search</button>
      </form>
      <p id="storeSearchStatus" class="store-sr-only" role="status"></p>
      <div id="storeSearchResults" class="store-search-results"></div>
    </dialog>
    <dialog class="store-dialog bouquet-dialog" id="bouquetDialog" aria-labelledby="bouquetDialogTitle"></dialog>
    <dialog class="store-dialog bag-drawer" id="cartDrawer" aria-labelledby="bagTitle">
      <div class="store-dialog-header">
        <h2 id="bagTitle">Your bag</h2>
        <button type="button" class="store-close" data-close-dialog aria-label="Close bag" autofocus>&times;</button>
      </div>
      <div class="bag-content">
        <div class="bag-undo" id="bagUndo" hidden>
          <p id="bagUndoMessage" role="status"></p>
          <button type="button" class="view-all-link" id="bagUndoButton" aria-describedby="bagUndoMessage">Undo</button>
        </div>
        <div class="drawer-list" id="drawerList"></div>
        <div id="bagExtras"></div>
      </div>
      <div class="bag-footer">
        <div class="bag-subtotal"><strong>Subtotal</strong><strong id="drawerTotal">&#8369;0.00</strong></div>
        <button type="button" class="btn-rose" id="placeOrderBtn">Go to checkout</button>
      </div>
    </dialog>
    <script src="<?= storeAsset('assets/js/script.js') ?>" defer></script>
    <?php
}

function renderStorefrontFooter(): void
{
    ?>
    <footer class="site-footer store-footer">
      <div class="footer-body">
        <div class="footer-inner">
          <div>
            <h2 class="footer-heading"><a href="index.php"><?= siteText('site_name') ?></a></h2>
            <p class="footer-text"><?= siteText('contact_location') ?><br><?= siteText('contact_phone') ?><br><?= siteText('contact_email') ?></p>
          </div>
          <div>
            <h2 class="footer-heading">Explore</h2>
            <div class="footer-links">
              <a href="products.php">Shop bouquets</a>
              <?php if (isset($_SESSION['bloomco_user']['id'])): ?><a href="track.php">Track orders</a><?php endif; ?>
              <a href="contact.php">Contact the studio</a>
              <?php renderSiteLinks(['contact_facebook' => 'Facebook', 'contact_instagram' => 'Instagram', 'contact_tiktok' => 'TikTok']); ?>
            </div>
          </div>
          <div>
            <h2 class="footer-heading">Shop hours</h2>
            <p class="footer-text"><?= siteLines('shop_hours') ?></p>
          </div>
          <div>
            <h2 class="footer-heading"><?= siteText('footer_newsletter') ?></h2>
            <form class="newsletter-form" id="newsletterForm" method="post" action="newsletter.php">
              <label for="newsletterEmail" class="store-sr-only">Email address</label>
              <input id="newsletterEmail" type="email" name="email" maxlength="254" required placeholder="Email address">
              <button type="submit">Sign up</button>
            </form>
            <p id="newsStatus" class="newsletter-status" role="status"></p>
          </div>
        </div>
      </div>
    </footer>
    <?php
}

function storeContrastText(string $hex): string
{
    $channels = array_map(static function (int $offset) use ($hex): float {
        $value = hexdec(substr($hex, $offset, 2)) / 255;
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, [1, 3, 5]);
    $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    return $luminance > 0.179 ? '#000000' : '#FFFFFF';
}

function renderStorefrontHead(bool $includeCatalog = true): void
{
    echo '<link rel="icon" type="image/png" sizes="48x48" href="', storeAsset('images/bloomco-favicon.png'), '">';
    echo '<script src="', storeAsset('assets/js/theme.js'), '"></script>';
    echo '<link rel="stylesheet" href="', storeAsset('assets/css/storefront.css'), '">';
    echo '<link rel="stylesheet" href="', storeAsset('assets/css/bloomco-ui.css'), '">';
    echo '<link rel="stylesheet" href="', storeAsset('assets/css/site-theme.css'), '">';
    echo '<script src="', storeAsset('assets/js/store-ui.js'), '" defer></script>';
    $variables = [
        '--bg-canvas' => 'color_background',
        '--store-plum' => 'color_brand',
        '--rose-cta' => 'color_primary',
        '--rose-cta-hover' => 'color_primary_hover',
        '--sage-btn' => 'color_secondary',
        '--sage-btn-hover' => 'color_secondary_hover',
        '--sage-footer' => 'color_footer',
        '--ink-dark' => 'color_text',
        '--ink-muted' => 'color_muted',
    ];
    $settings = siteSettings();
    $defaults = siteSettingDefinitions();
    $fgVariables = [
        '--store-plum' => '--store-on-plum',
        '--rose-cta' => '--rose-on-cta',
        '--rose-cta-hover' => '--rose-on-hover',
        '--sage-btn' => '--sage-on-button',
        '--sage-btn-hover' => '--sage-on-hover',
        '--sage-footer' => '--store-on-footer',
    ];
    echo '<style>:root {';
    foreach ($variables as $variable => $key) {
        $color = preg_match('/\A#[0-9a-f]{6}\z/i', $settings[$key]) ? $settings[$key] : $defaults[$key]['default'];
        echo "$variable:$color;";
        if (isset($fgVariables[$variable])) {
            echo $fgVariables[$variable], ':', storeContrastText($color), ';';
        }
    }
    echo match ($settings['layout_headings']) {
        'sans' => '--font-serif:var(--font-sans);',
        'georgia' => '--font-serif:Georgia,serif;',
        default => '',
    };
    echo '}.wave-top path { fill: var(--sage-footer); }';
    echo match ($settings['layout_hero']) {
        'left' => '@media(min-width:761px){.hero-image-wrap{grid-column:1;grid-row:1}.hero-copy{grid-column:2;grid-row:1}}',
        'stacked' => 'body .store-hero-shell .hero{grid-template-columns:minmax(0,1fr);text-align:center}.hero-note{margin-inline:auto}.store-hero-actions{justify-content:center}',
        default => '',
    };
    $columns = match ($settings['layout_catalog']) {
        'two' => 2,
        'three' => 3,
        default => 4,
    };
    echo ":root{--catalog-columns:$columns;}";
    if ($settings['layout_motion'] === 'off') {
        echo '.cursor-petals-layer{display:none}';
    }
    echo '</style>';
    if (!$includeCatalog) {
        return;
    }
    echo '<script type="application/json" id="bloomcoCatalog">',
        json_encode(storefrontCatalog(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
        '</script>';
    echo '<template id="bloomcoDrawerFields">',
        '<p id="cartFeedback" role="status"></p>',
        '<p class="drawer-estimate">Delivery estimate: &#8369;', number_format(checkoutDeliveryCents() / 100, 2), ' · free pickup',
        contentFreeDeliveryCents() > 0 ? ' · free delivery over &#8369;' . number_format(contentFreeDeliveryCents() / 100, 2) : '', '</p>',
        '<details class="drawer-extras"><summary>Promo code or greeting card</summary>',
        '<div class="input-group"><label for="drawerPromo">Promo code</label><input id="drawerPromo" maxlength="32" autocomplete="off"></div>',
        '<div class="input-group"><label for="drawerGreeting">Greeting card message</label>',
        '<textarea id="drawerGreeting" maxlength="', CHECKOUT_CARD_LIMIT, '" rows="2"></textarea></div>',
        '</details></template>';
    $userId = $_SESSION['bloomco_user']['id'] ?? null;
    if (is_int($userId)) {
        $accountToken = $_SESSION['bloomco_account_csrf'] ??= bin2hex(random_bytes(32));
        echo '<meta name="bloomco-account-csrf" content="', siteEscape($accountToken), '">';
        $cart = [
            'items' => savedCustomerCart($userId),
            'token' => $_SESSION['bloomco_cart_token'] ??= bin2hex(random_bytes(32)),
        ];
        echo '<script type="application/json" id="bloomcoSavedCart">',
            json_encode($cart, JSON_HEX_TAG | JSON_THROW_ON_ERROR), '</script>';
    }
}

function renderSiteLinks(array $links): void
{
    foreach ($links as $key => $label) {
        $url = siteHttpsUrl($key);
        if ($url !== null) {
            echo '<a href="', siteEscape($url), '">', siteEscape($label), '</a> ';
        }
    }
}

function renderOccasions(bool $compact = false): void
{
    $defaultImages = [
        'Romantic' => 'images/roses.jpg',
        'Birthday' => 'images/birthday.jpg',
        'Sympathy / Funeral' => 'images/lilies.jpg',
        'Wedding' => 'images/pastel.jpg',
    ];
    $occasions = [];
    foreach (storefrontCatalog() as $product) {
        $occasion = $product['occasion'];
        $occasions[$occasion] ??= $defaultImages[$occasion] ?? $product['img'];
    }
    foreach ($occasions as $label => $image) {
        $label = siteEscape((string) $label);
        $href = 'products.php?occasion=' . rawurlencode((string) $label) . '#shop';
        echo '<a class="', $compact ? 'occasion-chip' : 'occasion-item', '" href="', $href, '" data-occasion="', $label, '">';
        if (!$compact) {
            echo '<img src="', siteEscape($image), '" alt="" loading="lazy">';
        }
        echo '<span', $compact ? '' : ' class="occasion-title"', '>', $label, '</span></a>';
    }
}

function renderSitePerks(string $key): void
{
    foreach (preg_split('/\R/', siteSettings()[$key]) as $line) {
        if (trim($line) !== '') {
            echo '<span>• ', siteEscape($line), '</span>';
        }
    }
}
