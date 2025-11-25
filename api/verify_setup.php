<?php
/**
 * Quick Verification Script
 * Simple check to verify everything is set up correctly
 */

header('Content-Type: application/json');

$results = [
    'timestamp' => date('Y-m-d H:i:s'),
    'checks' => [],
    'all_passed' => true
];

// Check 1: Files exist
$files = [
    'bot_manager.php',
    'keep_bot_alive.php',
    'setup_webhook.php',
    'bot_dashboard.php'
];

foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $results['checks'][] = [
        'name' => "File: $file",
        'status' => $exists ? 'pass' : 'fail',
        'message' => $exists ? 'Exists' : 'Not found'
    ];
    if (!$exists) $results['all_passed'] = false;
}

// Check 2: Database connection
try {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();
    $results['checks'][] = [
        'name' => 'Database Connection',
        'status' => $conn ? 'pass' : 'fail',
        'message' => $conn ? 'Connected' : 'Failed'
    ];
    if (!$conn) $results['all_passed'] = false;
} catch (Exception $e) {
    $results['checks'][] = [
        'name' => 'Database Connection',
        'status' => 'fail',
        'message' => $e->getMessage()
    ];
    $results['all_passed'] = false;
}

// Check 3: Telegram token
try {
    require_once __DIR__ . '/../config/telegram_auth.php';
    $token = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : '';
    $results['checks'][] = [
        'name' => 'Telegram Bot Token',
        'status' => !empty($token) ? 'pass' : 'fail',
        'message' => !empty($token) ? 'Configured' : 'Not configured'
    ];
    if (empty($token)) $results['all_passed'] = false;
} catch (Exception $e) {
    $results['checks'][] = [
        'name' => 'Telegram Bot Token',
        'status' => 'fail',
        'message' => $e->getMessage()
    ];
    $results['all_passed'] = false;
}

// Check 4: Python bot directory
$bot_dir = __DIR__ . '/../telegram_bot_python';
$results['checks'][] = [
    'name' => 'Python Bot Directory',
    'status' => is_dir($bot_dir) ? 'pass' : 'fail',
    'message' => is_dir($bot_dir) ? 'Exists' : 'Not found'
];
if (!is_dir($bot_dir)) $results['all_passed'] = false;

// Check 5: Main bot handler
$results['checks'][] = [
    'name' => 'Telegram Bot Handler',
    'status' => file_exists(__DIR__ . '/../telegram_bot.php') ? 'pass' : 'fail',
    'message' => file_exists(__DIR__ . '/../telegram_bot.php') ? 'Exists' : 'Not found'
];
if (!file_exists(__DIR__ . '/../telegram_bot.php')) $results['all_passed'] = false;

echo json_encode($results, JSON_PRETTY_PRINT);

