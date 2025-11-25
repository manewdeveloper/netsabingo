<?php
/**
 * Test Configuration File
 * Use this to check if config.php has any errors
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Config Test</h1>";

// Test 1: Check if config.php exists
echo "<h2>1. File Check</h2>";
if (file_exists(__DIR__ . '/config.php')) {
    echo "✅ config.php exists<br>";
} else {
    echo "❌ config.php NOT FOUND<br>";
    exit;
}

// Test 2: Try to include config.php
echo "<h2>2. Include Test</h2>";
try {
    require_once __DIR__ . '/config.php';
    echo "✅ config.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading config.php: " . $e->getMessage() . "<br>";
    exit;
} catch (Error $e) {
    echo "❌ PHP Error: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3: Check if constants are defined
echo "<h2>3. Constants Check</h2>";
$constants = ['BOT_TOKEN', 'DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'WEBSITE_URL', 'BOT_USERNAME'];
foreach ($constants as $const) {
    if (defined($const)) {
        $value = constant($const);
        if ($const === 'BOT_TOKEN' || $const === 'DB_PASSWORD') {
            echo "✅ {$const} is defined (value hidden)<br>";
        } else {
            echo "✅ {$const} = " . htmlspecialchars($value) . "<br>";
        }
    } else {
        echo "❌ {$const} is NOT defined<br>";
    }
}

// Test 4: Test database connection
echo "<h2>4. Database Connection Test</h2>";
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        echo "❌ Database connection failed: " . $conn->connect_error . "<br>";
    } else {
        echo "✅ Database connection successful!<br>";
        $conn->close();
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<p><strong>✅ All tests completed!</strong></p>";
echo "<p><a href='bot_dashboard.php?key=netsabingo_bot_2024_secure_key'>Go to Dashboard</a></p>";

?>

