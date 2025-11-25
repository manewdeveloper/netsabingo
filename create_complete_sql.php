
<?php
// Create complete SQL file with all tables and seed data

echo "-- NetSa Bingo Complete Database Setup
-- Generated on " . date('Y-m-d H:i:s') . "
-- This file includes all table structures and seed data

SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";
START TRANSACTION;
SET time_zone = \"+00:00\";
SET FOREIGN_KEY_CHECKS=0;

";

echo "
-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('superadmin','admin','moderator','player') NOT NULL DEFAULT 'player',
  `status` enum('active','inactive','banned','suspended') NOT NULL DEFAULT 'active',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `referral_code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`),
  UNIQUE KEY `uk_users_uuid` (`uuid`),
  UNIQUE KEY `uk_users_referral_code` (`referral_code`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Wallets table
CREATE TABLE IF NOT EXISTS `wallets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'ETB',
  `balance` decimal(18,2) NOT NULL DEFAULT 0.00,
  `bonus_balance` decimal(18,2) NOT NULL DEFAULT 0.00,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wallets_user_currency` (`user_id`,`currency`),
  KEY `fk_wallets_user` (`user_id`),
  CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Games table
CREATE TABLE IF NOT EXISTS `games` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `game_type` enum('bingo','lottery','raffle') NOT NULL DEFAULT 'bingo',
  `status` enum('waiting','active','paused','completed','cancelled') NOT NULL DEFAULT 'waiting',
  `ticket_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `jackpot_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `possible_win` decimal(10,2) NOT NULL DEFAULT 0.00,
  `timer_seconds` int(11) NOT NULL DEFAULT 45,
  `max_players` int(11) NOT NULL DEFAULT 100,
  `current_players` int(11) NOT NULL DEFAULT 0,
  `created_by_user_id` bigint(20) unsigned NOT NULL,
  `started_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_games_status` (`status`),
  KEY `idx_games_type` (`game_type`),
  KEY `idx_games_created_by` (`created_by_user_id`),
  KEY `fk_games_created_by` (`created_by_user_id`),
  CONSTRAINT `fk_games_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Rounds table
CREATE TABLE IF NOT EXISTS `game_rounds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL,
  `round_number` int(11) NOT NULL DEFAULT 1,
  `scheduled_start_at` datetime DEFAULT NULL,
  `actual_start_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('scheduled','active','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `total_players` int(11) NOT NULL DEFAULT 0,
  `total_pot` decimal(18,2) NOT NULL DEFAULT 0.00,
  `winning_number` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_rounds_game` (`game_id`),
  KEY `idx_game_rounds_status` (`status`),
  KEY `fk_game_rounds_game` (`game_id`),
  CONSTRAINT `fk_game_rounds_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Players table
CREATE TABLE IF NOT EXISTS `game_players` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `round_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `joined_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_players_round_user` (`round_id`,`user_id`),
  KEY `idx_game_players_user` (`user_id`),
  KEY `fk_game_players_round` (`round_id`),
  KEY `fk_game_players_user` (`user_id`),
  CONSTRAINT `fk_game_players_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_game_players_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Select Cards table
CREATE TABLE IF NOT EXISTS `select_cards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `selected_number` int(11) NOT NULL,
  `is_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_select_cards_game` (`game_id`),
  KEY `idx_select_cards_user` (`user_id`),
  KEY `idx_select_cards_status` (`status`),
  KEY `fk_select_cards_game` (`game_id`),
  KEY `fk_select_cards_user` (`user_id`),
  CONSTRAINT `fk_select_cards_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_select_cards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Cards table
CREATE TABLE IF NOT EXISTS `cards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `confirmed_card_id` int(11) DEFAULT NULL,
  `round_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `select_card_id` bigint(20) unsigned DEFAULT NULL,
  `serial` varchar(64) NOT NULL,
  `selected_number` int(10) unsigned DEFAULT NULL,
  `card_hash` char(64) NOT NULL,
  `grid_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`grid_json`)),
  `is_winner` tinyint(1) NOT NULL DEFAULT 0,
  `won_number` int(10) unsigned DEFAULT NULL,
  `is_lost` tinyint(1) NOT NULL DEFAULT 0,
  `won_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_card_serial` (`serial`),
  KEY `idx_cards_round` (`round_id`),
  KEY `idx_cards_user` (`user_id`),
  KEY `idx_cards_winner` (`is_winner`,`won_at`),
  KEY `fk_cards_round` (`round_id`),
  KEY `fk_cards_select_card` (`select_card_id`),
  KEY `idx_confirmed_card_id` (`confirmed_card_id`),
  KEY `idx_game_id` (`game_id`),
  CONSTRAINT `fk_cards_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cards_select_card` FOREIGN KEY (`select_card_id`) REFERENCES `select_cards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game History table
CREATE TABLE IF NOT EXISTS `game_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pattern_details` text DEFAULT NULL COMMENT 'JSON details of winning pattern',
  `marked_numbers` text DEFAULT NULL COMMENT 'JSON array of marked numbers on bingo card',
  PRIMARY KEY (`id`),
  KEY `idx_game_user` (`game_id`,`user_id`),
  KEY `idx_user_status` (`user_id`,`game_status`),
  KEY `idx_completed_at` (`completed_at`),
  KEY `idx_confirmed_card_id` (`confirmed_card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Transactions table
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `wallet_id` bigint(20) unsigned DEFAULT NULL,
  `type` enum('deposit','withdrawal','purchase_card','prize','refund','bonus','fee') NOT NULL,
  `status` enum('pending','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `amount` decimal(18,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'ETB',
  `round_id` bigint(20) unsigned DEFAULT NULL,
  `card_id` bigint(20) unsigned DEFAULT NULL,
  `reference_code` varchar(100) DEFAULT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_transactions_user` (`user_id`),
  KEY `idx_transactions_type` (`type`),
  KEY `idx_transactions_status` (`status`),
  KEY `idx_transactions_created_at` (`created_at`),
  KEY `fk_transactions_user` (`user_id`),
  KEY `fk_transactions_wallet` (`wallet_id`),
  KEY `fk_transactions_round` (`round_id`),
  KEY `fk_transactions_card` (`card_id`),
  CONSTRAINT `fk_transactions_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Pending Deposits table
CREATE TABLE IF NOT EXISTS `pending_deposits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `sender_phone` varchar(20) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `status` enum('pending','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `user_id` int(11) NOT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pending_deposits_transaction` (`transaction_id`),
  KEY `idx_pending_deposits_user` (`user_id`),
  KEY `idx_pending_deposits_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Confirmed Cards table
CREATE TABLE IF NOT EXISTS `confirmed_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_game_user_card` (`game_id`,`user_id`),
  KEY `idx_game_id` (`game_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_selected_number` (`selected_number`),
  KEY `idx_status` (`status`),
  KEY `idx_confirmed_at` (`confirmed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Card History table
CREATE TABLE IF NOT EXISTS `card_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_user_card` (`game_id`,`user_id`,`card_number`),
  KEY `idx_user_status` (`user_id`,`status`),
  KEY `idx_card_number` (`card_number`),
  KEY `idx_confirmed_card_id` (`confirmed_card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Card Confirmations table
CREATE TABLE IF NOT EXISTS `card_confirmations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_confirmed_card_id` (`confirmed_card_id`),
  KEY `idx_game_id` (`game_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_confirmation_type` (`confirmation_type`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game States table
CREATE TABLE IF NOT EXISTS `game_states` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`card_data`)),
  `selected_number` int(11) NOT NULL,
  `status` enum('playing','paused','completed') NOT NULL DEFAULT 'playing',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_states_game_user` (`game_id`,`user_id`),
  KEY `idx_game_states_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Timers table
CREATE TABLE IF NOT EXISTS `game_timers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `initial_time` int(11) NOT NULL,
  `time_remaining` int(11) NOT NULL,
  `status` enum('active','paused','stopped') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_timers_game` (`game_id`),
  KEY `idx_game_timers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- User Timer Sessions table
CREATE TABLE IF NOT EXISTS `user_timer_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `time_remaining` int(11) NOT NULL,
  `status` enum('active','paused','expired') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_timer_sessions_game_user` (`game_id`,`user_id`),
  KEY `idx_user_timer_sessions_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Performance table
CREATE TABLE IF NOT EXISTS `game_performance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `position` int(11) NOT NULL DEFAULT 0,
  `cards_matched` int(11) NOT NULL DEFAULT 0,
  `prize_won` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_game_performance_user` (`user_id`),
  KEY `idx_game_performance_game` (`game_id`),
  KEY `idx_game_performance_score` (`score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Statistics table
CREATE TABLE IF NOT EXISTS `game_statistics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `total_cards_sold` int(11) NOT NULL DEFAULT 0,
  `total_players` int(11) NOT NULL DEFAULT 0,
  `total_winners` int(11) NOT NULL DEFAULT 0,
  `total_prize_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_statistics_game` (`game_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Leaderboard table
CREATE TABLE IF NOT EXISTS `leaderboard` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `period_type` enum('daily','weekly','monthly','all_time') NOT NULL,
  `user_id` int(11) NOT NULL,
  `score` decimal(18,2) NOT NULL DEFAULT 0.00,
  `rank` int(11) NOT NULL,
  `games_played` int(11) NOT NULL DEFAULT 0,
  `games_won` int(11) NOT NULL DEFAULT 0,
  `total_winnings` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_spent` decimal(18,2) NOT NULL DEFAULT 0.00,
  `win_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `avg_score` decimal(10,2) NOT NULL DEFAULT 0.00,
  `last_calculated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_leaderboard_period_user` (`period_type`,`user_id`),
  KEY `idx_leaderboard_rank` (`period_type`,`rank`),
  KEY `idx_leaderboard_score` (`period_type`,`score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Leaderboard Settings table
CREATE TABLE IF NOT EXISTS `leaderboard_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_leaderboard_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Top Players table
CREATE TABLE IF NOT EXISTS `top_players` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `metric` enum('wins','earnings','score','games_played') NOT NULL,
  `value` decimal(18,2) NOT NULL,
  `calculated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_top_players_user_metric` (`user_id`,`metric`),
  KEY `idx_top_players_metric_value` (`metric`,`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Achievements table
CREATE TABLE IF NOT EXISTS `achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon` varchar(50) NOT NULL,
  `badge_color` varchar(20) NOT NULL,
  `achievement_type` enum('wins','score','streak','special') NOT NULL,
  `target_value` decimal(18,2) NOT NULL,
  `reward_type` enum('points','currency','badge') NOT NULL,
  `reward_value` decimal(18,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_achievements_type` (`achievement_type`),
  KEY `idx_achievements_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- User Achievements table
CREATE TABLE IF NOT EXISTS `user_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `progress` decimal(18,2) NOT NULL DEFAULT 0.00,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `reward_claimed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_achievements_user_achievement` (`user_id`,`achievement_id`),
  KEY `idx_user_achievements_completed` (`is_completed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Referrals table
CREATE TABLE IF NOT EXISTS `referrals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `referrer_user_id` int(11) NOT NULL,
  `referred_user_id` int(11) NOT NULL,
  `referral_code` varchar(20) NOT NULL,
  `reward_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','rewarded','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_referrals_referred` (`referred_user_id`),
  KEY `idx_referrals_referrer` (`referrer_user_id`),
  KEY `idx_referrals_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Referral Statistics table
CREATE TABLE IF NOT EXISTS `referral_statistics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `total_referrals` int(11) NOT NULL DEFAULT 0,
  `successful_referrals` int(11) NOT NULL DEFAULT 0,
  `total_bonus_earned` decimal(18,2) NOT NULL DEFAULT 0.00,
  `current_role` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_referral_statistics_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Activity Log table
CREATE TABLE IF NOT EXISTS `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `scope` enum('system','admin','game','security') NOT NULL DEFAULT 'system',
  `level` enum('info','warning','error') NOT NULL DEFAULT 'info',
  `message` varchar(255) NOT NULL,
  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meta_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_log_scope_level` (`scope`,`level`,`created_at`),
  KEY `fk_activity_log_actor` (`actor_user_id`),
  CONSTRAINT `fk_activity_log_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- User Activities table
CREATE TABLE IF NOT EXISTS `user_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT 'unknown',
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `activity_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`activity_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_activities_user` (`user_id`),
  KEY `idx_user_activities_type` (`activity_type`),
  KEY `idx_user_activities_created_at` (`created_at`),
  KEY `fk_user_activities_user` (`user_id`),
  CONSTRAINT `fk_user_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Sessions table
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(128) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `session_token` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user` (`user_id`),
  KEY `idx_sessions_expires` (`expires_at`),
  KEY `fk_sessions_user` (`user_id`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- User Sessions table
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `login_time` datetime NOT NULL,
  `last_activity` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `activity_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_sessions_user` (`user_id`),
  KEY `idx_user_sessions_active` (`is_active`),
  KEY `fk_user_sessions_user` (`user_id`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Security Logs table
CREATE TABLE IF NOT EXISTS `security_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(50) NOT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_security_logs_user` (`user_id`),
  KEY `idx_security_logs_type` (`event_type`),
  KEY `idx_security_logs_severity` (`severity`),
  KEY `idx_security_logs_resolved` (`is_resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Admin Activity Log table
CREATE TABLE IF NOT EXISTS `admin_activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  KEY `fk_admin_activity_admin` (`admin_id`),
  CONSTRAINT `fk_admin_activity_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- FAQs table
CREATE TABLE IF NOT EXISTS `faqs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_faqs_category` (`category`),
  KEY `idx_faqs_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Fee Definitions table
CREATE TABLE IF NOT EXISTS `fee_definitions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `scope` enum('platform','game','round') NOT NULL DEFAULT 'platform',
  `game_id` bigint(20) unsigned DEFAULT NULL,
  `calculation` enum('fixed','percent') NOT NULL DEFAULT 'percent',
  `value` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fee_name` (`name`),
  KEY `idx_fee_scope_active` (`scope`,`is_active`),
  KEY `idx_game_id` (`game_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Fee Ledger table
CREATE TABLE IF NOT EXISTS `fee_ledger` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_id` bigint(20) unsigned NOT NULL,
  `round_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(24,8) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fee_ledger_fee` (`fee_id`),
  KEY `idx_fee_ledger_round` (`round_id`),
  KEY `idx_fee_ledger_tx` (`transaction_id`),
  KEY `fk_fee_ledger_fee` (`fee_id`),
  KEY `fk_fee_ledger_round` (`round_id`),
  KEY `fk_fee_ledger_txn` (`transaction_id`),
  CONSTRAINT `fk_fee_ledger_fee` FOREIGN KEY (`fee_id`) REFERENCES `fee_definitions` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fee_ledger_round` FOREIGN KEY (`round_id`) REFERENCES `game_rounds` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fee_ledger_txn` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Home Page table
CREATE TABLE IF NOT EXISTS `home_page` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `welcome_message` text DEFAULT NULL,
  `show_leaderboard` tinyint(1) NOT NULL DEFAULT 1,
  `show_recent_winners` tinyint(1) NOT NULL DEFAULT 1,
  `show_active_games` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Notifications table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `channel` enum('inapp','email','sms') NOT NULL DEFAULT 'inapp',
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `status` enum('queued','sent','read','failed') NOT NULL DEFAULT 'queued',
  `sent_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_status` (`status`),
  KEY `idx_notifications_channel` (`channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Notification Templates table
CREATE TABLE IF NOT EXISTS `notification_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `template_key` varchar(50) NOT NULL,
  `channel` enum('inapp','email','sms') NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_notification_templates_key` (`template_key`),
  KEY `idx_notification_templates_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- OTP Codes table
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone_number` varchar(20) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_codes_phone` (`phone_number`),
  KEY `idx_otp_codes_user` (`user_id`),
  KEY `idx_otp_codes_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Support Tickets table
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `status` enum('open','in_progress','waiting','closed') NOT NULL DEFAULT 'open',
  `created_by` int(11) NOT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_support_tickets_status` (`status`),
  KEY `idx_support_tickets_priority` (`priority`),
  KEY `idx_support_tickets_created_by` (`created_by`),
  KEY `idx_support_tickets_assigned_to` (`assigned_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Support Ticket Replies table
CREATE TABLE IF NOT EXISTS `support_ticket_replies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_support_ticket_replies_ticket` (`ticket_id`),
  KEY `fk_support_ticket_replies_ticket` (`ticket_id`),
  CONSTRAINT `fk_support_ticket_replies_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- System Settings table
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_system_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Website Settings table
CREATE TABLE IF NOT EXISTS `website_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_type` enum('text','number','boolean','json','email','url') NOT NULL DEFAULT 'text',
  `setting_category` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_website_settings_key` (`setting_key`),
  KEY `idx_website_settings_category` (`setting_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Winner Announcements table
CREATE TABLE IF NOT EXISTS `winner_announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_id` int(11) DEFAULT NULL,
  `winning_number` int(11) NOT NULL,
  `prize_amount` decimal(18,2) NOT NULL,
  `is_displayed` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_winner_announcements_game` (`game_id`),
  KEY `idx_winner_announcements_user` (`user_id`),
  KEY `idx_winner_announcements_displayed` (`is_displayed`),
  KEY `idx_winner_announcements_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Game Settings table
CREATE TABLE IF NOT EXISTS `game_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) DEFAULT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_game_settings_game_key` (`game_id`,`setting_key`),
  KEY `idx_game_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- Pregenerated Cards table
CREATE TABLE IF NOT EXISTS `pregenerated_cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `card_number` int(11) NOT NULL,
  `card_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`card_data`)),
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `used_by_user_id` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pregenerated_cards_number` (`card_number`),
  KEY `idx_pregenerated_cards_used` (`is_used`),
  KEY `idx_pregenerated_cards_user` (`used_by_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";

echo "
-- ===========================================
-- SEED DATA INSERTION
-- ===========================================

";

// Include the seed data from seed_data.php
include 'seed_data.php';

echo "

SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

-- Database setup completed successfully
-- All tables created and seed data inserted
";
?>
