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

// Get security stats
function getSecurityStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total security events (assuming security_logs table exists)
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM security_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_events'] = $result->fetch_assoc()['total'];
        
        // Critical events
        $stmt = $conn->prepare("SELECT COUNT(*) as critical FROM security_logs WHERE severity = 'critical' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['critical_events'] = $result->fetch_assoc()['critical'];
        
        // Unresolved events
        $stmt = $conn->prepare("SELECT COUNT(*) as unresolved FROM security_logs WHERE status = 'unresolved' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['unresolved_events'] = $result->fetch_assoc()['unresolved'];
        
        // Failed logins in last 24 hours
        $stmt = $conn->prepare("SELECT COUNT(*) as failed FROM login_attempts WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['failed_logins_24h'] = $result->fetch_assoc()['failed'];
        
    } catch (Exception $e) {
        error_log("Get security stats error: " . $e->getMessage());
        // Return default values if tables don't exist or there's an error
        $stats = [
            'total_events' => 0,
            'critical_events' => 0,
            'unresolved_events' => 0,
            'failed_logins_24h' => 0
        ];
    }
    
    return $stats;
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'stats' => getSecurityStats(),
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
