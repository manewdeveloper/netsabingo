<?php
require_once '../config/database.php';

try {
    $conn = getConnection();

    // Check users table structure
    $result = $conn->query("DESCRIBE users");

    echo "Users table columns:\n";
    while ($row = $result->fetch_assoc()) {
        echo "  " . $row['Field'] . " - " . $row['Type'] . "\n";
    }

    echo "\n";

    // Check if admin user exists (without is_admin column)
    $stmt = $conn->prepare("SELECT id, username, email, password_hash, role, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $username = "admin";
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "Admin user found:\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Username: " . $user['username'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Role: " . $user['role'] . "\n";
        echo "Status: " . $user['status'] . "\n";
        echo "Password hash: " . substr($user['password_hash'], 0, 20) . "...\n";

        // Test password verification
        $password = 'cherean123';
        if (password_verify($password, $user['password_hash'])) {
            echo "✅ Password verification: SUCCESS\n";
        } else {
            echo "❌ Password verification: FAILED\n";
        }
    } else {
        echo "❌ Admin user not found\n";

        // Create admin user (without is_admin column)
        echo "Creating admin user...\n";
        $password = 'cherean123';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password_hash, role, status, referral_code, created_at)
            VALUES (?, ?, ?, 'superadmin', 'active', ?, NOW())
        ");

        $email = "admin@netsabingo.com";
        $referralCode = "ADMIN001";

        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $referralCode);

        if ($stmt->execute()) {
            echo "✅ Admin user created successfully!\n";
            echo "Username: admin\n";
            echo "Password: cherean123\n";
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