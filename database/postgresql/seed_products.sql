-- Optional starter catalog for a fresh installation.
BEGIN;
LOCK TABLE public.products IN SHARE ROW EXCLUSIVE MODE;

INSERT INTO public.products (
  id, name, occasion, tag, subtitle, care_instructions, price_php, image_path,
  flower_type, is_featured, is_best_seller, is_florist_pick
) VALUES
  (1, 'Blush Peony Dream', 'Romantic', 'Shop Favorite', 'Soft pink peonies wrapped in matte blush paper', 'Trim stems 1 cm at an angle; refresh water every 2 days.', 1450.00, 'images/peony.jpg', 'Peonies', TRUE, TRUE, FALSE),
  (2, 'The Juliet Rose', 'Birthday', 'Classic Pick', 'Crimson roses tied with a clean satin ribbon', 'Keep away from direct afternoon heat and ceiling drafts.', 1850.00, 'images/roses.jpg', 'Roses', FALSE, TRUE, FALSE),
  (3, 'Sunny Sunflower', 'Sympathy / Funeral', 'Bright & Warm', 'Golden sunflowers in kraft wrap for warm greetings', 'Sunflowers drink lots of water—top up vase daily.', 1100.00, 'images/sunflower.jpg', 'Sunflowers', FALSE, FALSE, FALSE),
  (4, 'Pastel Blossom', 'Wedding', 'Soft Palette', 'Cream, pink, and lilac stems for gentle celebrations', 'Remove lower leaves below the waterline before arranging.', 1550.00, 'images/pastel.jpg', 'Mixed Bouquets', TRUE, FALSE, TRUE),
  (5, 'Lavender Charm', 'Romantic', 'Rich Tone', 'Violet and mauve blooms for a memorable gesture', 'Mist petals lightly and place near bright, indirect light.', 1650.00, 'images/lavender.jpg', 'Mixed Bouquets', TRUE, FALSE, TRUE),
  (6, 'Birthday Rose Wrap', 'Birthday', 'Celebration', 'Red and white blooms ready for a birthday surprise', 'Snip stems cleanly before placing in fresh room-temp water.', 1350.00, 'images/birthday.jpg', 'Roses', FALSE, FALSE, FALSE),
  (7, 'Sunlit Tulips', 'Sympathy / Funeral', 'Window Light', 'Pink and rose tulips that open softly with daylight', 'Tulips keep growing in water—use a taller vase if needed.', 1490.00, 'images/lilies.jpg', 'Tulips', FALSE, FALSE, FALSE),
  (8, 'Meadow Pink Blooms', 'Wedding', 'Garden Style', 'Airy pink blossoms inspired by an open field', 'Change water every 48 hours so delicate stems stay crisp.', 2200.00, 'images/pink_flowers.jpg', 'Mixed Bouquets', FALSE, FALSE, FALSE)
ON CONFLICT (id) DO NOTHING;

DO $$
DECLARE
  next_id BIGINT;
BEGIN
  SELECT GREATEST((SELECT MAX(id) + 1 FROM public.products), last_value + is_called::INTEGER)
    INTO next_id FROM public.products_id_seq;
  EXECUTE format('ALTER TABLE public.products ALTER COLUMN id RESTART WITH %s', next_id);
END;
$$;

COMMIT;
