-- Execute no SQL Editor do Supabase, uma vez.
create table if not exists public.avisos_disponibilidade (
  id bigint generated always as identity primary key,
  usuario_id bigint not null,
  animal_id bigint not null,
  telefone text not null,
  estado text not null default 'pendente' check (estado in ('pendente','processando','enviado')),
  criado_em timestamptz not null default now(),
  unique(usuario_id,animal_id)
);
create index if not exists avisos_animal_estado on public.avisos_disponibilidade(animal_id,estado);
alter table public.avisos_disponibilidade enable row level security;
-- Sem políticas públicas: acesso exclusivamente pelo backend com service role.
