<?php
/**
 * Database Structure Diagnostic Script
 * Checks and fixes missing columns for the leaderboard system
 */

require_once __DIR__ . '/../config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Structure Diagnostic</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    .warning { background-color: #fff3cd; border-color: #ffeaa7; color: #856404; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
    .sql { background: #f4f4f4; padding: 15px; border-radius: 5px; font-family: monospace; }
</style>";

try {
    $conn = getConnection();
    
    echo "<div class='section success'>";
    echo "<h3>✅ Database Connected Successfully</h3>";
    echo "<p>Connection type: " . get_class($conn) . "</p>";
    echo "</div>";
    
    // Check leaderboard table structure
    echo "<div class='section info'>";
    echo "<h3>📋 Checking Leaderboard Table Structure</h3>";
    
    $result = $conn->query("DESCRIBE leaderboard");
    $existingColumns = [];
    
    echo "<h4>Current Columns:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $existingColumns[] = $row['Field'];
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Required columns for the enhanced leaderboard
    $requiredColumns = [
        'games_played' => "ADD COLUMN `games_played` int(10) UNSIGNED NOT NULL DEFAULT 0",
        'games_won' => "ADD COLUMN `games_won` int(10) UNSIGNED NOT NULL DEFAULT 0", 
        'total_winnings' => "ADD COLUMN `total_winnings` decimal(24,8) NOT NULL DEFAULT 0.00000000",
        'total_spent' => "ADD COLUMN `total_spent` decimal(24,8) NOT NULL DEFAULT 0.00000000",
        'win_rate' => "ADD COLUMN `win_rate` decimal(5,2) NOT NULL DEFAULT 0.00",
        'avg_score' => "ADD COLUMN `avg_score` decimal(10,2) NOT NULL DEFAULT 0.00",
        'last_calculated' => "ADD COLUMN `last_calculated` datetime NOT NULL DEFAULT current_timestamp()"
    ];
    
    // Check which columns are missing
    $missingColumns = array_diff_key($requiredColumns, array_flip($existingColumns));
    
    if (!empty($missingColumns)) {
        echo "<div class='section error'>";
        echo "<h3>❌ Missing Columns Found</h3>";
        echo "<p>The following columns are missing from the leaderboard table:</p>";
        echo "<ul>";
        foreach ($missingColumns as $column => $sql) {
            echo "<li><strong>$column</strong></li>";
        }
        echo "</ul>";
        
        echo "<h4>SQL to Fix:</h4>";
        echo "<div class='sql'>";
        echo "ALTER TABLE `leaderboard`<br>";
        foreach ($missingColumns as $column => $sql) {
            echo "&nbsp;&nbsp;&nbsp;&nbsp;$sql,<br>";
        }
        // Remove last comma
        echo "<script>document.querySelectorAll('.sql')[0].innerHTML = document.querySelectorAll('.sql')[0].innerHTML.replace(/,<br>$/,'');</script>";
        echo ";";
        echo "</div>";
        
        echo "<h4>Or run the complete setup:</h4>";
        echo "<p>Execute the SQL file: <code>config/leaderboard_tables.sql</code></p>";
        echo "</div>";
        
        // Try to auto-fix if requested
        if (isset($_GET['auto_fix']) && $_GET['auto_fix'] === 'true') {
            echo "<div class='section warning'>";
            echo "<h3>🔧 Attempting Auto-Fix...</h3>";
            
            try {
                $sql = "ALTER TABLE `leaderboard` ";
                $alterStatements = [];
                foreach ($missingColumns as $column => $sql) {
                    $alterStatements[] = $sql;
                }
                $sql .= implode(', ', $alterStatements);
                
                $conn->query($sql);
                echo "<p>✅ Successfully added missing columns!</p>";
                echo "<p><a href='database_structure_check.php'>Check again</a></p>";
                
            } catch (Exception $e) {
                echo "<p>❌ Auto-fix failed: " . $e->getMessage() . "</p>";
                echo "<p>Please run the SQL manually in phpMyAdmin</p>";
            }
            echo "</div>";
        } else {
            echo "<div class='section info'>";
            echo "<h3>🔧 Auto-Fix Available</h3>";
            echo "<p><a href='database_structure_check.php?auto_fix=true'>Click here to automatically add missing columns</a></p>";
            echo "<p><strong>Warning:</strong> This will modify your database structure. Backup first!</p>";
            echo "</div>";
        }
    } else {
        echo "<div class='section success'>";
        echo "<h3>✅ All Required Columns Present</h3>";
        echo "<p>The leaderboard table has all the required columns for the enhanced system.</p>";
        echo "</div>";
    }
    
    // Check other required tables
    echo "<div class='section info'>";
    echo "<h3>📋 Checking Other Required Tables</h3>";
    
    $requiredTables = [
        'achievements' => 'Achievement definitions',
        'user_achievements' => 'User achievement progress', 
        'leaderboard_settings' => 'System configuration',
        'game_performance' => 'Performance tracking',
        'leaderboard_snapshots' => 'Historical data'
    ];
    
    $missingTables = [];
    
    foreach ($requiredTables as $table => $description) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $missingTables[$table] = $description;
        } else {
            echo "<p>✅ <strong>$table</strong> - $description</p>";
        }
    }
    
    if (!empty($missingTables)) {
        echo "<div class='section error'>";
        echo "<h3>❌ Missing Tables</h3>";
        foreach ($missingTables as $table => $description) {
            echo "<p>❌ <strong>$table</strong> - $description</p>";
        }
        echo "<p><strong>Solution:</strong> Run <code>config/leaderboard_tables.sql</code> to create missing tables</p>";
        echo "</div>";
    }
    
    echo "</div>";
    
    // Check if there's any data in leaderboard
    echo "<div class='section info'>";
    echo "<h3>📊 Checking Leaderboard Data</h3>";
    
    $result = $conn->query("SELECT COUNT(*) as count FROM leaderboard");
    $count = $result->fetch_assoc()['count'];
    echo "<p>Total records in leaderboard: <strong>$count</strong></p>";
    
    if ($count > 0) {
        $result = $conn->query("SELECT * FROM leaderboard LIMIT 5");
        echo "<h4>Sample Data:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        
        // Header
        echo "<tr>";
        foreach ($existingColumns as $column) {
            echo "<th>$column</th>";
        }
        echo "</tr>";
        
        // Data rows
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            foreach ($existingColumns as $column) {
                echo "<td>" . ($row[$column] ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";
    
    // Test the problematic query
    echo "<div class='section info'>";
    echo "<h3>🧪 Testing Problematic Query</h3>";
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                l.user_id,
                u.username,
                u.avatar_url,
                l.rank,
                l.score,
                l.games_played,
                l.games_won,
                l.total_winnings,
                w.balance as current_balance,
                CASE 
                    WHEN l.games_played > 0 THEN ROUND((l.games_won / l.games_played) * 100, 2)
                    ELSE 0 
                END as win_percentage
            FROM leaderboard l
            JOIN users u ON l.user_id = u.id AND u.status = 'active'
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            WHERE l.period_type = 'all_time'
            ORDER BY l.rank ASC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo "<p>✅ Query executed successfully!</p>";
        echo "<p>Returned " . $result->num_rows . " rows</p>";
        
        if ($result->num_rows > 0) {
            echo "<h4>Sample Results:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Username</th><th>Rank</th><th>Score</th><th>Games</th><th>Wins</th><th>Win Rate</th><th>Winnings</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$row['username']}</td>";
                echo "<td>{$row['rank']}</td>";
                echo "<td>{$row['score']}</td>";
                echo "<td>" . ($row['games_played'] ?? 'N/A') . "</td>";
                echo "<td>" . ($row['games_won'] ?? 'N/A') . "</td>";
                echo "<td>" . ($row['win_percentage'] ?? 'N/A') . "%</td>";
                echo "<td>" . ($row['total_winnings'] ?? 'N/A') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (Exception $e) {
        echo "<div class='section error'>";
        echo "<h3>❌ Query Failed</h3>";
        echo "<p>Error: " . $e->getMessage() . "</p>";
        echo "<p>This confirms the missing columns issue.</p>";
        echo "</div>";
    }
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='section error'>";
    echo "<h3>❌ Database Connection Failed</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<div class='section info'>";
echo "<h3>📋 Summary & Next Steps</h3>";
echo "<ol>";
echo "<li><strong>If columns are missing:</strong> Run the SQL setup script or use auto-fix</li>";
echo "<li><strong>If tables are missing:</strong> Execute config/leaderboard_tables.sql</li>";
echo "<li><strong>If everything is OK:</strong> The leaderboard should work now</li>";
echo "<li><strong>After fixing:</strong> Test the leaderboard at leaderboard_client.php</li>";
echo "</ol>";
echo "</div>";
?>
