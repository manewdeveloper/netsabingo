<?php
// Seed data script - generates INSERT statements for all tables with sample data
// Run this after importing the database structure

echo "-- Seed Data for NetSa Bingo Website\n";
echo "-- Generated on " . date('Y-m-d H:i:s') . "\n\n";
echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";

// 1. Users (base table)
echo "-- Users\n";
echo "INSERT INTO `users` (`id`, `uuid`, `username`, `email`, `phone`, `password_hash`, `role`, `status`, `is_verified`, `referral_code`, `created_at`, `updated_at`, `is_active`, `is_banned`) VALUES\n";
echo "(1, 'user-uuid-001', 'admin', 'admin@netsabingo.com', '+251911000000', '$2y$10\$hashedpassword1', 'superadmin', 'active', 1, 'ADMIN001', NOW(), NOW(), 1, 0),\n";
echo "(2, 'user-uuid-002', 'testuser', 'test@example.com', '+251922000000', '$2y$10\$hashedpassword2', 'player', 'active', 1, 'TEST001', NOW(), NOW(), 1, 0),\n";
echo "(3, 'user-uuid-003', 'player1', 'player1@example.com', '+251933000000', '$2y$10\$hashedpassword3', 'player', 'active', 1, 'PLAYER001', NOW(), NOW(), 1, 0),\n";
echo "(4, 'user-uuid-004', 'player2', 'player2@example.com', '+251944000000', '$2y$10\$hashedpassword4', 'player', 'active', 1, 'PLAYER002', NOW(), NOW(), 1, 0),\n";
echo "(5, 'user-uuid-005', 'moderator', 'mod@netsabingo.com', '+251955000000', '$2y$10\$hashedpassword5', 'moderator', 'active', 1, 'MOD001', NOW(), NOW(), 1, 0);\n\n";

// 2. Wallets
echo "-- Wallets\n";
echo "INSERT INTO `wallets` (`id`, `user_id`, `currency`, `balance`, `is_locked`, `created_at`, `updated_at`) VALUES\n";
echo "(1, 1, 'ETB', 10000.00, 0, NOW(), NOW()),\n";
echo "(2, 2, 'ETB', 500.00, 0, NOW(), NOW()),\n";
echo "(3, 3, 'ETB', 200.00, 0, NOW(), NOW()),\n";
echo "(4, 4, 'ETB', 150.00, 0, NOW(), NOW()),\n";
echo "(5, 5, 'ETB', 1000.00, 0, NOW(), NOW());\n\n";

// 3. Games
echo "-- Games\n";
echo "INSERT INTO `games` (`id`, `name`, `game_type`, `status`, `ticket_price`, `jackpot_amount`, `timer_seconds`, `max_players`, `created_by_user_id`, `created_at`, `updated_at`, `possible_win`) VALUES\n";
echo "(1, 'Morning Bingo 10 Birr', 'bingo', 'waiting', 10.00, 500.00, 45, 100, 1, NOW(), NOW(), 100.00),\n";
echo "(2, 'Afternoon Bingo 20 Birr', 'bingo', 'waiting', 20.00, 1000.00, 45, 100, 1, NOW(), NOW(), 200.00),\n";
echo "(3, 'Evening Bingo 50 Birr', 'bingo', 'waiting', 50.00, 2500.00, 45, 100, 1, NOW(), NOW(), 500.00);\n\n";

// 4. Game Rounds
echo "-- Game Rounds\n";
echo "INSERT INTO `game_rounds` (`id`, `game_id`, `round_number`, `scheduled_start_at`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 1, DATE_ADD(NOW(), INTERVAL 1 HOUR), 'scheduled', NOW()),\n";
echo "(2, 2, 1, DATE_ADD(NOW(), INTERVAL 2 HOUR), 'scheduled', NOW()),\n";
echo "(3, 3, 1, DATE_ADD(NOW(), INTERVAL 3 HOUR), 'scheduled', NOW());\n\n";

// 5. Game Players
echo "-- Game Players\n";
echo "INSERT INTO `game_players` (`id`, `round_id`, `user_id`, `joined_at`) VALUES\n";
echo "(1, 1, 2, NOW()),\n";
echo "(2, 1, 3, NOW()),\n";
echo "(3, 2, 4, NOW()),\n";
echo "(4, 3, 2, NOW());\n\n";

// 6. Select Cards
echo "-- Select Cards\n";
echo "INSERT INTO `select_cards` (`id`, `game_id`, `user_id`, `selected_number`, `is_confirmed`, `status`, `created_at`, `updated_at`) VALUES\n";
echo "(1, 1, 2, 5, 1, 'confirmed', NOW(), NOW()),\n";
echo "(2, 1, 3, 12, 1, 'confirmed', NOW(), NOW()),\n";
echo "(3, 2, 4, 8, 1, 'confirmed', NOW(), NOW()),\n";
echo "(4, 3, 2, 15, 1, 'confirmed', NOW(), NOW());\n\n";

// 7. Cards
echo "-- Cards\n";
echo "INSERT INTO `cards` (`id`, `game_id`, `round_id`, `user_id`, `select_card_id`, `serial`, `card_hash`, `grid_json`, `is_winner`, `created_at`) VALUES\n";
echo "(1, 1, 1, 2, 1, 'CARD001', 'hash001', '{\"numbers\": [1,2,3,4,5]}', 0, NOW()),\n";
echo "(2, 1, 1, 3, 2, 'CARD002', 'hash002', '{\"numbers\": [6,7,8,9,10]}', 0, NOW()),\n";
echo "(3, 2, 2, 4, 3, 'CARD003', 'hash003', '{\"numbers\": [11,12,13,14,15]}', 0, NOW());\n\n";

// 8. Game History
echo "-- Game History\n";
echo "INSERT INTO `game_history` (`id`, `game_id`, `user_id`, `card_id`, `stake_amount`, `prize_amount`, `game_status`, `started_at`, `completed_at`, `created_at`) VALUES\n";
echo "(1, 1, 2, 1, 10.00, 0.00, 'playing', NOW(), NULL, NOW()),\n";
echo "(2, 1, 3, 2, 10.00, 0.00, 'playing', NOW(), NULL, NOW()),\n";
echo "(3, 2, 4, 3, 20.00, 0.00, 'playing', NOW(), NULL, NOW());\n\n";

// 9. Transactions
echo "-- Transactions\n";
echo "INSERT INTO `transactions` (`id`, `user_id`, `type`, `status`, `amount`, `currency`, `round_id`, `card_id`, `created_at`) VALUES\n";
echo "(1, 2, 'purchase_card', 'completed', -10.00, 'ETB', 1, 1, NOW()),\n";
echo "(2, 3, 'purchase_card', 'completed', -10.00, 'ETB', 1, 2, NOW()),\n";
echo "(3, 4, 'purchase_card', 'completed', -20.00, 'ETB', 2, 3, NOW()),\n";
echo "(4, 1, 'deposit', 'completed', 10000.00, 'ETB', NULL, NULL, NOW());\n\n";

// 10. Pending Deposits
echo "-- Pending Deposits\n";
echo "INSERT INTO `pending_deposits` (`id`, `transaction_id`, `amount`, `sender_phone`, `receiver_phone`, `status`, `user_id`, `created_at`) VALUES\n";
echo "(1, 'TXN001', 100.00, '+251911000000', '+251922000000', 'pending', 2, NOW()),\n";
echo "(2, 'TXN002', 200.00, '+251933000000', '+251944000000', 'completed', 3, NOW());\n\n";

// 11. Confirmed Cards
echo "-- Confirmed Cards\n";
echo "INSERT INTO `confirmed_cards` (`id`, `game_id`, `user_id`, `selected_number`, `card_data`, `grid_json`, `card_price`, `possible_win`, `status`, `confirmed_at`, `created_at`) VALUES\n";
echo "(1, 1, 2, 5, '{\"card\": \"data1\"}', '{\"grid\": \"data1\"}', 10.00, 100.00, 'confirmed', NOW(), NOW()),\n";
echo "(2, 1, 3, 12, '{\"card\": \"data2\"}', '{\"grid\": \"data2\"}', 10.00, 100.00, 'confirmed', NOW(), NOW()),\n";
echo "(3, 2, 4, 8, '{\"card\": \"data3\"}', '{\"grid\": \"data3\"}', 20.00, 200.00, 'confirmed', NOW(), NOW());\n\n";

// 12. Card History
echo "-- Card History\n";
echo "INSERT INTO `card_history` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `card_number`, `card_data`, `selected_number`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 1, 2, 1, '{\"card\": \"data1\"}', 5, 'confirmed', NOW()),\n";
echo "(2, 2, 1, 3, 2, '{\"card\": \"data2\"}', 12, 'confirmed', NOW()),\n";
echo "(3, 3, 2, 4, 3, '{\"card\": \"data3\"}', 8, 'confirmed', NOW());\n\n";

// 13. Card Confirmations
echo "-- Card Confirmations\n";
echo "INSERT INTO `card_confirmations` (`id`, `confirmed_card_id`, `game_id`, `user_id`, `confirmation_type`, `new_status`, `created_at`) VALUES\n";
echo "(1, 1, 1, 2, 'initial', 'confirmed', NOW()),\n";
echo "(2, 2, 1, 3, 'initial', 'confirmed', NOW()),\n";
echo "(3, 3, 2, 4, 'initial', 'confirmed', NOW());\n\n";

// 14. Game States
echo "-- Game States\n";
echo "INSERT INTO `game_states` (`id`, `game_id`, `user_id`, `card_data`, `selected_number`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 2, '{\"state\": \"data1\"}', 5, 'playing', NOW()),\n";
echo "(2, 1, 3, '{\"state\": \"data2\"}', 12, 'playing', NOW()),\n";
echo "(3, 2, 4, '{\"state\": \"data3\"}', 8, 'playing', NOW());\n\n";

// 15. Game Timers
echo "-- Game Timers\n";
echo "INSERT INTO `game_timers` (`id`, `game_id`, `initial_time`, `time_remaining`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 45, 45, 'active', NOW()),\n";
echo "(2, 2, 45, 45, 'active', NOW()),\n";
echo "(3, 3, 45, 45, 'active', NOW());\n\n";

// 16. User Timer Sessions
echo "-- User Timer Sessions\n";
echo "INSERT INTO `user_timer_sessions` (`id`, `game_id`, `user_id`, `time_remaining`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 2, 45, 'active', NOW()),\n";
echo "(2, 1, 3, 45, 'active', NOW()),\n";
echo "(3, 2, 4, 45, 'active', NOW());\n\n";

// 17. Game Performance
echo "-- Game Performance\n";
echo "INSERT INTO `game_performance` (`id`, `user_id`, `game_id`, `score`, `position`, `cards_matched`, `prize_won`, `created_at`) VALUES\n";
echo "(1, 2, 1, 100, 1, 5, 100.00, NOW()),\n";
echo "(2, 3, 1, 80, 2, 4, 0.00, NOW()),\n";
echo "(3, 4, 2, 90, 1, 4, 200.00, NOW());\n\n";

// 18. Game Statistics
echo "-- Game Statistics\n";
echo "INSERT INTO `game_statistics` (`id`, `game_id`, `total_cards_sold`, `total_players`, `total_winners`, `total_prize_amount`, `created_at`) VALUES\n";
echo "(1, 1, 10, 5, 1, 100.00, NOW()),\n";
echo "(2, 2, 15, 8, 2, 400.00, NOW()),\n";
echo "(3, 3, 20, 10, 3, 1500.00, NOW());\n\n";

// 19. Leaderboard
echo "-- Leaderboard\n";
echo "INSERT INTO `leaderboard` (`id`, `period_type`, `user_id`, `score`, `rank`, `games_played`, `games_won`, `total_winnings`, `total_spent`, `win_rate`, `avg_score`, `last_calculated`) VALUES\n";
echo "(1, 'all_time', 2, 500, 1, 10, 5, 500.00, 100.00, 50.00, 50.00, NOW()),\n";
echo "(2, 'all_time', 3, 300, 2, 8, 3, 300.00, 80.00, 37.50, 37.50, NOW()),\n";
echo "(3, 'all_time', 4, 400, 3, 12, 4, 400.00, 120.00, 33.33, 33.33, NOW());\n\n";

// 20. Leaderboard Settings
echo "-- Leaderboard Settings\n";
echo "INSERT INTO `leaderboard_settings` (`id`, `setting_key`, `setting_value`, `description`, `is_active`, `created_at`) VALUES\n";
echo "(1, 'auto_refresh_interval', '60', 'Auto refresh interval in seconds', 1, NOW()),\n";
echo "(2, 'reset_daily_time', '00:00', 'Daily reset time', 1, NOW()),\n";
echo "(3, 'reset_weekly_day', 'monday', 'Weekly reset day', 1, NOW()),\n";
echo "(4, 'reset_monthly_day', '1', 'Monthly reset day', 1, NOW());\n\n";

// 21. Top Players
echo "-- Top Players\n";
echo "INSERT INTO `top_players` (`id`, `user_id`, `metric`, `value`, `calculated_at`) VALUES\n";
echo "(1, 2, 'wins', 5, NOW()),\n";
echo "(2, 2, 'earnings', 500.00, NOW()),\n";
echo "(3, 4, 'wins', 4, NOW()),\n";
echo "(4, 4, 'earnings', 400.00, NOW());\n\n";

// 22. Achievements
echo "-- Achievements\n";
echo "INSERT INTO `achievements` (`id`, `title`, `description`, `icon`, `badge_color`, `achievement_type`, `target_value`, `reward_type`, `reward_value`, `is_active`, `created_by`, `created_at`) VALUES\n";
echo "(1, 'First Win', 'Win your first game', 'trophy', 'gold', 'wins', 1, 'points', 10.00, 1, 1, NOW()),\n";
echo "(2, 'Winning Streak', 'Win 5 games in a row', 'fire', 'red', 'streak', 5, 'points', 50.00, 1, 1, NOW()),\n";
echo "(3, 'High Roller', 'Spend 1000 Birr', 'money', 'green', 'score', 1000.00, 'currency', 100.00, 1, 1, NOW());\n\n";

// 23. User Achievements
echo "-- User Achievements\n";
echo "INSERT INTO `user_achievements` (`id`, `user_id`, `achievement_id`, `progress`, `is_completed`, `completed_at`, `reward_claimed`, `created_at`) VALUES\n";
echo "(1, 2, 1, 1, 1, NOW(), 1, NOW()),\n";
echo "(2, 3, 1, 1, 1, NOW(), 1, NOW()),\n";
echo "(3, 4, 1, 1, 1, NOW(), 1, NOW());\n\n";

// 24. Referrals
echo "-- Referrals\n";
echo "INSERT INTO `referrals` (`id`, `referrer_user_id`, `referred_user_id`, `referral_code`, `reward_amount`, `status`, `created_at`) VALUES\n";
echo "(1, 1, 2, 'ADMIN001', 20.00, 'rewarded', NOW()),\n";
echo "(2, 2, 3, 'TEST001', 20.00, 'rewarded', NOW()),\n";
echo "(3, 3, 4, 'PLAYER001', 20.00, 'rewarded', NOW());\n\n";

// 25. Referral Statistics
echo "-- Referral Statistics\n";
echo "INSERT INTO `referral_statistics` (`id`, `user_id`, `total_referrals`, `successful_referrals`, `total_bonus_earned`, `current_role`, `created_at`) VALUES\n";
echo "(1, 1, 1, 1, 20.00, 'superadmin', NOW()),\n";
echo "(2, 2, 1, 1, 20.00, 'player', NOW()),\n";
echo "(3, 3, 1, 1, 20.00, 'player', NOW());\n\n";

// 26. Activity Log
echo "-- Activity Log\n";
echo "INSERT INTO `activity_log` (`id`, `scope`, `level`, `message`, `created_at`) VALUES\n";
echo "(1, 'system', 'info', 'System started', NOW()),\n";
echo "(2, 'game', 'info', 'Game created', NOW()),\n";
echo "(3, 'admin', 'warning', 'Admin login', NOW());\n\n";

// 27. User Activities
echo "-- User Activities\n";
echo "INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `description`, `scope`, `success`, `created_at`) VALUES\n";
echo "(1, 2, 'login', 'User logged in', 'security', 1, NOW()),\n";
echo "(2, 3, 'game_join', 'Joined game', 'game', 1, NOW()),\n";
echo "(3, 4, 'card_purchase', 'Purchased card', 'financial', 1, NOW());\n\n";

// 28. Sessions
echo "-- Sessions\n";
echo "INSERT INTO `sessions` (`id`, `user_id`, `session_token`, `expires_at`, `created_at`) VALUES\n";
echo "(1, 2, 'session_token_001', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW()),\n";
echo "(2, 3, 'session_token_002', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW()),\n";
echo "(3, 4, 'session_token_003', DATE_ADD(NOW(), INTERVAL 1 DAY), NOW());\n\n";

// 29. User Sessions
echo "-- User Sessions\n";
echo "INSERT INTO `user_sessions` (`id`, `user_id`, `session_id`, `login_time`, `last_activity`, `is_active`, `activity_count`, `created_at`) VALUES\n";
echo "(1, 2, 'session_001', NOW(), NOW(), 1, 5, NOW()),\n";
echo "(2, 3, 'session_002', NOW(), NOW(), 1, 3, NOW()),\n";
echo "(3, 4, 'session_003', NOW(), NOW(), 1, 7, NOW());\n\n";

// 30. Security Logs
echo "-- Security Logs\n";
echo "INSERT INTO `security_logs` (`id`, `user_id`, `event_type`, `severity`, `is_resolved`, `created_at`) VALUES\n";
echo "(1, 2, 'login_success', 'low', 1, NOW()),\n";
echo "(2, NULL, 'suspicious_activity', 'medium', 0, NOW()),\n";
echo "(3, 3, 'password_change', 'low', 1, NOW());\n\n";

// 31. Admin Activity Log
echo "-- Admin Activity Log\n";
echo "INSERT INTO `admin_activity_log` (`id`, `admin_id`, `action`, `description`, `created_at`) VALUES\n";
echo "(1, 1, 'create_game', 'Created new game', NOW()),\n";
echo "(2, 5, 'user_management', 'Updated user status', NOW()),\n";
echo "(3, 1, 'system_settings', 'Updated system settings', NOW());\n\n";

// 32. FAQs
echo "-- FAQs\n";
echo "INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `is_featured`, `created_by`, `created_at`) VALUES\n";
echo "(1, 'How do I play bingo?', 'Select a card and wait for numbers to be called.', 'gameplay', 1, 1, NOW()),\n";
echo "(2, 'How do I deposit money?', 'Use TeleBirr payment method.', 'payments', 1, 1, NOW()),\n";
echo "(3, 'What are the prizes?', 'Prizes depend on the game type and your winnings.', 'prizes', 0, 1, NOW());\n\n";

// 33. Fee Definitions
echo "-- Fee Definitions\n";
echo "INSERT INTO `fee_definitions` (`id`, `name`, `description`, `scope`, `calculation`, `value`, `is_active`, `created_at`) VALUES\n";
echo "(1, 'Platform Fee', 'General platform fee', 'platform', 'percent', 5.00, 1, NOW()),\n";
echo "(2, 'Game Fee', 'Fee per game', 'game', 'fixed', 1.00, 1, NOW()),\n";
echo "(3, 'Transaction Fee', 'Fee per transaction', 'platform', 'percent', 2.00, 1, NOW());\n\n";

// 34. Fee Ledger
echo "-- Fee Ledger\n";
echo "INSERT INTO `fee_ledger` (`id`, `fee_id`, `amount`, `created_at`) VALUES\n";
echo "(1, 1, 5.00, NOW()),\n";
echo "(2, 2, 1.00, NOW()),\n";
echo "(3, 3, 2.00, NOW());\n\n";

// 35. Home Page
echo "-- Home Page\n";
echo "INSERT INTO `home_page` (`id`, `title`, `subtitle`, `welcome_message`, `show_leaderboard`, `show_recent_winners`, `show_active_games`, `is_active`, `created_at`) VALUES\n";
echo "(1, 'NetSa Bingo', 'Welcome to the best bingo experience', 'Play and win big prizes!', 1, 1, 1, 1, NOW());\n\n";

// 36. Notifications
echo "-- Notifications\n";
echo "INSERT INTO `notifications` (`id`, `user_id`, `channel`, `subject`, `body`, `status`, `created_at`) VALUES\n";
echo "(1, 2, 'inapp', 'Welcome', 'Welcome to NetSa Bingo!', 'read', NOW()),\n";
echo "(2, 3, 'inapp', 'Game Started', 'Your game has started!', 'sent', NOW()),\n";
echo "(3, 4, 'inapp', 'Prize Won', 'Congratulations! You won a prize!', 'queued', NOW());\n\n";

// 37. Notification Templates
echo "-- Notification Templates\n";
echo "INSERT INTO `notification_templates` (`id`, `template_key`, `channel`, `subject`, `body`, `is_active`, `created_at`) VALUES\n";
echo "(1, 'welcome', 'inapp', 'Welcome', 'Welcome to NetSa Bingo, {{username}}!', 1, NOW()),\n";
echo "(2, 'game_win', 'inapp', 'Congratulations', 'You won {{amount}} Birr!', 1, NOW()),\n";
echo "(3, 'deposit_success', 'inapp', 'Deposit Confirmed', 'Your deposit of {{amount}} Birr has been confirmed.', 1, NOW());\n\n";

// 38. OTP Codes
echo "-- OTP Codes\n";
echo "INSERT INTO `otp_codes` (`id`, `phone_number`, `otp_code`, `user_id`, `created_at`, `expires_at`) VALUES\n";
echo "(1, '+251911000000', '123456', 1, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE)),\n";
echo "(2, '+251922000000', '654321', 2, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE));\n\n";

// 39. Support Tickets
echo "-- Support Tickets\n";
echo "INSERT INTO `support_tickets` (`id`, `subject`, `description`, `priority`, `category`, `status`, `created_by`, `created_at`) VALUES\n";
echo "(1, 'Game not loading', 'The game page is not loading properly', 'medium', 'technical', 'open', 2, NOW()),\n";
echo "(2, 'Payment issue', 'Deposit not reflecting in wallet', 'high', 'payments', 'in_progress', 3, NOW()),\n";
echo "(3, 'Account verification', 'Need help with account verification', 'low', 'account', 'closed', 4, NOW());\n\n";

// 40. Support Ticket Replies
echo "-- Support Ticket Replies\n";
echo "INSERT INTO `support_ticket_replies` (`id`, `ticket_id`, `message`, `created_by`, `created_at`) VALUES\n";
echo "(1, 1, 'We are investigating this issue.', 5, NOW()),\n";
echo "(2, 2, 'Please check your account after 24 hours.', 5, NOW()),\n";
echo "(3, 3, 'Your account has been verified.', 5, NOW());\n\n";

// 41. System Settings
echo "-- System Settings\n";
echo "INSERT INTO `system_settings` (`id`, `setting_key`, `value`, `description`, `created_at`) VALUES\n";
echo "(1, 'site_name', 'NetSa Bingo', 'Website name', NOW()),\n";
echo "(2, 'maintenance_mode', 'false', 'Maintenance mode status', NOW()),\n";
echo "(3, 'max_games_per_user', '5', 'Maximum games per user', NOW());\n\n";

// 42. Website Settings
echo "-- Website Settings\n";
echo "INSERT INTO `website_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `setting_category`, `description`, `created_at`) VALUES\n";
echo "(1, 'site_title', 'NetSa Bingo', 'text', 'general', 'Website title', NOW()),\n";
echo "(2, 'contact_email', 'support@netsabingo.com', 'email', 'contact', 'Support email', NOW()),\n";
echo "(3, 'currency', 'ETB', 'text', 'financial', 'Default currency', NOW());\n\n";

// 43. Winner Announcements
echo "-- Winner Announcements\n";
echo "INSERT INTO `winner_announcements` (`id`, `game_id`, `user_id`, `card_id`, `winning_number`, `prize_amount`, `is_displayed`, `created_at`) VALUES\n";
echo "(1, 1, 2, 1, 25, 100.00, 1, NOW()),\n";
echo "(2, 2, 4, 3, 42, 200.00, 1, NOW()),\n";
echo "(3, 3, 2, 1, 15, 500.00, 1, NOW());\n\n";

echo "SET FOREIGN_KEY_CHECKS = 1;\n\n";
echo "-- Seed data insertion completed\n";
?>