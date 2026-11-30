-- Seed data for "doar_animal" with media arrays
-- Assumes table columns: id (serial PK), nome, descricao, idade, midias (jsonb)
-- Replace the placeholder URLs with your actual Supabase storage URLs.

INSERT INTO doar_animal (nome, descricao, idade, midias) VALUES
  ('Bobby', 'Cachorro amigável e brincalhão', 2,
    '[
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796039831901_55539192.png",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796039319342_a5c293a8.png",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796039183343_022bad7f.png"
    ]'),
  ('Luna', 'Gata carinhosa e curiosa', 1,
    '[
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796038984858_48e36efe.png",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796037645724_7719d255.jpg",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796037271581_3e4950a2.jpg"
    ]'),
  ('Pérola', 'Coelho branco muito dócil', 3,
    '[
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796037209681_376a5b9d.jpg",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796036461507_305d3ea5.jpg",
      "https://your-supabase-url/storage/v1/object/public/animais/media_1796035595529_4f37048d.jpg"
    ]');

-- Optional: migrate existing single‑photo rows to the new JSON array
-- If your table still has a "foto" column, copy its value to the array and then drop the column.
UPDATE doar_animal
SET midias = jsonb_build_array(foto)
WHERE foto IS NOT NULL;
