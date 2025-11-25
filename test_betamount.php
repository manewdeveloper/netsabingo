s php
// Test betamount.php functionality
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Simulate a logged-in user
$_SESSION['user_id'] = 1; // Assume user ID 1 exists

echo "<h1>Testing betamount.php Functions</h1>";

// Test 1: Include required files
echo "<h2>Test 1: Loading Required Files</h2>";
try {
    require_once 'config/database.php';
    require_once 'config/activity_tracker.php';
    require_once 'config/game_functions.php';
    echo "<p style='color:green'>✓ All required files loaded successfully</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error loading files: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Get current user
echo "<h2>Test 2: Get Current User</h2>";
try {
    $currentUser = getCurrentUser();
    if ($currentUser) {
        echo "<p style='color:green'>✓ Current user: " . htmlspecialchars($currentUser['username']) . "</p>";
    } else {
        echo "<p style='color:red'>✗ No current user found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting current user: " . $e->getMessage() . "</p>";
}

// Test 3: Get user wallet
echo "<h2>Test 3: Get User Wallet</h2>";
try {
    $userWallet = getUserWallet(1);
    if ($userWallet) {
        echo "<p style='color:green'>✓ User wallet balance: " . $userWallet['balance'] . " ETB</p>";
    } else {
        echo "<p style='color:red'>✗ No wallet found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting wallet: " . $e->getMessage() . "</p>";
}

// Test 4: Get active games
echo "<h2>Test 4: Get Active Games</h2>";
try {
    $activeGames = getActiveGames();
    echo "<p style='color:green'>✓ Found " . count($activeGames) . " active games</p>";
    if (count($activeGames) > 0) {
        echo "<p>Sample game: " . htmlspecialchars($activeGames[0]['name']) . " (ID: " . $activeGames[0]['id'] . ")</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting active games: " . $e->getMessage() . "</p>";
}

// Test 5: Get game timer settings
echo "<h2>Test 5: Get Game Timer Settings</h2>";
try {
    $gameTimerSettings = getGameTimerSettings();
    echo "<p style='color:green'>✓ Timer settings: " . json_encode($gameTimerSettings) . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting timer settings: " . $e->getMessage() . "</p>";
}

// Test 6: Get synchronized timer for first game
echo "<h2>Test 6: Get Synchronized Timer</h2>";
try {
    if (count($activeGames) > 0) {
        $timer = getSynchronizedTimer($activeGames[0]['id']);
        echo "<p style='color:green'>✓ Timer data: " . json_encode($timer) . "</p>";
    } else {
        echo "<p style='color:orange'>⚠ No games to test timer</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>✗ Error getting synchronized timer: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Complete</h2>";
if (isset($currentUser) && isset($userWallet) && count($activeGames) > 0 && count($gameTimerSettings) > 0) {
    echo "<p style='color:green'>All core functions are working! The 500 error should be resolved.</p>";
} else {
    echo "<p style='color:red'>Some functions are still failing. Check the errors above.</p>";
}
?>