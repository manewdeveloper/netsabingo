-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2025 at 01:46 AM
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
(88, 1, NULL, 41, 1, NULL, 'CARD-690e4e1edf5da-1762545182', 5, '08af048e62ca9abf55db64218557df66e7ec74ec23075b6edee6ce07b96cb93f', '{\"B\":[3,4,10,12,15],\"I\":[19,23,24,25,29],\"N\":[31,38,\"FREE\",41,43],\"G\":[47,51,55,58,59],\"O\":[63,64,66,69,74]}', 0, NULL, 0, NULL, '2025-11-07 11:53:02'),
(105, 2, NULL, 90, 11, NULL, 'CARD-6924ac27e93db-1764011047', 24, 'd2c687f0396ebbe7812e0a0272ce8abe7d9763eb978b7135b169b3ee2f578893', '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 0, NULL, 0, NULL, '2025-11-24 11:04:07');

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
(55, NULL, 2, 15, 5, '{\"B\":[10,12,15,6,13],\"I\":[19,23,24,16,22],\"N\":[40,31,\"FREE\",32,35],\"G\":[48,50,54,49,53],\"O\":[71,67,74,61,62]}', 5, 1, '2025-11-08 05:28:40', NULL, 'confirmed', '2025-11-07 20:28:40'),
(56, NULL, 2, 11, 36, '{\"B\":[8,6,15,14,2],\"I\":[25,30,19,23,18],\"N\":[42,36,\"FREE\",44,34],\"G\":[58,46,54,49,55],\"O\":[64,74,71,73,62]}', 36, 1, '2025-11-20 04:13:46', NULL, 'confirmed', '2025-11-19 19:13:46'),
(57, NULL, 2, 11, 36, '{\"B\":[8,6,15,14,2],\"I\":[25,30,19,23,18],\"N\":[42,36,\"FREE\",44,34],\"G\":[58,46,54,49,55],\"O\":[64,74,71,73,62]}', 36, 1, '2025-11-20 04:13:53', NULL, 'confirmed', '2025-11-19 19:13:53'),
(58, NULL, 2, 11, 36, '{\"B\":[8,6,15,14,2],\"I\":[25,30,19,23,18],\"N\":[42,36,\"FREE\",44,34],\"G\":[58,46,54,49,55],\"O\":[64,74,71,73,62]}', 36, 1, '2025-11-20 04:16:32', NULL, 'confirmed', '2025-11-19 19:16:32'),
(59, NULL, 3, 11, 17, '{\"B\":[4,10,6,1,9],\"I\":[27,29,21,22,18],\"N\":[36,39,\"FREE\",32,38],\"G\":[60,57,59,46,47],\"O\":[67,64,73,70,66]}', 17, 1, '2025-11-20 04:39:38', NULL, 'confirmed', '2025-11-19 19:39:38'),
(60, NULL, 2, 15, 22, '{\"B\":[14,2,4,1,3],\"I\":[28,23,17,16,18],\"N\":[38,39,\"FREE\",42,41],\"G\":[46,50,52,56,47],\"O\":[66,72,75,67,64]}', 22, 1, '2025-11-20 05:16:46', NULL, 'confirmed', '2025-11-19 20:16:46'),
(61, NULL, 2, 15, 22, '{\"B\":[14,2,4,1,3],\"I\":[28,23,17,16,18],\"N\":[38,39,\"FREE\",42,41],\"G\":[46,50,52,56,47],\"O\":[66,72,75,67,64]}', 22, 1, '2025-11-20 05:16:55', NULL, 'confirmed', '2025-11-19 20:16:55'),
(62, NULL, 3, 15, 23, '{\"B\":[12,15,5,13,10],\"I\":[25,16,26,28,23],\"N\":[34,32,\"FREE\",33,35],\"G\":[51,48,49,53,54],\"O\":[61,69,71,64,74]}', 23, 1, '2025-11-20 05:19:15', NULL, 'confirmed', '2025-11-19 20:19:15'),
(63, NULL, 3, 15, 23, '{\"B\":[12,15,5,13,10],\"I\":[25,16,26,28,23],\"N\":[34,32,\"FREE\",33,35],\"G\":[51,48,49,53,54],\"O\":[61,69,71,64,74]}', 23, 1, '2025-11-20 05:20:35', NULL, 'confirmed', '2025-11-19 20:20:35'),
(64, NULL, 2, 15, 57, '{\"B\":[13,11,5,9,10],\"I\":[16,30,22,25,23],\"N\":[45,33,\"FREE\",36,42],\"G\":[51,48,50,55,53],\"O\":[69,67,70,72,64]}', 57, 1, '2025-11-20 05:40:58', NULL, 'confirmed', '2025-11-19 20:40:58'),
(65, NULL, 3, 15, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 24, 1, '2025-11-21 03:01:19', NULL, 'confirmed', '2025-11-20 18:01:19'),
(66, NULL, 3, 15, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 24, 1, '2025-11-21 03:01:20', NULL, 'confirmed', '2025-11-20 18:01:20'),
(67, NULL, 2, 15, 27, '{\"B\":[8,4,3,10,5],\"I\":[18,29,23,30,27],\"N\":[32,42,\"FREE\",33,40],\"G\":[53,60,54,56,50],\"O\":[67,74,72,63,70]}', 27, 1, '2025-11-21 03:14:37', NULL, 'confirmed', '2025-11-20 18:14:37'),
(68, NULL, 2, 11, 26, '{\"B\":[7,13,15,8,3],\"I\":[17,25,22,26,30],\"N\":[39,32,\"FREE\",40,45],\"G\":[46,51,47,50,60],\"O\":[70,61,63,73,67]}', 26, 1, '2025-11-21 14:37:57', NULL, 'confirmed', '2025-11-21 05:37:57'),
(69, NULL, 2, 11, 39, '{\"B\":[5,4,15,13,6],\"I\":[18,21,27,22,16],\"N\":[37,38,\"FREE\",45,33],\"G\":[51,56,59,58,47],\"O\":[66,71,69,64,74]}', 39, 1, '2025-11-21 14:40:32', NULL, 'confirmed', '2025-11-21 05:40:32'),
(70, NULL, 2, 11, 39, '{\"B\":[5,4,15,13,6],\"I\":[18,21,27,22,16],\"N\":[37,38,\"FREE\",45,33],\"G\":[51,56,59,58,47],\"O\":[66,71,69,64,74]}', 39, 1, '2025-11-21 14:40:37', NULL, 'confirmed', '2025-11-21 05:40:37'),
(71, NULL, 2, 11, 39, '{\"B\":[5,4,15,13,6],\"I\":[18,21,27,22,16],\"N\":[37,38,\"FREE\",45,33],\"G\":[51,56,59,58,47],\"O\":[66,71,69,64,74]}', 39, 1, '2025-11-21 14:40:43', NULL, 'confirmed', '2025-11-21 05:40:43'),
(72, NULL, 2, 11, 13, '{\"B\":[8,15,4,12,13],\"I\":[16,30,28,17,25],\"N\":[43,37,\"FREE\",38,31],\"G\":[59,49,51,46,58],\"O\":[75,69,74,63,71]}', 13, 1, '2025-11-21 14:50:27', NULL, 'confirmed', '2025-11-21 05:50:27'),
(73, NULL, 2, 11, 7, '{\"B\":[15,1,3,7,5],\"I\":[26,22,18,30,29],\"N\":[40,43,\"FREE\",44,31],\"G\":[46,56,51,49,48],\"O\":[64,68,74,69,67]}', 7, 1, '2025-11-24 23:40:20', NULL, 'confirmed', '2025-11-24 14:40:20'),
(74, NULL, 2, 11, 7, '{\"B\":[15,1,3,7,5],\"I\":[26,22,18,30,29],\"N\":[40,43,\"FREE\",44,31],\"G\":[46,56,51,49,48],\"O\":[64,68,74,69,67]}', 7, 1, '2025-11-24 23:40:27', NULL, 'confirmed', '2025-11-24 14:40:27'),
(75, NULL, 2, 11, 7, '{\"B\":[15,1,3,7,5],\"I\":[26,22,18,30,29],\"N\":[40,43,\"FREE\",44,31],\"G\":[46,56,51,49,48],\"O\":[64,68,74,69,67]}', 7, 1, '2025-11-24 23:41:51', NULL, 'confirmed', '2025-11-24 14:41:51'),
(76, NULL, 3, 11, 43, '{\"B\":[10,12,15,2,6],\"I\":[30,22,20,18,25],\"N\":[43,31,\"FREE\",40,34],\"G\":[49,57,58,47,51],\"O\":[72,62,73,70,64]}', 43, 1, '2025-11-25 00:06:23', NULL, 'confirmed', '2025-11-24 15:06:23'),
(77, NULL, 2, 11, 7, '{\"B\":[15,1,3,7,5],\"I\":[26,22,18,30,29],\"N\":[40,43,\"FREE\",44,31],\"G\":[46,56,51,49,48],\"O\":[64,68,74,69,67]}', 7, 1, '2025-11-25 03:10:36', NULL, 'confirmed', '2025-11-24 18:10:36'),
(78, NULL, 2, 11, 57, '{\"B\":[13,11,5,9,10],\"I\":[16,30,22,25,23],\"N\":[45,33,\"FREE\",36,42],\"G\":[51,48,50,55,53],\"O\":[69,67,70,72,64]}', 57, 1, '2025-11-25 03:13:15', NULL, 'confirmed', '2025-11-24 18:13:15'),
(79, NULL, 2, 11, 57, '{\"B\":[13,11,5,9,10],\"I\":[16,30,22,25,23],\"N\":[45,33,\"FREE\",36,42],\"G\":[51,48,50,55,53],\"O\":[69,67,70,72,64]}', 57, 1, '2025-11-25 03:13:19', NULL, 'confirmed', '2025-11-24 18:13:19'),
(80, NULL, 2, 11, 57, '{\"B\":[13,11,5,9,10],\"I\":[16,30,22,25,23],\"N\":[45,33,\"FREE\",36,42],\"G\":[51,48,50,55,53],\"O\":[69,67,70,72,64]}', 57, 1, '2025-11-25 03:15:16', NULL, 'confirmed', '2025-11-24 18:15:16'),
(81, NULL, 2, 11, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 24, 1, '2025-11-25 04:04:13', NULL, 'confirmed', '2025-11-24 19:04:13');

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
(12, 3, 11, 43, '{\"B\":[10,12,15,2,6],\"I\":[30,22,20,18,25],\"N\":[43,31,\"FREE\",40,34],\"G\":[49,57,58,47,51],\"O\":[72,62,73,70,64]}', '{\"B\":[10,12,15,2,6],\"I\":[30,22,20,18,25],\"N\":[43,31,\"FREE\",40,34],\"G\":[49,57,58,47,51],\"O\":[72,62,73,70,64]}', 50.00, 40.00, 'confirmed', '2025-11-24 15:06:14', '2025-11-19 19:39:06', '2025-11-24 15:06:14'),
(13, 3, 15, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 50.00, 80.00, 'confirmed', '2025-11-20 17:32:12', '2025-11-19 20:18:30', '2025-11-20 17:32:12'),
(15, 2, 15, 27, '{\"B\":[8,4,3,10,5],\"I\":[18,29,23,30,27],\"N\":[32,42,\"FREE\",33,40],\"G\":[53,60,54,56,50],\"O\":[67,74,72,63,70]}', '{\"B\":[8,4,3,10,5],\"I\":[18,29,23,30,27],\"N\":[32,42,\"FREE\",33,40],\"G\":[53,60,54,56,50],\"O\":[67,74,72,63,70]}', 20.00, 16.00, 'confirmed', '2025-11-20 18:14:17', '2025-11-20 18:14:17', '2025-11-20 18:14:17'),
(16, 2, 11, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', 20.00, 16.00, 'confirmed', '2025-11-24 19:04:07', '2025-11-21 05:37:19', '2025-11-24 19:04:07');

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
(3, 'bingo Game #1762531648', 'bingo', 'playing', 50.000000, 150.000000, 50, 0, 1000, 15, '2025-11-07 08:07:28', '2025-11-19 11:38:44', '2025-11-19 11:38:44', NULL, NULL, 0, 8.00),
(4, 'bingo Game #1762531677', 'bingo', 'playing', 100.000000, 100.000000, 50, 0, 100, 15, '2025-11-07 08:07:57', '2025-11-20 09:37:04', '2025-11-20 09:37:04', NULL, NULL, 0, 8.00);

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
(64, NULL, 2, 15, NULL, 5, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-08 05:28:39', '2025-11-08 05:28:41', '2025-11-07 20:28:41'),
(65, NULL, 2, 11, NULL, 36, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-20 04:13:46', '2025-11-20 04:13:46', '2025-11-19 19:13:46'),
(66, NULL, 2, 11, NULL, 36, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-20 04:13:53', '2025-11-20 04:13:53', '2025-11-19 19:13:53'),
(67, NULL, 2, 11, NULL, 36, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-20 04:16:32', '2025-11-20 04:16:32', '2025-11-19 19:16:32'),
(68, NULL, 3, 11, NULL, 17, 50.00, 40.00, '[]', 0, NULL, 'playing', '2025-11-20 04:39:38', '2025-11-20 04:39:38', '2025-11-19 19:39:38'),
(69, NULL, 2, 15, NULL, 22, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-20 05:16:46', '2025-11-20 05:16:46', '2025-11-19 20:16:46'),
(70, NULL, 2, 15, NULL, 22, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-20 05:16:55', '2025-11-20 05:16:55', '2025-11-19 20:16:55'),
(71, NULL, 3, 15, NULL, 23, 50.00, 40.00, '[]', 0, NULL, 'playing', '2025-11-20 05:19:15', '2025-11-20 05:19:16', '2025-11-19 20:19:16'),
(72, NULL, 3, 15, NULL, 23, 50.00, 40.00, '[]', 0, NULL, 'playing', '2025-11-20 05:20:35', '2025-11-20 05:20:35', '2025-11-19 20:20:35'),
(73, NULL, 2, 15, NULL, 57, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-20 05:40:58', '2025-11-20 05:40:58', '2025-11-19 20:40:58'),
(74, NULL, 3, 15, NULL, 24, 50.00, 80.00, '[]', 0, NULL, 'playing', '2025-11-21 03:01:19', '2025-11-21 03:01:20', '2025-11-20 18:01:20'),
(75, NULL, 3, 15, NULL, 24, 50.00, 80.00, '[]', 0, NULL, 'playing', '2025-11-21 03:01:20', '2025-11-21 03:01:20', '2025-11-20 18:01:20'),
(76, NULL, 2, 15, NULL, 27, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-21 03:14:37', '2025-11-21 03:14:37', '2025-11-20 18:14:37'),
(77, NULL, 2, 11, NULL, 26, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-21 14:37:57', '2025-11-21 14:37:57', '2025-11-21 05:37:57'),
(78, NULL, 2, 11, NULL, 39, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-21 14:40:32', '2025-11-21 14:40:32', '2025-11-21 05:40:32'),
(79, NULL, 2, 11, NULL, 39, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-21 14:40:37', '2025-11-21 14:40:37', '2025-11-21 05:40:37'),
(80, NULL, 2, 11, NULL, 39, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-21 14:40:43', '2025-11-21 14:40:43', '2025-11-21 05:40:43'),
(81, NULL, 2, 11, NULL, 13, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-21 14:50:27', '2025-11-21 14:50:27', '2025-11-21 05:50:27'),
(82, NULL, 2, 11, NULL, 7, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-24 23:40:20', '2025-11-24 23:40:20', '2025-11-24 14:40:20'),
(83, NULL, 2, 11, NULL, 7, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-24 23:40:27', '2025-11-24 23:40:27', '2025-11-24 14:40:27'),
(84, NULL, 2, 11, NULL, 7, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-24 23:41:51', '2025-11-24 23:41:51', '2025-11-24 14:41:51'),
(85, NULL, 3, 11, NULL, 43, 50.00, 40.00, '[]', 0, NULL, 'playing', '2025-11-25 00:06:23', '2025-11-25 00:06:23', '2025-11-24 15:06:23'),
(86, NULL, 2, 11, NULL, 7, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-25 03:10:33', '2025-11-25 03:10:36', '2025-11-24 18:10:36'),
(87, NULL, 2, 11, NULL, 57, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-25 03:13:15', '2025-11-25 03:13:15', '2025-11-24 18:13:15'),
(88, NULL, 2, 11, NULL, 57, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-25 03:13:19', '2025-11-25 03:13:19', '2025-11-24 18:13:19'),
(89, NULL, 2, 11, NULL, 57, 20.00, 32.00, '[]', 0, NULL, 'playing', '2025-11-25 03:15:16', '2025-11-25 03:15:16', '2025-11-24 18:15:16'),
(90, NULL, 2, 11, NULL, 24, 20.00, 16.00, '[]', 0, NULL, 'playing', '2025-11-25 04:04:13', '2025-11-25 04:04:13', '2025-11-24 19:04:13');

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
(64, 1, 0, 'B', 0, '2025-11-07 21:27:13', NULL, NULL, 'scheduled', NULL, '2025-11-07 12:27:12'),
(75, 4, 0, 'B', 1, '2025-11-25 01:06:02', NULL, NULL, 'scheduled', NULL, '2025-11-20 09:37:03'),
(88, 3, 0, 'B', 1, '2025-11-25 01:06:03', NULL, NULL, 'scheduled', NULL, '2025-11-24 07:09:31'),
(90, 2, 0, 'B', 1, '2025-11-25 01:06:03', NULL, NULL, 'scheduled', NULL, '2025-11-24 10:15:24');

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
(3, 2, 15, '{\"B\":[8,2,13,5,6],\"I\":[16,21,23,29,25],\"N\":[42,32,\"FREE\",35,41],\"G\":[55,49,46,52,60],\"O\":[65,71,63,61,68]}', 36, '[]', '[]', 'playing', '2025-11-07 14:53:42', '2025-11-07 14:53:42'),
(4, 2, 11, '{\"B\":[8,6,15,14,2],\"I\":[25,30,19,23,18],\"N\":[42,36,\"FREE\",44,34],\"G\":[58,46,54,49,55],\"O\":[64,74,71,73,62]}', 36, '[]', '[]', 'playing', '2025-11-19 19:13:46', '2025-11-19 19:13:46'),
(5, 3, 11, '{\"B\":[4,10,6,1,9],\"I\":[27,29,21,22,18],\"N\":[36,39,\"FREE\",32,38],\"G\":[60,57,59,46,47],\"O\":[67,64,73,70,66]}', 17, '[]', '[]', 'playing', '2025-11-19 19:39:37', '2025-11-19 19:39:37'),
(6, 3, 15, '{\"B\":[12,15,5,13,10],\"I\":[25,16,26,28,23],\"N\":[34,32,\"FREE\",33,35],\"G\":[51,48,49,53,54],\"O\":[61,69,71,64,74]}', 23, '[]', '[]', 'playing', '2025-11-19 20:19:15', '2025-11-19 20:19:15');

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
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL,
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `phone_number`, `otp_code`, `user_id`, `created_at`, `expires_at`, `used`) VALUES
(5, '0947006369', '371672', 19, '2025-11-22 05:53:52', '2025-11-22 05:58:52', 0);

-- --------------------------------------------------------

--
-- Table structure for table `pregenerated_cards`
--

CREATE TABLE `pregenerated_cards` (
  `id` int(11) NOT NULL,
  `card_number` int(11) NOT NULL COMMENT 'Card number from 1-150',
  `card_data` text NOT NULL COMMENT 'JSON data for the bingo card (B-I-N-G-O columns)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pregenerated_cards`
--

INSERT INTO `pregenerated_cards` (`id`, `card_number`, `card_data`, `created_at`, `updated_at`) VALUES
(1, 1, '{\"B\":[9,11,4,5,14],\"I\":[17,27,16,22,24],\"N\":[35,31,\"FREE\",37,43],\"G\":[56,49,52,47,58],\"O\":[71,75,74,63,72]}', '2025-11-12 04:01:07', '2025-11-12 04:01:07'),
(2, 2, '{\"B\":[11,2,9,4,13],\"I\":[16,28,18,26,23],\"N\":[38,39,\"FREE\",34,43],\"G\":[51,48,54,53,58],\"O\":[71,74,64,69,67]}', '2025-11-12 04:01:08', '2025-11-12 04:01:08'),
(3, 3, '{\"B\":[5,13,7,11,2],\"I\":[25,17,22,23,27],\"N\":[43,35,\"FREE\",45,41],\"G\":[46,55,49,57,48],\"O\":[67,71,72,75,63]}', '2025-11-12 04:01:08', '2025-11-12 04:01:08'),
(4, 4, '{\"B\":[2,10,9,14,7],\"I\":[26,24,17,18,20],\"N\":[33,44,\"FREE\",41,45],\"G\":[47,58,57,56,51],\"O\":[66,68,74,73,61]}', '2025-11-12 04:01:08', '2025-11-12 04:01:08'),
(5, 5, '{\"B\":[15,8,11,6,10],\"I\":[19,20,29,21,28],\"N\":[33,45,\"FREE\",36,35],\"G\":[58,55,46,52,59],\"O\":[64,66,65,70,61]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(6, 6, '{\"B\":[1,14,6,10,7],\"I\":[19,18,26,20,21],\"N\":[38,36,\"FREE\",40,32],\"G\":[46,55,60,54,47],\"O\":[71,69,73,74,68]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(7, 7, '{\"B\":[15,1,3,7,5],\"I\":[26,22,18,30,29],\"N\":[40,43,\"FREE\",44,31],\"G\":[46,56,51,49,48],\"O\":[64,68,74,69,67]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(8, 8, '{\"B\":[15,6,5,12,13],\"I\":[22,26,18,23,16],\"N\":[38,44,\"FREE\",35,37],\"G\":[51,46,54,55,58],\"O\":[74,65,67,63,61]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(9, 9, '{\"B\":[15,12,9,3,13],\"I\":[27,20,23,18,28],\"N\":[42,31,\"FREE\",39,32],\"G\":[56,58,52,49,54],\"O\":[61,66,68,64,63]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(10, 10, '{\"B\":[12,3,8,11,14],\"I\":[30,25,19,27,16],\"N\":[31,42,\"FREE\",35,43],\"G\":[51,47,59,56,46],\"O\":[65,63,75,74,62]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(11, 11, '{\"B\":[10,7,8,6,12],\"I\":[20,28,18,17,26],\"N\":[43,40,\"FREE\",37,45],\"G\":[58,48,57,46,50],\"O\":[66,67,72,70,68]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(12, 12, '{\"B\":[4,13,1,9,8],\"I\":[16,23,30,26,21],\"N\":[36,33,\"FREE\",40,45],\"G\":[57,51,55,59,56],\"O\":[75,71,63,65,70]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(13, 13, '{\"B\":[8,15,4,12,13],\"I\":[16,30,28,17,25],\"N\":[43,37,\"FREE\",38,31],\"G\":[59,49,51,46,58],\"O\":[75,69,74,63,71]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(14, 14, '{\"B\":[7,12,2,5,15],\"I\":[20,25,17,26,22],\"N\":[34,41,\"FREE\",33,32],\"G\":[48,52,49,56,57],\"O\":[73,61,63,71,75]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(15, 15, '{\"B\":[5,1,10,4,6],\"I\":[23,22,20,26,17],\"N\":[32,36,\"FREE\",43,42],\"G\":[57,48,56,59,47],\"O\":[74,67,63,61,70]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(16, 16, '{\"B\":[6,7,13,1,4],\"I\":[20,27,22,30,28],\"N\":[39,36,\"FREE\",34,35],\"G\":[55,48,59,47,51],\"O\":[72,66,67,68,74]}', '2025-11-12 04:01:09', '2025-11-12 04:01:09'),
(17, 17, '{\"B\":[4,10,6,1,9],\"I\":[27,29,21,22,18],\"N\":[36,39,\"FREE\",32,38],\"G\":[60,57,59,46,47],\"O\":[67,64,73,70,66]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(18, 18, '{\"B\":[15,2,9,1,10],\"I\":[30,29,24,26,27],\"N\":[34,45,\"FREE\",40,43],\"G\":[53,48,50,58,49],\"O\":[73,61,64,71,65]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(19, 19, '{\"B\":[10,8,7,1,6],\"I\":[23,27,25,28,18],\"N\":[42,44,\"FREE\",35,43],\"G\":[47,49,59,60,48],\"O\":[62,68,72,75,71]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(20, 20, '{\"B\":[3,4,7,8,6],\"I\":[26,24,28,29,20],\"N\":[32,43,\"FREE\",31,34],\"G\":[55,60,50,47,56],\"O\":[72,70,61,67,74]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(21, 21, '{\"B\":[12,2,11,7,5],\"I\":[16,26,20,23,25],\"N\":[40,32,\"FREE\",35,39],\"G\":[58,46,51,60,55],\"O\":[74,70,68,73,69]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(22, 22, '{\"B\":[14,2,4,1,3],\"I\":[28,23,17,16,18],\"N\":[38,39,\"FREE\",42,41],\"G\":[46,50,52,56,47],\"O\":[66,72,75,67,64]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(23, 23, '{\"B\":[12,15,5,13,10],\"I\":[25,16,26,28,23],\"N\":[34,32,\"FREE\",33,35],\"G\":[51,48,49,53,54],\"O\":[61,69,71,64,74]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(24, 24, '{\"B\":[2,1,13,15,9],\"I\":[24,23,22,21,28],\"N\":[31,43,\"FREE\",42,33],\"G\":[53,54,46,58,50],\"O\":[70,75,61,73,64]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(25, 25, '{\"B\":[12,13,8,9,2],\"I\":[21,27,23,28,17],\"N\":[34,31,\"FREE\",35,41],\"G\":[56,49,58,57,48],\"O\":[62,71,64,66,73]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(26, 26, '{\"B\":[7,13,15,8,3],\"I\":[17,25,22,26,30],\"N\":[39,32,\"FREE\",40,45],\"G\":[46,51,47,50,60],\"O\":[70,61,63,73,67]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(27, 27, '{\"B\":[8,4,3,10,5],\"I\":[18,29,23,30,27],\"N\":[32,42,\"FREE\",33,40],\"G\":[53,60,54,56,50],\"O\":[67,74,72,63,70]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(28, 28, '{\"B\":[2,8,3,5,14],\"I\":[23,28,20,17,22],\"N\":[32,40,\"FREE\",39,37],\"G\":[55,54,48,52,58],\"O\":[66,63,62,61,68]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(29, 29, '{\"B\":[10,8,1,11,2],\"I\":[28,26,18,27,24],\"N\":[39,40,\"FREE\",41,33],\"G\":[52,57,51,59,53],\"O\":[64,67,69,62,70]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(30, 30, '{\"B\":[2,9,6,11,7],\"I\":[27,28,29,24,17],\"N\":[34,45,\"FREE\",35,36],\"G\":[46,58,50,57,56],\"O\":[63,71,70,61,75]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(31, 31, '{\"B\":[8,10,5,1,9],\"I\":[22,27,28,29,25],\"N\":[32,40,\"FREE\",42,38],\"G\":[56,47,53,52,60],\"O\":[71,63,72,66,61]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(32, 32, '{\"B\":[8,2,3,7,11],\"I\":[21,19,18,30,23],\"N\":[42,40,\"FREE\",32,33],\"G\":[56,52,54,57,49],\"O\":[70,67,71,72,74]}', '2025-11-12 04:01:10', '2025-11-12 04:01:10'),
(33, 33, '{\"B\":[7,15,5,6,2],\"I\":[24,26,17,22,30],\"N\":[37,32,\"FREE\",40,41],\"G\":[55,47,49,51,52],\"O\":[74,75,68,64,73]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(34, 34, '{\"B\":[4,7,6,13,11],\"I\":[29,25,28,18,23],\"N\":[39,42,\"FREE\",35,40],\"G\":[53,52,48,49,46],\"O\":[63,70,72,66,61]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(35, 35, '{\"B\":[10,1,5,9,4],\"I\":[26,27,25,18,22],\"N\":[43,40,\"FREE\",34,35],\"G\":[52,56,59,60,54],\"O\":[70,62,61,69,67]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(36, 36, '{\"B\":[8,6,15,14,2],\"I\":[25,30,19,23,18],\"N\":[42,36,\"FREE\",44,34],\"G\":[58,46,54,49,55],\"O\":[64,74,71,73,62]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(37, 37, '{\"B\":[2,12,10,3,9],\"I\":[23,24,27,19,21],\"N\":[35,39,\"FREE\",34,40],\"G\":[56,46,51,57,58],\"O\":[61,74,75,62,71]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(38, 38, '{\"B\":[1,8,11,12,5],\"I\":[25,30,19,29,27],\"N\":[36,43,\"FREE\",44,31],\"G\":[53,52,46,47,48],\"O\":[74,62,73,61,63]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(39, 39, '{\"B\":[5,4,15,13,6],\"I\":[18,21,27,22,16],\"N\":[37,38,\"FREE\",45,33],\"G\":[51,56,59,58,47],\"O\":[66,71,69,64,74]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(40, 40, '{\"B\":[11,1,8,2,9],\"I\":[19,25,23,28,26],\"N\":[33,44,\"FREE\",45,41],\"G\":[51,53,52,46,60],\"O\":[68,66,73,62,70]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(41, 41, '{\"B\":[11,3,1,5,12],\"I\":[18,20,17,23,28],\"N\":[35,43,\"FREE\",39,36],\"G\":[53,58,50,51,59],\"O\":[67,73,64,66,63]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(42, 42, '{\"B\":[9,5,3,4,15],\"I\":[25,20,16,24,21],\"N\":[44,39,\"FREE\",41,43],\"G\":[46,55,51,54,47],\"O\":[69,74,64,65,68]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(43, 43, '{\"B\":[10,12,15,2,6],\"I\":[30,22,20,18,25],\"N\":[43,31,\"FREE\",40,34],\"G\":[49,57,58,47,51],\"O\":[72,62,73,70,64]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(44, 44, '{\"B\":[8,10,6,2,4],\"I\":[26,25,28,22,17],\"N\":[32,31,\"FREE\",45,44],\"G\":[47,49,54,60,53],\"O\":[61,66,73,75,62]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(45, 45, '{\"B\":[15,4,13,1,10],\"I\":[29,30,21,19,23],\"N\":[41,40,\"FREE\",43,36],\"G\":[49,60,46,51,55],\"O\":[61,71,64,63,67]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(46, 46, '{\"B\":[5,11,14,1,15],\"I\":[29,18,25,20,22],\"N\":[39,37,\"FREE\",41,35],\"G\":[51,57,53,49,52],\"O\":[68,74,61,73,75]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(47, 47, '{\"B\":[7,14,1,15,5],\"I\":[19,25,20,21,26],\"N\":[34,35,\"FREE\",42,41],\"G\":[56,46,53,51,57],\"O\":[72,73,64,71,68]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(48, 48, '{\"B\":[2,4,15,14,9],\"I\":[22,17,20,24,19],\"N\":[45,42,\"FREE\",31,34],\"G\":[52,58,49,50,57],\"O\":[67,61,71,73,65]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(49, 49, '{\"B\":[3,5,4,1,9],\"I\":[28,27,26,21,18],\"N\":[40,41,\"FREE\",44,32],\"G\":[51,59,52,49,56],\"O\":[65,68,69,67,71]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(50, 50, '{\"B\":[3,15,11,12,8],\"I\":[28,26,27,23,25],\"N\":[40,36,\"FREE\",43,31],\"G\":[56,52,49,59,47],\"O\":[74,71,69,75,72]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(51, 51, '{\"B\":[15,7,9,2,14],\"I\":[28,16,26,20,22],\"N\":[33,39,\"FREE\",32,38],\"G\":[58,57,50,55,54],\"O\":[61,67,74,63,68]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(52, 52, '{\"B\":[4,3,8,6,12],\"I\":[30,19,18,26,20],\"N\":[45,33,\"FREE\",35,44],\"G\":[60,52,51,59,48],\"O\":[69,73,75,65,74]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(53, 53, '{\"B\":[9,5,12,4,15],\"I\":[27,29,17,18,20],\"N\":[32,41,\"FREE\",35,40],\"G\":[55,53,52,57,59],\"O\":[63,61,72,67,75]}', '2025-11-12 04:01:11', '2025-11-12 04:01:11'),
(54, 54, '{\"B\":[4,6,11,7,3],\"I\":[17,23,28,19,29],\"N\":[32,33,\"FREE\",38,39],\"G\":[57,49,48,60,53],\"O\":[66,74,75,63,69]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(55, 55, '{\"B\":[12,9,13,7,6],\"I\":[20,16,29,17,26],\"N\":[31,35,\"FREE\",43,38],\"G\":[57,53,52,59,48],\"O\":[69,71,64,70,61]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(56, 56, '{\"B\":[13,15,6,1,10],\"I\":[17,22,20,29,25],\"N\":[38,44,\"FREE\",40,31],\"G\":[54,46,58,53,56],\"O\":[69,73,72,66,71]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(57, 57, '{\"B\":[13,11,5,9,10],\"I\":[16,30,22,25,23],\"N\":[45,33,\"FREE\",36,42],\"G\":[51,48,50,55,53],\"O\":[69,67,70,72,64]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(58, 58, '{\"B\":[14,13,6,12,2],\"I\":[20,30,24,19,23],\"N\":[38,31,\"FREE\",40,42],\"G\":[47,55,53,51,57],\"O\":[74,75,62,66,63]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(59, 59, '{\"B\":[10,7,9,14,3],\"I\":[30,20,23,21,24],\"N\":[38,36,\"FREE\",34,42],\"G\":[47,53,48,50,49],\"O\":[72,74,69,61,71]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(60, 60, '{\"B\":[4,8,7,9,5],\"I\":[29,23,26,19,25],\"N\":[31,38,\"FREE\",37,39],\"G\":[56,57,60,46,48],\"O\":[67,62,63,74,64]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(61, 61, '{\"B\":[13,9,6,3,5],\"I\":[16,20,24,30,17],\"N\":[37,41,\"FREE\",32,31],\"G\":[56,59,50,49,57],\"O\":[70,71,75,64,61]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(62, 62, '{\"B\":[1,9,13,8,4],\"I\":[17,23,22,26,24],\"N\":[36,42,\"FREE\",38,31],\"G\":[60,57,46,52,51],\"O\":[63,61,62,74,67]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(63, 63, '{\"B\":[3,6,9,13,7],\"I\":[16,26,28,24,27],\"N\":[31,42,\"FREE\",43,33],\"G\":[57,46,47,53,49],\"O\":[73,61,62,67,69]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(64, 64, '{\"B\":[8,6,14,2,1],\"I\":[22,28,26,29,25],\"N\":[44,31,\"FREE\",41,39],\"G\":[50,58,48,46,49],\"O\":[64,66,72,62,69]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(65, 65, '{\"B\":[1,11,2,8,4],\"I\":[26,17,18,22,21],\"N\":[40,39,\"FREE\",43,35],\"G\":[50,51,54,57,58],\"O\":[64,65,66,75,69]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(66, 66, '{\"B\":[15,2,8,13,5],\"I\":[28,27,21,17,29],\"N\":[39,37,\"FREE\",41,32],\"G\":[53,58,47,46,54],\"O\":[73,72,68,70,71]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(67, 67, '{\"B\":[12,13,3,6,5],\"I\":[23,16,29,17,25],\"N\":[34,35,\"FREE\",32,44],\"G\":[60,55,48,46,47],\"O\":[63,72,70,62,74]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(68, 68, '{\"B\":[8,2,10,5,11],\"I\":[23,19,16,21,22],\"N\":[31,35,\"FREE\",38,33],\"G\":[46,53,56,60,58],\"O\":[75,62,61,63,74]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(69, 69, '{\"B\":[7,12,1,6,2],\"I\":[30,26,16,22,19],\"N\":[40,33,\"FREE\",32,36],\"G\":[59,49,60,55,53],\"O\":[73,63,67,74,75]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(70, 70, '{\"B\":[5,7,6,15,2],\"I\":[24,16,22,28,20],\"N\":[40,31,\"FREE\",43,34],\"G\":[55,50,46,52,57],\"O\":[63,72,69,66,70]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(71, 71, '{\"B\":[13,12,5,15,3],\"I\":[16,22,19,30,27],\"N\":[43,35,\"FREE\",45,36],\"G\":[55,57,60,53,49],\"O\":[71,74,65,72,70]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(72, 72, '{\"B\":[11,14,6,8,2],\"I\":[20,28,26,24,18],\"N\":[34,36,\"FREE\",37,31],\"G\":[57,49,54,46,59],\"O\":[70,61,72,69,75]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(73, 73, '{\"B\":[11,1,6,10,7],\"I\":[22,24,25,26,19],\"N\":[43,36,\"FREE\",33,34],\"G\":[54,59,46,60,50],\"O\":[61,74,63,69,70]}', '2025-11-12 04:01:12', '2025-11-12 04:01:12'),
(74, 74, '{\"B\":[2,13,6,15,1],\"I\":[21,19,27,20,25],\"N\":[44,35,\"FREE\",34,45],\"G\":[51,59,46,47,56],\"O\":[71,65,61,74,72]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(75, 75, '{\"B\":[2,13,11,6,1],\"I\":[29,17,19,21,18],\"N\":[31,37,\"FREE\",32,34],\"G\":[54,57,49,48,47],\"O\":[73,74,69,68,65]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(76, 76, '{\"B\":[15,13,10,4,2],\"I\":[28,20,26,21,25],\"N\":[38,35,\"FREE\",43,42],\"G\":[60,56,46,47,55],\"O\":[73,65,72,71,66]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(77, 77, '{\"B\":[4,10,7,3,1],\"I\":[30,18,22,25,29],\"N\":[41,33,\"FREE\",40,45],\"G\":[52,57,49,60,51],\"O\":[71,66,61,74,75]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(78, 78, '{\"B\":[9,13,1,12,5],\"I\":[16,29,26,28,20],\"N\":[40,33,\"FREE\",34,44],\"G\":[48,57,56,58,60],\"O\":[61,71,72,70,64]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(79, 79, '{\"B\":[2,13,5,14,12],\"I\":[28,21,27,25,29],\"N\":[42,40,\"FREE\",32,36],\"G\":[46,60,49,52,47],\"O\":[63,72,75,73,68]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(80, 80, '{\"B\":[6,14,2,9,5],\"I\":[27,16,29,20,24],\"N\":[34,33,\"FREE\",44,45],\"G\":[56,60,52,59,48],\"O\":[65,70,64,73,74]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(81, 81, '{\"B\":[14,3,1,12,8],\"I\":[19,28,27,29,18],\"N\":[42,43,\"FREE\",33,41],\"G\":[50,48,55,60,58],\"O\":[74,65,70,66,67]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(82, 82, '{\"B\":[13,10,8,6,2],\"I\":[20,23,28,21,29],\"N\":[34,40,\"FREE\",41,43],\"G\":[50,59,46,60,49],\"O\":[62,69,63,71,74]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(83, 83, '{\"B\":[15,6,3,1,9],\"I\":[20,24,21,25,23],\"N\":[31,34,\"FREE\",40,37],\"G\":[58,54,52,48,57],\"O\":[75,71,64,65,70]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(84, 84, '{\"B\":[14,3,13,12,2],\"I\":[25,26,30,23,24],\"N\":[45,44,\"FREE\",31,34],\"G\":[47,59,52,54,57],\"O\":[62,64,63,75,70]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(85, 85, '{\"B\":[8,14,10,7,4],\"I\":[16,23,20,30,22],\"N\":[39,43,\"FREE\",32,38],\"G\":[48,59,47,55,57],\"O\":[65,68,69,64,71]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(86, 86, '{\"B\":[15,12,1,10,13],\"I\":[23,24,26,25,22],\"N\":[36,33,\"FREE\",42,45],\"G\":[56,57,52,54,46],\"O\":[63,61,74,64,75]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(87, 87, '{\"B\":[7,11,12,6,8],\"I\":[21,23,18,30,28],\"N\":[39,44,\"FREE\",35,34],\"G\":[58,46,51,50,54],\"O\":[66,69,70,64,65]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(88, 88, '{\"B\":[7,2,4,1,10],\"I\":[28,29,16,30,17],\"N\":[39,43,\"FREE\",35,33],\"G\":[46,56,60,53,51],\"O\":[61,63,62,65,69]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(89, 89, '{\"B\":[2,1,5,15,4],\"I\":[18,17,21,26,28],\"N\":[32,43,\"FREE\",41,45],\"G\":[54,58,59,60,48],\"O\":[73,67,70,69,65]}', '2025-11-12 04:01:13', '2025-11-12 04:01:13'),
(90, 90, '{\"B\":[8,15,14,10,5],\"I\":[19,29,22,18,17],\"N\":[36,41,\"FREE\",43,32],\"G\":[53,51,57,46,47],\"O\":[70,69,66,74,63]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(91, 91, '{\"B\":[15,3,5,8,9],\"I\":[19,28,27,23,30],\"N\":[34,35,\"FREE\",44,40],\"G\":[58,51,49,46,55],\"O\":[74,70,65,62,67]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(92, 92, '{\"B\":[3,13,12,2,6],\"I\":[21,27,18,26,29],\"N\":[33,45,\"FREE\",37,34],\"G\":[55,58,54,51,48],\"O\":[65,75,62,64,71]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(93, 93, '{\"B\":[6,10,14,13,3],\"I\":[16,22,28,25,19],\"N\":[33,39,\"FREE\",41,38],\"G\":[51,54,52,57,59],\"O\":[61,63,74,72,65]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(94, 94, '{\"B\":[8,9,6,10,4],\"I\":[21,19,25,20,27],\"N\":[45,39,\"FREE\",41,42],\"G\":[55,46,59,57,53],\"O\":[72,70,64,65,62]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(95, 95, '{\"B\":[1,6,3,4,9],\"I\":[24,21,26,16,27],\"N\":[34,42,\"FREE\",38,33],\"G\":[53,59,51,52,50],\"O\":[73,70,75,64,66]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(96, 96, '{\"B\":[1,11,5,13,14],\"I\":[24,29,27,22,18],\"N\":[41,32,\"FREE\",39,35],\"G\":[57,46,51,49,56],\"O\":[64,63,75,70,67]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(97, 97, '{\"B\":[13,15,1,9,2],\"I\":[19,29,22,27,18],\"N\":[32,31,\"FREE\",35,39],\"G\":[58,52,56,55,53],\"O\":[69,66,70,71,64]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(98, 98, '{\"B\":[4,6,11,9,14],\"I\":[28,29,22,19,16],\"N\":[33,32,\"FREE\",39,45],\"G\":[49,58,60,52,47],\"O\":[75,67,64,72,63]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(99, 99, '{\"B\":[11,5,14,9,4],\"I\":[18,19,20,23,27],\"N\":[32,42,\"FREE\",39,35],\"G\":[47,52,56,48,53],\"O\":[70,67,71,69,75]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(100, 100, '{\"B\":[7,12,6,14,5],\"I\":[30,26,28,24,20],\"N\":[36,43,\"FREE\",33,45],\"G\":[52,47,59,55,51],\"O\":[70,65,75,72,71]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(101, 101, '{\"B\":[14,2,15,7,13],\"I\":[30,18,24,28,21],\"N\":[40,34,\"FREE\",33,35],\"G\":[49,60,57,51,48],\"O\":[75,68,61,64,73]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(102, 102, '{\"B\":[3,7,11,2,1],\"I\":[17,16,26,30,19],\"N\":[42,41,\"FREE\",37,32],\"G\":[55,56,46,57,52],\"O\":[68,67,71,74,69]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(103, 103, '{\"B\":[14,6,1,8,15],\"I\":[20,28,22,21,29],\"N\":[32,34,\"FREE\",41,43],\"G\":[56,51,47,46,53],\"O\":[72,74,65,62,70]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(104, 104, '{\"B\":[10,4,14,11,13],\"I\":[16,28,22,19,18],\"N\":[45,34,\"FREE\",38,44],\"G\":[46,51,55,54,56],\"O\":[66,69,62,70,72]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(105, 105, '{\"B\":[2,8,10,1,11],\"I\":[28,20,19,23,18],\"N\":[40,33,\"FREE\",35,38],\"G\":[59,60,58,57,52],\"O\":[74,68,65,72,64]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(106, 106, '{\"B\":[6,10,3,9,4],\"I\":[21,25,17,23,19],\"N\":[31,43,\"FREE\",36,38],\"G\":[48,56,50,46,55],\"O\":[67,62,75,68,64]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(107, 107, '{\"B\":[15,12,1,13,14],\"I\":[29,27,28,26,18],\"N\":[31,34,\"FREE\",35,33],\"G\":[52,60,46,51,57],\"O\":[74,70,64,62,68]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(108, 108, '{\"B\":[10,5,7,11,2],\"I\":[21,26,16,17,28],\"N\":[31,36,\"FREE\",44,35],\"G\":[47,53,59,49,50],\"O\":[62,73,72,68,63]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(109, 109, '{\"B\":[2,4,8,5,6],\"I\":[20,30,23,27,22],\"N\":[35,34,\"FREE\",42,40],\"G\":[47,56,52,49,54],\"O\":[66,72,74,61,73]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(110, 110, '{\"B\":[7,12,3,4,11],\"I\":[22,28,18,23,27],\"N\":[32,41,\"FREE\",33,42],\"G\":[52,57,59,53,47],\"O\":[68,74,69,66,67]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(111, 111, '{\"B\":[7,9,13,2,6],\"I\":[21,29,20,26,30],\"N\":[40,41,\"FREE\",32,35],\"G\":[59,54,57,51,46],\"O\":[72,65,69,61,71]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(112, 112, '{\"B\":[11,4,5,9,14],\"I\":[29,26,22,23,28],\"N\":[40,31,\"FREE\",42,33],\"G\":[49,58,60,50,46],\"O\":[71,62,70,63,72]}', '2025-11-12 04:01:14', '2025-11-12 04:01:14'),
(113, 113, '{\"B\":[6,13,5,4,11],\"I\":[23,17,16,18,30],\"N\":[32,39,\"FREE\",41,45],\"G\":[58,59,48,49,56],\"O\":[67,68,74,64,73]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(114, 114, '{\"B\":[9,15,4,13,7],\"I\":[25,17,23,30,19],\"N\":[32,35,\"FREE\",43,41],\"G\":[60,50,57,59,51],\"O\":[61,68,64,71,67]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(115, 115, '{\"B\":[9,4,8,7,5],\"I\":[23,21,25,19,20],\"N\":[33,44,\"FREE\",32,37],\"G\":[52,56,57,53,50],\"O\":[67,70,65,64,75]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(116, 116, '{\"B\":[5,6,9,12,7],\"I\":[23,27,24,16,28],\"N\":[35,33,\"FREE\",38,36],\"G\":[54,55,60,47,53],\"O\":[75,64,65,69,62]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(117, 117, '{\"B\":[3,10,14,8,13],\"I\":[25,18,26,27,22],\"N\":[39,31,\"FREE\",42,45],\"G\":[50,57,58,49,52],\"O\":[72,71,63,68,61]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(118, 118, '{\"B\":[1,10,5,9,8],\"I\":[23,26,19,28,30],\"N\":[31,35,\"FREE\",33,44],\"G\":[50,47,56,48,58],\"O\":[66,74,73,72,65]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(119, 119, '{\"B\":[13,8,10,9,11],\"I\":[25,20,26,23,21],\"N\":[32,39,\"FREE\",35,38],\"G\":[49,52,48,53,47],\"O\":[75,63,66,65,67]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(120, 120, '{\"B\":[9,5,15,8,13],\"I\":[24,29,20,18,27],\"N\":[31,44,\"FREE\",40,32],\"G\":[52,59,47,48,51],\"O\":[73,71,65,63,61]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(121, 121, '{\"B\":[1,9,10,2,14],\"I\":[27,21,24,19,28],\"N\":[45,37,\"FREE\",36,44],\"G\":[54,58,48,55,60],\"O\":[72,64,70,75,68]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(122, 122, '{\"B\":[9,12,3,5,8],\"I\":[29,21,16,19,17],\"N\":[31,43,\"FREE\",40,39],\"G\":[52,48,59,50,47],\"O\":[64,72,70,67,69]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(123, 123, '{\"B\":[14,12,9,7,8],\"I\":[18,26,29,19,27],\"N\":[41,33,\"FREE\",43,40],\"G\":[59,48,58,46,51],\"O\":[65,68,70,67,72]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(124, 124, '{\"B\":[4,3,12,9,14],\"I\":[22,19,29,28,26],\"N\":[42,38,\"FREE\",33,45],\"G\":[52,60,51,55,59],\"O\":[63,65,75,61,67]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(125, 125, '{\"B\":[8,12,13,9,5],\"I\":[24,23,28,27,16],\"N\":[34,38,\"FREE\",42,32],\"G\":[59,56,47,48,49],\"O\":[71,70,61,65,62]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(126, 126, '{\"B\":[14,13,1,6,5],\"I\":[17,23,27,22,20],\"N\":[40,45,\"FREE\",41,38],\"G\":[54,49,52,51,50],\"O\":[74,69,62,64,67]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(127, 127, '{\"B\":[4,11,5,12,9],\"I\":[27,21,28,29,17],\"N\":[40,41,\"FREE\",36,42],\"G\":[60,57,54,49,59],\"O\":[70,74,62,71,75]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(128, 128, '{\"B\":[3,13,14,9,11],\"I\":[19,30,17,18,28],\"N\":[32,38,\"FREE\",43,34],\"G\":[56,51,48,54,52],\"O\":[63,75,71,61,62]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(129, 129, '{\"B\":[7,11,9,3,8],\"I\":[24,19,29,22,26],\"N\":[35,33,\"FREE\",39,31],\"G\":[52,59,54,48,56],\"O\":[67,69,75,62,66]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(130, 130, '{\"B\":[11,4,12,5,9],\"I\":[18,22,26,29,21],\"N\":[40,35,\"FREE\",39,31],\"G\":[57,49,47,60,55],\"O\":[69,71,68,70,74]}', '2025-11-12 04:01:15', '2025-11-12 04:01:15'),
(131, 131, '{\"B\":[14,3,7,4,10],\"I\":[21,24,18,29,22],\"N\":[33,37,\"FREE\",43,44],\"G\":[58,60,51,56,54],\"O\":[70,71,73,66,64]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(132, 132, '{\"B\":[14,8,1,7,6],\"I\":[17,24,30,18,23],\"N\":[34,41,\"FREE\",38,33],\"G\":[56,60,51,46,55],\"O\":[66,75,73,69,71]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(133, 133, '{\"B\":[3,8,10,11,4],\"I\":[27,28,16,25,30],\"N\":[33,45,\"FREE\",34,31],\"G\":[46,52,51,58,48],\"O\":[61,63,75,71,74]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(134, 134, '{\"B\":[10,9,5,13,2],\"I\":[20,23,25,21,24],\"N\":[44,40,\"FREE\",33,32],\"G\":[46,48,58,57,50],\"O\":[69,68,66,70,74]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(135, 135, '{\"B\":[15,9,12,1,3],\"I\":[22,29,20,27,30],\"N\":[42,44,\"FREE\",35,38],\"G\":[58,46,59,49,54],\"O\":[71,65,61,74,63]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(136, 136, '{\"B\":[5,15,4,2,9],\"I\":[25,26,30,20,18],\"N\":[33,35,\"FREE\",38,45],\"G\":[50,47,57,53,55],\"O\":[72,67,73,74,66]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(137, 137, '{\"B\":[4,6,5,11,7],\"I\":[19,29,18,26,17],\"N\":[33,35,\"FREE\",43,39],\"G\":[52,50,58,57,55],\"O\":[73,74,70,64,66]}', '2025-11-12 04:01:16', '2025-11-12 04:01:16'),
(138, 138, '{\"B\":[9,2,3,4,8],\"I\":[16,17,29,26,27],\"N\":[37,31,\"FREE\",43,38],\"G\":[47,55,50,53,48],\"O\":[66,63,75,67,62]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(139, 139, '{\"B\":[8,12,4,5,7],\"I\":[16,18,23,25,28],\"N\":[39,42,\"FREE\",35,38],\"G\":[54,57,53,58,49],\"O\":[65,63,75,62,61]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(140, 140, '{\"B\":[4,2,1,11,5],\"I\":[25,17,22,28,16],\"N\":[35,43,\"FREE\",39,36],\"G\":[47,54,49,46,53],\"O\":[70,64,62,71,63]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(141, 141, '{\"B\":[13,11,3,1,15],\"I\":[16,17,18,25,21],\"N\":[43,32,\"FREE\",45,35],\"G\":[58,52,55,60,56],\"O\":[71,65,73,68,70]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(142, 142, '{\"B\":[6,9,11,4,14],\"I\":[21,24,25,22,17],\"N\":[35,32,\"FREE\",39,34],\"G\":[49,56,58,57,60],\"O\":[66,67,62,63,69]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(143, 143, '{\"B\":[8,13,12,10,4],\"I\":[26,27,29,20,25],\"N\":[33,32,\"FREE\",36,38],\"G\":[47,54,46,53,60],\"O\":[74,68,61,64,72]}', '2025-11-12 04:01:17', '2025-11-12 04:01:17'),
(144, 144, '{\"B\":[13,3,15,1,11],\"I\":[21,18,28,22,19],\"N\":[45,33,\"FREE\",34,35],\"G\":[57,52,55,59,49],\"O\":[74,67,71,68,70]}', '2025-11-12 04:01:18', '2025-11-12 04:01:18'),
(145, 145, '{\"B\":[15,12,1,2,5],\"I\":[30,27,16,18,24],\"N\":[33,45,\"FREE\",37,32],\"G\":[52,54,58,56,49],\"O\":[69,70,72,62,67]}', '2025-11-12 04:01:18', '2025-11-12 04:01:18'),
(146, 146, '{\"B\":[7,12,13,4,1],\"I\":[16,17,24,28,29],\"N\":[44,42,\"FREE\",38,34],\"G\":[59,56,50,47,52],\"O\":[72,62,63,68,70]}', '2025-11-12 04:01:18', '2025-11-12 04:01:18'),
(147, 147, '{\"B\":[4,14,2,8,9],\"I\":[22,16,19,28,27],\"N\":[32,34,\"FREE\",43,45],\"G\":[54,48,47,59,53],\"O\":[61,62,71,73,66]}', '2025-11-12 04:01:18', '2025-11-12 04:01:18'),
(148, 148, '{\"B\":[2,3,7,15,13],\"I\":[26,19,18,28,27],\"N\":[39,37,\"FREE\",35,38],\"G\":[51,56,54,46,52],\"O\":[71,73,66,75,63]}', '2025-11-12 04:01:20', '2025-11-12 04:01:20'),
(149, 149, '{\"B\":[9,7,5,15,8],\"I\":[25,20,23,19,30],\"N\":[42,34,\"FREE\",43,39],\"G\":[46,51,55,50,57],\"O\":[65,67,73,62,74]}', '2025-11-12 04:01:20', '2025-11-12 04:01:20'),
(150, 150, '{\"B\":[10,4,8,3,7],\"I\":[27,23,29,18,21],\"N\":[34,45,\"FREE\",41,42],\"G\":[52,56,46,54,49],\"O\":[63,65,74,66,64]}', '2025-11-12 04:01:20', '2025-11-12 04:01:20');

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
(4, 1, 15, 0, 0, NULL, 0, '2025-11-07 06:47:27', '', '2025-11-07 06:47:27', '2025-11-07 06:47:42');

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
(4, 'maintenance_mode', 'true', 'Enable/disable maintenance mode', '2025-11-06 05:30:08', '2025-11-21 19:41:11'),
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
(7, 15, 12, '', 'completed', 400.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1762527135', '{\"description\":\"Admin credit\",\"balance_before\":\"400.00000000\",\"balance_after\":800}', '2025-11-07 06:52:15'),
(8, 11, 7, '', 'completed', 50.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763581146', '{\"description\":\"Admin debit\",\"balance_before\":\"1000.00000000\",\"balance_after\":950}', '2025-11-19 11:39:06'),
(9, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763581688', '{\"description\":\"Admin debit\",\"balance_before\":\"800.00000000\",\"balance_after\":780}', '2025-11-19 11:48:08'),
(10, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763583396', '{\"description\":\"Admin debit\",\"balance_before\":\"780.00000000\",\"balance_after\":760}', '2025-11-19 12:16:36'),
(11, 15, 12, '', 'completed', 50.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763583510', '{\"description\":\"Admin debit\",\"balance_before\":\"760.00000000\",\"balance_after\":710}', '2025-11-19 12:18:30'),
(12, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763584814', '{\"description\":\"Admin debit\",\"balance_before\":\"710.00000000\",\"balance_after\":690}', '2025-11-19 12:40:14'),
(13, 19, 14, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-6998792808', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-19 14:59:46'),
(14, 20, 15, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-586701693', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-19 23:44:59'),
(15, 21, 16, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-531213816', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-19 23:47:57'),
(16, 22, 17, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-1250978295', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-20 00:02:41'),
(17, 23, 18, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-1375655539', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-20 05:24:12'),
(18, 23, 18, '', 'completed', 70.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-CREDIT-1763659054', '{\"description\":\"Admin credit\",\"balance_before\":\"20.00000000\",\"balance_after\":90}', '2025-11-20 09:17:34'),
(19, 15, 12, '', 'completed', 50.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763659932', '{\"description\":\"Admin debit\",\"balance_before\":\"690.00000000\",\"balance_after\":640}', '2025-11-20 09:32:12'),
(20, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763662358', '{\"description\":\"Admin debit\",\"balance_before\":\"640.00000000\",\"balance_after\":620}', '2025-11-20 10:12:38'),
(21, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763662383', '{\"description\":\"Admin debit\",\"balance_before\":\"620.00000000\",\"balance_after\":600}', '2025-11-20 10:13:03'),
(22, 15, 12, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763662457', '{\"description\":\"Admin debit\",\"balance_before\":\"600.00000000\",\"balance_after\":580}', '2025-11-20 10:14:17'),
(23, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763703439', '{\"description\":\"Admin debit\",\"balance_before\":\"950.00000000\",\"balance_after\":930}', '2025-11-20 21:37:19'),
(24, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763703590', '{\"description\":\"Admin debit\",\"balance_before\":\"930.00000000\",\"balance_after\":910}', '2025-11-20 21:39:50'),
(25, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763704217', '{\"description\":\"Admin debit\",\"balance_before\":\"910.00000000\",\"balance_after\":890}', '2025-11-20 21:50:17'),
(26, 24, 19, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-6776654968', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-20 22:22:28'),
(27, 25, 20, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-8319441468', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-20 22:53:37'),
(29, 27, 22, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-8313631230', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-22 00:40:44'),
(30, 28, 23, 'deposit', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'BONUS-6459094577', '{\"description\": \"Welcome bonus for Telegram registration\", \"source\": \"telegram_bot\"}', '2025-11-24 04:48:57'),
(31, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763995195', '{\"description\":\"Admin debit\",\"balance_before\":\"890.00000000\",\"balance_after\":870}', '2025-11-24 06:39:55'),
(32, 11, 7, '', 'completed', 50.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1763996774', '{\"description\":\"Admin debit\",\"balance_before\":\"870.00000000\",\"balance_after\":820}', '2025-11-24 07:06:14'),
(33, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1764007989', '{\"description\":\"Admin debit\",\"balance_before\":\"820.00000000\",\"balance_after\":800}', '2025-11-24 10:13:10'),
(34, 11, 7, '', 'completed', 20.00000000, 'ETB', NULL, NULL, NULL, 'ADMIN-DEBIT-1764011047', '{\"description\":\"Admin debit\",\"balance_before\":\"800.00000000\",\"balance_after\":780}', '2025-11-24 11:04:07');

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
  `telegram_id` bigint(20) UNSIGNED DEFAULT NULL,
  `role` enum('player','moderator','admin','superadmin') NOT NULL DEFAULT 'player',
  `status` enum('active','suspended','deleted') NOT NULL DEFAULT 'active',
  `avatar_url` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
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

INSERT INTO `users` (`id`, `uuid`, `username`, `email`, `password_hash`, `telegram_id`, `role`, `status`, `avatar_url`, `phone`, `full_name`, `country`, `language`, `birthdate`, `signup_ip`, `last_login_at`, `is_verified`, `referral_code`, `referred_by_user_id`, `referral_is_affiliate`, `created_at`, `updated_at`, `is_active`, `is_banned`, `last_login_ip`) VALUES
(1, '00000000-0000-0000-0000-000000000001', 'admin', 'admin@example.com', '$2y$10$oOTIn0tPudwAcM4Swwe.MunK8Dz94xmDqbjxEL5DVJyMqC2JrtNQK', NULL, 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'ADMINREF', NULL, 1, '2025-11-03 16:36:32', '2025-11-19 21:28:32', 1, 0, NULL),
(2, '00000000-0000-0000-0000-000000000002', 'alice', 'alice@example.com', '$2y$10$1Y3v7kYzK2XWQ2hL0y6k9u0YqP1G2nE6z8bE6iD5x9yZ0a1b2c3d4', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'ALICEREF', NULL, 0, '2025-11-03 16:36:32', '2025-11-03 16:36:32', 1, 0, NULL),
(3, '00000000-0000-0000-0000-000000000003', 'bob', 'bob@example.com', '$2y$10$8N5l6rPsJ7cU9vQ1z0yHpeuO8YlYwqZb0fVv1cD2e3F4g5H6j7kLm', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 'BOBREF', 2, 0, '2025-11-03 16:36:32', '2025-11-03 07:36:46', 1, 0, NULL),
(4, '', 'cherean12', 'chereandeveloper@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '', NULL, 0, '2025-11-05 12:43:24', '2025-11-06 09:07:02', 1, 0, NULL),
(7, '86b21c85-955f-490f-b621-7dc65f235951', 'befikirsh', 'chereandeveloper1@gmail.com', '$2y$10$0a40w1LdnDZjJt7w5Qkvt.gK/rX3kc4fVgz5L/3rrsHQQHBb1ZMWG', NULL, 'superadmin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'AE3B9017', NULL, 0, '2025-11-06 02:00:25', '2025-11-06 09:14:57', 1, 0, NULL),
(9, 'a5659861-bb14-11f0-9e9f-e2ab259f8dc1', 'moderator1', 'moderator1@netsabingo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'moderator', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'MOD001', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(11, 'a56b751f-bb14-11f0-9e9f-e2ab259f8dc1', 'player1', 'player1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER001', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(12, 'a56b9010-bb14-11f0-9e9f-e2ab259f8dc1', 'player2', 'player2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER002', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(13, 'a56b9249-bb14-11f0-9e9f-e2ab259f8dc1', 'player3', 'player3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'PLAYER003', NULL, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39', 1, 0, NULL),
(14, '0985f13d-68a1-441c-bc5a-599e41ccdabb', 'abuye', 'abuye@gmail.com', '$2y$10$rhsGmHixyD4OQVOtI1yy6O630bsO8Qd8ecPI372JkyC1IF8a7wyAe', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '0AE93FA7', NULL, 0, '2025-11-06 10:08:04', '2025-11-06 10:08:04', 1, 0, NULL),
(15, 'fd1e3e75-8096-4f71-a121-2eefca6bd515', 'newyene', 'newyene@gmail.com', '$2y$10$bN6QT7p3pXqh/zRUSi2qXOQmuY8hewY4WzH5l/3VMMwtB3wNsBMee', NULL, 'admin', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2986140F', NULL, 0, '2025-11-06 12:08:28', '2025-11-06 12:09:32', 1, 0, NULL),
(16, '2874a65f-5f28-4123-8edd-596071988f0c', 'man', 'man@gmail.com', '$2y$10$abFY5LoAE.naKZlUT3iQgO89Nw4H5akEoCTLmahu2HAttVMFbHLeG', NULL, 'player', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '94F77AEA', NULL, 0, '2025-11-06 21:04:09', '2025-11-06 21:04:09', 1, 0, NULL),
(19, '018c4e30-2e91-48ae-a471-c08ea76cbc60', 'tg_6998792808', 'telegram_6998792808@temp.local', '$2b$10$tCO00HIfdwpVgsJnweionuOWEgxvsj.UgGY8vnfYryfDb7Njgp98G', 6998792808, 'admin', 'active', NULL, '0947006369', 'Ĉĥêřîňêť', NULL, NULL, NULL, NULL, NULL, 0, '43D6EBBB', NULL, 0, '2025-11-19 14:59:46', '2025-11-24 04:37:33', 1, 0, NULL),
(20, '2e9277e2-29fb-4942-9813-51869354e93f', 'tg_586701693', 'telegram_586701693@temp.local', '$2b$10$.3/Cvl2QFnvU2ISqeyrh/.Kl8XQ6LilfCsVK.qFpCmlf1BjHSayF.', 586701693, 'player', 'active', NULL, '0953247788', 'Brøøk', NULL, NULL, NULL, NULL, NULL, 0, 'C99EBE52', NULL, 0, '2025-11-19 23:44:59', '2025-11-22 02:59:41', 1, 0, NULL),
(21, '4b47a7de-06f0-4c8c-bf15-c62a86a1db1c', 'tg_531213816', 'telegram_531213816@temp.local', '453d0fa0b8f0c5647b9e522f73695bb0cc2753317f1d124529e839ea415e9ed6', 531213816, 'player', 'active', NULL, '251904930505', '𝓫𝓲𝓼𝓻𝓪𝓽', NULL, NULL, NULL, NULL, NULL, 0, 'A5C068B4', NULL, 0, '2025-11-19 23:47:57', '2025-11-19 23:56:47', 1, 0, NULL),
(22, 'dd2b503f-1139-44f6-ad90-678f4101bf92', 'tg_1250978295', 'telegram_1250978295@temp.local', 'd57687bb902336026af61b8b9d2ada9ac4aabef649289dda291ad56e7ec17c70', 1250978295, 'player', 'active', NULL, '251924553929', 'Henok', NULL, NULL, NULL, NULL, NULL, 0, '783E1D4B', NULL, 0, '2025-11-20 00:02:41', '2025-11-20 22:49:02', 1, 0, NULL),
(23, '883cff6d-5604-450e-8dee-53a828f0db32', 'tg_1375655539', 'telegram_1375655539@temp.local', '$argon2id$v=19$m=65536,t=4,p=1$cTczakxnTGRydTZ0cFI2Qw$NXnPQnFYkGAOCP1revAl0rFzRGb1EJd76qJbaZRx/0g', 1375655539, 'player', 'active', NULL, '251941772913', 'Mela Beiko', NULL, NULL, NULL, NULL, NULL, 0, 'F99356B2', NULL, 0, '2025-11-20 05:24:11', '2025-11-20 09:17:10', 1, 0, NULL),
(24, '4ff36204-7530-421b-baf7-fe601bfe13a1', 'tg_6776654968', 'telegram_6776654968@temp.local', '$2b$10$kAMosyXyzITPTHS4Q5Vj4OUe6TY7nWn1s3e5r/ejg2dHdb2f670V2', 6776654968, 'player', 'active', NULL, '0987948106', 'Shady', NULL, NULL, NULL, NULL, NULL, 0, '3CDA66C1', NULL, 0, '2025-11-20 22:22:28', '2025-11-22 02:58:11', 1, 0, NULL),
(25, '517bb882-055c-4ff7-9dc2-0ef7aa30f2c3', 'tg_8319441468', 'telegram_8319441468@temp.local', 'ee89be07ac349a6cb1b38451fbb12271f3b626cce215cfa2fe6e16ced8a0859e', 8319441468, 'player', 'active', NULL, '251924244669', 'Gech Samual', NULL, NULL, NULL, NULL, NULL, 0, '365CB556', NULL, 0, '2025-11-20 22:53:37', '2025-11-20 22:53:37', 1, 0, NULL),
(27, 'b51bb1fe-e968-49bb-a8e4-dea0449c1de4', '0951518794', 'telegram_8313631230@temp.local', '$2b$10$/oHgc2Y5qNIb0ZXMTgpk2ujH3Q17XKz9qdo.o7LXiifdM0tXRVCkq', 8313631230, 'player', 'active', NULL, '0951518794', 'Setota Selesh', NULL, NULL, NULL, NULL, NULL, 0, '5E2A40DF', NULL, 0, '2025-11-22 00:40:44', '2025-11-22 00:43:35', 1, 0, NULL),
(28, 'da0606c6-1710-40c5-bcd3-480434fdddee', '0984891542', 'telegram_6459094577@temp.local', '$2b$10$QRezLswwfWPdJ1WSrKHRl.5CYOP2i9jPLC7Hp9Feq/Hzq9XiFO3TG', 6459094577, 'player', 'active', NULL, '0984891542', 'NATIOPIA', NULL, NULL, NULL, NULL, NULL, 0, '18DF8365', NULL, 0, '2025-11-24 04:48:57', '2025-11-24 04:48:57', 1, 0, NULL);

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

--
-- Dumping data for table `user_activities`
--

INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `description`, `ip_address`, `user_agent`, `meta_json`, `created_at`) VALUES
(1, 11, 'login', 'User logged in successfully', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"login_method\":\"standard\",\"remember_me\":\"no\",\"page\":\"\\/website\\/netsabingo\\/login.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-19 20:09:08\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:08'),
(2, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579349.610137,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-19 20:09:09\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:09'),
(3, 11, 'login', 'User logged in successfully', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"login_method\":\"standard\",\"remember_me\":\"no\",\"page\":\"\\/website\\/netsabingo\\/login.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-19 20:09:10\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:10'),
(4, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579350.742915,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-19 20:09:10\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:10'),
(5, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579361.555876,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:09:21\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:21'),
(6, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763579368.868947,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 20:09:28\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:09:28'),
(7, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579420.550335,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-19 20:10:20\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:10:20'),
(8, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763579578.352,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 20:12:58\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:12:58'),
(9, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=22&time=45\",\"load_time\":1763579583.740707,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=22&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-19 20:13:03\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:03'),
(10, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=22\",\"load_time\":1763579591.448535,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=22\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=22&time=45\",\"timestamp\":\"2025-11-19 20:13:11\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:11'),
(11, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=36&time=45\",\"load_time\":1763579603.758212,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=36&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 20:13:23\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:23'),
(12, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=36\",\"load_time\":1763579613.055179,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=36\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=36&time=45\",\"timestamp\":\"2025-11-19 20:13:33\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:33'),
(13, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579625.599666,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 20:13:45\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:45'),
(14, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579633.696897,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 20:13:53\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:13:53'),
(15, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579774.579514,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 20:16:14\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:14'),
(16, 11, 'page_view', 'Viewed page: leaderboard.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"leaderboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579788.398502,\"page\":\"\\/website\\/netsabingo\\/leaderboard.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:16:28\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:28'),
(17, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579792.194883,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/leaderboard.php\",\"timestamp\":\"2025-11-19 20:16:32\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:32'),
(18, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579796.738184,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 20:16:36\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:36'),
(19, 11, 'page_view', 'Viewed page: contact.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"contact.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579799.530613,\"page\":\"\\/website\\/netsabingo\\/contact.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:16:39\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:39'),
(20, 11, 'page_view', 'Viewed page: contact.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"contact.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579805.727598,\"page\":\"\\/website\\/netsabingo\\/contact.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:16:45\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:45'),
(21, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579816.962731,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-19 20:16:56\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:56'),
(22, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579819.603997,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:16:59\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:16:59'),
(23, 11, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579832.063964,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:17:12\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:17:12'),
(24, 11, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579839.310404,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-19 20:17:19\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:17:19'),
(25, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763579848.003324,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-19 20:17:28\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:17:28'),
(26, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581113.211753,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:38:33\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:38:33'),
(27, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581117.861432,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:38:37\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:38:37'),
(28, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763581124.793017,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 20:38:44\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:38:44'),
(29, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=17&time=45\",\"load_time\":1763581131.320492,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=17&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-19 20:38:51\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:38:51'),
(30, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=17&deducted=50\",\"load_time\":1763581146.38781,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=17&deducted=50\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=17&time=45\",\"timestamp\":\"2025-11-19 20:39:06\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:39:06'),
(31, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581177.866024,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 20:39:37\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:39:37'),
(32, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581411.096886,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 20:43:31\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 11:43:31'),
(33, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581604.805615,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-19 20:46:44\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:46:44'),
(34, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581646.817841,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-19 20:47:26\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:47:26'),
(35, 15, 'page_view', 'Viewed page: users.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"users.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581662.242051,\"page\":\"\\/website\\/netsabingo\\/admin\\/users.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"timestamp\":\"2025-11-19 20:47:42\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:47:42'),
(36, 15, 'page_view', 'Viewed page: users.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"users.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581690.266747,\"page\":\"\\/website\\/netsabingo\\/admin\\/users.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-19 20:48:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:48:10'),
(37, 15, 'page_view', 'Viewed page: transactions.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"transactions.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581699.579783,\"page\":\"\\/website\\/netsabingo\\/admin\\/transactions.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-19 20:48:19\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:48:20'),
(38, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763581790.781896,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/card-confirmations.php\",\"timestamp\":\"2025-11-19 20:49:50\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:49:50'),
(39, 15, 'page_view', 'Viewed page: settings.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"settings.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763582160.798814,\"page\":\"\\/website\\/netsabingo\\/admin\\/settings.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/fees.php\",\"timestamp\":\"2025-11-19 20:56:00\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:56:00'),
(40, 15, 'page_view', 'Viewed page: users.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"users.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763582199.976838,\"page\":\"\\/website\\/netsabingo\\/admin\\/users.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/settings.php\",\"timestamp\":\"2025-11-19 20:56:39\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:56:40'),
(41, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763582226.493761,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-19 20:57:06\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:57:06'),
(42, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763582243.168992,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-19 20:57:23\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:57:23'),
(43, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763582246.532022,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-19 20:57:26\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 11:57:26'),
(44, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763583381.902523,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 21:16:21\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 12:16:21'),
(45, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=22&time=45\",\"load_time\":1763583389.521096,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=22&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-19 21:16:29\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 12:16:29'),
(46, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=22&deducted=20\",\"load_time\":1763583397.054021,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=22&deducted=20\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=22&time=45\",\"timestamp\":\"2025-11-19 21:16:37\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 12:16:37'),
(47, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583406.539595,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 21:16:46\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-19 12:16:46'),
(48, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583415.068002,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 21:16:55\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:16:55'),
(49, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583484.69308,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 21:18:04\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:04'),
(50, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763583488.701521,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 21:18:08\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:08'),
(51, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=115&time=45\",\"load_time\":1763583498.527584,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=115&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-19 21:18:18\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:18'),
(52, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583501.615588,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=115&time=45\",\"timestamp\":\"2025-11-19 21:18:21\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:21'),
(53, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=23&time=45\",\"load_time\":1763583504.814789,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=23&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 21:18:24\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:24'),
(54, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=23&deducted=50\",\"load_time\":1763583510.680156,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=23&deducted=50\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=23&time=45\",\"timestamp\":\"2025-11-19 21:18:30\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:18:30'),
(55, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583554.149067,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 21:19:14\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-19 12:19:14'),
(56, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583635.361252,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 21:20:35\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:20:35'),
(57, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583657.92301,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 21:20:57\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:20:57'),
(58, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763583659.715684,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 21:20:59\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:20:59'),
(59, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763584801.020287,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-19 21:40:01\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:40:02'),
(60, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=57&time=45\",\"load_time\":1763584807.90927,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-19 21:40:07\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:40:07'),
(61, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=57&deducted=20\",\"load_time\":1763584814.82306,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=57&deducted=20\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"timestamp\":\"2025-11-19 21:40:14\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:40:14'),
(62, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763584858.112153,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-19 21:40:58\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:40:58'),
(63, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; SM-G998B Build/PPR1.180610.011) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763585073.36657,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-19 21:44:34\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-19 12:44:34'),
(64, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763642662.0736,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-20 13:44:22\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 04:44:22'),
(65, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763642683.313334,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"timestamp\":\"2025-11-20 13:44:43\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 04:44:43'),
(66, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763642707.309392,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 13:45:07\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 04:45:07'),
(67, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763642717.735207,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 13:45:17\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 04:45:17'),
(68, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763642725.943876,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 13:45:25\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 04:45:25'),
(69, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763650405.420549,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 15:53:25\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 06:53:25'),
(70, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763650471.715861,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-20 15:54:31\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 06:54:31'),
(71, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763650713.997905,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-20 15:58:34\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 06:58:34'),
(72, 15, 'page_view', 'Viewed page: home', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763650891.753953,\"page\":\"\\/website\\/netsabingo\\/home\",\"referrer\":\"\",\"timestamp\":\"2025-11-20 16:01:31\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 07:01:31'),
(73, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763655093.173801,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home\",\"timestamp\":\"2025-11-20 17:11:33\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 08:11:33'),
(74, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763655096.408454,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 17:11:36\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 08:11:36'),
(75, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763655104.71086,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 17:11:44\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 08:11:44'),
(76, 15, 'page_view', 'Viewed page: wallet.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"wallet.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763655114.708657,\"page\":\"\\/website\\/netsabingo\\/wallet.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-20 17:11:54\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 08:11:54'),
(77, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763658972.719753,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-20 18:16:12\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:16:12'),
(78, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763658977.823405,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"timestamp\":\"2025-11-20 18:16:17\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:16:18'),
(79, 15, 'page_view', 'Viewed page: users.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"users.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763658997.605038,\"page\":\"\\/website\\/netsabingo\\/admin\\/users.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"timestamp\":\"2025-11-20 18:16:37\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:16:37'),
(80, 15, 'page_view', 'Viewed page: users.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"users.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659056.453096,\"page\":\"\\/website\\/netsabingo\\/admin\\/users.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-20 18:17:36\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:17:36'),
(81, 15, 'page_view', 'Viewed page: dashboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"dashboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659913.047252,\"page\":\"\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/users.php\",\"timestamp\":\"2025-11-20 18:31:53\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:31:53'),
(82, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659917.633975,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/admin\\/dashboard.php\",\"timestamp\":\"2025-11-20 18:31:57\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:31:57'),
(83, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659920.21654,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:32:00\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:00'),
(84, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659922.103044,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:32:02\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:02');
INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `description`, `ip_address`, `user_agent`, `meta_json`, `created_at`) VALUES
(85, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763659926.383892,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 18:32:06\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:06'),
(86, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=80&number=24&time=45\",\"load_time\":1763659929.478914,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=80&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-20 18:32:09\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:09'),
(87, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=24&deducted=50\",\"load_time\":1763659933.611011,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=24&deducted=50\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=80&number=24&time=45\",\"timestamp\":\"2025-11-20 18:32:13\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:13'),
(88, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763659938.041384,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 18:32:18\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:32:18'),
(89, 15, 'page_view', 'Viewed page: history.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"history.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660007.749705,\"page\":\"\\/website\\/netsabingo\\/history.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/wallet.php\",\"timestamp\":\"2025-11-20 18:33:27\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:33:27'),
(90, 15, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660034.674924,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/history.php\",\"timestamp\":\"2025-11-20 18:33:54\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:33:54'),
(91, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660043.864348,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-20 18:34:03\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:34:03'),
(92, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660050.14582,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:34:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:34:10'),
(93, 15, 'page_view', 'Viewed page: leaderboard.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"leaderboard.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660057.892123,\"page\":\"\\/website\\/netsabingo\\/leaderboard.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:34:17\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:34:18'),
(94, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660063.498779,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/leaderboard.php\",\"timestamp\":\"2025-11-20 18:34:23\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:34:23'),
(95, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660068.445055,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:34:28\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:34:28'),
(96, 15, 'page_view', 'Viewed page: history.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"history.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660115.597857,\"page\":\"\\/website\\/netsabingo\\/history.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:35:15\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:35:15'),
(97, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660124.037262,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/history.php\",\"timestamp\":\"2025-11-20 18:35:24\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 09:35:24'),
(98, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660128.196675,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:35:28\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:35:28'),
(99, 15, 'page_view', 'Viewed page: history.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"history.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660142.257454,\"page\":\"\\/website\\/netsabingo\\/history.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:35:42\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:35:42'),
(100, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660157.758446,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/history.php\",\"timestamp\":\"2025-11-20 18:35:57\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:35:57'),
(101, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660164.386195,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:36:04\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:36:04'),
(102, 15, 'page_view', 'Viewed page: history.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"history.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660198.999276,\"page\":\"\\/website\\/netsabingo\\/history.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:36:39\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:36:39'),
(103, 15, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660209.063083,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/history.php\",\"timestamp\":\"2025-11-20 18:36:49\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:36:49'),
(104, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660215.468754,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-20 18:36:55\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:36:55'),
(105, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660220.734697,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:37:00\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:37:00'),
(106, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=4\",\"load_time\":1763660223.885014,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=4\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 18:37:03\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:37:03'),
(107, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660229.528202,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=4\",\"timestamp\":\"2025-11-20 18:37:09\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:37:09'),
(108, 15, 'page_view', 'Viewed page: wallet.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"wallet.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660234.106299,\"page\":\"\\/website\\/netsabingo\\/wallet.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:37:14\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:37:14'),
(109, 15, 'page_view', 'Viewed page: history-new.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"history-new.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660264.438421,\"page\":\"\\/website\\/netsabingo\\/history-new.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/wallet.php\",\"timestamp\":\"2025-11-20 18:37:44\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:37:44'),
(110, 15, 'page_view', 'Viewed page: wallet.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"wallet.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660292.723707,\"page\":\"\\/website\\/netsabingo\\/wallet.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:38:12\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:38:12'),
(111, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660341.445574,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/wallet.php\",\"timestamp\":\"2025-11-20 18:39:01\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:39:01'),
(112, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660346.763069,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/history.php\",\"timestamp\":\"2025-11-20 18:39:06\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:39:06'),
(113, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660348.312227,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:39:08\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:39:08'),
(114, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.0.1 Safari/605.1.15', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660360.884736,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:39:20\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:39:20'),
(115, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.0.1 Safari/605.1.15', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763660368.386871,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 18:39:28\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 09:39:28'),
(116, 15, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661599.184469,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 18:59:59\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 09:59:59'),
(117, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661610.344532,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-20 19:00:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:00:10'),
(118, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661624.28177,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 19:00:24\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:00:24'),
(119, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763661639.447979,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:00:39\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:00:39'),
(120, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=80&number=26&time=45\",\"load_time\":1763661648.167714,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=80&number=26&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-20 19:00:48\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:00:48'),
(121, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661655.751591,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=80&number=26&time=45\",\"timestamp\":\"2025-11-20 19:00:55\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:00:55'),
(122, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661679.536004,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:01:19\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:01:19'),
(123, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763661680.18144,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:01:20\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:01:20'),
(124, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662310.39023,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-20 19:11:50\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:11:50'),
(125, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763662317.694573,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:11:57\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:11:57'),
(126, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662323.331744,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 19:12:03\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:03'),
(127, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662338.830966,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 19:12:18\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:18'),
(128, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763662348.574944,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:12:28\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:28'),
(129, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=43&time=45\",\"load_time\":1763662353.155011,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=43&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 19:12:33\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:33'),
(130, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=43&deducted=20\",\"load_time\":1763662358.949087,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=43&deducted=20\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=43&time=45\",\"timestamp\":\"2025-11-20 19:12:38\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:38'),
(131, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662363.899464,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:12:43\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:43'),
(132, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763662372.507725,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:12:52\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:52'),
(133, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=14&time=45\",\"load_time\":1763662379.298149,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=14&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 19:12:59\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:12:59'),
(134, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=14&deducted=20\",\"load_time\":1763662384.34451,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=14&deducted=20\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=14&time=45\",\"timestamp\":\"2025-11-20 19:13:04\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:04'),
(135, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662418.063954,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:13:38\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:38'),
(136, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763662418.166224,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:13:38\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:38'),
(137, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662422.034564,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 19:13:42\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:42'),
(138, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763662429.59785,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:13:49\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:49'),
(139, 15, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=27&time=45\",\"load_time\":1763662433.941584,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=27&time=45\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-20 19:13:53\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:13:53'),
(140, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=27&deducted=20\",\"load_time\":1763662457.476273,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=27&deducted=20\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=27&time=45\",\"timestamp\":\"2025-11-20 19:14:17\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:14:17'),
(141, 15, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662476.984682,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-20 19:14:36\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:14:37'),
(142, 15, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662679.928576,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-20 19:17:59\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:17:59'),
(143, 15, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763662689.348633,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-20 19:18:09\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:18:09'),
(144, 15, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662700.82498,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-20 19:18:20\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:18:20'),
(145, 15, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662709.310353,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-20 19:18:29\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:18:29'),
(146, 15, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763662724.486756,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"https:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-20 19:18:44\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 10:18:44'),
(147, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763699587.677309,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login\",\"timestamp\":\"2025-11-21 05:33:07\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 20:33:07'),
(148, 11, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763699595.606417,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-21 05:33:15\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 20:33:15'),
(149, 11, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763699824.385679,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-21 05:37:04\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 20:37:04'),
(150, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703416.129437,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/referrals.php\",\"timestamp\":\"2025-11-21 06:36:56\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:36:56'),
(151, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703421.6846,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-21 06:37:01\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:37:01'),
(152, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763703429.283885,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-21 06:37:09\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:37:09'),
(153, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=26&time=45\",\"load_time\":1763703434.589826,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=26&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-21 06:37:14\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:37:14'),
(154, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=26&deducted=20\",\"load_time\":1763703440.419924,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=26&deducted=20\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=26&time=45\",\"timestamp\":\"2025-11-21 06:37:20\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:37:20'),
(155, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703477.351975,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-21 06:37:57\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:37:57'),
(156, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703571.883796,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login\",\"timestamp\":\"2025-11-21 06:39:31\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:39:33'),
(157, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703577.857415,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-21 06:39:37\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:39:37'),
(158, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763703580.473335,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-21 06:39:40\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:39:40'),
(159, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=39&time=45\",\"load_time\":1763703587.951171,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=39&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-21 06:39:47\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:39:47'),
(160, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=39&deducted=20\",\"load_time\":1763703591.246732,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=39&deducted=20\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=39&time=45\",\"timestamp\":\"2025-11-21 06:39:51\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:39:51'),
(161, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703632.543591,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-21 06:40:32\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-20 21:40:32'),
(162, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703636.819808,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-21 06:40:36\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-20 21:40:36'),
(163, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763703643.220033,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-21 06:40:43\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:40:43'),
(164, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704023.977452,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-21 06:47:03\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:47:04'),
(165, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704031.409421,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-21 06:47:11\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:47:11'),
(166, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704032.540424,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-21 06:47:12\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:47:12'),
(167, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704045.449261,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-21 06:47:25\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:47:25'),
(168, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704089.998749,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-21 06:48:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:48:10'),
(169, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763704206.882826,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-21 06:50:06\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:50:06');
INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `description`, `ip_address`, `user_agent`, `meta_json`, `created_at`) VALUES
(170, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=13&time=45\",\"load_time\":1763704214.009407,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=13&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-21 06:50:14\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:50:14'),
(171, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=13&deducted=20\",\"load_time\":1763704217.465275,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=13&deducted=20\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=13&time=45\",\"timestamp\":\"2025-11-21 06:50:17\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:50:17'),
(172, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704226.910222,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-21 06:50:26\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:50:26'),
(173, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763704425.615784,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-21 06:53:45\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-20 21:53:45'),
(181, 19, 'page_view', 'Viewed page: change_password.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"change_password.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763789562.573942,\"page\":\"\\/website\\/netsabingo\\/change_password.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-22 06:32:42\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:32:42'),
(182, 19, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763789585.145828,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/change_password.php\",\"timestamp\":\"2025-11-22 06:33:05\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:33:05'),
(183, 19, 'page_view', 'Viewed page: profile.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"profile.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790589.789655,\"page\":\"\\/website\\/netsabingo\\/profile.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-22 06:49:49\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:49:49'),
(184, 19, 'page_view', 'Viewed page: referrals.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"referrals.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790592.957652,\"page\":\"\\/website\\/netsabingo\\/referrals.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/profile.php\",\"timestamp\":\"2025-11-22 06:49:52\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:49:53'),
(185, 19, 'page_view', 'Viewed page: change_password.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"change_password.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790880.729636,\"page\":\"\\/website\\/netsabingo\\/change_password.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-22 06:54:40\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:54:40'),
(186, 19, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790900.285328,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/change_password.php\",\"timestamp\":\"2025-11-22 06:55:00\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:55:00'),
(187, 19, 'page_view', 'Viewed page: login.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"login.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790910.22269,\"page\":\"\\/website\\/netsabingo\\/login.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-22 06:55:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:55:10'),
(188, 19, 'login', 'User logged in successfully', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"login_method\":\"standard\",\"remember_me\":\"no\",\"page\":\"\\/website\\/netsabingo\\/login.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-22 06:55:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:55:10'),
(189, 19, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790910.439129,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-22 06:55:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:55:10'),
(190, 19, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Linux; Android 12; Xiaomi 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.6422.35 Mobile Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763790912.333191,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-22 06:55:12\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Linux\",\"device_type\":\"desktop\"}}', '2025-11-21 21:55:12'),
(191, 19, 'page_view', 'Viewed page: share.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '{\"page_name\":\"share.php\",\"method\":\"GET\",\"query_string\":\"code=912AE30C\",\"load_time\":1763800570.647372,\"page\":\"\\/website\\/netsabingo\\/share.php?code=912AE30C\",\"referrer\":\"\",\"timestamp\":\"2025-11-22 09:36:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-22 00:36:10'),
(192, 19, 'page_view', 'Viewed page: share.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"share.php\",\"method\":\"GET\",\"query_string\":\"code=912AE30C\",\"load_time\":1763800740.858456,\"page\":\"\\/website\\/netsabingo\\/share.php?code=912AE30C\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/share.php?code=912AE30C\",\"timestamp\":\"2025-11-22 09:39:00\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-22 00:39:00'),
(193, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995146.644014,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login\",\"timestamp\":\"2025-11-24 15:39:06\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:06'),
(194, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995156.638482,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 15:39:16\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:17'),
(195, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995168.170646,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 15:39:28\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:28'),
(196, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763995187.076028,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 15:39:47\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:47'),
(197, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=7&time=45\",\"load_time\":1763995191.589842,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=7&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-24 15:39:51\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:51'),
(198, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=7&deducted=20\",\"load_time\":1763995196.426974,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=7&deducted=20\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=7&time=45\",\"timestamp\":\"2025-11-24 15:39:56\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:39:56'),
(199, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995220.086007,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 15:40:20\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 06:40:20'),
(200, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995226.971808,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 15:40:27\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:40:27'),
(201, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995246.420602,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 15:40:46\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:40:46'),
(202, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995255.146414,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 15:40:55\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:40:55'),
(203, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1763995259.404893,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 15:40:59\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:40:59'),
(204, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=5&time=45\",\"load_time\":1763995264.895841,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=5&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-24 15:41:04\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:41:04'),
(205, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995307.3692,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=5&time=45\",\"timestamp\":\"2025-11-24 15:41:47\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:41:47'),
(206, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995311.058408,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 15:41:51\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:41:51'),
(207, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995495.423127,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 15:44:55\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:44:55'),
(208, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763995519.543307,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 15:45:19\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 06:45:20'),
(209, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763996738.671882,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/login.php\",\"timestamp\":\"2025-11-24 16:05:38\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:05:38'),
(210, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763996742.615337,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 16:05:42\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:05:42'),
(211, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763996745.241023,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 16:05:45\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:05:45'),
(212, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=43&time=45\",\"load_time\":1763996750.59764,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=43&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=3\",\"timestamp\":\"2025-11-24 16:05:50\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:05:50'),
(213, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=43&deducted=50\",\"load_time\":1763996775.662681,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=43&deducted=50\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=43&time=45\",\"timestamp\":\"2025-11-24 16:06:15\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:06:15'),
(214, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763996783.311675,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 16:06:23\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:06:23'),
(215, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763996966.240416,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 16:09:26\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:09:26'),
(216, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1763996969.156191,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 16:09:29\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:09:29'),
(217, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=3\",\"load_time\":1763996971.247446,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=3\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 16:09:31\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:09:31'),
(218, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=49&time=45\",\"load_time\":1763996986.550298,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=49&time=45\",\"referrer\":\"\",\"timestamp\":\"2025-11-24 16:09:46\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:09:46'),
(219, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=3&stake=50&possiblewin=40&number=49&time=45\",\"load_time\":1763996987.913643,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=49&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=3&stake=50&possiblewin=40&number=49&time=45\",\"timestamp\":\"2025-11-24 16:09:47\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 07:09:48'),
(220, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007787.380954,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php\",\"referrer\":\"\",\"timestamp\":\"2025-11-24 19:09:47\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:09:47'),
(221, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007810.841912,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php\",\"timestamp\":\"2025-11-24 19:10:10\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:10:14'),
(222, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007830.669224,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:10:30\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:10:30'),
(223, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007931.169987,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 19:12:11\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:12:11'),
(224, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007934.955287,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 19:12:14\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:12:15'),
(225, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1764007941.124424,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 19:12:21\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:12:21'),
(226, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=57&time=45\",\"load_time\":1764007945.236663,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-24 19:12:25\",\"device\":{\"browser\":\"Chrome\",\"os\":\"Windows\",\"device_type\":\"desktop\"}}', '2025-11-24 10:12:25'),
(227, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=32&number=57&time=45\",\"load_time\":1764007950.077028,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"timestamp\":\"2025-11-24 19:12:30\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:12:30'),
(228, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007988.675474,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"timestamp\":\"2025-11-24 19:13:08\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:13:09'),
(229, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007989.260234,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=32&number=57&time=45\",\"timestamp\":\"2025-11-24 19:13:09\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:13:09'),
(230, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007995.393137,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:13:15\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:13:15'),
(231, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007996.516214,\"page\":\"\\/website\\/netsabingo\\/select-card.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:13:16\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:13:16'),
(232, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764007999.475632,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 19:13:19\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:13:19'),
(233, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764008116.168356,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 19:15:16\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:16'),
(234, 11, 'page_view', 'Viewed page: home.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"home.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764008119.395787,\"page\":\"\\/website\\/netsabingo\\/home.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 19:15:19\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:19'),
(235, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764008121.434602,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/home.php\",\"timestamp\":\"2025-11-24 19:15:21\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:21'),
(236, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"game=2\",\"load_time\":1764008124.191066,\"page\":\"\\/website\\/netsabingo\\/select-card.php?game=2\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/betamount.php\",\"timestamp\":\"2025-11-24 19:15:24\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:24'),
(237, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008129.840788,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php?game=2\",\"timestamp\":\"2025-11-24 19:15:29\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:29'),
(238, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008141.814805,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:15:41\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:41'),
(239, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008143.132552,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"timestamp\":\"2025-11-24 19:15:43\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:15:43'),
(240, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008183.013388,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:16:23\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:16:23'),
(241, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008184.614085,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"timestamp\":\"2025-11-24 19:16:24\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:16:24'),
(242, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008203.963984,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 19:16:43\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:16:44'),
(243, 11, 'page_view', 'Viewed page: confirm-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"confirm-card.php\",\"method\":\"GET\",\"query_string\":\"game=2&stake=20&possiblewin=16&number=24&time=45\",\"load_time\":1764008206.365326,\"page\":\"\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"timestamp\":\"2025-11-24 19:16:46\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 10:16:46'),
(244, 11, 'page_view', 'Viewed page: select-card.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"select-card.php\",\"method\":\"GET\",\"query_string\":\"confirmed=24&deducted=20\",\"load_time\":1764011048.033584,\"page\":\"\\/website\\/netsabingo\\/select-card.php?confirmed=24&deducted=20\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/confirm-card.php?game=2&stake=20&possiblewin=16&number=24&time=45\",\"timestamp\":\"2025-11-24 20:04:08\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 11:04:08'),
(245, 11, 'page_view', 'Viewed page: game.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"game.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764011052.933316,\"page\":\"\\/website\\/netsabingo\\/game.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/select-card.php\",\"timestamp\":\"2025-11-24 20:04:12\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 11:04:12'),
(246, 11, 'page_view', 'Viewed page: betamount.php', 0x3a3a31, 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/603.1.30 (KHTML, like Gecko) Version/17.5 Mobile/15A5370a Safari/602.1', '{\"page_name\":\"betamount.php\",\"method\":\"GET\",\"query_string\":\"\",\"load_time\":1764011283.935608,\"page\":\"\\/website\\/netsabingo\\/betamount.php\",\"referrer\":\"http:\\/\\/localhost\\/website\\/netsabingo\\/game.php\",\"timestamp\":\"2025-11-24 20:08:03\",\"device\":{\"browser\":\"Safari\",\"os\":\"macOS\",\"device_type\":\"desktop\"}}', '2025-11-24 11:08:03');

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
(7, 11, 'ETB', 780.00000000, 0, '2025-11-24 11:04:07', '2025-11-06 05:29:39'),
(8, 12, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(9, 13, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(10, 1, 'ETB', 1000.00000000, 0, '2025-11-06 05:29:39', '2025-11-06 05:29:39'),
(11, 14, 'ETB', 100.00000000, 0, '2025-11-06 11:24:14', '2025-11-06 10:08:04'),
(12, 15, 'ETB', 580.00000000, 0, '2025-11-20 10:14:17', '2025-11-06 12:08:28'),
(13, 16, 'ETB', 20.00000000, 1, '2025-11-19 11:50:37', '2025-11-06 21:04:09'),
(14, 19, 'ETB', 20.00000000, 0, '2025-11-19 14:59:46', '2025-11-19 14:59:46'),
(15, 20, 'ETB', 20.00000000, 0, '2025-11-19 23:44:59', '2025-11-19 23:44:59'),
(16, 21, 'ETB', 20.00000000, 0, '2025-11-19 23:47:57', '2025-11-19 23:47:57'),
(17, 22, 'ETB', 20.00000000, 0, '2025-11-20 00:02:41', '2025-11-20 00:02:41'),
(18, 23, 'ETB', 90.00000000, 0, '2025-11-20 09:17:34', '2025-11-20 05:24:11'),
(19, 24, 'ETB', 20.00000000, 0, '2025-11-20 22:22:28', '2025-11-20 22:22:28'),
(20, 25, 'ETB', 20.00000000, 0, '2025-11-20 22:53:37', '2025-11-20 22:53:37'),
(22, 27, 'ETB', 20.00000000, 0, '2025-11-22 00:40:44', '2025-11-22 00:40:44'),
(23, 28, 'ETB', 20.00000000, 0, '2025-11-24 04:48:57', '2025-11-24 04:48:57');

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
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_phone` (`phone_number`),
  ADD KEY `idx_expires` (`expires_at`);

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
  ADD UNIQUE KEY `uk_users_telegram_id` (`telegram_id`),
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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `cards`
--
ALTER TABLE `cards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT for table `card_confirmations`
--
ALTER TABLE `card_confirmations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `card_history`
--
ALTER TABLE `card_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `confirmed_cards`
--
ALTER TABLE `confirmed_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `game_players`
--
ALTER TABLE `game_players`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `game_rounds`
--
ALTER TABLE `game_rounds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `game_settings`
--
ALTER TABLE `game_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `game_states`
--
ALTER TABLE `game_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `user_activities`
--
ALTER TABLE `user_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=247;

--
-- AUTO_INCREMENT for table `user_timer_sessions`
--
ALTER TABLE `user_timer_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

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
