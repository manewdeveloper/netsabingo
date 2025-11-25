-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 15, 2025 at 10:19 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
SET NAMES utf8mb4;

--
-- Database: `bingowebsite`
--


DELIMITER ;

-- --------------------------------------------------------


-- Dumping data for table `users`
INSERT INTO `users` (`id`, `uuid`, `username`, `email`, `phone`, `password_hash`, `role`, `status`, `is_verified`, `referral_code`, `created_at`, `updated_at`, `is_active`, `is_banned`) VALUES
(1, 'user-uuid-001', 'admin', 'admin@netsabingo.com', '+251911000000', '$2y$10$hashedpassword1', 'superadmin', 'active', 1, 'ADMIN001', NOW(), NOW(), 1, 0),
(2, 'user-uuid-002', 'testuser', 'test@example.com', '+251922000000', '$2y$10$hashedpassword2', 'player', 'active', 1, 'TEST001', NOW(), NOW(), 1, 0),
(3, 'user-uuid-003', 'player1', 'player1@example.com', '+251933000000', '$2y$10$hashedpassword3', 'player', 'active', 1, 'PLAYER001', NOW(), NOW(), 1, 0),
(4, 'user-uuid-004', 'player2', 'player2@example.com', '+251944000000', '$2y$10$hashedpassword4', 'player', 'active', 1, 'PLAYER002', NOW(), NOW(), 1, 0),
(5, 'user-uuid-005', 'moderator', 'mod@netsabingo.com', '+251955000000', '$2y$10$hashedpassword5', 'moderator', 'active', 1, 'MOD001', NOW(), NOW(), 1, 0);

-- Dumping data for table `wallets`
INSERT INTO `wallets` (`id`, `user_id`, `currency`, `balance`, `is_locked`, `created_at`, `updated_at`) VALUES
(1, 1, 'ETB', 10000.00, 0, NOW(), NOW()),
(2, 2, 'ETB', 500.00, 0, NOW(), NOW()),
(3, 3, 'ETB', 200.00, 0, NOW(), NOW()),
(4, 4, 'ETB', 150.00, 0, NOW(), NOW()),
(5, 5, 'ETB', 1000.00, 0, NOW(), NOW());

-- Dumping data for table `games`
INSERT INTO `games` (`id`, `name`, `game_type`, `status`, `ticket_price`, `jackpot_amount`, `timer_seconds`, `max_players`, `created_by_user_id`, `created_at`, `updated_at`, `possible_win`) VALUES
(1, 'Morning Bingo 10 Birr', 'bingo', 'waiting', 10.00, 500.00, 45, 100, 1, NOW(), NOW(), 100.00),
(2, 'Afternoon Bingo 20 Birr', 'bingo', 'waiting', 20.00, 1000.00, 45, 100, 1, NOW(), NOW(), 200.00),
(3, 'Evening Bingo 50 Birr', 'bingo', 'waiting', 50.00, 2500.00, 45, 100, 1, NOW(), NOW(), 500.00);

-- Dumping data for table `game_rounds`
INSERT INTO `game_rounds` (`id`, `game_id`, `round_number`, `scheduled_start_at`, `status`, `created_at`) VALUES
(1, 1, 1, DATE_ADD(NOW(), INTERVAL 1 HOUR), 'scheduled', NOW()),
(2, 2, 1, DATE_ADD(NOW(), INTERVAL 2 HOUR), 'scheduled', NOW()),
(3, 3, 1, DATE_ADD(NOW(), INTERVAL 3 HOUR), 'scheduled', NOW());

-- Dumping data for table `game_players`
INSERT INTO `game_players` (`id`, `round_id`, `user_id`, `joined_at`) VALUES
(1, 1, 2, NOW()),
(2, 1, 3, NOW()),
(3, 2, 4, NOW()),
(4, 3, 2, NOW());

-- Dumping data for table `select_cards`
INSERT INTO `select_cards` (`id`, `game_id`, `user_id`, `selected_number`, `is_confirmed`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 5, 1, 'confirmed', NOW(), NOW()),
(2, 1, 3, 12, 1, 'confirmed', NOW(), NOW()),
(3, 2, 4, 8, 1, 'confirmed', NOW(), NOW()),
(4, 3, 2, 15, 1, 'confirmed', NOW(), NOW());

-- Dumping data for table `cards`
INSERT INTO `cards` (`id`, `game_id`, `round_id`, `user_id`, `select_card_id`, `serial`, `card_hash`, `grid_json`, `is_winner`, `created_at`) VALUES
(1, 1, 1, 2, 1, 'CARD001', 'hash001', '{\"numbers\": [1,2,3,4,5]}', 0, NOW()),
(2, 1, 1, 3, 2, 'CARD002', 'hash002', '{\"numbers\": [6,7,8,9,10]}', 0, NOW()),
(3, 2, 2, 4, 3, 'CARD003', 'hash003', '{\"numbers\": [11,12,13,14,15]}', 0, NOW());

-- Dumping data for table `game_history`
INSERT INTO `game_history` (`id`, `game_id`, `user_id`, `card_id`, `stake_amount`, `prize_amount`, `game_status`, `started_at`, `completed_at`, `created_at`) VALUES
(1, 1, 2, 1, 10.00, 0.00, 'playing', NOW(), NULL, NOW()),
(2, 1, 3, 2, 10.00, 0.00, 'playing', NOW(), NULL, NOW()),
(3, 2, 4, 3, 20.00, 0.00, 'playing', NOW(), NULL, NOW());

-- Dumping data for table `transactions`
INSERT INTO `transactions` (`id`, `user_id`, `type`, `status`, `amount`, `currency`, `round_id`, `card_id`, `created_at`) VALUES
(1, 2, 'purchase_card', 'completed', -10.00, 'ETB', 1, 1, NOW()),
(2, 3, 'purchase_card', 'completed', -10.00, 'ETB', 1, 2, NOW()),
(3, 4, 'purchase_card', 'completed', -20.00, 'ETB', 2, 3, NOW()),
(4, 1, 'deposit', 'completed', 10000.00, 'ETB', NULL, NULL, NOW());

-- Dumping data for table `pending_deposits`
INSERT INTO `pending_deposits` (`id`, `transaction_id`, `amount`, `sender_phone`, `receiver_phone`, `status`, `user_id`, `created_at`) VALUES
(1, 'TXN001', 100.00, '+251911000000', '+251922000000', 'pending', 2, NOW()),
(2, 'TXN002', 200.00, '+251933000000', '+251944000000', 'completed', 3, NOW());

-- Dumping data for table `confirmed_cards`
INSERT INTO `confirmed_cards` (`id`, `game_id`, `user_id`, `selected_number`, `card_data`, `grid_json`, `card_price`, `possible_win`, `status`, `confirmed_at`, `created_at`) VALUES
(1, 1, 2, 5, '{\"card\": \"data1\"}', '{\"grid\": \"data1\"}', 10.00, 100.00, 'confirmed', NOW(), NOW()),
(2, 1, 3, 12, '{\"card\": \"data2\"}', '{\"grid\": \"data2\"}', 10.00, 100.00, 'confirmed', NOW(), NOW()),
(3, 2, 4, 8, '{\"card\": \"data3\"}', '{\"grid\": \"data3\"}', 20.00, 200.00, 'confirmed', NOW(), NOW());

-- Dumping data for table `card_history`
INSERT INTO `card_history` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `card_number`, `card_data`, `selected_number`, `status`, `created_at`) VALUES
(1, 1, 1, 2, 1, '{\"card\": \"data1\"}', 5, 'confirmed', NOW()),
(2, 2, 1, 3, 2, '{\"card\": \"data2\"}', 12, 'confirmed', NOW()),
(3, 3, 2, 4, 3, '{\"card\": \"data3\"}', 8, 'confirmed', NOW());

-- Dumping data for table `card_confirmations`
INSERT INTO `card_confirmations` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `confirmation_type`, `new_status`, `created_at`) VALUES
(1, 1, 1, 2, 'initial', 'confirmed', NOW()),
(2, 2, 1, 3, 'initial', 'confirmed', NOW()),
(3, 3, 2, 4, 'initial', 'confirmed', NOW());

-- Dumping data for table `game_states`
INSERT INTO `game_states` (`id`, `game_id`, `user_id`, `card_data`, `selected_number`, `status`, `created_at`) VALUES
(1, 1, 2, '{\"state\": \"data1\"}', 5, 'playing', NOW()),
(2, 1, 3, '{\"state\": \"data2\"}', 12, 'playing', NOW()),
(3, 2, 4, '{\"state\": \"data3\"}', 8, 'playing', NOW());

-- Dumping data for table `game_timers`
INSERT INTO `game_timers` (`id`, `game_id`, `initial_time`, `time_remaining`, `status`, `created_at`) VALUES
(1, 1, 45, 45, 'active', NOW()),
(2, 2, 45, 45, 'active', NOW()),
(3, 3, 45, 45, 'active', NOW());

-- Dumping data for table `user_timer_sessions`
INSERT INTO `user_timer_sessions` (`id`, `game_id`, `user_id`, `time_remaining`, `status`, `created_at`) VALUES
(1, 1, 2, 45, 'active', NOW()),
(2, 1, 3, 45, 'active', NOW()),
(3, 2, 4, 45, 'active', NOW());

-- Dumping data for table `game_performance`
INSERT INTO `game_performance` (`id`, `user_id`, `game_id`, `score`, `position`, `cards_matched`, `prize_won`, `created_at`) VALUES
(1, 2, 1, 100, 1, 5, 100.00, NOW()),
(2, 3, 1, 80, 2, 4, 0.00, NOW()),
(3, 4, 2, 90, 1, 4, 200.00, NOW());

-- Dumping data for table `game_statistics`
INSERT INTO `game_statistics` (`id`, `game_id`, `total_cards_sold`, `total_players`, `total_winners`, `total_prize_amount`, `created_at`) VALUES
(1, 1, 10, 5, 1, 100.00, NOW()),
(2, 2, 15, 8, 2, 400.00, NOW()),
(3, 3, 20, 10, 3, 1500.00, NOW());

-- Dumping data for table `leaderboard`
INSERT INTO `leaderboard` (`id`, `period_type`, `user_id`, `score`, `rank`, `games_played`, `games_won`, `total_winnings`, `total_spent`, `win_rate`, `avg_score`, `last_calculated`) VALUES
(1, 'all_time', 2, 500, 1, 10, 5, 500.00, 100.00, 50.00, 50.00, NOW()),
(2, 'all_time', 3, 300, 2, 8, 3, 300.00, 80.00, 37.50, 37.50, NOW()),
(3, 'all_time', 4, 400, 3, 12, 4, 400.00, 120.00, 33.33, 33.33, NOW());

-- Dumping data for table `leaderboard_settings`
INSERT INTO `leaderboard_settings` (`id`, `setting_key`, `setting_value`, `description`, `is_active`, `created_at`) VALUES
(1, 'auto_refresh_interval', '60', 'Auto refresh interval in seconds', 1, NOW()),
(2, 'reset_daily_time', '00:00', 'Daily reset time', 1, NOW()),
(3, 'reset_weekly_day', 'monday', 'Weekly reset day', 1, NOW()),
(4, 'reset_monthly_day', '1', 'Monthly reset day', 1, NOW());

-- Dumping data for table `top_players`
INSERT INTO `top_players` (`id`, `user_id`, `metric`, `value`, `calculated_at`) VALUES
(1, 2, 'wins', 5, NOW()),
(2, 2, 'earnings', 500.00, NOW()),
(3, 4, 'wins', 4, NOW()),
(4, 4, 'earnings', 400.00, NOW());

-- Dumping data for table `achievements`
INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `badge_color`, `achievement_type`, `target_value`, `reward_type`, `reward_value`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'First Win', 'Win your first game', 'trophy', 'gold', 'wins', 1, 'points', 10.00, 1, 1, NOW()),
(2, 'Winning Streak', 'Win 5 games in a row', 'fire', 'red', 'streak', 5, 'points', 50.00, 1, 1, NOW()),
(3, 'High Roller', 'Spend 1000 Birr', 'money', 'green', 'score', 1000.00, 'currency', 100.00, 1, 1, NOW());

-- Dumping data for table `user_achievements`
INSERT INTO `user_achievements` (`id`, `user_id`, `achievement_id`, `progress`, `is_completed`, `completed_at`, `reward_claimed`, `created_at`) VALUES
(1, 2, 1, 1, 1, NOW(), 1, NOW()),
(2, 3, 1, 1, 1, NOW(), 1, NOW()),
(3, 4, 1, 1, 1, NOW(), 1, NOW());

-- Dumping data for table `referrals`
INSERT INTO `referrals` (`id`, `referrer_user_id`, `referred_user_id`, `referral_code`, `reward_amount`, `status`, `created_at`) VALUES
(1, 1, 2, 'ADMIN001', 20.00, 'rewarded', NOW()),
(2, 2, 3, 'TEST001', 20.00, 'rewarded', NOW()),
(3, 3, 4, 'PLAYER001', 20.00, 'rewarded', NOW());

-- Dumping data for table `referral_statistics`
INSERT INTO `referral_statistics` (`id`, `user_id`, `total_referrals`, `successful_referrals`, `total_bonus_earned`, `current_role`, `created_at`) VALUES
(1, 1, 1, 1, 20.00, 'superadmin', NOW()),
(2, 2, 1, 1, 20.00, 'player', NOW()),
(3, 3, 1, 1, 20.00, 'player', NOW());

-- Dumping data for table `activity_log`
INSERT INTO `activity_log` (`id`, `scope`, `level`, `message`, `created_at`) VALUES
(1, 'system', 'info', 'System started', NOW()),
(2, 'game', 'info', 'Game created', NOW()),
(3, 'admin', 'warning', 'Admin login', NOW());

-- Dumping data for table `user_activities`
INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `description`, `scope`, `success`, `created_at`) VALUES
(1, 2, 'login', 'User logged in', 'security', 1, NOW()),
(2, 3, 'game_join', 'Joined game', 'game', 1, NOW()),
(3, 4, 'card_purchase', 'Purchased card', 'financial', 1, NOW());

-- Dumping data for table `sessions`
INSERT INTO `sessions` (`id`, `user_id`, `session_token`, `expires_at`, `created_at`) VALUES
(1, 2, 'session_token_001', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW()),
(2, 3, 'session_token_002', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW()),
(3, 4, 'session_token_003', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW());

-- Dumping data for table `user_sessions`
INSERT INTO `user_sessions` (`id`, `user_id`, `session_id`, `login_time`, `last_activity`, `is_active`, `activity_count`, `created_at`) VALUES
(1, 2, 'session_001', NOW(), NOW(), 1, 5, NOW()),
(2, 3, 'session_002', NOW(), NOW(), 1, 3, NOW()),
(3, 4, 'session_003', NOW(), NOW(), 1, 7, NOW());

-- Dumping data for table `security_logs`
INSERT INTO `security_logs` (`id`, `user_id`, `event_type`, `severity`, `is_resolved`, `created_at`) VALUES
(1, 2, 'login_success', 'low', 1, NOW()),
(2, NULL, 'suspicious_activity', 'medium', 0, NOW()),
(3, 3, 'password_change', 'low', 1, NOW());

-- Dumping data for table `admin_activity_log`
INSERT INTO `admin_activity_log` (`id`, `admin_id`, `action`, `description`, `created_at`) VALUES
(1, 1, 'create_game', 'Created new game', NOW()),
(2, 5, 'user_management', 'Updated user status', NOW()),
(3, 1, 'system_settings', 'Updated system settings', NOW());

-- Dumping data for table `faqs`
INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `is_featured`, `created_by`, `created_at`) VALUES
(1, 'How do I play bingo?', 'Select a card and wait for numbers to be called.', 'gameplay', 1, 1, NOW()),
(2, 'How do I deposit money?', 'Use TeleBirr payment method.', 'payments', 1, 1, NOW()),
(3, 'What are the prizes?', 'Prizes depend on the game type and your winnings.', 'prizes', 0, 1, NOW());

-- Dumping data for table `fee_definitions`
INSERT INTO `fee_definitions` (`id`, `name`, `description`, `scope`, `calculation`, `value`, `is_active`, `created_at`) VALUES
(1, 'Platform Fee', 'General platform fee', 'platform', 'percent', 5.00, 1, NOW()),
(2, 'Game Fee', 'Fee per game', 'game', 'fixed', 1.00, 1, NOW()),
(3, 'Transaction Fee', 'Fee per transaction', 'platform', 'percent', 2.00, 1, NOW());

-- Dumping data for table `fee_ledger`
INSERT INTO `fee_ledger` (`id`, `fee_id`, `amount`, `created_at`) VALUES
(1, 1, 5.00, NOW()),
(2, 2, 1.00, NOW()),
(3, 3, 2.00, NOW());

-- Dumping data for table `home_page`
INSERT INTO `home_page` (`id`, `title`, `subtitle`, `welcome_message`, `show_leaderboard`, `show_recent_winners`, `show_active_games`, `is_active`, `created_at`) VALUES
(1, 'NetSa Bingo', 'Welcome to the best bingo experience', 'Play and win big prizes!', 1, 1, 1, 1, NOW());

-- Dumping data for table `notifications`
INSERT INTO `notifications` (`id`, `user_id`, `channel`, `subject`, `body`, `status`, `created_at`) VALUES
(1, 2, 'inapp', 'Welcome', 'Welcome to NetSa Bingo!', 'read', NOW()),
(2, 3, 'inapp', 'Game Started', 'Your game has started!', 'sent', NOW()),
(3, 4, 'inapp', 'Prize Won', 'Congratulations! You won a prize!', 'queued', NOW());

-- Dumping data for table `notification_templates`
INSERT INTO `notification_templates` (`id`, `template_key`, `channel`, `subject`, `body`, `is_active`, `created_at`) VALUES
(1, 'welcome', 'inapp', 'Welcome', 'Welcome to NetSa Bingo, {{username}}!', 1, NOW()),
(2, 'game_win', 'inapp', 'Congratulations', 'You won {{amount}} Birr!', 1, NOW()),
(3, 'deposit_success', 'inapp', 'Deposit Confirmed', 'Your deposit of {{amount}} Birr has been confirmed.', 1, NOW());

-- Dumping data for table `otp_codes`
INSERT INTO `otp_codes` (`id`, `phone_number`, `otp_code`, `user_id`, `created_at`, `expires_at`) VALUES
(1, '+251911000000', '123456', 1, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE)),
(2, '+251922000000', '654321', 2, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE));

-- Dumping data for table `support_tickets`
INSERT INTO `support_tickets` (`id`, `subject`, `description`, `priority`, `category`, `status`, `created_by`, `created_at`) VALUES
(1, 'Game not loading', 'The game page is not loading properly', 'medium', 'technical', 'open', 2, NOW()),
(2, 'Payment issue', 'Deposit not reflecting in wallet', 'high', 'payments', 'in_progress', 3, NOW()),
(3, 'Account verification', 'Need help with account verification', 'low', 'account', 'closed', 4, NOW());

-- Dumping data for table `support_ticket_replies`
INSERT INTO `support_ticket_replies` (`id`, `ticket_id`, `message`, `created_by`, `created_at`) VALUES
(1, 1, 'We are investigating this issue.', 5, NOW()),
(2, 2, 'Please check your account after 24 hours.', 5, NOW()),
(3, 3, 'Your account has been verified.', 5, NOW());

-- Dumping data for table `system_settings`
INSERT INTO `system_settings` (`id`, `setting_key`, `value`, `description`, `created_at`) VALUES
(1, 'site_name', 'NetSa Bingo', 'Website name', NOW()),
(2, 'maintenance_mode', 'false', 'Maintenance mode status', NOW()),
(3, 'max_games_per_user', '5', 'Maximum games per user', NOW());

-- Dumping data for table `website_settings`
INSERT INTO `website_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_category`, `description`, `created_at`) VALUES
(1, 'site_title', 'NetSa Bingo', 'text', 'general', 'Website title', NOW()),
(2, 'contact_email', 'support@netsabingo.com', 'email', 'contact', 'Support email', NOW()),
(3, 'currency', 'ETB', 'text', 'financial', 'Default currency', NOW());

-- Dumping data for table `winner_announcements`
INSERT INTO `winner_announcements` (`id`, `game_id`, `user_id`, `card_id`, `winning_number`, `prize_amount`, `is_displayed`, `created_at`) VALUES
(1, 1, 2, 1, 25, 100.00, 1, NOW()),
(2, 2, 4, 3, 42, 200.00, 1, NOW()),
(3, 3, 2, 1, 15, 500.00, 1, NOW());

-- Dumping data for table `pregenerated_cards`
INSERT INTO `pregenerated_cards` (`id`, `card_number`, `card_data`, `created_at`) VALUES
(1, 1, '{\"B\":[1,11,1,5,3],\"I\":[24,23,30,19,30],\"N\":[35,31,\"FREE\",31,44],\"G\":[58,54,57,58,47],\"O\":[74,70,71,70,69]}', NOW()),
(2, 2, '{\"B\":[7,2,4,10,5],\"I\":[21,18,20,20,27],\"N\":[39,42,\"FREE\",32,42],\"G\":[60,53,47,46,54],\"O\":[65,66,67,69,71]}', NOW()),
(3, 3, '{\"B\":[8,12,2,14,8],\"I\":[28,17,24,22,29],\"N\":[32,41,\"FREE\",34,35],\"G\":[51,47,51,58,55],\"O\":[74,72,73,62,75]}', NOW()),
(4, 4, '{\"B\":[15,2,5,1,8],\"I\":[29,22,22,27,29],\"N\":[31,38,\"FREE\",41,31],\"G\":[52,57,60,50,52],\"O\":[62,66,64,61,74]}', NOW()),
(5, 5, '{\"B\":[2,1,6,15,4],\"I\":[29,29,17,19,20],\"N\":[32,39,\"FREE\",43,38],\"G\":[58,52,55,48,49],\"O\":[70,65,75,69,66]}', NOW()),
(6, 6, '{\"B\":[7,7,7,3,13],\"I\":[24,23,17,26,29],\"N\":[40,41,\"FREE\",32,34],\"G\":[57,47,56,52,60],\"O\":[67,75,64,72,73]}', NOW()),
(7, 7, '{\"B\":[8,3,10,15,12],\"I\":[20,17,30,20,29],\"N\":[43,34,\"FREE\",39,34],\"G\":[59,51,47,59,51],\"O\":[65,64,74,73,67]}', NOW()),
(8, 8, '{\"B\":[11,6,7,6,4],\"I\":[30,29,20,17,26],\"N\":[32,34,\"FREE\",44,38],\"G\":[51,49,52,51,54],\"O\":[66,73,64,64,75]}', NOW()),
(9, 9, '{\"B\":[8,4,6,11,12],\"I\":[28,29,26,28,29],\"N\":[35,35,\"FREE\",39,32],\"G\":[58,49,60,57,48],\"O\":[69,63,66,64,75]}', NOW()),
(10, 10, '{\"B\":[6,5,13,8,4],\"I\":[18,24,26,16,23],\"N\":[36,40,\"FREE\",37,39],\"G\":[58,50,47,48,60],\"O\":[63,64,63,67,66]}', NOW()),
(11, 11, '{\"B\":[2,10,12,2,12],\"I\":[28,17,28,29,30],\"N\":[40,33,\"FREE\",32,39],\"G\":[50,59,49,49,48],\"O\":[68,71,61,62,61]}', NOW()),
(12, 12, '{\"B\":[5,13,10,8,15],\"I\":[25,20,25,19,24],\"N\":[37,33,\"FREE\",39,34],\"G\":[60,46,59,47,49],\"O\":[65,74,74,64,66]}', NOW()),
(13, 13, '{\"B\":[10,2,7,3,13],\"I\":[26,28,25,17,21],\"N\":[38,40,\"FREE\",42,38],\"G\":[47,49,54,48,54],\"O\":[66,65,72,71,68]}', NOW()),
(14, 14, '{\"B\":[8,1,7,3,11],\"I\":[18,30,30,29,20],\"N\":[35,44,\"FREE\",40,42],\"G\":[59,53,46,57,47],\"O\":[71,67,63,72,62]}', NOW()),
(15, 15, '{\"B\":[12,9,3,11,12],\"I\":[29,18,27,21,17],\"N\":[34,44,\"FREE\",38,45],\"G\":[48,54,51,48,55],\"O\":[73,71,65,69,69]}', NOW()),
(16, 16, '{\"B\":[13,7,8,13,9],\"I\":[21,17,18,29,20],\"N\":[45,45,\"FREE\",41,42],\"G\":[58,51,57,49,57],\"O\":[63,74,65,63,67]}', NOW()),
(17, 17, '{\"B\":[11,12,11,4,14],\"I\":[27,18,17,16,20],\"N\":[35,37,\"FREE\",45,39],\"G\":[55,55,49,52,59],\"O\":[64,63,64,61,73]}', NOW()),
(18, 18, '{\"B\":[2,15,8,15,15],\"I\":[17,24,24,26,16],\"N\":[42,35,\"FREE\",36,38],\"G\":[50,60,48,47,49],\"O\":[71,66,72,64,71]}', NOW()),
(19, 19, '{\"B\":[6,2,1,4,14],\"I\":[29,24,20,27,23],\"N\":[45,32,\"FREE\",40,44],\"G\":[47,55,55,56,52],\"O\":[67,72,73,73,73]}', NOW()),
(20, 20, '{\"B\":[9,7,5,10,11],\"I\":[21,27,16,19,24],\"N\":[36,33,\"FREE\",39,42],\"G\":[51,50,58,56,52],\"O\":[68,61,73,72,64]}', NOW()),
(21, 21, '{\"B\":[6,7,12,1,11],\"I\":[19,19,18,17,17],\"N\":[38,41,\"FREE\",32,44],\"G\":[47,57,58,53,58],\"O\":[66,61,74,67,74]}', NOW()),
(22, 22, '{\"B\":[13,6,15,2,12],\"I\":[30,25,30,28,25],\"N\":[38,36,\"FREE\",32,34],\"G\":[54,54,51,52,54],\"O\":[67,69,66,61,69]}', NOW()),
(23, 23, '{\"B\":[1,15,11,7,11],\"I\":[23,21,29,24,16],\"N\":[43,32,\"FREE\",41,35],\"G\":[59,55,51,48,57],\"O\":[65,69,75,61,62]}', NOW()),
(24, 24, '{\"B\":[10,8,2,3,8],\"I\":[24,24,22,20,20],\"N\":[34,31,\"FREE\",38,35],\"G\":[59,60,55,53,47],\"O\":[65,69,69,67,67]}', NOW()),
(25, 25, '{\"B\":[2,5,5,12,10],\"I\":[26,16,27,20,18],\"N\":[36,35,\"FREE\",40,43],\"G\":[56,56,56,51,59],\"O\":[68,70,62,72,74]}', NOW()),
(26, 26, '{\"B\":[14,15,6,5,6],\"I\":[21,21,28,21,22],\"N\":[39,33,\"FREE\",38,33],\"G\":[46,52,51,60,60],\"O\":[68,69,73,73,63]}', NOW()),
(27, 27, '{\"B\":[4,5,14,6,2],\"I\":[23,17,28,22,18],\"N\":[38,45,\"FREE\",43,41],\"G\":[53,58,58,54,47],\"O\":[66,62,71,63,65]}', NOW()),
(28, 28, '{\"B\":[15,11,12,6,1],\"I\":[28,24,29,25,19],\"N\":[43,38,\"FREE\",40,44],\"G\":[58,49,59,54,48],\"O\":[69,61,74,75,66]}', NOW()),
(29, 29, '{\"B\":[7,1,14,8,14],\"I\":[22,16,23,21,28],\"N\":[41,31,\"FREE\",38,33],\"G\":[60,56,50,51,59],\"O\":[62,67,71,65,72]}', NOW()),
(30, 30, '{\"B\":[7,1,12,2,4],\"I\":[23,23,26,30,19],\"N\":[38,44,\"FREE\",36,43],\"G\":[53,49,50,47,55],\"O\":[70,68,68,64,69]}', NOW()),
(31, 31, '{\"B\":[15,4,5,9,10],\"I\":[30,29,20,17,16],\"N\":[38,41,\"FREE\",45,35],\"G\":[48,57,59,56,57],\"O\":[72,72,74,64,69]}', NOW()),
(32, 32, '{\"B\":[12,1,3,6,8],\"I\":[21,26,20,19,26],\"N\":[44,38,\"FREE\",41,43],\"G\":[51,53,60,49,52],\"O\":[61,75,72,63,62]}', NOW()),
(33, 33, '{\"B\":[8,14,7,14,10],\"I\":[16,20,20,18,30],\"N\":[34,44,\"FREE\",44,40],\"G\":[55,49,60,58,58],\"O\":[70,63,74,70,71]}', NOW()),
(34, 34, '{\"B\":[8,10,9,3,6],\"I\":[18,19,25,23,22],\"N\":[37,37,\"FREE\",39,39],\"G\":[53,51,55,51,57],\"O\":[68,66,74,68,62]}', NOW()),
(35, 35, '{\"B\":[14,2,11,12,7],\"I\":[17,17,20,29,18],\"N\":[45,35,\"FREE\",35,38],\"G\":[50,54,53,48,56],\"O\":[75,69,68,74,69]}', NOW()),
(36, 36, '{\"B\":[13,2,11,3,6],\"I\":[21,22,23,19,21],\"N\":[37,42,\"FREE\",42,45],\"G\":[60,52,60,57,55],\"O\":[72,64,69,64,67]}', NOW()),
(37, 37, '{\"B\":[12,9,2,4,2],\"I\":[26,25,16,26,19],\"N\":[39,45,\"FREE\",33,31],\"G\":[60,51,56,55,50],\"O\":[70,74,75,67,68]}', NOW()),
(38, 38, '{\"B\":[6,3,10,12,2],\"I\":[24,26,29,25,19],\"N\":[31,34,\"FREE\",33,31],\"G\":[51,60,58,54,54],\"O\":[67,73,69,72,65]}', NOW()),
(39, 39, '{\"B\":[6,13,1,7,5],\"I\":[26,23,18,18,30],\"N\":[34,44,\"FREE\",43,39],\"G\":[56,55,58,46,57],\"O\":[67,68,72,65,70]}', NOW()),
(40, 40, '{\"B\":[7,8,14,13,2],\"I\":[22,21,17,25,20],\"N\":[39,45,\"FREE\",31,38],\"G\":[58,46,56,51,54],\"O\":[74,74,67,65,63]}', NOW()),
(41, 41, '{\"B\":[10,11,3,6,3],\"I\":[28,19,27,19,22],\"N\":[37,34,\"FREE\",35,40],\"G\":[54,48,46,59,53],\"O\":[70,74,72,64,71]}', NOW()),
(42, 42, '{\"B\":[2,4,12,7,15],\"I\":[23,27,26,25,27],\"N\":[39,43,\"FREE\",33,35],\"G\":[46,47,53,59,59],\"O\":[72,62,66,62,68]}', NOW()),
(43, 43, '{\"B\":[7,15,9,14,10],\"I\":[26,18,17,21,27],\"N\":[40,36,\"FREE\",34,41],\"G\":[54,49,56,57,48],\"O\":[70,64,68,63,70]}', NOW()),
(44, 44, '{\"B\":[10,13,1,15,7],\"I\":[19,19,30,28,17],\"N\":[34,35,\"FREE\",37,42],\"G\":[59,49,51,51,49],\"O\":[64,62,68,70,72]}', NOW()),
(45, 45, '{\"B\":[1,3,14,11,11],\"I\":[18,29,16,28,16],\"N\":[34,31,\"FREE\",33,32],\"G\":[59,54,49,60,57],\"O\":[67,73,63,72,67]}', NOW()),
(46, 46, '{\"B\":[12,3,15,11,1],\"I\":[27,30,28,22,17],\"N\":[40,39,\"FREE\",37,41],\"G\":[48,58,48,46,52],\"O\":[67,69,74,69,64]}', NOW()),
(47, 47, '{\"B\":[10,6,9,1,8],\"I\":[25,24,24,23,21],\"N\":[34,34,\"FREE\",35,37],\"G\":[59,46,48,50,50],\"O\":[75,75,65,69,71]}', NOW()),
(48, 48, '{\"B\":[5,8,5,15,7],\"I\":[24,30,23,16,29],\"N\":[43,35,\"FREE\",36,41],\"G\":[50,46,59,56,52],\"O\":[64,67,71,62,64]}', NOW()),
(49, 49, '{\"B\":[14,1,2,12,7],\"I\":[29,19,19,21,29],\"N\":[38,44,\"FREE\",32,31],\"G\":[53,54,50,55,47],\"O\":[70,65,64,66,65]}', NOW()),
(50, 50, '{\"B\":[5,10,9,12,9],\"I\":[19,17,16,17,22],\"N\":[36,43,\"FREE\",32,38],\"G\":[58,53,52,51,48],\"O\":[68,73,71,74,74]}', NOW()),
(51, 51, '{\"B\":[12,1,10,7,13],\"I\":[21,30,29,26,25],\"N\":[35,40,\"FREE\",37,43],\"G\":[46,49,53,57,48],\"O\":[75,72,66,66,67]}', NOW()),
(52, 52, '{\"B\":[11,7,8,11,6],\"I\":[29,22,16,20,22],\"N\":[35,35,\"FREE\",42,42],\"G\":[51,46,60,60,53],\"O\":[70,74,69,68,61]}', NOW()),
(53, 53, '{\"B\":[5,12,2,2,13],\"I\":[18,16,25,23,27],\"N\":[42,35,\"FREE\",38,45],\"G\":[47,51,47,47,46],\"O\":[73,67,73,71,74]}', NOW()),
(54, 54, '{\"B\":[8,15,3,1,1],\"I\":[19,29,20,27,28],\"N\":[38,43,\"FREE\",39,45],\"G\":[49,52,59,50,53],\"O\":[72,61,72,62,74]}', NOW()),
(55, 55, '{\"B\":[8,6,15,14,14],\"I\":[27,20,26,16,25],\"N\":[32,38,\"FREE\",45,31],\"G\":[48,48,53,50,55],\"O\":[61,62,74,69,74]}', NOW()),
(56, 56, '{\"B\":[14,7,6,13,13],\"I\":[26,30,23,23,26],\"N\":[34,35,\"FREE\",32,35],\"G\":[54,47,58,58,58],\"O\":[70,75,65,70,75]}', NOW()),
(57, 57,