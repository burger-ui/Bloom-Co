# PostgreSQL setup and MySQL migration

BloomCo uses PHP sessions and PDO PostgreSQL. The migration combines the original MySQL schema and its upgrades into 17 PostgreSQL tables. It preserves existing identifiers, nullable values, monetary precision, and foreign-key delete behavior. MySQL `TIMESTAMP` values are copied as UTC instants. Password reset expiry values remain UTC wall-clock timestamps. The storefront displays order and message times in `Asia/Manila`.

## Set up Supabase

1. Create an empty Supabase project. In **Connect**, copy the direct connection details for the migration account. From an IPv4-only network, use the shared **Session pooler** on port `5432`. For the PHP runtime, use direct on an IPv6-capable host or the shared session pooler on IPv4. A shared pooler username is `<role>.<project-ref>`. The direct username is the role name. [Supabase connection modes](https://supabase.com/docs/guides/database/connecting-to-postgres)
2. In the Supabase SQL Editor, execute the full schema file as the owner, then execute the admin migration. For an existing database with the base schema already installed, apply the admin migration alone. With `psql`, use the owner connection and run `psql -X -v ON_ERROR_STOP=1 -f database/postgresql/schema.sql -f database/postgresql/admin_upgrade.sql` for a fresh installation. Use PostgreSQL with ICU support. [PostgreSQL schema](../database/postgresql/schema.sql) · [Admin migration](../database/postgresql/admin_upgrade.sql)
3. Create a login for PHP and grant it the `bloomco_runtime` role. In `psql`, run the following as the schema owner. For the Supabase SQL Editor, run the SQL statements there and set the login's password securely in PostgreSQL. `\password` is a `psql` command that prompts without adding the password to SQL history.

   ```sql
   CREATE ROLE bloomco_web LOGIN INHERIT;
   GRANT bloomco_runtime TO bloomco_web;
   ALTER ROLE bloomco_web SET search_path = public;
   \password bloomco_web
   ```

   The schema grants table-specific and identity sequence permissions, enables RLS, and gives PHP access through `bloomco_runtime`. The PHP session and application queries enforce customer and admin authorization. BloomCo tables have no Data API policies for `anon` or `authenticated`, and the schema revokes Supabase API role grants. In a dedicated project, disable the Data API in **Integrations > Data API**. [Supabase API security](https://supabase.com/docs/guides/api/securing-your-api)
4. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` on the PHP server. Use `DB_SSLMODE=verify-full` and set `DB_SSLROOTCERT` to the host's certificate trust file for the chosen endpoint. The default `require` encrypts traffic. Enable SSL enforcement for the Supabase database. `DB_POOL_MODE=session` keeps native prepares and works with direct and session connections. When using the shared transaction pooler on `6543`, set `DB_POOL_MODE=transaction` so PDO sends parameters without retaining prepared statements between transactions. Use direct or session mode for importing. [Supabase SSL enforcement](https://supabase.com/docs/guides/platform/ssl-enforcement) · [Connection settings](../.env.example)

## Migrate an existing store

1. Record the current release and retain its private MySQL configuration. Rehearse with a source copy and an empty PostgreSQL target. At cutover, pause writes to the MySQL storefront and take a final consistent dump. The example assumes InnoDB tables and prompts for the MySQL password. Store the dump outside the document root and leave the existing database available for rollback.

   ```powershell
   mysqldump --single-transaction --default-character-set=utf8mb4 --routines --triggers --events --hex-blob --host 127.0.0.1 --user backup_user --password --result-file=bloomco_store.sql.bak --databases bloomco_store
   Get-FileHash -Algorithm SHA256 bloomco_store.sql.bak
   ```

2. Apply the PostgreSQL schema to an empty database. Leave the product and category seeds unapplied during import. Enable `pdo_mysql` and `pdo_pgsql` on the CLI PHP used for migration. Give the MySQL import account read access to the BloomCo database. For PostgreSQL use the schema owner or an equivalent migration account that can lock tables and update the identity sequences. Keep these credentials in the migration shell and use the separate `DB_*` runtime credentials for PHP hosting.
3. Set the source and target variables in the migration shell. `MIGRATION_DB_SSLROOTCERT` can point to the CA file used for `verify-full`. Set `MIGRATION_DB_POOL_MODE=session` for direct and shared session connections. Use trusted environment or secret-manager settings for passwords.

   | Connection | Settings |
   | --- | --- |
   | MySQL source | `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`, `MYSQL_USERNAME`, `MYSQL_PASSWORD`, `MYSQL_SSL_CA` for a remote source using TLS |
   | PostgreSQL target | `MIGRATION_DB_HOST`, `MIGRATION_DB_PORT`, `MIGRATION_DB_DATABASE`, `MIGRATION_DB_USERNAME`, `MIGRATION_DB_PASSWORD`, `MIGRATION_DB_SSLMODE`, `MIGRATION_DB_SSLROOTCERT` |

4. Run the CLI import. It checks the source layout, copies rows in foreign-key order, compares counts and row digests, and sets each PostgreSQL identity sequence to continue beyond the imported keys and the MySQL allocation point. Save the command output for the cutover record. The target must be empty. Investigate a failed validation before retrying against a clean target.

   ```powershell
   php database/migrate_mysql.php --apply
   ```

5. If the source predates the categories migration, run the category seed after the successful integrity check. It adds BloomCo's default categories and normalizes the old `Romance` and `Sympathy` product labels. If the source already has categories, its category IDs, names, ordering, and visibility arrive with the import. [Category seed](../database/postgresql/seed_categories.sql)
6. Deploy the PHP release with the restricted login. Set the host's document root to `public/`, verify connectivity over TLS, and test sign-in with an existing account, catalog filtering, a checkout and its receipt, and the admin dashboard before reopening writes. Configure the mail transport and test delivery to an address you control. Remove migration credentials from the PHP host after cutover.

## Fresh installation

Apply the PostgreSQL schema and provision the PHP login as above. Run the category seed for default occasions and optionally the product seed for eight sample bouquets. Create a BloomCo application administrator with `php scripts/create_admin.php` and private `BLOOMCO_ADMIN_EMAIL` and `BLOOMCO_ADMIN_PASSWORD` settings. [Category seed](../database/postgresql/seed_categories.sql) · [Product seed](../database/postgresql/seed_products.sql)

## Rollback

For the XAMPP cutover from local PostgreSQL to Supabase, the previous private environment is saved at `storage/local-postgres/before-supabase.env.bak`. Before restoring it, pause storefront writes and reconcile any records that have changed in Supabase since cutover. The retained local PostgreSQL database is `bloomco_local`.

1. If the cutover fails, pause storefront writes and record the time the PostgreSQL app accepted its first write. Back up the PostgreSQL target, keeping it private.
2. Before PostgreSQL has accepted customer writes, redeploy the prior application release and restore its original `BLOOMCO_DB_HOST`, `BLOOMCO_DB_PORT`, `BLOOMCO_DB_USER`, and `BLOOMCO_DB_PASSWORD`. Re-enable `pdo_mysql` on the web host. The local Git tag `bloomco-pre-postgresql` identifies the pre-migration release at `e3c4619ace5cea49d3b1050b0c02695d3cf95458`. Point the release at the retained MySQL database and verify the storefront and admin dashboard before reopening.
3. If PostgreSQL has accepted customer writes, reconcile the additions, updates, and deletions into a separately verified MySQL rollback target before reopening. Include orders and stock changes, account changes, and contact and newsletter submissions. The MySQL backup captures the pre-cutover state and the PostgreSQL backup retains the later writes for reconciliation.

The original MySQL SQL files remain available for rebuilding or restoring a MySQL environment. [MySQL schema and upgrades](../database/schema/bloomco_store.sql) · [Validation and backup details](POSTGRESQL_VALIDATION.md)
