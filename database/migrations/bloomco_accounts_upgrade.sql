USE bloomco_store;

SET @bloomco_deduction_sql = IF(
  EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'stock_deducted'
  ),
  'SELECT ''Stock deduction column already present''',
  'ALTER TABLE order_items ADD COLUMN stock_deducted BOOLEAN NULL'
);
PREPARE bloomco_deduction_upgrade FROM @bloomco_deduction_sql;
EXECUTE bloomco_deduction_upgrade;
DEALLOCATE PREPARE bloomco_deduction_upgrade;

CREATE TABLE IF NOT EXISTS account_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  label VARCHAR(60) NOT NULL,
  recipient_name VARCHAR(150) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  address VARCHAR(1000) NOT NULL,
  CONSTRAINT fk_address_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_wishlist (
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  user_id INT UNSIGNED PRIMARY KEY,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
