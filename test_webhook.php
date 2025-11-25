<?php
// Simple test to check if webhook URL is accessible
echo "Webhook URL Test\n";
echo "================\n\n";

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$webhookUrl = $protocol . '://' . $host . '/telegram_bot.php';

echo "Your webhook URL: $webhookUrl\n\n";

// Test if the file exists
if (file_exists('telegram_bot.php')) {
    echo "✅ telegram_bot.php exists\n";
} else {
    echo "❌ telegram_bot.php not found\n";
}

// Test database connection
require_once 'config/database.php';
try {
    $conn = getConnection();
    echo "✅ Database connection successful\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please start MySQL service in XAMPP Control Panel\n";
}

// Test Telegram token
require_once 'config/telegram_auth.php';
$token = TELEGRAM_BOT_TOKEN;
if (!empty($token)) {
    echo "✅ Telegram token configured\n";
    echo "Bot Token: " . substr($token, 0, 20) . "...\n";
} else {
    echo "❌ Telegram token not configured\n";
}

echo "\nNext steps:\n";
echo "1. Start MySQL in XAMPP Control Panel\n";
echo "2. Run: php config/setup_telegram_webhook.php\n";
echo "3. Test the bot in Telegram\n";
?>