<?php
require_once '../config/database.php';

try {
    $conn = getConnection();

    // Update admin password
    $username = "admin";
    $newPassword = "cherean123";
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE username = ?");
    $stmt->bind_param("ss", $hashedPassword, $username);

    if ($stmt->execute()) {
        echo "✅ Admin password updated successfully!\n";
        echo "Username: admin\n";
        echo "New Password: cherean123\n";

        // Verify the new password
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (password_verify($newPassword, $user['password_hash'])) {
            echo "✅ Password verification: SUCCESS\n";
        } else {
            echo "❌ Password verification: FAILED\n";
        }
    } else {
        echo "❌ Failed to update admin password: " . $stmt->error . "\n";
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>