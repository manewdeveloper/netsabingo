<?php
/**
 * TeleBirr Payment Callback Handler
 * Handles payment success/failure notifications from TeleBirr
 */

require_once '../config/database.php';
require_once '../config/telebirr_direct_payment.php';

// Log incoming callback
$logData = [
    'timestamp' => date('Y-m-d H:i:s'),
    'method' => $_SERVER['REQUEST_METHOD'],
    'headers' => getallheaders(),
    'post_data' => file_get_contents('php://input'),
    'get_data' => $_GET
];

error_log('TeleBirr Payment Callback: ' . json_encode($logData));

// Get callback data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['code' => '400', 'message' => 'Invalid data']);
    exit;
}

// Verify signature
if (isset($data['sign'])) {
    $expectedSign = generateTelebirrPaymentSignature($data);
    if ($data['sign'] !== $expectedSign) {
        error_log('Invalid signature in TeleBirr callback');
        echo json_encode(['code' => '401', 'message' => 'Invalid signature']);
        exit;
    }
}

// Process payment result
$orderId = $data['orderId'] ?? '';
$tradeStatus = $data['tradeStatus'] ?? '';
$amount = $data['amount'] ?? 0;
$buyerAccount = $data['buyerAccount'] ?? '';

if (empty($orderId) || empty($tradeStatus)) {
    echo json_encode(['code' => '400', 'message' => 'Missing required data']);
    exit;
}

try {
    // Find the pending deposit
    $stmt = $conn->prepare("
        SELECT * FROM pending_deposits 
        WHERE transaction_id = ? AND payment_method = 'telebirr_direct' AND status = 'pending'
    ");
    $stmt->bind_param("s", $orderId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        echo json_encode(['code' => '404', 'message' => 'Payment not found']);
        exit;
    }

    $deposit = $result->fetch_assoc();

    if ($tradeStatus === 'SUCCESS') {
        // Payment successful - update wallet
        $conn->begin_transaction();

        // Update user wallet
        $updateStmt = $conn->prepare("UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?");
        $updateStmt->bind_param("di", $amount, $deposit['user_id']);
        $updateStmt->execute();

        // Record transaction
        $meta = json_encode([
            'payment_method' => 'telebirr_direct',
            'description' => 'Direct TeleBirr payment',
            'order_id' => $orderId,
            'buyer_account' => $buyerAccount,
            'callback_received' => true
        ]);

        $txStmt = $conn->prepare("
            INSERT INTO transactions (user_id, type, amount, status, reference_code, meta_json, created_at) 
            VALUES (?, 'deposit', ?, 'completed', ?, ?, NOW())
        ");
        $txStmt->bind_param("idss", $deposit['user_id'], $amount, $orderId, $meta);
        $txStmt->execute();

        // Update pending deposit
        $pendingStmt = $conn->prepare("
            UPDATE pending_deposits 
            SET status = 'completed', amount = ?, processed_at = NOW(), callback_data = ? 
            WHERE id = ?
        ");
        $callbackData = json_encode(array_merge(json_decode($deposit['callback_data'], true), [
            'payment_status' => 'SUCCESS',
            'callback_timestamp' => time()
        ]));
        $pendingStmt->bind_param("dsi", $amount, $callbackData, $deposit['id']);
        $pendingStmt->execute();

        $conn->commit();

        error_log("TeleBirr payment successful: Order $orderId, Amount ETB $amount");

    } elseif ($tradeStatus === 'FAILED' || $tradeStatus === 'CANCELLED') {
        // Payment failed or cancelled
        $stmt = $conn->prepare("
            UPDATE pending_deposits 
            SET status = 'failed', processed_at = NOW() 
            WHERE transaction_id = ?
        ");
        $stmt->bind_param("s", $orderId);
        $stmt->execute();

        error_log("TeleBirr payment failed: Order $orderId, Status $tradeStatus");
    }

    // Success response to TeleBirr
    echo json_encode(['code' => '0', 'message' => 'Callback processed successfully']);

} catch (Exception $e) {
    error_log('Callback processing error: ' . $e->getMessage());
    echo json_encode(['code' => '500', 'message' => 'Processing error']);
}
?>
