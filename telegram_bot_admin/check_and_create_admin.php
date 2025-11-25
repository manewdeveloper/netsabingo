<?php
require_once '../config/database.php';

try {
    $conn = getConnection();

    echo "Checking admin users in database...\n";

    // Check all users with admin roles
    $stmt = $conn->prepare("SELECT id, username, email, role, status, is_banned, is_active FROM users WHERE role IN ('admin', 'superadmin')");
    $stmt->execute();
    $result = $stmt->get_result();

    echo "\nAdmin users found:\n";
    $adminCount = 0;
    while ($user = $result->fetch_assoc()) {
        echo "ID: {$user['id']}, Username: {$user['username']}, Role: {$user['role']}, Status: {$user['status']}, Active: {$user['is_active']}, Banned: {$user['is_banned']}\n";
        $adminCount++;
    }

    if ($adminCount == 0) {
        echo "\nNo admin users found! Creating admin user...\n";

        // Create admin user
        $username = "admin";
        $password = "cherean123";
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO users (
                username, email, password_hash, role, status, is_active, is_banned,
                referral_code, created_at, uuid
            ) VALUES (?, ?, ?, 'superadmin', 'active', 1, 0, ?, NOW(), UUID())
        ");

        $email = "admin@netsabingo.com";
        $referralCode = "ADMIN001";

        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $referralCode);

        if ($stmt->execute()) {
            $adminId = $conn->insert_id;
            echo "✅ Admin user created successfully!\n";
            echo "ID: $adminId\n";
            echo "Username: $username\n";
            echo "Password: $password\n";
            echo "Role: superadmin\n";
            echo "Email: $email\n";
        } else {
            echo "❌ Failed to create admin user: " . $stmt->error . "\n";
        }
    } else {
        echo "\nFound $adminCount admin user(s).\n";

        // Check if 'admin' username exists
        $stmt = $conn->prepare("SELECT id, username, role, password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $checkUsername);
        $checkUsername = "admin";
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            echo "\nUsername 'admin' exists with ID: {$user['id']}, Role: {$user['role']}\n";

            // Test password
            $testPassword = "cherean123";
            if (password_verify($testPassword, $user['password_hash'])) {
                echo "✅ Password verification successful!\n";
            } else {
                echo "❌ Password verification failed. Updating password...\n";

                // Update password
                $newHash = password_hash($testPassword, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $updateStmt->bind_param("si", $newHash, $user['id']);

                if ($updateStmt->execute()) {
                    echo "✅ Password updated successfully!\n";
                } else {
                    echo "❌ Failed to update password\n";
                }
            }
        } else {
            echo "\nUsername 'admin' does not exist. Creating it...\n";

            // Create admin user
            $password = "cherean123";
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users (
                    username, email, password_hash, role, status, is_active, is_banned,
                    referral_code, created_at, uuid
                ) VALUES (?, ?, ?, 'superadmin', 'active', 1, 0, ?, NOW(), UUID())
            ");

            $email = "admin@netsabingo.com";
            $referralCode = "ADMIN001";

            $stmt->bind_param("ssss", $checkUsername, $email, $hashedPassword, $referralCode);

            if ($stmt->execute()) {
                $adminId = $conn->insert_id;
                echo "✅ Admin user 'admin' created successfully!\n";
                echo "ID: $adminId\n";
                echo "Username: $checkUsername\n";
                echo "Password: $password\n";
            } else {
                echo "❌ Failed to create admin user: " . $stmt->error . "\n";
            }
        }
    }

    $conn->close();

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>