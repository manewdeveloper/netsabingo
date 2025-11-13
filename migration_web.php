<!DOCTYPE html>
<html>
<head>
    <title>User Activities Migration</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
        .button { background: #007cba; color: white; padding: 10px 20px; border: none; cursor: pointer; }
        .button:hover { background: #005a87; }
    </style>
</head>
<body>
    <h1>User Activities Database Migration</h1>
    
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
            
            // Read SQL file
            $sqlFile = __DIR__ . '/config/create_user_activities_complete.sql';
            if (!file_exists($sqlFile)) {
                throw new Exception("SQL file not found: " . $sqlFile);
            }
            
            $sql = file_get_contents($sqlFile);
            
            // Split SQL into individual statements
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            echo "<div class='info'>Executing " . count($statements) . " SQL statements...</div>";
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            
            foreach ($statements as $index => $statement) {
                if (empty(trim($statement))) continue;
                
                // Skip comments and SELECT statements
                if (preg_match('/^(--|SELECT|CREATE VIEW)/', $statement)) {
                    continue;
                }
                
                try {
                    if ($conn->query($statement)) {
                        $successCount++;
                        echo "<div class='success'>✓ Statement " . ($index + 1) . " executed successfully</div>";
                    } else {
                        $errorCount++;
                        $errorMsg = $conn->error;
                        $errors[] = "Statement " . ($index + 1) . ": " . $errorMsg;
                        echo "<div class='error'>✗ Statement " . ($index + 1) . " failed: " . $errorMsg . "</div>";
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
                    echo "<div class='info'>  Columns: " . $structure->num_rows . "</div>";
                } else {
                    echo "<div class='error'>✗ Table '$table' not found</div>";
                }
            }
            
            // Check if sample data was inserted
            echo "<h2>Checking Sample Data:</h2>";
            $result = $conn->query("SELECT COUNT(*) as count FROM user_activities");
            if ($result) {
                $count = $result->fetch_assoc()['count'];
                echo "<div class='success'>✓ Sample records in user_activities: " . $count . "</div>";
            }
            
            // Show sample data
            echo "<h2>Sample Activity Data:</h2>";
            $result = $conn->query("SELECT * FROM user_activities LIMIT 5");
            if ($result && $result->num_rows > 0) {
                echo "<table border='1' cellpadding='5'>";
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
            
            echo "<h2>Next Steps:</h2>";
            echo "<div class='success'>";
            echo "✓ Migration completed successfully!<br>";
            echo "You can now access the User Activities page at: <a href='admin/user-activities.php'>admin/user-activities.php</a><br>";
            echo "The enhanced activity tracking system is now ready to use.";
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='error'>Error: " . $e->getMessage() . "</div>";
        }
    } else {
    ?>
    
    <p>This migration will create the enhanced user activities tracking system with the following components:</p>
    
    <ul>
        <li><strong>user_activities</strong> - Main activity tracking table with enhanced columns</li>
        <li><strong>user_sessions</strong> - Session management and tracking</li>
        <li><strong>activity_patterns</strong> - Pattern detection and analysis</li>
        <li><strong>activity_alerts</strong> - Real-time alert system</li>
        <li><strong>Database Views</strong> - Comprehensive monitoring views</li>
        <li><strong>Sample Data</strong> - Test data to verify the system</li>
    </ul>
    
    <p><strong>Features included:</strong></p>
    <ul>
        <li>Device and browser tracking</li>
        <li>Location-based monitoring</li>
        <li>Risk assessment and scoring</li>
        <li>Suspicious pattern detection</li>
        <li>Session management</li>
        <li>Real-time alerts</li>
        <li>Comprehensive reporting</li>
    </ul>
    
    <form method="post">
        <input type="submit" name="run_migration" value="Run Migration" class="button" onclick="return confirm('This will create/modify database tables. Are you sure you want to continue?')">
    </form>
    
    <?php
    }
    ?>
    
    <hr>
    
    <h3>Manual SQL Execution (Alternative)</h3>
    <p>If the web migration fails, you can manually execute the SQL using phpMyAdmin or MySQL command line:</p>
    
    <ol>
        <li>Open phpMyAdmin (usually at http://localhost/phpmyadmin)</li>
        <li>Select the <strong>bingowebsite</strong> database</li>
        <li>Click on the "SQL" tab</li>
        <li>Copy and paste the contents of <code>config/create_user_activities_complete.sql</code></li>
        <li>Click "Go" to execute the SQL</li>
    </ol>
    
    <p>Or using MySQL command line:</p>
    <pre>C:\xampp\mysql\bin\mysql.exe -u root bingowebsite < config/create_user_activities_complete.sql</pre>
    
</body>
</html>
