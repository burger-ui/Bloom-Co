# BloomCo Audit Logs

The Admin Dashboard includes a read-only Audit Logs view at `public/admin.php#audit`. It records successful administrator actions for product create/update, category changes, order status/payment changes, website settings, checkout settings, and review moderation. Entries include the actor, role, action, affected item, before/after values where available, timestamp, and request IP address.

## Database setup

Apply the PostgreSQL admin migration as the database owner to provision `admin_audit_logs` and give the app permission to read and append entries. [Admin migration](../database/postgresql/admin_upgrade.sql)

## Usage

Open **Audit Logs** from the admin sidebar. Filter by date range, role, action category, action type, or search phrase. Export the currently filtered result set with **Export CSV**. The page is read-only; there are no edit or delete controls.

Only actions performed after the audit table is available are recorded; historical actions are not reconstructed or fabricated.
