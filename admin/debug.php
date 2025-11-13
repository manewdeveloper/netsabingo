<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing basic functionality...<br>";

// Test 1: Include database file
try {
    require_once __DIR__ . '/../config/database.php';
    echo "✓ Database file included successfully<br>";
} catch (Exception $e) {
    echo "✗ Database file inclusion failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check if constants are defined
if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
    echo "✓ Database constants defined<br>";
} else {
    echo "✗ Database constants not defined<br>";
    exit;
}

// Test 3: Test database connection
try {
    $conn = getConnection();
    echo "✓ Database connection successful<br>";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 4: Test session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "✓ Session started<br>";
} else {
    echo "✓ Session already active<br>";
}

// Test 5: Test functions
$required_functions = ['isLoggedIn', 'hasRole', 'getCurrentUser'];
foreach ($required_functions as $func) {
    if (function_exists($func)) {
        echo "✓ Function $func exists<br>";
    } else {
        echo "✗ Function $func missing<br>";
    }
}

// Test 6: Test simple query
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $count = $result->fetch_assoc()['count'];
    echo "✓ Simple query successful: $count users in database<br>";
} catch (Exception $e) {
    echo "✗ Simple query failed: " . $e->getMessage() . "<br>";
}

echo "<br>All tests completed.<br>";
echo "<a href='analytics-simple.php'>Try Simple Analytics</a> | ";
echo "<a href='dashboard.php'>Back to Dashboard</a>";

?>
