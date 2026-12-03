# Database setup

The scripts target `bloomco_store` on MySQL or MariaDB. Use an administrative database account to run the SQL files. Set `BLOOMCO_DB_HOST`, `BLOOMCO_DB_PORT`, `BLOOMCO_DB_USER`, and `BLOOMCO_DB_PASSWORD` in the server environment or in a private `.env` for local development. For normal website use, grant the dedicated application account `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `bloomco_store.*`. The application uses PDO and native prepared statements for values supplied by users.

## Fresh installation

In phpMyAdmin, MySQL Workbench, or the MySQL client, run these files in order. Each file selects `bloomco_store` and the first file creates it.

| Order | File | Purpose |
| --- | --- | --- |
| 1 | `database/schema/bloomco_store.sql` | Users, catalog, orders and order items, contact messages, newsletter, and site settings. |
| 2 | `database/seeds/bloomco_products.sql` | Eight starter bouquets. The first catalog upgrade classifies these rows, so run it after the seed. |
| 3 | `database/migrations/bloomco_admin_upgrade.sql` | Adds product stock and the site settings table to older installs. |
| 4 | `database/migrations/bloomco_catalog_upgrade.sql` | Adds catalog fields, classifies products on the first run, and creates reviews. |
| 5 | `database/migrations/bloomco_checkout_upgrade.sql` | Adds checkout fields, the Preparing status, fulfillment scheduling, and promo codes. |
| 6 | `database/migrations/bloomco_customer_upgrade.sql` | Adds saved carts and contact inquiry types. |
| 7 | `database/migrations/bloomco_accounts_upgrade.sql` | Adds stock deduction tracking, account profiles, addresses, wishlists, and password reset tokens. |

The scripts use the schema name explicitly. For testing, use a separate local MySQL or MariaDB instance with its own data directory and port. Pick that port in the application environment.

## Existing installation

Back up the database before running any upgrade. A database that already has the six original SQL files applied needs only the code deployment and the application environment settings. If an upgrade is missing, review the related table and column definitions, then apply only the missing migrations in the order above. The five upgrade files were moved byte for byte. The base schema and seed were split at the start of the original `INSERT`.

The catalog migration updates product classifications the first time it adds `flower_type`. The checkout migration checks for `contact_email` before adding its group of columns, so audit a partially upgraded orders table before applying it. Skip the sample seed when deploying against an existing catalog. No application data migration is required for the image directory move because the stored `images/…` values stay valid.
