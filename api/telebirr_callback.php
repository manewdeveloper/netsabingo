<?php
/**
 * TeleBirr Webhook Callback Handler
 * This file receives automatic notifications from TeleBirr when transactions complete
 */

require_once '../config/database.php';
require_once __DIR__ . '/../config/activity_tracker.php';
require_once '../config/payment_handler.php';

// Log all incoming requests for debugging
$rawInput = file_get_contents('php://input');
error_log('TeleBirr Callback Received: ' . $rawInput);

// Get the callback data
$callbackData = json_decode($rawInput, true);

if (!$callbackData) {
    // Try to get from POST
    $callbackData = $_POST;
}

// Validate callback data
if (empty($callbackData)) {
    error_log('TeleBirr Callback: Empty data received');
    http_response_code(400);
    echo json_encode(['code' => '1', 'msg' => 'Invalid data']);
    exit;
}

// Verify signature
$receivedSign = $callbackData['sign'] ?? '';
unset($callbackData['sign']);

$expectedSign = generateTelebirrSignature($callbackData);

if ($receivedSign !== $expectedSign) {
    error_log('TeleBirr Callback: Invalid signature');
    http_response_code(403);
    echo json_encode(['code' => '1', 'msg' => 'Invalid signature']);
    exit;
}

// Extract transaction details
$transactionId = $callbackData['merTransNo'] ?? '';
$tradeStatus = $callbackData['tradeStatus'] ?? '';
$amount = floatval($callbackData['totalAmount'] ?? 0);
$senderPhone = $callbackData['buyerAccount'] ?? '';
$receiverPhone = $callbackData['receiverAccount'] ?? '';

// Validate required fields
if (empty($transactionId) || empty($tradeStatus)) {
    error_log('TeleBirr Callback: Missing required fields');
    http_response_code(400);
    echo json_encode(['code' => '1', 'msg' => 'Missing required fields']);
    exit;
}

// Only process successful transactions
if ($tradeStatus !== 'SUCCESS') {
    error_log('TeleBirr Callback: Transaction not successful - Status: ' . $tradeStatus);
    echo json_encode(['code' => '0', 'msg' => 'Transaction not successful']);
    exit;
}

// Verify receiver account
if ($receiverPhone !== '0924****29') {
    error_log('TeleBirr Callback: Wrong receiver account - ' . $receiverPhone);
    echo json_encode(['code' => '1', 'msg' => 'Wrong receiver account']);
    exit;
}

// Check if transaction already processed
if (isTransactionProcessed($transactionId)) {
    error_log('TeleBirr Callback: Transaction already processed - ' . $transactionId);
    echo json_encode(['code' => '0', 'msg' => 'Already processed']);
    exit;
}

// Find user by pending transaction or create pending transaction
// Note: You may need to implement a pending_deposits table to track who initiated which transaction
// For now, we'll log it and require manual approval or user verification

try {
    global $conn;
    
    // Store pending deposit for admin approval or user claim
    $stmt = $conn->prepare("
        INSERT INTO pending_deposits (transaction_id, amount, sender_phone, receiver_phone, payment_method, status, callback_data, created_at)
        VALUES (?, ?, ?, ?, 'telebirr_callback', 'pending', ?, NOW())
        ON DUPLICATE KEY UPDATE 
            amount = VALUES(amount),
            callback_data = VALUES(callback_data),
            updated_at = NOW()
    ");
    
    $callbackJson = json_encode($callbackData);
    $stmt->bind_param("sdsss", $transactionId, $amount, $senderPhone, $receiverPhone, $callbackJson);
    $stmt->execute();
    
    error_log('TeleBirr Callback: Pending deposit stored - Transaction: ' . $transactionId . ', Amount: ' . $amount);
    
    // Return success to TeleBirr
    echo json_encode(['code' => '0', 'msg' => 'Success']);
    
} catch (Exception $e) {
    error_log('TeleBirr Callback Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['code' => '1', 'msg' => 'System error']);
}
?>
