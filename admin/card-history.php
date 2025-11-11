<?php
/**
 * Card History Management Page
 * NetSA Bingo Admin Panel
 */

require_once '../config/database.php';

// Check if user is logged in as admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'get_history_details':
            $historyId = intval($_POST['history_id'] ?? 0);
            if ($historyId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid history ID']);
                break;
            }
            
            $details = getCardHistoryDetails($historyId);
            if ($details) {
                echo json_encode(['success' => true, 'data' => $details]);
            } else {
                echo json_encode(['success' => false, 'message' => 'History record not found']);
            }
            break;
            
        case 'export_history':
            $csv = exportCardHistoryToCSV();
            $filename = 'card_history_export_' . date('Y-m-d_H-i-s') . '.csv';
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: 0');
            
            echo $csv;
            exit;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
    exit;
}

// Get history records for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$gameId = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

try {
    $history = getAllCardHistory($page, $limit, ['game_id' => $gameId, 'user_id' => $userId, 'search' => $search, 'date_from' => $dateFrom, 'date_to' => $dateTo]);
    $totalHistory = getCardHistoryCount(['game_id' => $gameId, 'user_id' => $userId, 'search' => $search, 'date_from' => $dateFrom, 'date_to' => $dateTo]);
    $pagination = getPaginationData($page, $limit, $totalHistory);
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $history = [];
    $totalHistory = 0;
    $pagination = getPaginationData(1, 20, 0);
}

// Additional functions
function getAllCardHistory(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $records = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT ch.*, u.username, u.email, g.name as game_name
            FROM card_history ch
            LEFT JOIN users u ON ch.user_id = u.id
            LEFT JOIN games g ON ch.game_id = g.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $sql .= " AND ch.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND ch.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ? OR ch.serial LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'ssss';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND ch.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND ch.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        $sql .= " ORDER BY ch.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all card history error: " . $e->getMessage());
    }
    
    return $records;
}

function getCardHistoryCount(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM card_history ch LEFT JOIN users u ON ch.user_id = u.id LEFT JOIN games g ON ch.game_id = g.id WHERE 1=1";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $sql .= " AND ch.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND ch.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ? OR ch.serial LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'ssss';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND ch.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND ch.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get card history count error: " . $e->getMessage());
        return 0;
    }
}

function getCardHistoryDetails(int $historyId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT ch.*, u.username, u.email, g.name as game_name
            FROM card_history ch
            LEFT JOIN users u ON ch.user_id = u.id
            LEFT JOIN games g ON ch.game_id = g.id
            WHERE ch.id = ?
        ");
        $stmt->bind_param("i", $historyId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get card history details error: " . $e->getMessage());
        return null;
    }
}

function getCardHistoryStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_records' => 0,
        'today_records' => 0,
        'unique_cards' => 0,
        'unique_users' => 0
    ];
    
    try {
        // Total records
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM card_history");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_records'] = $result->fetch_assoc()['total'];
        }
        
        // Today's records
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM card_history WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['today_records'] = $result->fetch_assoc()['today'];
        }
        
        // Unique cards
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT card_id) as cards FROM card_history WHERE card_id IS NOT NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['unique_cards'] = $result->fetch_assoc()['cards'];
        }
        
        // Unique users
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as users FROM card_history WHERE user_id IS NOT NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['unique_users'] = $result->fetch_assoc()['users'];
        }
        
    } catch (Exception $e) {
        error_log("Get card history statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function exportCardHistoryToCSV(): string {
    $conn = getConnection();
    $csv = "ID,Game ID,Game Name,User ID,Username,Email,Card ID,Serial,Action,Previous State,New State,IP Address,User Agent,Created At\n";
    
    try {
        $stmt = $conn->prepare("
            SELECT ch.*, u.username, u.email, g.name as game_name
            FROM card_history ch
            LEFT JOIN users u ON ch.user_id = u.id
            LEFT JOIN games g ON ch.game_id = g.id
            ORDER BY ch.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,%d,%s,%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $row['id'],
                $row['game_id'],
                $row['game_name'],
                $row['user_id'],
                $row['username'],
                $row['email'],
                $row['card_id'] ?? '',
                $row['serial'] ?? '',
                $row['action'] ?? '',
                $row['previous_state'] ?? '',
                $row['new_state'] ?? '',
                $row['ip_address'] ?? '',
                str_replace(["\n", "\r", ","], [" ", " ", ";"], $row['user_agent'] ?? ''),
                $row['created_at']
            );
        }
        
    } catch (Exception $e) {
        error_log("Export card history to CSV error: " . $e->getMessage());
    }
    
    return $csv;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card History - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-bg: #f8fafc;
            --card-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-color);
        }
        
        .sidebar {
            width: 250px;
            height: 100vh;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
        }
        
        .btn-action {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .badge-action {
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="p-4 text-white">
            <h4><i class="fas fa-bingo-card me-2"></i>NetSA Bingo</h4>
            <small>Admin Panel</small>
        </div>
        
        <nav class="nav flex-column text-white p-3">
            <a href="dashboard.php" class="nav-link text-white mb-2">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a href="users.php" class="nav-link text-white mb-2">
                <i class="fas fa-users me-2"></i>Users
            </a>
            <a href="games.php" class="nav-link text-white mb-2">
                <i class="fas fa-gamepad me-2"></i>Games
            </a>
            <a href="cards.php" class="nav-link text-white mb-2">
                <i class="fas fa-id-card me-2"></i>Cards
            </a>
            <a href="card-confirmations.php" class="nav-link text-white mb-2">
                <i class="fas fa-check-circle me-2"></i>Card Confirmations
            </a>
            <a href="card-history.php" class="nav-link text-white mb-2 active">
                <i class="fas fa-history me-2"></i>Card History
            </a>
            <a href="wallets.php" class="nav-link text-white mb-2">
                <i class="fas fa-wallet me-2"></i>Wallets
            </a>
            <a href="transactions.php" class="nav-link text-white mb-2">
                <i class="fas fa-exchange-alt me-2"></i>Transactions
            </a>
            <a href="fees.php" class="nav-link text-white mb-2">
                <i class="fas fa-percentage me-2"></i>Fees
            </a>
            <a href="user-activity.php" class="nav-link text-white mb-2">
                <i class="fas fa-chart-line me-2"></i>User Activity
            </a>
            <a href="../logout.php" class="nav-link text-white mb-2">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-history me-2"></i>Card History</h2>
                <p class="text-muted">View and monitor card activity history</p>
            </div>
            <div>
                <button class="btn btn-success" onclick="exportHistory()">
                    <i class="fas fa-download me-2"></i>Export CSV
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <?php $stats = getCardHistoryStatistics(); ?>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                            <i class="fas fa-history"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['total_records']); ?></h3>
                            <p class="text-muted mb-0">Total Records</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['today_records']); ?></h3>
                            <p class="text-muted mb-0">Today's Records</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['unique_cards']); ?></h3>
                            <p class="text-muted mb-0">Unique Cards</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['unique_users']); ?></h3>
                            <p class="text-muted mb-0">Unique Users</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Game</label>
                    <select name="game_id" class="form-select">
                        <option value="0">All Games</option>
                        <?php foreach (getAllGames() as $game): ?>
                            <option value="<?php echo $game['id']; ?>" <?php echo $gameId == $game['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($game['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">User ID</label>
                    <input type="number" name="user_id" class="form-control" value="<?php echo $userId; ?>" placeholder="Enter User ID">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Username, Email, Game, Serial">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Filter
                    </button>
                    <a href="card-history.php" class="btn btn-secondary ms-2">
                        <i class="fas fa-times me-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- History Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Game</th>
                            <th>User</th>
                            <th>Card Serial</th>
                            <th>Action</th>
                            <th>State Change</th>
                            <th>IP Address</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No card history records found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($history as $record): ?>
                                <tr>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><?php echo htmlspecialchars($record['game_name'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($record['username'] ?? 'Unknown'); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($record['email'] ?? ''); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['serial'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge badge-action 
                                            <?php echo match(strtolower($record['action'] ?? '')) {
                                                'create' => 'bg-success',
                                                'update' => 'bg-warning',
                                                'delete' => 'bg-danger',
                                                'confirm' => 'bg-primary',
                                                default => 'bg-secondary'
                                            }; ?>">
                                            <?php echo ucfirst($record['action'] ?? 'Unknown'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($record['previous_state']): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($record['previous_state']); ?></span>
                                            <i class="fas fa-arrow-right mx-1"></i>
                                        <?php endif; ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($record['new_state'] ?? 'Unknown'); ?></span>
                                    </td>
                                    <td><?php echo $record['ip_address'] ?? '-'; ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($record['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewDetails(<?php echo $record['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav class="mt-3">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo !$pagination['has_prev'] ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $pagination['prev_page']; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">History Record Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function viewDetails(historyId) {
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            const content = document.getElementById('detailsContent');
            
            content.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            fetch('card-history.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_history_details&history_id=${historyId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const details = data.data;
                    content.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Record Information</h6>
                                <table class="table table-sm">
                                    <tr><td><strong>ID:</strong></td><td>${details.id}</td></tr>
                                    <tr><td><strong>Action:</strong></td><td><span class="badge bg-primary">${details.action || 'Unknown'}</span></td></tr>
                                    <tr><td><strong>Game ID:</strong></td><td>${details.game_id}</td></tr>
                                    <tr><td><strong>Game Name:</strong></td><td>${details.game_name}</td></tr>
                                    <tr><td><strong>Card ID:</strong></td><td>${details.card_id || '-'}</td></tr>
                                    <tr><td><strong>Serial:</strong></td><td>${details.serial || '-'}</td></tr>
                                    <tr><td><strong>Created At:</strong></td><td>${new Date(details.created_at).toLocaleString()}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>User Information</h6>
                                <table class="table table-sm">
                                    <tr><td><strong>User ID:</strong></td><td>${details.user_id}</td></tr>
                                    <tr><td><strong>Username:</strong></td><td>${details.username}</td></tr>
                                    <tr><td><strong>Email:</strong></td><td>${details.email}</td></tr>
                                </table>
                                
                                <h6>State Change</h6>
                                <table class="table table-sm">
                                    <tr><td><strong>Previous State:</strong></td><td>${details.previous_state || '-'}</td></tr>
                                    <tr><td><strong>New State:</strong></td><td><span class="badge bg-success">${details.new_state || '-'}</span></td></tr>
                                </table>
                            </div>
                        </div>
                        
                        <h6>Technical Details</h6>
                        <table class="table table-sm">
                            <tr><td><strong>IP Address:</strong></td><td>${details.ip_address || '-'}</td></tr>
                            <tr><td><strong>User Agent:</strong></td><td><small>${details.user_agent || '-'}</small></td></tr>
                        </table>
                        
                        ${details.metadata ? `
                            <h6>Metadata</h6>
                            <pre class="bg-light p-2 rounded">${JSON.stringify(JSON.parse(details.metadata), null, 2)}</pre>
                        ` : ''}
                    `;
                } else {
                    content.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${data.message}
                        </div>
                    `;
                }
            })
            .catch(error => {
                content.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error loading details: ${error.message}
                    </div>
                `;
            });
        }
        
        function exportHistory() {
            window.location.href = 'card-history.php?action=export_history';
        }
    </script>
</body>
</html>
