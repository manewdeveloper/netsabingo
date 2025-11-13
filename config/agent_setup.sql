-- AI Agent Database Setup for NetSa Bingo

-- 1. Create agent configurations table
CREATE TABLE IF NOT EXISTS agent_configs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value TEXT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Create deposit notifications table
CREATE TABLE IF NOT EXISTS deposit_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_id VARCHAR(100) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    telebirr_reference VARCHAR(100),
    status ENUM('pending', 'verified', 'failed', 'completed') DEFAULT 'pending',
    telegram_message_id BIGINT,
    notification_sent BOOLEAN DEFAULT FALSE,
    verification_attempts INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- 3. Create agent logs table
CREATE TABLE IF NOT EXISTS agent_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_type ENUM('info', 'warning', 'error', 'success') NOT NULL,
    message TEXT NOT NULL,
    context JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Create telegram subscribers table
CREATE TABLE IF NOT EXISTS telegram_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id BIGINT UNIQUE NOT NULL,
    user_id INT,
    username VARCHAR(100),
    subscription_type ENUM('admin', 'player', 'system') DEFAULT 'player',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- 5. Insert default configurations
INSERT INTO agent_configs (config_key, config_value, description) VALUES
('telebirr_api_key', 'YOUR_TELEBIRR_API_KEY', 'Telebirr merchant API key'),
('telebirr_api_url', 'https://api.telebirr.com/et/payment/v1', 'Telebirr API endpoint'),
('telebirr_merchant_id', 'YOUR_MERCHANT_ID', 'Telebirr merchant ID'),
('gemini_api_key', 'YOUR_GEMINI_API_KEY', 'Google Gemini AI API key'),
('telegram_bot_token', 'YOUR_TELEGRAM_BOT_TOKEN', 'Telegram bot token'),
('telegram_channel_id', '@YOUR_CHANNEL_ID', 'Telegram channel for notifications'),
('agent_enabled', 'true', 'Enable/disable AI agent'),
('notification_threshold', '10.00', 'Minimum amount to trigger notification'),
('verification_timeout', '300', 'Timeout for payment verification in seconds')
ON DUPLICATE KEY UPDATE config_value = VALUES(config_value);

-- 6. Create indexes for better performance
CREATE INDEX idx_deposit_notifications_user_id ON deposit_notifications(user_id);
CREATE INDEX idx_deposit_notifications_status ON deposit_notifications(status);
CREATE INDEX idx_deposit_notifications_created_at ON deposit_notifications(created_at);
CREATE INDEX idx_agent_logs_type ON agent_logs(log_type);
CREATE INDEX idx_agent_logs_created_at ON agent_logs(created_at);
