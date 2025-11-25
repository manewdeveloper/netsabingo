<?php
/**
 * Quick test to verify leaderboard functionality
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/leaderboard_functions.php';

echo "<h1>Quick Leaderboard Test</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-result { padding: 10px; margin: 10px 0; border-radius: 5px; }
    .success { background-color: #d4edda; color: #155724; }
    .error { background-color: #f8d7da; color: #721c24; }
    .info { background-color: #d1ecf1; color: #0c5460; }
</style>";

// Test 1: Database Connection
try {
    $conn = getConnection();
    echo "<div class='test-result success'>✅ Database connection successful</div>";
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    exit;
}

// Test 2: LeaderboardManager Class
try {
    $manager = new LeaderboardManager();
    echo "<div class='test-result success'>✅ LeaderboardManager class loaded</div>";
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ LeaderboardManager failed: " . $e->getMessage() . "</div>";
    exit;
}

// Test 3: getTopPlayers Function
try {
    $players = $manager->getTopPlayers('all_time', 5);
    if (is_array($players)) {
        echo "<div class='test-result success'>✅ getTopPlayers() returned " . count($players) . " players</div>";
        
        if (!empty($players)) {
            echo "<div class='test-result info'>";
            echo "<h4>Sample Player Data:</h4>";
            $sample = $players[0];
            echo "<ul>";
            echo "<li>Username: " . ($sample['username'] ?? 'N/A') . "</li>";
            echo "<li>Email: " . ($sample['email'] ?? 'N/A') . "</li>";
            echo "<li>Rank: " . ($sample['rank'] ?? 'N/A') . "</li>";
            echo "<li>Score: " . ($sample['score'] ?? 'N/A') . "</li>";
            echo "<li>Games Played: " . ($sample['games_played'] ?? 'N/A') . "</li>";
            echo "<li>Win Rate: " . ($sample['win_percentage'] ?? 'N/A') . "%</li>";
            echo "</ul>";
            echo "</div>";
        }
    } else {
        echo "<div class='test-result error'>❌ getTopPlayers() did not return an array</div>";
    }
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ getTopPlayers() failed: " . $e->getMessage() . "</div>";
}

// Test 4: getLeaderboardStats Function
try {
    $stats = getLeaderboardStats('all_time');
    if (is_array($stats)) {
        echo "<div class='test-result success'>✅ getLeaderboardStats() working</div>";
        echo "<div class='test-result info'>";
        echo "<h4>Statistics:</h4>";
        echo "<ul>";
        echo "<li>Total Players: " . ($stats['total_players'] ?? 'N/A') . "</li>";
        echo "<li>Total Games: " . ($stats['total_games'] ?? 'N/A') . "</li>";
        echo "<li>Total Wins: " . ($stats['total_wins'] ?? 'N/A') . "</li>";
        echo "<li>Total Winnings: " . ($stats['total_winnings'] ?? 'N/A') . "</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div class='test-result error'>❌ getLeaderboardStats() did not return an array</div>";
    }
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ getLeaderboardStats() failed: " . $e->getMessage() . "</div>";
}

// Test 5: Helper Functions
try {
    $testString = "Test <script>alert('xss')</script>";
    $sanitized = sanitizeInput($testString);
    echo "<div class='test-result success'>✅ sanitizeInput() working: " . htmlspecialchars($sanitized) . "</div>";
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ sanitizeInput() failed: " . $e->getMessage() . "</div>";
}

// Test 6: Check Required Columns
try {
    $result = $conn->query("DESCRIBE leaderboard");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    $requiredColumns = ['games_played', 'games_won', 'total_winnings'];
    $missing = array_diff($requiredColumns, $columns);
    
    if (empty($missing)) {
        echo "<div class='test-result success'>✅ All required columns present in leaderboard table</div>";
    } else {
        echo "<div class='test-result error'>❌ Missing columns: " . implode(', ', $missing) . "</div>";
        echo "<p><strong>Solution:</strong> Run the setup script: <a href='../setup/fix_leaderboard_columns.php'>Fix Database</a></p>";
    }
} catch (Exception $e) {
    echo "<div class='test-result error'>❌ Column check failed: " . $e->getMessage() . "</div>";
}

echo "<div class='test-result info'>";
echo "<h3>🎯 Next Steps:</h3>";
echo "<p>If all tests pass, your leaderboard is ready!</p>";
echo "<ul>";
echo "<li><a href='../leaderboard_client.php'>Open Client Leaderboard</a></li>";
echo "<li><a href='../leaderboard_demo.php'>Open Demo Page</a></li>";
echo "<li><a href='../admin/leaderboard.php'>Open Admin Panel</a></li>";
echo "</ul>";
echo "</div>";
?>
