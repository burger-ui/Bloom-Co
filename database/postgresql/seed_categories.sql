-- Fresh installation or an upgraded MySQL source that had no categories table.
BEGIN;

INSERT INTO public.categories (name, position) VALUES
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
  ('Apology / Just Because', 12)
ON CONFLICT (name) DO NOTHING;

UPDATE public.products SET occasion = 'Romantic' WHERE occasion = 'Romance';
UPDATE public.products SET occasion = 'Sympathy / Funeral' WHERE occasion = 'Sympathy';

COMMIT;
