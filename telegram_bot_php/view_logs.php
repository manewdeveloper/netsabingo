<?php
/**
 * View Bot Logs
 * Simple tool to view error logs and debug issues
 */

$key = $_GET['key'] ?? '';
if ($key !== 'netsabingo_bot_2024_secure_key') {
    die('Unauthorized. Add ?key=netsabingo_bot_2024_secure_key');
}

$log_file = __DIR__ . '/bot.log';
$error_log_file = __DIR__ . '/bot_error.log';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Bot Logs Viewer</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .log-section { margin: 20px 0; }
        .log-section h2 { color: #4ec9b0; }
        .log-content { background: #252526; padding: 15px; border-radius: 5px; max-height: 500px; overflow-y: auto; }
        .log-line { margin: 2px 0; white-space: pre-wrap; }
        .error-line { color: #f48771; }
        .success-line { color: #4ec9b0; }
        .btn { display: inline-block; padding: 10px 20px; background: #00572d; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    </style>
</head>
<body>
    <h1>📋 Bot Logs Viewer</h1>
    
    <div>
        <a href="?key=netsabingo_bot_2024_secure_key" class="btn">🔄 Refresh</a>
        <a href="bot_dashboard.php?key=netsabingo_bot_2024_secure_key" class="btn">📊 Dashboard</a>
    </div>
    
    <div class="log-section">
        <h2>❌ Error Log (bot_error.log)</h2>
        <div class="log-content">
            <?php
            if (file_exists($error_log_file)) {
                $errors = file($error_log_file);
                if ($errors) {
                    foreach (array_slice($errors, -50) as $line) {
                        echo "<div class='log-line error-line'>" . htmlspecialchars($line) . "</div>";
                    }
                } else {
                    echo "<div class='log-line success-line'>No errors logged</div>";
                }
            } else {
                echo "<div class='log-line'>Error log file not found</div>";
            }
            ?>
        </div>
    </div>
    
    <div class="log-section">
        <h2>📝 Output Log (bot.log)</h2>
        <div class="log-content">
            <?php
            if (file_exists($log_file)) {
                $logs = file($log_file);
                if ($logs) {
                    foreach (array_slice($logs, -50) as $line) {
                        echo "<div class='log-line'>" . htmlspecialchars($line) . "</div>";
                    }
                } else {
                    echo "<div class='log-line'>No logs</div>";
                }
            } else {
                echo "<div class='log-line'>Log file not found</div>";
            }
            ?>
        </div>
    </div>
    
    <div class="log-section">
        <h2>🔍 Quick Diagnostics</h2>
        <div class="log-content">
            <?php
            // Check if bot_simple.php exists
            echo "<div class='log-line'>";
            echo file_exists(__DIR__ . '/bot_simple.php') ? "✅ bot_simple.php exists" : "❌ bot_simple.php NOT FOUND";
            echo "</div>";
            
            // Check if config.php exists
            echo "<div class='log-line'>";
            echo file_exists(__DIR__ . '/config.php') ? "✅ config.php exists" : "❌ config.php NOT FOUND";
            echo "</div>";
            
            // Check if database.php exists
            echo "<div class='log-line'>";
            echo file_exists(__DIR__ . '/database.php') ? "✅ database.php exists" : "❌ database.php NOT FOUND";
            echo "</div>";
            
            // Test database connection
            if (file_exists(__DIR__ . '/config.php')) {
                try {
                    require_once __DIR__ . '/config.php';
                    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
                    if ($conn->connect_error) {
                        echo "<div class='log-line error-line'>❌ Database connection failed: " . $conn->connect_error . "</div>";
                    } else {
                        echo "<div class='log-line success-line'>✅ Database connection successful</div>";
                        $conn->close();
                    }
                } catch (Exception $e) {
                    echo "<div class='log-line error-line'>❌ Database error: " . $e->getMessage() . "</div>";
                }
            }
            
            // Check BOT_TOKEN
            if (file_exists(__DIR__ . '/config.php')) {
                try {
                    require_once __DIR__ . '/config.php';
                    if (defined('BOT_TOKEN') && !empty(BOT_TOKEN)) {
                        echo "<div class='log-line success-line'>✅ BOT_TOKEN is defined</div>";
                    } else {
                        echo "<div class='log-line error-line'>❌ BOT_TOKEN is NOT defined or empty</div>";
                    }
                } catch (Exception $e) {
                    echo "<div class='log-line error-line'>❌ Error loading config: " . $e->getMessage() . "</div>";
                }
            }
            ?>
        </div>
    </div>
</body>
</html>

