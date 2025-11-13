<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || (!hasRole('admin') && !hasRole('superadmin'))) {
    header('Location: ../login.php');
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
// Date range filtering
$date_range = $_GET['date_range'] ?? '30days';
$custom_start = $_GET['start_date'] ?? null;
$custom_end = $_GET['end_date'] ?? null;

// Calculate date range
switch ($date_range) {
    case 'today':
        $start_date = date('Y-m-d 00:00:00');
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '7days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '30days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '90days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-90 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case 'custom':
        $start_date = $custom_start ? date('Y-m-d 00:00:00', strtotime($custom_start)) : date('Y-m-d 00:00:00', strtotime('-30 days'));
        $end_date = $custom_end ? date('Y-m-d 23:59:59', strtotime($custom_end)) : date('Y-m-d 23:59:59');
        break;
    default:
        $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $end_date = date('Y-m-d 23:59:59');
}

// Game analytics functions
function getGameOverview($conn, $start_date, $end_date) {
    $stats = [];
    
    // Total games played
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT gr.id) as total FROM game_rounds gr 
                           WHERE gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['games_played'] = $result->fetch_assoc()['total'];
    
    // Total cards purchased
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.id) as total FROM cards c 
                           JOIN game_rounds gr ON c.round_id = gr.id 
                           WHERE gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['cards_purchased'] = $result->fetch_assoc()['total'];
    
    // Total winners
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.user_id) as total FROM cards c 
                           JOIN game_rounds gr ON c.round_id = gr.id 
                           WHERE c.is_winner = 1 AND gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_winners'] = $result->fetch_assoc()['total'];
    
    // Total prize money paid
    $stmt = $conn->prepare("SELECT SUM(t.amount) as total FROM transactions t 
                           WHERE t.type = 'prize' AND t.status = 'completed' 
                           AND t.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_prizes'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Total revenue from games
    $stmt = $conn->prepare("SELECT SUM(t.amount) as total FROM transactions t 
                           WHERE t.type = 'purchase_card' AND t.status = 'completed' 
                           AND t.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_revenue'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Average game duration
    $stmt = $conn->prepare("SELECT AVG(TIMESTAMPDIFF(SECOND, gr.started_at, gr.ended_at)) as avg_duration 
                           FROM game_rounds gr 
                           WHERE gr.status = 'completed' AND gr.started_at IS NOT NULL 
                           AND gr.ended_at IS NOT NULL AND gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['avg_duration'] = round($result->fetch_assoc()['avg_duration'] ?? 0);
    
    // Active games
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM game_rounds 
                           WHERE status IN ('scheduled', 'in_progress')");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['active_games'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

function getGamePerformanceTrend($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(gr.created_at) as date, 
                           COUNT(DISTINCT gr.id) as games_played,
                           COUNT(DISTINCT c.id) as cards_purchased,
                           SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END) as winners,
                           SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END) as revenue
                           FROM game_rounds gr
                           LEFT JOIN cards c ON gr.id = c.round_id
                           LEFT JOIN transactions t ON DATE(t.created_at) = DATE(gr.created_at) AND t.type = 'purchase_card'
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY DATE(gr.created_at)
                           ORDER BY date");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

function getGameTypeStats($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT g.name, g.game_type, g.ticket_price, g.jackpot_amount,
                           COUNT(DISTINCT gr.id) as games_played,
                           COUNT(DISTINCT c.id) as total_cards,
                           COUNT(DISTINCT gp.user_id) as unique_players,
                           COALESCE(SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END), 0) as total_winners,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as revenue,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as prizes_paid
                           FROM games g
                           LEFT JOIN game_rounds gr ON g.id = gr.game_id
                           LEFT JOIN cards c ON gr.id = c.round_id
                           LEFT JOIN game_players gp ON gr.id = gp.round_id
                           LEFT JOIN transactions t ON (t.type = 'purchase_card' OR t.type = 'prize') 
                           AND DATE(t.created_at) = DATE(gr.created_at)
                           WHERE gr.created_at BETWEEN ? AND ? OR gr.created_at IS NULL
                           GROUP BY g.id, g.name, g.game_type, g.ticket_price, g.jackpot_amount
                           ORDER BY games_played DESC");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

function getTopGamesByRevenue($conn, $start_date, $end_date, $limit = 10) {
    $data = [];
    $stmt = $conn->prepare("SELECT g.id, g.name, g.ticket_price, g.jackpot_amount,
                           COUNT(DISTINCT gr.id) as games_played,
                           COUNT(DISTINCT c.id) as total_cards,
                           COUNT(DISTINCT gp.user_id) as unique_players,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as revenue,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as prizes_paid,
                           (COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) - 
                            COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0)) as net_profit
                           FROM games g
                           LEFT JOIN game_rounds gr ON g.id = gr.game_id
                           LEFT JOIN cards c ON gr.id = c.round_id
                           LEFT JOIN game_players gp ON gr.id = gp.round_id
                           LEFT JOIN transactions t ON (t.type = 'purchase_card' OR t.type = 'prize') 
                           AND t.created_at BETWEEN ? AND ?
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY g.id, g.name, g.ticket_price, g.jackpot_amount
                           HAVING revenue > 0
                           ORDER BY revenue DESC
                           LIMIT ?");
    $stmt->bind_param("ssssi", $start_date, $end_date, $start_date, $end_date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

function getGameStatistics($conn, $start_date, $end_date) {
    $data = [];
    
    // Most popular games (by player count)
    $stmt = $conn->prepare("SELECT g.name, COUNT(DISTINCT gp.user_id) as player_count,
                           AVG(g.ticket_price) as avg_ticket_price
                           FROM games g
                           JOIN game_rounds gr ON g.id = gr.game_id
                           JOIN game_players gp ON gr.id = gp.round_id
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY g.id, g.name
                           ORDER BY player_count DESC
                           LIMIT 10");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['popular_games'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Games with highest win rates
    $stmt = $conn->prepare("SELECT g.name, 
                           COUNT(DISTINCT c.id) as total_cards,
                           COALESCE(SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END), 0) as winners,
                           (COALESCE(SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END), 0) / COUNT(DISTINCT c.id)) * 100 as win_rate
                           FROM games g
                           JOIN game_rounds gr ON g.id = gr.game_id
                           JOIN cards c ON gr.id = c.round_id
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY g.id, g.name
                           HAVING total_cards >= 10
                           ORDER BY win_rate DESC
                           LIMIT 10");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['high_win_rate_games'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Peak playing hours
    $stmt = $conn->prepare("SELECT HOUR(gr.created_at) as hour, COUNT(*) as games_count,
                           COUNT(DISTINCT gp.user_id) as player_count
                           FROM game_rounds gr
                           LEFT JOIN game_players gp ON gr.id = gp.round_id
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY HOUR(gr.created_at)
                           ORDER BY games_count DESC");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['peak_hours'] = $result->fetch_all(MYSQLI_ASSOC);
    
    return $data;
}

function getCardStatistics($conn, $start_date, $end_date) {
    $data = [];
    
    // Card selection patterns
    $stmt = $conn->prepare("SELECT c.selected_number, COUNT(*) as selection_count,
                           (COUNT(*) / (SELECT COUNT(*) FROM cards c2 
                           JOIN game_rounds gr2 ON c2.round_id = gr2.id 
                           WHERE gr2.created_at BETWEEN ? AND ?)) * 100 as selection_percentage
                           FROM cards c
                           JOIN game_rounds gr ON c.round_id = gr.id
                           WHERE gr.created_at BETWEEN ? AND ? AND c.selected_number IS NOT NULL
                           GROUP BY c.selected_number
                           ORDER BY selection_count DESC
                           LIMIT 15");
    $stmt->bind_param("ssss", $start_date, $end_date, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['popular_numbers'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Winning patterns
    $stmt = $conn->prepare("SELECT gr.winning_pattern, COUNT(*) as pattern_count,
                           COUNT(DISTINCT c.user_id) as unique_winners
                           FROM game_rounds gr
                           JOIN cards c ON gr.id = c.round_id AND c.is_winner = 1
                           WHERE gr.created_at BETWEEN ? AND ? AND gr.winning_pattern IS NOT NULL
                           GROUP BY gr.winning_pattern
                           ORDER BY pattern_count DESC");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['winning_patterns'] = $result->fetch_all(MYSQLI_ASSOC);
    
    return $data;
}

function getRevenueAnalysis($conn, $start_date, $end_date) {
    $data = [];
    
    // Daily revenue breakdown
    $stmt = $conn->prepare("SELECT DATE(t.created_at) as date,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as card_revenue,
                           COALESCE(SUM(CASE WHEN t.type = 'fee' THEN t.amount ELSE 0 END), 0) as fee_revenue,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as prizes_paid,
                           COALESCE(SUM(CASE WHEN t.type IN ('purchase_card', 'fee') THEN t.amount ELSE 0 END), 0) - 
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as net_revenue
                           FROM transactions t
                           WHERE t.created_at BETWEEN ? AND ?
                           GROUP BY DATE(t.created_at)
                           ORDER BY date");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['daily_revenue'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Revenue by game type
    $stmt = $conn->prepare("SELECT g.name, g.ticket_price,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as revenue,
                           COUNT(DISTINCT t.id) as transaction_count
                           FROM games g
                           JOIN game_rounds gr ON g.id = gr.game_id
                           JOIN transactions t ON DATE(t.created_at) = DATE(gr.created_at) AND t.type = 'purchase_card'
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY g.id, g.name, g.ticket_price
                           ORDER BY revenue DESC");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['revenue_by_game'] = $result->fetch_all(MYSQLI_ASSOC);
    
    return $data;
}

// Get data
$game_overview = getGameOverview($conn, $start_date, $end_date);
$performance_trend = getGamePerformanceTrend($conn, $start_date, $end_date);
$game_type_stats = getGameTypeStats($conn, $start_date, $end_date);
$top_revenue_games = getTopGamesByRevenue($conn, $start_date, $end_date);
$game_statistics = getGameStatistics($conn, $start_date, $end_date);
$card_statistics = getCardStatistics($conn, $start_date, $end_date);
$revenue_analysis = getRevenueAnalysis($conn, $start_date, $end_date);

// Log admin activity
logAdminActivity($_SESSION['admin_id'], 'viewed_game_analytics', 'Viewed game analytics dashboard', $_SERVER['REMOTE_ADDR']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Analytics - NetSa Bingo Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #8b5cf6;
            --secondary-color: #3b82f6;
            --success-color: #22c55e;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-bg: #f8fafc;
            --card-shadow: 0 1px 3px rgba(0,0,0,0.12);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--light-bg);
            color: var(--dark-color);
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            min-height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 4px 0;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .main-content {
            padding: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e5e7eb;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-change {
            font-size: 0.875rem;
            margin-top: 8px;
        }

        .stat-change.positive {
            color: var(--success-color);
        }

        .stat-change.negative {
            color: var(--danger-color);
        }

        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark-color);
        }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e5e7eb;
        }

        .table thead th {
            border-bottom: 2px solid #e5e7eb;
            font-weight: 600;
            color: var(--dark-color);
            background: var(--light-bg);
        }

        .game-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .game-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .game-details .name {
            font-weight: 600;
            color: var(--dark-color);
        }

        .game-details .price {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .metric-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .metric-badge.success {
            background: #dcfce7;
            color: #166534;
        }

        .metric-badge.warning {
            background: #fef3c7;
            color: #92400e;
        }

        .metric-badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .metric-badge.info {
            background: #dbeafe;
            color: #1e40af;
        }

        .date-filter {
            background: white;
            border-radius: 8px;
            padding: 16px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
        }

        .btn-export {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: background 0.2s ease;
        }

        .btn-export:hover {
            background: #7c3aed;
            color: white;
        }

        .profit-metric {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border-radius: 12px;
            border: 1px solid #bbf7d0;
        }

        .profit-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #166534;
        }

        .profit-label {
            color: #15803d;
            font-size: 0.875rem;
            margin-top: 8px;
        }

        .number-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 8px;
            margin-top: 16px;
        }

        .number-ball {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
            position: relative;
        }

        .number-ball .percentage {
            position: absolute;
            bottom: -20px;
            font-size: 0.7rem;
            color: #6b7280;
        }

        .pattern-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            margin: 4px;
        }

        .pattern-badge.line {
            background: #dbeafe;
            color: #1e40af;
        }

        .pattern-badge.full-house {
            background: #dcfce7;
            color: #166534;
        }

        .pattern-badge.diagonal {
            background: #fef3c7;
            color: #92400e;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-gamepad me-2"></i>Game Analytics
                    </h4>
                    <nav class="nav flex-column">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="analytics.php" class="nav-link">
                            <i class="fas fa-chart-bar me-2"></i>Overview
                        </a>
                        <a href="user-analytics.php" class="nav-link">
                            <i class="fas fa-users me-2"></i>User Analytics
                        </a>
                        <a href="game-analytics.php" class="nav-link active">
                            <i class="fas fa-gamepad me-2"></i>Game Analytics
                        </a>
                        <a href="users.php" class="nav-link">
                            <i class="fas fa-user-cog me-2"></i>Users
                        </a>
                        <a href="games.php" class="nav-link">
                            <i class="fas fa-dice me-2"></i>Games
                        </a>
                        <a href="transactions.php" class="nav-link">
                            <i class="fas fa-exchange-alt me-2"></i>Transactions
                        </a>
                        <a href="documentation.php" class="nav-link">
                            <i class="fas fa-book me-2"></i>Documentation
                        </a>
                        <a href="support.php" class="nav-link">
                            <i class="fas fa-headset me-2"></i>Support
                        </a>
                        <a href="faq.php" class="nav-link">
                            <i class="fas fa-question-circle me-2"></i>FAQ
                        </a>
                        <a href="settings.php" class="nav-link">
                            <i class="fas fa-cog me-2"></i>Settings
                        </a>
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Game Analytics</h2>
                        <p class="text-muted">Comprehensive game performance and revenue analysis</p>
                    </div>
                    <div>
                        <button class="btn btn-export" onclick="exportData()">
                            <i class="fas fa-download me-2"></i>Export Report
                        </button>
                    </div>
                </div>

                <!-- Date Filter -->
                <div class="date-filter">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <label for="date_range" class="form-label">Date Range</label>
                            <select class="form-select" id="date_range" onchange="updateDateRange()">
                                <option value="today" <?php echo $date_range === 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="7days" <?php echo $date_range === '7days' ? 'selected' : ''; ?>>Last 7 Days</option>
                                <option value="30days" <?php echo $date_range === '30days' ? 'selected' : ''; ?>>Last 30 Days</option>
                                <option value="90days" <?php echo $date_range === '90days' ? 'selected' : ''; ?>>Last 90 Days</option>
                                <option value="custom" <?php echo $date_range === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="custom_start_div" style="display: <?php echo $date_range === 'custom' ? 'block' : 'none'; ?>;">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" value="<?php echo $custom_start ?? date('Y-m-d', strtotime('-30 days')); ?>">
                        </div>
                        <div class="col-md-3" id="custom_end_div" style="display: <?php echo $date_range === 'custom' ? 'block' : 'none'; ?>;">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" value="<?php echo $custom_end ?? date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary" onclick="applyFilter()">
                                <i class="fas fa-filter me-2"></i>Apply Filter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Game Overview Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-primary"><?php echo number_format($game_overview['games_played']); ?></div>
                                    <div class="stat-label">Games Played</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Active sessions
                                    </div>
                                </div>
                                <div class="text-primary opacity-50">
                                    <i class="fas fa-gamepad fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo number_format($game_overview['cards_purchased']); ?></div>
                                    <div class="stat-label">Cards Purchased</div>
                                    <div class="stat-change">
                                        <span class="metric-badge success">
                                            <?php echo $game_overview['games_played'] > 0 ? round($game_overview['cards_purchased'] / $game_overview['games_played'], 1) : 0; ?> avg/game
                                        </span>
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-ticket-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-warning">ETB <?php echo number_format($game_overview['total_revenue'], 2); ?></div>
                                    <div class="stat-label">Total Revenue</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Strong growth
                                    </div>
                                </div>
                                <div class="text-warning opacity-50">
                                    <i class="fas fa-dollar-sign fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-info"><?php echo number_format($game_overview['total_winners']); ?></div>
                                    <div class="stat-label">Total Winners</div>
                                    <div class="stat-change">
                                        <span class="metric-badge info">
                                            <?php echo $game_overview['cards_purchased'] > 0 ? round(($game_overview['total_winners'] / $game_overview['cards_purchased']) * 100, 1) : 0; ?>% win rate
                                        </span>
                                    </div>
                                </div>
                                <div class="text-info opacity-50">
                                    <i class="fas fa-trophy fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Game Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-danger">ETB <?php echo number_format($game_overview['total_prizes'], 2); ?></div>
                                    <div class="stat-label">Prizes Paid</div>
                                    <div class="stat-change">
                                        <span class="metric-badge warning">
                                            <?php echo $game_overview['total_revenue'] > 0 ? round(($game_overview['total_prizes'] / $game_overview['total_revenue']) * 100, 1) : 0; ?>% payout
                                        </span>
                                    </div>
                                </div>
                                <div class="text-danger opacity-50">
                                    <i class="fas fa-gift fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo gmdate('i:s', $game_overview['avg_duration']); ?></div>
                                    <div class="stat-label">Avg Game Duration</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-clock"></i> Per game
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-stopwatch fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-primary"><?php echo number_format($game_overview['active_games']); ?></div>
                                    <div class="stat-label">Active Games</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-play"></i> Live now
                                    </div>
                                </div>
                                <div class="text-primary opacity-50">
                                    <i class="fas fa-play-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="profit-metric">
                            <div class="profit-value">ETB <?php echo number_format($game_overview['total_revenue'] - $game_overview['total_prizes'], 2); ?></div>
                            <div class="profit-label">Net Profit (Revenue - Prizes)</div>
                            <small class="text-muted">
                                Profit margin: <?php echo $game_overview['total_revenue'] > 0 ? round((($game_overview['total_revenue'] - $game_overview['total_prizes']) / $game_overview['total_revenue']) * 100, 1) : 0; ?>%
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1 -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-line me-2 text-primary"></i>
                                Game Performance Trend
                            </div>
                            <canvas id="performanceChart" height="100"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-pie me-2 text-success"></i>
                                Revenue by Game Type
                            </div>
                            <canvas id="revenueChart" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-bar me-2 text-info"></i>
                                Peak Playing Hours
                            </div>
                            <canvas id="peakHoursChart" height="150"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-line me-2 text-warning"></i>
                                Daily Revenue Trend
                            </div>
                            <canvas id="dailyRevenueChart" height="150"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Revenue Games -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-crown me-2 text-warning"></i>
                                    Top Games by Revenue
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Game</th>
                                            <th>Games Played</th>
                                            <th>Cards Sold</th>
                                            <th>Players</th>
                                            <th>Revenue</th>
                                            <th>Prizes Paid</th>
                                            <th>Net Profit</th>
                                            <th>Profit Margin</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_revenue_games as $game): ?>
                                        <tr>
                                            <td>
                                                <div class="game-info">
                                                    <div class="game-icon">
                                                        <i class="fas fa-dice"></i>
                                                    </div>
                                                    <div class="game-details">
                                                        <div class="name"><?php echo htmlspecialchars($game['name']); ?></div>
                                                        <div class="price">ETB <?php echo number_format($game['ticket_price'], 2); ?> per card</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo number_format($game['games_played']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo number_format($game['total_cards']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($game['unique_players']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-warning">ETB <?php echo number_format($game['revenue'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-danger">ETB <?php echo number_format($game['prizes_paid'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">ETB <?php echo number_format($game['net_profit'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="metric-badge <?php echo ($game['revenue'] > 0 && ($game['net_profit'] / $game['revenue']) > 0.3) ? 'success' : 'warning'; ?>">
                                                    <?php echo $game['revenue'] > 0 ? round(($game['net_profit'] / $game['revenue']) * 100, 1) : 0; ?>%
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Popular Numbers & Patterns -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-hashtag me-2 text-primary"></i>
                                    Most Popular Numbers
                                </h5>
                            </div>
                            <div class="number-grid">
                                <?php foreach (array_slice($card_statistics['popular_numbers'], 0, 12) as $number): ?>
                                <div class="number-ball" title="Selected <?php echo number_format($number['selection_count']); ?> times">
                                    <?php echo $number['selected_number']; ?>
                                    <span class="percentage"><?php echo round($number['selection_percentage'], 1); ?>%</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-shapes me-2 text-success"></i>
                                    Winning Patterns
                                </h5>
                            </div>
                            <div class="row">
                                <?php foreach ($card_statistics['winning_patterns'] as $pattern): ?>
                                <div class="col-md-6 mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="pattern-badge <?php echo strtolower(str_replace('_', '-', $pattern['winning_pattern'])); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $pattern['winning_pattern'])); ?>
                                        </span>
                                        <span class="badge bg-info"><?php echo number_format($pattern['pattern_count']); ?> wins</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- High Win Rate Games -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-percentage me-2 text-success"></i>
                                    Games with Highest Win Rates
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Game</th>
                                            <th>Total Cards</th>
                                            <th>Winners</th>
                                            <th>Win Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($game_statistics['high_win_rate_games'] as $game): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($game['name']); ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo number_format($game['total_cards']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($game['winners']); ?></span>
                                            </td>
                                            <td>
                                                <span class="metric-badge success">
                                                    <?php echo round($game['win_rate'], 1); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart data
        const performanceData = <?php echo json_encode($performance_trend); ?>;
        const revenueByGame = <?php echo json_encode($revenue_analysis['revenue_by_game']); ?>;
        const peakHours = <?php echo json_encode($game_statistics['peak_hours']); ?>;
        const dailyRevenue = <?php echo json_encode($revenue_analysis['daily_revenue']); ?>;

        // Performance Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: performanceData.map(d => d.date),
                datasets: [
                    {
                        label: 'Games Played',
                        data: performanceData.map(d => d.games_played),
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    },
                    {
                        label: 'Cards Purchased',
                        data: performanceData.map(d => d.cards_purchased),
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    },
                    {
                        label: 'Winners',
                        data: performanceData.map(d => d.winners),
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Revenue by Game Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'doughnut',
            data: {
                labels: revenueByGame.map(d => d.name),
                datasets: [{
                    data: revenueByGame.map(d => d.revenue),
                    backgroundColor: [
                        '#8b5cf6',
                        '#3b82f6',
                        '#22c55e',
                        '#f59e0b',
                        '#ef4444'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Peak Hours Chart
        const peakHoursCtx = document.getElementById('peakHoursChart').getContext('2d');
        new Chart(peakHoursCtx, {
            type: 'bar',
            data: {
                labels: peakHours.map(d => d.hour + ':00'),
                datasets: [{
                    label: 'Games Played',
                    data: peakHours.map(d => d.games_count),
                    backgroundColor: '#3b82f6',
                    borderColor: '#3b82f6',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Daily Revenue Chart
        const dailyRevenueCtx = document.getElementById('dailyRevenueChart').getContext('2d');
        new Chart(dailyRevenueCtx, {
            type: 'line',
            data: {
                labels: dailyRevenue.map(d => d.date),
                datasets: [
                    {
                        label: 'Net Revenue',
                        data: dailyRevenue.map(d => d.net_revenue),
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Card Revenue',
                        data: dailyRevenue.map(d => d.card_revenue),
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'ETB ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Date range functions
        function updateDateRange() {
            const dateRange = document.getElementById('date_range').value;
            const customStart = document.getElementById('custom_start_div');
            const customEnd = document.getElementById('custom_end_div');
            
            if (dateRange === 'custom') {
                customStart.style.display = 'block';
                customEnd.style.display = 'block';
            } else {
                customStart.style.display = 'none';
                customEnd.style.display = 'none';
            }
        }

        function applyFilter() {
            const dateRange = document.getElementById('date_range').value;
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            let url = 'game-analytics.php?date_range=' + dateRange;
            
            if (dateRange === 'custom' && startDate && endDate) {
                url += '&start_date=' + startDate + '&end_date=' + endDate;
            }
            
            window.location.href = url;
        }

        // Export function
        function exportData() {
            const dateRange = document.getElementById('date_range').value;
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            let url = 'export_game_analytics.php?date_range=' + dateRange;
            
            if (dateRange === 'custom' && startDate && endDate) {
                url += '&start_date=' + startDate + '&end_date=' + endDate;
            }
            
            window.open(url, '_blank');
        }

        // Auto-refresh every 5 minutes
        setInterval(() => {
            location.reload();
        }, 300000);
    </script>
</body>
</html>
