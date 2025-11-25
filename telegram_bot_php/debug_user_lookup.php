<?php
/**
 * Debug script to test user lookup
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Get telegram_id from command line or use test value
$telegram_id = isset($argv[1]) ? intval($argv[1]) : 6998792808;

echo "=== User Lookup Debug for Telegram ID: {$telegram_id} ===\n\n";

$conn = Database::getConnection();

// Test 1: Email pattern lookup (PRIMARY METHOD - always saved)
echo "Test 1: Email pattern lookup (telegram_{id}@temp.local)\n";
try {
    $email_pattern = "telegram_{$telegram_id}@temp.local";
    $stmt = $conn->prepare("SELECT id, username, email, phone, COALESCE(username, 'User') as full_name, referral_code FROM users WHERE email = ?");
    $stmt->bind_param("s", $email_pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if ($user) {
        echo "✓ Found user by email pattern:\n";
        print_r($user);
        echo "\nPhone number: " . ($user['phone'] ?? 'N/A') . "\n";
    } else {
        echo "✗ No user found with email: {$email_pattern}\n";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 2: Username pattern lookup
echo "Test 2: Username pattern lookup (tg_{id})\n";
try {
    $username_pattern = "tg_{$telegram_id}";
    $stmt = $conn->prepare("SELECT id, username, email, phone, COALESCE(username, 'User') as full_name, referral_code FROM users WHERE username = ?");
    $stmt->bind_param("s", $username_pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if ($user) {
        echo "✓ Found user by username pattern:\n";
        print_r($user);
        echo "\nPhone number: " . ($user['phone'] ?? 'N/A') . "\n";
    } else {
        echo "✗ No user found with username: {$username_pattern}\n";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 3: List all telegram users
echo "Test 3: List all users with telegram emails\n";
try {
    $stmt = $conn->prepare("SELECT id, username, email, phone, referral_code FROM users WHERE email LIKE 'telegram_%@temp.local' ORDER BY id DESC LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
    
    echo "Found " . count($users) . " users:\n";
    foreach ($users as $u) {
        echo "  - ID: {$u['id']}, email: {$u['email']}, username: {$u['username']}, phone: {$u['phone']}\n";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 5: Test getUserBalance function
echo "Test 5: Testing getUserBalance function\n";
$result = Database::getUserBalance($telegram_id);
echo "Result: " . json_encode($result, JSON_PRETTY_PRINT) . "\n";

echo "\n=== End Debug ===\n";

