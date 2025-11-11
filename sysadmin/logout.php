<?php
require_once __DIR__ . '/../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log the logout if user was logged in
if (isset($_SESSION['superadmin_session']) && $_SESSION['superadmin_session'] === true) {
    $userId = $_SESSION['superadmin_user_id'] ?? null;
    
    // Log the activity
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("
            INSERT INTO activity_log (actor_user_id, scope, level, message, created_at)
            VALUES (?, 'admin', 'info', 'SuperAdmin logout', NOW())
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    } catch (Exception $e) {
        error_log("Logout logging error: " . $e->getMessage());
    }
}

// Clear SuperAdmin session variables
unset($_SESSION['superadmin_session']);
unset($_SESSION['superadmin_user_id']);
unset($_SESSION['superadmin_username']);
unset($_SESSION['superadmin_role']);

// Redirect to SuperAdmin login page
header('Location: login.php');
exit;
?>
