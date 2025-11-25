<?php
/**
 * Test callback handling
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bot_simple.php';

// Get the last update from log
$log_file = __DIR__ . '/bot.log';
$error_log_file = __DIR__ . '/bot_error.log';

echo "<h1>Telegram Bot Callback Test</h1>";

echo "<h2>Recent Log Entries (last 50 lines):</h2>";
echo "<pre>";
$lines = file($log_file);
if ($lines) {
    $recent = array_slice($lines, -50);
    echo htmlspecialchars(implode('', $recent));
} else {
    echo "No log entries found.";
}
echo "</pre>";

echo "<h2>Recent Error Log Entries (last 50 lines):</h2>";
echo "<pre>";
if (file_exists($error_log_file)) {
    $error_lines = file($error_log_file);
    if ($error_lines) {
        $recent_errors = array_slice($error_lines, -50);
        echo htmlspecialchars(implode('', $recent_errors));
    } else {
        echo "No error log entries found.";
    }
} else {
    echo "Error log file does not exist.";
}
echo "</pre>";

echo "<h2>Test Direct API Call:</h2>";
echo "<p>Testing bot token and API connection...</p>";

$bot = new TelegramBot(BOT_TOKEN);
$test_result = $bot->sendMessage([
    'chat_id' => 123456789, // Replace with your chat ID
    'text' => 'Test message - if you see this, the bot API is working!'
]);

echo "<pre>";
echo "API Test Result: " . json_encode($test_result, JSON_PRETTY_PRINT);
echo "</pre>";

