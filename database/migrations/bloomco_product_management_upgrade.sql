-- BloomCo product management upgrade.
-- Adds a CN code and sale dates to products, and a table for gallery photos.
-- Run once, after bloomco_accounts_upgrade.sql. Uses MariaDB syntax (XAMPP).
-- On MySQL, remove "IF NOT EXISTS" from the ALTER and CREATE INDEX statements.

USE bloomco_store;

ALTER TABLE products
  ADD COLUMN IF NOT EXISTS product_code VARCHAR(20) NULL,
  ADD COLUMN IF NOT EXISTS sale_starts_on DATE NULL,
  ADD COLUMN IF NOT EXISTS sale_ends_on DATE NULL;

-- A CN code may be empty, but two products cannot share one.
CREATE UNIQUE INDEX IF NOT EXISTS uq_products_product_code ON products (product_code);

CREATE TABLE IF NOT EXISTS product_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_product_images_product (product_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
