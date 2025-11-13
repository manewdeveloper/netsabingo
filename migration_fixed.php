<!DOCTYPE html>
<html>
<head>
    <title>User Activities Migration - Fixed</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        .warning { color: orange; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; border: 1px solid #ddd; }
        .button { background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; font-size: 16px; }
        .button:hover { background: #005a87; }
        .progress { width: 100%; background: #f0f0f0; padding: 5px; margin: 10px 0; }
        .progress-bar { background: #007cba; height: 20px; width: 0%; transition: width 0.3s; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>User Activities Database Migration - Fixed Version</h1>
    
    <?php
    if (isset($_POST['run_migration'])) {
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        
        try {
            // Connect to database
            $conn = new mysqli('localhost', 'root', '', 'bingowebsite');
            
            if ($conn->connect_error) {
                throw new Exception("Connection failed: " . $conn->connect_error);
            }
            
            echo "<div class='info'>✓ Connected to database successfully</div>";
            
            // Execute individual SQL statements step by step
            $sqlStatements = [
                // Create basic user_activities table
                "CREATE TABLE IF NOT EXISTS `user_activities` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `activity_type` varchar(64) NOT NULL,
                  `description` varchar(255) DEFAULT NULL,
                  `ip_address` varbinary(16) DEFAULT NULL,
                  `user_agent` varchar(255) DEFAULT NULL,
                  `meta_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                
                // Add enhanced columns one by one
                "ALTER TABLE `user_activities` ADD COLUMN `scope` enum('system','admin','game','security','financial','social') NOT NULL DEFAULT 'system' AFTER `user_agent`",
                "ALTER TABLE `user_activities` ADD COLUMN `session_id` varchar(255) DEFAULT NULL AFTER `scope`",
                "ALTER TABLE `user_activities` ADD COLUMN `device_type` enum('desktop','mobile','tablet','unknown') NOT NULL DEFAULT 'unknown' AFTER `session_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `browser` varchar(50) DEFAULT NULL AFTER `device_type`",
                "ALTER TABLE `user_activities` ADD COLUMN `operating_system` varchar(50) DEFAULT NULL AFTER `browser`",
                "ALTER TABLE `user_activities` ADD COLUMN `location_country` varchar(100) DEFAULT NULL AFTER `operating_system`",
                "ALTER TABLE `user_activities` ADD COLUMN `location_city` varchar(100) DEFAULT NULL AFTER `location_country`",
                "ALTER TABLE `user_activities` ADD COLUMN `previous_activity_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `location_city`",
                "ALTER TABLE `user_activities` ADD COLUMN `duration_seconds` int(10) UNSIGNED DEFAULT NULL AFTER `previous_activity_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `success` tinyint(1) NOT NULL DEFAULT 1 AFTER `duration_seconds`",
                "ALTER TABLE `user_activities` ADD COLUMN `error_message` text DEFAULT NULL AFTER `success`",
                "ALTER TABLE `user_activities` ADD COLUMN `reference_id` varchar(100) DEFAULT NULL AFTER `error_message`",
                "ALTER TABLE `user_activities` ADD COLUMN `amount` decimal(18,6) DEFAULT NULL AFTER `reference_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `currency` varchar(3) DEFAULT 'ETB' AFTER `amount`",
                "ALTER TABLE `user_activities` ADD COLUMN `game_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `currency`",
                "ALTER TABLE `user_activities` ADD COLUMN `card_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `game_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `transaction_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `card_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `risk_score` int(10) UNSIGNED DEFAULT 0 AFTER `transaction_id`",
                "ALTER TABLE `user_activities` ADD COLUMN `is_suspicious` tinyint(1) NOT NULL DEFAULT 0 AFTER `risk_score`",
                "ALTER TABLE `user_activities` ADD COLUMN `requires_review` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_suspicious`",
                "ALTER TABLE `user_activities` ADD COLUMN `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL AFTER `requires_review`",
                "ALTER TABLE `user_activities` ADD COLUMN `reviewed_at` datetime DEFAULT NULL AFTER `reviewed_by`",
                "ALTER TABLE `user_activities` ADD COLUMN `review_notes` text DEFAULT NULL AFTER `reviewed_at`",
                "ALTER TABLE `user_activities` ADD COLUMN `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `review_notes`",
                
                // Create user_sessions table
                "CREATE TABLE IF NOT EXISTS `user_sessions` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `session_id` varchar(255) NOT NULL,
                  `ip_address` varbinary(16) DEFAULT NULL,
                  `user_agent` text DEFAULT NULL,
                  `device_type` enum('desktop','mobile','tablet','unknown') NOT NULL DEFAULT 'unknown',
                  `browser` varchar(50) DEFAULT NULL,
                  `operating_system` varchar(50) DEFAULT NULL,
                  `location_country` varchar(100) DEFAULT NULL,
                  `location_city` varchar(100) DEFAULT NULL,
                  `login_time` datetime NOT NULL DEFAULT current_timestamp(),
                  `last_activity` datetime NOT NULL DEFAULT current_timestamp(),
                  `logout_time` datetime DEFAULT NULL,
                  `is_active` tinyint(1) NOT NULL DEFAULT 1,
                  `activity_count` int(10) UNSIGNED DEFAULT 0,
                  `duration_seconds` int(10) UNSIGNED DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uk_session_id` (`session_id`),
                  KEY `idx_user_sessions_user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                
                // Create activity_patterns table
                "CREATE TABLE IF NOT EXISTS `activity_patterns` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `pattern_type` enum('login_time','activity_frequency','location_change','device_change','unusual_behavior') NOT NULL,
                  `pattern_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                  `risk_level` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
                  `is_active` tinyint(1) NOT NULL DEFAULT 1,
                  `detected_at` datetime NOT NULL DEFAULT current_timestamp(),
                  `last_seen` datetime NOT NULL DEFAULT current_timestamp(),
                  `occurrence_count` int(10) UNSIGNED DEFAULT 1,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_activity_patterns_user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                
                // Create activity_alerts table
                "CREATE TABLE IF NOT EXISTS `activity_alerts` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `activity_id` bigint(20) UNSIGNED NOT NULL,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `alert_type` enum('suspicious_activity','security_breach','unusual_behavior','high_value_transaction','multiple_failed_logins','location_anomaly') NOT NULL,
                  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
                  `title` varchar(255) NOT NULL,
                  `message` text NOT NULL,
                  `alert_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
                  `is_acknowledged` tinyint(1) NOT NULL DEFAULT 0,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_activity_alerts_activity_id` (`activity_id`),
                  KEY `idx_activity_alerts_user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ];
            
            echo "<div class='info'>Executing " . count($sqlStatements) . " SQL statements step by step...</div>";
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            
            foreach ($sqlStatements as $index => $statement) {
                try {
                    echo "<div class='info'>Executing statement " . ($index + 1) . "...</div>";
                    
                    if ($conn->query($statement)) {
                        $successCount++;
                        echo "<div class='success'>✓ Statement " . ($index + 1) . " executed successfully</div>";
                    } else {
                        $error = $conn->error;
                        // Check if it's a "duplicate column" error (which is OK)
                        if (strpos($error, 'Duplicate column name') !== false) {
                            $successCount++;
                            echo "<div class='warning'>⚠ Statement " . ($index + 1) . " - Column already exists (OK)</div>";
                        } else {
                            $errorCount++;
                            $errors[] = "Statement " . ($index + 1) . ": " . $error;
                            echo "<div class='error'>✗ Statement " . ($index + 1) . " failed: " . $error . "</div>";
                        }
                    }
                } catch (Exception $e) {
                    $errorCount++;
                    $errorMsg = $e->getMessage();
                    $errors[] = "Statement " . ($index + 1) . ": " . $errorMsg;
                    echo "<div class='error'>✗ Statement " . ($index + 1) . " error: " . $errorMsg . "</div>";
                }
            }
            
            echo "<h2>Migration Summary:</h2>";
            echo "<div class='success'>✓ Successful statements: " . $successCount . "</div>";
            echo "<div class='error'>✗ Failed statements: " . $errorCount . "</div>";
            
            // Verify tables were created
            echo "<h2>Verifying Created Tables:</h2>";
            $tables = ['user_activities', 'user_sessions', 'activity_patterns', 'activity_alerts'];
            
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '" . $table . "'");
                if ($result->num_rows > 0) {
                    echo "<div class='success'>✓ Table '$table' exists</div>";
                    
                    // Show table structure
                    $structure = $conn->query("DESCRIBE `$table`");
                    if ($structure) {
                        echo "<div class='info'>  Columns: " . $structure->num_rows . "</div>";
                        
                        // Show column names
                        echo "<div style='margin-left: 20px; font-size: 12px; color: #666;'>";
                        $columns = [];
                        while ($row = $structure->fetch_assoc()) {
                            $columns[] = $row['Field'];
                        }
                        echo "Columns: " . implode(', ', array_slice($columns, 0, 10));
                        if (count($columns) > 10) {
                            echo "... (+" . (count($columns) - 10) . " more)";
                        }
                        echo "</div>";
                    }
                } else {
                    echo "<div class='error'>✗ Table '$table' not found</div>";
                }
            }
            
            // Insert sample data
            echo "<h2>Inserting Sample Data:</h2>";
            
            $sampleData = [
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (1, 'login', 'User logged in successfully', 'system', 'desktop', 'Chrome', 'Windows', 'Ethiopia', 'Addis Ababa', 5, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (2, 'failed_login', 'Invalid password attempt', 'security', 'mobile', 'Safari', 'iOS', 'Ethiopia', 'Addis Ababa', 25, 0, 1)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (1, 'game_join', 'User joined Daily Bingo game', 'game', 'desktop', 'Chrome', 'Windows', 'Ethiopia', 'Addis Ababa', 10, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (3, 'deposit', 'User deposited 500 ETB', 'financial', 'mobile', 'Firefox', 'Android', 'Ethiopia', 'Addis Ababa', 20, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (2, 'password_change', 'User changed password', 'security', 'mobile', 'Safari', 'iOS', 'Ethiopia', 'Addis Ababa', 15, 0, 1)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (4, 'admin_login', 'Admin logged into admin panel', 'admin', 'desktop', 'Edge', 'Windows', 'Ethiopia', 'Addis Ababa', 10, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (1, 'card_purchase', 'User purchased bingo card', 'game', 'desktop', 'Chrome', 'Windows', 'Ethiopia', 'Addis Ababa', 15, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (5, 'register', 'New user account created', 'system', 'mobile', 'Chrome', 'Android', 'Ethiopia', 'Addis Ababa', 10, 0, 0)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (2, 'withdrawal', 'User requested withdrawal of 200 ETB', 'financial', 'mobile', 'Safari', 'iOS', 'Ethiopia', 'Addis Ababa', 30, 0, 1)",
                "INSERT IGNORE INTO `user_activities` (`user_id`, `activity_type`, `description`, `scope`, `device_type`, `browser`, `operating_system`, `location_country`, `location_city`, `risk_score`, `is_suspicious`, `requires_review`) VALUES (1, 'logout', 'User logged out', 'system', 'desktop', 'Chrome', 'Windows', 'Ethiopia', 'Addis Ababa', 5, 0, 0)"
            ];
            
            $sampleInserted = 0;
            foreach ($sampleData as $index => $insert) {
                if ($conn->query($insert)) {
                    $sampleInserted++;
                }
            }
            
            echo "<div class='success'>✓ Sample records inserted: " . $sampleInserted . "</div>";
            
            // Check final results
            echo "<h2>Final Verification:</h2>";
            $result = $conn->query("SELECT COUNT(*) as count FROM user_activities");
            if ($result) {
                $count = $result->fetch_assoc()['count'];
                echo "<div class='success'>✓ Total records in user_activities: " . $count . "</div>";
            }
            
            // Show sample data
            echo "<h2>Sample Activity Data:</h2>";
            $result = $conn->query("SELECT id, user_id, activity_type, description, scope, risk_score, created_at FROM user_activities LIMIT 5");
            if ($result && $result->num_rows > 0) {
                echo "<table>";
                echo "<tr><th>ID</th><th>User ID</th><th>Activity Type</th><th>Description</th><th>Scope</th><th>Risk Score</th><th>Created At</th></tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td>" . $row['user_id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['activity_type']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                    echo "<td>" . $row['scope'] . "</td>";
                    echo "<td>" . $row['risk_score'] . "</td>";
                    echo "<td>" . $row['created_at'] . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
            
            $conn->close();
            
            if ($errorCount === 0) {
                echo "<h2 style='color: green;'>🎉 Migration Completed Successfully!</h2>";
                echo "<div class='success'>";
                echo "✓ All tables created successfully<br>";
                echo "✓ Sample data inserted<br>";
                echo "✓ Enhanced user activities tracking is now ready<br><br>";
                echo "<strong>Next Steps:</strong><br>";
                echo "1. Access the User Activities Dashboard: <a href='admin/user-activities.php' target='_blank' style='color: #007cba; text-decoration: underline;'>admin/user-activities.php</a><br>";
                echo "2. Review the sample activities and filtering options<br>";
                echo "3. Integrate activity logging using the enhanced functions<br>";
                echo "4. Monitor for suspicious activities and alerts";
                echo "</div>";
            } else {
                echo "<h2 style='color: orange;'>⚠ Migration Completed with Some Issues</h2>";
                echo "<div class='warning'>Some statements failed, but core functionality may still work. Check the errors above.</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>Database Error: " . $e->getMessage() . "</div>";
        }
    } else {
    ?>
    
    <div style='background: #e7f3ff; padding: 15px; border-left: 4px solid #007cba; margin-bottom: 20px;'>
        <h3>🔧 Fixed Migration Issues</h3>
        <p>This version fixes the SQL execution problems by:</p>
        <ul>
            <li>Executing statements individually instead of batch processing</li>
            <li>Handling multi-line ALTER TABLE statements correctly</li>
            <li>Ignoring "duplicate column" errors (which are normal)</li>
            <li>Providing detailed step-by-step feedback</li>
        </ul>
    </div>
    
    <p><strong>This migration will create:</strong></p>
    <ul>
        <li><strong>user_activities</strong> - Enhanced activity tracking (25+ columns)</li>
        <li><strong>user_sessions</strong> - Session management</li>
        <li><strong>activity_patterns</strong> - Pattern detection</li>
        <li><strong>activity_alerts</strong> - Real-time alerts</li>
        <li><strong>Sample Data</strong> - 10 test activities</li>
    </ul>
    
    <form method="post">
        <input type="submit" name="run_migration" value="🚀 Run Fixed Migration" class="button" onclick="return confirm('This will create the enhanced user activities system. Continue?')">
    </form>
    
    <?php
    }
    ?>
    
    <hr>
    
    <h3>🔍 Manual Setup (Alternative)</h3>
    <p>If the web migration still has issues, you can manually set up the tables:</p>
    
    <h4>Option 1: phpMyAdmin (Recommended)</h4>
    <ol>
        <li>Open <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>
        <li>Select the <strong>bingowebsite</strong> database</li>
        <li>Click the "SQL" tab</li>
        <li>Copy and paste the contents of <code>config/create_user_activities_complete.sql</code></li>
        <li>Click "Go" to execute</li>
    </ol>
    
    <h4>Option 2: MySQL Command Line</h4>
    <pre style="background: #f5f5f5; padding: 10px;">cd C:\xampp\mysql\bin
mysql.exe -u root bingowebsite</pre>
    
    <p>Then paste the SQL commands line by line.</p>
    
    <h4>Option 3: Simple Test</h4>
    <p>Just create the basic table first:</p>
    <pre style="background: #f5f5f5; padding: 10px;">CREATE TABLE user_activities (
    id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id bigint(20) UNSIGNED NOT NULL,
    activity_type varchar(64) NOT NULL,
    description varchar(255) DEFAULT NULL,
    created_at datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id)
);</pre>
    
</body>
</html>
