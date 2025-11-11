<?php
/**
 * Card Confirmations Management Page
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
        case 'get_confirmation_details':
            $confirmationId = intval($_POST['confirmation_id'] ?? 0);
            if ($confirmationId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid confirmation ID']);
                break;
            }
            
            $details = getCardConfirmationDetails($confirmationId);
            if ($details) {
                echo json_encode(['success' => true, 'data' => $details]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Confirmation not found']);
            }
            break;
            
        case 'export_confirmations':
            $csv = exportCardConfirmationsToCSV();
            $filename = 'card_confirmations_export_' . date('Y-m-d_H-i-s') . '.csv';
            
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

// Get confirmations for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
$gameId = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';

try {
    $confirmations = getAllCardConfirmations($page, $limit, ['type' => $type, 'game_id' => $gameId, 'user_id' => $userId, 'search' => $search]);
    $totalConfirmations = getCardConfirmationsCount(['type' => $type, 'game_id' => $gameId, 'user_id' => $userId, 'search' => $search]);
    $pagination = getPaginationData($page, $limit, $totalConfirmations);
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $confirmations = [];
    $totalConfirmations = 0;
    $pagination = getPaginationData(1, 20, 0);
}

// Additional functions
function getAllCardConfirmations(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $confirmations = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT cc.*, u.username, u.email, g.name as game_name
            FROM card_confirmations cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $sql .= " AND cc.confirmation_type = ?";
            $params[] = $filters['type'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $sql .= " AND cc.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND cc.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'sss';
        }
        
        $sql .= " ORDER BY cc.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $confirmations[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all card confirmations error: " . $e->getMessage());
    }
    
    return $confirmations;
}

function getCardConfirmationsCount(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM card_confirmations cc LEFT JOIN users u ON cc.user_id = u.id LEFT JOIN games g ON cc.game_id = g.id WHERE 1=1";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $sql .= " AND cc.confirmation_type = ?";
            $params[] = $filters['type'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $sql .= " AND cc.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND cc.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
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
        error_log("Get card confirmations count error: " . $e->getMessage());
        return 0;
    }
}

function getCardConfirmationDetails(int $confirmationId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT cc.*, u.username, u.email, g.name as game_name
            FROM card_confirmations cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
            WHERE cc.id = ?
        ");
        $stmt->bind_param("i", $confirmationId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get card confirmation details error: " . $e->getMessage());
        return null;
    }
}

function getCardConfirmationStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_confirmations' => 0,
        'initial_confirmations' => 0,
        'update_confirmations' => 0,
        'cancellation_confirmations' => 0,
        'today_confirmations' => 0
    ];
    
    try {
        // Total confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM card_confirmations");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_confirmations'] = $result->fetch_assoc()['total'];
        }
        
        // Initial confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as initial FROM card_confirmations WHERE confirmation_type = 'initial'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['initial_confirmations'] = $result->fetch_assoc()['initial'];
        }
        
        // Update confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as update FROM card_confirmations WHERE confirmation_type = 'update'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['update_confirmations'] = $result->fetch_assoc()['update'];
        }
        
        // Cancellation confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as cancellation FROM card_confirmations WHERE confirmation_type = 'cancellation'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['cancellation_confirmations'] = $result->fetch_assoc()['cancellation'];
        }
        
        // Today's confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM card_confirmations WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['today_confirmations'] = $result->fetch_assoc()['today'];
        }
        
    } catch (Exception $e) {
        error_log("Get card confirmation statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function exportCardConfirmationsToCSV(): string {
    $conn = getConnection();
    $csv = "ID,Confirmation Type,Game ID,User ID,Username,Email,Old Status,New Status,IP Address,User Agent,Created At\n";
    
    try {
        $stmt = $conn->prepare("
            SELECT cc.*, u.username, u.email, g.name as game_name
            FROM card_confirmations cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
            ORDER BY cc.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,%s,%d,%d,%s,%s,%s,%s,%s,%s,%s\n",
                $row['id'],
                $row['confirmation_type'],
                $row['game_id'],
                $row['user_id'],
                $row['username'],
                $row['email'],
                $row['old_status'] ?? '',
                $row['new_status'],
                $row['ip_address'] ?? '',
                str_replace(["\n", "\r", ","], [" ", " ", ";"], $row['user_agent'] ?? ''),
                $row['created_at']
            );
        }
        
    } catch (Exception $e) {
        error_log("Export card confirmations to CSV error: " . $e->getMessage());
    }
    
    return $csv;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Confirmations - NetSA Bingo Admin</title>
    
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
        
        .badge-type {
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
            <a href="card-confirmations.php" class="nav-link text-white mb-2 active">
                <i class="fas fa-check-circle me-2"></i>Card Confirmations
            </a>
            <a href="card-history.php" class="nav-link text-white mb-2">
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
                <h2><i class="fas fa-check-circle me-2"></i>Card Confirmations</h2>
                <p class="text-muted">Manage and monitor card confirmation records</p>
            </div>
            <div>
                <button class="btn btn-success" onclick="exportConfirmations()">
                    <i class="fas fa-download me-2"></i>Export CSV
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <?php $stats = getCardConfirmationStatistics(); ?>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['total_confirmations']); ?></h3>
                            <p class="text-muted mb-0">Total Confirmations</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['initial_confirmations']); ?></h3>
                            <p class="text-muted mb-0">Initial</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['update_confirmations']); ?></h3>
                            <p class="text-muted mb-0">Updates</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo number_format($stats['cancellation_confirmations']); ?></h3>
                            <p class="text-muted mb-0">Cancellations</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Confirmation Type</label>
                    <select name="type" class="form-select">
                        <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="initial" <?php echo $type === 'initial' ? 'selected' : ''; ?>>Initial</option>
                        <option value="update" <?php echo $type === 'update' ? 'selected' : ''; ?>>Update</option>
                        <option value="cancellation" <?php echo $type === 'cancellation' ? 'selected' : ''; ?>>Cancellation</option>
                    </select>
                </div>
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
                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Username, Email, Game">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Filter
                    </button>
                    <a href="card-confirmations.php" class="btn btn-secondary ms-2">
                        <i class="fas fa-times me-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Confirmations Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Game</th>
                            <th>User</th>
                            <th>Status Change</th>
                            <th>IP Address</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($confirmations)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No card confirmations found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($confirmations as $confirmation): ?>
                                <tr>
                                    <td><?php echo $confirmation['id']; ?></td>
                                    <td>
                                        <span class="badge badge-type 
                                            <?php echo match($confirmation['confirmation_type']) {
                                                'initial' => 'bg-success',
                                                'update' => 'bg-warning',
                                                'cancellation' => 'bg-danger',
                                                default => 'bg-secondary'
                                            }; ?>">
                                            <?php echo ucfirst($confirmation['confirmation_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($confirmation['game_name'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($confirmation['username'] ?? 'Unknown'); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($confirmation['email'] ?? ''); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($confirmation['old_status']): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($confirmation['old_status']); ?></span>
                                            <i class="fas fa-arrow-right mx-1"></i>
                                        <?php endif; ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($confirmation['new_status']); ?></span>
                                    </td>
                                    <td><?php echo $confirmation['ip_address'] ?? '-'; ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($confirmation['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary btn-action" onclick="viewDetails(<?php echo $confirmation['id']; ?>)">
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
                            <a class="page-link" href="?page=<?php echo $pagination['prev_page']; ?>&type=<?php echo $type; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&type=<?php echo $type; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo !$pagination['has_next'] ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $pagination['next_page']; ?>&type=<?php echo $type; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>">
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
                    <h5 class="modal-title">Confirmation Details</h5>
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
        function viewDetails(confirmationId) {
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
            
            fetch('card-confirmations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_confirmation_details&confirmation_id=${confirmationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const details = data.data;
                    content.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Confirmation Information</h6>
                                <table class="table table-sm">
                                    <tr><td><strong>ID:</strong></td><td>${details.id}</td></tr>
                                    <tr><td><strong>Type:</strong></td><td><span class="badge bg-primary">${details.confirmation_type}</span></td></tr>
                                    <tr><td><strong>Game ID:</strong></td><td>${details.game_id}</td></tr>
                                    <tr><td><strong>Game Name:</strong></td><td>${details.game_name}</td></tr>
                                    <tr><td><strong>Confirmed Card ID:</strong></td><td>${details.confirmed_card_id}</td></tr>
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
                                
                                <h6>Status Change</h6>
                                <table class="table table-sm">
                                    <tr><td><strong>Old Status:</strong></td><td>${details.old_status || '-'}</td></tr>
                                    <tr><td><strong>New Status:</strong></td><td><span class="badge bg-success">${details.new_status}</span></td></tr>
                                </table>
                            </div>
                        </div>
                        
                        <h6>Technical Details</h6>
                        <table class="table table-sm">
                            <tr><td><strong>IP Address:</strong></td><td>${details.ip_address || '-'}</td></tr>
                            <tr><td><strong>User Agent:</strong></td><td><small>${details.user_agent || '-'}</small></td></tr>
                        </table>
                        
                        ${details.card_data_before ? `
                            <h6>Card Data Before</h6>
                            <pre class="bg-light p-2 rounded">${JSON.stringify(JSON.parse(details.card_data_before), null, 2)}</pre>
                        ` : ''}
                        
                        ${details.card_data_after ? `
                            <h6>Card Data After</h6>
                            <pre class="bg-light p-2 rounded">${JSON.stringify(JSON.parse(details.card_data_after), null, 2)}</pre>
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
        
        function exportConfirmations() {
            window.location.href = 'card-confirmations.php?action=export_confirmations';
        }
    </script>
</body>
</html>
