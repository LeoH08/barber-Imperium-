-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 10/12/2025 às 04:07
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
-- Banco de dados: `barbearia_imperium`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamentos`
--

CREATE TABLE `agendamentos` (
  `id` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED NOT NULL,
  `barbeiro_id` int(10) UNSIGNED NOT NULL,
  `barbeiro_nome` varchar(100) NOT NULL,
  `data_hora` datetime NOT NULL,
  `servico` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'marcado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `agendamentos`
--

INSERT INTO `agendamentos` (`id`, `cliente_id`, `barbeiro_id`, `barbeiro_nome`, `data_hora`, `servico`, `status`) VALUES
(6, 6, 8, 'Rafael Costa', '2025-12-19 09:30:00', 'Corte Masculino', 'concluido');

-- --------------------------------------------------------

--
-- Estrutura para tabela `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `professional_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `notes` text DEFAULT NULL,
  `date` date NOT NULL,
  `time` time NOT NULL,
  `end_time` time NOT NULL,
  `duration_minutes` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `appointments`
--

INSERT INTO `appointments` (`id`, `service_id`, `professional_id`, `customer_id`, `customer_name`, `customer_phone`, `customer_email`, `notes`, `date`, `time`, `end_time`, `duration_minutes`, `price`, `status`, `created_at`) VALUES
(1, 2, 3, NULL, 'Leonardo', '31988845107', 'Leonardohgd1010@gmail.com', 'sou calvo', '2025-02-02', '09:30:00', '00:00:00', 20, 24.90, 'confirmed', '2025-12-07 20:25:09'),
(2, 3, 1, NULL, 'Leonardo', '31988845107', 'Leonardohgd1010@gmail.com', 'adadad', '2025-02-02', '09:00:00', '00:00:00', 10, 14.90, 'confirmed', '2025-12-07 20:29:13'),
(3, 5, 2, NULL, 'Leonardo', '31988845107', 'Leonardohgd1010@gmail.com', 'grgrg', '2025-02-02', '09:00:00', '10:00:00', 60, 79.90, 'confirmed', '2025-12-07 20:44:44'),
(4, 1, 2, NULL, 'Elis martins de castro', '31987372891', 'elismartinc@gmail.com', 'dihnauiofdbefjeipofjniopesgfgeg', '2026-03-05', '15:00:00', '15:30:00', 30, 50.00, 'confirmed', '2025-12-07 22:09:21'),
(5, 1, 1, NULL, 'izaisas', '31988845107', 'elismartinc@gmail.com', 'sou calvo', '2026-06-06', '14:00:00', '14:30:00', 30, 50.00, 'confirmed', '2025-12-08 00:00:26'),
(6, 1, 1, NULL, 'leozindapicamol', '31988845107', 'Leonardohgd97@gmail.com', 'ewqfefwer', '2026-05-06', '09:30:00', '10:00:00', 30, 50.00, 'confirmed', '2025-12-08 00:02:04'),
(7, 4, 3, NULL, 'Leonardo', '31988845107', 'Leonardohgd97@gmail.comdawdwadawd', 'referf', '2026-11-11', '13:00:00', '13:45:00', 45, 70.00, 'confirmed', '2025-12-08 00:03:56'),
(8, 1, 1, NULL, 'Elis martins de castro', '31988845107', 'elismartinsc@gmail.com', 'dawdw', '2026-09-09', '13:00:00', '13:30:00', 30, 50.00, 'confirmed', '2025-12-08 00:14:05'),
(9, 3, 3, NULL, 'leozindapicamol', '2313131', 'Leonardohgd97@gmail.com', 'dawdwafwafawf', '2026-02-10', '10:30:00', '10:40:00', 10, 20.00, 'confirmed', '2025-12-08 00:15:34'),
(10, 1, 2, NULL, 'leozindapicamol', '31987372891', 'Leonardohgd97@gmail.com', '523452353125af', '2026-02-05', '10:00:00', '10:30:00', 30, 50.00, 'confirmed', '2025-12-08 00:20:10'),
(11, 5, 2, NULL, 'guilherme saraiva', '31907533452', 'guigui@gmail.com', '8012yuehn9uidoqwkfed', '2026-09-09', '13:30:00', '14:30:00', 60, 120.00, 'confirmed', '2025-12-08 00:23:03'),
(12, 1, 1, NULL, 'guigui', '31988845107', 'guigui@gmail.com', 'fefef', '2025-12-18', '13:00:00', '13:30:00', 30, 50.00, 'confirmed', '2025-12-09 21:22:16'),
(13, 1, 2, NULL, 'Guilherme n', '31987372891', 'guigui@gmail.com', 'sou calvo', '2025-12-10', '09:30:00', '10:00:00', 30, 50.00, 'confirmed', '2025-12-09 21:37:23'),
(14, 5, 2, NULL, 'izaisas', '31987372891', 'Leonardohgd1010@gmail.com', 'dwada', '2025-12-17', '10:00:00', '11:00:00', 60, 120.00, 'confirmed', '2025-12-09 21:45:28'),
(15, 5, 2, NULL, 'dwdwadaw', '31988845107', 'Leonardohgd97@gmail.comdawdwadawd', 'dwadawd', '2025-12-11', '10:00:00', '11:00:00', 60, 120.00, 'confirmed', '2025-12-09 21:46:06'),
(16, 1, 1, NULL, 'Leonardo', '31988845107', 'Leonardohgd97@gmail.com', 'wddad', '2025-12-19', '09:30:00', '10:00:00', 30, 50.00, 'confirmed', '2025-12-09 21:54:04');

-- --------------------------------------------------------

--
-- Estrutura para tabela `configuracoes`
--

CREATE TABLE `configuracoes` (
  `chave` varchar(100) NOT NULL,
  `valor` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `configuracoes`
--

INSERT INTO `configuracoes` (`chave`, `valor`) VALUES
('antecedencia_minutos', '0'),
('dias_futuro_max', '90'),
('horario_abertura', '09:00'),
('horario_fechamento', '18:00'),
('notificar_email', '1'),
('notificar_whatsapp', '1'),
('politica_cancelamento', 'Cancelamentos devem ser feitos com pelo menos 2 horas de antecedência.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `logs`
--

CREATE TABLE `logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `usuario_tipo` varchar(20) DEFAULT NULL,
  `acao` varchar(50) NOT NULL,
  `descricao` text NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `logs`
--

INSERT INTO `logs` (`id`, `usuario_id`, `usuario_tipo`, `acao`, `descricao`, `criado_em`) VALUES
(1, 10, 'admin', 'criar_cliente', 'Admin criou cliente #12 - Nome: \"izaiais maria\", E-mail: \"izaias@gmail.com\", Ativo: sim', '2025-12-09 23:22:11'),
(2, 10, 'admin', 'criar_cliente', 'Admin criou cliente #13 - Nome: \"aaaaaaaaaaaaaa\", E-mail: \"aaaaaaaaaaaaa@gmail.com\", Ativo: sim', '2025-12-09 23:23:40');

-- --------------------------------------------------------

--
-- Estrutura para tabela `professionals`
--

CREATE TABLE `professionals` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `specialty` varchar(255) NOT NULL,
  `experience_years` int(11) NOT NULL,
  `bio` text NOT NULL,
  `is_recommended` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `professionals`
--

INSERT INTO `professionals` (`id`, `usuario_id`, `name`, `specialty`, `experience_years`, `bio`, `is_recommended`) VALUES
(1, 8, 'Rafael Costa', 'Especialista em cortes degradê e barba.', 6, 'Rafael é referência em fades e barbas bem alinhadas, unindo técnica e estilo moderno.', 1),
(2, 7, 'Felipe Moura', 'Experiente em cortes tradicionais e sobrancelha.', 5, 'Felipe domina o estilo clássico, com foco em cortes sociais, acabamento limpo e sobrancelha discreta.', 1),
(3, 9, 'Daniel Rocha', 'Expert em cortes premium e finalizações.', 8, 'Daniel é especialista em visuais premium, penteados estruturados e finalizações com produtos de alta performance.', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `services`
--

INSERT INTO `services` (`id`, `name`, `type`, `duration_minutes`, `price`, `description`, `icon`, `is_active`) VALUES
(1, 'Corte Masculino', NULL, 30, 50.00, 'Corte moderno ou clássico, acabamento na navalha e finalização com pomada premium.', 'scissors', 1),
(2, 'Barba', NULL, 20, 25.00, 'Barba alinhada com navalha, toalha quente e balm hidratante.', 'razor', 1),
(3, 'Sobrancelha', NULL, 10, 20.00, 'Limpeza, alinhamento natural e acabamento discreto.', 'brow', 1),
(4, 'Corte + Barba', NULL, 45, 70.00, 'Combinação clássica para visual completo em menos tempo.', 'combo', 1),
(5, 'Combo Premium', NULL, 60, 120.00, 'Corte premium + barba premium + sobrancelha + massagem capilar + finalização especial.', 'crown', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `senha_hash` varchar(255) NOT NULL,
  `tipo` enum('convidado','cliente','barbeiro','admin') NOT NULL DEFAULT 'cliente',
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha_hash`, `tipo`, `ativo`) VALUES
(2, 'elis martins de castro', 'elismartinsc@gmail.com', '$2y$10$ML7yrWQM/r9pmLwSW77.pONIzIBi6QwwC1t5VlBURvA2f/IjtDg.O', 'cliente', 1),
(6, 'GUilherme Sraiva', 'guigui@gmail.com', '$2y$10$i6pxp6CWyn.X7kxanzXIbOdroZfKclSbN2BfoFtVBnUWHWureUuyS', 'cliente', 1),
(7, 'Felipe Moura', 'felipe@imperium.com', '$2y$10$ytj3MsxKQW6lBtHLC8RKH.hnjo7Z1KzruHW/ozC10tlR4tlaAirmO', 'barbeiro', 1),
(8, 'Rafael Costa', 'rafael@imperium.com', '$2y$10$ytj3MsxKQW6lBtHLC8RKH.hnjo7Z1KzruHW/ozC10tlR4tlaAirmO', 'barbeiro', 1),
(9, 'Daniel Rocha', 'daniel@imperium.com', '$2y$10$ytj3MsxKQW6lBtHLC8RKH.hnjo7Z1KzruHW/ozC10tlR4tlaAirmO', 'barbeiro', 1),
(10, 'Admin', 'admin@imperium.com', '$2y$10$4fzpafDO2rWTUMuqENGMhemQnVKfEONQ0vKGu1wagpnZ7WFjTQTmu', 'admin', 1),
(11, 'marcilene coelho', 'marcilenecoelho@gmail.com', '$2y$10$L0mNUdi51eIub07yxyOBCeggnphNC3DS.FIY8h2U.uJI4Ek6lbSRi', 'cliente', 1),
(12, 'izaiais maria', 'izaias@gmail.com', '$2y$10$KcWie7zg3/mwJFlX.NElqe.QDVNko07XO2SzNd5UHBZdeVLLFhJgO', 'cliente', 1),
(13, 'aaaaaaaaaaaaaa', 'aaaaaaaaaaaaa@gmail.com', '$2y$10$btZ0j3uDFx7eonZiPsCKO.t1lsa1K618OZwqGEaYLcM1tHhBrhfTa', 'cliente', 1);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ag_cli` (`cliente_id`),
  ADD KEY `fk_ag_barb` (`barbeiro_id`);

--
-- Índices de tabela `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_appointment_conflict` (`professional_id`,`date`,`time`),
  ADD KEY `fk_appointments_service` (`service_id`),
  ADD KEY `idx_appointments_prof_date` (`professional_id`,`date`);

--
-- Índices de tabela `configuracoes`
--
ALTER TABLE `configuracoes`
  ADD PRIMARY KEY (`chave`);

--
-- Índices de tabela `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_id` (`usuario_id`),
  ADD KEY `idx_acao` (`acao`),
  ADD KEY `idx_criado_em` (`criado_em`);

--
-- Índices de tabela `professionals`
--
ALTER TABLE `professionals`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de tabela `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `professionals`
--
ALTER TABLE `professionals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD CONSTRAINT `fk_ag_barb` FOREIGN KEY (`barbeiro_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ag_cli` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appointments_professional` FOREIGN KEY (`professional_id`) REFERENCES `professionals` (`id`),
  ADD CONSTRAINT `fk_appointments_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
