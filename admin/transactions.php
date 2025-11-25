<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/activity_tracker.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_transaction':
                    $transactionData = [
                        'user_id' => intval($_POST['user_id'] ?? 0),
                        'type' => $_POST['type'] ?? 'adjustment',
                        'amount' => floatval($_POST['amount'] ?? 0),
                        'currency' => $_POST['currency'] ?? 'ETB',
                        'status' => $_POST['status'] ?? 'completed',
                        'reference_code' => $_POST['reference_code'] ?? '',
                        'meta_json' => $_POST['meta_json'] ?? ''
                    ];
                    
                    if ($transactionData['user_id'] <= 0 || $transactionData['amount'] <= 0) {
                        echo json_encode(['success' => false, 'message' => 'User and amount are required']);
                        break;
                    }
                    
                    $transactionId = createTransaction($transactionData);
                    if ($transactionId) {
                        echo json_encode(['success' => true, 'message' => 'Transaction created successfully', 'transaction_id' => $transactionId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create transaction']);
                    }
                    break;
                    
                case 'update_transaction':
                    $transactionId = intval($_POST['transaction_id'] ?? 0);
                    $transactionData = [
                        'status' => $_POST['status'] ?? 'completed',
                        'amount' => floatval($_POST['amount'] ?? 0),
                        'currency' => $_POST['currency'] ?? 'ETB'
                    ];
                    
                    if ($transactionId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
                        break;
                    }
                    
                    if (updateTransaction($transactionId, $transactionData)) {
                        echo json_encode(['success' => true, 'message' => 'Transaction updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update transaction']);
                    }
                    break;
                    
                case 'delete_transaction':
                    $transactionId = intval($_POST['transaction_id'] ?? 0);
                    if ($transactionId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid transaction ID']);
                        break;
                    }
                    
                    if (deleteTransaction($transactionId)) {
                        echo json_encode(['success' => true, 'message' => 'Transaction deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete transaction']);
                    }
                    break;
                    
                case 'process_refund':
                    $transactionId = intval($_POST['transaction_id'] ?? 0);
                    $refundAmount = floatval($_POST['refund_amount'] ?? 0);
                    $reason = $_POST['reason'] ?? '';
                    
                    if ($transactionId <= 0 || $refundAmount <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Transaction ID and refund amount are required']);
                        break;
                    }
                    
                    if (processRefund($transactionId, $refundAmount, $reason)) {
                        echo json_encode(['success' => true, 'message' => 'Refund processed successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to process refund']);
                    }
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get transactions for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';

try {
    $transactions = getAllTransactionsAdmin($page, $limit, ['status' => $status, 'type' => $type, 'user_id' => $userId, 'search' => $search]);
    $totalTransactions = getTransactionsCountAdmin(['status' => $status, 'type' => $type, 'user_id' => $userId, 'search' => $search]);
    $pagination = getPaginationData($page, $limit, $totalTransactions);
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $transactions = [];
    $totalTransactions = 0;
    $pagination = getPaginationData(1, 20, 0);
}

// Additional functions
function getAllTransactionsAdmin(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $transactions = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT t.*, u.username, u.email, g.name as game_name, c.serial as card_serial
            FROM transactions t 
            LEFT JOIN users u ON t.user_id = u.id 
            LEFT JOIN games g ON t.round_id = g.id
            LEFT JOIN cards c ON t.card_id = c.id
        ";
        
        $conditions = [];
        $params = [];
        $types = '';
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $conditions[] = "t.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $conditions[] = "t.type = ?";
            $params[] = $filters['type'];
            $types .= 's';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $conditions[] = "t.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR t.reference_code LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all transactions error: " . $e->getMessage());
    }
    
    return $transactions;
}

function getTransactionsCountAdmin(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM transactions t";
        $params = [];
        $types = '';
        
        $conditions = [];
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $conditions[] = "t.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $conditions[] = "t.type = ?";
            $params[] = $filters['type'];
            $types .= 's';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $conditions[] = "t.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " LEFT JOIN users u ON t.user_id = u.id";
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR t.reference_code LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get transactions count error: " . $e->getMessage());
        return 0;
    }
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

function createTransaction(array $transactionData): ?int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO transactions (
                user_id, type, status, amount, currency, reference_code, meta_json, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param(
            "sssdsss",
            $transactionData['user_id'],
            $transactionData['type'],
            $transactionData['status'],
            $transactionData['amount'],
            $transactionData['currency'],
            $transactionData['reference_code'],
            $transactionData['meta_json']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Create transaction error: " . $e->getMessage());
    }
    
    return null;
}

function updateTransaction(int $transactionId, array $transactionData): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE transactions SET 
                status = ?, amount = ?, currency = ?, meta_json = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("sdssi", $transactionData['status'], $transactionData['amount'], $transactionData['currency'], $transactionData['meta_json'], $transactionId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update transaction error: " . $e->getMessage());
        return false;
    }
}

function deleteTransaction(int $transactionId): bool {
    $conn = getConnection();
    
    try {
        // Check if transaction can be deleted (only pending or failed transactions)
        $stmt = $conn->prepare("SELECT status FROM transactions WHERE id = ?");
        $stmt->bind_param("i", $transactionId);
        $stmt->execute();
        $result = $stmt->get_result();
        $transaction = $result->fetch_assoc();
        
        if (!$transaction) {
            return false;
        }
        
        if ($transaction['status'] === 'completed') {
            // Soft delete completed transactions
            $stmt = $conn->prepare("UPDATE transactions SET status = 'deleted' WHERE id = ?");
            $stmt->bind_param("i", $transactionId);
            return $stmt->execute();
        }
        
        // Hard delete pending/failed transactions
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
        $stmt->bind_param("i", $transactionId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete transaction error: " . $e->getMessage());
        return false;
    }
}

function processRefund(int $transactionId, float $refundAmount, string $reason): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get original transaction
        $stmt = $conn->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->bind_param("i", $transactionId);
        $stmt->execute();
        $result = $stmt->get_result();
        $originalTransaction = $result->fetch_assoc();
        
        if (!$originalTransaction) {
            $conn->rollback();
            return false;
        }
        
        // Create refund transaction
        $refundData = [
            'user_id' => $originalTransaction['user_id'],
            'type' => 'refund',
            'amount' => $refundAmount,
            'currency' => $originalTransaction['currency'],
            'status' => 'completed',
            'reference_code' => 'REFUND-' . $originalTransaction['reference_code'],
            'meta_json' => json_encode([
                'original_transaction_id' => $transactionId,
                'reason' => $reason
            ])
        ];
        
        $refundId = createTransaction($refundData);
        
        if ($refundId) {
            // Update user wallet
            updateUserWallet($originalTransaction['user_id'], $refundAmount, 'credit');
            
            $conn->commit();
            return true;
        }
        
        $conn->rollback();
        return false;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Process refund error: " . $e->getMessage());
        return false;
    }
}

function getTransactionStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_transactions' => 0,
        'completed_transactions' => 0,
        'pending_transactions' => 0,
        'total_volume' => 0,
        'today_transactions' => 0
    ];
    
    try {
        // Total transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_transactions'] = $result->fetch_assoc()['total'];
        }
        
        // Completed transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as completed FROM transactions WHERE status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['completed_transactions'] = $result->fetch_assoc()['completed'];
        }
        
        // Pending transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM transactions WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['pending_transactions'] = $result->fetch_assoc()['pending'];
        }
        
        // Total volume
        $stmt = $conn->prepare("SELECT SUM(amount) as volume FROM transactions WHERE status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_volume'] = $result->fetch_assoc()['volume'] ?? 0;
        }
        
        // Today's transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM transactions WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['today_transactions'] = $result->fetch_assoc()['today'];
        }
        
    } catch (Exception $e) {
        error_log("Get transaction statistics error: " . $e->getMessage());
    }
    
    return $stats;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Management - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: 70px;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-input {
            min-width: 300px;
        }

        .transactions-table {
            width: 100%;
            border-collapse: collapse;
        }

        .transactions-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .transactions-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .transactions-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .status-badge.completed { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.failed { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .status-badge.cancelled { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

        .type-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .type-badge.deposit { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .type-badge.withdrawal { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .type-badge.purchase_card { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .type-badge.prize { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .type-badge.fee { background: rgba(107, 114, 128, 0.1); color: #6b7280; }
        .type-badge.refund { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .type-badge.adjustment { background: rgba(139, 92, 246, 0.1); color: var(--secondary-color); }

        .amount {
            font-weight: 600;
        }

        .amount.positive { color: var(--success-color); }
        .amount.negative { color: var(--danger-color); }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.375rem 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .btn-view { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .btn-edit { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .btn-refund { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
            .search-input { min-width: 250px; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            .card-header { flex-direction: column; align-items: stretch; }
            .search-filters { flex-direction: column; }
            .search-input { min-width: 100%; }
            .transactions-table { font-size: 0.875rem; }
            .action-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Transaction Management</h1>
            <p class="text-muted">Manage and monitor all financial transactions on the platform</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php $stats = getTransactionStatistics(); ?>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_transactions']); ?></div>
                <div class="stat-label">Total Transactions</div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['completed_transactions']); ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['pending_transactions']); ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['total_volume']); ?></div>
                <div class="stat-label">Total Volume</div>
            </div>
            <div class="stat-card primary">
                <div class="stat-icon primary">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['today_transactions']); ?></div>
                <div class="stat-label">Today's Transactions</div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">All Transactions</h5>
                <div class="search-filters">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control search-input" placeholder="Search transactions..." value="<?php echo htmlspecialchars($search); ?>">
                        <select name="status" class="form-select">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <select name="type" class="form-select">
                            <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="deposit" <?php echo $type === 'deposit' ? 'selected' : ''; ?>>Deposit</option>
                            <option value="withdrawal" <?php echo $type === 'withdrawal' ? 'selected' : ''; ?>>Withdrawal</option>
                            <option value="purchase_card" <?php echo $type === 'purchase_card' ? 'selected' : ''; ?>>Card Purchase</option>
                            <option value="prize" <?php echo $type === 'prize' ? 'selected' : ''; ?>>Prize</option>
                            <option value="fee" <?php echo $type === 'fee' ? 'selected' : ''; ?>>Fee</option>
                            <option value="refund" <?php echo $type === 'refund' ? 'selected' : ''; ?>>Refund</option>
                            <option value="adjustment" <?php echo $type === 'adjustment' ? 'selected' : ''; ?>>Adjustment</option>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                    <button class="btn btn-success" onclick="openCreateTransactionModal()">
                        <i class="fas fa-plus"></i> Add Transaction
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Reference</th>
                            <th>Game/Card</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($transactions)): ?>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td>#<?php echo $transaction['id']; ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($transaction['username']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($transaction['email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="type-badge <?php echo $transaction['type']; ?>">
                                            <?php echo str_replace('_', ' ', $transaction['type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="amount <?php echo in_array($transaction['type'], ['deposit', 'prize', 'refund']) ? 'positive' : 'negative'; ?>">
                                            <?php echo in_array($transaction['type'], ['deposit', 'prize', 'refund']) ? '+' : '-'; ?>
                                            <?php echo formatCurrency($transaction['amount']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($transaction['reference_code'] ?? 'N/A'); ?></code>
                                    </td>
                                    <td>
                                        <div>
                                            <?php if ($transaction['game_name']): ?>
                                                <strong><?php echo htmlspecialchars($transaction['game_name']); ?></strong>
                                                <br>
                                                <small class="text-muted">Game</small>
                                            <?php elseif ($transaction['card_serial']): ?>
                                                <strong><?php echo htmlspecialchars($transaction['card_serial']); ?></strong>
                                                <br>
                                                <small class="text-muted">Card</small>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M j, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewTransaction(<?php echo $transaction['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" onclick="editTransaction(<?php echo $transaction['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($transaction['status'] === 'completed' && in_array($transaction['type'], ['purchase_card', 'deposit'])): ?>
                                                <button class="btn-action btn-refund" onclick="processRefund(<?php echo $transaction['id']; ?>)" title="Refund">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn-action btn-delete" onclick="deleteTransaction(<?php echo $transaction['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No transactions found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create/Edit Transaction Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalTitle">Create New Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="transactionForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="userId" class="form-label">User</label>
                                <select class="form-select" id="userId" name="user_id" required>
                                    <option value="">Select User</option>
                                    <?php
                                    $users = getAllUsersAdvanced(1, 1000);
                                    foreach ($users as $user) {
                                        echo "<option value='{$user['id']}'>" . htmlspecialchars($user['username']) . " - " . htmlspecialchars($user['email']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="transactionType" class="form-label">Transaction Type</label>
                                <select class="form-select" id="transactionType" name="type" required>
                                    <option value="adjustment">Adjustment</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="withdrawal">Withdrawal</option>
                                    <option value="prize">Prize</option>
                                    <option value="refund">Refund</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label">Amount (ETB)</label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency" name="currency" required>
                                    <option value="ETB">ETB</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="completed">Completed</option>
                                    <option value="pending">Pending</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="referenceCode" class="form-label">Reference Code</label>
                                <input type="text" class="form-control" id="referenceCode" name="reference_code" placeholder="Optional">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="metaJson" class="form-label">Meta Data (JSON)</label>
                            <textarea class="form-control" id="metaJson" name="meta_json" rows="3" placeholder='{"key": "value"}'></textarea>
                            <small class="text-muted">Optional JSON metadata</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Transaction
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Transaction Modal -->
    <div class="modal fade" id="viewTransactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transaction Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewTransactionContent">
                    <!-- Transaction details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Refund Modal -->
    <div class="modal fade" id="refundModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Process Refund</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="refundForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="refundAmount" class="form-label">Refund Amount (ETB)</label>
                            <input type="number" class="form-control" id="refundAmount" name="refund_amount" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="refundReason" class="form-label">Reason</label>
                            <textarea class="form-control" id="refundReason" name="reason" rows="3" placeholder="Enter reason for refund" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-undo"></i> Process Refund
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentTransactionId = null;
        let transactionModal = null;
        let viewTransactionModal = null;
        let refundModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
            viewTransactionModal = new bootstrap.Modal(document.getElementById('viewTransactionModal'));
            refundModal = new bootstrap.Modal(document.getElementById('refundModal'));
            
            // Handle transaction form submission
            document.getElementById('transactionForm').addEventListener('submit', handleTransactionSubmit);
            
            // Handle refund form submission
            document.getElementById('refundForm').addEventListener('submit', handleRefundSubmit);
        });

        function openCreateTransactionModal() {
            currentTransactionId = null;
            document.getElementById('transactionModalTitle').textContent = 'Create New Transaction';
            document.getElementById('transactionForm').reset();
            transactionModal.show();
        }

        function editTransaction(transactionId) {
            currentTransactionId = transactionId;
            document.getElementById('transactionModalTitle').textContent = 'Edit Transaction';
            
            // Load transaction data
            fetch(`ajax/get_transaction.php?id=${transactionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const transaction = data.transaction;
                        document.getElementById('userId').value = transaction.user_id;
                        document.getElementById('transactionType').value = transaction.type;
                        document.getElementById('amount').value = transaction.amount;
                        document.getElementById('currency').value = transaction.currency;
                        document.getElementById('status').value = transaction.status;
                        document.getElementById('referenceCode').value = transaction.reference_code || '';
                        document.getElementById('metaJson').value = transaction.meta_json || '';
                        transactionModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load transaction data', 'error');
                });
        }

        function viewTransaction(transactionId) {
            fetch(`ajax/get_transaction.php?id=${transactionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const transaction = data.transaction;
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> #${transaction.id}</p>
                                    <p><strong>Type:</strong> ${transaction.type.replace('_', ' ')}</p>
                                    <p><strong>Amount:</strong> ${formatCurrency(transaction.amount)}</p>
                                    <p><strong>Status:</strong> <span class="status-badge ${transaction.status}">${transaction.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>User Information</h6>
                                    <p><strong>User:</strong> ${transaction.username}</p>
                                    <p><strong>Email:</strong> ${transaction.email}</p>
                                    <p><strong>Currency:</strong> ${transaction.currency}</p>
                                    <p><strong>Reference:</strong> <code>${transaction.reference_code || 'N/A'}</code></p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Associated Data</h6>
                                    <p><strong>Game:</strong> ${transaction.game_name || 'N/A'}</p>
                                    <p><strong>Card:</strong> ${transaction.card_serial || 'N/A'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Timestamps</h6>
                                    <p><strong>Created:</strong> ${new Date(transaction.created_at).toLocaleString()}</p>
                                </div>
                            </div>
                            ${transaction.meta_json ? `
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6>Meta Data</h6>
                                    <pre><code>${JSON.stringify(JSON.parse(transaction.meta_json), null, 2)}</code></pre>
                                </div>
                            </div>
                            ` : ''}
                        `;
                        document.getElementById('viewTransactionContent').innerHTML = content;
                        viewTransactionModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load transaction data', 'error');
                });
        }

        function processRefund(transactionId) {
            currentTransactionId = transactionId;
            document.getElementById('refundForm').reset();
            refundModal.show();
        }

        function deleteTransaction(transactionId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('transactions.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_transaction&transaction_id=${transactionId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete transaction', 'error');
                    });
                }
            });
        }

        function handleTransactionSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const action = currentTransactionId ? 'update_transaction' : 'create_transaction';
            
            if (currentTransactionId) {
                formData.append('action', action);
                formData.append('transaction_id', currentTransactionId);
            } else {
                formData.append('action', action);
            }
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('transactions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    transactionModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save transaction', 'error');
            });
        }

        function handleRefundSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'process_refund');
            formData.append('transaction_id', currentTransactionId);
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('transactions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    refundModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to process refund', 'error');
            });
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-ET', {
                style: 'currency',
                currency: 'ETB'
            }).format(amount);
        }

        // Handle sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('mainContent');
        
        function updateMainContentMargin() {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.classList.add('sidebar-collapsed');
            } else {
                mainContent.classList.remove('sidebar-collapsed');
            }
        }

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();
    </script>
</body>
</html>
