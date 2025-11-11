<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_functions.php';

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
                case 'start_timer':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $duration = intval($_POST['duration'] ?? 45);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (startGameTimer($gameId, $duration)) {
                        echo json_encode(['success' => true, 'message' => 'Timer started successfully', 'timer_id' => getActiveTimerId($gameId)]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to start timer']);
                    }
                    break;
                    
                case 'stop_timer':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (stopGameTimer($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Timer stopped successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to stop timer']);
                    }
                    break;
                    
                case 'pause_timer':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (pauseGameTimer($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Timer paused successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to pause timer']);
                    }
                    break;
                    
                case 'resume_timer':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (resumeGameTimer($gameId)) {
                        echo json_encode(['success' => true, 'message' => 'Timer resumed successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to resume timer']);
                    }
                    break;
                    
                case 'extend_timer':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    $extension = intval($_POST['extension'] ?? 30);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    if (extendGameTimer($gameId, $extension)) {
                        echo json_encode(['success' => true, 'message' => 'Timer extended successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to extend timer']);
                    }
                    break;
                    
                case 'get_timer_status':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        exit;
                    }
                    
                    $status = getTimerStatus($gameId);
                    echo json_encode(['success' => true, 'status' => $status]);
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

$games = getAllGames(1, 1000, 'all');
$timerHistory = [];
$activeTimer = null;

if ($gameId > 0) {
    $timerHistory = getTimerHistory($gameId, $page, $limit, $status);
    $activeTimer = getActiveTimer($gameId);
    $totalHistory = getTimerHistoryCount($gameId, $status);
    $pagination = getPaginationData($page, $limit, $totalHistory);
}

// Functions
function getTimerHistory(int $gameId, int $page = 1, int $limit = 20, string $status = 'all'): array {
    $conn = getConnection();
    $history = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT gt.*, g.name as game_name, u.username as admin_username
            FROM game_timers gt
            LEFT JOIN games g ON gt.game_id = g.id
            LEFT JOIN users u ON gt.started_by_user_id = u.id
            WHERE gt.game_id = ?
        ";
        
        $params = [$gameId];
        $types = 'i';
        
        if ($status !== 'all') {
            $sql .= " AND gt.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $sql .= " ORDER BY gt.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get timer history error: " . $e->getMessage());
    }
    
    return $history;
}

function getTimerHistoryCount(int $gameId, string $status = 'all'): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM game_timers WHERE game_id = ?";
        $params = [$gameId];
        $types = 'i';
        
        if ($status !== 'all') {
            $sql .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get timer history count error: " . $e->getMessage());
        return 0;
    }
}

function startGameTimer(int $gameId, int $duration = 45): bool {
    $conn = getConnection();
    
    try {
        // Stop any existing timer for this game
        stopGameTimer($gameId);
        
        // Start new timer
        $stmt = $conn->prepare("
            INSERT INTO game_timers (game_id, duration_seconds, remaining_seconds, status, started_by_user_id, started_at)
            VALUES (?, ?, ?, 'running', ?, NOW())
        ");
        $stmt->bind_param("iiii", $gameId, $duration, $duration, $_SESSION['user_id']);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Start game timer error: " . $e->getMessage());
        return false;
    }
}

function stopGameTimer(int $gameId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE game_timers 
            SET status = 'stopped', stopped_at = NOW() 
            WHERE game_id = ? AND status = 'running'
        ");
        $stmt->bind_param("i", $gameId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Stop game timer error: " . $e->getMessage());
        return false;
    }
}

function pauseGameTimer(int $gameId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE game_timers 
            SET status = 'paused', paused_at = NOW() 
            WHERE game_id = ? AND status = 'running'
        ");
        $stmt->bind_param("i", $gameId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Pause game timer error: " . $e->getMessage());
        return false;
    }
}

function resumeGameTimer(int $gameId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE game_timers 
            SET status = 'running', resumed_at = NOW() 
            WHERE game_id = ? AND status = 'paused'
        ");
        $stmt->bind_param("i", $gameId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Resume game timer error: " . $e->getMessage());
        return false;
    }
}

function extendGameTimer(int $gameId, int $extension): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE game_timers 
            SET duration_seconds = duration_seconds + ?, 
                remaining_seconds = remaining_seconds + ?,
                extended_at = NOW()
            WHERE game_id = ? AND status IN ('running', 'paused')
        ");
        $stmt->bind_param("iii", $extension, $extension, $gameId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Extend game timer error: " . $e->getMessage());
        return false;
    }
}

function getActiveTimer(int $gameId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM game_timers 
            WHERE game_id = ? AND status IN ('running', 'paused') 
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get active timer error: " . $e->getMessage());
        return null;
    }
}

function getActiveTimerId(int $gameId): ?int {
    $timer = getActiveTimer($gameId);
    return $timer ? $timer['id'] : null;
}

function getTimerStatus(int $gameId): array {
    $timer = getActiveTimer($gameId);
    
    if (!$timer) {
        return [
            'status' => 'none',
            'remaining_seconds' => 0,
            'duration_seconds' => 0,
            'percentage' => 0
        ];
    }
    
    $remaining = $timer['remaining_seconds'];
    $duration = $timer['duration_seconds'];
    $percentage = $duration > 0 ? round(($remaining / $duration) * 100, 2) : 0;
    
    return [
        'status' => $timer['status'],
        'remaining_seconds' => $remaining,
        'duration_seconds' => $duration,
        'percentage' => $percentage,
        'started_at' => $timer['started_at']
    ];
}



// Create game_timers table if it doesn't exist
function ensureGameTimersTable() {
    $conn = getConnection();
    
    try {
        $sql = "
            CREATE TABLE IF NOT EXISTS game_timers (
                id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                game_id bigint(20) UNSIGNED NOT NULL,
                duration_seconds int(11) NOT NULL,
                remaining_seconds int(11) NOT NULL,
                status enum('running','paused','stopped','completed') NOT NULL DEFAULT 'running',
                started_by_user_id bigint(20) UNSIGNED DEFAULT NULL,
                started_at datetime NOT NULL DEFAULT current_timestamp(),
                paused_at datetime DEFAULT NULL,
                resumed_at datetime DEFAULT NULL,
                stopped_at datetime DEFAULT NULL,
                completed_at datetime DEFAULT NULL,
                extended_at datetime DEFAULT NULL,
                PRIMARY KEY (id),
                INDEX idx_game_id (game_id),
                INDEX idx_status (status),
                INDEX idx_started_at (started_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $conn->query($sql);
        
    } catch (Exception $e) {
        error_log("Create game_timers table error: " . $e->getMessage());
    }
}

// Ensure table exists
ensureGameTimersTable();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Timer - NetSA Bingo Admin</title>
    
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

        .timer-display {
            text-align: center;
            padding: 2rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 16px;
            margin-bottom: 2rem;
        }

        .timer-value {
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            font-family: 'Courier New', monospace;
        }

        .timer-status {
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }

        .timer-progress {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .timer-progress-bar {
            height: 100%;
            background: white;
            transition: width 1s linear;
        }

        .timer-controls {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-timer {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            color: white;
        }

        .btn-timer:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .btn-start { background: var(--success-color); }
        .btn-stop { background: var(--danger-color); }
        .btn-pause { background: var(--warning-color); }
        .btn-resume { background: var(--info-color); }
        .btn-extend { background: var(--secondary-color); }

        .timer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .timer-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .timer-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .timer-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.running { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.paused { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .status-badge.stopped { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .status-badge.completed { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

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
            .timer-value { font-size: 3rem; }
        }

        @media (max-width: 768px) {
            .card-header { flex-direction: column; align-items: stretch; }
            .game-selector { min-width: 100%; }
            .timer-controls { flex-direction: column; }
            .timer-value { font-size: 2.5rem; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Game Timer Management</h1>
            <p class="text-muted">Control and monitor game timers in real-time</p>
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

        <?php if ($gameId > 0): ?>
            <!-- Timer Display -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">Timer Control</h5>
                </div>
                
                <div class="timer-display" id="timerDisplay">
                    <?php if ($activeTimer): ?>
                        <div class="timer-value" id="timerValue"><?php echo gmdate('i:s', $activeTimer['remaining_seconds']); ?></div>
                        <div class="timer-status">
                            Status: <span id="timerStatus"><?php echo ucfirst($activeTimer['status']); ?></span>
                        </div>
                        <div class="timer-progress">
                            <div class="timer-progress-bar" id="timerProgress" style="width: <?php echo round(($activeTimer['remaining_seconds'] / $activeTimer['duration_seconds']) * 100); ?>%;"></div>
                        </div>
                        <div class="timer-controls">
                            <?php if ($activeTimer['status'] === 'running'): ?>
                                <button class="btn-timer btn-pause" onclick="pauseTimer()">
                                    <i class="fas fa-pause"></i> Pause
                                </button>
                                <button class="btn-timer btn-stop" onclick="stopTimer()">
                                    <i class="fas fa-stop"></i> Stop
                                </button>
                                <button class="btn-timer btn-extend" onclick="extendTimer()">
                                    <i class="fas fa-plus"></i> Extend 30s
                                </button>
                            <?php elseif ($activeTimer['status'] === 'paused'): ?>
                                <button class="btn-timer btn-resume" onclick="resumeTimer()">
                                    <i class="fas fa-play"></i> Resume
                                </button>
                                <button class="btn-timer btn-stop" onclick="stopTimer()">
                                    <i class="fas fa-stop"></i> Stop
                                </button>
                                <button class="btn-timer btn-extend" onclick="extendTimer()">
                                    <i class="fas fa-plus"></i> Extend 30s
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="timer-value">00:00</div>
                        <div class="timer-status">No active timer</div>
                        <div class="timer-progress">
                            <div class="timer-progress-bar" style="width: 0%;"></div>
                        </div>
                        <div class="timer-controls">
                            <button class="btn-timer btn-start" onclick="startTimer()">
                                <i class="fas fa-play"></i> Start Timer
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Timer History -->
            <div class="content-card">
                <div class="card-header">
                    <h5 class="card-title">Timer History</h5>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="game_id" value="<?php echo $gameId; ?>">
                        <select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="running" <?php echo $status === 'running' ? 'selected' : ''; ?>>Running</option>
                            <option value="paused" <?php echo $status === 'paused' ? 'selected' : ''; ?>>Paused</option>
                            <option value="stopped" <?php echo $status === 'stopped' ? 'selected' : ''; ?>>Stopped</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="timer-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Duration</th>
                                <th>Remaining</th>
                                <th>Status</th>
                                <th>Started By</th>
                                <th>Started At</th>
                                <th>Ended At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($timerHistory)): ?>
                                <?php foreach ($timerHistory as $timer): ?>
                                    <tr>
                                        <td>#<?php echo $timer['id']; ?></td>
                                        <td><?php echo gmdate('i:s', $timer['duration_seconds']); ?></td>
                                        <td><?php echo gmdate('i:s', $timer['remaining_seconds']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $timer['status']; ?>">
                                                <?php echo ucfirst($timer['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($timer['admin_username'] ?? 'System'); ?></td>
                                        <td><?php echo date('M j, Y H:i:s', strtotime($timer['started_at'])); ?></td>
                                        <td><?php echo $timer['stopped_at'] ? date('M j, Y H:i:s', strtotime($timer['stopped_at'])) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No timer history found for this game</p>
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
                    <i class="fas fa-clock fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Select a Game</h5>
                    <p class="text-muted">Please select a game from the dropdown above to manage its timer.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentGameId = <?php echo $gameId ?? 0; ?>;
        let timerInterval = null;
        let currentTimerStatus = null;

        document.addEventListener('DOMContentLoaded', function() {
            if (currentGameId > 0) {
                startTimerUpdates();
            }
        });

        function startTimerUpdates() {
            // Update timer every second
            timerInterval = setInterval(updateTimerDisplay, 1000);
            updateTimerDisplay(); // Initial update
        }

        function updateTimerDisplay() {
            const formData = new FormData();
            formData.append('action', 'get_timer_status');
            formData.append('game_id', currentGameId);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentTimerStatus = data.status;
                    refreshTimerUI(data.status);
                }
            })
            .catch(error => {
                console.error('Error updating timer:', error);
            });
        }

        function refreshTimerUI(status) {
            const timerValue = document.getElementById('timerValue');
            const timerStatus = document.getElementById('timerStatus');
            const timerProgress = document.getElementById('timerProgress');
            
            if (status.status === 'none') {
                timerValue.textContent = '00:00';
                timerStatus.textContent = 'No active timer';
                timerProgress.style.width = '0%';
                location.reload(); // Reload to show proper controls
            } else {
                timerValue.textContent = formatTime(status.remaining_seconds);
                timerStatus.textContent = status.status.charAt(0).toUpperCase() + status.status.slice(1);
                timerProgress.style.width = status.percentage + '%';
            }
        }

        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        function startTimer() {
            Swal.fire({
                title: 'Start Timer',
                input: 'number',
                inputLabel: 'Timer Duration (seconds)',
                inputValue: 45,
                inputAttributes: {
                    min: 10,
                    max: 300,
                    step: 5
                },
                showCancelButton: true,
                confirmButtonText: 'Start',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    const duration = parseInt(result.value);
                    timerAction('start_timer', { duration: duration });
                }
            });
        }

        function pauseTimer() {
            timerAction('pause_timer');
        }

        function resumeTimer() {
            timerAction('resume_timer');
        }

        function stopTimer() {
            Swal.fire({
                title: 'Stop Timer',
                text: 'Are you sure you want to stop the timer?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Stop'
            }).then((result) => {
                if (result.isConfirmed) {
                    timerAction('stop_timer');
                }
            });
        }

        function extendTimer() {
            timerAction('extend_timer', { extension: 30 });
        }

        function timerAction(action, extraData = {}) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('game_id', currentGameId);
            
            Object.keys(extraData).forEach(key => {
                formData.append(key, extraData[key]);
            });
            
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
                Swal.fire('Error', 'Failed to perform timer action', 'error');
            });
        }

        // Clean up interval when page is unloaded
        window.addEventListener('beforeunload', () => {
            if (timerInterval) {
                clearInterval(timerInterval);
            }
        });
    </script>
</body>
</html>
