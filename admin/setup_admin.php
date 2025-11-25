<?php
/**
 * Admin User Setup Script
 * Creates the default admin user for NetSa Bingo
 */

declare(strict_types=1);

// Include database functions
require_once '../config/database.php';

echo "<h1>NetSa Bingo Admin Setup</h1>";

// Check if admin user already exists
$conn = getConnection();
$stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ?");
$stmt->bind_param("s", $adminUsername);
$adminUsername = 'admin';
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $existingUser = $result->fetch_assoc();
    echo "<div style='color: orange; padding: 10px; border: 1px solid orange; margin: 10px 0;'>";
    echo "<strong>Warning:</strong> Admin user '{$existingUser['username']}' already exists (ID: {$existingUser['id']})<br>";
    echo "If you want to reset the password, please delete this user first or update it manually.";
    echo "</div>";
} else {
    // Create admin user
    $adminUsername = 'admin';
    $adminPassword = 'cherean123'; // As requested
    $adminEmail = 'admin@netsabingo.com';

    $userId = createUser($adminUsername, $adminEmail, $adminPassword);

    if ($userId) {
        // Update user role to admin
        $stmt = $conn->prepare("UPDATE users SET role = 'admin', is_admin = 1 WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        echo "<div style='color: green; padding: 10px; border: 1px solid green; margin: 10px 0;'>";
        echo "<strong>Success!</strong> Admin user created successfully.<br>";
        echo "Username: <strong>{$adminUsername}</strong><br>";
        echo "Password: <strong>{$adminPassword}</strong><br>";
        echo "Email: <strong>{$adminEmail}</strong><br>";
        echo "User ID: <strong>{$userId}</strong><br>";
        echo "</div>";

        // Log admin creation
        logAdminActivity($userId, 'admin_created', 'Admin user created via setup script', getClientIp());

    } else {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
        echo "<strong>Error:</strong> Failed to create admin user.";
        echo "</div>";
    }
}

// Display security information
echo "<div style='background: #f0f8ff; padding: 15px; border: 1px solid #add8e6; margin: 20px 0;'>";
echo "<h3>🔒 Security Information</h3>";
echo "<p><strong>Security Question:</strong> Who developed this bot?<br>";
echo "<strong>Answer:</strong> cherean</p>";
echo "<p><strong>Admin Credentials:</strong><br>";
echo "Username: admin<br>";
echo "Password: cherean123</p>";
echo "<p><strong>Access URL:</strong> <a href='login.php'>admin/login.php</a></p>";
echo "</div>";

// Test admin login
echo "<h3>Testing Admin Login...</h3>";
$testUser = authenticateUser('admin', 'cherean123');
if ($testUser) {
    echo "<div style='color: green; padding: 10px; border: 1px solid green; margin: 10px 0;'>";
    echo "<strong>✅ Login Test Passed!</strong> Admin credentials are working correctly.";
    echo "</div>";
} else {
    echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
    echo "<strong>❌ Login Test Failed!</strong> Admin credentials are not working.";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='login.php'>← Go to Admin Login</a></p>";
echo "<p><a href='../index.php'>← Back to Main Site</a></p>";
?>