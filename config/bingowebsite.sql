-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 07, 2025 at 09:33 PM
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
-- Database: `bingowebsite`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `scope` enum('system','admin','game','security') NOT NULL DEFAULT 'system',
  `level` enum('info','warning','error') NOT NULL DEFAULT 'info',
  `message` varchar(255) NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log`
--

INSERT INTO `activity_log` (`id`, `actor_user_id`, `scope`, `level`, `message`, `meta_json`, `created_at`) VALUES
(1, NULL, 'system', 'info', 'System initialized successfully', NULL, '2025-11-06 03:10:18'),
(2, NULL, 'admin', 'info', 'Database tables created', NULL, '2025-11-06 03:10:18'),
(3, NULL, 'system', 'info', 'Dashboard setup completed', NULL, '2025-11-06 03:10:18'),
(4, NULL, 'system', 'info', 'System initialized successfully', NULL, '2025-11-06 03:12:55'),
(5, NULL, 'admin', 'info', 'Database tables created', NULL, '2025-11-06 03:12:55'),
(6, NULL, 'system', 'info', 'Dashboard setup completed', NULL, '2025-11-06 03:12:55'),
(7, 4, 'system', 'info', 'SuperAdmin system initialized', NULL, '2025-11-06 05:29:39'),
(8, 4, 'admin', 'info', 'Database schema updated with superadmin role', NULL, '2025-11-06 05:29:39'),
(9, 4, 'security', 'warning', 'SuperAdmin access enabled', NULL, '2025-11-06 05:29:39'),
(10, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 05:32:01'),
(11, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 05:32:53'),
(12, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 05:34:39'),
(13, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 05:35:19'),
(14, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 08:05:31'),
(15, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 08:56:11'),
(16, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 08:56:18'),
(17, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:00:12'),
(18, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:00:18'),
(19, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:01:43'),
(20, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:03:37'),
(21, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: befikirsh', NULL, '2025-11-06 09:04:15'),
(22, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean12', NULL, '2025-11-06 09:07:30'),
(23, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean12', NULL, '2025-11-06 09:09:32'),
(24, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean12', NULL, '2025-11-06 09:10:08'),
(25, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:11:19'),
(26, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean12', NULL, '2025-11-06 09:11:50'),
(27, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean12', NULL, '2025-11-06 09:13:04'),
(28, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:13:14'),
(29, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:14:00'),
(30, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:15:03'),
(31, NULL, 'security', 'warning', 'Failed SuperAdmin login attempt for username: cherean', NULL, '2025-11-06 09:15:34'),
(32, 7, 'admin', 'info', 'SuperAdmin login successful via dedicated page', NULL, '2025-11-06 09:15:50'),
(33, 7, 'admin', 'info', 'SuperAdmin login successful via dedicated page', NULL, '2025-11-06 22:37:11'),
(34, 7, 'admin', 'info', 'SuperAdmin login successful via dedicated page', NULL, '2025-11-07 11:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_log`
--

CREATE TABLE `admin_activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cards`
--

CREATE TABLE `cards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_id` int(11) NOT NULL DEFAULT 1,
  `confirmed_card_id` int(11) DEFAULT NULL,
  `round_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `select_card_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serial` varchar(64) NOT NULL,
  `selected_number` int(10) UNSIGNED DEFAULT NULL,
  `card_hash` char(64) NOT NULL,
  `grid_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`grid_json`)),
  `is_winner` tinyint(1) NOT NULL DEFAULT 0,
  `won_number` int(10) UNSIGNED DEFAULT NULL,
  `is_lost` tinyint(1) NOT NULL DEFAULT 0,
  `won_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cards`
--

INSERT INTO `cards` (`id`, `game_id`, `confirmed_card_id`, `round_id`, `user_id`, `select_card_id`, `serial`, `selected_number`, `card_hash`, `grid_json`, `is_winner`, `won_number`, `is_lost`, `won_at`, `created_at`) VALUES
(52, 1, NULL, 41, 2, NULL, 'TEST-1733639900', NULL, 'abc123...', '{\"B\":[1,2,3,4,5],\"I\":[16,17,18,19,20],\"N\":[31,32,\"FREE\",34,35],\"G\":[46,47,48,49,50],\"O\":[61,62,63,64,65]}', 0, NULL, 0, NULL, '2025-11-07 07:45:23'),
(54, 1, 7, 42, 2, NULL, 'CARD-690e11e389ebe-1762529763', 34, 'c45700abef7ab7793b751b81a2514b3136c3b359a1ed97a23dfc9cb02e139d19', '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', 0, NULL, 0, NULL, '2025-11-07 07:46:43'),
(60, 1, NULL, 42, 2, NULL, 'CARD-690e11e389ec4-1762529763', NULL, '457797e934a279ccd146a0fc0e0aa9778596a4f3e8864641bd257d7fc55d902e', '{\"B\":[1,8,11,13,15],\"I\":[18,25,27,29,30],\"N\":[33,36,\"FREE\",42,43],\"G\":[47,51,55,58,60],\"O\":[62,67,69,73,75]}', 0, NULL, 0, NULL, '2025-11-07 07:48:43'),
(86, 1, NULL, 41, 1, NULL, 'CARD-690e49e3b52d2-1762544099', 23, 'b2563e9bd5e090df3160418463cd760761a5a6be56e44985b7fd433af920c0c0', '{\"B\":[1,4,9,11,15],\"I\":[18,20,25,27,29],\"N\":[38,39,\"FREE\",40,42],\"G\":[46,48,49,56,59],\"O\":[63,64,67,68,74]}', 0, NULL, 0, NULL, '2025-11-07 11:34:59'),
(87, 1, NULL, 41, 1, NULL, 'CARD-690e49f73a2a5-1762544119', 25, '25329d6def42dde122ebd9ed1383ac142deabb0c7ff3fdad5a79c11d47ad3d03', '{\"B\":[1,3,4,7,8],\"I\":[18,21,24,26,27],\"N\":[31,32,\"FREE\",36,40],\"G\":[46,48,52,54,59],\"O\":[61,62,71,74,75]}', 0, NULL, 0, NULL, '2025-11-07 11:35:19'),
(88, 1, NULL, 41, 1, NULL, 'CARD-690e4e1edf5da-1762545182', 5, '08af048e62ca9abf55db64218557df66e7ec74ec23075b6edee6ce07b96cb93f', '{\"B\":[3,4,10,12,15],\"I\":[19,23,24,25,29],\"N\":[31,38,\"FREE\",41,43],\"G\":[47,51,55,58,59],\"O\":[63,64,66,69,74]}', 0, NULL, 0, NULL, '2025-11-07 11:53:02');

-- --------------------------------------------------------

--
-- Table structure for table `card_confirmations`
--

CREATE TABLE `card_confirmations` (
  `id` int(11) NOT NULL,
  `confirmed_card_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `confirmation_type` enum('initial','update','cancellation') NOT NULL DEFAULT 'initial',
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `card_data_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`card_data_before`)),
  `card_data_after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`card_data_after`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `card_history`
--

CREATE TABLE `card_history` (
  `id` int(11) NOT NULL,
  `confirmed_card_id` int(11) DEFAULT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_number` int(11) NOT NULL,
  `card_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`card_data`)),
  `selected_number` int(11) DEFAULT NULL,
  `is_selected` tinyint(1) NOT NULL DEFAULT 0,
  `selection_time` timestamp NULL DEFAULT NULL,
  `confirmation_time` timestamp NULL DEFAULT NULL,
  `status` enum('pending','confirmed','used','expired') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `card_history`
--

INSERT INTO `card_history` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `card_number`, `card_data`, `selected_number`, `is_selected`, `selection_time`, `confirmation_time`, `status`, `created_at`) VALUES
(1, NULL, 1, 2, 34, '{\"B\":[1,6,11,13,14],\"I\":[16,22,24,28,29],\"N\":[32,38,\"FREE\",41,44],\"G\":[46,50,54,56,58],\"O\":[65,66,68,71,72]}', 34, 1, '2025-11-05 16:42:56', NULL, 'confirmed', '2025-11-05 07:42:56'),
(2, NULL, 1, 2, 34, '{\"B\":[2,8,9,14,15],\"I\":[16,19,23,26,28],\"N\":[32,33,\"FREE\",41,43],\"G\":[51,52,58,59,60],\"O\":[63,64,65,67,71]}', 34, 1, '2025-11-05 16:45:33', NULL, 'confirmed', '2025-11-05 07:45:33'),
(3, NULL, 1, 2, 34, '{\"B\":[0,1,3,12,15],\"I\":[20,22,23,29,30],\"N\":[32,35,\"FREE\",43,45],\"G\":[46,48,52,54,55],\"O\":[63,65,66,69,75]}', 34, 1, '2025-11-05 16:47:18', NULL, 'confirmed', '2025-11-05 07:47:18'),
(4, NULL, 1, 2, 34, '{\"B\":[2,6,8,11,13],\"I\":[16,18,24,28,29],\"N\":[35,36,\"FREE\",42,45],\"G\":[46,47,51,55,60],\"O\":[61,66,68,70,73]}', 34, 1, '2025-11-05 16:48:50', NULL, 'confirmed', '2025-11-05 07:48:50'),
(5, NULL, 1, 2, 34, '{\"B\":[6,8,10,11,14],\"I\":[16,17,25,26,29],\"N\":[33,37,\"FREE\",43,44],\"G\":[46,47,48,50,52],\"O\":[62,69,71,73,75]}', 34, 1, '2025-11-05 16:51:36', NULL, 'confirmed', '2025-11-05 07:51:36'),
(6, NULL, 1, 2, 34, '{\"B\":[0,5,6,7,10],\"I\":[18,19,24,26,27],\"N\":[31,37,\"FREE\",39,45],\"G\":[46,49,50,52,55],\"O\":[62,69,70,73,74]}', 34, 1, '2025-11-05 16:52:17', NULL, 'confirmed', '2025-11-05 07:52:17'),
(7, NULL, 1, 2, 33, '{\"B\":[0,4,8,11,13],\"I\":[18,20,21,24,27],\"N\":[38,40,\"FREE\",41,45],\"G\":[48,51,52,55,57],\"O\":[62,68,72,73,74]}', 33, 1, '2025-11-05 17:03:02', NULL, 'confirmed', '2025-11-05 08:03:02'),
(8, NULL, 1, 2, 6, '{\"B\":[11,8,10,7,6],\"I\":[21,20,17,23,22],\"N\":[38,44,\"FREE\",31,32],\"G\":[46,47,49,59,54],\"O\":[72,70,67,63,61]}', 6, 1, '2025-11-05 17:19:47', NULL, 'confirmed', '2025-11-05 08:19:47'),
(9, NULL, 1, 2, 34, '{\"B\":[12,6,1,2,10],\"I\":[27,18,22,29,24],\"N\":[38,35,\"FREE\",42,34],\"G\":[60,48,50,56,49],\"O\":[61,69,62,71,65]}', 34, 1, '2025-11-05 17:23:19', NULL, 'confirmed', '2025-11-05 08:23:19'),
(10, NULL, 1, 2, 36, '{\"B\":[15,3,5,12,2],\"I\":[24,18,26,20,21],\"N\":[43,40,\"FREE\",38,37],\"G\":[55,48,49,56,53],\"O\":[63,62,64,68,61]}', 36, 1, '2025-11-05 17:38:20', NULL, 'confirmed', '2025-11-05 08:38:20'),
(11, NULL, 1, 2, 36, '{\"B\":[5,4,8,7,13],\"I\":[16,17,21,20,26],\"N\":[32,44,\"FREE\",39,35],\"G\":[53,51,50,55,48],\"O\":[75,64,61,69,63]}', 36, 1, '2025-11-05 18:30:50', NULL, 'confirmed', '2025-11-05 09:30:50'),
(12, NULL, 1, 2, 34, '{\"B\":[7,10,9,6,2],\"I\":[28,18,29,22,24],\"N\":[45,37,\"FREE\",35,34],\"G\":[56,57,51,46,52],\"O\":[72,75,73,69,61]}', 34, 1, '2025-11-05 18:33:41', NULL, 'confirmed', '2025-11-05 09:33:41'),
(13, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 18:58:22', NULL, 'confirmed', '2025-11-05 09:58:22'),
(14, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:05:53', NULL, 'confirmed', '2025-11-05 11:05:53'),
(15, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:08:15', NULL, 'confirmed', '2025-11-05 11:08:15'),
(16, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:14:37', NULL, 'confirmed', '2025-11-05 11:14:37'),
(17, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:17:17', NULL, 'confirmed', '2025-11-05 11:17:17'),
(18, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:19:06', NULL, 'confirmed', '2025-11-05 11:19:06'),
(19, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:24:18', NULL, 'confirmed', '2025-11-05 11:24:18'),
(20, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:26:38', NULL, 'confirmed', '2025-11-05 11:26:38'),
(21, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:29:31', NULL, 'confirmed', '2025-11-05 11:29:31'),
(22, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:34:19', NULL, 'confirmed', '2025-11-05 11:34:19'),
(23, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:36:26', NULL, 'confirmed', '2025-11-05 11:36:26'),
(24, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:37:48', NULL, 'confirmed', '2025-11-05 11:37:48'),
(25, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:46:09', NULL, 'confirmed', '2025-11-05 11:46:09'),
(26, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:47:29', NULL, 'confirmed', '2025-11-05 11:47:29'),
(27, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:52:34', NULL, 'confirmed', '2025-11-05 11:52:34'),
(28, NULL, 1, 2, 34, '{\"B\":[7,10,14,5,12],\"I\":[25,17,29,20,23],\"N\":[41,37,\"FREE\",43,38],\"G\":[53,47,49,46,52],\"O\":[72,61,66,65,71]}', 34, 1, '2025-11-05 20:54:14', NULL, 'confirmed', '2025-11-05 11:54:14'),
(29, NULL, 1, 2, 34, '{\"B\":[15,4,7,5,12],\"I\":[29,30,21,24,27],\"N\":[32,37,\"FREE\",39,43],\"G\":[53,56,46,57,54],\"O\":[71,64,67,74,70]}', 34, 1, '2025-11-05 20:57:33', NULL, 'confirmed', '2025-11-05 11:57:33'),
(30, NULL, 1, 2, 35, '{\"B\":[14,5,4,3,12],\"I\":[17,23,19,16,21],\"N\":[45,43,\"FREE\",42,39],\"G\":[60,46,48,58,59],\"O\":[75,70,63,68,62]}', 35, 1, '2025-11-05 20:59:45', NULL, 'confirmed', '2025-11-05 11:59:45'),
(31, NULL, 1, 2, 35, '{\"B\":[8,1,12,6,9],\"I\":[25,23,22,29,24],\"N\":[43,44,\"FREE\",45,33],\"G\":[54,59,48,49,46],\"O\":[61,66,70,68,62]}', 35, 1, '2025-11-05 21:04:56', NULL, 'confirmed', '2025-11-05 12:04:56'),
(32, NULL, 1, 2, 34, '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', 34, 1, '2025-11-05 21:07:55', NULL, 'confirmed', '2025-11-05 12:07:55'),
(33, NULL, 1, 2, 34, '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', 34, 1, '2025-11-05 21:11:51', NULL, 'confirmed', '2025-11-05 12:11:51'),
(34, NULL, 1, 2, 34, '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', 34, 1, '2025-11-05 21:47:32', NULL, 'confirmed', '2025-11-05 12:47:32'),
(35, NULL, 1, 4, 20, '{\"B\":[5,6,4,10,14],\"I\":[24,16,19,17,22],\"N\":[42,34,\"FREE\",43,35],\"G\":[53,51,56,50,58],\"O\":[70,75,66,73,68]}', 20, 1, '2025-11-06 06:38:28', NULL, 'confirmed', '2025-11-05 21:38:28'),
(36, NULL, 1, 4, 20, '{\"B\":[5,6,4,10,14],\"I\":[24,16,19,17,22],\"N\":[42,34,\"FREE\",43,35],\"G\":[53,51,56,50,58],\"O\":[70,75,66,73,68]}', 20, 1, '2025-11-06 06:51:04', NULL, 'confirmed', '2025-11-05 21:51:04'),
(37, NULL, 1, 4, 3, '{\"B\":[11,8,5,7,10],\"I\":[23,25,18,20,16],\"N\":[45,31,\"FREE\",32,43],\"G\":[51,59,57,55,53],\"O\":[72,74,73,75,68]}', 3, 1, '2025-11-06 07:03:39', NULL, 'confirmed', '2025-11-05 22:03:39'),
(38, NULL, 1, 4, 3, '{\"B\":[11,8,5,7,10],\"I\":[23,25,18,20,16],\"N\":[45,31,\"FREE\",32,43],\"G\":[51,59,57,55,53],\"O\":[72,74,73,75,68]}', 3, 1, '2025-11-06 07:05:07', NULL, 'confirmed', '2025-11-05 22:05:07'),
(39, NULL, 1, 4, 3, '{\"B\":[11,8,5,7,10],\"I\":[23,25,18,20,16],\"N\":[45,31,\"FREE\",32,43],\"G\":[51,59,57,55,53],\"O\":[72,74,73,75,68]}', 3, 1, '2025-11-06 07:17:07', NULL, 'confirmed', '2025-11-05 22:17:07'),
(40, NULL, 1, 4, 3, '{\"B\":[11,8,5,7,10],\"I\":[23,25,18,20,16],\"N\":[45,31,\"FREE\",32,43],\"G\":[51,59,57,55,53],\"O\":[72,74,73,75,68]}', 3, 1, '2025-11-06 07:17:08', NULL, 'confirmed', '2025-11-05 22:17:08'),
(41, NULL, 1, 4, 19, '{\"B\":[9,10,2,3,7],\"I\":[20,25,27,24,26],\"N\":[37,38,\"FREE\",44,35],\"G\":[52,60,46,54,59],\"O\":[69,62,73,74,71]}', 19, 1, '2025-11-06 07:22:00', NULL, 'confirmed', '2025-11-05 22:22:00'),
(42, NULL, 1, 4, 19, '{\"B\":[11,10,8,1,9],\"I\":[25,20,29,30,28],\"N\":[37,34,\"FREE\",42,35],\"G\":[53,57,49,59,52],\"O\":[71,73,62,64,68]}', 19, 1, '2025-11-06 07:23:44', NULL, 'confirmed', '2025-11-05 22:23:44'),
(43, NULL, 1, 4, 34, '{\"B\":[15,13,4,2,10],\"I\":[23,29,26,18,19],\"N\":[35,33,\"FREE\",45,43],\"G\":[54,58,53,46,52],\"O\":[71,67,66,75,64]}', 34, 1, '2025-11-06 07:29:38', NULL, 'confirmed', '2025-11-05 22:29:38'),
(44, NULL, 1, 4, 36, '{\"B\":[9,13,8,12,1],\"I\":[26,19,18,24,17],\"N\":[31,39,\"FREE\",44,35],\"G\":[47,55,59,57,58],\"O\":[66,63,70,73,64]}', 36, 1, '2025-11-06 07:34:49', NULL, 'confirmed', '2025-11-05 22:34:49'),
(45, NULL, 1, 4, 36, '{\"B\":[9,13,8,12,1],\"I\":[26,19,18,24,17],\"N\":[31,39,\"FREE\",44,35],\"G\":[47,55,59,57,58],\"O\":[66,63,70,73,64]}', 36, 1, '2025-11-06 07:41:06', NULL, 'confirmed', '2025-11-05 22:41:06'),
(46, NULL, 1, 4, 36, '{\"B\":[9,13,8,12,1],\"I\":[26,19,18,24,17],\"N\":[31,39,\"FREE\",44,35],\"G\":[47,55,59,57,58],\"O\":[66,63,70,73,64]}', 36, 1, '2025-11-06 07:42:42', NULL, 'confirmed', '2025-11-05 22:42:42'),
(47, NULL, 1, 4, 20, '{\"B\":[13,1,11,12,10],\"I\":[28,22,18,29,17],\"N\":[40,31,\"FREE\",42,43],\"G\":[56,60,49,50,55],\"O\":[66,65,63,71,68]}', 20, 1, '2025-11-06 07:45:39', NULL, 'confirmed', '2025-11-05 22:45:39'),
(48, NULL, 1, 4, 20, '{\"B\":[13,1,11,12,10],\"I\":[28,22,18,29,17],\"N\":[40,31,\"FREE\",42,43],\"G\":[56,60,49,50,55],\"O\":[66,65,63,71,68]}', 20, 1, '2025-11-06 07:51:18', NULL, 'confirmed', '2025-11-05 22:51:18'),
(49, NULL, 1, 4, 18, '{\"B\":[7,10,5,3,15],\"I\":[22,17,21,30,24],\"N\":[45,44,\"FREE\",31,41],\"G\":[54,50,53,52,57],\"O\":[64,62,65,75,72]}', 18, 1, '2025-11-06 07:52:22', NULL, 'confirmed', '2025-11-05 22:52:22'),
(50, NULL, 1, 4, 18, '{\"B\":[7,10,5,3,15],\"I\":[22,17,21,30,24],\"N\":[45,44,\"FREE\",31,41],\"G\":[54,50,53,52,57],\"O\":[64,62,65,75,72]}', 18, 1, '2025-11-06 07:55:01', NULL, 'confirmed', '2025-11-05 22:55:01'),
(51, NULL, 1, 4, 18, '{\"B\":[7,10,5,3,15],\"I\":[22,17,21,30,24],\"N\":[45,44,\"FREE\",31,41],\"G\":[54,50,53,52,57],\"O\":[64,62,65,75,72]}', 18, 1, '2025-11-06 07:57:11', NULL, 'confirmed', '2025-11-05 22:57:11'),
(52, NULL, 1, 14, 24, '{\"B\":[13,15,4,5,3],\"I\":[17,20,22,26,16],\"N\":[40,45,\"FREE\",44,33],\"G\":[59,51,57,54,46],\"O\":[65,72,69,61,70]}', 24, 1, '2025-11-07 14:16:46', NULL, 'confirmed', '2025-11-07 05:16:46'),
(53, NULL, 1, 14, 24, '{\"B\":[13,15,4,5,3],\"I\":[17,20,22,26,16],\"N\":[40,45,\"FREE\",44,33],\"G\":[59,51,57,54,46],\"O\":[65,72,69,61,70]}', 24, 1, '2025-11-07 14:35:27', NULL, 'confirmed', '2025-11-07 05:35:27'),
(54, NULL, 2, 15, 36, '{\"B\":[8,2,13,5,6],\"I\":[16,21,23,29,25],\"N\":[42,32,\"FREE\",35,41],\"G\":[55,49,46,52,60],\"O\":[65,71,63,61,68]}', 36, 1, '2025-11-07 23:53:43', NULL, 'confirmed', '2025-11-07 14:53:43'),
(55, NULL, 2, 15, 5, '{\"B\":[10,12,15,6,13],\"I\":[19,23,24,16,22],\"N\":[40,31,\"FREE\",32,35],\"G\":[48,50,54,49,53],\"O\":[71,67,74,61,62]}', 5, 1, '2025-11-08 05:28:40', NULL, 'confirmed', '2025-11-07 20:28:40');

-- --------------------------------------------------------

--
-- Table structure for table `confirmed_cards`
--

CREATE TABLE `confirmed_cards` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `selected_number` int(11) NOT NULL,
  `card_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`card_data`)),
  `grid_json` text NOT NULL,
  `card_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `possible_win` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','confirmed','active','completed','cancelled') NOT NULL DEFAULT 'pending',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `confirmed_cards`
--

INSERT INTO `confirmed_cards` (`id`, `game_id`, `user_id`, `selected_number`, `card_data`, `grid_json`, `card_price`, `possible_win`, `status`, `confirmed_at`, `created_at`, `updated_at`) VALUES
(7, 1, 2, 34, '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', '{\"B\":[13,14,10,11,7],\"I\":[22,24,20,23,26],\"N\":[40,39,\"FREE\",32,31],\"G\":[59,57,60,48,56],\"O\":[71,70,75,61,63]}', 80.00, 88.00, 'confirmed', '2025-11-05 12:07:55', '2025-11-05 08:38:20', '2025-11-05 12:07:55'),
(8, 1, 4, 18, '{\"B\":[7,10,5,3,15],\"I\":[22,17,21,30,24],\"N\":[45,44,\"FREE\",31,41],\"G\":[54,50,53,52,57],\"O\":[64,62,65,75,72]}', '{\"B\":[7,10,5,3,15],\"I\":[22,17,21,30,24],\"N\":[45,44,\"FREE\",31,41],\"G\":[54,50,53,52,57],\"O\":[64,62,65,75,72]}', 10.00, 8.00, 'confirmed', '2025-11-05 22:52:22', '2025-11-05 21:33:34', '2025-11-05 22:52:22'),
(9, 1, 14, 24, '{\"B\":[13,15,4,5,3],\"I\":[17,20,22,26,16],\"N\":[40,45,\"FREE\",44,33],\"G\":[59,51,57,54,46],\"O\":[65,72,69,61,70]}', '{\"B\":[13,15,4,5,3],\"I\":[17,20,22,26,16],\"N\":[40,45,\"FREE\",44,33],\"G\":[59,51,57,54,46],\"O\":[65,72,69,61,70]}', 10.00, 8.00, 'confirmed', '2025-11-07 05:11:05', '2025-11-07 05:11:05', '2025-11-07 05:11:05'),
(10, 2, 15, 5, '{\"B\":[10,12,15,6,13],\"I\":[19,23,24,16,22],\"N\":[40,31,\"FREE\",32,35],\"G\":[48,50,54,49,53],\"O\":[71,67,74,61,62]}', '{\"B\":[10,12,15,6,13],\"I\":[19,23,24,16,22],\"N\":[40,31,\"FREE\",32,35],\"G\":[48,50,54,49,53],\"O\":[71,67,74,61,62]}', 20.00, 16.00, 'confirmed', '2025-11-07 20:28:39', '2025-11-07 14:53:42', '2025-11-07 20:28:39');

-- --------------------------------------------------------

--
-- Table structure for table `fee_definitions`
--

CREATE TABLE `fee_definitions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `scope` enum('platform','game','round') NOT NULL DEFAULT 'platform',
  `calculation` enum('fixed','percent') NOT NULL DEFAULT 'percent',
  `value` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_definitions`
--

INSERT INTO `fee_definitions` (`id`, `name`, `description`, `scope`, `calculation`, `value`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'round_host_fee', 'Round hosting fee', 'round', 'fixed', 0.100000, 1, '2025-11-03 07:36:46', '2025-11-06 05:30:08'),
(3, 'computer science', 'by platform', 'game', 'percent', 0.250000, 1, '2025-11-05 16:02:12', '2025-11-06 05:30:08');

-- --------------------------------------------------------

--
-- Table structure for table `fee_ledger`
--

CREATE TABLE `fee_ledger` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fee_id` bigint(20) UNSIGNED NOT NULL,
  `round_id` bigint(20) UNSIGNED DEFAULT NULL,
  `transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(24,8) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `game_type` enum('bingo') NOT NULL DEFAULT 'bingo',
  `status` enum('playing','none','waiting') NOT NULL DEFAULT 'none',
  `ticket_price` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `jackpot_amount` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `timer_seconds` int(10) UNSIGNED NOT NULL DEFAULT 45,
  `players_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `max_players` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `first_player_joined` datetime DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `winner_id` int(11) DEFAULT NULL,
  `total_numbers_called` int(11) NOT NULL DEFAULT 0,
  `possible_win` decimal(10,2) DEFAULT 8.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`id`, `name`, `game_type`, `status`, `ticket_price`, `jackpot_amount`, `timer_seconds`, `players_count`, `max_players`, `created_by_user_id`, `created_at`, `updated_at`, `first_player_joined`, `completed_at`, `winner_id`, `total_numbers_called`, `possible_win`) VALUES
(1, 'Daily Bingo', 'bingo', 'playing', 10.000000, 50.000000, 50, 0, 100, 1, '2025-11-03 07:36:47', '2025-11-07 10:12:20', '2025-11-05 04:11:49', '2025-11-07 14:52:15', 15, 0, 8.00),
(2, 'bingo Game #1762429437', 'bingo', 'playing', 20.000000, 100.000000, 50, 0, 1000, 7, '2025-11-06 03:43:57', '2025-11-07 12:21:10', '2025-11-06 11:37:23', NULL, NULL, 0, 17.00),
(3, 'bingo Game #1762531648', 'bingo', 'playing', 50.000000, 150.000000, 50, 0, 1000, 15, '2025-11-07 08:07:28', '2025-11-07 10:27:28', NULL, NULL, NULL, 0, 8.00),
(4, 'bingo Game #1762531677', 'bingo', 'playing', 100.000000, 100.000000, 50, 0, 100, 15, '2025-11-07 08:07:57', '2025-11-07 10:27:18', NULL, NULL, NULL, 0, 8.00);

-- --------------------------------------------------------

--
-- Table structure for table `game_history`
--

CREATE TABLE `game_history` (
  `id` int(11) NOT NULL,
  `confirmed_card_id` int(11) DEFAULT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_id` int(11) DEFAULT NULL,
  `card_number` int(11) DEFAULT NULL,
  `stake_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prize_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `numbers_called` text DEFAULT NULL,
  `bingo_achieved` tinyint(1) NOT NULL DEFAULT 0,
  `winning_pattern` varchar(50) DEFAULT NULL,
  `game_status` enum('playing','won','lost','abandoned') NOT NULL DEFAULT 'playing',
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `game_history`
--

INSERT INTO `game_history` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `card_id`, `card_number`, `stake_amount`, `prize_amount`, `numbers_called`, `bingo_achieved`, `winning_pattern`, `game_status`, `started_at`, `completed_at`, `created_at`) VALUES
(1, NULL, 1, 1, NULL, 34, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 06:29:58', '2025-11-05 06:59:58', '2025-11-05 07:29:58'),
(2, NULL, 1, 1, NULL, 12, 80.00, 0.00, NULL, 0, NULL, 'lost', '2025-11-05 05:29:58', '2025-11-05 05:59:58', '2025-11-05 07:29:58'),
(3, NULL, 2, 1, NULL, 45, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 04:29:58', '2025-11-05 04:29:58', '2025-11-05 07:29:58'),
(4, NULL, 1, 1, NULL, 34, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 06:30:04', '2025-11-05 07:00:04', '2025-11-05 07:30:04'),
(5, NULL, 1, 1, NULL, 12, 80.00, 0.00, NULL, 0, NULL, 'lost', '2025-11-05 05:30:04', '2025-11-05 06:00:04', '2025-11-05 07:30:04'),
(6, NULL, 2, 1, NULL, 45, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 04:30:04', '2025-11-05 04:30:04', '2025-11-05 07:30:04'),
(7, NULL, 1, 1, NULL, 34, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 06:30:45', '2025-11-05 07:00:45', '2025-11-05 07:30:45'),
(8, NULL, 1, 1, NULL, 12, 80.00, 0.00, NULL, 0, NULL, 'lost', '2025-11-05 05:30:45', '2025-11-05 06:00:45', '2025-11-05 07:30:45'),
(9, NULL, 2, 1, NULL, 45, 80.00, 88.00, NULL, 0, NULL, 'won', '2025-11-05 04:30:45', '2025-11-05 04:30:45', '2025-11-05 07:30:45'),
(10, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:42:56', '2025-11-05 12:10:19', '2025-11-05 07:42:56'),
(11, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:45:33', '2025-11-05 12:10:19', '2025-11-05 07:45:33'),
(12, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:47:18', '2025-11-05 12:10:19', '2025-11-05 07:47:19'),
(13, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:48:50', '2025-11-05 12:10:19', '2025-11-05 07:48:50'),
(14, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:51:36', '2025-11-05 12:10:19', '2025-11-05 07:51:36'),
(15, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 16:52:17', '2025-11-05 12:10:19', '2025-11-05 07:52:17'),
(16, NULL, 1, 2, NULL, 33, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 17:03:02', '2025-11-05 12:10:19', '2025-11-05 08:03:02'),
(17, NULL, 1, 2, NULL, 6, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 17:19:47', '2025-11-05 12:10:19', '2025-11-05 08:19:47'),
(18, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 17:23:19', '2025-11-05 12:10:19', '2025-11-05 08:23:19'),
(19, NULL, 1, 2, NULL, 36, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 17:38:20', '2025-11-05 12:10:19', '2025-11-05 08:38:20'),
(20, NULL, 1, 2, NULL, 36, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 18:30:50', '2025-11-05 12:10:19', '2025-11-05 09:30:51'),
(21, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 18:33:41', '2025-11-05 12:10:19', '2025-11-05 09:33:41'),
(22, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 18:58:22', '2025-11-05 12:10:19', '2025-11-05 09:58:22'),
(23, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:05:53', '2025-11-05 12:10:19', '2025-11-05 11:05:53'),
(24, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:08:15', '2025-11-05 12:10:19', '2025-11-05 11:08:15'),
(25, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:14:37', '2025-11-05 12:10:19', '2025-11-05 11:14:37'),
(26, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:17:17', '2025-11-05 12:10:19', '2025-11-05 11:17:17'),
(27, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:19:06', '2025-11-05 12:10:19', '2025-11-05 11:19:06'),
(28, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:24:18', '2025-11-05 12:10:19', '2025-11-05 11:24:18'),
(29, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:26:38', '2025-11-05 12:10:19', '2025-11-05 11:26:38'),
(30, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:29:31', '2025-11-05 12:10:19', '2025-11-05 11:29:31'),
(31, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:34:19', '2025-11-05 12:10:19', '2025-11-05 11:34:19'),
(32, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:36:26', '2025-11-05 12:10:19', '2025-11-05 11:36:26'),
(33, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:37:48', '2025-11-05 12:10:19', '2025-11-05 11:37:48'),
(34, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:46:09', '2025-11-05 12:10:19', '2025-11-05 11:46:09'),
(35, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:47:29', '2025-11-05 12:10:19', '2025-11-05 11:47:29'),
(36, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:52:34', '2025-11-05 12:10:19', '2025-11-05 11:52:35'),
(37, NULL, 1, 2, NULL, 34, 10.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:54:14', '2025-11-05 12:10:19', '2025-11-05 11:54:14'),
(38, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:57:33', '2025-11-05 12:10:19', '2025-11-05 11:57:33'),
(39, NULL, 1, 2, NULL, 35, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 20:59:45', '2025-11-05 12:10:19', '2025-11-05 11:59:45'),
(40, NULL, 1, 2, NULL, 35, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 21:04:56', '2025-11-05 12:10:19', '2025-11-05 12:04:56'),
(41, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 1, NULL, 'won', '2025-11-05 21:07:55', '2025-11-05 12:10:19', '2025-11-05 12:07:55'),
(42, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 0, NULL, 'playing', '2025-11-05 21:11:51', '2025-11-05 21:11:52', '2025-11-05 12:11:52'),
(43, NULL, 1, 2, NULL, 34, 80.00, 88.00, '[12,23]', 0, NULL, 'playing', '2025-11-05 21:47:32', '2025-11-05 21:47:32', '2025-11-05 12:47:32'),
(44, NULL, 1, 4, NULL, 20, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 06:38:28', '2025-11-05 22:45:15', '2025-11-05 21:38:28'),
(45, NULL, 1, 4, NULL, 20, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 06:51:04', '2025-11-05 22:45:15', '2025-11-05 21:51:04'),
(46, NULL, 1, 4, NULL, 3, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:03:39', '2025-11-05 22:45:15', '2025-11-05 22:03:39'),
(47, NULL, 1, 4, NULL, 3, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:05:07', '2025-11-05 22:45:15', '2025-11-05 22:05:07'),
(48, NULL, 1, 4, NULL, 3, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:17:07', '2025-11-05 22:45:15', '2025-11-05 22:17:07'),
(49, NULL, 1, 4, NULL, 3, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:17:08', '2025-11-05 22:45:15', '2025-11-05 22:17:08'),
(50, NULL, 1, 4, NULL, 19, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:22:00', '2025-11-05 22:45:15', '2025-11-05 22:22:00'),
(51, NULL, 1, 4, NULL, 19, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:23:44', '2025-11-05 22:45:15', '2025-11-05 22:23:44'),
(52, NULL, 1, 4, NULL, 34, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:29:38', '2025-11-05 22:45:15', '2025-11-05 22:29:38'),
(53, NULL, 1, 4, NULL, 36, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:34:49', '2025-11-05 22:45:15', '2025-11-05 22:34:49'),
(54, NULL, 1, 4, NULL, 36, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:41:06', '2025-11-05 22:45:15', '2025-11-05 22:41:06'),
(55, NULL, 1, 4, NULL, 36, 10.00, 8.00, '[]', 1, NULL, 'won', '2025-11-06 07:42:42', '2025-11-05 22:45:15', '2025-11-05 22:42:42'),
(56, NULL, 1, 4, NULL, 20, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-06 07:45:39', '2025-11-06 07:45:39', '2025-11-05 22:45:39'),
(57, NULL, 1, 4, NULL, 20, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-06 07:51:18', '2025-11-06 07:51:18', '2025-11-05 22:51:18'),
(59, NULL, 1, 4, NULL, 18, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-06 07:55:01', '2025-11-06 07:55:01', '2025-11-05 22:55:01'),
(60, NULL, 1, 4, NULL, 18, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-06 07:57:11', '2025-11-06 07:57:11', '2025-11-05 22:57:11'),
(61, NULL, 1, 14, NULL, 24, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-07 14:16:46', '2025-11-07 14:16:46', '2025-11-07 05:16:46'),
(62, NULL, 1, 14, NULL, 24, 10.00, 8.00, '[]', 0, NULL, 'playing', '2025-11-07 14:35:26', '2025-11-07 14:35:27', '2025-11-07 05:35:27'),
(63, NULL, 2, 15, NULL, 36, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-07 23:53:43', '2025-11-07 23:53:43', '2025-11-07 14:53:43'),
(64, NULL, 2, 15, NULL, 5, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-08 05:28:39', '2025-11-08 05:28:41', '2025-11-07 20:28:41');

-- --------------------------------------------------------

--
-- Table structure for table `game_players`
--

CREATE TABLE `game_players` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `round_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `joined_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `game_rounds`
--

CREATE TABLE `game_rounds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_id` bigint(20) UNSIGNED NOT NULL,
  `called_number` int(11) NOT NULL DEFAULT 0,
  `column_letter` varchar(1) NOT NULL DEFAULT 'B',
  `round_number` int(10) UNSIGNED NOT NULL,
  `scheduled_start_at` datetime NOT NULL,
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `winning_pattern` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `game_rounds`
--

INSERT INTO `game_rounds` (`id`, `game_id`, `called_number`, `column_letter`, `round_number`, `scheduled_start_at`, `started_at`, `ended_at`, `status`, `winning_pattern`, `created_at`) VALUES
(41, 1, 6, 'B', 1, '2025-11-07 14:32:37', '2025-11-07 13:32:37', NULL, 'in_progress', 'line', '2025-11-07 12:32:37'),
(42, 1, 15, 'B', 2, '2025-11-07 15:32:36', '2025-11-07 14:32:36', NULL, 'in_progress', 'full_house', '2025-11-07 12:32:37'),
(43, 1, 75, 'O', 3, '2025-11-07 11:32:37', '2025-11-07 11:32:37', '2025-11-07 12:02:37', 'completed', 'diagonal', '2025-11-07 10:32:37'),
(54, 3, 0, 'B', 1, '0000-00-00 00:00:00', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(55, 3, 0, 'B', 2, '0000-00-00 00:00:00', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(56, 3, 0, 'B', 3, '2025-11-07 21:27:42', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(57, 3, 0, 'B', 4, '2025-11-07 21:28:51', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(58, 3, 0, 'B', 5, '2025-11-07 21:31:55', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(59, 4, 0, 'B', 1, '0000-00-00 00:00:00', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(60, 4, 0, 'B', 2, '0000-00-00 00:00:00', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(61, 4, 0, 'B', 3, '2025-11-07 21:27:42', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:09'),
(62, 4, 0, 'B', 4, '2025-11-07 21:28:51', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:10'),
(63, 4, 0, 'B', 5, '2025-11-07 21:31:55', NULL, NULL, 'scheduled', NULL, '2025-11-07 08:24:10'),
(64, 1, 0, 'B', 0, '2025-11-07 21:27:13', NULL, NULL, 'scheduled', NULL, '2025-11-07 12:27:12'),
(65, 2, 0, 'B', 0, '2025-11-07 21:31:55', NULL, NULL, 'scheduled', NULL, '2025-11-07 12:28:16');

-- --------------------------------------------------------

--
-- Table structure for table `game_settings`
--

CREATE TABLE `game_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `game_type` enum('bingo') NOT NULL DEFAULT 'bingo',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `game_states`
--

CREATE TABLE `game_states` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_data` text DEFAULT NULL,
  `selected_number` int(11) DEFAULT NULL,
  `called_numbers` text DEFAULT NULL COMMENT 'JSON array of called numbers',
  `marked_numbers` text DEFAULT NULL COMMENT 'JSON array of marked numbers',
  `status` varchar(50) DEFAULT 'playing',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `game_states`
--

INSERT INTO `game_states` (`id`, `game_id`, `user_id`, `card_data`, `selected_number`, `called_numbers`, `marked_numbers`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '{\"B\":[5,6,4,10,14],\"I\":[24,16,19,17,22],\"N\":[42,34,\"FREE\",43,35],\"G\":[53,51,56,50,58],\"O\":[70,75,66,73,68]}', 20, '[]', '[]', 'playing', '2025-11-05 21:38:27', '2025-11-05 21:38:27'),
(2, 1, 14, '{\"B\":[13,15,4,5,3],\"I\":[17,20,22,26,16],\"N\":[40,45,\"FREE\",44,33],\"G\":[59,51,57,54,46],\"O\":[65,72,69,61,70]}', 24, '[]', '[]', 'playing', '2025-11-07 05:16:46', '2025-11-07 05:16:46'),
(3, 2, 15, '{\"B\":[8,2,13,5,6],\"I\":[16,21,23,29,25],\"N\":[42,32,\"FREE\",35,41],\"G\":[55,49,46,52,60],\"O\":[65,71,63,61,68]}', 36, '[]', '[]', 'playing', '2025-11-07 14:53:42', '2025-11-07 14:53:42');

-- --------------------------------------------------------

--
-- Table structure for table `game_statistics`
--

CREATE TABLE `game_statistics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_id` bigint(20) UNSIGNED NOT NULL,
  `total_cards_sold` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_players` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_winners` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_prize_amount` decimal(24,8) NOT NULL DEFAULT 0.00000000,
  `average_selection_time` decimal(10,2) DEFAULT NULL,
  `game_duration_seconds` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `game_timers`
--

CREATE TABLE `game_timers` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `initial_time` int(11) NOT NULL DEFAULT 50,
  `time_remaining` int(11) NOT NULL DEFAULT 50,
  `status` enum('active','expired','paused') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `game_timers`
--

INSERT INTO `game_timers` (`id`, `game_id`, `initial_time`, `time_remaining`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 50, 50, 'expired', '2025-11-05 11:05:47', '2025-11-05 11:05:51');

-- --------------------------------------------------------

--
-- Table structure for table `home_page`
--

CREATE TABLE `home_page` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'NetSa Bingo',
  `subtitle` text DEFAULT NULL,
  `banner_image_url` varchar(500) DEFAULT NULL,
  `welcome_message` text DEFAULT NULL,
  `featured_game_id` bigint(20) UNSIGNED DEFAULT NULL,
  `show_leaderboard` tinyint(1) NOT NULL DEFAULT 1,
  `show_recent_winners` tinyint(1) NOT NULL DEFAULT 1,
  `show_active_games` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `home_page`
--

INSERT INTO `home_page` (`id`, `title`, `subtitle`, `banner_image_url`, `welcome_message`, `featured_game_id`, `show_leaderboard`, `show_recent_winners`, `show_active_games`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'NetSa Bingo', 'Experience the Best Bingo Game Online', NULL, 'Welcome to NetSa Bingo! Play exciting bingo games, win amazing prizes, and join our community of winners!', NULL, 1, 1, 1, 1, '2025-11-04 05:25:00', '2025-11-04 05:25:00');

-- --------------------------------------------------------

--
-- Table structure for table `leaderboard`
--

CREATE TABLE `leaderboard` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `period_type` enum('daily','weekly','monthly','all_time') NOT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `score` bigint(20) NOT NULL DEFAULT 0,
  `rank` int(10) UNSIGNED NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leaderboard`
--

INSERT INTO `leaderboard` (`id`, `period_type`, `period_start`, `period_end`, `user_id`, `score`, `rank`, `updated_at`) VALUES
(1, 'all_time', NULL, NULL, 2, 0, 9999, '2025-11-03 07:36:48'),
(2, 'all_time', NULL, NULL, 3, 0, 9999, '2025-11-03 07:36:48');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `template_id` bigint(20) UNSIGNED DEFAULT NULL,
  `channel` enum('email','sms','push','inapp') NOT NULL,
  `subject` varchar(191) DEFAULT NULL,
  `body` text NOT NULL,
  `status` enum('queued','sent','failed','read') NOT NULL DEFAULT 'queued',
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `template_id`, `channel`, `subject`, `body`, `status`, `meta_json`, `created_at`, `sent_at`, `read_at`) VALUES
(1, 2, 1, 'inapp', 'Welcome', 'Welcome to NetSa Bingo!', 'queued', NULL, '2025-11-03 07:36:48', NULL, NULL),
(2, 3, 1, 'inapp', 'Welcome', 'Welcome to NetSa Bingo!', 'queued', NULL, '2025-11-03 07:36:48', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

CREATE TABLE `notification_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `template_key` varchar(100) NOT NULL,
  `channel` enum('email','sms','push','inapp') NOT NULL,
  `subject` varchar(191) DEFAULT NULL,
  `body` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `template_key`, `channel`, `subject`, `body`, `is_active`, `created_at`) VALUES
(1, 'welcome_player', 'inapp', 'Welcome', 'Welcome to NetSa Bingo!', 1, '2025-11-03 07:36:47'),
(2, 'win_notice', 'inapp', 'You won!', 'Congratulations, you won in the last round!', 1, '2025-11-03 07:36:47');

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

CREATE TABLE `referrals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `referrer_user_id` bigint(20) UNSIGNED NOT NULL,
  `referred_user_id` bigint(20) UNSIGNED NOT NULL,
  `referral_code` varchar(32) NOT NULL,
  `reward_amount` decimal(24,8) NOT NULL DEFAULT 0.00000000,
  `reward_currency` char(3) NOT NULL DEFAULT 'USD',
  `status` enum('pending','confirmed','rewarded','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referrals`
--

INSERT INTO `referrals` (`id`, `referrer_user_id`, `referred_user_id`, `referral_code`, `reward_amount`, `reward_currency`, `status`, `created_at`, `confirmed_at`) VALUES
(1, 2, 3, 'ALICEREF', 0.50000000, 'USD', 'confirmed', '2025-11-03 07:36:48', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_description` text DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `select_cards`
--

CREATE TABLE `select_cards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `selected_number` int(10) UNSIGNED NOT NULL,
  `is_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `is_selected` tinyint(1) NOT NULL DEFAULT 1,
  `selection_time` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `select_cards`
--

INSERT INTO `select_cards` (`id`, `game_id`, `user_id`, `selected_number`, `is_confirmed`, `confirmed_at`, `is_selected`, `selection_time`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 113, 1, '2025-11-05 12:07:55', 0, '2025-11-05 12:21:56', 'cancelled', '2025-11-04 06:08:41', '2025-11-05 12:22:00'),
(2, 1, 4, 18, 1, '2025-11-05 22:52:22', 1, '2025-11-05 14:52:15', 'pending', '2025-11-05 13:15:59', '2025-11-05 14:52:22'),
(3, 1, 14, 24, 1, '2025-11-07 05:11:05', 1, '2025-11-06 21:10:52', 'pending', '2025-11-06 11:24:49', '2025-11-06 21:11:05'),
(4, 1, 15, 0, 0, NULL, 0, '2025-11-07 06:47:27', '', '2025-11-07 06:47:27', '2025-11-07 06:47:42'),
(5, 2, 15, 5, 1, '2025-11-07 20:28:39', 1, '2025-11-07 12:28:26', 'pending', '2025-11-07 06:53:34', '2025-11-07 12:28:39');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `session_token` char(64) NOT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_backups`
--

CREATE TABLE `system_backups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(500) NOT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `backup_type` enum('full','partial','users','games','transactions') NOT NULL DEFAULT 'full',
  `status` enum('pending','in_progress','completed','failed') NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'NetSA Bingo', 'The name of the website', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(2, 'site_description', 'Ethiopia\'s Premier Online Bingo Platform', 'Site description', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(3, 'admin_email', 'admin@netsabingo.com', 'Administrator email address', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(4, 'maintenance_mode', 'false', 'Enable/disable maintenance mode', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(5, 'max_login_attempts', '5', 'Maximum failed login attempts before lockout', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(6, 'session_timeout', '1800', 'Session timeout in seconds', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(7, 'enable_registration', 'true', 'Enable new user registration', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(8, 'default_currency', 'ETB', 'Default currency for the platform', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(9, 'min_deposit_amount', '10.00', 'Minimum deposit amount', '2025-11-06 05:30:08', '2025-11-06 05:30:08'),
(10, 'max_deposit_amount', '10000.00', 'Maximum deposit amount', '2025-11-06 05:30:08', '2025-11-06 05:30:08');

-- --------------------------------------------------------

--
-- Table structure for table `top_players`
--

CREATE TABLE `top_players` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `metric` enum('wins','earnings','games_played') NOT NULL,
  `value` decimal(24,8) NOT NULL,
  `calculated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `top_players`
--

INSERT INTO `top_players` (`id`, `user_id`, `metric`, `value`, `calculated_at`) VALUES
(1, 2, 'games_played', 0.00000000, '2025-11-03 07:36:48'),
(2, 3, 'games_played', 0.00000000, '2025-11-03 07:36:48');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `wallet_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` enum('deposit','withdrawal','purchase_card','prize','fee','refund','adjustment') NOT NULL,
  `status` enum('pending','completed','failed','cancelled') NOT NULL DEFAULT 'completed',
  `amount` decimal(24,8) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `round_id` bigint(20) UNSIGNED DEFAULT NULL,
  `card_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fee_ledger_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_code` varchar(64) DEFAULT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `wallet_id`, `type`, `status`, `amount`, `currency`, `round_id`, `card_id`, `fee_ledger_id`, `reference_code`, `meta_json`, `created_at`) VALUES
(1, 2, 1, 'purchase_card', 'completed', 1.00000000, 'USD', NULL, NULL, NULL, 'TICKET-alice-1', NULL, '2025-11-03 07:36:47'),
(2, 3, 2, 'purchase_card', 'completed', 1.00000000, 'USD', NULL, NULL, NULL, 'TICKET-bob-1', NULL, '2025-11-03 07:36:47'),
(3, 15, 12, '', 'completed', 100.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762461100', '{\"description\":\"Admin credit\",\"balance_before\":\"0.00000000\",\"balance_after\":100}', '2025-11-06 12:31:40'),
(4, 16, 13, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762497610', '{\"description\":\"Admin credit\",\"balance_before\":\"0.00000000\",\"balance_after\":20}', '2025-11-06 22:40:10'),
(5, 15, 12, '', 'completed', 100.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762526862', '{\"description\":\"Admin credit\",\"balance_before\":\"100.00000000\",\"balance_after\":200}', '2025-11-07 06:47:42'),
(6, 15, 12, '', 'completed', 200.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762526872', '{\"description\":\"Admin credit\",\"balance_before\":\"200.00000000\",\"balance_after\":400}', '2025-11-07 06:47:52'),
(7, 15, 12, '', 'completed', 400.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762527135', '{\"description\":\"Admin credit\",\"balance_before\":\"400.00000000\",\"balance_after\":800}', '2025-11-07 06:52:15');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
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
  `referred_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `referral_is_affiliate` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_ip` varbinary(16) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `uuid`, `username`, `email`, `password_hash`, `role`, `status`, `avatar_url`, `phone`, `country`, `language`, `birthdate`, `signup_ip`, `last_login_at`, `is_verified`, `referral_code`, `referred_by_user_id`, `referral_is_affiliate`, `created_at`, `updated_at`, `is_active`, `is_banned`, `last_login_ip`) VALUES
(1, '00000000-0000-0000-0000-000000000001', 'admin', 'admin@example.com', '$argon2id$v=19$m=65536,t=4,p=1$UmE2NHR1LkJqQ2Z3YnpIUQ$OfKK1IxneRfGOyT3Mqkp7JR7nCYzZ6/DflX85tLzuaE', 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'ADMINREF', NULL, 1, '2025-11-03 16:36:32', '2025-11-06 05:29:39', 1, 0, NULL),
(2, '00000000-0000-0000-0000-000000000002', 'alice', 'alice@example.com', '$2y$10$1Y3v7kYzK2XWQ2hL0y6k9u0YqP1G2nE6z8bE6iD5x9yZ0a1b2c3d4', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'ALICEREF', NULL, 0, '2025-11-03 16:36:32', '2025-11-03 16:36:32', 1, 0, NULL),
(3, '00000000-0000-0000-0000-000000000003', 'bob', 'bob@example.com', '$2y$10$8N5l6rPsJ7cU9vQ1z0yHpeuO8YlYwqZb0fVv1cD2e3F4g5H6j7kLm', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 'BOBREF', 2, 0, '2025-11-03 16:36:32', '2025-11-03 07:36:46', 1, 0, NULL),
(4, '', 'cherean12', 'chereandeveloper@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '', NULL, 0, '2025-11-05 12:43:24', '2025-11-06 09:07:02', 1, 0, NULL),
(7, '86b21c85-955f-490f-b621-7dc65f235951', 'befikirsh', 'chereandeveloper1@gmail.com', '$2y$10$0a40w1LdnDZjJt7w5Qkvt.gK/rX3kc4fVgz5L/3rrsHQQHBb1ZMWG', 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'AE3B9017', NULL, 0, '2025-11-06 02:00:25', '2025-11-06 09:14:57', 1, 0, NULL),
(9, 'a5659861-bb14-11f0-9e9f-e2ab259f8dc1', 'moderator1', 'moderator1@netsabingo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'MOD001', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(11, 'a56b751f-bb14-11f0-9e9f-e2ab259f8dc1', 'player1', 'player1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER001', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(12, 'a56b9010-bb14-11f0-9e9f-e2ab259f8dc1', 'player2', 'player2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER002', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(13, 'a56b9249-bb14-11f0-9e9f-e2ab259f8dc1', 'player3', 'player3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER003', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(14, '0985f13d-68a1-441c-bc5a-599e41ccdabb', 'abuye', 'abuye@gmail.com', '$2y$10$rhsGmHixyD4OQVOtI1yy6O630bsO8Qd8ecPI372JkyC1IF8a7wyAe', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '0AE93FA7', NULL, 0, '2025-11-06 10:08:04', '2025-11-06 10:08:04', 1, 0, NULL),
(15, 'fd1e3e75-8096-4f71-a121-2eefca6bd515', 'newyene', 'newyene@gmail.com', '$2y$10$bN6QT7p3pXqh/zRUSi2qXOQmuY8hewY4WzH5l/3VMMwtB3wNsBMee', 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2986140F', NULL, 0, '2025-11-06 12:08:28', '2025-11-06 12:09:32', 1, 0, NULL),
(16, '2874a65f-5f28-4123-8edd-596071988f0c', 'man', 'man@gmail.com', '$2y$10$abFY5LoAE.naKZlUT3iQgO89Nw4H5akEoCTLmahu2HAttVMFbHLeG', 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '94F77AEA', NULL, 0, '2025-11-06 21:04:09', '2025-11-06 21:04:09', 1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_activities`
--

CREATE TABLE `user_activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `activity_type` varchar(64) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_timer_sessions`
--

CREATE TABLE `user_timer_sessions` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `time_remaining` int(11) NOT NULL DEFAULT 45,
  `status` enum('active','expired','completed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_timer_sessions`
--

INSERT INTO `user_timer_sessions` (`id`, `game_id`, `user_id`, `time_remaining`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 0, 'expired', '2025-11-05 11:05:52', '2025-11-05 11:08:14'),
(2, 1, 2, 0, 'expired', '2025-11-05 11:17:17', '2025-11-05 11:24:17'),
(3, 1, 2, 0, 'expired', '2025-11-05 11:24:17', '2025-11-05 11:26:37'),
(4, 1, 2, 0, 'expired', '2025-11-05 11:29:31', '2025-11-05 11:34:45'),
(5, 1, 2, 45, 'expired', '2025-11-05 11:36:54', '2025-11-05 11:39:55'),
(6, 1, 2, 45, 'expired', '2025-11-05 11:41:43', '2025-11-05 11:45:30'),
(7, 1, 2, 45, 'expired', '2025-11-05 11:46:22', '2025-11-05 11:50:24'),
(8, 1, 2, 45, 'expired', '2025-11-05 11:50:32', '2025-11-05 11:51:36'),
(9, 1, 2, 45, 'expired', '2025-11-05 11:52:46', '2025-11-05 11:54:30'),
(10, 1, 2, 45, 'active', '2025-11-05 11:54:44', '2025-11-05 11:54:46');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_active_rounds`
-- (See below for the actual view)
--
CREATE TABLE `v_active_rounds` (
`round_id` bigint(20) unsigned
,`game_id` bigint(20) unsigned
,`game_name` varchar(100)
,`round_number` int(10) unsigned
,`status` enum('scheduled','in_progress','completed','cancelled')
,`scheduled_start_at` datetime
,`started_at` datetime
,`ended_at` datetime
,`winning_pattern` varchar(50)
,`player_count` bigint(21)
,`card_count` bigint(21)
,`ticket_price` decimal(18,6)
,`jackpot_amount` decimal(18,6)
,`pot_size` decimal(38,6)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_game_stats`
-- (See below for the actual view)
--
CREATE TABLE `v_game_stats` (
`game_id` bigint(20) unsigned
,`game_name` varchar(100)
,`game_status` enum('playing','none','waiting')
,`ticket_price` decimal(18,6)
,`jackpot_amount` decimal(18,6)
,`total_rounds` bigint(21)
,`total_players` bigint(21)
,`total_cards` bigint(21)
,`total_winners` decimal(22,0)
,`last_round_created` datetime
,`last_completed_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_player_performance`
-- (See below for the actual view)
--
CREATE TABLE `v_player_performance` (
`user_id` bigint(20) unsigned
,`username` varchar(50)
,`email` varchar(191)
,`games_played` bigint(21)
,`cards_purchased` bigint(21)
,`games_won` decimal(22,0)
,`total_winnings` decimal(46,8)
,`total_spent` decimal(46,8)
,`net_profit` decimal(47,8)
,`last_win_at` datetime
,`joined_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_user_transactions`
-- (See below for the actual view)
--
CREATE TABLE `v_user_transactions` (
`user_id` bigint(20) unsigned
,`username` varchar(50)
,`transaction_type` enum('deposit','withdrawal','purchase_card','prize','fee','refund','adjustment')
,`transaction_status` enum('pending','completed','failed','cancelled')
,`transaction_count` bigint(21)
,`total_amount` decimal(46,8)
,`first_transaction` datetime
,`last_transaction` datetime
,`currency` char(3)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_user_wallets`
-- (See below for the actual view)
--
CREATE TABLE `v_user_wallets` (
`user_id` bigint(20) unsigned
,`username` varchar(50)
,`email` varchar(191)
,`currency` char(3)
,`balance` decimal(24,8)
,`is_locked` tinyint(1)
,`last_updated` datetime
);

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'USD',
  `balance` decimal(24,8) NOT NULL DEFAULT 0.00000000,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `currency`, `balance`, `is_locked`, `updated_at`, `created_at`) VALUES
(1, 2, 'etb', 1230.00000000, 0, '2025-11-05 04:10:19', '2025-11-03 07:36:47'),
(2, 3, 'USD', 100.00000000, 0, '2025-11-03 07:36:47', '2025-11-03 07:36:47'),
(3, 1, 'USD', 0.00000000, 0, '2025-11-05 12:03:16', '2025-11-05 12:03:16'),
(4, 4, 'ETB', 1716.00000000, 0, '2025-11-05 14:45:15', '2025-11-05 12:43:25'),
(5, 7, 'ETB', 0.00000000, 0, '2025-11-06 02:00:25', '2025-11-06 02:00:25'),
(6, 3, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(7, 11, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(8, 12, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(9, 13, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(10, 1, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(11, 14, 'ETB', 100.00000000, 0, '2025-11-06 11:24:14', '2025-11-06 10:08:04'),
(12, 15, 'ETB', 800.00000000, 0, '2025-11-07 06:52:15', '2025-11-06 12:08:28'),
(13, 16, 'ETB', 20.00000000, 0, '2025-11-06 22:40:10', '2025-11-06 21:04:09');

-- --------------------------------------------------------

--
-- Table structure for table `website_settings`
--

CREATE TABLE `website_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','email','url','color','textarea','password','select') DEFAULT 'text',
  `setting_category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `website_settings`
--

INSERT INTO `website_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_category`, `description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'NetSa Bingo', 'text', 'general', 'Website name', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(2, 'site_description', 'Ethiopia\'s Premier Online Bingo Platform', 'textarea', 'general', 'Website description', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(3, 'site_keywords', 'bingo, online bingo, ethiopia, gaming', 'text', 'general', 'SEO keywords', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(4, 'site_url', 'https://netsabingo.com', 'url', 'general', 'Website URL', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(5, 'admin_email', 'admin@netsabingo.com', 'email', 'general', 'Administrator email', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(6, 'maintenance_mode', 'false', 'boolean', 'general', 'Enable maintenance mode', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(7, 'primary_color', '#8b5cf6', 'color', 'appearance', 'Primary theme color', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(8, 'secondary_color', '#3b82f6', 'color', 'appearance', 'Secondary theme color', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(9, 'accent_color', '#22c55e', 'color', 'appearance', 'Accent color', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(10, 'dark_mode', 'true', 'boolean', 'appearance', 'Enable dark mode', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(11, 'logo_text', 'NetSa Bingo', 'text', 'appearance', 'Logo text', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(12, 'default_bet_amount', '10', 'number', 'game', 'Default bet amount in ETB', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(13, 'min_bet_amount', '5', 'number', 'game', 'Minimum bet amount in ETB', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(14, 'max_bet_amount', '1000', 'number', 'game', 'Maximum bet amount in ETB', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(15, 'game_timer_seconds', '30', 'number', 'game', 'Timer duration for card selection', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(16, 'auto_call_numbers', 'true', 'boolean', 'game', 'Enable automatic number calling', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(17, 'currency', 'ETB', 'text', 'payment', 'Default currency', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(18, 'payment_gateway', 'telebirr', 'select', 'payment', 'Payment gateway provider', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(19, 'transaction_fee_percent', '2.5', 'number', 'payment', 'Transaction fee percentage', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(20, 'min_withdrawal', '50', 'number', 'payment', 'Minimum withdrawal amount in ETB', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(21, 'max_withdrawal', '10000', 'number', 'payment', 'Maximum withdrawal amount in ETB', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(22, 'smtp_host', 'smtp.gmail.com', 'text', 'email', 'SMTP server host', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(23, 'smtp_port', '587', 'number', 'email', 'SMTP server port', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(24, 'smtp_username', '', 'text', 'email', 'SMTP username', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(25, 'smtp_password', '', 'password', 'email', 'SMTP password', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(26, 'email_from_name', 'NetSa Bingo', 'text', 'email', 'From name for emails', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(27, 'email_from_address', 'noreply@netsabingo.com', 'email', 'email', 'From address for emails', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(28, 'session_timeout', '3600', 'number', 'security', 'Session timeout in seconds', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(29, 'max_login_attempts', '5', 'number', 'security', 'Maximum login attempts', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(30, 'password_min_length', '8', 'number', 'security', 'Minimum password length', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(31, 'enable_2fa', 'false', 'boolean', 'security', 'Enable two-factor authentication', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(32, 'email_notifications', 'true', 'boolean', 'notification', 'Enable email notifications', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(33, 'sms_notifications', 'false', 'boolean', 'notification', 'Enable SMS notifications', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(34, 'push_notifications', 'true', 'boolean', 'notification', 'Enable push notifications', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(35, 'api_enabled', 'true', 'boolean', 'api', 'Enable API access', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(36, 'api_rate_limit', '100', 'number', 'api', 'API rate limit per hour', '2025-11-06 10:08:59', '2025-11-06 10:08:59'),
(37, 'api_key_required', 'true', 'boolean', 'api', 'Require API key for access', '2025-11-06 10:08:59', '2025-11-06 10:08:59');

-- --------------------------------------------------------

--
-- Table structure for table `winner_announcements`
--

CREATE TABLE `winner_announcements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `game_id` bigint(20) UNSIGNED NOT NULL,
  `round_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `card_id` bigint(20) UNSIGNED NOT NULL,
  `winning_number` int(10) UNSIGNED NOT NULL,
  `prize_amount` decimal(24,8) NOT NULL,
  `winning_pattern` varchar(50) DEFAULT NULL,
  `announcement_message` text DEFAULT NULL,
  `is_displayed` tinyint(1) NOT NULL DEFAULT 0,
  `display_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure for view `v_active_rounds`
--
DROP TABLE IF EXISTS `v_active_rounds`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_active_rounds`  AS SELECT `gr`.`id` AS `round_id`, `gr`.`game_id` AS `game_id`, `g`.`name` AS `game_name`, `gr`.`round_number` AS `round_number`, `gr`.`status` AS `status`, `gr`.`scheduled_start_at` AS `scheduled_start_at`, `gr`.`started_at` AS `started_at`, `gr`.`ended_at` AS `ended_at`, `gr`.`winning_pattern` AS `winning_pattern`, count(distinct `gp`.`id`) AS `player_count`, count(distinct `c`.`id`) AS `card_count`, `g`.`ticket_price` AS `ticket_price`, `g`.`jackpot_amount` AS `jackpot_amount`, count(distinct `gp`.`id`) * `g`.`ticket_price` AS `pot_size` FROM (((`game_rounds` `gr` join `games` `g` on(`g`.`id` = `gr`.`game_id`)) left join `game_players` `gp` on(`gp`.`round_id` = `gr`.`id`)) left join `cards` `c` on(`c`.`round_id` = `gr`.`id`)) WHERE `gr`.`status` in ('scheduled','in_progress') GROUP BY `gr`.`id`, `gr`.`game_id`, `g`.`name`, `gr`.`round_number`, `gr`.`status`, `gr`.`scheduled_start_at`, `gr`.`started_at`, `gr`.`ended_at`, `gr`.`winning_pattern`, `g`.`ticket_price`, `g`.`jackpot_amount` ;

-- --------------------------------------------------------

--
-- Structure for view `v_game_stats`
--
DROP TABLE IF EXISTS `v_game_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_game_stats`  AS SELECT `g`.`id` AS `game_id`, `g`.`name` AS `game_name`, `g`.`status` AS `game_status`, `g`.`ticket_price` AS `ticket_price`, `g`.`jackpot_amount` AS `jackpot_amount`, count(distinct `gr`.`id`) AS `total_rounds`, count(distinct `gp`.`id`) AS `total_players`, count(distinct `c`.`id`) AS `total_cards`, sum(case when `c`.`is_winner` = 1 then 1 else 0 end) AS `total_winners`, max(`gr`.`created_at`) AS `last_round_created`, max(case when `gr`.`status` = 'completed' then `gr`.`ended_at` else NULL end) AS `last_completed_at` FROM (((`games` `g` left join `game_rounds` `gr` on(`gr`.`game_id` = `g`.`id`)) left join `game_players` `gp` on(`gp`.`round_id` = `gr`.`id`)) left join `cards` `c` on(`c`.`round_id` = `gr`.`id`)) GROUP BY `g`.`id`, `g`.`name`, `g`.`status`, `g`.`ticket_price`, `g`.`jackpot_amount` ;

-- --------------------------------------------------------

--
-- Structure for view `v_player_performance`
--
DROP TABLE IF EXISTS `v_player_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_player_performance`  AS SELECT `u`.`id` AS `user_id`, `u`.`username` AS `username`, `u`.`email` AS `email`, count(distinct `gp`.`round_id`) AS `games_played`, count(distinct `c`.`id`) AS `cards_purchased`, sum(case when `c`.`is_winner` = 1 then 1 else 0 end) AS `games_won`, sum(case when `t`.`type` = 'prize' then `t`.`amount` else 0 end) AS `total_winnings`, sum(case when `t`.`type` = 'purchase_card' then `t`.`amount` else 0 end) AS `total_spent`, sum(case when `t`.`type` = 'prize' then `t`.`amount` else 0 end) - sum(case when `t`.`type` = 'purchase_card' then `t`.`amount` else 0 end) AS `net_profit`, max(case when `c`.`is_winner` = 1 then `c`.`won_at` else NULL end) AS `last_win_at`, `u`.`created_at` AS `joined_at` FROM (((`users` `u` left join `game_players` `gp` on(`gp`.`user_id` = `u`.`id`)) left join `cards` `c` on(`c`.`user_id` = `u`.`id` and `c`.`round_id` = `gp`.`round_id`)) left join `transactions` `t` on(`t`.`user_id` = `u`.`id`)) WHERE `u`.`status` = 'active' GROUP BY `u`.`id`, `u`.`username`, `u`.`email`, `u`.`created_at` ;

-- --------------------------------------------------------

--
-- Structure for view `v_user_transactions`
--
DROP TABLE IF EXISTS `v_user_transactions`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_transactions`  AS SELECT `u`.`id` AS `user_id`, `u`.`username` AS `username`, `t`.`type` AS `transaction_type`, `t`.`status` AS `transaction_status`, count(`t`.`id`) AS `transaction_count`, sum(`t`.`amount`) AS `total_amount`, min(`t`.`created_at`) AS `first_transaction`, max(`t`.`created_at`) AS `last_transaction`, `t`.`currency` AS `currency` FROM (`users` `u` join `transactions` `t` on(`t`.`user_id` = `u`.`id`)) WHERE `u`.`status` = 'active' GROUP BY `u`.`id`, `u`.`username`, `t`.`type`, `t`.`status`, `t`.`currency` ;

-- --------------------------------------------------------

--
-- Structure for view `v_user_wallets`
--
DROP TABLE IF EXISTS `v_user_wallets`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_user_wallets`  AS SELECT `u`.`id` AS `user_id`, `u`.`username` AS `username`, `u`.`email` AS `email`, `w`.`currency` AS `currency`, `w`.`balance` AS `balance`, `w`.`is_locked` AS `is_locked`, `w`.`updated_at` AS `last_updated` FROM (`users` `u` join `wallets` `w` on(`w`.`user_id` = `u`.`id`)) WHERE `u`.`status` = 'active' ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_log_scope_level` (`scope`,`level`,`created_at`),
  ADD KEY `fk_activity_log_actor` (`actor_user_id`);

--
-- Indexes for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_id` (`admin_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `cards`
--
ALTER TABLE `cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_card_serial` (`serial`),
  ADD KEY `idx_cards_round` (`round_id`),
  ADD KEY `idx_cards_user` (`user_id`),
  ADD KEY `idx_cards_winner` (`is_winner`,`won_at`),
  ADD KEY `fk_cards_select_card` (`select_card_id`),
  ADD KEY `idx_confirmed_card_id` (`confirmed_card_id`),
  ADD KEY `idx_game_id` (`game_id`);

--
-- Indexes for table `card_confirmations`
--
ALTER TABLE `card_confirmations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_confirmed_card_id` (`confirmed_card_id`),
  ADD KEY `idx_game_id` (`game_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_confirmation_type` (`confirmation_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `card_history`
--
ALTER TABLE `card_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_user_card` (`game_id`,`user_id`,`card_number`),
  ADD KEY `idx_user_status` (`user_id`,`status`),
  ADD KEY `idx_card_number` (`card_number`),
  ADD KEY `idx_confirmed_card_id` (`confirmed_card_id`);

--
-- Indexes for table `confirmed_cards`
--
ALTER TABLE `confirmed_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_game_user_card` (`game_id`,`user_id`),
  ADD KEY `idx_game_id` (`game_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_selected_number` (`selected_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_confirmed_at` (`confirmed_at`);

--
-- Indexes for table `fee_definitions`
--
ALTER TABLE `fee_definitions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_fee_name` (`name`),
  ADD KEY `idx_fee_scope_active` (`scope`,`is_active`);

--
-- Indexes for table `fee_ledger`
--
ALTER TABLE `fee_ledger`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fee_ledger_fee` (`fee_id`),
  ADD KEY `idx_fee_ledger_round` (`round_id`),
  ADD KEY `idx_fee_ledger_tx` (`transaction_id`);

--
-- Indexes for table `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_games_status` (`status`),
  ADD KEY `idx_games_created_by` (`created_by_user_id`);

--
-- Indexes for table `game_history`
--
ALTER TABLE `game_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_user` (`game_id`,`user_id`),
  ADD KEY `idx_user_status` (`user_id`,`game_status`),
  ADD KEY `idx_completed_at` (`completed_at`),
  ADD KEY `idx_confirmed_card_id` (`confirmed_card_id`);

--
-- Indexes for table `game_players`
--
ALTER TABLE `game_players`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_round_user` (`round_id`,`user_id`),
  ADD KEY `idx_game_players_user` (`user_id`);

--
-- Indexes for table `game_rounds`
--
ALTER TABLE `game_rounds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_game_round` (`game_id`,`round_number`),
  ADD KEY `idx_rounds_status` (`status`),
  ADD KEY `idx_rounds_times` (`scheduled_start_at`,`started_at`,`ended_at`);

--
-- Indexes for table `game_settings`
--
ALTER TABLE `game_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_game_setting_key` (`setting_key`,`game_type`),
  ADD KEY `idx_game_settings_type` (`game_type`),
  ADD KEY `idx_game_settings_active` (`is_active`);

--
-- Indexes for table `game_states`
--
ALTER TABLE `game_states`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_game_user` (`game_id`,`user_id`),
  ADD KEY `idx_game_id` (`game_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `game_statistics`
--
ALTER TABLE `game_statistics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_game_stats` (`game_id`);

--
-- Indexes for table `game_timers`
--
ALTER TABLE `game_timers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_id` (`game_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `home_page`
--
ALTER TABLE `home_page`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_home_page_featured_game` (`featured_game_id`),
  ADD KEY `idx_home_page_active` (`is_active`);

--
-- Indexes for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_leader_period_user` (`period_type`,`period_start`,`period_end`,`user_id`),
  ADD KEY `idx_leader_rank` (`period_type`,`period_start`,`rank`),
  ADD KEY `fk_leader_user` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_status` (`user_id`,`status`),
  ADD KEY `idx_notifications_template` (`template_id`);

--
-- Indexes for table `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_template_key_channel` (`template_key`,`channel`),
  ADD KEY `idx_templates_active` (`is_active`);

--
-- Indexes for table `referrals`
--
ALTER TABLE `referrals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_referral_pair` (`referrer_user_id`,`referred_user_id`),
  ADD KEY `idx_referrals_status` (`status`),
  ADD KEY `idx_referrals_code` (`referral_code`),
  ADD KEY `fk_referrals_referred` (`referred_user_id`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_is_resolved` (`is_resolved`),
  ADD KEY `fk_security_resolved_by` (`resolved_by`);

--
-- Indexes for table `select_cards`
--
ALTER TABLE `select_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_game_user_selection` (`game_id`,`user_id`),
  ADD KEY `idx_select_cards_user` (`user_id`),
  ADD KEY `idx_select_cards_number` (`selected_number`),
  ADD KEY `idx_select_cards_status` (`status`),
  ADD KEY `idx_game_status` (`game_id`,`status`),
  ADD KEY `idx_user_selected` (`user_id`,`is_selected`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_sessions_token` (`session_token`),
  ADD KEY `idx_sessions_user` (`user_id`),
  ADD KEY `idx_sessions_expires_at` (`expires_at`);

--
-- Indexes for table `system_backups`
--
ALTER TABLE `system_backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_backup_type` (`backup_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `fk_backup_created_by` (`created_by`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_settings_key` (`setting_key`);

--
-- Indexes for table `top_players`
--
ALTER TABLE `top_players`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_top_players_metric_user` (`metric`,`user_id`),
  ADD KEY `fk_top_players_user` (`user_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_tx_reference_code` (`reference_code`),
  ADD KEY `idx_tx_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_tx_type_status` (`type`,`status`),
  ADD KEY `idx_tx_round` (`round_id`),
  ADD KEY `idx_tx_card` (`card_id`),
  ADD KEY `fk_tx_wallet` (`wallet_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_uuid` (`uuid`),
  ADD UNIQUE KEY `uk_users_username` (`username`),
  ADD UNIQUE KEY `uk_users_email` (`email`),
  ADD UNIQUE KEY `uk_users_referral_code` (`referral_code`),
  ADD KEY `idx_users_role_status` (`role`,`status`),
  ADD KEY `idx_users_referred_by` (`referred_by_user_id`);

--
-- Indexes for table `user_activities`
--
ALTER TABLE `user_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_activities_user_time` (`user_id`,`created_at`),
  ADD KEY `idx_user_activities_type` (`activity_type`);

--
-- Indexes for table `user_timer_sessions`
--
ALTER TABLE `user_timer_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_user` (`game_id`,`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_wallet_user_currency` (`user_id`,`currency`),
  ADD KEY `idx_wallet_locked` (`is_locked`);

--
-- Indexes for table `website_settings`
--
ALTER TABLE `website_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_category` (`setting_category`),
  ADD KEY `idx_key` (`setting_key`);

--
-- Indexes for table `winner_announcements`
--
ALTER TABLE `winner_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_winner_announcements_game` (`game_id`),
  ADD KEY `idx_winner_announcements_user` (`user_id`),
  ADD KEY `idx_winner_announcements_displayed` (`is_displayed`,`display_until`),
  ADD KEY `fk_winner_announcements_round` (`round_id`),
  ADD KEY `fk_winner_announcements_card` (`card_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cards`
--
ALTER TABLE `cards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `card_confirmations`
--
ALTER TABLE `card_confirmations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_history`
--
ALTER TABLE `card_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `confirmed_cards`
--
ALTER TABLE `confirmed_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `fee_definitions`
--
ALTER TABLE `fee_definitions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fee_ledger`
--
ALTER TABLE `fee_ledger`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `games`
--
ALTER TABLE `games`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `game_history`
--
ALTER TABLE `game_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `game_players`
--
ALTER TABLE `game_players`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `game_rounds`
--
ALTER TABLE `game_rounds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `game_settings`
--
ALTER TABLE `game_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `game_states`
--
ALTER TABLE `game_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `game_statistics`
--
ALTER TABLE `game_statistics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `game_timers`
--
ALTER TABLE `game_timers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `home_page`
--
ALTER TABLE `home_page`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leaderboard`
--
ALTER TABLE `leaderboard`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `referrals`
--
ALTER TABLE `referrals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `select_cards`
--
ALTER TABLE `select_cards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_backups`
--
ALTER TABLE `system_backups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `top_players`
--
ALTER TABLE `top_players`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `user_activities`
--
ALTER TABLE `user_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_timer_sessions`
--
ALTER TABLE `user_timer_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `website_settings`
--
ALTER TABLE `website_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `winner_announcements`
--
ALTER TABLE `winner_announcements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `fk_activity_log_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD CONSTRAINT `fk_admin_activity_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cards`
--
ALTER TABLE `cards`
  ADD CONSTRAINT `fk_cards_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cards_select_card` FOREIGN KEY (`select_card_id`) REFERENCES `select_cards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `fee_ledger`
--
ALTER TABLE `fee_ledger`
  ADD CONSTRAINT `fk_fee_ledger_fee` FOREIGN KEY (`fee_id`) REFERENCES `fee_definitions` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fee_ledger_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fee_ledger_txn` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `games`
--
ALTER TABLE `games`
  ADD CONSTRAINT `fk_games_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `game_players`
--
ALTER TABLE `game_players`
  ADD CONSTRAINT `fk_game_players_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_game_players_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `game_rounds`
--
ALTER TABLE `game_rounds`
  ADD CONSTRAINT `fk_rounds_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `game_statistics`
--
ALTER TABLE `game_statistics`
  ADD CONSTRAINT `fk_game_stats_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `home_page`
--
ALTER TABLE `home_page`
  ADD CONSTRAINT `fk_home_page_featured_game` FOREIGN KEY (`featured_game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `leaderboard`
--
ALTER TABLE `leaderboard`
  ADD CONSTRAINT `fk_leader_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_template` FOREIGN KEY (`template_id`) REFERENCES `notification_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `referrals`
--
ALTER TABLE `referrals`
  ADD CONSTRAINT `fk_referrals_referred` FOREIGN KEY (`referred_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_referrals_referrer` FOREIGN KEY (`referrer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD CONSTRAINT `fk_security_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_security_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `select_cards`
--
ALTER TABLE `select_cards`
  ADD CONSTRAINT `fk_select_cards_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_select_cards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `system_backups`
--
ALTER TABLE `system_backups`
  ADD CONSTRAINT `fk_backup_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `top_players`
--
ALTER TABLE `top_players`
  ADD CONSTRAINT `fk_top_players_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_tx_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tx_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tx_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_referred_by` FOREIGN KEY (`referred_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_activities`
--
ALTER TABLE `user_activities`
  ADD CONSTRAINT `fk_user_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `fk_wallet_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `winner_announcements`
--
ALTER TABLE `winner_announcements`
  ADD CONSTRAINT `fk_winner_announcements_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_winner_announcements_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_winner_announcements_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_winner_announcements_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
