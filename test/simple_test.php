<?php
/**
 * Simple Test Script for Leaderboard Database Setup
 * This script tests only the database components without complex dependencies
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Simple Leaderboard Database Test</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

// Include database connection
require_once __DIR__ . '/../config/database.php';

function testResult($testName, $passed, $message = '') {
    echo "<div class='test-section'>";
    echo "<h3>Test: $testName</h3>";
    if ($passed) {
        echo "<div class='success'>✅ PASSED</div>";
    } else {
        echo "<div class='error'>❌ FAILED</div>";
    }
    if ($message) {
        echo "<div class='info'>$message</div>";
    }
    echo "</div>";
    return $passed;
}

$passed = 0;
$total = 0;

// Test 1: Database Connection
$total++;
try {
    $conn = getConnection();
    $result = testResult("Database Connection", $conn instanceof mysqli, "Connection type: " . get_class($conn));
    if ($result) $passed++;
} catch (Exception $e) {
    testResult("Database Connection", false, "Error: " . $e->getMessage());
}

// Test 2: Check if leaderboard tables exist
$total++;
if (isset($conn)) {
    $tables = ['leaderboard', 'achievements', 'user_achievements', 'leaderboard_settings', 'game_performance', 'leaderboard_snapshots'];
    $missing = [];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $missing[] = $table;
        }
    }
    
    $result = testResult("Required Tables Exist", empty($missing), 
        empty($missing) ? "All tables found" : "Missing: " . implode(', ', $missing));
    if ($result) $passed++;
} else {
    testResult("Required Tables Exist", false, "Cannot check tables - no database connection");
}

// Test 3: Create test user with proper UUID
$total++;
if (isset($conn)) {
    try {
        // Generate UUID
        $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
        
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_simple'");
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        
        if (!$existing) {
            // Insert test user
            $stmt = $conn->prepare("
                INSERT INTO users (uuid, username, email, password_hash, role, status, referral_code, created_at, updated_at)
                VALUES (?, 'testuser_simple', 'test@simple.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player', 'active', 'SIMPLE123', NOW(), NOW())
            ");
            $stmt->bind_param("s", $uuid);
            $success = $stmt->execute();
            
            $result = testResult("Create Test User", $success, 
                $success ? "User created with ID: " . $conn->insert_id : "Failed to create user");
        } else {
            $result = testResult("Create Test User", true, "Test user already exists with ID: " . $existing['id']);
        }
        
        if ($result) $passed++;
        
    } catch (Exception $e) {
        testResult("Create Test User", false, "Error: " . $e->getMessage());
    }
}

// Test 4: Insert test leaderboard entry
$total++;
if (isset($conn)) {
    try {
        // Get test user ID
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'testuser_simple'");
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user) {
            $stmt = $conn->prepare("
                INSERT INTO leaderboard (period_type, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
                VALUES ('all_time', ?, 100, 1, 1, 50, 10, 1)
                ON DUPLICATE KEY UPDATE
                    score = score + VALUES(score),
                    games_played = games_played + VALUES(games_played),
                    games_won = games_won + VALUES(games_won),
                    total_winnings = total_winnings + VALUES(total_winnings),
                    total_spent = total_spent + VALUES(total_spent)
            ");
            $stmt->bind_param("i", $user['id']);
            $success = $stmt->execute();
            
            $result = testResult("Insert Leaderboard Entry", $success, 
                $success ? "Leaderboard entry created/updated" : "Failed to create entry");
            if ($result) $passed++;
        } else {
            testResult("Insert Leaderboard Entry", false, "Test user not found");
        }
        
    } catch (Exception $e) {
        testResult("Insert Leaderboard Entry", false, "Error: " . $e->getMessage());
    }
}

// Test 5: Query leaderboard data
$total++;
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("
            SELECT l.*, u.username 
            FROM leaderboard l
            JOIN users u ON l.user_id = u.id
            WHERE l.period_type = 'all_time'
            ORDER BY l.score DESC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $players = [];
        
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
        
        $result = testResult("Query Leaderboard Data", true, 
            "Found " . count($players) . " players in leaderboard");
        
        if ($result) {
            $passed++;
            echo "<pre>";
            foreach ($players as $player) {
                echo "#{$player['rank']} - {$player['username']}: {$player['score']} points\n";
            }
            echo "</pre>";
        }
        
    } catch (Exception $e) {
        testResult("Query Leaderboard Data", false, "Error: " . $e->getMessage());
    }
}

// Test 6: Check achievements table
$total++;
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM achievements WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        $result = testResult("Achievements Table", $count > 0, 
            "Found $count active achievements");
        if ($result) $passed++;
        
    } catch (Exception $e) {
        testResult("Achievements Table", false, "Error: " . $e->getMessage());
    }
}

// Cleanup test data
if (isset($conn)) {
    try {
        $stmt = $conn->prepare("DELETE FROM leaderboard WHERE user_id = (SELECT id FROM users WHERE username = 'testuser_simple')");
        $stmt->execute();
        
        $stmt = $conn->prepare("DELETE FROM users WHERE username = 'testuser_simple'");
        $stmt->execute();
        
        echo "<div class='test-section info'>";
        echo "<h3>Cleanup</h3>";
        echo "<div class='info'>Test data cleaned up successfully</div>";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div class='test-section error'>";
        echo "<h3>Cleanup Error</h3>";
        echo "<div class='error'>Failed to cleanup: " . $e->getMessage() . "</div>";
        echo "</div>";
    }
}

// Summary
echo "<div class='test-section'>";
echo "<h2>Test Results Summary</h2>";
echo "<div class='info'>Total Tests: $total</div>";
echo "<div class='success'>Passed: $passed</div>";
echo "<div class='error'>Failed: " . ($total - $passed) . "</div>";

if ($passed === $total) {
    echo "<div class='success'>🎉 All tests passed! Database setup is working correctly.</div>";
} else {
    echo "<div class='error'>⚠️  Some tests failed. Please check the errors above.</div>";
}

echo "</div>";

echo "<div class='test-section info'>";
echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>If tests passed, your database is ready for the leaderboard system</li>";
echo "<li>If tests failed, run: config/leaderboard_tables.sql</li>";
echo "<li>Then test the full system with test_leaderboard.php</li>";
echo "</ol>";
echo "</div>";
?>
