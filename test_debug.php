<?php
// Debug script to test database and functions
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>NetSa Bingo Debug Test</h1>";

// Test 1: Database Connection
echo "<h2>Test 1: Database Connection</h2>";
try {
    require_once 'config/database.php';
    $conn = getConnection();
    echo "<p style='color:green'>✓ Database connection successful</p>";

    $pdo = getPDOConnection();
    echo "<p style='color:green'>✓ PDO connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Check Required Tables
echo "<h2>Test 2: Required Tables</h2>";
$requiredTables = [
    'users', 'wallets', 'games', 'game_rounds', 'game_settings',
    'pregenerated_cards', 'select_cards', 'confirmed_cards'
];

foreach ($requiredTables as $table) {
    try {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "<p style='color:green'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color:red'>✗ Table '$table' missing</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red'>✗ Error checking table '$table': " . $e->getMessage() . "</p>";
    }
}

// Test 3: Check User Data
echo "<h2>Test 3: User Data</h2>";
try {
    $user = getCurrentUser();
    if ($user) {
        echo "<p style='color:green'>✓ Current user: " . htmlspecialchars($user['username']) . " (ID: " . $user['id'] . ")</p>";
    } else {
        echo "<p style='color:orange'>⚠ No current user (not logged in)</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting current user: " . $e->getMessage() . "</p>";
}

// Test 4: Check Games
echo "<h2>Test 4: Games Data</h2>";
try {
    require_once 'config/game_functions.php';
    $games = getActiveGames();
    echo "<p style='color:green'>✓ Found " . count($games) . " active games</p>";
    if (count($games) > 0) {
        echo "<p>First game: " . htmlspecialchars($games[0]['name']) . " (ID: " . $games[0]['id'] . ")</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting active games: " . $e->getMessage() . "</p>";
}

// Test 5: Check Pregenerated Cards
echo "<h2>Test 5: Pregenerated Cards</h2>";
try {
    require_once 'config/pregenerated_card_functions.php';
    $cardCount = getPregeneratedCardCount();
    echo "<p style='color:green'>✓ Found $cardCount pregenerated cards</p>";

    if ($cardCount > 0) {
        $card1 = getPregeneratedCardData(1);
        if ($card1) {
            echo "<p style='color:green'>✓ Card #1 data loaded successfully</p>";
        } else {
            echo "<p style='color:red'>✗ Card #1 data is null</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error with pregenerated cards: " . $e->getMessage() . "</p>";
}

// Test 6: Check Game Settings
echo "<h2>Test 6: Game Settings</h2>";
try {
    $settings = getGameTimerSettings();
    echo "<p style='color:green'>✓ Game timer settings loaded: " . json_encode($settings) . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting game settings: " . $e->getMessage() . "</p>";
}

echo "<h2>Debug Complete</h2>";
echo "<p>If you see any red errors above, those are the issues to fix.</p>";
?>