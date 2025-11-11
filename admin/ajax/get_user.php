<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    
    if ($userId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid user ID']);
    }
    
    $user = getUserById($userId);
    
    if ($user) {
        jsonResponse(['success' => true, 'user' => $user]);
    } else {
        jsonResponse(['success' => false, 'message' => 'User not found']);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request']);
}

function getUserById(int $userId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT u.*, 
                   w.balance as wallet_balance,
                   (SELECT COUNT(*) FROM games WHERE created_by_user_id = u.id) as games_played,
                   (SELECT COUNT(*) FROM transactions WHERE user_id = u.id) as transactions_count
            FROM users u 
            LEFT JOIN wallets w ON u.id = w.user_id 
            WHERE u.id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get user by ID error: " . $e->getMessage());
        return null;
    }
}
?>
