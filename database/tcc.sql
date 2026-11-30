-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 21/09/2026 às 20:39
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `tcc`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `adocoes`
--

CREATE TABLE `adocoes` (
  `id_adocoes` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_animal` int(11) NOT NULL,
  `status` tinyint(1) NOT NULL,
  `data_solicitacao` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `doacaoes`
--

CREATE TABLE `doacaoes` (
  `id_usuario` int(11) NOT NULL,
  `id_ong` int(11) NOT NULL,
  `nome` varchar(30) NOT NULL,
  `email` varchar(30) NOT NULL,
  `telefone` varchar(11) NOT NULL,
  `observacao` varchar(50) NOT NULL,
  `id_doacoes` int(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `doar_animal`
--

CREATE TABLE `doar_animal` (
  `id_animal` int(11) NOT NULL,
  `nome_animal` varchar(30) NOT NULL,
  `porte` varchar(30) NOT NULL,
  `idade` int(11) NOT NULL,
  `status` varchar(30) NOT NULL,
  `observacao` varchar(50) NOT NULL,
  `cachorro` tinyint(1) NOT NULL,
  `sexo` varchar(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `doar_animal`
--

INSERT INTO `doar_animal` (`id_animal`, `nome_animal`, `porte`, `idade`, `status`, `observacao`, `cachorro`, `sexo`) VALUES
(1, 'Fread', 'Médio', 2, 'Adotada', 'História linda de superação e muito amor.', 1, 'F'),
(2, 'Pablo', 'Pequeno', 2, 'Disponivel', 'Muito brincalhão, se dá bem com crianças.', 1, 'M'),
(3, 'Nina', 'Médio', 1, 'Disponivel', 'Dócil, vacinada e cheia de carinho para dar.', 1, 'F'),
(4, 'Roberto', 'Pequeno', 3, 'Disponivel', 'Calmo e silencioso, ideal para apartamento.', 1, 'M'),
(5, 'Bella', 'Grande', 2, 'indisponivel', 'Processo de adoção responsável em andamento.', 1, 'F'),
(6, 'Luna', 'Médio', 1, 'Disponivel', 'Filhote enérgica, curiosa e muito afetuosa.', 1, 'F'),
(7, 'Luke', 'Médio', 5, 'indisponivel', 'Encontrou seu lar e vive feliz com tutores.', 1, 'M'),
(8, 'Bob', 'Pequeno', 2, 'Disponivel', 'Esperto, obediente e adora passeios.', 1, 'M');

-- --------------------------------------------------------

--
-- Estrutura para tabela `perfil_animal`
--

CREATE TABLE `perfil_animal` (
  `id_animal` int(11) NOT NULL,
  `nome_animal` varchar(30) NOT NULL,
  `porte` varchar(30) NOT NULL,
  `idade` int(11) NOT NULL,
  `sexo` varchar(1) NOT NULL,
  `observacao` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `perfil_animal`
--

INSERT INTO `perfil_animal` (`id_animal`, `nome_animal`, `porte`, `idade`, `sexo`, `observacao`) VALUES
(1, 'Fread', 'Médio', 2, 'F', 'História linda de superação e muito amor.'),
(2, 'Pablo', 'Pequeno', 2, 'M', 'Muito brincalhão, se dá bem com crianças.'),
(3, 'Nina', 'Médio', 1, 'F', 'Dócil, vacinada e cheia de carinho para dar.'),
(4, 'Roberto', 'Pequeno', 3, 'M', 'Calmo e silencioso, ideal para apartamento.'),
(5, 'Bella', 'Grande', 2, 'F', 'Processo de adoção responsável em andamento.'),
(6, 'Luna', 'Médio', 1, 'F', 'Filhote enérgica, curiosa e muito afetuosa.'),
(7, 'Luke', 'Médio', 5, 'M', 'Encontrou seu lar e vive feliz com tutores.'),
(8, 'Bob', 'Pequeno', 2, 'M', 'Esperto, obediente e adora passeios.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios_ongs`
--

CREATE TABLE `usuarios_ongs` (
  `id_ong` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telefone` varchar(11) NOT NULL,
  `localizacao` varchar(30) NOT NULL,
  `disponibilidade` tinyint(1) NOT NULL,
  `senha_ong` varchar(255) NOT NULL,
  `nome_ong` varchar(100) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios_ongs`
--

INSERT INTO `usuarios_ongs` (`id_ong`, `email`, `telefone`, `localizacao`, `disponibilidade`, `senha_ong`, `nome_ong`, `latitude`, `longitude`) VALUES
(1, 'contato@apoiopet.org', '11988887777', 'São Paulo - SP', 1, '$2y$12$4k1qleq1/J7wTAfLkn7XbOPr1MeUOLrZZw2FFvNgpwddivmDYnJjO', 'Apoio Pet Matriz', -23.5505200, -46.6333080),
(2, 'resgate@amigopet.org', '11977776666', 'Campinas - SP', 1, '$2y$12$4k1qleq1/J7wTAfLkn7XbOPr1MeUOLrZZw2FFvNgpwddivmDYnJjO', 'Amigo Pet Resgate', -22.9099384, -47.0626332);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios_padrao`
--

CREATE TABLE `usuarios_padrao` (
  `id_usuario` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `localizacao` varchar(100) DEFAULT NULL,
  `preferencia_especie` varchar(20) NOT NULL DEFAULT 'qualquer',
  `preferencia_porte` varchar(20) NOT NULL DEFAULT 'qualquer',
  `preferencia_sexo` varchar(10) NOT NULL DEFAULT 'qualquer',
  `preferencia_idade` varchar(20) NOT NULL DEFAULT 'qualquer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios_padrao`
--

INSERT INTO `usuarios_padrao` (`id_usuario`, `nome`, `email`, `senha`, `telefone`, `localizacao`, `preferencia_especie`, `preferencia_porte`, `preferencia_sexo`, `preferencia_idade`) VALUES
(1, 'Davi Perry Damacena', 'perrysjs@gmail.com', '$2y$10$ezdsqKkNABrO.C9OISRnq.IDhT25nlqatndFdtXa2owMxTwCrQWEq', '9967676745432', 'Senai', 'qualquer', 'qualquer', 'qualquer', 'qualquer'),
(4, 'Davi Miguel Marques Viana', 'davi.m.viana@aluno.senai.br', '$2y$10$vIbBzO6YYH6f4LYeE5xsa.7ANqVieqzFQUAJqi4/ROX7g3XE6.wTS', '47484148787', 'Sp', 'qualquer', 'qualquer', 'qualquer', 'qualquer');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `adocoes`
--
ALTER TABLE `adocoes`
  ADD PRIMARY KEY (`id_adocoes`),
  ADD KEY `id_usuario` (`id_usuario`,`id_animal`);

--
-- Índices de tabela `doacaoes`
--
ALTER TABLE `doacaoes`
  ADD PRIMARY KEY (`id_doacoes`),
  ADD KEY `id_usuario` (`id_usuario`,`id_ong`);

--
-- Índices de tabela `doar_animal`
--
ALTER TABLE `doar_animal`
  ADD PRIMARY KEY (`id_animal`);

--
-- Índices de tabela `perfil_animal`
--
ALTER TABLE `perfil_animal`
  ADD KEY `id_animal` (`id_animal`);

--
-- Índices de tabela `usuarios_ongs`
--
ALTER TABLE `usuarios_ongs`
  ADD PRIMARY KEY (`id_ong`);

--
-- Índices de tabela `usuarios_padrao`
--
ALTER TABLE `usuarios_padrao`
  ADD PRIMARY KEY (`id_usuario`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `adocoes`
--
ALTER TABLE `adocoes`
  MODIFY `id_adocoes` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `doacaoes`
--
ALTER TABLE `doacaoes`
  MODIFY `id_doacoes` int(5) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `doar_animal`
--
ALTER TABLE `doar_animal`
  MODIFY `id_animal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `usuarios_ongs`
--
ALTER TABLE `usuarios_ongs`
  MODIFY `id_ong` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `usuarios_padrao`
--
ALTER TABLE `usuarios_padrao`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
