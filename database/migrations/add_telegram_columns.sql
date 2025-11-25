-- Migration: Add Telegram columns to users table
-- Date: 2025-01-XX
-- Description: Adds telegram_id and telegram_username columns to support Telegram authentication

-- Add telegram_id column
ALTER TABLE `users` 
ADD COLUMN `telegram_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER `phone`,
ADD COLUMN `telegram_username` VARCHAR(255) NULL DEFAULT NULL AFTER `telegram_id`,
ADD COLUMN `first_name` VARCHAR(100) NULL DEFAULT NULL AFTER `telegram_username`,
ADD COLUMN `last_name` VARCHAR(100) NULL DEFAULT NULL AFTER `first_name`;

-- Add index on telegram_id for faster lookups
CREATE INDEX `idx_telegram_id` ON `users` (`telegram_id`);

-- Add unique constraint on telegram_id (optional - uncomment if you want to enforce uniqueness)
-- ALTER TABLE `users` ADD UNIQUE KEY `unique_telegram_id` (`telegram_id`);

