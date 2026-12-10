-- Adds the internal notes field used by the admin Orders page.
-- Safe to run more than once. Works on MySQL and MariaDB.
USE bloomco_store;

SET @bloomco_notes_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'internal_notes'
  ),
  'SELECT ''Internal notes column already present''',
  'ALTER TABLE orders ADD COLUMN internal_notes VARCHAR(1000) NULL'
);
PREPARE bloomco_notes_upgrade FROM @bloomco_notes_sql;
EXECUTE bloomco_notes_upgrade;
DEALLOCATE PREPARE bloomco_notes_upgrade;
