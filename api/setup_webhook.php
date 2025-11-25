<?php
/**
 * Setup Telegram Webhook
 * Run this once to configure Telegram to send updates to your PHP handler
 * URL: https://netsabingo.et/api/setup_webhook.php
 */

require_once __DIR__ . '/../config/telegram_auth.php';

header('Content-Type: application/json');

$bot_token = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : '';

if (empty($bot_token)) {
    echo json_encode([
        'success' => false,
        'error' => 'Bot token not configured in config/telegram_auth.php'
    ]);
    exit;
}

// Get your domain
$domain = $_SERVER['HTTP_HOST'] ?? 'netsabingo.et';
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$webhook_url = $protocol . '://' . $domain . '/telegram_bot.php';

echo "Setting up webhook...\n";
echo "Bot Token: " . substr($bot_token, 0, 10) . "...\n";
echo "Webhook URL: $webhook_url\n\n";

// Set webhook
$url = "https://api.telegram.org/bot{$bot_token}/setWebhook";
$data = [
    'url' => $webhook_url,
    'allowed_updates' => ['message', 'callback_query', 'contact']
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

echo "Response:\n";
echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";

if ($result && $result['ok']) {
    echo "✅ Webhook set successfully!\n";
    echo "Your bot will now receive updates at: $webhook_url\n";
    
    // Get webhook info
    $info_url = "https://api.telegram.org/bot{$bot_token}/getWebhookInfo";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $info_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $info_response = curl_exec($ch);
    curl_close($ch);
    
    $info = json_decode($info_response, true);
    if ($info && $info['ok']) {
        echo "\nWebhook Info:\n";
        echo json_encode($info['result'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "❌ Failed to set webhook\n";
    echo "Error: " . ($result['description'] ?? 'Unknown error') . "\n";
}

