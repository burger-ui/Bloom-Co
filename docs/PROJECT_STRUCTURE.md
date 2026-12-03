# BloomCo project structure

Browsers enter through the 17 PHP route files under `public/`. Each route loads `app/bootstrap.php` and its controller. Controllers handle requests and pass their local variables to the corresponding templates. Checkout, mail, and order changes live in services. Models contain shared queries, including the catalog, saved carts, order items, and site settings.

The storefront chrome in `app/views/components/storefront.php` supplies the shared head, header, account navigation, shopping dialogs, and footer. Customer order cards and the checkout form are shared templates. The bootstrap resolves filesystem paths and loads the private configuration and helpers. CSS and JavaScript use URLs relative to the page. Public pages, forms, AJAX requests, and redirects continue to use flat sibling URLs such as `products.php` and `checkout_quote.php`. Database image values such as `images/peony.jpg` resolve under `public/images/` in both deployment modes.

## Original tree

```text
BloomCo/
├── images/
│   ├── birthday.jpg
│   ├── bloomco-logo.jpg
│   ├── cat_flower.jpg
│   ├── daisies.jpg
│   ├── icon-cart.jpg
│   ├── icon-search.jpg
│   ├── icon-user.jpg
│   ├── lavender.jpg
│   ├── lilies.jpg
│   ├── pastel.jpg
│   ├── peony.jpg
│   ├── pink_flowers.jpg
│   ├── roses.jpg
│   ├── sunflower.jpg
│   ├── tulips.jpg
│   └── white.jpg
├── about.php
├── account.js
├── account.php
├── admin.php
├── bloomco_accounts_upgrade.sql
├── bloomco_admin_upgrade.sql
├── bloomco_catalog_upgrade.sql
├── bloomco_checkout_upgrade.sql
├── bloomco_customer_upgrade.sql
├── bloomco_store.sql
├── cart_store.php
├── cart.php
├── catalog.css
├── catalog.php
├── checkout_form.php
├── checkout_quote.php
├── checkout.js
├── checkout.php
├── contact.php
├── create_admin.php
├── customer_orders.php
├── customer-account.css
├── db.php
├── index.php
├── login.php
├── logout.php
├── mailer.php
├── newsletter.php
├── payment.php
├── products.php
├── receipt.php
├── reset_password.php
├── review.php
├── script.js
├── signup.php
├── site.php
├── store-ui.js
├── storefront.css
├── style.css
└── track.php
```

## Updated tree

```text
BloomCo/
├── app/
│   ├── config/
│   │   ├── application.php
│   │   └── database.php
│   ├── controllers/
│   │   ├── admin/
│   │   │   └── admin.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   ├── logout.php
│   │   │   ├── reset_password.php
│   │   │   └── signup.php
│   │   ├── checkout/
│   │   │   └── payment.php
│   │   ├── customer/
│   │   │   ├── account.php
│   │   │   ├── receipt.php
│   │   │   └── track.php
│   │   ├── endpoints/
│   │   │   ├── cart.php
│   │   │   ├── checkout_quote.php
│   │   │   ├── newsletter.php
│   │   │   └── review.php
│   │   └── storefront/
│   │       ├── about.php
│   │       ├── contact.php
│   │       ├── index.php
│   │       └── products.php
│   ├── models/
│   │   ├── catalog.php
│   │   ├── customer_cart.php
│   │   ├── order_items.php
│   │   └── site_settings.php
│   ├── services/
│   │   ├── admin.php
│   │   ├── checkout.php
│   │   ├── customer_orders.php
│   │   └── mailer.php
│   ├── support/
│   │   ├── auth.php
│   │   ├── images.php
│   │   └── storefront.php
│   ├── views/
│   │   ├── admin/
│   │   │   └── admin.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   ├── logout.php
│   │   │   └── reset_password.php
│   │   ├── checkout/
│   │   │   ├── checkout_form.php
│   │   │   └── payment.php
│   │   ├── components/
│   │   │   ├── customer_order.php
│   │   │   └── storefront.php
│   │   ├── customer/
│   │   │   ├── account.php
│   │   │   ├── receipt.php
│   │   │   └── track.php
│   │   └── storefront/
│   │       ├── about.php
│   │       ├── contact.php
│   │       ├── index.php
│   │       └── products.php
│   └── bootstrap.php
├── database/
│   ├── migrations/
│   │   ├── bloomco_accounts_upgrade.sql
│   │   ├── bloomco_admin_upgrade.sql
│   │   ├── bloomco_catalog_upgrade.sql
│   │   ├── bloomco_checkout_upgrade.sql
│   │   └── bloomco_customer_upgrade.sql
│   ├── schema/
│   │   └── bloomco_store.sql
│   └── seeds/
│       └── bloomco_products.sql
├── docs/
│   ├── DATABASE_SETUP.md
│   ├── PROJECT_STRUCTURE.md
│   └── REFACTORING_REPORT.md
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── catalog.css
│   │   │   ├── customer-account.css
│   │   │   ├── storefront.css
│   │   │   └── style.css
│   │   └── js/
│   │       ├── account.js
│   │       ├── checkout.js
│   │       ├── script.js
│   │       └── store-ui.js
│   ├── images/
│   │   ├── birthday.jpg
│   │   ├── bloomco-logo.jpg
│   │   ├── cat_flower.jpg
│   │   ├── daisies.jpg
│   │   ├── icon-cart.jpg
│   │   ├── icon-search.jpg
│   │   ├── icon-user.jpg
│   │   ├── lavender.jpg
│   │   ├── lilies.jpg
│   │   ├── pastel.jpg
│   │   ├── peony.jpg
│   │   ├── pink_flowers.jpg
│   │   ├── roses.jpg
│   │   ├── sunflower.jpg
│   │   ├── tulips.jpg
│   │   └── white.jpg
│   ├── .htaccess
│   ├── about.php
│   ├── account.php
│   ├── admin.php
│   ├── cart.php
│   ├── checkout_quote.php
│   ├── contact.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── newsletter.php
│   ├── payment.php
│   ├── products.php
│   ├── receipt.php
│   ├── reset_password.php
│   ├── review.php
│   ├── signup.php
│   └── track.php
├── scripts/
│   └── create_admin.php
├── storage/
│   └── logs/
│       └── .gitignore
├── .env.example
├── .gitignore
├── .htaccess
└── README.md
```

Runtime PHP logs are written under `storage/logs/` when writable. Apache's error log is used as a fallback on XAMPP. The source archive lives outside the project.

## Old-to-new file mapping

The table covers all 56 original files. A row with multiple destinations identifies a file that was split. For public routes, the first destination is the web entry point.

| Original path | Updated paths |
| --- | --- |
| `about.php` | `public/about.php`, `app/controllers/storefront/about.php`, `app/views/storefront/about.php` |
| `account.js` | `public/assets/js/account.js` |
| `account.php` | `public/account.php`, `app/controllers/customer/account.php`, `app/views/customer/account.php` |
| `admin.php` | `public/admin.php`, `app/controllers/admin/admin.php`, `app/views/admin/admin.php`, `app/services/admin.php`, `app/support/auth.php` |
| `bloomco_accounts_upgrade.sql` | `database/migrations/bloomco_accounts_upgrade.sql` |
| `bloomco_admin_upgrade.sql` | `database/migrations/bloomco_admin_upgrade.sql` |
| `bloomco_catalog_upgrade.sql` | `database/migrations/bloomco_catalog_upgrade.sql` |
| `bloomco_checkout_upgrade.sql` | `database/migrations/bloomco_checkout_upgrade.sql` |
| `bloomco_customer_upgrade.sql` | `database/migrations/bloomco_customer_upgrade.sql` |
| `bloomco_store.sql` | `database/schema/bloomco_store.sql`, `database/seeds/bloomco_products.sql` |
| `cart_store.php` | `app/models/customer_cart.php` |
| `cart.php` | `public/cart.php`, `app/controllers/endpoints/cart.php` |
| `catalog.css` | `public/assets/css/catalog.css` |
| `catalog.php` | `app/models/catalog.php` |
| `checkout_form.php` | `app/views/checkout/checkout_form.php` |
| `checkout_quote.php` | `public/checkout_quote.php`, `app/controllers/endpoints/checkout_quote.php` |
| `checkout.js` | `public/assets/js/checkout.js` |
| `checkout.php` | `app/services/checkout.php` |
| `contact.php` | `public/contact.php`, `app/controllers/storefront/contact.php`, `app/views/storefront/contact.php` |
| `create_admin.php` | `scripts/create_admin.php` |
| `customer_orders.php` | `app/services/customer_orders.php`, `app/models/order_items.php`, `app/views/components/customer_order.php` |
| `customer-account.css` | `public/assets/css/customer-account.css` |
| `db.php` | `app/config/database.php`, `app/models/site_settings.php`, `app/support/images.php` |
| `images/birthday.jpg` | `public/images/birthday.jpg` |
| `images/bloomco-logo.jpg` | `public/images/bloomco-logo.jpg` |
| `images/cat_flower.jpg` | `public/images/cat_flower.jpg` |
| `images/daisies.jpg` | `public/images/daisies.jpg` |
| `images/icon-cart.jpg` | `public/images/icon-cart.jpg` |
| `images/icon-search.jpg` | `public/images/icon-search.jpg` |
| `images/icon-user.jpg` | `public/images/icon-user.jpg` |
| `images/lavender.jpg` | `public/images/lavender.jpg` |
| `images/lilies.jpg` | `public/images/lilies.jpg` |
| `images/pastel.jpg` | `public/images/pastel.jpg` |
| `images/peony.jpg` | `public/images/peony.jpg` |
| `images/pink_flowers.jpg` | `public/images/pink_flowers.jpg` |
| `images/roses.jpg` | `public/images/roses.jpg` |
| `images/sunflower.jpg` | `public/images/sunflower.jpg` |
| `images/tulips.jpg` | `public/images/tulips.jpg` |
| `images/white.jpg` | `public/images/white.jpg` |
| `index.php` | `public/index.php`, `app/controllers/storefront/index.php`, `app/views/storefront/index.php` |
| `login.php` | `public/login.php`, `app/controllers/auth/login.php`, `app/views/auth/login.php` |
| `logout.php` | `public/logout.php`, `app/controllers/auth/logout.php`, `app/views/auth/logout.php` |
| `mailer.php` | `app/services/mailer.php` |
| `newsletter.php` | `public/newsletter.php`, `app/controllers/endpoints/newsletter.php` |
| `payment.php` | `public/payment.php`, `app/controllers/checkout/payment.php`, `app/views/checkout/payment.php` |
| `products.php` | `public/products.php`, `app/controllers/storefront/products.php`, `app/views/storefront/products.php` |
| `receipt.php` | `public/receipt.php`, `app/controllers/customer/receipt.php`, `app/views/customer/receipt.php` |
| `reset_password.php` | `public/reset_password.php`, `app/controllers/auth/reset_password.php`, `app/views/auth/reset_password.php` |
| `review.php` | `public/review.php`, `app/controllers/endpoints/review.php` |
| `script.js` | `public/assets/js/script.js` |
| `signup.php` | `public/signup.php`, `app/controllers/auth/signup.php` |
| `site.php` | `app/views/components/storefront.php`, `app/models/catalog.php`, `app/support/storefront.php` |
| `store-ui.js` | `public/assets/js/store-ui.js` |
| `storefront.css` | `public/assets/css/storefront.css` |
| `style.css` | `public/assets/css/style.css` |
| `track.php` | `public/track.php`, `app/controllers/customer/track.php`, `app/views/customer/track.php` |
