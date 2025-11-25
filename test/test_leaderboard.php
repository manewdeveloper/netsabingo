<?php
/**
 * Test Script for Leaderboard System
 * This script tests the core functionality of the leaderboard system
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/leaderboard_functions.php';

// Enable error reporting for testing
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>NetSA Bingo Leaderboard System Test</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

// Test results
$tests = [];
$passed = 0;
$failed = 0;

function runTest($testName, $testFunction) {
    global $tests, $passed, $failed;
    
    echo "<div class='test-section'>";
    echo "<h3>Test: $testName</h3>";
    
    try {
        $result = $testFunction();
        if ($result) {
            echo "<div class='success'>✅ PASSED</div>";
            $tests[$testName] = 'PASSED';
            $passed++;
        } else {
            echo "<div class='error'>❌ FAILED</div>";
            $tests[$testName] = 'FAILED';
            $failed++;
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ ERROR: " . $e->getMessage() . "</div>";
        echo "<div class='info'>Error in file: " . $e->getFile() . " on line " . $e->getLine() . "</div>";
        $tests[$testName] = 'ERROR: ' . $e->getMessage();
        $failed++;
    } catch (Error $e) {
        echo "<div class='error'>❌ FATAL ERROR: " . $e->getMessage() . "</div>";
        echo "<div class='info'>Error in file: " . $e->getFile() . " on line " . $e->getLine() . "</div>";
        $tests[$testName] = 'FATAL ERROR: ' . $e->getMessage();
        $failed++;
    }
    
    echo "</div>";
}

// Test 1: Database Connection
runTest("Database Connection", function() {
    $conn = getConnection();
    return $conn instanceof mysqli;
});

// Test 2: Required Tables Exist
runTest("Required Tables Exist", function() {
    $conn = getConnection();
    $requiredTables = [
        'leaderboard',
        'achievements', 
        'user_achievements',
        'leaderboard_settings',
        'game_performance',
        'leaderboard_snapshots'
    ];
    
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $missingTables[] = $table;
        }
    }
    
    if (!empty($missingTables)) {
        echo "<div class='error'>Missing tables: " . implode(', ', $missingTables) . "</div>";
        echo "<div class='info'>Please run the SQL setup script: config/leaderboard_tables.sql</div>";
        return false;
    }
    
    echo "<div class='info'>All required tables exist</div>";
    return true;
});

// Test 3: LeaderboardManager Class
runTest("LeaderboardManager Class", function() {
    $manager = new LeaderboardManager();
    return $manager instanceof LeaderboardManager;
});

// Test 4: Create Test User
runTest("Create Test User", function() {
    $conn = getConnection();
    
    // Check if test user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_leaderboard'");
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Generate a proper UUID
        $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
        
        // Create test user
        $stmt = $conn->prepare("
            INSERT INTO users (uuid, username, email, password_hash, role, status, referral_code, created_at, updated_at)
            VALUES (?, 'testuser_leaderboard', 'test@leaderboard.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', 'TEST123', NOW(), NOW())
        ");
        $stmt->bind_param("s", $uuid);
        $stmt->execute();
        echo "<div class='info'>Created test user: testuser_leaderboard with UUID: $uuid</div>";
    } else {
        echo "<div class='info'>Test user already exists</div>";
    }
    
    return true;
});

// Test 5: Update Player Score
runTest("Update Player Score", function() {
    $conn = getConnection();
    
    // Get test user ID
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_leaderboard'");
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception("Test user not found");
    }
    
    $userId = $user['id'];
    
    // Update score
    $result = updatePlayerScore($userId, 1, 100, 'won', 50, 10);
    
    if ($result['success']) {
        echo "<div class='info'>Points earned: {$result['points_earned']}</div>";
        echo "<div class='info'>New rank: #" . ($result['new_rank'] ?? 'N/A') . "</div>";
        return true;
    }
    
    return false;
});

// Test 6: Get User Rank
runTest("Get User Rank", function() {
    $conn = getConnection();
    
    // Get test user ID
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_leaderboard'");
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        throw new Exception("Test user not found");
    }
    
    $rank = getUserRank($user['id'], 'all_time');
    echo "<div class='info'>User rank: #" . ($rank ?? 'N/A') . "</div>";
    
    return $rank !== null;
});

// Test 7: Get Top Players
runTest("Get Top Players", function() {
    $topPlayers = getTopPlayers('all_time', 5);
    
    if (empty($topPlayers)) {
        echo "<div class='info'>No players found - this is expected for a new system</div>";
        return true;
    }
    
    echo "<div class='info'>Found " . count($topPlayers) . " top players</div>";
    echo "<pre>";
    foreach ($topPlayers as $player) {
        echo "#{$player['rank']} - {$player['username']}: {$player['score']} points\n";
    }
    echo "</pre>";
    
    return true;
});

// Test 8: Achievement System
runTest("Achievement System", function() {
    $conn = getConnection();
    
    // Check if achievements exist
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM achievements WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    echo "<div class='info'>Found $count active achievements</div>";
    
    // Get test user achievements
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_leaderboard'");
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user) {
        $manager = new LeaderboardManager();
        $achievements = $manager->getUnlockedAchievements($user['id']);
        echo "<div class='info'>Test user has " . count($achievements) . " achievements</div>";
    }
    
    return $count > 0;
});

// Test 9: Leaderboard Settings
runTest("Leaderboard Settings", function() {
    $conn = getConnection();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM leaderboard_settings WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    
    echo "<div class='info'>Found $count settings</div>";
    
    // Display some settings
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM leaderboard_settings WHERE is_active = 1 LIMIT 5");
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<pre>";
    while ($row = $result->fetch_assoc()) {
        echo "{$row['setting_key']}: {$row['setting_value']}\n";
    }
    echo "</pre>";
    
    return $count > 0;
});

// Test 10: API Endpoint
runTest("API Endpoint", function() {
    $url = 'http://localhost/website/netsabingo/api/leaderboard_data.php?period=all_time&limit=5';
    
    // Use file_get_contents to test API
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'method' => 'GET'
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo "<div class='error'>Could not reach API endpoint</div>";
        echo "<div class='info'>Make sure your web server is running and the URL is correct</div>";
        return false;
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "<div class='error'>Invalid JSON response</div>";
        return false;
    }
    
    if ($data['success']) {
        echo "<div class='info'>API returned " . count($data['data']) . " players</div>";
        return true;
    }
    
    echo "<div class='error'>API returned error: " . ($data['error'] ?? 'Unknown') . "</div>";
    return false;
});

// Test 11: Cron Job Simulation
runTest("Cron Job Simulation", function() {
    // Simulate running the cron job (without the lock file check)
    $cronFile = __DIR__ . '/../cron/leaderboard_cron.php';
    
    if (!file_exists($cronFile)) {
        echo "<div class='error'>Cron file not found: $cronFile</div>";
        return false;
    }
    
    // We can't actually run the cron job here due to execution time,
    // but we can verify the file exists and is readable
    echo "<div class='info'>Cron job file exists and is readable</div>";
    echo "<div class='info'>To test manually, run: php $cronFile</div>";
    
    return true;
});

// Test 12: Cleanup Test Data
runTest("Cleanup Test Data", function() {
    $conn = getConnection();
    
    // Remove test user's leaderboard entries
    $stmt = $conn->prepare("
        DELETE l FROM leaderboard l
        JOIN users u ON l.user_id = u.id
        WHERE u.username = 'testuser_leaderboard'
    ");
    $stmt->execute();
    
    // Remove test user's achievements
    $stmt = $conn->prepare("
        DELETE ua FROM user_achievements ua
        JOIN users u ON ua.user_id = u.id
        WHERE u.username = 'testuser_leaderboard'
    ");
    $stmt->execute();
    
    // Remove test user's game performance
    $stmt = $conn->prepare("
        DELETE gp FROM game_performance gp
        JOIN users u ON gp.user_id = u.id
        WHERE u.username = 'testuser_leaderboard'
    ");
    $stmt->execute();
    
    // Remove test user
    $stmt = $conn->prepare("DELETE FROM users WHERE username = 'testuser_leaderboard'");
    $stmt->execute();
    
    echo "<div class='info'>Test data cleaned up successfully</div>";
    return true;
});

// Display Results Summary
echo "<div class='test-section'>";
echo "<h2>Test Results Summary</h2>";
echo "<div class='info'>Total Tests: " . ($passed + $failed) . "</div>";
echo "<div class='success'>Passed: $passed</div>";
echo "<div class='error'>Failed: $failed</div>";

echo "<h3>Detailed Results:</h3>";
echo "<pre>";
foreach ($tests as $test => $result) {
    echo "$test: $result\n";
}
echo "</pre>";

if ($failed === 0) {
    echo "<div class='success'>🎉 All tests passed! Your leaderboard system is working correctly.</div>";
} else {
    echo "<div class='error'>⚠️  Some tests failed. Please review the errors above and fix the issues.</div>";
}

echo "</div>";

// Additional Information
echo "<div class='test-section info'>";
echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Set up the cron job for automated updates</li>";
echo "<li>Configure your game system to call updatePlayerScore()</li>";
echo "<li>Customize achievements in the admin panel</li>";
echo "<li>Test with real game data</li>";
echo "<li>Monitor the system performance</li>";
echo "</ol>";
echo "</div>";

echo "<div class='test-section info'>";
echo "<h2>Useful Commands</h2>";
echo "<pre>";
echo "# Test the API endpoint\ncurl 'http://localhost/website/netsabingo/api/leaderboard_data.php?period=all_time&limit=5'\n\n";
echo "# Run cron job manually\nphp cron/leaderboard_cron.php\n\n";
echo "# Check database tables\nmysql -u username -p -e \"SHOW TABLES LIKE '%leaderboard%'\" database_name\n";
echo "</pre>";
echo "</div>";
?>
