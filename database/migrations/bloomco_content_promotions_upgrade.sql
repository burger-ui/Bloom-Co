-- Content and Promotions: banner, delivery slots, site pages, promo expiry, greeting card templates.
-- Safe to run more than once. Run it against the bloomco_store database.
USE bloomco_store;

CREATE TABLE IF NOT EXISTS site_content (
  content_key VARCHAR(64) NOT NULL PRIMARY KEY,
  content_value MEDIUMTEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS card_templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  occasion VARCHAR(50) NOT NULL,
  message VARCHAR(180) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_card_templates_occasion (occasion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- promo_codes.expires_on (portable: no IF NOT EXISTS on ADD COLUMN)
SET @has_expiry := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'promo_codes' AND COLUMN_NAME = 'expires_on');
SET @ddl := IF(@has_expiry = 0, 'ALTER TABLE promo_codes ADD COLUMN expires_on DATE NULL', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT INTO card_templates (occasion, message)
SELECT * FROM (
  SELECT 'Romance' AS occasion, 'Every day with you feels like a bouquet in bloom. Happy Valentine''s Day.' AS message
  UNION ALL SELECT 'Birthday', 'Happy birthday! Wishing you a wonderful day filled with joy.'
  UNION ALL SELECT 'Anniversary', 'Happy anniversary! Here''s to many more wonderful moments together.'
  UNION ALL SELECT 'Get Well', 'Thinking of you and wishing you a full and speedy recovery.'
  UNION ALL SELECT 'Sympathy', 'Thinking of you and sending heartfelt condolences.'
) seed
WHERE NOT EXISTS (SELECT 1 FROM card_templates);
