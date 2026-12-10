USE bloomco_store;

ALTER TABLE users
  MODIFY role ENUM('customer','admin','staff','florist') NOT NULL DEFAULT 'customer',
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role;

CREATE TABLE IF NOT EXISTS role_permissions (
  role ENUM('admin','staff','florist') NOT NULL,
  permission_key VARCHAR(60) NOT NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (role, permission_key)
) ENGINE=InnoDB;

INSERT INTO role_permissions (role, permission_key, is_enabled) VALUES
('admin','dashboard_reports',1),('admin','products_categories',1),('admin','manage_orders',1),
('admin','view_orders',1),('admin','customers',1),('admin','content_promotions',1),
('admin','admin_roles',1),('admin','audit_logs',1),
('staff','dashboard_reports',0),('staff','products_categories',0),('staff','manage_orders',0),
('staff','view_orders',0),('staff','customers',0),('staff','content_promotions',0),
('staff','admin_roles',0),('staff','audit_logs',0),
('florist','dashboard_reports',0),('florist','products_categories',0),('florist','manage_orders',0),
('florist','view_orders',1),('florist','customers',0),('florist','content_promotions',0),
('florist','admin_roles',0),('florist','audit_logs',0)
ON DUPLICATE KEY UPDATE permission_key = VALUES(permission_key);
