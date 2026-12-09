# PostgreSQL migration validation

The original source was the `bloomco_store` database from the local XAMPP MariaDB 10.4.32 installation. Tests used an isolated copy of that database, a loopback PostgreSQL 19 server, the PHP 8.2 web runtime with `pdo_pgsql`, and a PHP 8.5 CLI connection check. The original source and its connection settings are available for rollback.

The XAMPP development storefront was first verified on a persistent local PostgreSQL 17.12 instance. That import matched the 22 MySQL rows before the category seed. The later Supabase cutover copied all 34 records across 17 tables from the live local PostgreSQL database. It compared row counts and data digests for each table and carried forward its next identity values. XAMPP now connects to Supabase PostgreSQL 17.12 through the Session pooler as `bloomco_web`, with `sslmode=verify-full` and the Supabase root certificate. The home, catalog, checkout, and sign-in pages returned HTTP 200 after the switch. Apache continues to serve the PHP website at `http://localhost/Bloom-Co/`.

## Backup and data integrity

The pre-migration Git checkpoint is `bloomco-pre-postgresql` (`e3c4619ace5cea49d3b1050b0c02695d3cf95458`). The private SQL dump is at `storage/migration-local/bloomco_store-original.sql.bak`. It contains 20,943 bytes and is ignored by Git. Its SHA-256 is `90bae4cb770d3803b99af88a28a898f66862b84b329990dbd61e2368a8ead25b`. A restore into a separate database on the isolated MariaDB instance matched the source checksums on all 16 tables.

| Source table | MariaDB rows | PostgreSQL rows before seeds |
| --- | ---: | ---: |
| `users` | 2 | 2 |
| `products` | 8 | 8 |
| `orders` | 2 | 2 |
| `order_items` | 5 | 5 |
| `fulfillment_slots` | 2 | 2 |
| `customer_carts` | 2 | 2 |
| `account_profiles` | 1 | 1 |
| `contact_messages`, `newsletter_subscribers`, `site_settings`, `customer_reviews`, `fulfillment_blackouts`, `promo_codes`, `customer_addresses`, `customer_wishlist`, `password_reset_tokens` | 0 each | 0 each |
| **Total across 16 source tables** | **22** | **22** |

Row digests matched across all 16 tables. The import retained identifiers, password hashes, timezone-normalized timestamps, and relational constraints. New IDs continued from MySQL’s next allocation values, including user ID `12`, product ID `16`, and order ID `13`. The source predated the categories migration. Applying its PostgreSQL category seed afterwards added 12 defaults. It changed zero existing product labels in this dataset. The independent fresh-install test produced 12 categories and eight starter bouquets.

Synthetic imports exercised Unicode and emoji, NULLs, line breaks and whitespace, maximum unsigned stock, exact decimal scale, custom categories, and identity values above the highest existing ID. The importer refused a populated target. A zero-byte string in a later table caused a rollback of both staged rows and identity changes.

## Application checks

| Area | Checks run locally |
| --- | --- |
| PHP and catalog | All 64 PHP files passed syntax checks. The imported catalog rendered in Chrome. Search, occasion filtering, and the selected filter in the URL worked. |
| Accounts | Registration, sign-in errors, case-insensitive duplicate handling, sessions, profile updates, saved addresses, wishlist, persistent cart, password reset and throttling with a local SMTP catcher, logout, and account deletion cascades. |
| Checkout | Sale and promo quotes, stock deduction and restoration, capacity and rollback checks, customer reorder and cancellation, guest and signed-in receipts, restricted receipt access, and tracking redirects. |
| Admin | Inventory and category changes, blackout and slot management, promo settings, site settings, order lookup, payment and order updates, and publishing reviews. |
| Submissions | Contact messages with Unicode content, duplicate newsletter signups, and review edits that require approval again. |
| Database and TLS | Queried PostgreSQL from the restricted runtime login. Verified RLS on all 17 tables and denial of unrelated operations and anonymous table access. Tested one-use PDO parameters locally. Verified TLS 1.3 using `verify-full` and confirmed that a hostname mismatch was rejected. |

## Modified files

- Connection and configuration — `.env.example`, `app/config/database.php`.
- Authentication and admin provisioning — `app/controllers/auth/login.php`, `app/controllers/auth/reset_password.php`, `scripts/create_admin.php`.
- Customer, checkout, and storefront controllers — `app/controllers/customer/account.php`, `app/controllers/customer/receipt.php`, `app/controllers/checkout/payment.php`, `app/controllers/endpoints/newsletter.php`, `app/controllers/endpoints/review.php`, `app/controllers/storefront/index.php`.
- Admin, models, and services — `app/controllers/admin/admin.php`, `app/models/catalog.php`, `app/models/customer_cart.php`, `app/services/admin.php`, `app/services/checkout.php`, `app/services/customer_orders.php`.
- Customer order date binding — `app/views/customer/account.php`.
- Schema and data transfer — `database/migrate_mysql.php`, `database/postgresql/schema.sql`, `database/postgresql/seed_categories.sql`, `database/postgresql/seed_products.sql`.
- Documentation — `README.md`, `docs/DATABASE_SETUP.md`, `docs/POSTGRESQL_VALIDATION.md`.
