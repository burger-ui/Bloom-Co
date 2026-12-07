# BloomCo

BloomCo is a PHP and MySQL storefront for bouquets, with customer accounts, checkout, order tracking, and an administrator dashboard.

## Run locally

1. Install or use XAMPP with Apache, PHP 8.1 or later, and MySQL or MariaDB. Enable PHP's `pdo_mysql` and `mbstring` extensions.
2. Place this folder at `C:\xampp\htdocs\BloomCo`. Start MySQL and follow [Database setup](docs/DATABASE_SETUP.md) to initialize a new database or verify an existing one.
3. For local development, copy [the configuration example](.env.example) to `.env` in the project root and set your database username and password. Keep the file outside `public/`. BloomCo reads process variables first. For Apache on XAMPP, enable `mod_rewrite` and allow `.htaccess` overrides for this directory.

   ```apache
   <Directory "C:/xampp/htdocs/BloomCo">
       AllowOverride All
       Require local
   </Directory>
   ```

4. Start Apache and open `http://localhost/BloomCo/`. If you changed Apache's configuration, restart it first.
5. To provision an administrator, run the CLI command from the project directory with the database connection configured and `BLOOMCO_ADMIN_EMAIL` and `BLOOMCO_ADMIN_PASSWORD` set in the CLI environment.

   ```powershell
   & C:\xampp\php\php.exe scripts/create_admin.php
   ```

   To promote an existing account, run `php scripts/create_admin.php --promote <email>` in the same CLI environment and sign in again.

The PHP development server also works with the same database variables in the current shell. Set `BLOOMCO_BASE_URL=http://127.0.0.1:8080` for that mode and run `php -S 127.0.0.1:8080 -t public`. On XAMPP, use `C:\xampp\php\php.exe` if `php` on your PATH has different extensions.

## Deployment

- Set the site document root to `public/` and use `index.php` as the directory index. Disable directory listings. Keep the parent project directory outside the hosted document root. The parent `.htaccess` lets the standard XAMPP subdirectory mount serve the same URLs through an allowlist.
- Set credentials in the server environment and set `BLOOMCO_BASE_URL` to the full HTTPS storefront URL, including its subdirectory when used. Provision a dedicated runtime account for `bloomco_store` and grant it only the privileges the app uses. Keep PHP error display disabled. If a trusted proxy terminates HTTPS, configure PHP with `session.cookie_secure=1`.
- Grant the PHP process write access to `storage/logs/` and the configured session directory. Limit access to logs and session files.
- To send order confirmations, status updates, and password reset emails, set `BLOOMCO_MAIL_FROM` and configure PHP's `mail()` transport. Use a local mail catcher during testing. Orders submitted through checkout go into the database as pending and staff record payment after checking it manually.
- Administrators can look up any order in the dashboard. Customers can track orders placed through their account under My Orders. Guest checkout shows a confirmation, and guests can contact the studio using their order number.

See [Project structure](docs/PROJECT_STRUCTURE.md) for both trees and the file mapping, and [Refactoring report](docs/REFACTORING_REPORT.md) for dependency changes, verification, and limitations.
