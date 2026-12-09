# BloomCo on Vercel

The Container preset builds `Dockerfile.vercel`. Apache serves `public/` on port 80. The image includes `pdo_pgsql`, `mbstring`, `curl`, and the Supabase root certificate. Project config selects Mumbai to match the Supabase database region. [Vercel Container runtime](https://vercel.com/docs/functions/runtimes/container)

## Demo database and sessions

For a new demo, run `php database/postgresql/prepare_demo.php` and apply the generated SQL in the Supabase SQL Editor as the schema owner. It creates the `bloomco_demo` schema, a restricted `bloomco_demo_runtime` role, and a sample catalog with no customer accounts or orders. Create a dedicated login granted `bloomco_demo_runtime`, set its `search_path` to `bloomco_demo`, and set its password securely. The active BloomCo storefront uses a separate database role and schema.

For an existing installation that needs shared PHP sessions, apply `database/postgresql/sessions.sql` after the base schema and set `BLOOMCO_SESSION_STORE=pgsql`. The demo SQL already includes this migration. The file-based handler remains the default for local development.

## Vercel environment

Set the values below in the Vercel project environment. Use the demo login’s full Session pooler username, such as `bloomco_demo_web.<project-ref>`, and save `DB_PASSWORD` as a Secret. The container defaults to hostname-verified TLS using the bundled CA.

| Variables | Values |
| --- | --- |
| `DB_CONNECTION`, `DB_DATABASE` | `pgsql`, `postgres` |
| `DB_HOST`, `DB_PORT` | The Supabase Session pooler hostname and `5432` |
| `DB_USERNAME`, `DB_PASSWORD` | Dedicated demo login and password |
| `DB_SSLMODE`, `DB_POOL_MODE` | `verify-full`, `session` |
| `BLOOMCO_SESSION_STORE`, `BLOOMCO_DEMO` | `pgsql`, `1` |
| `BLOOMCO_BASE_URL` | Your stable public HTTPS domain in Production. Previews can use Vercel’s `VERCEL_URL` system variable. |

Keep `.env`, `.env.vercel-demo`, and database backups private. Vercel builds from the tracked files, and the container copies only the PHP application, public assets, and deployment configuration.

## Mail delivery

To enable hosted mail, use an SMTP provider that allows application sending. Copy its hostname, TLS port, login, and application password into `BLOOMCO_SMTP_HOST`, `BLOOMCO_SMTP_PORT`, `BLOOMCO_SMTP_USERNAME`, and `BLOOMCO_SMTP_PASSWORD`. BloomCo supports implicit TLS on `465` and required STARTTLS on `587`. Set `BLOOMCO_MAIL_FROM` to a provider-approved sender. Store the SMTP password as a Secret. [Vercel SMTP support](https://vercel.com/kb/guide/serverless-functions-and-smtp)

For a test inbox, use the address as `BLOOMCO_MAIL_TEST_RECIPIENT`. Sign up with that same address when testing password reset. This limits demo mail to the chosen inbox without rerouting reset links from other accounts. With no SMTP account configured in the container, visitors can still browse, register, and place sample orders.

Use a preview deployment to verify sign-in, checkout, and email before publishing. Keep this project on the Hobby plan only while it is a non-commercial demo. [Vercel fair use guidelines](https://vercel.com/docs/limits/fair-use-guidelines#commercial-usage)
