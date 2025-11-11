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
                case 'remove_player':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $userId = intval($_POST['user_id'] ?? 0);
                    
                    if ($gameId <= 0 || $userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game or user ID']);
                        exit;
                    }
                    
                    if (removePlayerFromGame($gameId, $userId)) {
                        echo json_encode(['success' => true, 'message' => 'Player removed from game successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to remove player from game']);
                    }
                    break;
                    
                case 'add_player':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $userId = intval($_POST['user_id'] ?? 0);
                    
                    if ($gameId <= 0 || $userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game or user ID']);
                        exit;
                    }
                    
                    if (addPlayerToGame($gameId, $userId)) {
                        echo json_encode(['success' => true, 'message' => 'Player added to game successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to add player to game']);
                    }
                    break;
                    
                case 'kick_player':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $userId = intval($_POST['user_id'] ?? 0);
                    
                    if ($gameId <= 0 || $userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game or user ID']);
                        exit;
                    }
                    
                    if (kickPlayerFromGame($gameId, $userId)) {
                        echo json_encode(['success' => true, 'message' => 'Player kicked from game successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to kick player from game']);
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
$search = isset($_GET['search']) ? $_GET['search'] : '';

$games = getAllGames(1, 1000);
$players = [];
$gameInfo = null;

if ($gameId > 0) {
    $players = getGamePlayers($gameId, $page, $limit, $search);
    $gameInfo = getGameById($gameId);
    $totalPlayers = getGamePlayersCount($gameId, $search);
    $pagination = getPaginationData($page, $limit, $totalPlayers);
}

// Functions
function getGamePlayers(int $gameId, int $page = 1, int $limit = 20, string $search = ''): array {
    $conn = getConnection();
    $players = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT u.*, c.serial as card_serial, c.created_at as joined_at,
                   c.is_winner, c.won_at, c.selected_number
            FROM users u
            INNER JOIN cards c ON u.id = c.user_id
            WHERE c.game_id = ?
        ";
        
        $params = [$gameId];
        $types = 'i';
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get game players error: " . $e->getMessage());
    }
    
    return $players;
}

function getGamePlayersCount(int $gameId, string $search = ''): int {
    $conn = getConnection();
    
    try {
        $sql = "
            SELECT COUNT(*) as count
            FROM users u
            INNER JOIN cards c ON u.id = c.user_id
            WHERE c.game_id = ?
        ";
        
        $params = [$gameId];
        $types = 'i';
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get game players count error: " . $e->getMessage());
        return 0;
    }
}

function removePlayerFromGame(int $gameId, int $userId): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Remove player's cards from the game
        $stmt = $conn->prepare("DELETE FROM cards WHERE game_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $gameId, $userId);
        $stmt->execute();
        
        // Update game players count
        $stmt = $conn->prepare("UPDATE games SET players_count = players_count - 1 WHERE id = ? AND players_count > 0");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Remove player from game error: " . $e->getMessage());
        return false;
    }
}

function addPlayerToGame(int $gameId, int $userId): bool {
    $conn = getConnection();
    
    try {
        // Check if game exists and has space
        $stmt = $conn->prepare("SELECT max_players, players_count FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $game = $stmt->get_result()->fetch_assoc();
        
        if (!$game || $game['players_count'] >= $game['max_players']) {
            return false;
        }
        
        $conn->begin_transaction();
        
        // Create a card for the player in the game
        $cardData = [
            'game_id' => $gameId,
            'user_id' => $userId,
            'round_id' => 1, // Default round
            'selected_number' => null,
            'is_winner' => 0,
            'is_lost' => 0
        ];
        
        $cardId = createCardAdmin($cardData);
        
        if ($cardId) {
            // Update game players count
            $stmt = $conn->prepare("UPDATE games SET players_count = players_count + 1 WHERE id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            
            $conn->commit();
            return true;
        }
        
        $conn->rollback();
        return false;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Add player to game error: " . $e->getMessage());
        return false;
    }
}

function kickPlayerFromGame(int $gameId, int $userId): bool {
    return removePlayerFromGame($gameId, $userId);
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Players - NetSA Bingo Admin</title>
    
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

        .players-table {
            width: 100%;
            border-collapse: collapse;
        }

        .players-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .players-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .players-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.winner { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.playing { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }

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

        .btn-remove { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .btn-kick { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }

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
            .players-table { font-size: 0.875rem; }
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
            <h1 class="page-title">Game Players Management</h1>
            <p class="text-muted">Manage players participating in bingo games</p>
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
                                <?php echo htmlspecialchars($game['name']); ?> (<?php echo $game['players_count']; ?>/<?php echo $game['max_players']; ?> players) - <?php echo ucfirst($game['status']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($gameId > 0 && $gameInfo): ?>
            <!-- Game Info -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">Game Information</h5>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <strong>Game Name:</strong><br>
                        <?php echo htmlspecialchars($gameInfo['name']); ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Status:</strong><br>
                        <span class="status-badge <?php echo $gameInfo['status']; ?>">
                            <?php echo ucfirst($gameInfo['status']); ?>
                        </span>
                    </div>
                    <div class="col-md-3">
                        <strong>Players:</strong><br>
                        <?php echo $gameInfo['players_count']; ?> / <?php echo $gameInfo['max_players']; ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Ticket Price:</strong><br>
                        <?php echo formatCurrency($gameInfo['ticket_price']); ?>
                    </div>
                </div>
            </div>

            <!-- Players Table -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">Players in Game</h5>
                    <div class="d-flex gap-2">
                        <form method="GET" class="d-flex gap-2">
                            <input type="hidden" name="game_id" value="<?php echo $gameId; ?>">
                            <input type="text" name="search" class="form-control" placeholder="Search players..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </form>
                        <button class="btn btn-success" onclick="openAddPlayerModal()">
                            <i class="fas fa-user-plus"></i> Add Player
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="players-table">
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Card Serial</th>
                                <th>Status</th>
                                <th>Joined At</th>
                                <th>Selected Number</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($players)): ?>
                                <?php foreach ($players as $player): ?>
                                    <tr>
                                        <td>#<?php echo $player['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($player['username']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($player['email']); ?></td>
                                        <td><?php echo htmlspecialchars($player['card_serial']); ?></td>
                                        <td>
                                            <?php if ($player['is_winner']): ?>
                                                <span class="status-badge winner">Winner</span>
                                            <?php else: ?>
                                                <span class="status-badge playing">Playing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y H:i', strtotime($player['joined_at'])); ?></td>
                                        <td><?php echo $player['selected_number'] ?: '-'; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-action btn-remove" onclick="removePlayer(<?php echo $player['id']; ?>)" title="Remove">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                                <button class="btn-action btn-kick" onclick="kickPlayer(<?php echo $player['id']; ?>)" title="Kick">
                                                    <i class="fas fa-user-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No players found in this game</p>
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
                            <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $pagination['page'] - 1; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <?php if ($i == $pagination['page']): ?>
                                <span class="page-link active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?game_id=<?php echo $gameId; ?>&page=<?php echo $pagination['page'] + 1; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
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
                    <p class="text-muted">Please select a game from the dropdown above to view and manage its players.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Add Player Modal -->
    <div class="modal fade" id="addPlayerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Player to Game</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addPlayerForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="userSelect" class="form-label">Select User</label>
                            <select class="form-select" id="userSelect" name="user_id" required>
                                <option value="">Select a user...</option>
                                <?php
                                $availableUsers = getAvailableUsersForGame($gameId);
                                foreach ($availableUsers as $user):
                                ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Add Player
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
        let currentGameId = <?php echo $gameId; ?>;
        let addPlayerModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            addPlayerModal = new bootstrap.Modal(document.getElementById('addPlayerModal'));
            
            // Handle add player form submission
            document.getElementById('addPlayerForm').addEventListener('submit', handleAddPlayer);
        });

        function openAddPlayerModal() {
            document.getElementById('addPlayerForm').reset();
            addPlayerModal.show();
        }

        function handleAddPlayer(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'add_player');
            formData.append('game_id', currentGameId);
            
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
                Swal.fire('Error', 'Failed to add player', 'error');
            });
        }

        function removePlayer(userId) {
            Swal.fire({
                title: 'Remove Player',
                text: 'Are you sure you want to remove this player from the game?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Remove'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'remove_player');
                    formData.append('game_id', currentGameId);
                    formData.append('user_id', userId);
                    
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
                        Swal.fire('Error', 'Failed to remove player', 'error');
                    });
                }
            });
        }

        function kickPlayer(userId) {
            Swal.fire({
                title: 'Kick Player',
                text: 'Are you sure you want to kick this player from the game?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Kick'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'kick_player');
                    formData.append('game_id', currentGameId);
                    formData.append('user_id', userId);
                    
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
                        Swal.fire('Error', 'Failed to kick player', 'error');
                    });
                }
            });
        }
    </script>

    <?php
    // Helper function to get available users for adding to game
    function getAvailableUsersForGame(int $gameId): array {
        $conn = getConnection();
        $users = [];
        
        try {
            $sql = "
                SELECT u.id, u.username, u.email
                FROM users u
                WHERE u.id NOT IN (
                    SELECT DISTINCT c.user_id 
                    FROM cards c 
                    WHERE c.game_id = ?
                )
                AND u.role = 'user'
                ORDER BY u.username
            ";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            
        } catch (Exception $e) {
            error_log("Get available users error: " . $e->getMessage());
        }
        
        return $users;
    }
    ?>
</body>
</html>
