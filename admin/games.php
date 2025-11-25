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
                case 'create_game':
                    $gameData = [
                        'game_type' => $_POST['game_type'] ?? 'bingo',
                        'status' => $_POST['status'] ?? 'waiting',
                        'ticket_price' => floatval($_POST['ticket_price'] ?? 0),
                        'jackpot_amount' => floatval($_POST['jackpot_amount'] ?? 0),
                        'timer_seconds' => intval($_POST['timer_seconds'] ?? 45),
                        'max_players' => intval($_POST['max_players'] ?? 100),
                        'created_by_user_id' => $currentUser['id']
                    ];
                    
                    $gameId = createGame($gameData);
                    if ($gameId) {
                        echo json_encode(['success' => true, 'message' => 'Game created successfully', 'game_id' => $gameId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create game']);
                    }
                    break;
                    
                case 'update_game':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $gameData = [
                        'name' => $_POST['name'] ?? '',
                        'status' => $_POST['status'] ?? 'waiting',
                        'ticket_price' => floatval($_POST['ticket_price'] ?? 0),
                        'jackpot_amount' => floatval($_POST['jackpot_amount'] ?? 0),
                        'timer_seconds' => intval($_POST['timer_seconds'] ?? 45),
                        'max_players' => intval($_POST['max_players'] ?? 100)
                    ];
                    
                    if (updateGame($gameId, $gameData)) {
                        echo json_encode(['success' => true, 'message' => 'Game updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update game']);
                    }
                    break;
                    
                case 'delete_game':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    if (deleteGame($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Game deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete game']);
                    }
                    break;
                    
                case 'update_game_status':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $status = $_POST['status'] ?? 'waiting';
                    if (updateGameStatus($gameId, $status)) {
                        echo json_encode(['success' => true, 'message' => 'Game status updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update game status']);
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

// Get games for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$games = getAllGamesWithSearch($page, $limit, $status, $search);
$totalGames = getGamesCountAdmin($status, $search);
$pagination = getPaginationData($page, $limit, $totalGames);

// Use existing functions from database.php and add custom search if needed
function updateGame(int $gameId, array $gameData): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE games SET 
                name = ?, status = ?, ticket_price = ?, jackpot_amount = ?, 
                timer_seconds = ?, max_players = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->bind_param(
            "ssddiii",
            $gameData['name'],
            $gameData['status'],
            $gameData['ticket_price'],
            $gameData['jackpot_amount'],
            $gameData['timer_seconds'],
            $gameData['max_players'],
            $gameId
        );
        
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update game error: " . $e->getMessage());
        return false;
    }
}

function getGamesCountAdmin(string $status = 'all', string $search = ''): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM games g";
        $params = [];
        $types = '';
        
        $conditions = [];
        
        if ($status !== 'all') {
            $conditions[] = "g.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $conditions[] = "(g.name LIKE ? OR g.game_type LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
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
        error_log("Get games count error: " . $e->getMessage());
        return 0;
    }
}

function getAllGamesWithSearch(int $page = 1, int $limit = 20, string $status = 'all', string $search = ''): array {
    $conn = getConnection();
    $games = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT g.*, u.username as creator_name 
            FROM games g 
            LEFT JOIN users u ON g.created_by_user_id = u.id
        ";
        
        $conditions = [];
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $conditions[] = "g.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $conditions[] = "(g.name LIKE ? OR g.game_type LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY g.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $games[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all games error: " . $e->getMessage());
    }
    
    return $games;
}

function getGameStatistics(): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total games
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM games");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_games'] = $result->fetch_assoc()['total'];
        
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM games WHERE status = 'playing'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_games'] = $result->fetch_assoc()['active'];
        
        // Completed games
        $stmt = $conn->prepare("SELECT COUNT(*) as completed FROM games WHERE status = 'none' AND completed_at IS NOT NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['completed_games'] = $result->fetch_assoc()['completed'];
        
        // Total revenue from games
        $stmt = $conn->prepare("SELECT SUM(ticket_price * players_count) as revenue FROM games");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_revenue'] = $result->fetch_assoc()['revenue'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Get game statistics error: " . $e->getMessage());
    }
    
    return $stats;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Games Management - NetSA Bingo Admin</title>
    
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
            justify-content: between;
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

        .games-table {
            width: 100%;
            border-collapse: collapse;
        }

        .games-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .games-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .games-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.playing { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.waiting { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .status-badge.none { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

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
            .games-table { font-size: 0.875rem; }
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
            <h1 class="page-title">Games Management</h1>
            <p class="text-muted">Manage and monitor all bingo games on the platform</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php $stats = getGameStatistics(); ?>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_games']); ?></div>
                <div class="stat-label">Total Games</div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_games']); ?></div>
                <div class="stat-label">Active Games</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon warning">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['completed_games']); ?></div>
                <div class="stat-label">Completed Games</div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Games Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">All Games</h5>
                <div class="search-filters">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control search-input" placeholder="Search games..." value="<?php echo htmlspecialchars($search); ?>">
                        <select name="status" class="form-select">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="playing" <?php echo $status === 'playing' ? 'selected' : ''; ?>>Playing</option>
                            <option value="waiting" <?php echo $status === 'waiting' ? 'selected' : ''; ?>>Waiting</option>
                            <option value="none" <?php echo $status === 'none' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                    <button class="btn btn-success" onclick="openCreateGameModal()">
                        <i class="fas fa-plus"></i> Create Game
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="games-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Ticket Price</th>
                            <th>Jackpot</th>
                            <th>Players</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($games)): ?>
                            <?php foreach ($games as $game): ?>
                                <tr>
                                    <td>#<?php echo $game['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($game['name']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo ucfirst($game['game_type']); ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $game['status']; ?>">
                                            <?php echo ucfirst($game['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatCurrency($game['ticket_price']); ?></td>
                                    <td><?php echo formatCurrency($game['jackpot_amount']); ?></td>
                                    <td><?php echo $game['players_count']; ?> / <?php echo $game['max_players']; ?></td>
                                    <td><?php echo htmlspecialchars($game['creator_name'] ?? 'System'); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($game['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewGame(<?php echo $game['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" onclick="editGame(<?php echo $game['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action btn-delete" onclick="deleteGame(<?php echo $game['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    <i class="fas fa-gamepad fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No games found</p>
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
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create/Edit Game Modal -->
    <div class="modal fade" id="gameModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="gameModalTitle">Create New Game</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="gameForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gameName" class="form-label">Game Name</label>
                                <input type="text" class="form-control" id="gameName" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gameType" class="form-label">Game Type</label>
                                <select class="form-select" id="gameType" name="game_type" required>
                                    <option value="bingo">Bingo</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="ticketPrice" class="form-label">Ticket Price (ETB)</label>
                                <input type="number" class="form-control" id="ticketPrice" name="ticket_price" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="jackpotAmount" class="form-label">Jackpot Amount (ETB)</label>
                                <input type="number" class="form-control" id="jackpotAmount" name="jackpot_amount" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="timerSeconds" class="form-label">Timer (Seconds)</label>
                                <input type="number" class="form-control" id="timerSeconds" name="timer_seconds" min="10" max="300" value="45" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="maxPlayers" class="form-label">Max Players</label>
                                <input type="number" class="form-control" id="maxPlayers" name="max_players" min="2" max="1000" value="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="gameStatus" class="form-label">Status</label>
                            <select class="form-select" id="gameStatus" name="status" required>
                                <option value="waiting">Waiting</option>
                                <option value="playing">Playing</option>
                                <option value="none">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Game
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Game Modal -->
    <div class="modal fade" id="viewGameModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Game Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewGameContent">
                    <!-- Game details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentGameId = null;
        let gameModal = null;
        let viewGameModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            gameModal = new bootstrap.Modal(document.getElementById('gameModal'));
            viewGameModal = new bootstrap.Modal(document.getElementById('viewGameModal'));
            
            // Handle game form submission
            document.getElementById('gameForm').addEventListener('submit', handleGameSubmit);
        });

        function openCreateGameModal() {
            currentGameId = null;
            document.getElementById('gameModalTitle').textContent = 'Create New Game';
            document.getElementById('gameForm').reset();
            gameModal.show();
        }

        function editGame(gameId) {
            currentGameId = gameId;
            document.getElementById('gameModalTitle').textContent = 'Edit Game';
            
            // Load game data
            fetch(`ajax/get_game.php?id=${gameId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const game = data.game;
                        document.getElementById('gameName').value = game.name;
                        document.getElementById('gameType').value = game.game_type;
                        document.getElementById('ticketPrice').value = game.ticket_price;
                        document.getElementById('jackpotAmount').value = game.jackpot_amount;
                        document.getElementById('timerSeconds').value = game.timer_seconds;
                        document.getElementById('maxPlayers').value = game.max_players;
                        document.getElementById('gameStatus').value = game.status;
                        gameModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load game data', 'error');
                });
        }

        function viewGame(gameId) {
            fetch(`ajax/get_game.php?id=${gameId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const game = data.game;
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> #${game.id}</p>
                                    <p><strong>Name:</strong> ${game.name}</p>
                                    <p><strong>Type:</strong> ${game.game_type}</p>
                                    <p><strong>Status:</strong> <span class="status-badge ${game.status}">${game.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Game Settings</h6>
                                    <p><strong>Ticket Price:</strong> ${formatCurrency(game.ticket_price)}</p>
                                    <p><strong>Jackpot Amount:</strong> ${formatCurrency(game.jackpot_amount)}</p>
                                    <p><strong>Timer:</strong> ${game.timer_seconds} seconds</p>
                                    <p><strong>Max Players:</strong> ${game.max_players}</p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Statistics</h6>
                                    <p><strong>Players Count:</strong> ${game.players_count}</p>
                                    <p><strong>Total Numbers Called:</strong> ${game.total_numbers_called}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Timestamps</h6>
                                    <p><strong>Created:</strong> ${new Date(game.created_at).toLocaleString()}</p>
                                    <p><strong>Updated:</strong> ${new Date(game.updated_at).toLocaleString()}</p>
                                    ${game.completed_at ? `<p><strong>Completed:</strong> ${new Date(game.completed_at).toLocaleString()}</p>` : ''}
                                </div>
                            </div>
                        `;
                        document.getElementById('viewGameContent').innerHTML = content;
                        viewGameModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load game data', 'error');
                });
        }

        function deleteGame(gameId) {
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
                    fetch('games.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_game&game_id=${gameId}`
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
                        Swal.fire('Error', 'Failed to delete game', 'error');
                    });
                }
            });
        }

        function handleGameSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const action = currentGameId ? 'update_game' : 'create_game';
            
            if (currentGameId) {
                formData.append('action', action);
                formData.append('game_id', currentGameId);
            } else {
                formData.append('action', action);
            }
            
            // Convert FormData to URL-encoded string
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('games.php', {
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
                    gameModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save game', 'error');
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
