USE bloomco_store;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  position INT NOT NULL DEFAULT 0
) DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories (name, position) VALUES
('Romantic', 1),
('Birthday', 2),
('Anniversary', 3),
('Congratulations', 4),
('Graduation', 5),
('Get Well Soon', 6),
('Sympathy / Funeral', 7),
('Wedding', 8),
('Thank You', 9),
('Mother''s Day', 10),
('Valentine''s Day', 11),
('Apology / Just Because', 12);

UPDATE products SET occasion = 'Romantic' WHERE occasion = 'Romance';
UPDATE products SET occasion = 'Sympathy / Funeral' WHERE occasion = 'Sympathy';

ALTER TABLE categories
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
