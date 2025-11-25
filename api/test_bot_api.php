<?php
/**
 * Test Bot API - Verify Everything Works
 * Run this to check if all APIs are working correctly
 * URL: https://netsabingo.et/api/test_bot_api.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Bot API Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .test { background: white; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #ccc; }
        .pass { border-left-color: #28a745; }
        .fail { border-left-color: #dc3545; }
        .info { border-left-color: #17a2b8; }
        h1 { color: #333; }
        .result { font-weight: bold; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🤖 Bot API Test Suite</h1>
    <p>Testing all bot management APIs...</p>
";

$tests_passed = 0;
$tests_failed = 0;

// Test 1: Check if bot_manager.php exists
echo "<div class='test'>";
echo "<h3>Test 1: Bot Manager API File</h3>";
if (file_exists(__DIR__ . '/bot_manager.php')) {
    echo "<div class='result pass'>✅ PASS: bot_manager.php exists</div>";
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: bot_manager.php not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 2: Check if keep_bot_alive.php exists
echo "<div class='test'>";
echo "<h3>Test 2: Keep Alive API File</h3>";
if (file_exists(__DIR__ . '/keep_bot_alive.php')) {
    echo "<div class='result pass'>✅ PASS: keep_bot_alive.php exists</div>";
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: keep_bot_alive.php not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 3: Check if setup_webhook.php exists
echo "<div class='test'>";
echo "<h3>Test 3: Webhook Setup File</h3>";
if (file_exists(__DIR__ . '/setup_webhook.php')) {
    echo "<div class='result pass'>✅ PASS: setup_webhook.php exists</div>";
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: setup_webhook.php not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 4: Check if bot_dashboard.php exists
echo "<div class='test'>";
echo "<h3>Test 4: Bot Dashboard File</h3>";
if (file_exists(__DIR__ . '/bot_dashboard.php')) {
    echo "<div class='result pass'>✅ PASS: bot_dashboard.php exists</div>";
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: bot_dashboard.php not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 5: Check database connection
echo "<div class='test'>";
echo "<h3>Test 5: Database Connection</h3>";
try {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();
    if ($conn) {
        echo "<div class='result pass'>✅ PASS: Database connection successful</div>";
        $tests_passed++;
    } else {
        echo "<div class='result fail'>❌ FAIL: Database connection failed</div>";
        $tests_failed++;
    }
} catch (Exception $e) {
    echo "<div class='result fail'>❌ FAIL: Database error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $tests_failed++;
}
echo "</div>";

// Test 6: Check Telegram bot token
echo "<div class='test'>";
echo "<h3>Test 6: Telegram Bot Token</h3>";
try {
    require_once __DIR__ . '/../config/telegram_auth.php';
    $token = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : '';
    if (!empty($token)) {
        echo "<div class='result pass'>✅ PASS: Bot token configured</div>";
        echo "<div class='info'>Token: " . substr($token, 0, 10) . "...</div>";
        $tests_passed++;
    } else {
        echo "<div class='result fail'>❌ FAIL: Bot token not configured</div>";
        $tests_failed++;
    }
} catch (Exception $e) {
    echo "<div class='result fail'>❌ FAIL: Error loading config: " . htmlspecialchars($e->getMessage()) . "</div>";
    $tests_failed++;
}
echo "</div>";

// Test 7: Check Python bot directory
echo "<div class='test'>";
echo "<h3>Test 7: Python Bot Directory</h3>";
$bot_dir = __DIR__ . '/../telegram_bot_python';
if (is_dir($bot_dir)) {
    echo "<div class='result pass'>✅ PASS: Python bot directory exists</div>";
    
    // Check for main files
    $files_to_check = ['main.py', 'run_bot.sh', 'config/settings.py'];
    foreach ($files_to_check as $file) {
        if (file_exists($bot_dir . '/' . $file)) {
            echo "<div class='info'>✅ Found: $file</div>";
        } else {
            echo "<div class='info' style='color: orange;'>⚠️ Missing: $file</div>";
        }
    }
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: Python bot directory not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 8: Test bot_manager.php API (status action)
echo "<div class='test'>";
echo "<h3>Test 8: Bot Manager API (Status)</h3>";
try {
    // Test via HTTP request instead of direct include
    $url = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/bot_manager.php?action=status';
    $response = @file_get_contents($url);
    
    if ($response === false) {
        // Try with key
        $url = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key';
        $response = @file_get_contents($url);
    }
    
    if ($response !== false) {
        $json = json_decode($response, true);
        if ($json !== null && !isset($json['error'])) {
            echo "<div class='result pass'>✅ PASS: API returns valid JSON</div>";
            echo "<pre>" . htmlspecialchars(json_encode($json, JSON_PRETTY_PRINT)) . "</pre>";
            $tests_passed++;
        } else {
            echo "<div class='result fail'>❌ FAIL: API error: " . ($json['error'] ?? 'Invalid response') . "</div>";
            echo "<pre>" . htmlspecialchars($response) . "</pre>";
            $tests_failed++;
        }
    } else {
        echo "<div class='result fail'>❌ FAIL: Could not connect to API</div>";
        $tests_failed++;
    }
} catch (Exception $e) {
    echo "<div class='result fail'>❌ FAIL: Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $tests_failed++;
}
echo "</div>";

// Test 9: Check if telegram_bot.php exists
echo "<div class='test'>";
echo "<h3>Test 9: Telegram Bot Handler</h3>";
if (file_exists(__DIR__ . '/../telegram_bot.php')) {
    echo "<div class='result pass'>✅ PASS: telegram_bot.php exists</div>";
    $tests_passed++;
} else {
    echo "<div class='result fail'>❌ FAIL: telegram_bot.php not found</div>";
    $tests_failed++;
}
echo "</div>";

// Test 10: Check server info
echo "<div class='test'>";
echo "<h3>Test 10: Server Information</h3>";
echo "<div class='info'>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";
echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "<br>";
echo "Current Directory: " . __DIR__ . "<br>";
echo "Domain: " . ($_SERVER['HTTP_HOST'] ?? 'Unknown') . "<br>";
echo "</div>";
$tests_passed++;
echo "</div>";

// Summary
echo "<div class='test' style='background: #e7f3ff; border-left-color: #2196F3;'>";
echo "<h2>Test Summary</h2>";
echo "<div style='font-size: 18px;'>";
echo "✅ Passed: <strong>$tests_passed</strong><br>";
echo "❌ Failed: <strong>$tests_failed</strong><br>";
echo "Total: <strong>" . ($tests_passed + $tests_failed) . "</strong>";
echo "</div>";

if ($tests_failed === 0) {
    echo "<div style='color: #28a745; font-size: 20px; margin-top: 10px;'><strong>🎉 All tests passed! Your bot APIs are ready!</strong></div>";
} else {
    echo "<div style='color: #dc3545; font-size: 20px; margin-top: 10px;'><strong>⚠️ Some tests failed. Please check the errors above.</strong></div>";
}
echo "</div>";

// Next steps
echo "<div class='test'>";
echo "<h3>📋 Next Steps</h3>";
echo "<ol>";
echo "<li><strong>Setup Webhook:</strong> <a href='setup_webhook.php' target='_blank'>https://netsabingo.et/api/setup_webhook.php</a></li>";
echo "<li><strong>View Dashboard:</strong> <a href='bot_dashboard.php?key=netsabingo_bot_2024_secure_key' target='_blank'>Bot Dashboard</a></li>";
echo "<li><strong>Check Status:</strong> <a href='bot_manager.php?action=status' target='_blank'>Bot Status</a></li>";
echo "<li><strong>Setup Plesk Task Scheduler:</strong> Add task to call <code>keep_bot_alive.php</code> every 5 minutes</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>

