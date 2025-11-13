-- Enhanced User Activities Table Migration
-- This script adds additional columns to track comprehensive user activity data

-- Add new columns to user_activities table
ALTER TABLE `user_activities` 
ADD COLUMN `scope` enum('system','admin','game','security','financial','social') NOT NULL DEFAULT 'system' AFTER `user_agent`,
ADD COLUMN `session_id` varchar(255) DEFAULT NULL AFTER `scope`,
ADD COLUMN `device_type` enum('desktop','mobile','tablet','unknown') NOT NULL DEFAULT 'unknown' AFTER `session_id`,
ADD COLUMN `browser` varchar(50) DEFAULT NULL AFTER `device_type`,
ADD COLUMN `operating_system` varchar(50) DEFAULT NULL AFTER `browser`,
ADD COLUMN `location_country` varchar(100) DEFAULT NULL AFTER `operating_system`,
ADD COLUMN `location_city` varchar(100) DEFAULT NULL AFTER `location_country`,
ADD COLUMN `previous_activity_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `location_city`,
ADD COLUMN `duration_seconds` int(10) UNSIGNED DEFAULT NULL AFTER `previous_activity_id`,
ADD COLUMN `success` tinyint(1) NOT NULL DEFAULT 1 AFTER `duration_seconds`,
ADD COLUMN `error_message` text DEFAULT NULL AFTER `success`,
ADD COLUMN `reference_id` varchar(100) DEFAULT NULL AFTER `error_message`,
ADD COLUMN `amount` decimal(18,6) DEFAULT NULL AFTER `reference_id`,
ADD COLUMN `currency` varchar(3) DEFAULT 'ETB' AFTER `amount`,
ADD COLUMN `game_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `currency`,
ADD COLUMN `card_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `game_id`,
ADD COLUMN `transaction_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `card_id`,
ADD COLUMN `risk_score` int(10) UNSIGNED DEFAULT 0 AFTER `transaction_id`,
ADD COLUMN `is_suspicious` tinyint(1) NOT NULL DEFAULT 0 AFTER `risk_score`,
ADD COLUMN `requires_review` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_suspicious`,
ADD COLUMN `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL AFTER `requires_review`,
ADD COLUMN `reviewed_at` datetime DEFAULT NULL AFTER `reviewed_by`,
ADD COLUMN `review_notes` text DEFAULT NULL AFTER `reviewed_at`,
ADD COLUMN `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `review_notes`;

-- Add indexes for better performance
ALTER TABLE `user_activities`
ADD INDEX `idx_user_activities_user_id` (`user_id`),
ADD INDEX `idx_user_activities_activity_type` (`activity_type`),
ADD INDEX `idx_user_activities_scope` (`scope`),
ADD INDEX `idx_user_activities_created_at` (`created_at`),
ADD INDEX `idx_user_activities_ip_address` (`ip_address`),
ADD INDEX `idx_user_activities_session_id` (`session_id`),
ADD INDEX `idx_user_activities_game_id` (`game_id`),
ADD INDEX `idx_user_activities_transaction_id` (`transaction_id`),
ADD INDEX `idx_user_activities_risk_score` (`risk_score`),
ADD INDEX `idx_user_activities_requires_review` (`requires_review`),
ADD INDEX `idx_user_activities_is_suspicious` (`is_suspicious`),
ADD INDEX `idx_user_activities_device_type` (`device_type`),
ADD INDEX `idx_user_activities_location_country` (`location_country`);

-- Add foreign key constraints
ALTER TABLE `user_activities`
ADD CONSTRAINT `fk_user_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT `fk_user_activities_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
ADD CONSTRAINT `fk_user_activities_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
ADD CONSTRAINT `fk_user_activities_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
ADD CONSTRAINT `fk_user_activities_previous_activity` FOREIGN KEY (`previous_activity_id`) REFERENCES `user_activities` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
ADD CONSTRAINT `fk_user_activities_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Create user_sessions table for session tracking
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `ip_address` varbinary(16) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `device_type` enum('desktop','mobile','tablet','unknown') NOT NULL DEFAULT 'unknown',
  `browser` varchar(50) DEFAULT NULL,
  `operating_system` varchar(50) DEFAULT NULL,
  `location_country` varchar(100) DEFAULT NULL,
  `location_city` varchar(100) DEFAULT NULL,
  `login_time` datetime NOT NULL DEFAULT current_timestamp(),
  `last_activity` datetime NOT NULL DEFAULT current_timestamp(),
  `logout_time` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `activity_count` int(10) UNSIGNED DEFAULT 0,
  `duration_seconds` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_session_id` (`session_id`),
  KEY `idx_user_sessions_user_id` (`user_id`),
  KEY `idx_user_sessions_ip_address` (`ip_address`),
  KEY `idx_user_sessions_login_time` (`login_time`),
  KEY `idx_user_sessions_last_activity` (`last_activity`),
  KEY `idx_user_sessions_is_active` (`is_active`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity_patterns table for pattern detection
CREATE TABLE IF NOT EXISTS `activity_patterns` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `pattern_type` enum('login_time','activity_frequency','location_change','device_change','unusual_behavior') NOT NULL,
  `pattern_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`pattern_data`)),
  `risk_level` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `detected_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen` datetime NOT NULL DEFAULT current_timestamp(),
  `occurrence_count` int(10) UNSIGNED DEFAULT 1,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_patterns_user_id` (`user_id`),
  KEY `idx_activity_patterns_pattern_type` (`pattern_type`),
  KEY `idx_activity_patterns_risk_level` (`risk_level`),
  KEY `idx_activity_patterns_is_active` (`is_active`),
  KEY `idx_activity_patterns_detected_at` (`detected_at`),
  CONSTRAINT `fk_activity_patterns_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_activity_patterns_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity_alerts table for real-time monitoring
CREATE TABLE IF NOT EXISTS `activity_alerts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `activity_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `alert_type` enum('suspicious_activity','security_breach','unusual_behavior','high_value_transaction','multiple_failed_logins','location_anomaly') NOT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `alert_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`alert_data`)),
  `is_acknowledged` tinyint(1) NOT NULL DEFAULT 0,
  `acknowledged_by` bigint(20) UNSIGNED DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT NULL,
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolution_notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_alerts_activity_id` (`activity_id`),
  KEY `idx_activity_alerts_user_id` (`user_id`),
  KEY `idx_activity_alerts_alert_type` (`alert_type`),
  KEY `idx_activity_alerts_severity` (`severity`),
  KEY `idx_activity_alerts_is_acknowledged` (`is_acknowledged`),
  KEY `idx_activity_alerts_is_resolved` (`is_resolved`),
  KEY `idx_activity_alerts_created_at` (`created_at`),
  CONSTRAINT `fk_activity_alerts_activity` FOREIGN KEY (`activity_id`) REFERENCES `user_activities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_activity_alerts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_activity_alerts_acknowledged_by` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_activity_alerts_resolved_by` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create view for comprehensive activity monitoring
CREATE OR REPLACE VIEW `v_user_activity_summary` AS
SELECT 
    ua.id,
    ua.user_id,
    u.username,
    u.email,
    u.role as user_role,
    u.status as user_status,
    ua.activity_type,
    ua.description,
    ua.scope,
    ua.ip_address,
    ua.user_agent,
    ua.device_type,
    ua.browser,
    ua.operating_system,
    ua.location_country,
    ua.location_city,
    ua.session_id,
    ua.amount,
    ua.currency,
    ua.game_id,
    ua.transaction_id,
    ua.risk_score,
    ua.is_suspicious,
    ua.requires_review,
    ua.success,
    ua.error_message,
    ua.created_at,
    ua.updated_at,
    w.balance as current_balance,
    (SELECT COUNT(*) FROM user_activities ua2 WHERE ua2.user_id = ua.user_id) as total_activities,
    (SELECT COUNT(*) FROM user_activities ua2 WHERE ua2.user_id = ua.user_id AND ua2.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as activities_24h,
    (SELECT COUNT(*) FROM user_activities ua2 WHERE ua2.user_id = ua.user_id AND ua2.activity_type = 'failed_login' AND ua2.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as failed_logins_24h,
    (SELECT MAX(created_at) FROM user_activities ua3 WHERE ua3.user_id = ua.user_id AND ua3.created_at < ua.created_at) as previous_activity,
    DATEDIFF(NOW(), ua.created_at) as days_ago,
    TIME_TO_SEC(TIMEDIFF(NOW(), ua.created_at)) as seconds_ago,
    CASE 
        WHEN ua.risk_score >= 70 THEN 'Critical'
        WHEN ua.risk_score >= 50 THEN 'High'
        WHEN ua.risk_score >= 30 THEN 'Medium'
        ELSE 'Low'
    END as risk_level
FROM user_activities ua
LEFT JOIN users u ON ua.user_id = u.id
LEFT JOIN wallets w ON u.id = w.user_id;

-- Create view for suspicious activities
CREATE OR REPLACE VIEW `v_suspicious_activities` AS
SELECT 
    ua.*,
    u.username,
    u.email,
    CASE 
        WHEN ua.risk_score >= 70 THEN 'Critical'
        WHEN ua.risk_score >= 50 THEN 'High'
        WHEN ua.risk_score >= 30 THEN 'Medium'
        ELSE 'Low'
    END as risk_level,
    (SELECT COUNT(*) FROM activity_alerts aa WHERE aa.activity_id = ua.id AND aa.is_resolved = 0) as unresolved_alerts
FROM user_activities ua
LEFT JOIN users u ON ua.user_id = u.id
WHERE ua.is_suspicious = 1 
   OR ua.requires_review = 1 
   OR ua.risk_score >= 30
ORDER BY ua.risk_score DESC, ua.created_at DESC;

-- Create view for user activity timeline
CREATE OR REPLACE VIEW `v_user_activity_timeline` AS
SELECT 
    ua.user_id,
    u.username,
    ua.activity_type,
    ua.description,
    ua.scope,
    ua.device_type,
    ua.location_country,
    ua.location_city,
    ua.created_at,
    ua.risk_score,
    ua.success,
    LAG(ua.created_at) OVER (PARTITION BY ua.user_id ORDER BY ua.created_at) as previous_activity_time,
    TIMESTAMPDIFF(SECOND, LAG(ua.created_at) OVER (PARTITION BY ua.user_id ORDER BY ua.created_at), ua.created_at) as time_since_previous,
    ROW_NUMBER() OVER (PARTITION BY ua.user_id ORDER BY ua.created_at DESC) as activity_sequence
FROM user_activities ua
LEFT JOIN users u ON ua.user_id = u.id
ORDER BY ua.user_id, ua.created_at DESC;
