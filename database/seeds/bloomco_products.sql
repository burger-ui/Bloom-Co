USE bloomco_store;
SET NAMES utf8mb4;

-- Preserve edits to catalog rows when the script is run again.
INSERT INTO products (id, name, occasion, tag, subtitle, care_instructions, price_php, image_path)
VALUES
  (1, 'Blush Peony Dream', 'Romance', 'Shop Favorite', 'Soft pink peonies wrapped in matte blush paper', 'Trim stems 1 cm at an angle; refresh water every 2 days.', 1450.00, 'images/peony.jpg'),
  (2, 'The Juliet Rose', 'Birthday', 'Classic Pick', 'Crimson roses tied with a clean satin ribbon', 'Keep away from direct afternoon heat and ceiling drafts.', 1850.00, 'images/roses.jpg'),
  (3, 'Sunny Sunflower', 'Sympathy', 'Bright & Warm', 'Golden sunflowers in kraft wrap for warm greetings', 'Sunflowers drink lots of water—top up vase daily.', 1100.00, 'images/sunflower.jpg'),
  (4, 'Pastel Blossom', 'Wedding', 'Soft Palette', 'Cream, pink, and lilac stems for gentle celebrations', 'Remove lower leaves below the waterline before arranging.', 1550.00, 'images/pastel.jpg'),
  (5, 'Lavender Charm', 'Romance', 'Rich Tone', 'Violet and mauve blooms for a memorable gesture', 'Mist petals lightly and place near bright, indirect light.', 1650.00, 'images/lavender.jpg'),
  (6, 'Birthday Rose Wrap', 'Birthday', 'Celebration', 'Red and white blooms ready for a birthday surprise', 'Snip stems cleanly before placing in fresh room-temp water.', 1350.00, 'images/birthday.jpg'),
  (7, 'Sunlit Tulips', 'Sympathy', 'Window Light', 'Pink and rose tulips that open softly with daylight', 'Tulips keep growing in water—use a taller vase if needed.', 1490.00, 'images/lilies.jpg'),
  (8, 'Meadow Pink Blooms', 'Wedding', 'Garden Style', 'Airy pink blossoms inspired by an open field', 'Change water every 48 hours so delicate stems stay crisp.', 2200.00, 'images/pink_flowers.jpg')
ON DUPLICATE KEY UPDATE id = products.id;
