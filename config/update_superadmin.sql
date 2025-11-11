-- Update users table to add superadmin role
ALTER TABLE `users` 
MODIFY COLUMN `role` enum('player','moderator','admin','superadmin') NOT NULL DEFAULT 'player';

-- Insert superadmin user with hardcoded credentials
INSERT INTO `users` (
    `uuid`, 
    `username`, 
    `email`, 
    `password_hash`, 
    `role`, 
    `status`, 
    `is_verified`, 
    `referral_code`, 
    `created_at`, 
    `updated_at`
) VALUES (
    UUID(),
    'cherean',
    'cherean@netsabingo.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: cherean123
    'superadmin',
    'active',
    1,
    'SUPERADMIN',
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE 
    `role` = 'superadmin',
    `password_hash` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    `updated_at` = NOW();

-- Create system settings table if it doesn't exist
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO `system_settings` (`key`, `value`, `description`) VALUES
('site_name', 'NetSA Bingo', 'The name of the website'),
('site_description', 'Ethiopia\'s Premier Online Bingo Platform', 'Site description'),
('admin_email', 'admin@netsabingo.com', 'Administrator email address'),
('maintenance_mode', 'false', 'Enable/disable maintenance mode'),
('max_login_attempts', '5', 'Maximum failed login attempts before lockout'),
('session_timeout', '1800', 'Session timeout in seconds'),
('enable_registration', 'true', 'Enable new user registration'),
('default_currency', 'ETB', 'Default currency for the platform'),
('min_deposit_amount', '10.00', 'Minimum deposit amount'),
('max_deposit_amount', '10000.00', 'Maximum deposit amount')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = NOW();

-- Create admin activity log table if it doesn't exist
CREATE TABLE IF NOT EXISTS `admin_activity_log` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_admin_activity_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create system backups table if it doesn't exist
CREATE TABLE IF NOT EXISTS `system_backups` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(500) NOT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `backup_type` enum('full','partial','users','games','transactions') NOT NULL DEFAULT 'full',
  `status` enum('pending','in_progress','completed','failed') NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_backup_type` (`backup_type`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_backup_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create security logs table if it doesn't exist
CREATE TABLE IF NOT EXISTS `security_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event_type` varchar(50) NOT NULL,
  `event_description` text DEFAULT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_severity` (`severity`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_is_resolved` (`is_resolved`),
  CONSTRAINT `fk_security_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_security_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample seed data for testing
-- Insert sample admin users
INSERT INTO `users` (`uuid`, `username`, `email`, `password_hash`, `role`, `status`, `is_verified`, `referral_code`, `created_at`, `updated_at`) VALUES
(UUID(), 'admin', 'admin@netsabingo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 1, 'ADMIN001', NOW(), NOW()),
(UUID(), 'moderator1', 'moderator1@netsabingo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 'active', 1, 'MOD001', NOW(), NOW())
ON DUPLICATE KEY UPDATE `updated_at` = NOW();

-- Insert sample players
INSERT INTO `users` (`uuid`, `username`, `email`, `password_hash`, `role`, `status`, `is_verified`, `referral_code`, `created_at`, `updated_at`) VALUES
(UUID(), 'player1', 'player1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', 1, 'PLAYER001', NOW(), NOW()),
(UUID(), 'player2', 'player2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', 1, 'PLAYER002', NOW(), NOW()),
(UUID(), 'player3', 'player3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', 1, 'PLAYER003', NOW(), NOW())
ON DUPLICATE KEY UPDATE `updated_at` = NOW();

-- Create wallets for the new users
INSERT INTO `wallets` (`user_id`, `currency`, `balance`, `is_locked`, `created_at`, `updated_at`)
SELECT u.id, 'ETB', 1000.00, 0, NOW(), NOW()
FROM `users` u
LEFT JOIN `wallets` w ON u.id = w.user_id AND w.currency = 'ETB'
WHERE u.id NOT IN (SELECT user_id FROM `wallets` WHERE currency = 'ETB')
AND u.role IN ('admin', 'superadmin', 'player');

-- Insert sample fee definitions
INSERT INTO `fee_definitions` (`name`, `description`, `scope`, `calculation`, `value`, `is_active`, `created_at`) VALUES
('Platform Fee', 'Standard platform revenue share', 'platform', 'percent', 5.000000, 1, NOW()),
('Transaction Fee', 'Processing fee for transactions', 'platform', 'fixed', 2.000000, 1, NOW()),
('Game Fee', 'Fee applied to each game', 'game', 'percent', 2.500000, 1, NOW())
ON DUPLICATE KEY UPDATE `updated_at` = NOW();

-- Insert sample activity logs
INSERT INTO `activity_log` (`actor_user_id`, `scope`, `level`, `message`, `created_at`) VALUES
((SELECT id FROM `users` WHERE username = 'cherean'), 'system', 'info', 'SuperAdmin system initialized', NOW()),
((SELECT id FROM `users` WHERE username = 'cherean'), 'admin', 'info', 'Database schema updated with superadmin role', NOW()),
((SELECT id FROM `users` WHERE username = 'cherean'), 'security', 'warning', 'SuperAdmin access enabled', NOW());

-- Update the original bingowebsite.sql file to include superadmin role
-- This will be used for fresh installations
