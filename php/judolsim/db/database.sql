-- File: database_setup.sql
-- Run this in phpMyAdmin

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Create tables for JudolSim Casino
-- --------------------------------------------------------

-- Table: users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `saldo_cash` bigint(20) DEFAULT 0,
  `saldo_chip` bigint(20) DEFAULT 0,
  `total_deposit` bigint(20) DEFAULT 0,
  `total_withdraw` bigint(20) DEFAULT 0,
  `total_kalah` bigint(20) DEFAULT 0,
  `total_menang` bigint(20) DEFAULT 0,
  `jumlah_spin` int(11) DEFAULT 0,
  `rating_kecanduan` decimal(5,2) DEFAULT 0.00,
  `tanggal_daftar` datetime NOT NULL,
  `last_login` datetime NOT NULL,
  `is_vip` tinyint(1) DEFAULT 0,
  `is_admin` tinyint(1) DEFAULT 0,
  `status` enum('active','suspended','banned') DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_no_hp` (`no_hp`),
  KEY `idx_last_login` (`last_login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: deposits
CREATE TABLE IF NOT EXISTS `deposits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` bigint(20) NOT NULL,
  `method` varchar(50) NOT NULL,
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: purchases
CREATE TABLE IF NOT EXISTS `purchases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `package_name` varchar(100) NOT NULL,
  `amount` bigint(20) NOT NULL,
  `chips` bigint(20) NOT NULL,
  `bonus` bigint(20) DEFAULT 0,
  `extra_bonus` bigint(20) DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: game_history
CREATE TABLE IF NOT EXISTS `game_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `game_type` varchar(50) DEFAULT 'slot',
  `bet_amount` bigint(20) NOT NULL,
  `win_amount` bigint(20) DEFAULT 0,
  `reels` text DEFAULT NULL,
  `result_type` enum('win','loss','jackpot') DEFAULT 'loss',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_game_type` (`game_type`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_result_type` (`result_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add demo user for testing
INSERT INTO `users` (
  `user_id`, `nama`, `no_hp`, `password_hash`, 
  `saldo_cash`, `saldo_chip`, `tanggal_daftar`, `last_login`
) VALUES (
  'USER10000', 
  'Demo User', 
  '081234567890', 
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: demo123
  1000000, 
  50000, 
  NOW(), 
  NOW()
);