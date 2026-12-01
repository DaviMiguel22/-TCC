-- Execute no SQL Editor do Supabase, uma vez.
create table if not exists public.avisos_disponibilidade (
  id bigint generated always as identity primary key,
  usuario_id bigint not null,
  animal_id bigint not null,
  telefone text,
  email text,
  notificar_sms boolean not null default false,
  notificar_email boolean not null default false,
  estado text not null default 'pendente' check (estado in ('pendente','processando','enviado')),
  criado_em timestamptz not null default now(),
  unique(usuario_id,animal_id)
);

-- Caso a tabela já exista de versões anteriores, atualiza as colunas de forma segura:
alter table public.avisos_disponibilidade alter column telefone drop not null;
alter table public.avisos_disponibilidade add column if not exists email text;
alter table public.avisos_disponibilidade add column if not exists notificar_sms boolean not null default false;
alter table public.avisos_disponibilidade add column if not exists notificar_email boolean not null default false;

create index if not exists avisos_animal_estado on public.avisos_disponibilidade(animal_id,estado);
alter table public.avisos_disponibilidade enable row level security;
grant select, insert, update, delete on table public.avisos_disponibilidade to service_role;
grant usage, select on sequence public.avisos_disponibilidade_id_seq to service_role;
-- Sem políticas públicas: acesso exclusivamente pelo backend com service role.
