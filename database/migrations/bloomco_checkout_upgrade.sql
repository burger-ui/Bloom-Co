USE bloomco_store;

SET @checkout_upgrade = IF(
  EXISTS (SELECT 1 FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'contact_email'),
  'SELECT ''Checkout columns already present''',
  'ALTER TABLE orders
     ADD contact_email VARCHAR(254) NULL,
     ADD recipient_phone VARCHAR(24) NULL,
     ADD fulfillment ENUM(''Delivery'',''Pickup'') NOT NULL DEFAULT ''Delivery'',
     ADD fulfillment_date DATE NULL,
     ADD fulfillment_slot VARCHAR(40) NULL,
     ADD anonymous_sender BOOLEAN NOT NULL DEFAULT FALSE,
     ADD subtotal_php DECIMAL(12,2) NULL,
     ADD discount_php DECIMAL(12,2) NOT NULL DEFAULT 0,
     ADD delivery_fee_php DECIMAL(12,2) NOT NULL DEFAULT 0,
     ADD promo_code VARCHAR(32) NULL,
     ADD INDEX idx_orders_fulfillment (fulfillment_date, fulfillment_slot, status)'
);
PREPARE checkout_columns FROM @checkout_upgrade;
EXECUTE checkout_columns;
DEALLOCATE PREPARE checkout_columns;

ALTER TABLE orders MODIFY status ENUM('Pending','Confirmed','Out for Delivery','Delivered','Cancelled','Preparing') NOT NULL DEFAULT 'Pending';

CREATE TABLE IF NOT EXISTS fulfillment_blackouts (
  blackout_date DATE PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fulfillment_slots (
  fulfillment_date DATE NOT NULL,
  slot_code VARCHAR(40) NOT NULL,
  capacity SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  PRIMARY KEY (fulfillment_date, slot_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promo_codes (
  code VARCHAR(32) PRIMARY KEY,
  percent_off TINYINT UNSIGNED NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT chk_promo_percent CHECK (percent_off BETWEEN 1 AND 100)
) ENGINE=InnoDB;
