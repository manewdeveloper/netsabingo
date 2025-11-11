<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $feeId = intval($_GET['id']);
    
    if ($feeId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid fee ID']);
    }
    
    $fee = getFeeById($feeId);
    
    if ($fee) {
        jsonResponse(['success' => true, 'fee' => $fee]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Fee not found']);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request']);
}

function getFeeById(int $feeId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT fd.*, u.username as created_by_name 
            FROM fee_definitions fd 
            LEFT JOIN users u ON fd.created_by = u.id 
            WHERE fd.id = ?
        ");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get fee by ID error: " . $e->getMessage());
        return null;
    }
}
?>
