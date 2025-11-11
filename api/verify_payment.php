<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/payment_handler.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$currentUser = getCurrentUser();
$userId = $currentUser['id'];

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$paymentMethod = $data['payment_method'] ?? '';
$transactionId = $data['transaction_id'] ?? '';

// Validate input
if (empty($transactionId)) {
    echo json_encode(['success' => false, 'message' => 'Transaction ID is required']);
    exit;
}

// Sanitize transaction ID
$transactionId = trim($transactionId);

// Process based on payment method
$result = ['success' => false, 'message' => 'Invalid payment method'];

switch ($paymentMethod) {
    case 'telebirr_transfer':
        $result = verifyTelebirrTransaction($transactionId, $userId);
        break;
        
    case 'telebirr_checker':
        $result = processTelebirrChecker($transactionId, $userId);
        break;
        
    case 'cbe_transfer':
        $result = verifyCbeTransaction($transactionId, $userId);
        break;
        
    case 'cbe_checker':
        $result = processCbeChecker($transactionId, $userId);
        break;
        
    default:
        $result = ['success' => false, 'message' => 'Invalid payment method'];
}

echo json_encode($result);
?>
