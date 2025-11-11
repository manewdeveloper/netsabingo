<?php
require_once __DIR__ . '/../config/database.php';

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
                case 'update_game_state':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $newState = $_POST['new_state'] ?? '';
                    
                    if ($gameId <= 0 || empty($newState)) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID or state']);
                        exit;
                    }
                    
                    if (updateGameState($gameId, $newState)) {
                        echo json_encode(['success' => true, 'message' => 'Game state updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update game state']);
                    }
                    break;
                    
                case 'reset_game_state':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (resetGameState($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Game state reset successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to reset game state']);
                    }
                    break;
                    
                case 'pause_game':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (pauseGame($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Game paused successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to pause game']);
                    }
                    break;
                    
                case 'resume_game':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (resumeGame($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Game resumed successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to resume game']);
                    }
                    break;
                    
                case 'force_complete_game':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (forceCompleteGame($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Game force completed successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to force complete game']);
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

// Get parameters
$gameId = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

$games = getAllGames();
$gameStates = [];
$selectedGame = null;

if ($gameId > 0) {
    $gameStates = getGameStates($gameId, $page, $limit, $status);
    $selectedGame = getGameById($gameId);
    $totalStates = getGameStatesCount($gameId, $status);
    $pagination = getPaginationData($page, $limit, $totalStates);
}

// Functions
function getGameStates(int $gameId, int $page = 1, int $limit = 20, string $status = 'all'): array {
    $conn = getConnection();
    $states = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT gs.*, g.name as game_name, u.username as admin_username
            FROM game_states gs
            LEFT JOIN games g ON gs.game_id = g.id
            LEFT JOIN users u ON gs.changed_by_user_id = u.id
            WHERE gs.game_id = ?
        ";
        
        $params = [$gameId];
        $types = 'i';
        
        if ($status !== 'all') {
            $sql .= " AND gs.old_state = ? OR gs.new_state = ?";
            $params[] = $status;
            $params[] = $status;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY gs.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $states[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get game states error: " . $e->getMessage());
    }
    
    return $states;
}

function getGameStatesCount(int $gameId, string $status = 'all'): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM game_states WHERE game_id = ?";
        $params = [$gameId];
        $types = 'i';
        
        if ($status !== 'all') {
            $sql .= " AND (old_state = ? OR new_state = ?)";
            $params[] = $status;
            $params[] = $status;
            $types .= 'ss';
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get game states count error: " . $e->getMessage());
        return 0;
    }
}

function updateGameState(int $gameId, string $newState): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get current game state
        $stmt = $conn->prepare("SELECT status FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $game = $stmt->get_result()->fetch_assoc();
        
        if (!$game) {
            $conn->rollback();
            return false;
        }
        
        $oldState = $game['status'];
        
        // Update game status
        $stmt = $conn->prepare("UPDATE games SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $newState, $gameId);
        $stmt->execute();
        
        // Log state change
        $stmt = $conn->prepare("
            INSERT INTO game_states (game_id, old_state, new_state, changed_by_user_id, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("issi", $gameId, $oldState, $newState, $_SESSION['user_id']);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update game state error: " . $e->getMessage());
        return false;
    }
}

function resetGameState(int $gameId): bool {
    return updateGameState($gameId, 'waiting');
}

function pauseGame(int $gameId): bool {
    return updateGameState($gameId, 'paused');
}

function resumeGame(int $gameId): bool {
    return updateGameState($gameId, 'playing');
}

function forceCompleteGame(int $gameId): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Update game status to completed
        $stmt = $conn->prepare("UPDATE games SET status = 'none', completed_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        
        // Log state change
        $stmt = $conn->prepare("
            INSERT INTO game_states (game_id, old_state, new_state, changed_by_user_id, created_at)
            VALUES (?, 'playing', 'none', ?, NOW())
        ");
        $stmt->bind_param("ii", $gameId, $_SESSION['user_id']);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Force complete game error: " . $e->getMessage());
        return false;
    }
}




// Create game_states table if it doesn't exist
function ensureGameStatesTable() {
    $conn = getConnection();
    
    try {
        $sql = "
            CREATE TABLE IF NOT EXISTS game_states (
                id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                game_id bigint(20) UNSIGNED NOT NULL,
                old_state varchar(20) NOT NULL,
                new_state varchar(20) NOT NULL,
                changed_by_user_id bigint(20) UNSIGNED DEFAULT NULL,
                created_at datetime NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (id),
                INDEX idx_game_id (game_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $conn->query($sql);
        
    } catch (Exception $e) {
        error_log("Create game_states table error: " . $e->getMessage());
    }
}

// Ensure table exists
ensureGameStatesTable();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game States - NetSA Bingo Admin</title>
    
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

        .game-selector {
            min-width: 300px;
        }

        .states-table {
            width: 100%;
            border-collapse: collapse;
        }

        .states-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .states-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .states-table tbody tr:hover {
            background: #f9fafb;
        }

        .state-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .state-badge.waiting { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .state-badge.playing { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .state-badge.none { background: rgba(107, 114, 128, 0.1); color: #6b7280; }
        .state-badge.paused { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }

        .state-transition {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .transition-arrow {
            color: var(--primary-color);
            font-size: 1.2rem;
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

        .btn-pause { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .btn-resume { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .btn-reset { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .btn-complete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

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
            .game-selector { min-width: 250px; }
        }

        @media (max-width: 768px) {
            .card-header { flex-direction: column; align-items: stretch; }
            .game-selector { min-width: 100%; }
            .states-table { font-size: 0.875rem; }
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
            <h1 class="page-title">Game States Management</h1>
            <p class="text-muted">Monitor and manage game state transitions</p>
        </div>

        <!-- Game Selection -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Select Game</h5>
                <form method="GET" class="d-flex gap-2">
                    <select name="game_id" class="form-select game-selector" onchange="this.form.submit()">
                        <option value="">Select a game...</option>
                        <?php foreach ($games as $game): ?>
                            <option value="<?php echo $game['id']; ?>" <?php echo $gameId == $game['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($game['name']); ?> - <?php echo ucfirst($game['status']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($gameId > 0 && $selectedGame): ?>
            <!-- Game Info -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">Game Information</h5>
                    <div class="d-flex gap-2">
                        <?php if ($selectedGame['status'] === 'playing'): ?>
                            <button class="btn btn-action btn-pause" onclick="pauseGame(<?php echo $selectedGame['id']; ?>)">
                                <i class="fas fa-pause"></i> Pause
                            </button>
                        <?php elseif ($selectedGame['status'] === 'paused'): ?>
                            <button class="btn btn-action btn-resume" onclick="resumeGame(<?php echo $selectedGame['id']; ?>)">
                                <i class="fas fa-play"></i> Resume
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($selectedGame['status'] !== 'waiting'): ?>
                            <button class="btn btn-action btn-reset" onclick="resetGame(<?php echo $selectedGame['id']; ?>)">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($selectedGame['status'] !== 'none'): ?>
                            <button class="btn btn-action btn-complete" onclick="forceCompleteGame(<?php echo $selectedGame['id']; ?>)">
                                <i class="fas fa-stop"></i> Force Complete
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <strong>Game Name:</strong><br>
                        <?php echo htmlspecialchars($selectedGame['name']); ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Current State:</strong><br>
                        <span class="state-badge <?php echo $selectedGame['status']; ?>">
                            <?php echo ucfirst($selectedGame['status']); ?>
                        </span>
                    </div>
                    <div class="col-md-3">
                        <strong>Players:</strong><br>
                        <?php echo $selectedGame['players_count']; ?> / <?php echo $selectedGame['max_players']; ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Last Updated:</strong><br>
                        <?php echo date('M j, Y H:i', strtotime($selectedGame['updated_at'])); ?>
                    </div>
                </div>
            </div>

            <!-- State Change History -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">State Change History</h5>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="game_id" value="<?php echo $gameId; ?>">
                        <select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All States</option>
                            <option value="waiting" <?php echo $status === 'waiting' ? 'selected' : ''; ?>>Waiting</option>
                            <option value="playing" <?php echo $status === 'playing' ? 'selected' : ''; ?>>Playing</option>
                            <option value="paused" <?php echo $status === 'paused' ? 'selected' : ''; ?>>Paused</option>
                            <option value="none" <?php echo $status === 'none' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="states-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>State Transition</th>
                                <th>Changed By</th>
                                <th>Changed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($gameStates)): ?>
                                <?php foreach ($gameStates as $state): ?>
                                    <tr>
                                        <td>#<?php echo $state['id']; ?></td>
                                        <td>
                                            <div class="state-transition">
                                                <span class="state-badge <?php echo $state['old_state']; ?>">
                                                    <?php echo ucfirst($state['old_state']); ?>
                                                </span>
                                                <i class="fas fa-arrow-right transition-arrow"></i>
                                                <span class="state-badge <?php echo $state['new_state']; ?>">
                                                    <?php echo ucfirst($state['new_state']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($state['admin_username'] ?? 'System'); ?></td>
                                        <td><?php echo date('M j, Y H:i:s', strtotime($state['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No state changes found for this game</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <?php if ($i == $pagination['page']): ?>
                                <span class="page-link active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $i; ?>&status=<?php echo $status; ?>" class="page-link"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="content-card">
                <div class="text-center py-5">
                    <i class="fas fa-gamepad fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Select a Game</h5>
                    <p class="text-muted">Please select a game from the dropdown above to view and manage its states.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        function pauseGame(gameId) {
            Swal.fire({
                title: 'Pause Game',
                text: 'Are you sure you want to pause this game?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Pause'
            }).then((result) => {
                if (result.isConfirmed) {
                    updateGameState(gameId, 'pause_game');
                }
            });
        }

        function resumeGame(gameId) {
            Swal.fire({
                title: 'Resume Game',
                text: 'Are you sure you want to resume this game?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Resume'
            }).then((result) => {
                if (result.isConfirmed) {
                    updateGameState(gameId, 'resume_game');
                }
            });
        }

        function resetGame(gameId) {
            Swal.fire({
                title: 'Reset Game',
                text: 'Are you sure you want to reset this game to waiting state?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Reset'
            }).then((result) => {
                if (result.isConfirmed) {
                    updateGameState(gameId, 'reset_game_state');
                }
            });
        }

        function forceCompleteGame(gameId) {
            Swal.fire({
                title: 'Force Complete Game',
                text: 'Are you sure you want to force complete this game? This will end the game immediately.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Force Complete'
            }).then((result) => {
                if (result.isConfirmed) {
                    updateGameState(gameId, 'force_complete_game');
                }
            });
        }

        function updateGameState(gameId, action) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('game_id', gameId);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update game state', 'error');
            });
        }
    </script>
</body>
</html>
