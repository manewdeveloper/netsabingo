<?php
require_once __DIR__ . '/../../config/database.php';

// Validate superadmin session
function validateSuperAdminSession(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['superadmin_session']) || $_SESSION['superadmin_session'] !== true) {
        return null;
    }
    
    return ['valid' => true];
}

if (!validateSuperAdminSession()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get quick stats
function getQuickStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['users'] = $result->fetch_assoc()['total'];
        
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM games WHERE status = 'playing'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games'] = $result->fetch_assoc()['active'];
        
        // Today's transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM transactions WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['transactions'] = $result->fetch_assoc()['today'];
        
    } catch (Exception $e) {
        error_log("Get quick stats error: " . $e->getMessage());
        $stats = ['users' => 0, 'games' => 0, 'transactions' => 0];
    }
    
    return $stats;
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'stats' => getQuickStats(),
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
