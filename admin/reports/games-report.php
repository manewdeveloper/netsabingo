<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'generate_games_report':
                    $startDate = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                    $endDate = $_POST['end_date'] ?? date('Y-m-d');
                    $reportData = generateGamesReport($startDate, $endDate);
                    echo json_encode(['success' => true, 'data' => $reportData]);
                    break;
                    
                case 'export_games_report':
                    $startDate = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                    $endDate = $_POST['end_date'] ?? date('Y-m-d');
                    $format = $_POST['format'] ?? 'csv';
                    
                    if ($format === 'csv') {
                        $csv = exportGamesReportToCSV($startDate, $endDate);
                        $filename = "games_report_" . date('Y-m-d') . ".csv";
                        
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Cache-Control: no-cache, must-revalidate');
                        header('Expires: 0');
                        
                        echo $csv;
                        exit;
                    }
                    break;
                    
                case 'get_game_details':
                    $gameId = intval($_POST['game_id'] ?? 0);
                    if ($gameId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                        break;
                    }
                    
                    $gameDetails = getGameDetails($gameId);
                    echo json_encode(['success' => true, 'data' => $gameDetails]);
                    break;
                    
                case 'get_games_chart_data':
                    $period = $_POST['period'] ?? '30';
                    $chartData = getGamesChartData($period);
                    echo json_encode(['success' => true, 'data' => $chartData]);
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

// Get default report data
$startDate = date('Y-m-d', strtotime('-30 days'));
$endDate = date('Y-m-d');
$gamesReport = generateGamesReport($startDate, $endDate);
$chartData = getGamesChartData('30');

// Helper functions
function generateGamesReport(string $startDate, string $endDate): array {
    $conn = getConnection();
    $report = [
        'summary' => [],
        'daily_games' => [],
        'game_performance' => [],
        'player_statistics' => [],
        'revenue_by_game' => [],
        'popular_games' => []
    ];
    
    try {
        // Overall summary
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_games,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_games,
                COUNT(CASE WHEN status = 'playing' THEN 1 END) as active_games,
                COUNT(CASE WHEN status = 'none' THEN 1 END) as pending_games,
                SUM(players_count) as total_players,
                AVG(players_count) as avg_players_per_game,
                SUM(jackpot_amount) as total_jackpots,
                AVG(jackpot_amount) as avg_jackpot_amount,
                SUM(ticket_price * players_count) as total_ticket_revenue
            FROM games 
            WHERE DATE(created_at) BETWEEN ? AND ?
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $report['summary'] = $result->fetch_assoc();
        
        // Daily games breakdown
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as games_created,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as games_completed,
                COUNT(CASE WHEN status = 'playing' THEN 1 END) as games_active,
                SUM(players_count) as total_players,
                SUM(jackpot_amount) as total_jackpots,
                SUM(ticket_price * players_count) as daily_revenue
            FROM games 
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY date DESC
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['daily_games'][] = $row;
        }
        
        // Game performance metrics
        $stmt = $conn->prepare("
            SELECT 
                g.name,
                g.game_type,
                COUNT(*) as total_games,
                COUNT(CASE WHEN g.status = 'completed' THEN 1 END) as completed_games,
                AVG(g.players_count) as avg_players,
                AVG(g.jackpot_amount) as avg_jackpot,
                SUM(g.ticket_price * g.players_count) as total_revenue,
                AVG(g.timer_seconds) as avg_duration
            FROM games g
            WHERE DATE(g.created_at) BETWEEN ? AND ?
            GROUP BY g.name, g.game_type
            ORDER BY total_revenue DESC
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['game_performance'][] = $row;
        }
        
        // Player statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT gh.user_id) as unique_players,
                COUNT(*) as total_participations,
                AVG(gh.stake_amount) as avg_stake,
                SUM(gh.prize_amount) as total_winnings,
                COUNT(CASE WHEN gh.bingo_achieved = 1 THEN 1 END) as total_wins,
                ROUND(COUNT(CASE WHEN gh.bingo_achieved = 1 THEN 1 END) * 100.0 / COUNT(*), 2) as win_rate
            FROM game_history gh
            WHERE DATE(gh.created_at) BETWEEN ? AND ?
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $report['player_statistics'] = $result->fetch_assoc();
        
        // Revenue by game type
        $stmt = $conn->prepare("
            SELECT 
                g.game_type,
                COUNT(*) as total_games,
                SUM(g.ticket_price * g.players_count) as total_revenue,
                AVG(g.ticket_price * g.players_count) as avg_revenue_per_game,
                SUM(g.jackpot_amount) as total_jackpots_paid
            FROM games g
            WHERE DATE(g.created_at) BETWEEN ? AND ?
            GROUP BY g.game_type
            ORDER BY total_revenue DESC
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['revenue_by_game'][] = $row;
        }
        
        // Most popular games (by player count)
        $stmt = $conn->prepare("
            SELECT 
                g.id,
                g.name,
                g.players_count,
                g.jackpot_amount,
                g.ticket_price,
                g.status,
                g.created_at,
                u.username as created_by_user
            FROM games g
            LEFT JOIN users u ON g.created_by_user_id = u.id
            WHERE DATE(g.created_at) BETWEEN ? AND ?
            ORDER BY g.players_count DESC
            LIMIT 10
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['popular_games'][] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Generate games report error: " . $e->getMessage());
        throw $e;
    }
    
    return $report;
}

function getGameDetails(int $gameId): array {
    $conn = getConnection();
    $details = [];
    
    try {
        // Game basic info
        $stmt = $conn->prepare("
            SELECT g.*, u.username as created_by_user
            FROM games g
            LEFT JOIN users u ON g.created_by_user_id = u.id
            WHERE g.id = ?
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        $details['game'] = $result->fetch_assoc();
        
        if (!$details['game']) {
            throw new Exception('Game not found');
        }
        
        // Game statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_participants,
                SUM(gh.stake_amount) as total_stakes,
                SUM(gh.prize_amount) as total_prizes,
                COUNT(CASE WHEN gh.bingo_achieved = 1 THEN 1 END) as total_winners,
                AVG(gh.stake_amount) as avg_stake
            FROM game_history gh
            WHERE gh.game_id = ?
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        $details['statistics'] = $result->fetch_assoc();
        
        // Top players in this game
        $stmt = $conn->prepare("
            SELECT 
                u.username,
                gh.stake_amount,
                gh.prize_amount,
                gh.bingo_achieved,
                gh.winning_pattern,
                gh.completed_at
            FROM game_history gh
            LEFT JOIN users u ON gh.user_id = u.id
            WHERE gh.game_id = ?
            ORDER BY gh.prize_amount DESC
            LIMIT 10
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $details['top_players'] = [];
        while ($row = $result->fetch_assoc()) {
            $details['top_players'][] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get game details error: " . $e->getMessage());
        throw $e;
    }
    
    return $details;
}

function getGamesChartData(string $period): array {
    $conn = getConnection();
    $data = [
        'daily_games' => [],
        'revenue_trend' => [],
        'player_activity' => []
    ];
    
    try {
        // Daily games count
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as games_count,
                SUM(players_count) as total_players,
                SUM(ticket_price * players_count) as revenue
            FROM games 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $stmt->bind_param("i", $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data['daily_games'][] = [
                'date' => $row['date'],
                'count' => intval($row['games_count'])
            ];
            $data['revenue_trend'][] = [
                'date' => $row['date'],
                'revenue' => floatval($row['revenue'])
            ];
            $data['player_activity'][] = [
                'date' => $row['date'],
                'players' => intval($row['total_players'])
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get games chart data error: " . $e->getMessage());
    }
    
    return $data;
}

function exportGamesReportToCSV(string $startDate, string $endDate): string {
    $conn = getConnection();
    $csv = "";
    
    try {
        $report = generateGamesReport($startDate, $endDate);
        
        // Header
        $csv .= "GAMES REPORT - {$startDate} to {$endDate}\n\n";
        
        // Summary
        $csv .= "SUMMARY\n";
        $csv .= "Total Games,{$report['summary']['total_games']}\n";
        $csv .= "Completed Games,{$report['summary']['completed_games']}\n";
        $csv .= "Active Games,{$report['summary']['active_games']}\n";
        $csv .= "Total Players,{$report['summary']['total_players']}\n";
        $csv .= "Average Players per Game," . round($report['summary']['avg_players_per_game'], 2) . "\n";
        $csv .= "Total Jackpots," . formatCurrency($report['summary']['total_jackpots']) . "\n";
        $csv .= "Total Ticket Revenue," . formatCurrency($report['summary']['total_ticket_revenue']) . "\n\n";
        
        // Daily breakdown
        $csv .= "DAILY GAMES BREAKDOWN\n";
        $csv .= "Date,Games Created,Games Completed,Active Games,Total Players,Total Jackpots,Daily Revenue\n";
        foreach ($report['daily_games'] as $day) {
            $csv .= "{$day['date']},{$day['games_created']},{$day['games_completed']},{$day['games_active']},{$day['total_players']}," . 
                    formatCurrency($day['total_jackpots']) . "," . formatCurrency($day['daily_revenue']) . "\n";
        }
        
        $csv .= "\nGAME PERFORMANCE\n";
        $csv .= "Game Name,Type,Total Games,Completed Games,Avg Players,Avg Jackpot,Total Revenue,Avg Duration\n";
        foreach ($report['game_performance'] as $game) {
            $csv .= "\"{$game['name']}\",{$game['game_type']},{$game['total_games']},{$game['completed_games']}," . 
                    round($game['avg_players'], 2) . "," . formatCurrency($game['avg_jackpot']) . "," . 
                    formatCurrency($game['total_revenue']) . "," . round($game['avg_duration'], 2) . "\n";
        }
        
        $csv .= "\nPOPULAR GAMES\n";
        $csv .= "ID,Name,Players,Jackpot,Ticket Price,Status,Created By,Created At\n";
        foreach ($report['popular_games'] as $game) {
            $csv .= "{$game['id']},\"{$game['name']}\",{$game['players']}," . 
                    formatCurrency($game['jackpot_amount']) . "," . formatCurrency($game['ticket_price']) . ",{$game['status']},\"{$game['created_by_user']}\",{$game['created_at']}\n";
        }
        
    } catch (Exception $e) {
        error_log("Export games report error: " . $e->getMessage());
    }
    
    return $csv;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Games Report - NetSA Bingo Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .report-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .table {
            margin: 0;
        }

        .table th {
            background: var(--light-color);
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid #e5e7eb;
        }

        .filter-form {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .btn-export {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-export:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .revenue-positive { color: var(--success-color); font-weight: 600; }
        .revenue-negative { color: var(--danger-color); font-weight: 600; }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .game-status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-playing { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .status-none { background: rgba(156, 163, 175, 0.1); color: #6b7280; }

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
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Games Report</h1>
                    <p class="text-muted">Comprehensive games analytics and performance metrics</p>
                </div>
                <div class="btn-group">
                    <button class="btn btn-export" onclick="exportGamesReport('csv')">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button class="btn btn-primary" onclick="generateGamesReport()">
                        <i class="fas fa-sync"></i> Refresh Report
                    </button>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="filter-form">
                <form id="gamesReportForm" class="row g-3">
                    <div class="col-md-4">
                        <label for="startDate" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="startDate" name="start_date" 
                               value="<?php echo $startDate; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="endDate" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="endDate" name="end_date" 
                               value="<?php echo $endDate; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-md-2 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($gamesReport['summary']['total_games'] ?? 0); ?></div>
                        <div class="stat-label">Total Games</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo number_format($gamesReport['summary']['completed_games'] ?? 0); ?></div>
                        <div class="stat-label">Completed Games</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card info">
                        <div class="stat-value"><?php echo number_format($gamesReport['summary']['active_games'] ?? 0); ?></div>
                        <div class="stat-label">Active Games</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card warning">
                        <div class="stat-value"><?php echo number_format($gamesReport['summary']['total_players'] ?? 0); ?></div>
                        <div class="stat-label">Total Players</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo round($gamesReport['summary']['avg_players_per_game'] ?? 0, 1); ?></div>
                        <div class="stat-label">Avg Players/Game</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo formatCurrency($gamesReport['summary']['total_ticket_revenue'] ?? 0); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Generating games report...</p>
            </div>

            <!-- Report Content -->
            <div id="reportContent">
                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="report-card">
                            <h5 class="mb-3">Daily Games Trend</h5>
                            <div class="chart-container">
                                <canvas id="dailyGamesChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="report-card">
                            <h5 class="mb-3">Revenue Trend</h5>
                            <div class="chart-container">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="report-card">
                            <h5 class="mb-3">Player Activity</h5>
                            <div class="chart-container">
                                <canvas id="playerActivityChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daily Games Breakdown -->
                <div class="report-card">
                    <h5 class="mb-3">Daily Games Breakdown</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Games Created</th>
                                    <th>Games Completed</th>
                                    <th>Active Games</th>
                                    <th>Total Players</th>
                                    <th>Total Jackpots</th>
                                    <th>Daily Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($gamesReport['daily_games'])): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No data available for the selected period</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($gamesReport['daily_games'] as $day): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($day['date'])); ?></td>
                                            <td><?php echo number_format($day['games_created']); ?></td>
                                            <td><?php echo number_format($day['games_completed']); ?></td>
                                            <td><?php echo number_format($day['games_active']); ?></td>
                                            <td><?php echo number_format($day['total_players']); ?></td>
                                            <td class="revenue-positive"><?php echo formatCurrency($day['total_jackpots']); ?></td>
                                            <td class="revenue-positive"><?php echo formatCurrency($day['daily_revenue']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Game Performance & Popular Games -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Game Performance</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Game Name</th>
                                            <th>Type</th>
                                            <th>Total Games</th>
                                            <th>Avg Players</th>
                                            <th>Total Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($gamesReport['game_performance'])): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">No performance data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach (array_slice($gamesReport['game_performance'], 0, 5) as $game): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($game['name']); ?></td>
                                                    <td><?php echo ucfirst($game['game_type']); ?></td>
                                                    <td><?php echo number_format($game['total_games']); ?></td>
                                                    <td><?php echo round($game['avg_players'], 1); ?></td>
                                                    <td class="revenue-positive"><?php echo formatCurrency($game['total_revenue']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Most Popular Games</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Game Name</th>
                                            <th>Players</th>
                                            <th>Jackpot</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($gamesReport['popular_games'])): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">No popular games data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($gamesReport['popular_games'] as $game): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($game['name']); ?></td>
                                                    <td><?php echo number_format($game['players_count']); ?></td>
                                                    <td class="revenue-positive"><?php echo formatCurrency($game['jackpot_amount']); ?></td>
                                                    <td>
                                                        <span class="game-status status-<?php echo $game['status']; ?>">
                                                            <?php echo ucfirst($game['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="action-buttons">
                                                            <button class="btn-action btn-view" onclick="viewGameDetails(<?php echo $game['id']; ?>)" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Player Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Player Statistics</h5>
                            <div class="row">
                                <div class="col-6">
                                    <p><strong>Unique Players:</strong> <?php echo number_format($gamesReport['player_statistics']['unique_players'] ?? 0); ?></p>
                                    <p><strong>Total Participations:</strong> <?php echo number_format($gamesReport['player_statistics']['total_participations'] ?? 0); ?></p>
                                    <p><strong>Total Wins:</strong> <?php echo number_format($gamesReport['player_statistics']['total_wins'] ?? 0); ?></p>
                                </div>
                                <div class="col-6">
                                    <p><strong>Average Stake:</strong> <?php echo formatCurrency($gamesReport['player_statistics']['avg_stake'] ?? 0); ?></p>
                                    <p><strong>Total Winnings:</strong> <?php echo formatCurrency($gamesReport['player_statistics']['total_winnings'] ?? 0); ?></p>
                                    <p><strong>Win Rate:</strong> <?php echo ($gamesReport['player_statistics']['win_rate'] ?? 0) . '%'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Revenue by Game Type</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Game Type</th>
                                            <th>Total Games</th>
                                            <th>Total Revenue</th>
                                            <th>Avg Revenue/Game</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($gamesReport['revenue_by_game'])): ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted">No revenue data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($gamesReport['revenue_by_game'] as $type): ?>
                                                <tr>
                                                    <td><?php echo ucfirst($type['game_type']); ?></td>
                                                    <td><?php echo number_format($type['total_games']); ?></td>
                                                    <td class="revenue-positive"><?php echo formatCurrency($type['total_revenue']); ?></td>
                                                    <td><?php echo formatCurrency($type['avg_revenue_per_game']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Game Details Modal -->
    <div class="modal fade" id="gameDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Game Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="gameDetailsContent">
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
        let dailyGamesChart = null;
        let revenueChart = null;
        let playerActivityChart = null;
        let gameDetailsModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
            gameDetailsModal = new bootstrap.Modal(document.getElementById('gameDetailsModal'));
            
            // Handle form submission
            document.getElementById('gamesReportForm').addEventListener('submit', function(e) {
                e.preventDefault();
                generateGamesReport();
            });
        });

        function initializeCharts() {
            const chartData = <?php echo json_encode($chartData); ?>;
            
            // Daily Games Chart
            const ctx1 = document.getElementById('dailyGamesChart').getContext('2d');
            dailyGamesChart = new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: chartData.daily_games.map(d => d.date),
                    datasets: [{
                        label: 'Games Created',
                        data: chartData.daily_games.map(d => d.count),
                        backgroundColor: '#6366f1',
                        borderColor: '#6366f1',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Revenue Chart
            const ctx2 = document.getElementById('revenueChart').getContext('2d');
            revenueChart = new Chart(ctx2, {
                type: 'line',
                data: {
                    labels: chartData.revenue_trend.map(d => d.date),
                    datasets: [{
                        label: 'Revenue',
                        data: chartData.revenue_trend.map(d => d.revenue),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value);
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Revenue: ' + formatCurrency(context.parsed.y);
                                }
                            }
                        }
                    }
                }
            });

            // Player Activity Chart
            const ctx3 = document.getElementById('playerActivityChart').getContext('2d');
            playerActivityChart = new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: chartData.player_activity.map(d => d.date),
                    datasets: [{
                        label: 'Total Players',
                        data: chartData.player_activity.map(d => d.players),
                        backgroundColor: '#f59e0b',
                        borderColor: '#f59e0b',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        function generateGamesReport() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            // Show loading spinner
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('reportContent').style.display = 'none';

            fetch('games-report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_games_report&start_date=${startDate}&end_date=${endDate}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateReportDisplay(data.data);
                    updateCharts(data.data);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to generate games report', 'error');
            })
            .finally(() => {
                // Hide loading spinner
                document.getElementById('loadingSpinner').style.display = 'none';
                document.getElementById('reportContent').style.display = 'block';
            });
        }

        function updateReportDisplay(data) {
            // Update the report display with new data
            location.reload(); // Simple approach - reload page with new data
        }

        function updateCharts(data) {
            // Update charts with new data
            // This would require extracting chart data from the report
            location.reload();
        }

        function viewGameDetails(gameId) {
            fetch('games-report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_game_details&game_id=${gameId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayGameDetails(data.data);
                    gameDetailsModal.show();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load game details', 'error');
            });
        }

        function displayGameDetails(data) {
            const game = data.game;
            const stats = data.statistics;
            const players = data.top_players;

            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Game Information</h6>
                        <p><strong>ID:</strong> ${game.id}</p>
                        <p><strong>Name:</strong> ${game.name}</p>
                        <p><strong>Type:</strong> ${game.game_type}</p>
                        <p><strong>Status:</strong> <span class="game-status status-${game.status}">${game.status}</span></p>
                        <p><strong>Players:</strong> ${game.players_count}</p>
                        <p><strong>Jackpot:</strong> ${formatCurrency(game.jackpot_amount)}</p>
                        <p><strong>Ticket Price:</strong> ${formatCurrency(game.ticket_price)}</p>
                        <p><strong>Created By:</strong> ${game.created_by_user || 'System'}</p>
                        <p><strong>Created At:</strong> ${new Date(game.created_at).toLocaleString()}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Game Statistics</h6>
                        <p><strong>Total Participants:</strong> ${stats.total_participants || 0}</p>
                        <p><strong>Total Stakes:</strong> ${formatCurrency(stats.total_stakes || 0)}</p>
                        <p><strong>Total Prizes:</strong> ${formatCurrency(stats.total_prizes || 0)}</p>
                        <p><strong>Total Winners:</strong> ${stats.total_winners || 0}</p>
                        <p><strong>Average Stake:</strong> ${formatCurrency(stats.avg_stake || 0)}</p>
                    </div>
                </div>
                <hr>
                <h6>Top Players</h6>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Stake Amount</th>
                                <th>Prize Amount</th>
                                <th>Won</th>
                                <th>Completed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${players.length === 0 ? '<tr><td colspan="5" class="text-center">No players found</td></tr>' :
                                players.map(player => `
                                    <tr>
                                        <td>${player.username}</td>
                                        <td>${formatCurrency(player.stake_amount)}</td>
                                        <td class="revenue-positive">${formatCurrency(player.prize_amount)}</td>
                                        <td>${player.bingo_achieved ? 'Yes' : 'No'}</td>
                                        <td>${player.completed_at ? new Date(player.completed_at).toLocaleString() : 'N/A'}</td>
                                    </tr>
                                `).join('')
                            }
                        </tbody>
                    </table>
                </div>
            `;
            
            document.getElementById('gameDetailsContent').innerHTML = content;
        }

        function exportGamesReport(format) {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            Swal.fire({
                title: 'Export Games Report',
                text: `Do you want to export the games report from ${startDate} to ${endDate}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, export!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('games-report.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=export_games_report&start_date=${startDate}&end_date=${endDate}&format=${format}`
                    })
                    .then(response => {
                        if (response.ok) {
                            return response.blob();
                        }
                        throw new Error('Export failed');
                    })
                    .then(blob => {
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `games_report_${new Date().toISOString().slice(0, 10)}.${format}`;
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        Swal.fire('Success!', 'Games report exported successfully', 'success');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to export games report', 'error');
                    });
                }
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
        const sidebarToggle = document.getElementById('sidebarToggle');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
    </script>
</body>
</html>
