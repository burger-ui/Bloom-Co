<?php
declare(strict_types=1);

function adminIcon(string $name): string
{
    $paths = [
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'edit' => '<path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>',
        'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'print' => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        // Sidebar icons
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>',
        'products' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'categories' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'orders' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h6"/>',
        'sales' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'content' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'roles' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'audit' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'back' => '<path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>',
        'store' => '<path d="M3 9l1-5h16l1 5"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>',
        'settings' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M1 14h6M9 8h6M17 16h6"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    ][$name] ?? '';
    return '<svg class="am-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
}

/**
 * $active is one of: overview, products, categories, sales, content, roles, audit (top level), or one of
 * orders, website, checkout-settings, reviews, messages (inside the Store settings dropdown).
 * Content is still a placeholder page inside admin.php. Sales and Reports and Audit Logs are real sections of admin.php.
 */
function renderAdminSidebar(string $active): void
{
    $logo = siteSettings()['logo_image'];
    // key => [href, icon, label, not built yet]
    $links = [
        'overview' => ['admin.php#overview', 'home', 'Dashboard', false],
        'products' => ['admin_products.php', 'products', 'Products', false],
        'categories' => ['admin_categories.php', 'categories', 'Categories', false],
        'sales' => ['admin.php#sales', 'sales', 'Sales and Reports', false],
        'content' => ['admin.php#content', 'content', 'Content and Promotions', false],
        'roles' => ['admin_roles.php', 'roles', 'Admin & User Roles', false],
        'audit' => ['admin.php#audit', 'audit', 'Audit Logs', false],
    ];
    // Store settings dropdown: key => [href, label]. All are sections inside admin.php.
    $settingsLinks = [
        'orders' => ['admin.php#orders', 'Orders'],
        'website' => ['admin.php#website', 'Website'],
        'checkout-settings' => ['admin.php#checkout-settings', 'Checkout settings'],
        'reviews' => ['admin.php#reviews', 'Reviews'],
        'messages' => ['admin.php#messages', 'Messages'],
    ];
    $can = bloomcoAdminAccess();
    $needs = ['products' => 'products', 'categories' => 'products', 'sales' => 'reports', 'content' => 'content',
        'roles' => 'roles', 'audit' => 'audit', 'orders' => 'view_orders', 'website' => 'content',
        'checkout-settings' => 'manage_orders', 'reviews' => 'reviews_messages', 'messages' => 'reviews_messages'];
    $allowed = static fn(string $key): bool => !isset($needs[$key]) || !empty($can[$needs[$key]]);
    $links = array_filter($links, $allowed, ARRAY_FILTER_USE_KEY);
    $settingsLinks = array_filter($settingsLinks, $allowed, ARRAY_FILTER_USE_KEY);
    ?>
    <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-sidebar.css') ?>" />
    <!-- Admin theme (light/dark) styles and script live right here, so there are no extra files to upload. -->
    <style>
/* Dark mode for every admin page. Loaded by renderAdminSidebar().
   Active when <html data-theme="dark"> (set by admin-theme.js). Screen only, so printing stays light. */
@media screen {
  html[data-theme="dark"],
  html[data-theme="dark"] body.ap-body {
    color-scheme: dark;
    --bg-canvas: #1a1416; --ink-dark: #f3ecee; --ink-muted: #b8aeb1;
    --rose-cta: #d49aab; --rose-on-cta: #2b1119; --rose-cta-hover: #e2b1bf; --rose-on-hover: #2b1119;
    --sage-btn: #7f9a8b; --sage-on-button: #10201a; --sage-btn-hover: #93ad9f; --sage-on-hover: #10201a;
    --store-plum: #d49aab; --store-on-plum: #2b1119;
    --ad-shadow: 0 6px 24px rgba(0, 0, 0, .35); --ad-line: #3a2f33;
    --adm-surface: #261e21; --adm-surface-2: #2f2528; --adm-line: #4a3d42; --adm-hover: rgba(255, 255, 255, .09);
  }
  html[data-theme="dark"] body.ap-body { background: var(--bg-canvas); color: var(--ink-dark); }

  /* Surfaces */
  html[data-theme="dark"] :is(
    .ap-sidebar, .ap-topbar, .ap-table-wrap, .ap-panel, .ap-btn-ghost, .ap-sort a:not(.is-active),
    .ad-panel, .ad-metrics > div, .ad-group, .ad-placeholder,
    .am-cat-row, .am-assign, .am-dialog, .am-drawer, .am-icon-btn, .am-btn-delete
  ) { background: var(--adm-surface); }
  html[data-theme="dark"] .ap-table thead th { background: var(--adm-surface-2); }
  html[data-theme="dark"] .ap-chip-hidden { background: transparent; }
  html[data-theme="dark"] :is(.ad-count:not(.is-alert), .am-chip) { background: #3a2f33; }
  html[data-theme="dark"] .ad-scope input[type="color"] { background: var(--adm-surface-2); }

  /* Form fields */
  html[data-theme="dark"] :is(input, select, textarea):not([type="checkbox"], [type="radio"], [type="color"], [type="hidden"], [type="submit"], [type="button"]) {
    background-color: var(--adm-surface-2); color: var(--ink-dark); border-color: var(--adm-line);
  }
  html[data-theme="dark"] .am-drawer textarea[readonly] { background-color: var(--adm-surface); }
  html[data-theme="dark"] ::placeholder { color: var(--ink-muted); opacity: .8; }

  /* Borders */
  html[data-theme="dark"] :is(
    .ap-btn-ghost, .ap-sort a:not(.is-active), .ap-chip-hidden, .am-cat-row, .am-assign, .am-chips,
    .am-product-list, .am-icon-btn, .ad-scope input[type="color"]
  ) { border-color: var(--adm-line); }
  html[data-theme="dark"] .ap-table :is(th, td) { border-bottom-color: var(--adm-line); }
  html[data-theme="dark"] .ad-placeholder { border-color: var(--adm-line); }
  html[data-theme="dark"] .ap-subnav { border-left-color: var(--adm-line); }
  html[data-theme="dark"] .am-btn-delete { color: #f0a0ad; border-color: #6b3a45; }
  html[data-theme="dark"] .am-icon-btn.is-danger { color: #e08aa0; border-color: #6b3a45; }

  /* Hover states */
  html[data-theme="dark"] :is(.ap-nav a:not(.is-active), .ap-side-foot a, .ap-nav summary, .ap-btn-ghost, .am-icon-btn, .ad-attn a):hover {
    background: var(--adm-hover);
  }
  html[data-theme="dark"] .am-btn-delete:hover { background: #3a1f26; }


  /* Messages */
  html[data-theme="dark"] .ap-alert-ok { background: #20362a; color: #bfe3cb; }
  html[data-theme="dark"] .ap-alert-error { background: #3d1d24; color: #f4b8c1; }


  /* Headings / text that other stylesheets may hard-code dark */
  html[data-theme="dark"] body.ap-body :is(h1, h2, h3, h4, legend, th, td) { color: var(--ink-dark); }
  html[data-theme="dark"] :is(.ap-hint, .ad-lede) { color: var(--ink-muted); }

  /* Floating mode button */
  html[data-theme="dark"] .ap-theme-toggle {
    background: linear-gradient(145deg, var(--adm-surface-2), var(--adm-surface));
    border-color: var(--adm-line); color: #ffd98a; box-shadow: 0 8px 22px rgba(0, 0, 0, .45);
  }

  /* Theme Appearance cards */
  html[data-theme="dark"] .ad-theme-card { background: linear-gradient(160deg, var(--adm-surface-2), var(--adm-surface)); border-color: var(--adm-line); color: var(--ink-dark); }
  html[data-theme="dark"] .ad-theme-opt input:checked + .ad-theme-card { border-color: #e58aa5; box-shadow: 0 0 0 4px rgba(229, 138, 165, .25), 0 12px 26px rgba(0, 0, 0, .4); }
  html[data-theme="dark"] .ad-theme-dot { background: var(--adm-surface); border-color: #8a6573; }

  /* Logo often has a transparent background and dark text */
  html[data-theme="dark"] .ap-brand img { background: #fff; border-radius: 8px; padding: 3px; }
}

.ad-savebar { padding-right: 3.75rem; }

/* ---------- Theme Appearance: cute cards ---------- */
:root { --cute-font: var(--font-sans, system-ui, -apple-system, "Segoe UI", sans-serif); --cute-pink: #e58aa5; --cute-pink-soft: #fde4eb; }
.ad-panel[aria-labelledby="appearanceTitle"] { font-family: var(--cute-font); }

.ad-theme-opts {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1.1rem;
  min-width: 0; margin: 1.1rem 0 0; padding: 0; border: 0; font-family: var(--cute-font);
}
.ad-theme-opt { position: relative; display: block; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.ad-scope .ad-theme-opts .ad-theme-opt input[type="radio"] {
  position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; padding: 0;
  border: 0; opacity: 0; cursor: pointer; z-index: 2;
}
.ad-theme-card {
  position: relative; display: flex; flex-direction: column; gap: .8rem; padding: .8rem;
  border: 2px dashed #f0cfd9; border-radius: 26px; color: var(--ink-dark, #231F20);
  background: linear-gradient(160deg, #fffafb 0%, #fdeef2 100%);
  transition: transform .22s cubic-bezier(.3, 1.6, .5, 1), box-shadow .2s ease, border-color .2s ease;
}
.ad-theme-opt:hover .ad-theme-card { transform: translateY(-4px) rotate(-.6deg); box-shadow: 0 12px 26px rgba(229, 138, 165, .28); }
.ad-theme-opt input:checked + .ad-theme-card {
  border-style: solid; border-color: var(--cute-pink);
  box-shadow: 0 0 0 4px rgba(229, 138, 165, .25), 0 12px 26px rgba(229, 138, 165, .28);
}
.ad-theme-opt input:focus-visible + .ad-theme-card { outline: 3px solid var(--sage-btn, #61756A); outline-offset: 3px; }

/* Mini dashboard preview */
.ad-theme-preview {
  --pv-bg: #fff6f8; --pv-side: #f6d6df; --pv-bar: #f0c4d1; --pv-accent: #f2a9bd;
  display: grid; grid-template-columns: 1fr 3fr; grid-template-rows: auto 1fr; gap: .4rem;
  height: 5.2rem; padding: .55rem; border-radius: 18px; background: var(--pv-bg);
}
.ad-theme-preview i { display: block; border-radius: 9px; }
.ad-theme-preview i:nth-child(1) { grid-row: 1 / 3; background: var(--pv-side); }
.ad-theme-preview i:nth-child(2) { height: .7rem; background: var(--pv-bar); }
.ad-theme-preview i:nth-child(3) { background: var(--pv-accent); }
.ad-theme-opt--dark .ad-theme-preview { --pv-bg: #241a2e; --pv-side: #3d2f4d; --pv-bar: #4d3d60; --pv-accent: #b79cf0; }
.ad-theme-opt--system .ad-theme-preview {
  background: linear-gradient(115deg, #fff6f8 50%, #241a2e 50%);
  --pv-side: rgba(170, 140, 160, .6); --pv-bar: rgba(170, 140, 160, .6); --pv-accent: #f2a9bd;
}

/* Row: cute radio + icon bubble + label */
.ad-theme-row { display: flex; align-items: center; gap: .65rem; padding: 0 .2rem .15rem; }
.ad-theme-dot {
  position: relative; flex: none; width: 1.5rem; height: 1.5rem; box-sizing: border-box;
  border: 2.5px solid #eeb3c4; border-radius: 50%; background: #fff;
  transition: background .2s, border-color .2s;
}
.ad-theme-dot::after {
  /* White five-petal flower with a yellow centre */
  content: ""; position: absolute; inset: 2px;
  background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cg fill='%23fff'%3E%3Ccircle cx='12' cy='6.5' r='4.3'/%3E%3Ccircle cx='17.2' cy='10.3' r='4.3'/%3E%3Ccircle cx='15.2' cy='16.4' r='4.3'/%3E%3Ccircle cx='8.8' cy='16.4' r='4.3'/%3E%3Ccircle cx='6.8' cy='10.3' r='4.3'/%3E%3C/g%3E%3Ccircle cx='12' cy='12' r='2.7' fill='%23ffd54a'/%3E%3C/svg%3E") center / contain no-repeat;
  transform: scale(0) rotate(-90deg);
  transition: transform .3s cubic-bezier(.3, 1.8, .5, 1);
}
.ad-theme-opt:hover .ad-theme-dot { border-color: var(--cute-pink); }
.ad-theme-opt input:checked + .ad-theme-card .ad-theme-dot { background: var(--cute-pink); border-color: var(--cute-pink); }
.ad-theme-opt input:checked + .ad-theme-card .ad-theme-dot::after { transform: scale(1) rotate(0); }

.ad-theme-icon { display: grid; place-items: center; flex: none; width: 2rem; height: 2rem; border-radius: 50%; background: #fff1c9; color: #d9941a; }
.ad-theme-opt--dark .ad-theme-icon { background: #e8e0ff; color: #6a55c4; }
.ad-theme-opt--system .ad-theme-icon { background: #d8f0e6; color: #3f8f72; }
.ad-theme-icon svg { width: 1.1rem; height: 1.1rem; flex: none; }
.ad-theme-name { font-weight: 700; font-size: 1.05rem; letter-spacing: .01em; }

@media (prefers-reduced-motion: reduce) {
  .ad-theme-card, .ad-theme-dot, .ad-theme-dot::after, .ap-theme-toggle { transition: none; }
  .ad-theme-opt:hover .ad-theme-card, .ap-theme-toggle:hover { transform: none; }
}

/* ---------- Floating light/dark button: cute ---------- */
.ap-theme-toggle {
  width: 3.2rem; height: 3.2rem; border: 2px solid #f3cbd7;
  background: linear-gradient(145deg, #fff, #fde4eb); color: #c0577a;
  box-shadow: 0 8px 22px rgba(229, 138, 165, .4);
  transition: transform .22s cubic-bezier(.3, 1.6, .5, 1), box-shadow .2s;
}
.ap-theme-toggle:hover { background: linear-gradient(145deg, #fff, #fde4eb); transform: translateY(-3px) rotate(-12deg) scale(1.08); box-shadow: 0 12px 26px rgba(229, 138, 165, .5); }
.ap-theme-toggle:active { transform: scale(.9); }
.ap-theme-toggle svg { width: 1.4rem; height: 1.4rem; }

/* ---------- Dashboard: metrics row + Top 3 best sellers ---------- */
.ad-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }
.ad-best { margin-top: 1.1rem; }
.ad-best-list { list-style: none; display: grid; gap: .7rem; margin: .9rem 0 0; padding: 0; }
.ad-best-list li {
  display: flex; align-items: center; gap: .9rem; padding: .6rem .9rem .6rem .6rem;
  border-radius: 999px; background: linear-gradient(90deg, #fdeef2, #fff);
}
.ad-best-list li:nth-child(1) .ad-best-rank { background: #f7c948; color: #5b4300; }
.ad-best-list li:nth-child(2) .ad-best-rank { background: #d9dde3; color: #3d4452; }
.ad-best-list li:nth-child(3) .ad-best-rank { background: #f0b48a; color: #5a3010; }
.ad-best-rank { display: grid; place-items: center; flex: none; width: 2rem; height: 2rem; border-radius: 50%; font-weight: 700; }
.ad-best-list img { flex: none; width: 3.5rem; height: 3.5rem; border-radius: 50%; object-fit: cover; }
.ad-best-name { flex: 1 1 auto; min-width: 0; font-weight: 700; }
.ad-best-qty { flex: none; padding: .25rem .8rem; border-radius: 999px; background: #fde4eb; color: #a8456a; font-weight: 700; font-size: .9rem; }
@media screen {
  html[data-theme="dark"] .ad-best-list li { background: linear-gradient(90deg, var(--adm-surface-2), var(--adm-surface)); }
  html[data-theme="dark"] .ad-best-qty { background: #4a2f3a; color: #f4b8c9; }
}
    </style>
    <script>
(() => {
  const KEY = 'bloomco-admin-theme';
  const root = document.documentElement;
  const media = matchMedia('(prefers-color-scheme: dark)');

  const saved = () => {
    try { const v = localStorage.getItem(KEY); return v === 'dark' || v === 'light' ? v : null; } catch { return null; }
  };
  const store = (value) => {
    try {
      if (value === 'system') localStorage.removeItem(KEY);
      else localStorage.setItem(KEY, value);
    } catch { /* private mode: lasts for this page only */ }
  };
  const resolved = () => saved() ?? (media.matches ? 'dark' : 'light');

  function apply() {
    const theme = resolved();
    root.dataset.theme = theme;
    const button = document.getElementById('adminThemeToggle');
    if (button) {
      button.setAttribute('aria-pressed', String(theme === 'dark'));
      const label = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
      button.title = label;
      button.setAttribute('aria-label', label);
    }
    const choice = saved() ?? 'system';
    for (const radio of document.querySelectorAll('input[name="adminTheme"]')) radio.checked = radio.value === choice;
  }

  apply();
  document.addEventListener('DOMContentLoaded', apply);

  // Delegated, so it works no matter when the button / radios appear on the page.
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('#adminThemeToggle')) return;
    store(root.dataset.theme === 'dark' ? 'light' : 'dark');
    apply();
  });
  document.addEventListener('change', (event) => {
    const radio = event.target;
    if (radio instanceof HTMLInputElement && radio.name === 'adminTheme') { store(radio.value); apply(); }
  });

  media.addEventListener('change', () => { if (!saved()) apply(); });
  window.addEventListener('storage', (event) => { if (event.key === KEY) apply(); });
})();
    </script>
    <aside class="ap-sidebar" aria-label="Admin navigation">
      <div class="ap-brand">
        <img src="<?= siteEscape($logo) ?>" alt="" width="52" height="42" />
        <strong>Admin Dashboard</strong>
      </div>
      <nav class="ap-nav">
        <?php foreach ($links as $key => [$href, $icon, $label, $soon]): ?>
          <a href="<?= $href ?>" data-nav="<?= $key ?>"<?= $key === $active ? ' class="is-active" aria-current="page"' : '' ?>>
            <?= adminIcon($icon) ?> <span class="ap-nav-label"><?= siteEscape($label) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if ($settingsLinks): ?>
        <details<?= isset($settingsLinks[$active]) ? ' open' : '' ?>>
          <summary><?= adminIcon('settings') ?> <span class="ap-nav-label">Store settings</span></summary>
          <div class="ap-subnav">
            <?php foreach ($settingsLinks as $subKey => [$subHref, $subLabel]): ?>
              <a href="<?= $subHref ?>" data-nav="<?= $subKey ?>"<?= $subKey === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= siteEscape($subLabel) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>
      </nav>
      <div class="ap-side-foot">
        <a href="index.php" target="_blank" rel="noopener"><?= adminIcon('store') ?> View Store</a>
        <a class="ap-logout" href="logout.php"><?= adminIcon('logout') ?> Logout</a>
      </div>
    </aside>
    <button type="button" class="ap-theme-toggle" id="adminThemeToggle" aria-pressed="false" aria-label="Dark mode" title="Dark mode">
      <?= adminIcon('moon') ?><?= adminIcon('sun') ?>
    </button>
    <?php
}
