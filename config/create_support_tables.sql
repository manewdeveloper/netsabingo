-- Create missing tables for documentation, support, and FAQ systems
-- Execute this SQL in your phpMyAdmin or MySQL client

-- Create admin_documents table for documentation system
CREATE TABLE IF NOT EXISTS `admin_documents` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `tags` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create support_tickets table for support system
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) NOT NULL,
  `description` longtext NOT NULL,
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `status` enum('open','in_progress','answered','closed') NOT NULL DEFAULT 'open',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `assigned_to` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_priority` (`priority`),
  KEY `idx_category` (`category`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_assigned_to` (`assigned_to`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create support_ticket_replies table for ticket communications
CREATE TABLE IF NOT EXISTS `support_ticket_replies` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `message` longtext NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ticket_id` (`ticket_id`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create faqs table for FAQ system
CREATE TABLE IF NOT EXISTS `faqs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` varchar(255) NOT NULL,
  `answer` longtext NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `order_index` int(11) NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_order_index` (`order_index`),
  KEY `idx_is_featured` (`is_featured`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraints (only if they don't exist)
-- Note: Execute these separately if the above tables were just created

-- For admin_documents table
ALTER TABLE `admin_documents` ADD CONSTRAINT `fk_admin_documents_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `admin_documents` ADD CONSTRAINT `fk_admin_documents_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- For support_tickets table
ALTER TABLE `support_tickets` ADD CONSTRAINT `fk_support_tickets_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `support_tickets` ADD CONSTRAINT `fk_support_tickets_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL;
ALTER TABLE `support_tickets` ADD CONSTRAINT `fk_support_tickets_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;
ALTER TABLE `support_tickets` ADD CONSTRAINT `fk_support_tickets_closed_by` FOREIGN KEY (`closed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- For support_ticket_replies table
ALTER TABLE `support_ticket_replies` ADD CONSTRAINT `fk_support_ticket_replies_ticket_id` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets`(`id`) ON DELETE CASCADE;
ALTER TABLE `support_ticket_replies` ADD CONSTRAINT `fk_support_ticket_replies_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE;

-- For faqs table
ALTER TABLE `faqs` ADD CONSTRAINT `fk_faqs_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `faqs` ADD CONSTRAINT `fk_faqs_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- Insert sample data for testing
INSERT INTO `admin_documents` (`title`, `content`, `category`, `created_by`) VALUES 
('Getting Started Guide', 'This comprehensive guide will help you navigate and manage the NetSa Bingo platform effectively. Learn about the dashboard, user management, games, payments, and more.', 'getting-started', 1),
('User Management Overview', 'Learn how to manage user accounts, roles, and permissions. This guide covers user registration, account verification, and administrative controls.', 'user-management', 1),
('Game Management System', 'Complete guide on creating and managing bingo games, card generation, and game monitoring.', 'games', 1),
('Payment Processing Guide', 'Understanding deposits, withdrawals, and transaction management in the NetSa Bingo platform.', 'payments', 1);

INSERT INTO `faqs` (`question`, `answer`, `category`, `order_index`, `is_featured`, `created_by`) VALUES 
('What is NetSa Bingo?', 'NetSa Bingo is Ethiopia\'s premier online bingo platform that offers exciting games, secure payments, and a vibrant community of players.', 'general', 1, 1, 1),
('How do I get started?', 'Simply register an account, make a deposit, and start playing! Our platform is designed to be user-friendly and intuitive for beginners.', 'general', 2, 0, 1),
('Is NetSa Bingo legal?', 'Yes, NetSa Bingo operates legally in Ethiopia with proper licensing and regulatory compliance.', 'general', 3, 0, 1),
('How do I reset my password?', 'Click on the "Forgot Password" link on the login page and follow the instructions sent to your email address.', 'account', 1, 1, 1),
('How can I update my profile information?', 'Navigate to the Profile section in your account dashboard where you can update your personal information and preferences.', 'account', 2, 0, 1),
('Is my account secure?', 'Yes, we use industry-standard encryption and security measures to protect your account and personal information.', 'account', 3, 0, 1),
('What payment methods are accepted?', 'We accept various payment methods including bank transfers, mobile money, and other local payment options.', 'payments', 1, 1, 1),
('How long do deposits take to process?', 'Deposits are typically processed instantly, but some methods may take up to 24 hours for verification.', 'payments', 2, 0, 1),
('What is the minimum deposit amount?', 'The minimum deposit amount is 10 ETB, but this may vary based on your chosen payment method.', 'payments', 3, 0, 1),
('How do I play bingo?', 'Purchase cards, wait for the game to start, and mark off numbers as they are called. Complete patterns to win prizes!', 'games', 1, 1, 1),
('What are the different game types?', 'We offer various bingo game types including 75-ball, 90-ball, and special pattern games with different prizes.', 'games', 2, 0, 1),
('How are winners determined?', 'Winners are automatically determined when a player completes the required pattern first. Our system ensures fair play.', 'games', 3, 0, 1);

INSERT INTO `support_tickets` (`subject`, `description`, `priority`, `category`, `created_by`) VALUES 
('Login Issue', 'I am unable to log into my account. I keep getting an invalid password error.', 'high', 'technical', 2),
('Deposit Question', 'I made a deposit but it hasn\'t appeared in my wallet yet.', 'medium', 'billing', 3),
('Game Problem', 'The game froze during the last round and I lost my card.', 'high', 'technical', 4);

SELECT 'All tables created successfully with sample data!' as status;
