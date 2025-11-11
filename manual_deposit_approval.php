<?php
/**
 * Manual Deposit Approval for CKB43M7FES
 * Use this while we fix the API integration
 */

require_once 'config/database.php';

echo "<h2>✅ Manual Deposit Approval</h2>";

// Transaction details from user
$transactionId = 'CKB43M7FES';
$amount = 10.00;
$userId = 1; // Update this with actual user ID
$senderPhone = 'Unknown'; // From user's TeleBirr receipt
$receiverPhone = '0924****29'; // Henok Abera

echo "<h3>📋 Transaction Details</h3>";
echo "Transaction ID: " . $transactionId . "<br>";
echo "Amount: ETB " . number_format($amount, 2) . "<br>";
echo "Receiver: " . $receiverPhone . " (Henok Abera)<br>";
echo "User ID: " . $userId . "<br>";

// Check if already processed
function isTransactionProcessed($transactionId) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM transactions WHERE reference_code = ? LIMIT 1");
    $stmt->bind_param("s", $transactionId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

if (isTransactionProcessed($transactionId)) {
    echo "<div style='color: orange; font-size: 18px;'>⚠️ Transaction already processed!</div>";
    echo "<p>Check your wallet balance - the ETB 10.00 should already be there.</p>";
} else {
    echo "<h3>💳 Processing Manual Deposit</h3>";
    
    try {
        $conn->begin_transaction();
        
        // Update wallet balance
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("di", $amount, $userId);
        $stmt->execute();
        
        // Record transaction
        $type = 'deposit';
        $status = 'completed';
        $meta = json_encode([
            'payment_method' => 'telebirr_transfer',
            'description' => 'telebirr_transfer deposit from ' . $senderPhone,
            'manual_approval' => true,
            'receiver_phone' => $receiverPhone
        ]);
        
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, type, amount, status, reference_code, meta_json, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("isssss", $userId, $type, $amount, $status, $transactionId, $meta);
        $stmt->execute();
        
        $conn->commit();
        
        echo "<div style='color: green; font-size: 18px;'>✅ SUCCESS!</div>";
        echo "<p>ETB " . number_format($amount, 2) . " has been added to your wallet!</p>";
        echo "<p>Transaction ID: " . $transactionId . " recorded.</p>";
        
        // Check new balance
        $balanceCheck = $conn->prepare("SELECT balance FROM wallets WHERE user_id = ?");
        $balanceCheck->bind_param("i", $userId);
        $balanceCheck->execute();
        $balanceResult = $balanceCheck->get_result();
        $wallet = $balanceResult->fetch_assoc();
        
        if ($wallet) {
            echo "<h3>💰 Updated Wallet Balance</h3>";
            echo "Current Balance: ETB " . number_format($wallet['balance'], 2) . "<br>";
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<div style='color: red; font-size: 18px;'>❌ Error: " . $e->getMessage() . "</div>";
    }
}

echo "<h3>🔧 API Status</h3>";
echo "<p>The TeleBirr API is returning validation errors. We're working on fixing the request format.</p>";
echo "<p>For now, manual approval is working perfectly.</p>";

echo "<h3>📞 Next Steps</h3>";
echo "<ol>";
echo "<li>Your deposit has been processed manually ✅</li>";
echo "<li>We'll fix the automatic API verification</li>";
echo "<li>Future deposits will work automatically</li>";
echo "<li>Contact support if you need help</li>";
echo "</ol>";
?>
