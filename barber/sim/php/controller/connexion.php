<?php
// Configuração de conexão com o banco de dados
$host = 'localhost';
$dbname = 'barbearia_imperium';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Erro ao conectar ao banco de dados: ' . $e->getMessage());
}

/*
db.sql — estrutura sugerida para o banco de dados MySQL

CREATE DATABASE IF NOT EXISTS barbearia_imperium
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE barbearia_imperium;

-- Tabela de serviços
CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  duration_minutes INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  description TEXT NOT NULL,
  icon VARCHAR(50) NULL
);

INSERT INTO services (name, duration_minutes, price, description, icon) VALUES
  ('Corte Masculino', 30, 39.90, 'Corte moderno ou clássico, acabamento na navalha e finalização com pomada premium.', 'scissors'),
  ('Barba', 20, 24.90, 'Barba alinhada com navalha, toalha quente e balm hidratante.', 'razor'),
  ('Sobrancelha', 10, 14.90, 'Limpeza, alinhamento natural e acabamento discreto.', 'brow'),
  ('Corte + Barba', 45, 59.90, 'Combinação clássica para visual completo em menos tempo.', 'combo'),
  ('Combo Premium', 60, 79.90, 'Corte premium + barba premium + sobrancelha + massagem capilar + finalização especial.', 'crown');

-- Tabela de profissionais
CREATE TABLE IF NOT EXISTS professionals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  specialty VARCHAR(255) NOT NULL,
  experience_years INT NOT NULL,
  bio TEXT NOT NULL,
  is_recommended TINYINT(1) NOT NULL DEFAULT 0
);

INSERT INTO professionals (name, specialty, experience_years, bio, is_recommended) VALUES
  ('Rafael Costa', 'Especialista em cortes degradê e barba.', 6,
   'Rafael é referência em fades e barbas bem alinhadas, unindo técnica e estilo moderno.', 1),
  ('Felipe Moura', 'Experiente em cortes tradicionais e sobrancelha.', 5,
   'Felipe domina o estilo clássico, com foco em cortes sociais, acabamento limpo e sobrancelha discreta.', 0),
  ('Daniel Rocha', 'Expert em cortes premium e finalizações.', 8,
   'Daniel é especialista em visuais premium, penteados estruturados e finalizações com produtos de alta performance.', 0);

-- Tabela de clientes (opcional, mas útil)
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de agendamentos (versão com horário de término)
CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  service_id INT NOT NULL,
  professional_id INT NOT NULL,
  customer_id INT NULL,
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  customer_email VARCHAR(150) NOT NULL,
  notes TEXT NULL,
  date DATE NOT NULL,
  time TIME NOT NULL,          -- horário de início
  end_time TIME NOT NULL,      -- horário de término
  duration_minutes INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointments_service FOREIGN KEY (service_id) REFERENCES services(id),
  CONSTRAINT fk_appointments_professional FOREIGN KEY (professional_id) REFERENCES professionals(id)
);

-- Índice para evitar conflitos de horário (mesmo profissional, mesma data/hora)
CREATE UNIQUE INDEX idx_appointment_conflict
  ON appointments (professional_id, date, time);

-- Índice para consultas por profissional/data
CREATE INDEX idx_appointments_prof_date
  ON appointments (professional_id, date);

*/
