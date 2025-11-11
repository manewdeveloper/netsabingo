<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $transactionId = intval($_GET['id']);
    
    if ($transactionId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid transaction ID']);
    }
    
    $transaction = getTransactionByIdAdmin($transactionId);
    
    if ($transaction) {
        jsonResponse(['success' => true, 'transaction' => $transaction]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Transaction not found']);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request']);
}

function getTransactionByIdAdmin(int $transactionId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT t.*, u.username, u.email, g.name as game_name, c.serial as card_serial
            FROM transactions t 
            LEFT JOIN users u ON t.user_id = u.id 
            LEFT JOIN games g ON t.round_id = g.id
            LEFT JOIN cards c ON t.card_id = c.id
            WHERE t.id = ?
        ");
        $stmt->bind_param("i", $transactionId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get transaction by ID error: " . $e->getMessage());
        return null;
    }
}
?>
