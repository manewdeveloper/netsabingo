<?php
/**
 * Admin Deposit Approval Interface
 * Simple admin panel to approve pending TeleBirr deposits
 */

require_once 'config/database.php';

// Simple admin check (in production, use proper authentication)
$isAdmin = true; // Set to false and implement proper admin login

if (!$isAdmin) {
    die("<h2>Access Denied</h2><p>Admin access required.</p>");
}

/**
 * Approve pending deposit
 */
function approveDeposit($pendingId, $amount, $adminId = 1) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Get pending deposit
        $stmt = $conn->prepare("SELECT * FROM pending_deposits WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("i", $pendingId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            return ['success' => false, 'message' => 'Deposit not found or already processed'];
        }
        
        $deposit = $result->fetch_assoc();
        
        // Update user wallet
        $stmt = $conn->prepare("UPDATE wallets SET balance = balance + ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("di", $amount, $deposit['user_id']);
        $stmt->execute();
        
        // Record transaction
        $meta = json_encode([
            'payment_method' => 'telebirr_transfer',
            'description' => 'telebirr_transfer deposit from ' . $deposit['sender_phone'],
            'admin_approved' => true,
            'admin_id' => $adminId,
            'pending_id' => $pendingId,
            'original_amount' => $deposit['amount']
        ]);
        
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, type, amount, status, reference_code, meta_json, created_at) 
            VALUES (?, 'deposit', ?, 'completed', ?, ?, NOW())
        ");
        $stmt->bind_param("idss", $deposit['user_id'], $amount, $deposit['transaction_id'], $meta);
        $stmt->execute();
        
        // Update pending deposit
        $stmt = $conn->prepare("
            UPDATE pending_deposits 
            SET status = 'completed', amount = ?, processed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("di", $amount, $pendingId);
        $stmt->execute();
        
        $conn->commit();
        
        return ['success' => true, 'message' => 'Deposit approved successfully!'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Get pending deposits
 */
function getPendingDeposits() {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT pd.*, u.username, u.email 
        FROM pending_deposits pd 
        LEFT JOIN users u ON pd.user_id = u.id 
        WHERE pd.status = 'pending' 
        ORDER BY pd.created_at DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deposits = [];
    while ($row = $result->fetch_assoc()) {
        $deposits[] = $row;
    }
    
    return $deposits;
}

// Handle approval
if ($_POST['action'] == 'approve') {
    $pendingId = intval($_POST['pending_id']);
    $amount = floatval($_POST['amount']);
    
    $result = approveDeposit($pendingId, $amount);
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
}

// Handle rejection
if ($_POST['action'] == 'reject') {
    $pendingId = intval($_POST['pending_id']);
    
    $stmt = $conn->prepare("UPDATE pending_deposits SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $pendingId);
    $stmt->execute();
    
    $success = "Deposit rejected successfully!";
}

$pendingDeposits = getPendingDeposits();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Approve Deposits</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; text-align: center; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        .actions { display: flex; gap: 10px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; }
        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .btn:hover { opacity: 0.8; }
        .empty { text-align: center; color: #666; padding: 40px; }
        .stats { display: flex; gap: 20px; margin: 20px 0; }
        .stat { background: #f8f9fa; padding: 15px; border-radius: 4px; text-align: center; }
        .stat-number { font-size: 24px; font-weight: bold; color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏦 Admin - Deposit Approval</h1>
        
        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats">
            <div class="stat">
                <div class="stat-number"><?php echo count($pendingDeposits); ?></div>
                <div>Pending Deposits</div>
            </div>
        </div>
        
        <h2>📋 Pending Deposits</h2>
        
        <?php if (empty($pendingDeposits)): ?>
            <div class="empty">No pending deposits to approve.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>User</th>
                        <th>Amount</th>
                        <th>Sender Phone</th>
                        <th>Receiver</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingDeposits as $deposit): ?>
                        <tr>
                            <td><strong><?php echo $deposit['transaction_id']; ?></strong></td>
                            <td><?php echo $deposit['username'] ?: 'User ' . $deposit['user_id']; ?></td>
                            <td>ETB <?php echo number_format($deposit['amount'], 2); ?></td>
                            <td><?php echo $deposit['sender_phone']; ?></td>
                            <td><?php echo $deposit['receiver_phone']; ?></td>
                            <td><?php echo date('M j, Y H:i', strtotime($deposit['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="pending_id" value="<?php echo $deposit['id']; ?>">
                                    <input type="number" name="amount" value="<?php echo $deposit['amount']; ?>" step="0.01" style="width: 80px; padding: 4px;">
                                    <button type="submit" class="btn btn-approve">✓ Approve</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="pending_id" value="<?php echo $deposit['id']; ?>">
                                    <button type="submit" class="btn btn-reject" onclick="return confirm('Reject this deposit?')">✗ Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #e9ecef; border-radius: 4px;">
            <h3>📝 Instructions</h3>
            <ol>
                <li>Verify the transaction in your TeleBirr app/merchant dashboard</li>
                <li>Check the transaction amount matches what user sent</li>
                <li>Confirm money was sent to correct receiver (0924****29)</li>
                <li>Adjust amount if necessary, then click "Approve"</li>
                <li>User's wallet will be credited automatically</li>
            </ol>
        </div>
    </div>
</body>
</html>
