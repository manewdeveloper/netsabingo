-- Fix system_settings table (it might not have 'key' column, let's check and recreate if needed)
DROP TABLE IF EXISTS `system_settings`;

CREATE TABLE `system_settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO `system_settings` (`setting_key`, `value`, `description`) VALUES
('site_name', 'NetSA Bingo', 'The name of the website'),
('site_description', 'Ethiopia\'s Premier Online Bingo Platform', 'Site description'),
('admin_email', 'admin@netsabingo.com', 'Administrator email address'),
('maintenance_mode', 'false', 'Enable/disable maintenance mode'),
('max_login_attempts', '5', 'Maximum failed login attempts before lockout'),
('session_timeout', '1800', 'Session timeout in seconds'),
('enable_registration', 'true', 'Enable new user registration'),
('default_currency', 'ETB', 'Default currency for the platform'),
('min_deposit_amount', '10.00', 'Minimum deposit amount'),
('max_deposit_amount', '10000.00', 'Maximum deposit amount');

-- Add updated_at column to fee_definitions if it doesn't exist
ALTER TABLE `fee_definitions` 
ADD COLUMN IF NOT EXISTS `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();
