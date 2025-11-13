<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

// Get current user data
$currentUser = getCurrentUser();

// Test database connection
try {
    $conn = getConnection();
    echo "Database connection: SUCCESS<br>";
    
    // Test basic queries
    $tables_to_check = [
        'users' => 'SELECT COUNT(*) as count FROM users',
        'transactions' => 'SELECT COUNT(*) as count FROM transactions',
        'games' => 'SELECT COUNT(*) as count FROM games',
        'game_rounds' => 'SELECT COUNT(*) as count FROM game_rounds',
        'cards' => 'SELECT COUNT(*) as count FROM cards',
        'game_players' => 'SELECT COUNT(*) as count FROM game_players',
        'wallets' => 'SELECT COUNT(*) as count FROM wallets',
        'admin_activity_log' => 'SELECT COUNT(*) as count FROM admin_activity_log'
    ];
    
    foreach ($tables_to_check as $table => $query) {
        try {
            $result = $conn->query($query);
            $count = $result->fetch_assoc()['count'];
            echo "Table '$table': $count records<br>";
        } catch (Exception $e) {
            echo "Table '$table': ERROR - " . $e->getMessage() . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "Database connection: FAILED - " . $e->getMessage() . "<br>";
}

// Test if required functions exist
$functions_to_check = ['isLoggedIn', 'hasRole', 'getCurrentUser', 'logAdminActivity'];

foreach ($functions_to_check as $func) {
    if (function_exists($func)) {
        echo "Function '$func': EXISTS<br>";
    } else {
        echo "Function '$func': MISSING<br>";
    }
}

// Test current user
if ($currentUser) {
    echo "Current user: " . htmlspecialchars($currentUser['username']) . " (Role: " . htmlspecialchars($currentUser['role']) . ")<br>";
} else {
    echo "Current user: NOT FOUND<br>";
}

?>
