# BloomCo

BloomCo is a PHP and PostgreSQL storefront for bouquets, with customer accounts, checkout, order tracking, and an administrator dashboard. The hosted database target is Supabase.

## Run locally

1. Install or use XAMPP with Apache and 64-bit PHP 8.1 or later. Enable `pdo_pgsql` and `mbstring` in the PHP configuration. In XAMPP, uncomment `extension=pdo_pgsql` in `C:\xampp\php\php.ini` and restart Apache. Check the CLI configuration with `C:\xampp\php\php.exe --ini` and `C:\xampp\php\php.exe -m`.
2. Set up a Supabase project or a local PostgreSQL database with ICU support. For setup and existing data transfer, follow the [database migration guide](docs/DATABASE_SETUP.md).
3. For local development, copy the configuration template to `.env` in the project root and fill in the `DB_*` values. BloomCo reads process variables first. Set `BLOOMCO_BASE_URL` to the URL of your actual XAMPP folder. For Apache on XAMPP, enable `mod_rewrite` and allow `.htaccess` overrides for this directory. [.env.example](.env.example)

   ```apache
   <Directory "C:/xampp/htdocs/Bloom-Co">
       AllowOverride All
       Require local
   </Directory>
   ```

4. Start PostgreSQL and Apache, then open `http://localhost/Bloom-Co/`. Restart Apache after enabling the PHP driver so it loads the updated `php.ini`.
5. To provision an administrator, run the CLI command from the project directory with the database connection configured and `BLOOMCO_ADMIN_EMAIL` and `BLOOMCO_ADMIN_PASSWORD` set in the CLI environment.

   ```powershell
   & C:\xampp\php\php.exe scripts/create_admin.php
   ```

   To promote an existing account, run `php scripts/create_admin.php --promote <email>` in the same CLI environment and sign in again.

The PHP development server also works with the same database variables in the current shell. Set `BLOOMCO_BASE_URL=http://127.0.0.1:8080` for that mode and run `php -S 127.0.0.1:8080 -t public`. On XAMPP, use `C:\xampp\php\php.exe` if `php` on your PATH has different extensions.

For a development checkout that uses the PostgreSQL instance in `storage/local-postgres`, start that instance after a reboot by running this from the project root in PowerShell. When `.env` points to Supabase, start Apache and open the storefront.

```powershell
& .\storage\local-postgres\node_modules\@embedded-postgres\windows-x64\native\bin\pg_ctl.exe -D .\storage\local-postgres\data -l .\storage\local-postgres\postgres.log -w start
```

## Deployment

The Vercel demo uses the Container runtime in `Dockerfile.vercel`. It serves `public/` through Apache, keeps sessions in PostgreSQL, and uses an isolated Supabase demo schema seeded with sample products. [Vercel demo setup](docs/VERCEL_DEPLOYMENT.md)

- Set the site document root to `public/` and use `index.php` as the directory index. Disable directory listings. Keep the parent project directory outside the hosted document root. The parent `.htaccess` lets the standard XAMPP subdirectory mount serve the same URLs through an allowlist.
- Set credentials in the server environment using the dedicated `bloomco_web` login and set `BLOOMCO_BASE_URL` to the full HTTPS storefront URL, including its subdirectory when used. Keep PHP error display disabled. If a trusted proxy terminates HTTPS, configure PHP with `session.cookie_secure=1`. [Supabase and cutover instructions](docs/DATABASE_SETUP.md)
- Grant the PHP process write access to `storage/logs/` and the configured session directory. Limit access to logs and session files.
- To send order confirmations, status updates, and password reset emails, set `BLOOMCO_MAIL_FROM` and configure PHP's `mail()` transport. Use a local mail catcher during testing. Orders submitted through checkout go into the database as pending and staff record payment after checking it manually.
- Administrators can look up any order in the dashboard. Customers can track orders placed through their account under My Orders. Guest checkout shows a confirmation, and guests can contact the studio using their order number.

See the migration validation report for test coverage and the live cutover status. The project structure and refactoring report describe the earlier storefront reorganization. [Migration validation](docs/POSTGRESQL_VALIDATION.md) · [Project structure](docs/PROJECT_STRUCTURE.md) · [Refactoring report](docs/REFACTORING_REPORT.md)
