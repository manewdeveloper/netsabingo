<?php
require_once __DIR__ . '/../../config/database.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    // Get POST data
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode([
            'success' => false,
            'message' => 'Username and password are required'
        ]);
        exit;
    }
    
    // Authenticate user
    $user = authenticateSuperAdmin($username, $password);
    
    if ($user) {
        // Set session variables
        $_SESSION['superadmin_session'] = true;
        $_SESSION['superadmin_user_id'] = $user['id'];
        $_SESSION['superadmin_username'] = $user['username'];
        $_SESSION['superadmin_role'] = $user['role'];
        
        // Log the successful login
        logActivity($user['id'], 'admin', 'info', 'SuperAdmin login successful');
        
        echo json_encode([
            'success' => true,
            'message' => 'Authentication successful',
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ]);
    } else {
        // Log failed attempt
        logActivity(null, 'security', 'warning', "Failed SuperAdmin login attempt for username: $username");
        
        echo json_encode([
            'success' => false,
            'message' => 'Invalid credentials or insufficient permissions'
        ]);
    }
    
} catch (Exception $e) {
    error_log("SuperAdmin authentication error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Authentication system error'
    ]);
}

function authenticateSuperAdmin(string $username, string $password): ?array {
    $conn = getConnection();
    
    try {
        // Find user by username with superadmin role
        $stmt = $conn->prepare("
            SELECT id, username, email, password_hash, role, status 
            FROM users 
            WHERE username = ? AND role = 'superadmin' AND status = 'active'
            LIMIT 1
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return null;
        }
        
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password_hash'])) {
            // Remove sensitive data before returning
            unset($user['password_hash']);
            return $user;
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Authenticate superadmin error: " . $e->getMessage());
        return null;
    }
}

function logActivity(?int $userId, string $scope, string $level, string $message): void {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO activity_log (actor_user_id, scope, level, message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("isss", $userId, $scope, $level, $message);
        $stmt->execute();
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
    }
}
?>
