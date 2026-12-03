USE bloomco_store;

CREATE TABLE IF NOT EXISTS customer_carts (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  items_json TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET @bloomco_inquiry_sql = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'contact_messages' AND COLUMN_NAME = 'inquiry_type'),
  'SELECT 1',
  'ALTER TABLE contact_messages ADD COLUMN inquiry_type VARCHAR(30) NOT NULL DEFAULT ''General inquiry'''
);
PREPARE bloomco_inquiry_upgrade FROM @bloomco_inquiry_sql;
EXECUTE bloomco_inquiry_upgrade;
DEALLOCATE PREPARE bloomco_inquiry_upgrade;
