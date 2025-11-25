<?php
/**
 * Test Database Connection and Tables
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .ok { color: green; }
        .error { color: red; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Database Connection Test</h1>
    
    <?php
    try {
        $conn = Database::getConnection();
        echo "<p class='ok'>✅ Database connection successful!</p>";
        
        // Check if users table exists
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows > 0) {
            echo "<p class='ok'>✅ 'users' table exists</p>";
            
            // Check table structure
            $result = $conn->query("DESCRIBE users");
            echo "<h2>Users Table Structure:</h2>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Check if wallets table exists
            $result = $conn->query("SHOW TABLES LIKE 'wallets'");
            if ($result->num_rows > 0) {
                echo "<p class='ok'>✅ 'wallets' table exists</p>";
            } else {
                echo "<p class='error'>❌ 'wallets' table NOT FOUND</p>";
            }
            
            // Check if transactions table exists
            $result = $conn->query("SHOW TABLES LIKE 'transactions'");
            if ($result->num_rows > 0) {
                echo "<p class='ok'>✅ 'transactions' table exists</p>";
            } else {
                echo "<p class='error'>❌ 'transactions' table NOT FOUND</p>";
            }
            
            // Test saveUser function
            echo "<h2>Test saveUser Function:</h2>";
            $test_result = Database::saveUser(999999999, "Test User", "+251947006369");
            echo "<pre>" . json_encode($test_result, JSON_PRETTY_PRINT) . "</pre>";
            
            if ($test_result['success']) {
                echo "<p class='ok'>✅ saveUser function works!</p>";
                
                // Clean up test user
                $conn->query("DELETE FROM users WHERE telegram_id = 999999999");
                echo "<p>Test user cleaned up</p>";
            } else {
                echo "<p class='error'>❌ saveUser function failed: " . htmlspecialchars($test_result['error']) . "</p>";
            }
            
        } else {
            echo "<p class='error'>❌ 'users' table NOT FOUND</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Database Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    ?>
    
    <hr>
    <p><a href="view_logs.php?key=netsabingo_bot_2024_secure_key">View Error Logs</a></p>
    <p><a href="bot_dashboard.php?key=netsabingo_bot_2024_secure_key">Back to Dashboard</a></p>
</body>
</html>

