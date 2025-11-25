<?php
/**
 * Simple Test - Check if PHP is working
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>PHP Test</h1>";
echo "<p>✅ PHP is working!</p>";
echo "<p>PHP Version: " . phpversion() . "</p>";

// Test if we can read files
echo "<h2>File Tests</h2>";
$files = ['config.php', 'bot_dashboard.php', 'bot_manager.php'];
foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "✅ {$file} exists<br>";
        if (is_readable($path)) {
            echo "✅ {$file} is readable<br>";
        } else {
            echo "❌ {$file} is NOT readable<br>";
        }
    } else {
        echo "❌ {$file} NOT FOUND<br>";
    }
}

// Test config.php loading
echo "<h2>Config Test</h2>";
if (file_exists(__DIR__ . '/config.php')) {
    try {
        ob_start();
        require_once __DIR__ . '/config.php';
        ob_end_clean();
        echo "✅ config.php loaded without output<br>";
        
        // Check constants
        if (defined('BOT_TOKEN')) {
            echo "✅ BOT_TOKEN defined<br>";
        } else {
            echo "❌ BOT_TOKEN NOT defined<br>";
        }
    } catch (ParseError $e) {
        echo "❌ Parse Error: " . $e->getMessage() . "<br>";
        echo "Line: " . $e->getLine() . "<br>";
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "<br>";
    } catch (Error $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
        echo "Line: " . $e->getLine() . "<br>";
    }
} else {
    echo "❌ config.php not found<br>";
}

echo "<hr>";
echo "<p><a href='bot_dashboard.php?key=netsabingo_bot_2024_secure_key'>Try Dashboard</a></p>";

?>

