<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Set Content Security Policy to allow CDN scripts and styles
header("Content-Security-Policy: script-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://telegram.org https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net;");

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'get_wallet':
                    $walletId = intval($_POST['wallet_id'] ?? 0);
                    if ($walletId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid wallet ID']);
                        break;
                    }
                    
                    $wallet = getWalletById($walletId);
                    if ($wallet) {
                        echo json_encode(['success' => true, 'wallet' => $wallet]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Wallet not found']);
                    }
                    break;
                    
                case 'update_wallet_balance':
                    $walletId = intval($_POST['wallet_id'] ?? 0);
                    $amount = floatval($_POST['amount'] ?? 0);
                    $type = $_POST['type'] ?? 'credit';
                    $reason = trim($_POST['reason'] ?? '');
                    
                    if ($walletId <= 0 || $amount <= 0 || empty($reason)) {
                        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
                        break;
                    }
                    
                    if (updateWalletBalance($walletId, $amount, $type, $reason, $currentUser['id'])) {
                        echo json_encode(['success' => true, 'message' => 'Wallet balance updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update wallet balance']);
                    }
                    break;
                    
                case 'freeze_wallet':
                    $walletId = intval($_POST['wallet_id'] ?? 0);
                    $isLocked = isset($_POST['is_frozen']) ? ($_POST['is_frozen'] === 'true' ? 1 : 0) : 0;
                    
                    if ($walletId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid wallet ID']);
                        break;
                    }
                    
                    if (toggleWalletLock($walletId, $isLocked)) {
                        $status = $isLocked ? 'locked' : 'unlocked';
                        echo json_encode(['success' => true, 'message' => "Wallet {$status} successfully"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update wallet status']);
                    }
                    break;
                    
                case 'get_wallet_transactions':
                    $walletId = intval($_POST['wallet_id'] ?? 0);
                    $page = intval($_POST['page'] ?? 1);
                    $limit = intval($_POST['limit'] ?? 20);
                    
                    if ($walletId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid wallet ID']);
                        break;
                    }
                    
                    $transactions = getWalletTransactions($walletId, $page, $limit);
                    $totalTransactions = getWalletTransactionsCount($walletId);
                    $pagination = getPaginationData($page, $limit, $totalTransactions);
                    
                    echo json_encode([
                        'success' => true,
                        'transactions' => $transactions,
                        'pagination' => $pagination
                    ]);
                    break;
                    
                case 'export_wallets':
                    $csv = exportWalletsToCSV();
                    $filename = 'wallets_export_' . date('Y-m-d_H-i-s') . '.csv';
                    
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    header('Cache-Control: no-cache, must-revalidate');
                    header('Expires: 0');
                    
                    echo $csv;
                    exit;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get wallets for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

try {
    $wallets = getAllWallets($page, $limit, $status, $search);
    $totalWallets = getWalletsCount($status, $search);
    $pagination = getPaginationData($page, $limit, $totalWallets);
    
    // Get wallet statistics
    $stats = getWalletStatistics();
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $wallets = [];
    $totalWallets = 0;
    $pagination = getPaginationData(1, 20, 0);
    $stats = [
        'total_wallets' => 0,
        'active_wallets' => 0,
        'locked_wallets' => 0,
        'total_balance' => 0,
        'total_transactions' => 0
    ];
}

// Helper functions
function getAllWallets(int $page = 1, int $limit = 20, string $status = 'all', string $search = ''): array {
    $conn = getConnection();
    $wallets = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT w.*, u.username, u.email, u.role as user_role,
                   COUNT(t.id) as transaction_count
            FROM wallets w 
            LEFT JOIN users u ON w.user_id = u.id
            LEFT JOIN transactions t ON w.id = t.wallet_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND w.is_locked = ?";
            $params[] = $status === 'locked' ? 1 : 0;
            $types .= 'i';
        }
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR w.currency LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $sql .= " GROUP BY w.id ORDER BY w.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $wallets[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all wallets error: " . $e->getMessage());
    }
    
    return $wallets;
}

function getWalletsCount(string $status = 'all', string $search = ''): int {
    $conn = getConnection();
    
    try {
        $sql = "
            SELECT COUNT(DISTINCT w.id) as count 
            FROM wallets w 
            LEFT JOIN users u ON w.user_id = u.id
            WHERE 1=1
        ";
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND w.is_locked = ?";
            $params[] = $status === 'locked' ? 1 : 0;
            $types .= 'i';
        }
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR w.currency LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get wallets count error: " . $e->getMessage());
        return 0;
    }
}

function getWalletById(int $walletId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT w.*, u.username, u.email, u.role as user_role
            FROM wallets w 
            LEFT JOIN users u ON w.user_id = u.id
            WHERE w.id = ?
        ");
        $stmt->bind_param("i", $walletId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return $row;
        }
        
    } catch (Exception $e) {
        error_log("Get wallet by ID error: " . $e->getMessage());
    }
    
    return null;
}

function updateWalletBalance(int $walletId, float $amount, string $type, string $reason, int $adminId): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get current balance
        $stmt = $conn->prepare("SELECT balance FROM wallets WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $walletId);
        $stmt->execute();
        $result = $stmt->get_result();
        $wallet = $result->fetch_assoc();
        
        if (!$wallet) {
            $conn->rollback();
            return false;
        }
        
        $currentBalance = floatval($wallet['balance']);
        $newBalance = $type === 'credit' ? $currentBalance + $amount : $currentBalance - $amount;
        
        if ($newBalance < 0) {
            $conn->rollback();
            return false;
        }
        
        // Update wallet balance
        $stmt = $conn->prepare("UPDATE wallets SET balance = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("di", $newBalance, $walletId);
        $stmt->execute();
        
        // Create transaction record
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, wallet_id, type, status, amount, currency, reference_code, meta_json, created_at)
            SELECT w.user_id, ?, 'adjustment', 'completed', ?, w.currency, ?, ?, NOW()
            FROM wallets w WHERE w.id = ?
        ");
        $referenceCode = 'ADJUST-' . strtoupper(uniqid());
        $meta = json_encode(['reason' => $reason, 'admin_id' => $adminId, 'previous_balance' => $currentBalance]);
        $stmt->bind_param("idssi", $walletId, $amount, $referenceCode, $meta, $walletId);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update wallet balance error: " . $e->getMessage());
        return false;
    }
}

function toggleWalletLock(int $walletId, int $isLocked): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("UPDATE wallets SET is_locked = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $isLocked, $walletId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Toggle wallet lock error: " . $e->getMessage());
        return false;
    }
}

function getWalletTransactions(int $walletId, int $page = 1, int $limit = 20): array {
    $conn = getConnection();
    $transactions = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $stmt = $conn->prepare("
            SELECT t.*, u.username as created_by_user
            FROM transactions t
            LEFT JOIN users u ON t.user_id = u.id
            WHERE t.wallet_id = ?
            ORDER BY t.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param("iii", $walletId, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get wallet transactions error: " . $e->getMessage());
    }
    
    return $transactions;
}

function getWalletTransactionsCount(int $walletId): int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE wallet_id = ?");
        $stmt->bind_param("i", $walletId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get wallet transactions count error: " . $e->getMessage());
        return 0;
    }
}

function getWalletStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_wallets' => 0,
        'active_wallets' => 0,
        'frozen_wallets' => 0,
        'total_balance' => 0,
        'total_transactions' => 0
    ];
    
    try {
        // Total wallets
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM wallets");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_wallets'] = $result->fetch_assoc()['total'];
        }
        
        // Locked wallets
        $stmt = $conn->prepare("SELECT COUNT(*) as locked FROM wallets WHERE is_locked = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['frozen_wallets'] = $result->fetch_assoc()['locked'];
        }
        
        // Total balance
        $stmt = $conn->prepare("SELECT SUM(balance) as total FROM wallets WHERE is_locked = 0");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_balance'] = $result->fetch_assoc()['total'] ?? 0;
        }
        
        // Active wallets (with transactions in last 30 days)
        $stmt = $conn->prepare("
            SELECT COUNT(DISTINCT w.id) as active 
            FROM wallets w 
            LEFT JOIN transactions t ON w.id = t.wallet_id 
            WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['active_wallets'] = $result->fetch_assoc()['active'];
        }
        
        // Total transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_transactions'] = $result->fetch_assoc()['total'];
        }
        
    } catch (Exception $e) {
        error_log("Get wallet statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function exportWalletsToCSV(): string {
    $conn = getConnection();
    $csv = "ID,Username,Email,Currency,Balance,Status,Created At,Transaction Count\n";
    
    try {
        $stmt = $conn->prepare("
            SELECT w.*, u.username, u.email,
                   COUNT(t.id) as transaction_count
            FROM wallets w 
            LEFT JOIN users u ON w.user_id = u.id
            LEFT JOIN transactions t ON w.id = t.wallet_id
            GROUP BY w.id
            ORDER BY w.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,\"%s\",\"%s\",%s,%.2f,%s,\"%s\",%d\n",
                $row['id'],
                str_replace('"', '""', $row['username'] ?? 'N/A'),
                str_replace('"', '""', $row['email'] ?? 'N/A'),
                $row['currency'],
                $row['balance'],
                $row['is_locked'] ? 'Locked' : 'Active',
                $row['created_at'],
                $row['transaction_count']
            );
        }
        
    } catch (Exception $e) {
        error_log("Export wallets error: " . $e->getMessage());
    }
    
    return $csv;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wallet Management - NetSA Bingo Admin</title>
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://telegram.org https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net;">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            width: 250px;
            height: calc(100vh - 70px);
            background: white;
            border-right: 1px solid #e5e7eb;
            overflow-y: auto;
            z-index: 1000;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        .stat-card.info { border-left-color: var(--info-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }

        .wallets-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .wallets-table table {
            margin: 0;
        }

        .wallets-table th {
            background: var(--light-color);
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .wallets-table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid #e5e7eb;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .status-frozen {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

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
        .btn-lock { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .btn-unlock { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.2s ease;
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

        .search-form {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .modal-header {
            background: var(--light-color);
            border-bottom: 1px solid #e5e7eb;
        }

        .modal-title {
            font-weight: 600;
            color: var(--dark-color);
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-control, .form-select {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }

        .balance-positive { color: var(--success-color); font-weight: 600; }
        .balance-zero { color: var(--warning-color); font-weight: 600; }
        .balance-negative { color: var(--danger-color); font-weight: 600; }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>

    <script>
        let viewWalletModal = null;
        let editWalletModal = null;
        let currentWallet = null;

        document.addEventListener('DOMContentLoaded', function() {
            viewWalletModal = new bootstrap.Modal(document.getElementById('viewWalletModal'));
            editWalletModal = new bootstrap.Modal(document.getElementById('editWalletModal'));

            // Handle edit wallet form submission
            document.getElementById('editWalletForm').addEventListener('submit', handleEditWalletSubmit);

            // Handle amount input change for balance calculation
            document.getElementById('adjustmentAmount').addEventListener('input', calculateNewBalance);
        });

        function viewWallet(walletId) {
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_wallet&wallet_id=${walletId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentWallet = data.wallet;
                    displayWalletDetails(data.wallet);
                    viewWalletModal.show();

                    // Load transactions
                    loadWalletTransactions(walletId);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load wallet details', 'error');
            });
        }

        function displayWalletDetails(wallet) {
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Wallet Information</h6>
                        <p><strong>ID:</strong> ${wallet.id}</p>
                        <p><strong>User:</strong> ${wallet.username || 'N/A'}</p>
                        <p><strong>Email:</strong> ${wallet.email || 'N/A'}</p>
                        <p><strong>Currency:</strong> ${wallet.currency}</p>
                        <p><strong>Balance:</strong> <span class="${wallet.balance > 0 ? 'text-success' : wallet.balance < 0 ? 'text-danger' : 'text-warning'}">${formatCurrency(wallet.balance, wallet.currency)}</span></p>
                        <p><strong>Status:</strong> <span class="status-badge ${wallet.is_locked ? 'status-frozen' : 'status-active'}">${wallet.is_locked ? 'Locked' : 'Active'}</span></p>
                        <p><strong>Created:</strong> ${new Date(wallet.created_at).toLocaleString()}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Recent Transactions</h6>
                        <div id="transactionsList">
                            <div class="text-center">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('viewWalletContent').innerHTML = content;
        }

        function loadWalletTransactions(walletId) {
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_wallet_transactions&wallet_id=${walletId}&limit=5`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayTransactions(data.transactions);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('transactionsList').innerHTML = '<p class="text-muted">Failed to load transactions</p>';
            });
        }

        function displayTransactions(transactions) {
            if (transactions.length === 0) {
                document.getElementById('transactionsList').innerHTML = '<p class="text-muted">No transactions found</p>';
                return;
            }

            const html = transactions.map(transaction => `
                <div class="border-bottom pb-2 mb-2">
                    <div class="d-flex justify-content-between">
                        <strong>${transaction.type}</strong>
                        <span class="${transaction.amount > 0 ? 'text-success' : 'text-danger'}">
                            ${formatCurrency(transaction.amount, transaction.currency)}
                        </span>
                    </div>
                    <small class="text-muted">${new Date(transaction.created_at).toLocaleString()}</small>
                    ${transaction.reference_code ? `<br><small class="text-muted">Ref: ${transaction.reference_code}</small>` : ''}
                </div>
            `).join('');

            document.getElementById('transactionsList').innerHTML = html;
        }

        function editWallet(walletId) {
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_wallet&wallet_id=${walletId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentWallet = data.wallet;
                    document.getElementById('editWalletId').value = walletId;
                    document.getElementById('currentBalance').value = formatCurrency(data.wallet.balance, data.wallet.currency);
                    document.getElementById('adjustmentAmount').value = '';
                    document.getElementById('adjustmentReason').value = '';
                    document.getElementById('adjustmentType').value = 'credit';
                    updateAdjustmentLabel();
                    calculateNewBalance();
                    editWalletModal.show();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load wallet details', 'error');
            });
        }

        function updateAdjustmentLabel() {
            const type = document.getElementById('adjustmentType').value;
            const label = document.getElementById('adjustmentLabel');
            label.textContent = type === 'credit' ? 'Amount to Credit' : 'Amount to Debit';
        }

        function calculateNewBalance() {
            const currentBalance = parseFloat(currentWallet.balance);
            const amount = parseFloat(document.getElementById('adjustmentAmount').value) || 0;
            const type = document.getElementById('adjustmentType').value;
            const newBalance = type === 'credit' ? currentBalance + amount : currentBalance - amount;

            document.getElementById('newBalance').value = formatCurrency(newBalance, currentWallet.currency);
        }

        function handleEditWalletSubmit(e) {
            e.preventDefault();

            const formData = new FormData(e.target);
            const urlEncodedData = new URLSearchParams(formData).toString();

            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_wallet_balance&${urlEncodedData}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    editWalletModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update wallet balance', 'error');
            });
        }

        function toggleWalletLock(walletId, isLocked) {
            const action = isLocked ? 'lock' : 'unlock';

            Swal.fire({
                title: `Are you sure?`,
                text: `Do you want to ${action} this wallet?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: `Yes, ${action} it!`
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=freeze_wallet&wallet_id=${walletId}&is_frozen=${isLocked}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to update wallet status', 'error');
                    });
                }
            });
        }

        function exportWallets() {
            Swal.fire({
                title: 'Export Wallets',
                text: 'Do you want to export all wallets to CSV?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, export!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?action=export_wallets';
                }
            });
        }

        function formatCurrency(amount, currency = 'ETB') {
            return new Intl.NumberFormat('en-ET', {
                style: 'currency',
                currency: currency
            }).format(amount);
        }

        // Handle sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
    </script>
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Wallet Management</h1>
                    <p class="text-muted">Manage user wallets and balances</p>
                </div>
                <div>
                    <button class="btn btn-info" onclick="exportWallets()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['total_wallets']); ?></div>
                        <div class="stat-label">Total Wallets</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo number_format($stats['active_wallets']); ?></div>
                        <div class="stat-label">Active Wallets</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card warning">
                        <div class="stat-value"><?php echo number_format($stats['frozen_wallets']); ?></div>
                        <div class="stat-label">Locked Wallets</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card info">
                        <div class="stat-value"><?php echo formatCurrency($stats['total_balance']); ?></div>
                        <div class="stat-label">Total Balance</div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="search-form">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               placeholder="Username, email, or currency" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="locked" <?php echo $status === 'locked' ? 'selected' : ''; ?>>Locked</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- Wallets Table -->
            <div class="wallets-table">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Currency</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Transactions</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($wallets)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-wallet fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No wallets found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($wallets as $wallet): ?>
                                <tr>
                                    <td><?php echo $wallet['id']; ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($wallet['username'] ?? 'N/A'); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($wallet['email'] ?? 'N/A'); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($wallet['currency']); ?></td>
                                    <td>
                                        <span class="<?php 
                                            echo $wallet['balance'] > 0 ? 'balance-positive' : 
                                                 ($wallet['balance'] < 0 ? 'balance-negative' : 'balance-zero'); 
                                        ?>">
                                            <?php echo formatCurrency($wallet['balance'], $wallet['currency']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $wallet['is_locked'] ? 'status-frozen' : 'status-active'; ?>">
                                            <?php echo $wallet['is_locked'] ? 'Locked' : 'Active'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($wallet['transaction_count']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($wallet['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewWallet(<?php echo $wallet['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" onclick="editWallet(<?php echo $wallet['id']; ?>)" title="Edit Balance">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($wallet['is_locked']): ?>
                                                <button class="btn-action btn-unlock" onclick="toggleWalletLock(<?php echo $wallet['id']; ?>, false)" title="Unlock">
                                                    <i class="fas fa-lock-open"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-action btn-lock" onclick="toggleWalletLock(<?php echo $wallet['id']; ?>, true)" title="Lock">
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" 
                           class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- View Wallet Modal -->
    <div class="modal fade" id="viewWalletModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Wallet Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewWalletContent">
                    <!-- Wallet details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Wallet Modal -->
    <div class="modal fade" id="editWalletModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Wallet Balance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editWalletForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Current Balance</label>
                            <input type="text" class="form-control" id="currentBalance" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="adjustmentType" class="form-label">Adjustment Type</label>
                            <select class="form-select" id="adjustmentType" name="type" required onchange="updateAdjustmentLabel()">
                                <option value="credit">Credit (Add)</option>
                                <option value="debit">Debit (Subtract)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="adjustmentAmount" class="form-label">
                                <span id="adjustmentLabel">Amount to Credit</span>
                            </label>
                            <input type="number" class="form-control" id="adjustmentAmount" name="amount" 
                                   step="0.01" min="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="adjustmentReason" class="form-label">Reason</label>
                            <textarea class="form-control" id="adjustmentReason" name="reason" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Balance</label>
                            <input type="text" class="form-control" id="newBalance" readonly>
                        </div>
                        <input type="hidden" id="editWalletId" name="wallet_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Balance
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
