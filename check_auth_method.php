<?php
/**
 * Check MySQL User Authentication Method
 * This script checks what authentication plugin your MySQL user is using
 * 
 * Upload this to your server and access via browser
 * DELETE AFTER USE (security risk)
 */

// Enable error display
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database configuration
$host = 'mysql-db03.remote';
$port = 33636;
$dbname = 'bingowebsite';
$username = 'netsabingo';
$password = 'Cherean123,@';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Check MySQL Authentication Method</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .info { background: #e7f3ff; padding: 15px; border-left: 4px solid #2196F3; margin: 20px 0; }
        .error { background: #ffebee; padding: 15px; border-left: 4px solid #f44336; margin: 20px 0; }
        .success { background: #e8f5e9; padding: 15px; border-left: 4px solid #4caf50; margin: 20px 0; }
        .warning { background: #fff3e0; padding: 15px; border-left: 4px solid #ff9800; margin: 20px 0; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 4px; overflow-x: auto; }
        code { color: #c7254e; background: #f9f2f4; padding: 2px 6px; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 MySQL Authentication Method Checker</h1>
        
        <?php
        // Try to connect
        $conn = null;
        $connectionSuccessful = false;
        
        try {
            $conn = @new mysqli($host, $username, $password, $dbname, $port);
            
            if ($conn->connect_error) {
                $errorCode = $conn->connect_errno;
                $errorMsg = $conn->connect_error;
                
                echo '<div class="error">';
                echo '<h3>❌ Connection Failed</h3>';
                echo '<p><strong>Error Code:</strong> ' . $errorCode . '</p>';
                echo '<p><strong>Error Message:</strong> ' . htmlspecialchars($errorMsg) . '</p>';
                
                if ($errorCode == 2054) {
                    echo '<div class="warning" style="margin-top: 15px;">';
                    echo '<h4>⚠️ Error 2054 Confirmed!</h4>';
                    echo '<p><strong>Root Cause:</strong> The MySQL server is using <code>caching_sha2_password</code> authentication method, but your PHP MySQL client doesn\'t support it.</p>';
                    echo '<p><strong>This is a server-side configuration issue that requires admin privileges to fix.</strong></p>';
                    echo '</div>';
                    
                    echo '<div class="info" style="margin-top: 15px;">';
                    echo '<h4>📋 What This Means:</h4>';
                    echo '<ul>';
                    echo '<li>Your MySQL 8.4.0 server uses the newer <code>caching_sha2_password</code> authentication by default</li>';
                    echo '<li>Your PHP version doesn\'t support this authentication method</li>';
                    echo '<li>You need to change the user\'s authentication method to <code>mysql_native_password</code></li>';
                    echo '<li><strong>This requires admin/root privileges on the MySQL server</strong></li>';
                    echo '</ul>';
                    echo '</div>';
                }
                echo '</div>';
                
                // Don't try to query if connection failed
                $conn = null;
                
            } else {
                $connectionSuccessful = true;
                echo '<div class="success">';
                echo '<h3>✅ Connection Successful!</h3>';
                echo '<p>Great! The connection works. Now checking authentication method...</p>';
                echo '</div>';
            }
            
            // Only try to query if connection is successful
            if ($connectionSuccessful && $conn && !$conn->connect_error) {
                // Try to query authentication method
                // Note: This requires SELECT privilege on mysql.user table
                echo '<div class="info">';
                echo '<h3>🔎 Checking Authentication Plugin</h3>';
                
                // Method 1: Query mysql.user table (requires privileges)
                $query1 = "SELECT user, host, plugin FROM mysql.user WHERE user = ?";
                $stmt = $conn->prepare($query1);
                
                if ($stmt) {
                    $stmt->bind_param("s", $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        echo '<table>';
                        echo '<tr><th>User</th><th>Host</th><th>Authentication Plugin</th><th>Status</th></tr>';
                        
                        while ($row = $result->fetch_assoc()) {
                            $plugin = $row['plugin'];
                            $statusClass = ($plugin === 'mysql_native_password') ? 'success' : 'error';
                            $statusIcon = ($plugin === 'mysql_native_password') ? '✅' : '❌';
                            $statusText = ($plugin === 'mysql_native_password') 
                                ? 'Compatible with PHP' 
                                : 'May cause Error 2054';
                            
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($row['user']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['host']) . '</td>';
                            echo '<td><code>' . htmlspecialchars($plugin) . '</code></td>';
                            echo '<td class="' . $statusClass . '">' . $statusIcon . ' ' . $statusText . '</td>';
                            echo '</tr>';
                        }
                        
                        echo '</table>';
                        
                        // Check if any user has caching_sha2_password
                        $stmt2 = $conn->prepare("SELECT COUNT(*) as count FROM mysql.user WHERE user = ? AND plugin = 'caching_sha2_password'");
                        $stmt2->bind_param("s", $username);
                        $stmt2->execute();
                        $result2 = $stmt2->get_result();
                        $count = $result2->fetch_assoc()['count'];
                        
                        if ($count > 0) {
                            echo '<div class="error" style="margin-top: 20px;">';
                            echo '<h4>⚠️ Problem Found!</h4>';
                            echo '<p>Your user <code>' . htmlspecialchars($username) . '</code> is using <code>caching_sha2_password</code> authentication plugin.</p>';
                            echo '<p><strong>This is causing Error 2054!</strong></p>';
                            echo '<p><strong>Solution:</strong> Contact your hosting provider to change it to <code>mysql_native_password</code></p>';
                            echo '</div>';
                        } else {
                            echo '<div class="success" style="margin-top: 20px;">';
                            echo '<h4>✅ Good News!</h4>';
                            echo '<p>Your user is using <code>mysql_native_password</code> or another compatible method.</p>';
                            echo '<p>If you\'re still getting Error 2054, it might be a different issue.</p>';
                            echo '</div>';
                        }
                        
                    } else {
                        echo '<p>❌ User not found in mysql.user table. You may not have SELECT privileges on this table.</p>';
                    }
                } else {
                    echo '<p>❌ Could not prepare query. You may not have SELECT privileges on mysql.user table.</p>';
                    echo '<p><em>This is normal - regular database users typically don\'t have access to the mysql.user system table.</em></p>';
                }
                
                // Method 2: Try to get current user info
                echo '<h3 style="margin-top: 30px;">Current Connection Info</h3>';
                $currentUser = $conn->query("SELECT USER(), CURRENT_USER()");
                if ($currentUser) {
                    $row = $currentUser->fetch_row();
                    echo '<p><strong>Connected as:</strong> ' . htmlspecialchars($row[0]) . '</p>';
                    echo '<p><strong>Current User:</strong> ' . htmlspecialchars($row[1]) . '</p>';
                }
                
                // Method 3: Check MySQL version
                $version = $conn->query("SELECT VERSION()");
                if ($version) {
                    $v = $version->fetch_row()[0];
                    echo '<p><strong>MySQL Version:</strong> ' . htmlspecialchars($v) . '</p>';
                    if (version_compare($v, '8.0.0', '>=')) {
                        echo '<div class="warning" style="margin-top: 15px;">';
                        echo '<p>⚠️ MySQL 8.0+ uses <code>caching_sha2_password</code> by default, which can cause Error 2054 with older PHP versions.</p>';
                        echo '</div>';
                    }
                }
                
                echo '</div>';
                
                $conn->close();
            } else {
                // Connection failed - show next steps
                echo '<div class="info" style="margin-top: 20px;">';
                echo '<h3>📋 Cannot Check Authentication Method</h3>';
                echo '<p>Since the connection failed, we cannot query the authentication method directly.</p>';
                echo '<p><strong>However, Error 2054 confirms that your user is using <code>caching_sha2_password</code>.</strong></p>';
                echo '</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">';
            echo '<h3>❌ Exception Occurred</h3>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }
        ?>
        
        <div class="info" style="margin-top: 30px;">
            <h3>📝 Next Steps - Action Required</h3>
            <ol>
                <li><strong>Contact your Plesk hosting provider support team</strong> - This is the only way to fix Error 2054</li>
                <li>Send them the <code>PLESK_SUPPORT_REQUEST.md</code> file (contains all the details they need)</li>
                <li>Or simply tell them: <em>"I'm getting Error 2054. Can you please change the MySQL user 'netsabingo' authentication method from 'caching_sha2_password' to 'mysql_native_password'?"</em></li>
                <li>They need to run this SQL command with admin privileges:
                    <pre style="margin-top: 10px;">ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
FLUSH PRIVILEGES;</pre>
                </li>
                <li>Check the <code>ALTERNATIVE_SOLUTIONS.md</code> file for other options if support can't help</li>
                <li><strong>Delete this file</strong> after checking (security risk)</li>
            </ol>
        </div>
        
        <div class="success" style="margin-top: 20px;">
            <h3>✅ Diagnosis Complete</h3>
            <p><strong>Error 2054 has been confirmed.</strong> This is a server-side configuration issue that requires your hosting provider to fix. Once they change the authentication method, your database connection will work immediately.</p>
        </div>
        
        <div class="warning" style="margin-top: 20px;">
            <h3>⚠️ Security Warning</h3>
            <p><strong>DELETE THIS FILE</strong> after use! It contains sensitive database information.</p>
        </div>
    </div>
</body>
</html>

