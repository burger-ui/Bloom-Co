-- Apply to an existing BloomCo installation. Existing catalog data is preserved.
USE bloomco_store;

SET @bloomco_stock_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'stock_quantity'
  ),
  'SELECT ''Stock column already present''',
  'ALTER TABLE products ADD COLUMN stock_quantity INT UNSIGNED NULL'
);
PREPARE bloomco_stock_upgrade FROM @bloomco_stock_sql;
EXECUTE bloomco_stock_upgrade;
DEALLOCATE PREPARE bloomco_stock_upgrade;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;
