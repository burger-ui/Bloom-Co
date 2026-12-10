-- BloomCo immutable administrator activity history.
USE bloomco_store;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  user_name VARCHAR(150) NOT NULL,
  user_role ENUM('admin','staff','florist') NOT NULL,
  action_category VARCHAR(60) NOT NULL,
  action_type VARCHAR(80) NOT NULL,
  item_affected VARCHAR(255) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_created (created_at),
  INDEX idx_audit_role (user_role),
  INDEX idx_audit_category (action_category),
  INDEX idx_audit_action (action_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
