<?php
/**
 * Diagnostic Script for Leaderboard System
 * Checks database setup and common issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Leaderboard System Diagnostic</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    .warning { background-color: #fff3cd; border-color: #ffeaa7; color: #856404; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

function diagnosticResult($testName, $status, $message = '') {
    $class = $status === 'OK' ? 'success' : ($status === 'WARNING' ? 'warning' : 'error');
    echo "<div class='test-section $class'>";
    echo "<h3>$testName: $status</h3>";
    if ($message) {
        echo "<div>$message</div>";
    }
    echo "</div>";
}

// Test 1: PHP Version
$phpVersion = PHP_VERSION;
diagnosticResult("PHP Version", 
    version_compare($phpVersion, '7.4.0', '>=') ? 'OK' : 'ERROR',
    "Current version: $phpVersion (Required: 7.4.0 or higher)"
);

// Test 2: Required Extensions
$requiredExtensions = ['mysqli', 'json', 'mbstring'];
$missingExtensions = [];
foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

diagnosticResult("PHP Extensions",
    empty($missingExtensions) ? 'OK' : 'ERROR',
    empty($missingExtensions) ? "All required extensions loaded" : "Missing: " . implode(', ', $missingExtensions)
);

// Test 3: Database Connection
try {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();
    diagnosticResult("Database Connection",
        $conn instanceof mysqli ? 'OK' : 'ERROR',
        $conn instanceof mysqli ? "Connected successfully" : "Connection failed"
    );
    
    // Test 4: Database Tables
    if ($conn instanceof mysqli) {
        $tables = [
            'leaderboard' => 'Main rankings table',
            'achievements' => 'Achievement definitions',
            'user_achievements' => 'User achievement progress',
            'leaderboard_settings' => 'System configuration',
            'game_performance' => 'Performance tracking',
            'leaderboard_snapshots' => 'Historical data',
            'users' => 'User accounts',
            'game_history' => 'Game records'
        ];
        
        $missingTables = [];
        foreach ($tables as $table => $description) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result->num_rows == 0) {
                $missingTables[] = "$table ($description)";
            }
        }
        
        diagnosticResult("Database Tables",
            empty($missingTables) ? 'OK' : 'ERROR',
            empty($missingTables) ? "All required tables exist" : "Missing tables: " . implode(', ', $missingTables)
        );
        
        // Test 5: Leaderboard Table Structure
        $result = $conn->query("DESCRIBE leaderboard");
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        
        $requiredColumns = ['id', 'period_type', 'user_id', 'score', 'rank', 'games_played', 'games_won'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        diagnosticResult("Leaderboard Table Structure",
            empty($missingColumns) ? 'OK' : 'ERROR',
            empty($missingColumns) ? "All required columns exist" : "Missing columns: " . implode(', ', $missingColumns)
        );
        
        // Test 6: Sample Data
        $result = $conn->query("SELECT COUNT(*) as count FROM leaderboard");
        $count = $result->fetch_assoc()['count'];
        
        diagnosticResult("Leaderboard Data",
            $count >= 0 ? 'OK' : 'ERROR',
            "Current records: $count"
        );
        
        // Test 7: Settings Table
        $result = $conn->query("SELECT COUNT(*) as count FROM leaderboard_settings WHERE is_active = 1");
        $settingsCount = $result->fetch_assoc()['count'];
        
        diagnosticResult("Leaderboard Settings",
            $settingsCount > 0 ? 'OK' : 'WARNING',
            "Active settings: $settingsCount" . ($settingsCount == 0 ? " (Run SQL setup to add default settings)" : "")
        );
    }
    
} catch (Exception $e) {
    diagnosticResult("Database Connection", 'ERROR', $e->getMessage());
}

// Test 8: File Permissions
$importantFiles = [
    __DIR__ . '/../config/database.php' => 'Database configuration',
    __DIR__ . '/../includes/leaderboard_functions.php' => 'Leaderboard functions',
    __DIR__ . '/../admin/leaderboard.php' => 'Admin interface',
    __DIR__ . '/../api/leaderboard_data.php' => 'API endpoint'
];

$unreadableFiles = [];
foreach ($importantFiles as $file => $description) {
    if (!file_exists($file)) {
        $unreadableFiles[] = "$file (missing)";
    } elseif (!is_readable($file)) {
        $unreadableFiles[] = "$file (not readable)";
    }
}

diagnosticResult("File Permissions",
    empty($unreadableFiles) ? 'OK' : 'ERROR',
    empty($unreadableFiles) ? "All required files are accessible" : "Issues: " . implode(', ', $unreadableFiles)
);

// Test 9: Include Test
try {
    require_once __DIR__ . '/../includes/leaderboard_functions.php';
    $manager = new LeaderboardManager();
    diagnosticResult("Class Loading", 'OK', "LeaderboardManager class loaded successfully");
} catch (Exception $e) {
    diagnosticResult("Class Loading", 'ERROR', $e->getMessage());
} catch (Error $e) {
    diagnosticResult("Class Loading", 'ERROR', $e->getMessage());
}

// Test 10: Web Server
diagnosticResult("Web Server",
    isset($_SERVER['HTTP_HOST']) ? 'OK' : 'WARNING',
    isset($_SERVER['HTTP_HOST']) ? "Running via web server" : "Running via CLI (some features may not work)"
);

echo "<div class='test-section info'>";
echo "<h2>🔧 Quick Fixes</h2>";
echo "<ol>";
echo "<li><strong>Missing tables?</strong> Run the SQL setup: <code>config/leaderboard_tables.sql</code></li>";
echo "<li><strong>Missing settings?</strong> The SQL setup includes default settings</li>";
echo "<li><strong>Function errors?</strong> Make sure all files are included in the correct order</li>";
echo "<li><strong>Permission errors?</strong> Check that PHP can read all files in the project</li>";
echo "</ol>";
echo "</div>";

echo "<div class='test-section info'>";
echo "<h2>📋 Next Steps</h2>";
echo "<p>If all tests show 'OK', your system is ready! Try these URLs:</p>";
echo "<ul>";
echo "<li><a href='../test/simple_test.php' target='_blank'>Simple Database Test</a></li>";
echo "<li><a href='../test/test_leaderboard.php' target='_blank'>Full Leaderboard Test</a></li>";
echo "<li><a href='../admin/leaderboard.php' target='_blank'>Admin Leaderboard Panel</a></li>";
echo "<li><a href='../api/leaderboard_data.php' target='_blank'>API Endpoint Test</a></li>";
echo "</ul>";
echo "</div>";
?>
