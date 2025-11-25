<?php
/**
 * Database Connection Diagnostic Script
 * Upload this to your Plesk server and access via browser
 * DELETE THIS FILE AFTER TESTING (security risk)
 */

// Enable error display for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database configuration (from Plesk)
$host = 'mysql-db03.remote';
$port = 33636;
$dbname = 'bingowebsite';
$username = 'netsabingo';
$password = 'Cherean123,@';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Connection Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        .test-section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; border-radius: 4px; }
        .success { border-left-color: #28a745; background: #d4edda; }
        .error { border-left-color: #dc3545; background: #f8d7da; }
        .warning { border-left-color: #ffc107; background: #fff3cd; }
        .info { border-left-color: #17a2b8; background: #d1ecf1; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 12px; }
        code { color: #c7254e; background: #f9f2f4; padding: 2px 6px; border-radius: 3px; }
        .error-details { background: #fff; border: 1px solid #ddd; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .status-icon { font-size: 20px; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Connection Diagnostic Tool</h1>
        
        <div class="test-section info">
            <h3>📋 Connection Configuration</h3>
            <p><strong>Host:</strong> <code><?php echo htmlspecialchars($host); ?></code></p>
            <p><strong>Port:</strong> <code><?php echo htmlspecialchars($port); ?></code></p>
            <p><strong>Database:</strong> <code><?php echo htmlspecialchars($dbname); ?></code></p>
            <p><strong>Username:</strong> <code><?php echo htmlspecialchars($username); ?></code></p>
            <p><strong>Password:</strong> <code><?php echo str_repeat('*', strlen($password)); ?></code> (<?php echo strlen($password); ?> characters)</p>
            <p><strong>PHP Version:</strong> <code><?php echo phpversion(); ?></code></p>
            <p><strong>Server:</strong> <code><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></code></p>
        </div>
        
        <?php
        // Test 1: Check PHP Extensions
        echo '<div class="test-section">';
        echo '<h3>Test 1: PHP Extensions Check</h3>';
        
        $extensions = ['mysqli', 'pdo', 'pdo_mysql'];
        $allLoaded = true;
        
        foreach ($extensions as $ext) {
            if (extension_loaded($ext)) {
                echo '<p class="success"><span class="status-icon">✅</span> <code>' . $ext . '</code> extension is loaded</p>';
                if ($ext === 'mysqli') {
                    echo '<pre>mysqli version: ' . mysqli_get_client_info() . '</pre>';
                }
            } else {
                echo '<p class="error"><span class="status-icon">❌</span> <code>' . $ext . '</code> extension is NOT loaded</p>';
                $allLoaded = false;
            }
        }
        
        if (!$allLoaded) {
            echo '<div class="error-details">';
            echo '<strong>Solution:</strong> Contact your hosting provider to enable these PHP extensions.';
            echo '</div>';
        }
        echo '</div>';
        
        // Test 2: Test Network Connectivity
        echo '<div class="test-section">';
        echo '<h3>Test 2: Network Connectivity</h3>';
        
        $connectionString = $host . ':' . $port;
        $socket = @fsockopen($host, $port, $errno, $errstr, 5);
        
        if ($socket) {
            echo '<p class="success"><span class="status-icon">✅</span> Can connect to <code>' . $connectionString . '</code></p>';
            fclose($socket);
        } else {
            echo '<p class="error"><span class="status-icon">❌</span> Cannot connect to <code>' . $connectionString . '</code></p>';
            echo '<div class="error-details">';
            echo '<strong>Error:</strong> ' . $errstr . ' (Error #' . $errno . ')<br>';
            echo '<strong>Possible causes:</strong><ul>';
            echo '<li>Firewall blocking port ' . $port . '</li>';
            echo '<li>Host <code>' . $host . '</code> is not reachable</li>';
            echo '<li>MySQL server is down</li>';
            echo '<li>Port ' . $port . ' is not open</li>';
            echo '</ul></div>';
        }
        echo '</div>';
        
        // Test 3: Test mysqli Connection
        echo '<div class="test-section">';
        echo '<h3>Test 3: mysqli Connection Test</h3>';
        
        if (extension_loaded('mysqli')) {
            $mysqli = @new mysqli($host, $username, $password, $dbname, $port);
            
            if ($mysqli->connect_error) {
                echo '<p class="error"><span class="status-icon">❌</span> mysqli Connection Failed</p>';
                echo '<div class="error-details">';
                echo '<strong>Error Code:</strong> ' . $mysqli->connect_errno . '<br>';
                echo '<strong>Error Message:</strong> ' . $mysqli->connect_error . '<br>';
                
                // Provide specific solutions based on error code
                echo '<strong>Solutions:</strong><ul>';
                switch ($mysqli->connect_errno) {
                    case 1045:
                        echo '<li>❌ <strong>Access Denied:</strong> Username or password is incorrect</li>';
                        echo '<li>Check username: <code>' . htmlspecialchars($username) . '</code></li>';
                        echo '<li>Verify password in Plesk database user settings</li>';
                        break;
                    case 1049:
                        echo '<li>❌ <strong>Unknown Database:</strong> Database <code>' . htmlspecialchars($dbname) . '</code> does not exist</li>';
                        echo '<li>Check database name in Plesk</li>';
                        break;
                    case 2002:
                        echo '<li>❌ <strong>Can\'t connect to server:</strong> Host <code>' . htmlspecialchars($host) . '</code> is not reachable</li>';
                        echo '<li>Check if host name is correct</li>';
                        echo '<li>Verify network connectivity</li>';
                        break;
                    case 2003:
                        echo '<li>❌ <strong>Connection refused:</strong> MySQL server is not running or port is blocked</li>';
                        echo '<li>Check if MySQL server is running</li>';
                        echo '<li>Verify port <code>' . $port . '</code> is correct</li>';
                        break;
                    case 2013:
                        echo '<li>❌ <strong>Lost connection:</strong> Connection was lost during query</li>';
                        echo '<li>Check MySQL server logs</li>';
                        break;
                    default:
                        echo '<li>Check MySQL server status</li>';
                        echo '<li>Verify all credentials in Plesk</li>';
                        echo '<li>Check firewall rules</li>';
                }
                echo '</ul></div>';
            } else {
                echo '<p class="success"><span class="status-icon">✅</span> mysqli Connection Successful!</p>';
                echo '<pre>Server Info: ' . $mysqli->server_info . '</pre>';
                echo '<pre>Host Info: ' . $mysqli->host_info . '</pre>';
                
                // Test a simple query
                $result = $mysqli->query("SELECT VERSION() as version, DATABASE() as db");
                if ($result) {
                    $row = $result->fetch_assoc();
                    echo '<pre>MySQL Version: ' . $row['version'] . '</pre>';
                    echo '<pre>Current Database: ' . $row['db'] . '</pre>';
                }
                
                $mysqli->close();
            }
        } else {
            echo '<p class="warning"><span class="status-icon">⚠️</span> mysqli extension not available</p>';
        }
        echo '</div>';
        
        // Test 4: Test PDO Connection
        echo '<div class="test-section">';
        echo '<h3>Test 4: PDO Connection Test</h3>';
        
        if (extension_loaded('pdo_mysql')) {
            try {
                $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
                $pdo = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 10,
                ]);
                
                echo '<p class="success"><span class="status-icon">✅</span> PDO Connection Successful!</p>';
                
                // Test query
                $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as db");
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                echo '<pre>MySQL Version: ' . $row['version'] . '</pre>';
                echo '<pre>Current Database: ' . $row['db'] . '</pre>';
                
            } catch (PDOException $e) {
                echo '<p class="error"><span class="status-icon">❌</span> PDO Connection Failed</p>';
                echo '<div class="error-details">';
                echo '<strong>Error Code:</strong> ' . $e->getCode() . '<br>';
                echo '<strong>Error Message:</strong> ' . $e->getMessage() . '<br>';
                
                // Parse common PDO errors
                $errorMsg = $e->getMessage();
                echo '<strong>Analysis:</strong><ul>';
                
                if (strpos($errorMsg, 'Access denied') !== false) {
                    echo '<li>❌ <strong>Access Denied:</strong> Username or password incorrect</li>';
                    echo '<li>Double-check credentials in Plesk database user settings</li>';
                } elseif (strpos($errorMsg, 'Unknown database') !== false) {
                    echo '<li>❌ <strong>Database Not Found:</strong> Database name is incorrect</li>';
                    echo '<li>Verify database name: <code>' . htmlspecialchars($dbname) . '</code></li>';
                } elseif (strpos($errorMsg, 'Connection refused') !== false || strpos($errorMsg, 'getaddrinfo') !== false) {
                    echo '<li>❌ <strong>Cannot Connect:</strong> Host or port is incorrect</li>';
                    echo '<li>Check host: <code>' . htmlspecialchars($host) . '</code></li>';
                    echo '<li>Check port: <code>' . $port . '</code></li>';
                } elseif (strpos($errorMsg, 'timeout') !== false) {
                    echo '<li>❌ <strong>Connection Timeout:</strong> Server is not responding</li>';
                    echo '<li>Check if MySQL server is running</li>';
                    echo '<li>Verify firewall allows connection to port ' . $port . '</li>';
                } else {
                    echo '<li>Check all connection parameters</li>';
                    echo '<li>Verify MySQL server is running</li>';
                }
                
                echo '</ul></div>';
            }
        } else {
            echo '<p class="warning"><span class="status-icon">⚠️</span> PDO MySQL extension not available</p>';
        }
        echo '</div>';
        
        // Test 5: Check config/database.php file
        echo '<div class="test-section">';
        echo '<h3>Test 5: Configuration File Check</h3>';
        
        $configFile = __DIR__ . '/config/database.php';
        if (file_exists($configFile)) {
            echo '<p class="success"><span class="status-icon">✅</span> Configuration file exists: <code>' . $configFile . '</code></p>';
            
            // Check if constants are defined
            require_once $configFile;
            
            if (defined('DB_HOST') && defined('DB_PORT') && defined('DB_NAME') && defined('DB_USER')) {
                echo '<p class="success"><span class="status-icon">✅</span> Database constants are defined</p>';
                echo '<pre>DB_HOST: ' . DB_HOST . '
DB_PORT: ' . DB_PORT . '
DB_NAME: ' . DB_NAME . '
DB_USER: ' . DB_USER . '</pre>';
                
                // Compare with test values
                if (DB_HOST !== $host || DB_PORT !== $port || DB_NAME !== $dbname || DB_USER !== $username) {
                    echo '<div class="warning">';
                    echo '<strong>⚠️ Warning:</strong> Configuration file values differ from expected values!<br>';
                    echo 'Make sure config/database.php matches your Plesk database settings.';
                    echo '</div>';
                }
            } else {
                echo '<p class="error"><span class="status-icon">❌</span> Database constants are NOT defined in config file</p>';
            }
        } else {
            echo '<p class="error"><span class="status-icon">❌</span> Configuration file NOT found: <code>' . $configFile . '</code></p>';
        }
        echo '</div>';
        
        // Test 6: PHP Error Log Location
        echo '<div class="test-section info">';
        echo '<h3>Test 6: Error Log Information</h3>';
        echo '<p><strong>PHP Error Log:</strong> <code>' . ini_get('error_log') . '</code></p>';
        echo '<p><strong>Display Errors:</strong> ' . (ini_get('display_errors') ? 'On' : 'Off') . '</p>';
        echo '<p><strong>Log Errors:</strong> ' . (ini_get('log_errors') ? 'On' : 'Off') . '</p>';
        echo '<p><strong>Error Reporting:</strong> <code>' . error_reporting() . '</code></p>';
        echo '</div>';
        
        // Summary
        echo '<div class="test-section ' . ($allLoaded ? 'success' : 'warning') . '">';
        echo '<h3>📊 Diagnostic Summary</h3>';
        echo '<p>Review the test results above to identify the specific issue.</p>';
        echo '<p><strong>Common Issues:</strong></p>';
        echo '<ul>';
        echo '<li>❌ <strong>Access Denied (1045):</strong> Wrong username/password - Check Plesk database user settings</li>';
        echo '<li>❌ <strong>Unknown Database (1049):</strong> Wrong database name - Verify in Plesk</li>';
        echo '<li>❌ <strong>Connection Refused (2003):</strong> Host/port incorrect or server down</li>';
        echo '<li>❌ <strong>Network Error:</strong> Firewall blocking or host unreachable</li>';
        echo '<li>⚠️ <strong>Extension Missing:</strong> Contact hosting to enable mysqli/pdo_mysql</li>';
        echo '</ul>';
        echo '</div>';
        ?>
        
        <div class="test-section warning">
            <h3>⚠️ Security Warning</h3>
            <p><strong>DELETE THIS FILE</strong> after testing! It contains sensitive database information.</p>
            <p>This file should never be accessible in production.</p>
        </div>
    </div>
</body>
</html>

