# BloomCo refactoring report

## Inventory and implementation

The original workspace contained 56 files and had no Git metadata. A source archive was created before editing, extracted for comparison, and checked against the original inventory. The archive is named `BloomCo-before-refactor-20261203-090510.tar` in the Windows temporary directory.

The original project used PHP pages that combined request handling and rendering. Shared PHP files mixed database access, configuration, queries, business rules, and HTML components. Page forms and JavaScript used sibling PHP URLs. Image paths were stored in catalog records and site settings. The signup URL was a compatibility redirect and was retained. The bundled images were retained as usable catalog assets because the administrator can select existing images and records can reference them dynamically.

Work proceeded in four stages. First, the public route files and their controller and view pairs were relocated while keeping the flat URLs. Second, reusable database queries, services, components, and helpers were separated. Third, the static assets and SQL scripts were relocated and the public-directory rules configured. Fourth, regression checks ran against an isolated server and database.

See [Project structure](PROJECT_STRUCTURE.md) for the original and updated trees and every old-to-new path. See [Database setup](DATABASE_SETUP.md) for fresh installation and upgrade order.

## Dependency changes

| Area | Update |
| --- | --- |
| PHP entry points and includes | Each public PHP file loads `app/bootstrap.php` and its controller. Shared includes and the checkout form resolve through `BLOOMCO_APP`. Filesystem references to CSS, JS, and images resolve through `BLOOMCO_PUBLIC`. |
| Navigation, redirects, and form actions | The Apache allowlist preserves the `/BloomCo/` mount. Sibling route references for storefront pages, auth, customer accounts, administration, checkout, receipts, and forms remain valid when `public/` is the document root. The `signup.php` redirect is preserved. |
| JavaScript requests | Saved carts still POST JSON to `cart.php`. Checkout quotes POST form data to `checkout_quote.php`. Newsletter posts use the rendered form action. The shopping bag goes to `payment.php` and wishlist forms submit to `account.php`. |
| Styles and scripts | HTML stylesheets and script tags now resolve to `assets/css/` and `assets/js/`. The shared asset helper and account template read timestamps from the relocated files. All four stylesheets and four scripts match their original file hashes. |
| Images | All 16 image files match their original hashes. Existing browser and database references use `images/`. The PHP image validator and admin image picker look in `public/images/`. |
| Database | The PDO connection and its environment settings live in `app/config/database.php`. Site settings, catalog, saved cart, and shared order queries have model files. The five migrations match their original file hashes. The schema and seed contain the original SQL statements. |
| Mail | Order and password reset links use the centralized `BLOOMCO_BASE_URL` setting. The existing PHP mail transport and configurable sender are used. |

## Security changes and review

- The recommended deployment exposes only `public/`. The XAMPP subdirectory allowlist serves the defined PHP routes and public assets. It returns 404 for configuration, application modules, templates, SQL, CLI scripts, storage, and documentation.
- `BLOOMCO_DB_USER` must be set explicitly. Database and mail settings come from the environment. The sample configuration contains empty credential fields. Logs, local environment files, and temporary files are ignored.
- Session startup is centralized with cookie-only sessions, strict session IDs, HttpOnly, SameSite=Lax, and Secure cookies when PHP detects HTTPS or is configured to require them. Login and logout continue to rotate session IDs.
- Administrator requests require both the admin session role and the current database role. A revoked admin session loses dashboard access. Account actions continue to scope customer data by user ID. Receipts require ownership or guest order verification.
- The existing CSRF checks and input validation were retained for authenticated mutations, contact, checkout, and order actions. The anonymous newsletter endpoint validates email and uses a prepared statement. PDO continues to use native prepared statements for submitted values.
- PHP error display is disabled at bootstrap and writable application logs stay outside `public/`. Contact and administrator database error messages are reduced to error codes in the log. The administrator provisioning script remains CLI-only.

## Validation results

Testing used XAMPP PHP 8.2.12, Apache 2.4.58, an isolated MariaDB 10.4.32 instance, and a local SMTP catcher. The app passed 51 grouped HTTP assertions plus database, role revocation, and browser checks. Test writes used synthetic records in the isolated instance.

| Area | Result |
| --- | --- |
| Syntax and integrity | PHP lint passed for all 64 PHP files. Node syntax checks passed for all four scripts. SHA-256 matched for all 24 assets and five migrations. All 56 original files appear in the file mapping. |
| Database setup | The split schema and seed plus all five upgrades loaded in the documented order. The catalog returned all eight seed products. Database checks confirmed a bcrypt password hash, newsletter persistence, order and payment states, and consumption of the password reset token. |
| Storefront and dependencies | Nine guest URLs and all 24 assets resolved in both Apache layouts. Eight pages matched their original rendered HTML after normalizing asset URLs, cache-busting values, and form tokens. Login, signup, logout, and account redirects were verified. |
| Browser | Edge at desktop and mobile widths loaded styles and images, opened the mobile menu, followed navigation, added and adjusted bag items, persisted the guest bag, and displayed a checkout quotation. No application page or asset console errors were observed. The isolated host denied Edge's automatic request for a root-level favicon. |
| Customer account | Registration, sign-in, sign-out, session persistence, profile changes, saved addresses, wishlists, and order history passed. An anonymous session could not open a receipt. |
| Administration | CLI administrator creation, dashboard sign-in, dashboard data and image picker, customer denial, and revocation of a signed-in administrator passed. Staff recorded a synthetic payment and advanced order status. |
| Orders and receipts | Delivery and pickup test orders passed. A saved address loaded at checkout, the server calculated totals, the customer cart cleared after ordering, a guest could track a verified order, and a paid receipt downloaded as HTML. |
| Forms and mail | Contact submission, newsletter subscription, and review submission passed. Local SMTP captured order confirmation, status update, and password reset mail. The reset URL used the configured subdirectory, and its token successfully reset the password. |
| Private paths and logs | Both Apache layouts rejected direct requests for internal PHP, configuration, SQL, scripts, docs, and storage. No application PHP error log was generated during the passing run. |

## Remaining considerations

- Checkout records manual methods and payment status. Testing covered pending orders and staff confirmation with synthetic data. Production SMTP delivery, an HTTPS reverse proxy, and real payments were outside the test environment.
- The isolated run used the fresh schema and its seed data. Review migration prerequisites against existing data before deployment, especially when a previous upgrade was applied only in part.
- Public deployments can add server-side rate limits for login and anonymous form submissions. The current password reset limit uses the session, and the newsletter endpoint accepts anonymous POSTs.
- Browser checks used Edge at two viewport sizes. Other browsers and exhaustive combinations of admin settings were outside the regression run.
