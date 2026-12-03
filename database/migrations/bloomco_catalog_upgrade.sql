USE bloomco_store;

SET @catalog_fields = (
  SELECT IF(COUNT(*) = 0, 'SELECT 1', CONCAT('ALTER TABLE products ', GROUP_CONCAT(field_sql SEPARATOR ', ')))
  FROM (
    SELECT 'flower_type' AS field_name, 'ADD COLUMN flower_type VARCHAR(50) NOT NULL DEFAULT ''Mixed Bouquets''' AS field_sql
    UNION ALL SELECT 'product_type', 'ADD COLUMN product_type VARCHAR(50) NOT NULL DEFAULT ''Bouquets'''
    UNION ALL SELECT 'sale_price_php', 'ADD COLUMN sale_price_php DECIMAL(10,2) NULL'
    UNION ALL SELECT 'is_featured', 'ADD COLUMN is_featured BOOLEAN NOT NULL DEFAULT FALSE'
    UNION ALL SELECT 'is_best_seller', 'ADD COLUMN is_best_seller BOOLEAN NOT NULL DEFAULT FALSE'
    UNION ALL SELECT 'is_florist_pick', 'ADD COLUMN is_florist_pick BOOLEAN NOT NULL DEFAULT FALSE'
    UNION ALL SELECT 'available_tomorrow', 'ADD COLUMN available_tomorrow BOOLEAN NOT NULL DEFAULT FALSE'
    UNION ALL SELECT 'created_at', 'ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
  ) AS expected
  WHERE NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = expected.field_name
  )
);
SET @catalog_first_run = NOT EXISTS (
  SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'flower_type'
);
PREPARE catalog_upgrade FROM @catalog_fields;
EXECUTE catalog_upgrade;
DEALLOCATE PREPARE catalog_upgrade;

UPDATE products
SET flower_type = CASE name
  WHEN 'Blush Peony Dream' THEN 'Peonies' WHEN 'The Juliet Rose' THEN 'Roses'
  WHEN 'Sunny Sunflower' THEN 'Sunflowers' WHEN 'Birthday Rose Wrap' THEN 'Roses'
  WHEN 'Sunlit Tulips' THEN 'Tulips' ELSE 'Mixed Bouquets' END,
  is_featured = name IN ('Blush Peony Dream', 'Pastel Blossom', 'Lavender Charm'),
  is_best_seller = name IN ('Blush Peony Dream', 'The Juliet Rose'),
  is_florist_pick = name IN ('Pastel Blossom', 'Lavender Charm')
WHERE @catalog_first_run = 1;

CREATE TABLE IF NOT EXISTS customer_reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL UNIQUE,
  display_name VARCHAR(150) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment VARCHAR(1200) NOT NULL,
  is_approved BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
