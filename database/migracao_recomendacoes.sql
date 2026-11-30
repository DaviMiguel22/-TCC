-- Migração para o sistema de recomendações personalizadas do Apoio Pet
-- Execute apenas se o banco tcc já existir e você NÃO for importar o tcc.sql novamente.

ALTER TABLE usuarios_padrao
    ADD COLUMN preferencia_especie VARCHAR(20) NOT NULL DEFAULT 'qualquer' AFTER localizacao,
    ADD COLUMN preferencia_porte VARCHAR(20) NOT NULL DEFAULT 'qualquer' AFTER preferencia_especie,
    ADD COLUMN preferencia_sexo VARCHAR(10) NOT NULL DEFAULT 'qualquer' AFTER preferencia_porte,
    ADD COLUMN preferencia_idade VARCHAR(20) NOT NULL DEFAULT 'qualquer' AFTER preferencia_sexo;
