<?php
/**
 * Website Settings Management Functions
 * 
 * This file contains functions for managing website-wide settings
 * including general settings, appearance, email configurations, etc.
 */

require_once 'database.php';

/**
 * Get website setting by key
 */
function getWebsiteSetting(string $key, $default = null) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row ? $row['setting_value'] : $default;
        
    } catch (Exception $e) {
        error_log("Get website setting error: " . $e->getMessage());
        return $default;
    }
}

/**
 * Update website setting
 */
function updateWebsiteSetting(string $key, $value): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Check if setting exists
        $stmt = $conn->prepare("SELECT id FROM website_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing setting
            $stmt = $conn->prepare("UPDATE website_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            $stmt->bind_param("ss", $value, $key);
        } else {
            // Insert new setting
            $stmt = $conn->prepare("INSERT INTO website_settings (setting_key, setting_value, created_at) VALUES (?, ?, NOW())");
            $stmt->bind_param("ss", $key, $value);
        }
        
        $success = $stmt->execute();
        $conn->commit();
        
        return $success;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update website setting error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all website settings grouped by category
 */
function getAllWebsiteSettings(): array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT setting_key, setting_value, setting_type, setting_category, description 
            FROM website_settings 
            ORDER BY setting_category, setting_key
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $category = $row['setting_category'];
            if (!isset($settings[$category])) {
                $settings[$category] = [];
            }
            $settings[$category][] = $row;
        }
        
        return $settings;
        
    } catch (Exception $e) {
        error_log("Get all website settings error: " . $e->getMessage());
        return [];
    }
}

/**
 * Initialize default website settings
 */
function initializeWebsiteSettings(): bool {
    $conn = getConnection();
    
    try {
        $defaultSettings = [
            // General Settings
            ['site_name', 'NetSa Bingo', 'text', 'general', 'Website name'],
            ['site_description', 'Ethiopia\'s Premier Online Bingo Platform', 'textarea', 'general', 'Website description'],
            ['site_keywords', 'bingo, online bingo, ethiopia, gaming', 'text', 'general', 'SEO keywords'],
            ['site_url', 'https://netsabingo.com', 'url', 'general', 'Website URL'],
            ['admin_email', 'admin@netsabingo.com', 'email', 'general', 'Administrator email'],
            ['maintenance_mode', 'false', 'boolean', 'general', 'Enable maintenance mode'],
            
            // Appearance Settings
            ['primary_color', '#8b5cf6', 'color', 'appearance', 'Primary theme color'],
            ['secondary_color', '#3b82f6', 'color', 'appearance', 'Secondary theme color'],
            ['accent_color', '#22c55e', 'color', 'appearance', 'Accent color'],
            ['dark_mode', 'true', 'boolean', 'appearance', 'Enable dark mode'],
            ['logo_text', 'NetSa Bingo', 'text', 'appearance', 'Logo text'],
            
            // Game Settings
            ['default_bet_amount', '10', 'number', 'game', 'Default bet amount in ETB'],
            ['min_bet_amount', '5', 'number', 'game', 'Minimum bet amount in ETB'],
            ['max_bet_amount', '1000', 'number', 'game', 'Maximum bet amount in ETB'],
            ['game_timer_seconds', '30', 'number', 'game', 'Timer duration for card selection'],
            ['auto_call_numbers', 'true', 'boolean', 'game', 'Enable automatic number calling'],
            
            // Payment Settings
            ['currency', 'ETB', 'text', 'payment', 'Default currency'],
            ['payment_gateway', 'telebirr', 'select', 'payment', 'Payment gateway provider'],
            ['transaction_fee_percent', '2.5', 'number', 'payment', 'Transaction fee percentage'],
            ['min_withdrawal', '50', 'number', 'payment', 'Minimum withdrawal amount in ETB'],
            ['max_withdrawal', '10000', 'number', 'payment', 'Maximum withdrawal amount in ETB'],
            
            // Email Settings
            ['smtp_host', 'smtp.gmail.com', 'text', 'email', 'SMTP server host'],
            ['smtp_port', '587', 'number', 'email', 'SMTP server port'],
            ['smtp_username', '', 'text', 'email', 'SMTP username'],
            ['smtp_password', '', 'password', 'email', 'SMTP password'],
            ['email_from_name', 'NetSa Bingo', 'text', 'email', 'From name for emails'],
            ['email_from_address', 'noreply@netsabingo.com', 'email', 'email', 'From address for emails'],
            
            // Security Settings
            ['session_timeout', '3600', 'number', 'security', 'Session timeout in seconds'],
            ['max_login_attempts', '5', 'number', 'security', 'Maximum login attempts'],
            ['password_min_length', '8', 'number', 'security', 'Minimum password length'],
            ['enable_2fa', 'false', 'boolean', 'security', 'Enable two-factor authentication'],
            
            // Notification Settings
            ['email_notifications', 'true', 'boolean', 'notification', 'Enable email notifications'],
            ['sms_notifications', 'false', 'boolean', 'notification', 'Enable SMS notifications'],
            ['push_notifications', 'true', 'boolean', 'notification', 'Enable push notifications'],
            
            // API Settings
            ['api_enabled', 'true', 'boolean', 'api', 'Enable API access'],
            ['api_rate_limit', '100', 'number', 'api', 'API rate limit per hour'],
            ['api_key_required', 'true', 'boolean', 'api', 'Require API key for access']
        ];
        
        $conn->begin_transaction();
        
        foreach ($defaultSettings as $setting) {
            $stmt = $conn->prepare("
                INSERT IGNORE INTO website_settings 
                (setting_key, setting_value, setting_type, setting_category, description, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("sssss", $setting[0], $setting[1], $setting[2], $setting[3], $setting[4]);
            $stmt->execute();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Initialize website settings error: " . $e->getMessage());
        return false;
    }
}

/**
 * Create website_settings table if it doesn't exist
 */
function createWebsiteSettingsTable(): bool {
    $conn = getConnection();
    
    try {
        $sql = "CREATE TABLE IF NOT EXISTS website_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            setting_type ENUM('text', 'number', 'boolean', 'email', 'url', 'color', 'textarea', 'password', 'select') DEFAULT 'text',
            setting_category VARCHAR(50) DEFAULT 'general',
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (setting_category),
            INDEX idx_key (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $conn->query($sql);
        
    } catch (Exception $e) {
        error_log("Create website settings table error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete website setting
 */
function deleteWebsiteSetting(string $key): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM website_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete website setting error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get settings by category
 */
function getSettingsByCategory(string $category): array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT setting_key, setting_value, setting_type, description 
            FROM website_settings 
            WHERE setting_category = ? 
            ORDER BY setting_key
        ");
        $stmt->bind_param("s", $category);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row;
        }
        
        return $settings;
        
    } catch (Exception $e) {
        error_log("Get settings by category error: " . $e->getMessage());
        return [];
    }
}

/**
 * Batch update settings
 */
function batchUpdateSettings(array $settings): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("
                INSERT INTO website_settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Batch update settings error: " . $e->getMessage());
        return false;
    }
}

// Initialize the table and default settings when this file is included
createWebsiteSettingsTable();
initializeWebsiteSettings();
?>
