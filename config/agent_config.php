<?php
/**
 * Agent Configuration Manager
 * Setup and configure your AI agent integration
 */

require_once 'database.php';

class AgentConfig {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getPDOConnection();
    }
    
    /**
     * Initialize agent configuration
     */
    public function initializeConfig() {
        echo "🤖 NetSa Bingo AI Agent Configuration\n";
        echo "=====================================\n\n";
        
        // Check if database tables exist
        $this->checkDatabaseTables();
        
        // Get configuration values
        $configs = $this->getAllConfigs();
        
        echo "Current Configuration:\n";
        echo "----------------------\n";
        
        foreach ($configs as $key => $value) {
            if (in_array($key, ['telebirr_api_key', 'gemini_api_key', 'telegram_bot_token'])) {
                $displayValue = strlen($value) > 10 ? substr($value, 0, 10) . '...' : $value;
                echo "{$key}: {$displayValue}\n";
            } else {
                echo "{$key}: {$value}\n";
            }
        }
        
        echo "\nConfiguration Steps:\n";
        echo "--------------------\n";
        echo "1. ✅ Database tables created\n";
        echo "2. ⚠️  Update API keys below\n";
        echo "3. ⚠️  Set up Telegram bot\n";
        echo "4. ⚠️  Configure Telebirr integration\n";
        echo "5. ⚠️  Test the integration\n\n";
        
        $this->showConfigurationForm();
    }
    
    /**
     * Check if required database tables exist
     */
    private function checkDatabaseTables() {
        $requiredTables = [
            'agent_configs',
            'deposit_notifications', 
            'agent_logs',
            'telegram_subscribers'
        ];
        
        foreach ($requiredTables as $table) {
            $result = $this->pdo->query("SHOW TABLES LIKE '{$table}'");
            if ($result->rowCount() === 0) {
                echo "⚠️  Table '{$table}' not found. Please run agent_setup.sql first.\n";
                return false;
            }
        }
        
        echo "✅ All database tables exist\n";
        return true;
    }
    
    /**
     * Get all configurations
     */
    private function getAllConfigs() {
        $stmt = $this->pdo->query("SELECT config_key, config_value FROM agent_configs");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    /**
     * Show configuration form
     */
    private function showConfigurationForm() {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>AI Agent Configuration</title>
            <style>
                body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
                .config-section { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 8px; }
                .form-group { margin: 15px 0; }
                label { display: block; font-weight: bold; margin-bottom: 5px; }
                input[type="text"], input[type="url"], input[type="password"] { 
                    width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; 
                }
                .btn { background: #007cba; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; }
                .btn:hover { background: #005a87; }
                .success { color: green; padding: 10px; background: #d4edda; border-radius: 4px; }
                .error { color: red; padding: 10px; background: #f8d7da; border-radius: 4px; }
                .step { background: #e3f2fd; padding: 15px; margin: 10px 0; border-left: 4px solid #2196f3; }
            </style>
        </head>
        <body>
            <h1>🤖 NetSa Bingo AI Agent Setup</h1>
            
            <div class="step">
                <h3>Step 1: Get Your API Keys</h3>
                <p><strong>Telebirr:</strong> Register at <a href="https://merchant.telebirr.com" target="_blank">merchant.telebirr.com</a></p>
                <p><strong>Gemini AI:</strong> Get key from <a href="https://aistudio.google.com" target="_blank">Google AI Studio</a></p>
                <p><strong>Telegram:</strong> Create bot via <a href="https://t.me/botfather" target="_blank">@BotFather</a></p>
            </div>
            
            <form method="POST" action="">
                <div class="config-section">
                    <h3>🔑 API Configuration</h3>
                    
                    <div class="form-group">
                        <label for="telebirr_api_key">Telebirr API Key:</label>
                        <input type="password" id="telebirr_api_key" name="telebirr_api_key" 
                               placeholder="Enter your Telebirr API key" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telebirr_merchant_id">Telebirr Merchant ID:</label>
                        <input type="text" id="telebirr_merchant_id" name="telebirr_merchant_id" 
                               placeholder="Enter your Telebirr Merchant ID" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="gemini_api_key">Gemini AI API Key:</label>
                        <input type="password" id="gemini_api_key" name="gemini_api_key" 
                               placeholder="Enter your Gemini AI API key" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telegram_bot_token">Telegram Bot Token:</label>
                        <input type="password" id="telegram_bot_token" name="telegram_bot_token" 
                               placeholder="Enter your Telegram bot token" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telegram_channel_id">Telegram Channel ID:</label>
                        <input type="text" id="telegram_channel_id" name="telegram_channel_id" 
                               placeholder="@your_channel_id" required>
                    </div>
                </div>
                
                <div class="config-section">
                    <h3>⚙️ Agent Settings</h3>
                    
                    <div class="form-group">
                        <label for="notification_threshold">Minimum Deposit Amount (ETB):</label>
                        <input type="number" id="notification_threshold" name="notification_threshold" 
                               value="10.00" min="1" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="agent_enabled">Enable Agent:</label>
                        <select id="agent_enabled" name="agent_enabled">
                            <option value="true">Enabled</option>
                            <option value="false">Disabled</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn" name="save_config">💾 Save Configuration</button>
            </form>
            
            <?php
            if (isset($_POST['save_config'])) {
                $this->saveConfiguration($_POST);
            }
            ?>
            
            <div class="step">
                <h3>Step 2: Set Up Telegram Webhook</h3>
                <p>After saving configuration, run this command in your terminal:</p>
                <code style="background: #f0f0f0; padding: 10px; display: block;">
                    curl "https://api.telegram.org/bot&lt;YOUR_BOT_TOKEN&gt;/setWebhook?url=https://yourdomain.com/telegram_bot.php"
                </code>
            </div>
            
            <div class="step">
                <h3>Step 3: Test the Integration</h3>
                <p>1. Add the deposit form to your website</p>
                <p>2. Try making a test deposit</p>
                <p>3. Check Telegram for notifications</p>
                <p>4. Verify the agent is working correctly</p>
            </div>
        </body>
        </html>
        <?php
    }
    
    /**
     * Save configuration to database
     */
    private function saveConfiguration($data) {
        try {
            $configMap = [
                'telebirr_api_key' => $data['telebirr_api_key'],
                'telebirr_merchant_id' => $data['telebirr_merchant_id'],
                'gemini_api_key' => $data['gemini_api_key'],
                'telegram_bot_token' => $data['telegram_bot_token'],
                'telegram_channel_id' => $data['telegram_channel_id'],
                'notification_threshold' => $data['notification_threshold'],
                'agent_enabled' => $data['agent_enabled']
            ];
            
            foreach ($configMap as $key => $value) {
                $sql = "UPDATE agent_configs SET config_value = ?, updated_at = CURRENT_TIMESTAMP WHERE config_key = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$value, $key]);
            }
            
            echo '<div class="success">✅ Configuration saved successfully!</div>';
            
        } catch (Exception $e) {
            echo '<div class="error">❌ Error saving configuration: ' . $e->getMessage() . '</div>';
        }
    }
    
    /**
     * Test agent functionality
     */
    public function testAgent() {
        echo "🧪 Testing AI Agent Integration...\n\n";
        
        try {
            // Test database connection
            $stmt = $this->pdo->query("SELECT 1");
            echo "✅ Database connection: OK\n";
            
            // Test configuration loading
            $configs = $this->getAllConfigs();
            if (empty($configs)) {
                echo "❌ Configuration: Not found\n";
                return false;
            }
            echo "✅ Configuration loading: OK\n";
            
            // Test required API keys
            $requiredKeys = ['telebirr_api_key', 'gemini_api_key', 'telegram_bot_token'];
            foreach ($requiredKeys as $key) {
                if (empty($configs[$key]) || $configs[$key] === 'YOUR_' . strtoupper(str_replace('_', '', $key))) {
                    echo "❌ {$key}: Not configured\n";
                } else {
                    echo "✅ {$key}: Configured\n";
                }
            }
            
            // Test Telegram API
            if (!empty($configs['telegram_bot_token'])) {
                $telegramTest = $this->testTelegramAPI($configs['telegram_bot_token']);
                echo $telegramTest ? "✅ Telegram API: OK\n" : "❌ Telegram API: Failed\n";
            }
            
            // Test Gemini API
            if (!empty($configs['gemini_api_key'])) {
                $geminiTest = $this->testGeminiAPI($configs['gemini_api_key']);
                echo $geminiTest ? "✅ Gemini API: OK\n" : "❌ Gemini API: Failed\n";
            }
            
            echo "\n🎉 Agent testing completed!\n";
            
        } catch (Exception $e) {
            echo "❌ Test failed: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Test Telegram API connection
     */
    private function testTelegramAPI($botToken) {
        $url = "https://api.telegram.org/bot{$botToken}/getMe";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
    }
    
    /**
     * Test Gemini API connection
     */
    private function testGeminiAPI($apiKey) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => 'Hello, test message']
                    ]
                ]
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode === 200;
    }
}

// Handle command line usage
if (php_sapi_name() === 'cli') {
    $config = new AgentConfig();
    
    if (isset($argv[1]) && $argv[1] === 'test') {
        $config->testAgent();
    } else {
        $config->initializeConfig();
    }
}
?>
