<?php
/**
 * Check if PHP Bot is Working
 * This verifies your Telegram bot via PHP webhook
 */

require_once __DIR__ . '/../config/telegram_auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$status = [
    'php_bot' => [
        'webhook_setup' => false,
        'handler_exists' => false,
        'database_connected' => false,
        'bot_token_configured' => false
    ],
    'python_bots' => [
        'main_bot' => ['installed' => false, 'running' => false],
        'admin_bot' => ['installed' => false, 'running' => false]
    ]
];

// Check PHP bot handler
$php_handler = __DIR__ . '/../telegram_bot.php';
$status['php_bot']['handler_exists'] = file_exists($php_handler);

// Check database
try {
    $conn = getConnection();
    $status['php_bot']['database_connected'] = ($conn !== null);
} catch (Exception $e) {
    $status['php_bot']['database_error'] = $e->getMessage();
}

// Check bot token
$token = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : '';
$status['php_bot']['bot_token_configured'] = !empty($token);

// Check webhook
if (!empty($token)) {
    $webhook_url = "https://api.telegram.org/bot{$token}/getWebhookInfo";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $webhook_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $webhook_info = json_decode($response, true);
    if ($webhook_info && $webhook_info['ok']) {
        $status['php_bot']['webhook_setup'] = true;
        $status['php_bot']['webhook_url'] = $webhook_info['result']['url'] ?? '';
        $status['php_bot']['pending_updates'] = $webhook_info['result']['pending_update_count'] ?? 0;
    }
}

// Check Python bots
$main_bot_dir = __DIR__ . '/../telegram_bot_python';
$admin_bot_dir = __DIR__ . '/../telegram_bot_admin';

$status['python_bots']['main_bot']['installed'] = file_exists($main_bot_dir . '/main.py');
$status['python_bots']['admin_bot']['installed'] = file_exists($admin_bot_dir . '/admin_main.py');

// Check if running
exec("pgrep -f 'python.*main.py'", $main_output);
$status['python_bots']['main_bot']['running'] = !empty($main_output);

exec("pgrep -f 'python.*admin_main.py'", $admin_output);
$status['python_bots']['admin_bot']['running'] = !empty($admin_output);

// Summary
$php_working = $status['php_bot']['handler_exists'] && 
              $status['php_bot']['database_connected'] && 
              $status['php_bot']['bot_token_configured'] &&
              $status['php_bot']['webhook_setup'];

$status['summary'] = [
    'php_bot_working' => $php_working,
    'python_bots_working' => $status['python_bots']['main_bot']['running'] && $status['python_bots']['admin_bot']['running'],
    'recommendation' => $php_working ? 
        '✅ PHP bot is working! Your bot is live via PHP webhook.' : 
        '⚠️ PHP bot needs configuration. Check webhook setup.'
];

echo json_encode($status, JSON_PRETTY_PRINT);

