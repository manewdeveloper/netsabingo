<?php
// Create admin user for NetSa Bingo Admin Bot
require_once '../config/database.php';

try {
    // Check if admin user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $username = "admin";
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "Admin user already exists!\n";
        $user = $result->fetch_assoc();
        echo "User ID: " . $user['id'] . "\n";
    } else {
        // Create new admin user
        $password = "cherean123";
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (
                username, email, password_hash, role, is_admin, status,
                referral_code, created_at, uuid
            ) VALUES (?, ?, ?, 'superadmin', 1, 'active', ?, NOW(), UUID())
        ");

        $email = "admin@netsabingo.com";
        $referralCode = "ADMIN001";

        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $referralCode);

        if ($stmt->execute()) {
            echo "✅ Admin user created successfully!\n";
            echo "Username: admin\n";
            echo "Password: cherean123\n";
            echo "Role: superadmin\n";
            echo "Email: admin@netsabingo.com\n";
        } else {
            echo "❌ Failed to create admin user: " . $stmt->error . "\n";
        }
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>