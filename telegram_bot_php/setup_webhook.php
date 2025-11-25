<?php
/**
 * Setup Webhook Script
 * 
 * Run this once to set up the webhook URL
 * Usage: php setup_webhook.php
 */

require_once __DIR__ . '/config.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;
use Longman\TelegramBot\Exception\TelegramException;

try {
    $telegram = new Telegram(BOT_TOKEN, BOT_USERNAME);
    
    // Set webhook URL (replace with your actual domain)
    $webhook_url = WEBSITE_URL . '/telegram_bot_php/bot.php';
    
    $result = Request::setWebhook([
        'url' => $webhook_url,
        'allowed_updates' => ['message', 'callback_query']
    ]);
    
    if ($result->isOk()) {
        echo "✅ Webhook set successfully!\n";
        echo "URL: " . $webhook_url . "\n";
        
        // Get webhook info
        $webhook_info = Request::getWebhookInfo();
        if ($webhook_info->isOk()) {
            $info = $webhook_info->getResult();
            echo "\n📊 Webhook Info:\n";
            echo "URL: " . ($info->getUrl() ?? 'Not set') . "\n";
            echo "Pending Updates: " . ($info->getPendingUpdateCount() ?? 0) . "\n";
            echo "Last Error: " . ($info->getLastErrorMessage() ?? 'None') . "\n";
        }
    } else {
        echo "❌ Failed to set webhook: " . $result->getDescription() . "\n";
    }
    
} catch (TelegramException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

