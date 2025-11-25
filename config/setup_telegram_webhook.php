<?php
/**
 * Setup Telegram Bot Webhook
 * Run this on your production server to enable bot message handling
 */

require_once __DIR__ . '/telegram_auth.php';

$domain = $_SERVER['HTTP_HOST'] ?? 'netsabingo.et'; // Replace with your domain
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$webhookUrl = $protocol . '://' . $domain . '/telegram_bot.php';

$botToken = TELEGRAM_BOT_TOKEN;

if (empty($botToken)) {
    echo "❌ Bot token not configured. Run setup_telegram.php first.\n";
    exit(1);
}

echo "🔧 Setting up Telegram webhook...\n";
echo "📡 Webhook URL: {$webhookUrl}\n";
echo "🤖 Bot Token: " . substr($botToken, 0, 20) . "...\n\n";

// Set webhook
$url = "https://api.telegram.org/bot{$botToken}/setWebhook?url={$webhookUrl}";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($result && $result['ok']) {
    echo "✅ Webhook set successfully!\n";
    echo "📬 Bot will now receive messages at: {$webhookUrl}\n";

    // Test the webhook
    echo "\n🧪 Testing webhook...\n";
    $testUrl = "https://api.telegram.org/bot{$botToken}/getWebhookInfo";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $testUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $testResponse = curl_exec($ch);
    curl_close($ch);

    $testResult = json_decode($testResponse, true);
    if ($testResult && $testResult['ok']) {
        $info = $testResult['result'];
        echo "✅ Webhook Info:\n";
        echo "   URL: {$info['url']}\n";
        echo "   Pending updates: {$info['pending_update_count']}\n";
        echo "   Last error: " . ($info['last_error_message'] ?? 'None') . "\n";
    }
} else {
    echo "❌ Failed to set webhook!\n";
    echo "Response: {$response}\n";
    echo "\nTroubleshooting:\n";
    echo "1. Make sure your domain is accessible: {$webhookUrl}\n";
    echo "2. Check that telegram_bot.php is in the web root\n";
    echo "3. Verify bot token is correct\n";
    echo "4. Ensure SSL certificate is valid (HTTPS required)\n";
}

echo "\n🎉 Setup complete!\n";
?>