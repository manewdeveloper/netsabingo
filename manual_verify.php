<?php
/**
 * Manual Transaction Verification
 * Use this when TeleBirr API is down
 */

require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$currentUser = getCurrentUser();
$userId = $currentUser['id'];

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$transactionId = $data['transaction_id'] ?? '';
$amount = floatval($data['amount'] ?? 0);

// Validate input
if (empty($transactionId) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Transaction ID and amount are required']);
    exit;
}

// Check if already processed
if (isTransactionProcessed($transactionId)) {
    echo json_encode(['success' => false, 'message' => 'Transaction already processed']);
    exit;
}

// For manual verification, we'll just log it for admin approval
try {
    global $conn;
    
    // Insert into pending_deposits for admin approval
    $stmt = $conn->prepare("
        INSERT INTO pending_deposits (transaction_id, amount, payment_method, status, user_id, created_at)
        VALUES (?, ?, 'telebirr_manual', 'pending', ?, NOW())
    ");
    
    $stmt->bind_param("sdi", $transactionId, $amount, $userId);
    $stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Transaction submitted for manual verification. Admin will approve within 24 hours.'
    ]);
    
} catch (Exception $e) {
    error_log('Manual verification error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'System error. Please try again.']);
}
?>
