-- Migração: suporte a múltiplas imagens e vídeos por animal (Feed estilo TikTok Web)
-- Execute no SQL Editor do Supabase.

ALTER TABLE public.doar_animal
ADD COLUMN IF NOT EXISTS midias jsonb NOT NULL DEFAULT '[]'::jsonb;

-- Atualiza o bucket público 'animais' para aceitar fotos e vídeos curtos (até 20 MB)
INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
VALUES (
    'animais',
    'animais',
    true,
    20971520,
    ARRAY['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm']
)
ON CONFLICT (id) DO UPDATE SET
    public = true,
    file_size_limit = 20971520,
    allowed_mime_types = ARRAY['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'];

-- Popula galerias iniciais com múltiplas fotos para os animais já cadastrados
UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"assets/img/hero-fread.jpg"},
  {"tipo":"image","url":"assets/img/mel-galeria.jpg"},
  {"tipo":"image","url":"assets/img/mel-recuperada.jpg"}
]'::jsonb
WHERE id_animal = 1 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=800"}
]'::jsonb
WHERE id_animal = 2 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=800"}
]'::jsonb
WHERE id_animal = 3 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1517849845537-4d257902454a?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=800"}
]'::jsonb
WHERE id_animal = 4 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1561037404-61cd46aa615b?w=800"}
]'::jsonb
WHERE id_animal = 5 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=800"}
]'::jsonb
WHERE id_animal = 6 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1561037404-61cd46aa615b?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=800"}
]'::jsonb
WHERE id_animal = 7 AND (midias IS NULL OR jsonb_array_length(midias) = 0);

UPDATE public.doar_animal
SET midias = '[
  {"tipo":"image","url":"https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=800"},
  {"tipo":"image","url":"https://images.unsplash.com/photo-1517849845537-4d257902454a?w=800"}
]'::jsonb
WHERE id_animal = 8 AND (midias IS NULL OR jsonb_array_length(midias) = 0);
