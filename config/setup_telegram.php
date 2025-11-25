<?php
/**
 * Setup Telegram Bot Configuration
 * Run this file once to save Telegram bot credentials to database
 */

require_once __DIR__ . '/database.php';

$botToken = '8237184223:AAGArpFFh1FQ9Vvf1vp_cITaTx2WFM-dVwA';
$botUsername = 'netsabingobot';

try {
    $conn = getConnection();
    
    // Check if agent_configs table exists, if not create it
    $conn->query("
        CREATE TABLE IF NOT EXISTS `agent_configs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `config_key` varchar(100) NOT NULL,
            `config_value` text NOT NULL,
            `description` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `config_key` (`config_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    
    // Insert or update Telegram bot token
    $stmt = $conn->prepare("
        INSERT INTO agent_configs (config_key, config_value, description) 
        VALUES ('telegram_bot_token', ?, 'Telegram Bot API Token')
        ON DUPLICATE KEY UPDATE 
            config_value = VALUES(config_value),
            updated_at = CURRENT_TIMESTAMP
    ");
    $stmt->bind_param("s", $botToken);
    $stmt->execute();
    
    // Insert or update Telegram bot username
    $stmt = $conn->prepare("
        INSERT INTO agent_configs (config_key, config_value, description) 
        VALUES ('telegram_bot_username', ?, 'Telegram Bot Username')
        ON DUPLICATE KEY UPDATE 
            config_value = VALUES(config_value),
            updated_at = CURRENT_TIMESTAMP
    ");
    $stmt->bind_param("s", $botUsername);
    $stmt->execute();
    
    echo "✅ Telegram bot configuration saved successfully!\n";
    echo "Bot Token: " . substr($botToken, 0, 20) . "...\n";
    echo "Bot Username: $botUsername\n";
    echo "\nYou can now use Telegram authentication on your login page.\n";
    
} catch (Exception $e) {
    echo "❌ Error setting up Telegram configuration: " . $e->getMessage() . "\n";
    error_log("Telegram setup error: " . $e->getMessage());
}
