<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get user information
$user_query = "SELECT username, email, role FROM users WHERE id = ? AND status = 'active'";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Get wallet information
$wallet_query = "SELECT w.* FROM wallets w 
                 WHERE w.user_id = ?";
$stmt = $conn->prepare($wallet_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wallet_result = $stmt->get_result();

$wallets = [];
$total_balance = 0;
$default_currency = 'ETB';

while ($wallet = $wallet_result->fetch_assoc()) {
    $wallets[] = $wallet;
    $total_balance += $wallet['balance'];
    $default_currency = $wallet['currency'];
}

// Get recent transactions
$transactions_query = "SELECT t.*, g.name as game_name 
                       FROM transactions t 
                       LEFT JOIN game_rounds gr ON t.round_id = gr.id
                       LEFT JOIN games g ON gr.game_id = g.id
                       WHERE t.user_id = ? 
                       ORDER BY t.created_at DESC 
                       LIMIT 20";
$stmt = $conn->prepare($transactions_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactions_result = $stmt->get_result();

$transactions = [];
while ($transaction = $transactions_result->fetch_assoc()) {
    $transactions[] = $transaction;
}

// Handle deposit request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'deposit') {
        $amount = floatval($_POST['amount']);
        $currency = $_POST['currency'] ?? 'ETB';
        $payment_method = $_POST['payment_method'] ?? 'telebirr';
        
        // Validate amount
        if ($amount <= 0) {
            $error = "Deposit amount must be greater than 0";
        } elseif ($amount < 10) {
            $error = "Minimum deposit amount is 10 ETB";
        } elseif ($amount > 10000) {
            $error = "Maximum deposit amount is 10,000 ETB";
        } else {
            // Create pending transaction
            $reference_code = 'DEP-' . $user_id . '-' . time();
            $transaction_query = "INSERT INTO transactions (user_id, type, status, amount, currency, reference_code, meta_json) 
                                  VALUES (?, 'deposit', 'pending', ?, ?, ?, ?)";
            $meta_json = json_encode(['payment_method' => $payment_method, 'description' => 'Deposit request']);
            $stmt = $conn->prepare($transaction_query);
            $stmt->bind_param("idsss", $user_id, $amount, $currency, $reference_code, $meta_json);
            
            if ($stmt->execute()) {
                $success = "Deposit request submitted successfully! Reference: " . $reference_code;
            } else {
                $error = "Failed to process deposit request";
            }
        }
    }
    
    if ($_POST['action'] === 'withdraw') {
        $amount = floatval($_POST['amount']);
        $currency = $_POST['currency'] ?? 'ETB';
        $withdrawal_method = $_POST['withdrawal_method'] ?? 'bank';
        
        // Get current wallet balance for the currency
        $wallet_balance_query = "SELECT balance FROM wallets WHERE user_id = ? AND currency = ?";
        $stmt = $conn->prepare($wallet_balance_query);
        $stmt->bind_param("is", $user_id, $currency);
        $stmt->execute();
        $wallet_balance_result = $stmt->get_result();
        $wallet_balance = $wallet_balance_result->fetch_assoc();
        
        if (!$wallet_balance) {
            $error = "No wallet found for currency: " . $currency;
        } elseif ($amount <= 0) {
            $error = "Withdrawal amount must be greater than 0";
        } elseif ($amount < 50) {
            $error = "Minimum withdrawal amount is 50 ETB";
        } elseif ($amount > $wallet_balance['balance']) {
            $error = "Insufficient balance";
        } else {
            // Create pending withdrawal
            $reference_code = 'WTH-' . $user_id . '-' . time();
            $transaction_query = "INSERT INTO transactions (user_id, type, status, amount, currency, reference_code, meta_json) 
                                  VALUES (?, 'withdrawal', 'pending', ?, ?, ?, ?)";
            $meta_json = json_encode(['withdrawal_method' => $withdrawal_method, 'description' => 'Withdrawal request']);
            $stmt = $conn->prepare($transaction_query);
            $stmt->bind_param("idsss", $user_id, $amount, $currency, $reference_code, $meta_json);
            
            if ($stmt->execute()) {
                $success = "Withdrawal request submitted successfully! Reference: " . $reference_code;
            } else {
                $error = "Failed to process withdrawal request";
            }
        }
    }
}

// Get transaction statistics
$stats_query = "SELECT 
                   COUNT(CASE WHEN type = 'deposit' AND status = 'completed' THEN 1 END) as deposit_count,
                   COUNT(CASE WHEN type = 'withdrawal' AND status = 'completed' THEN 1 END) as withdrawal_count,
                   COUNT(CASE WHEN type = 'prize' AND status = 'completed' THEN 1 END) as prize_count,
                   COUNT(CASE WHEN type = 'purchase_card' AND status = 'completed' THEN 1 END) as purchase_count,
                   SUM(CASE WHEN type = 'deposit' AND status = 'completed' THEN amount ELSE 0 END) as total_deposits,
                   SUM(CASE WHEN type = 'withdrawal' AND status = 'completed' THEN amount ELSE 0 END) as total_withdrawals,
                   SUM(CASE WHEN type = 'prize' AND status = 'completed' THEN amount ELSE 0 END) as total_winnings,
                   SUM(CASE WHEN type = 'purchase_card' AND status = 'completed' THEN amount ELSE 0 END) as total_spent
                FROM transactions WHERE user_id = ?";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats_result = $stmt->get_result();
$stats = $stats_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wallet - NetSa Bingo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #8b5cf6;
            --secondary-color: #3b82f6;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-bg: #1f2937;
            --light-bg: #f9fafb;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .wallet-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            margin: 20px auto;
            max-width: 1200px;
            overflow: hidden;
        }

        .wallet-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
        }

        .balance-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }

        .balance-card:hover {
            transform: translateY(-5px);
        }

        .balance-amount {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 10px 0;
        }

        .wallet-tabs .nav-link {
            color: var(--primary-color);
            border: none;
            background: transparent;
            font-weight: 600;
            padding: 12px 24px;
            margin: 0 5px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .wallet-tabs .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        .wallet-tabs .nav-link:hover {
            background: rgba(139, 92, 246, 0.1);
        }

        .transaction-item {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .transaction-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .transaction-item.deposit {
            border-left-color: var(--success-color);
        }

        .transaction-item.withdrawal {
            border-left-color: var(--warning-color);
        }

        .transaction-item.prize {
            border-left-color: var(--primary-color);
        }

        .transaction-item.purchase_card {
            border-left-color: var(--danger-color);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-completed {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success-color);
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .action-btn {
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 12px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(139, 92, 246, 0.25);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        @media (max-width: 768px) {
            .wallet-container {
                margin: 10px;
                border-radius: 15px;
            }

            .balance-amount {
                font-size: 2rem;
            }

            .wallet-header {
                padding: 20px;
            }

            .action-btn {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="wallet-container">
            <div class="wallet-header">
                <h1 class="mb-3">
                    <i class="fas fa-wallet me-3"></i>My Wallet
                </h1>
                <p class="mb-0">Welcome back, <strong><?php echo htmlspecialchars($user['username']); ?></strong></p>
            </div>

            <div class="p-4">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Balance Overview -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="balance-card fade-in">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-2">Total Balance</h5>
                                    <div class="balance-amount">
                                        <?php echo number_format($total_balance, 2); ?> <?php echo htmlspecialchars($default_currency); ?>
                                    </div>
                                    <small class="opacity-75">
                                        <i class="fas fa-clock me-1"></i>
                                        Last updated: Just now
                                    </small>
                                </div>
                                <div class="text-end">
                                    <i class="fas fa-coins" style="font-size: 3rem; opacity: 0.7;"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Currency Breakdown -->
                        <?php if (count($wallets) > 1): ?>
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-body">
                                    <h6 class="card-title mb-3">
                                        <i class="fas fa-exchange-alt me-2"></i>Currency Breakdown
                                    </h6>
                                    <div class="row">
                                        <?php foreach ($wallets as $wallet): ?>
                                            <div class="col-md-6 mb-2">
                                                <div class="d-flex justify-content-between">
                                                    <span><?php echo htmlspecialchars($wallet['currency']); ?></span>
                                                    <strong><?php echo number_format($wallet['balance'], 2); ?></strong>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-lg-4">
                        <div class="d-grid gap-2">
                            <button class="btn btn-success action-btn" data-bs-toggle="modal" data-bs-target="#depositModal">
                                <i class="fas fa-plus-circle me-2"></i>Deposit Funds
                            </button>
                            <button class="btn btn-warning action-btn" data-bs-toggle="modal" data-bs-target="#withdrawModal">
                                <i class="fas fa-minus-circle me-2"></i>Withdraw Funds
                            </button>
                            <a href="history.php" class="btn btn-outline-primary action-btn">
                                <i class="fas fa-history me-2"></i>Full History
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon text-success">
                                <i class="fas fa-arrow-down"></i>
                            </div>
                            <h6 class="text-muted">Deposits</h6>
                            <h4 class="mb-1"><?php echo $stats['deposit_count']; ?></h4>
                            <small class="text-success"><?php echo number_format($stats['total_deposits'], 2); ?> ETB</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                            <h6 class="text-muted">Withdrawals</h6>
                            <h4 class="mb-1"><?php echo $stats['withdrawal_count']; ?></h4>
                            <small class="text-warning"><?php echo number_format($stats['total_withdrawals'], 2); ?> ETB</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <h6 class="text-muted">Winnings</h6>
                            <h4 class="mb-1"><?php echo $stats['prize_count']; ?></h4>
                            <small class="text-primary"><?php echo number_format($stats['total_winnings'], 2); ?> ETB</small>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon text-danger">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h6 class="text-muted">Cards Bought</h6>
                            <h4 class="mb-1"><?php echo $stats['purchase_count']; ?></h4>
                            <small class="text-danger"><?php echo number_format($stats['total_spent'], 2); ?> ETB</small>
                        </div>
                    </div>
                </div>

                <!-- Transactions -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Recent Transactions
                            </h5>
                            <small class="text-muted">Last 20 transactions</small>
                        </div>

                        <div class="loading-spinner">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>

                        <div class="transactions-list">
                            <?php if (empty($transactions)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No transactions found</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <div class="transaction-item <?php echo htmlspecialchars($transaction['type']); ?> fade-in">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <?php
                                                        $icon = 'fas fa-exchange-alt';
                                                        $icon_color = 'text-primary';
                                                        switch ($transaction['type']) {
                                                            case 'deposit':
                                                                $icon = 'fas fa-arrow-down';
                                                                $icon_color = 'text-success';
                                                                break;
                                                            case 'withdrawal':
                                                                $icon = 'fas fa-arrow-up';
                                                                $icon_color = 'text-warning';
                                                                break;
                                                            case 'prize':
                                                                $icon = 'fas fa-trophy';
                                                                $icon_color = 'text-primary';
                                                                break;
                                                            case 'purchase_card':
                                                                $icon = 'fas fa-ticket-alt';
                                                                $icon_color = 'text-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <i class="<?php echo $icon; ?> <?php echo $icon_color; ?> fa-lg"></i>
                                                    </div>
                                                    <div>
                                                        <strong class="text-capitalize"><?php echo htmlspecialchars($transaction['type']); ?></strong>
                                                        <?php if (!empty($transaction['game_name'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($transaction['game_name']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="text-end">
                                                    <strong class="<?php echo ($transaction['type'] === 'deposit' || $transaction['type'] === 'prize') ? 'text-success' : 'text-danger'; ?>">
                                                        <?php echo ($transaction['type'] === 'deposit' || $transaction['type'] === 'prize') ? '+' : '-'; ?>
                                                        <?php echo number_format($transaction['amount'], 2); ?> <?php echo htmlspecialchars($transaction['currency']); ?>
                                                    </strong>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="status-badge status-<?php echo htmlspecialchars($transaction['status']); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($transaction['status'])); ?>
                                                    </span>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, H:i', strtotime($transaction['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if (!empty($transaction['reference_code'])): ?>
                                            <div class="mt-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-receipt me-1"></i>
                                                    Ref: <?php echo htmlspecialchars($transaction['reference_code']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Deposit Modal -->
    <div class="modal fade" id="depositModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle text-success me-2"></i>Deposit Funds
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="deposit">
                        
                        <div class="mb-3">
                            <label for="deposit_amount" class="form-label">Amount (ETB)</label>
                            <input type="number" class="form-control" id="deposit_amount" name="amount" 
                                   min="10" max="10000" step="0.01" required>
                            <div class="form-text">Minimum: 10 ETB, Maximum: 10,000 ETB</div>
                        </div>

                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Payment Method</label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="telebirr">Telebirr</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="mobile">Mobile Banking</option>
                            </select>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Deposits are typically processed within 5-10 minutes during business hours.
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Submit Deposit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Withdraw Modal -->
    <div class="modal fade" id="withdrawModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title">
                        <i class="fas fa-minus-circle text-warning me-2"></i>Withdraw Funds
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="withdraw">
                        
                        <div class="mb-3">
                            <label for="withdraw_amount" class="form-label">Amount (ETB)</label>
                            <input type="number" class="form-control" id="withdraw_amount" name="amount" 
                                   min="50" max="<?php echo $total_balance; ?>" step="0.01" required>
                            <div class="form-text">Minimum: 50 ETB, Available: <?php echo number_format($total_balance, 2); ?> ETB</div>
                        </div>

                        <div class="mb-3">
                            <label for="withdrawal_method" class="form-label">Withdrawal Method</label>
                            <select class="form-select" id="withdrawal_method" name="withdrawal_method" required>
                                <option value="bank">Bank Transfer</option>
                                <option value="telebirr">Telebirr</option>
                                <option value="mobile">Mobile Banking</option>
                            </select>
                        </div>

                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Withdrawals are processed within 24-48 hours. A small processing fee may apply.
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-check me-2"></i>Submit Withdrawal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh balance every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);

        // Format currency inputs
        document.getElementById('deposit_amount').addEventListener('input', function(e) {
            if (e.target.value < 10) e.target.value = 10;
            if (e.target.value > 10000) e.target.value = 10000;
        });

        document.getElementById('withdraw_amount').addEventListener('input', function(e) {
            const maxBalance = <?php echo $total_balance; ?>;
            if (e.target.value < 50) e.target.value = 50;
            if (e.target.value > maxBalance) e.target.value = maxBalance;
        });

        // Add loading states
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            });
        });
    </script>
</body>
</html>
