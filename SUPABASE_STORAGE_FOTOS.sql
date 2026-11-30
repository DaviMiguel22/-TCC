-- Execute uma única vez no SQL Editor do Supabase.
ALTER TABLE public.doar_animal ADD COLUMN IF NOT EXISTS foto_url text;
-- Bucket público apenas para leitura; uploads são realizados no backend com chave secreta.
INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
VALUES ('animais','animais',true,5242880,ARRAY['image/jpeg','image/png','image/webp'])
ON CONFLICT (id) DO UPDATE SET public=true, file_size_limit=5242880,
allowed_mime_types=ARRAY['image/jpeg','image/png','image/webp'];
-- A leitura pública de objetos do bucket é permitida; nenhuma política de escrita pública.
DROP POLICY IF EXISTS "Leitura publica fotos animais" ON storage.objects;
CREATE POLICY "Leitura publica fotos animais" ON storage.objects FOR SELECT TO public
USING (bucket_id = 'animais');
