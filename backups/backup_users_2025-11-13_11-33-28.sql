-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: 2025-11-13 11:33:28
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `netsabingo`
--

CREATE TABLE `referrals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `referrer_user_id` bigint(20) unsigned NOT NULL,
  `referred_user_id` bigint(20) unsigned NOT NULL,
  `referral_code` varchar(32) NOT NULL,
  `reward_amount` decimal(24,8) NOT NULL DEFAULT 0.00000000,
  `reward_currency` char(3) NOT NULL DEFAULT 'USD',
  `status` enum('pending','confirmed','rewarded','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_referral_pair` (`referrer_user_id`,`referred_user_id`),
  KEY `idx_referrals_status` (`status`),
  KEY `idx_referrals_code` (`referral_code`),
  KEY `fk_referrals_referred` (`referred_user_id`),
  CONSTRAINT `fk_referrals_referred` FOREIGN KEY (`referred_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_referrals_referrer` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referrals`
--

INSERT INTO `referrals` (`id`, `referrer_user_id`, `referred_user_id`, `referral_code`, `reward_amount`, `reward_currency`, `status`, `created_at`, `confirmed_at`) VALUES
('1', '2', '3', 'ALICEREF', '0.50000000', 'USD', 'confirmed', '2025-11-03 07:36:48', NULL);

CREATE TABLE `user_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `activity_type` varchar(64) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_activities_user_time` (`user_id`,`created_at`),
  KEY `idx_user_activities_type` (`activity_type`),
  CONSTRAINT `fk_user_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_timer_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `time_remaining` int(11) NOT NULL DEFAULT 45,
  `status` enum('active','expired','completed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_user` (`game_id`,`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_timer_sessions`
--

INSERT INTO `user_timer_sessions` (`id`, `game_id`, `user_id`, `time_remaining`, `status`, `created_at`, `updated_at`) VALUES
('1', '1', '2', '0', 'expired', '2025-11-05 03:05:52', '2025-11-05 03:08:14'),
('2', '1', '2', '0', 'expired', '2025-11-05 03:17:17', '2025-11-05 03:24:17'),
('3', '1', '2', '0', 'expired', '2025-11-05 03:24:17', '2025-11-05 03:26:37'),
('4', '1', '2', '0', 'expired', '2025-11-05 03:29:31', '2025-11-05 03:34:45'),
('5', '1', '2', '45', 'expired', '2025-11-05 03:36:54', '2025-11-05 03:39:55'),
('6', '1', '2', '45', 'expired', '2025-11-05 03:41:43', '2025-11-05 03:45:30'),
('7', '1', '2', '45', 'expired', '2025-11-05 03:46:22', '2025-11-05 03:50:24'),
('8', '1', '2', '45', 'expired', '2025-11-05 03:50:32', '2025-11-05 03:51:36'),
('9', '1', '2', '45', 'expired', '2025-11-05 03:52:46', '2025-11-05 03:54:30'),
('10', '1', '2', '45', 'active', '2025-11-05 03:54:44', '2025-11-05 03:54:46');

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(191) NOT NULL,
  `role` enum('player','moderator','admin','superadmin') NOT NULL DEFAULT 'player',
  `status` enum('active','suspended','deleted') NOT NULL DEFAULT 'active',
  `avatar_url` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `country` varchar(2) DEFAULT NULL,
  `language` varchar(8) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `signup_ip` varbinary(16) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `referral_code` varchar(32) NOT NULL,
  `referred_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `referral_is_affiliate` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_ip` varbinary(16) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_uuid` (`uuid`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`),
  UNIQUE KEY `uk_users_referral_code` (`referral_code`),
  KEY `idx_users_role_status` (`role`,`status`),
  KEY `idx_users_referred_by` (`referred_by_user_id`),
  CONSTRAINT `fk_users_referred_by` FOREIGN KEY (`referred_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `uuid`, `username`, `email`, `password_hash`, `role`, `status`, `avatar_url`, `phone`, `country`, `language`, `birthdate`, `signup_ip`, `last_login_at`, `is_verified`, `referral_code`, `referred_by_user_id`, `referral_is_affiliate`, `created_at`, `updated_at`, `is_active`, `is_banned`, `last_login_ip`) VALUES
('1', '00000000-0000-0000-0000-000000000001', 'admin', 'admin@example.com', '$argon2id$v=19$m=65536,t=4,p=1$UmE2NHR1LkJqQ2Z3YnpIUQ$OfKK1IxneRfGOyT3Mqkp7JR7nCYzZ6/DflX85tLzuaE', 'moderator', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'ADMINREF', NULL, '1', '2025-11-03 16:36:32', '2025-11-11 13:08:59', '1', '0', NULL),
('2', '00000000-0000-0000-0000-000000000002', 'alice', 'alice@example.com', '$2y$10$1Y3v7kYzK2XWQ2hL0y6k9u0YqP1G2nE6z8bE6iD5x9yZ0a1b2c3d4', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'ALICEREF', NULL, '0', '2025-11-03 16:36:32', '2025-11-03 16:36:32', '1', '0', NULL),
('3', '00000000-0000-0000-0000-000000000003', 'bob', 'bob@example.com', '$2y$10$8N5l6rPsJ7cU9vQ1z0yHpeuO8YlYwqZb0fVv1cD2e3F4g5H6j7kLm', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '0', 'BOBREF', '2', '0', '2025-11-03 16:36:32', '2025-11-03 07:36:46', '1', '0', NULL),
('4', '', 'cherean12', 'chereandeveloper@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '', NULL, '0', '2025-11-05 12:43:24', '2025-11-06 09:07:02', '1', '0', NULL),
('7', '86b21c85-955f-490f-b621-7dc65f235951', 'befikirsh', 'chereandeveloper1@gmail.com', '$2y$10$0a40w1LdnDZjJt7w5Qkvt.gK/rX3kc4fVgz5L/3rrsHQQHBb1ZMWG', 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'AE3B9017', NULL, '0', '2025-11-06 02:00:25', '2025-11-06 09:14:57', '1', '0', NULL),
('9', 'a5659861-bb14-11f0-9e9f-e2ab259f8dc1', 'moderator1', 'moderator1@netsabingo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'MOD001', NULL, '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39', '1', '0', NULL),
('11', 'a56b751f-bb14-11f0-9e9f-e2ab259f8dc1', 'player1', 'player1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'PLAYER001', NULL, '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39', '1', '0', NULL),
('12', 'a56b9010-bb14-11f0-9e9f-e2ab259f8dc1', 'player2', 'player2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'PLAYER002', NULL, '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39', '1', '0', NULL),
('13', 'a56b9249-bb14-11f0-9e9f-e2ab259f8dc1', 'player3', 'player3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', 'PLAYER003', NULL, '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39', '1', '0', NULL),
('14', '0985f13d-68a1-441c-bc5a-599e41ccdabb', 'abuye', 'abuye@gmail.com', '$2y$10$rhsGmHixyD4OQVOtI1yy6O630bsO8Qd8ecPI372JkyC1IF8a7wyAe', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '0AE93FA7', NULL, '0', '2025-11-06 10:08:04', '2025-11-06 10:08:04', '1', '0', NULL),
('15', 'fd1e3e75-8096-4f71-a121-2eefca6bd515', 'newyene', 'newyene@gmail.com', '$2y$10$bN6QT7p3pXqh/zRUSi2qXOQmuY8hewY4WzH5l/3VMMwtB3wNsBMee', 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '2986140F', NULL, '0', '2025-11-06 12:08:28', '2025-11-06 12:09:32', '1', '0', NULL),
('16', '2874a65f-5f28-4123-8edd-596071988f0c', 'man', 'man@gmail.com', '$2y$10$abFY5LoAE.naKZlUT3iQgO89Nw4H5akEoCTLmahu2HAttVMFbHLeG', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1', '94F77AEA', NULL, '0', '2025-11-06 21:04:09', '2025-11-06 21:04:09', '1', '0', NULL);

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_transactions` AS select `u`.`id` AS `user_id`,`u`.`username` AS `username`,`t`.`type` AS `transaction_type`,`t`.`status` AS `transaction_status`,count(`t`.`id`) AS `transaction_count`,sum(`t`.`amount`) AS `total_amount`,min(`t`.`created_at`) AS `first_transaction`,max(`t`.`created_at`) AS `last_transaction`,`t`.`currency` AS `currency` from (`users` `u` join `transactions` `t` on(`t`.`user_id` = `u`.`id`)) where `u`.`status` = 'active' group by `u`.`id`,`u`.`username`,`t`.`type`,`t`.`status`,`t`.`currency`;

--
-- Dumping data for table `v_user_transactions`
--

INSERT INTO `v_user_transactions` (`user_id`, `username`, `transaction_type`, `transaction_status`, `transaction_count`, `total_amount`, `first_transaction`, `last_transaction`, `currency`) VALUES
('1', 'admin', 'deposit', 'completed', '6', '60.00000000', '2025-11-11 00:45:00', '2025-11-11 01:30:01', 'USD'),
('2', 'alice', 'purchase_card', 'completed', '1', '1.00000000', '2025-11-03 07:36:47', '2025-11-03 07:36:47', 'USD'),
('3', 'bob', 'purchase_card', 'completed', '1', '1.00000000', '2025-11-03 07:36:47', '2025-11-03 07:36:47', 'USD'),
('9', 'moderator1', '', 'completed', '1', '23.00000000', '2025-11-08 00:37:26', '2025-11-08 00:37:26', 'ETB'),
('9', 'moderator1', 'deposit', 'pending', '1', '102.00000000', '2025-11-11 13:31:23', '2025-11-11 13:31:23', 'ETB'),
('15', 'newyene', '', 'completed', '23', '242195.00000000', '2025-11-06 12:31:40', '2025-11-09 21:31:31', 'ETB'),
('15', 'newyene', 'deposit', 'completed', '1', '10.00000000', '2025-11-11 01:05:16', '2025-11-11 01:05:16', 'USD'),
('16', 'man', '', 'completed', '1', '20.00000000', '2025-11-06 22:40:10', '2025-11-06 22:40:10', 'ETB');

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_wallets` AS select `u`.`id` AS `user_id`,`u`.`username` AS `username`,`u`.`email` AS `email`,`w`.`currency` AS `currency`,`w`.`balance` AS `balance`,`w`.`is_locked` AS `is_locked`,`w`.`updated_at` AS `last_updated` from (`users` `u` join `wallets` `w` on(`w`.`user_id` = `u`.`id`)) where `u`.`status` = 'active';

--
-- Dumping data for table `v_user_wallets`
--

INSERT INTO `v_user_wallets` (`user_id`, `username`, `email`, `currency`, `balance`, `is_locked`, `last_updated`) VALUES
('2', 'alice', 'alice@example.com', 'etb', '1230.00000000', '0', '2025-11-05 04:10:19'),
('3', 'bob', 'bob@example.com', 'USD', '100.00000000', '0', '2025-11-03 07:36:47'),
('1', 'admin', 'admin@example.com', 'USD', '60.00000000', '0', '2025-11-11 01:30:01'),
('4', 'cherean12', 'chereandeveloper@gmail.com', 'ETB', '1716.00000000', '0', '2025-11-05 14:45:15'),
('7', 'befikirsh', 'chereandeveloper1@gmail.com', 'ETB', '0.00000000', '0', '2025-11-06 02:00:25'),
('3', 'bob', 'bob@example.com', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39'),
('11', 'player1', 'player1@example.com', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39'),
('12', 'player2', 'player2@example.com', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39'),
('13', 'player3', 'player3@example.com', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39'),
('1', 'admin', 'admin@example.com', 'ETB', '1060.00000000', '0', '2025-11-11 01:30:01'),
('14', 'abuye', 'abuye@gmail.com', 'ETB', '100.00000000', '0', '2025-11-06 11:24:14'),
('15', 'newyene', 'newyene@gmail.com', 'ETB', '28378.00000000', '0', '2025-11-11 01:05:16'),
('16', 'man', 'man@gmail.com', 'ETB', '20.00000000', '0', '2025-11-06 22:40:10'),
('9', 'moderator1', 'moderator1@netsabingo.com', 'ETB', '23.00000000', '0', '2025-11-08 00:37:26');

CREATE TABLE `wallets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `balance` decimal(24,8) NOT NULL DEFAULT 0.00000000,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wallet_user_currency` (`user_id`,`currency`),
  KEY `idx_wallet_locked` (`is_locked`),
  CONSTRAINT `fk_wallet_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `currency`, `balance`, `is_locked`, `updated_at`, `created_at`) VALUES
('1', '2', 'etb', '1230.00000000', '0', '2025-11-05 04:10:19', '2025-11-03 07:36:47'),
('2', '3', 'USD', '100.00000000', '0', '2025-11-03 07:36:47', '2025-11-03 07:36:47'),
('3', '1', 'USD', '60.00000000', '0', '2025-11-11 01:30:01', '2025-11-05 12:03:16'),
('4', '4', 'ETB', '1716.00000000', '0', '2025-11-05 14:45:15', '2025-11-05 12:43:25'),
('5', '7', 'ETB', '0.00000000', '0', '2025-11-06 02:00:25', '2025-11-06 02:00:25'),
('6', '3', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
('7', '11', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
('8', '12', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
('9', '13', 'ETB', '1000.00000000', '0', '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
('10', '1', 'ETB', '1060.00000000', '0', '2025-11-11 01:30:01', '2025-11-06 05:29:39'),
('11', '14', 'ETB', '100.00000000', '0', '2025-11-06 11:24:14', '2025-11-06 10:08:04'),
('12', '15', 'ETB', '28378.00000000', '0', '2025-11-11 01:05:16', '2025-11-06 12:08:28'),
('13', '16', 'ETB', '20.00000000', '0', '2025-11-06 22:40:10', '2025-11-06 21:04:09'),
('14', '9', 'ETB', '23.00000000', '0', '2025-11-08 00:37:26', '2025-11-08 00:37:26');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
