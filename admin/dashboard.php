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

// Get dashboard statistics
function getDashboardStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total Users
        $stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users WHERE status = 'active'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_users'] = $result->fetch_assoc()['total_users'];
        
        // Total Games
        $stmt = $conn->prepare("SELECT COUNT(*) as total_games FROM games");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_games'] = $result->fetch_assoc()['total_games'];
        
        // Active Games
        $stmt = $conn->prepare("SELECT COUNT(*) as active_games FROM games WHERE status = 'playing'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_games'] = $result->fetch_assoc()['active_games'];
        
        // Total Revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as total_revenue FROM transactions WHERE type = 'credit' AND amount > 0");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_revenue'] = $result->fetch_assoc()['total_revenue'] ?? 0;
        
        // Today's Revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as today_revenue FROM transactions WHERE type = 'credit' AND DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['today_revenue'] = $result->fetch_assoc()['today_revenue'] ?? 0;
        
        // Total Cards Sold
        $stmt = $conn->prepare("SELECT COUNT(*) as total_cards FROM confirmed_cards WHERE status = 'confirmed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_cards'] = $result->fetch_assoc()['total_cards'];
        
        // Active Players (users with activity in last 24 hours)
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as active_players FROM user_activities WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_players'] = $result->fetch_assoc()['active_players'];
        
        // Pending Confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as pending_confirmations FROM confirmed_cards WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['pending_confirmations'] = $result->fetch_assoc()['pending_confirmations'];
        
    } catch (Exception $e) {
        error_log("Get dashboard stats error: " . $e->getMessage());
        // Set default values on error
        $stats = [
            'total_users' => 0,
            'total_games' => 0,
            'active_games' => 0,
            'total_revenue' => 0,
            'today_revenue' => 0,
            'total_cards' => 0,
            'active_players' => 0,
            'pending_confirmations' => 0
        ];
    }
    
    return $stats;
}

// Get recent activities
function getRecentActivities($limit = 10) {
    $conn = getConnection();
    $activities = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT ua.*, u.username 
            FROM user_activities ua 
            LEFT JOIN users u ON ua.user_id = u.id 
            ORDER BY ua.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get recent activities error: " . $e->getMessage());
    }
    
    return $activities;
}

// Get recent games
function getRecentGames($limit = 5) {
    $conn = getConnection();
    $games = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT g.*, u.username as creator_name 
            FROM games g 
            LEFT JOIN users u ON g.created_by_user_id = u.id 
            ORDER BY g.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $games[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get recent games error: " . $e->getMessage());
    }
    
    return $games;
}

// Get top players
function getTopPlayers($limit = 5) {
    $conn = getConnection();
    $players = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT u.username, u.email, w.balance, 
                   COUNT(DISTINCT g.id) as games_played,
                   COALESCE(SUM(gh.prize_amount), 0) as total_winnings
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id
            LEFT JOIN games g ON u.id = g.created_by_user_id
            LEFT JOIN game_history gh ON u.id = gh.user_id
            WHERE u.status = 'active'
            GROUP BY u.id, u.username, u.email, w.balance
            ORDER BY w.balance DESC, total_winnings DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get top players error: " . $e->getMessage());
    }
    
    return $players;
}

// Get revenue data for chart
function getRevenueData($days = 7) {
    $conn = getConnection();
    $data = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT DATE(created_at) as date, SUM(amount) as revenue
            FROM transactions 
            WHERE type = 'credit' AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        $stmt->bind_param("i", $days);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get revenue data error: " . $e->getMessage());
    }
    
    return $data;
}

// Get all data
$stats = getDashboardStats();
$recentActivities = getRecentActivities();
$recentGames = getRecentGames();
$topPlayers = getTopPlayers();
$revenueData = getRevenueData();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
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
            --sidebar-width: 280px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: var(--header-height);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: calc(100vh - var(--header-height));
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        /* Dashboard Header */
        .dashboard-header {
            margin-bottom: 2rem;
        }

        .dashboard-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: #6b7280;
            font-size: 1rem;
        }

        /* Stats Cards */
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
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }

        .stat-card.success::before {
            background: var(--success-color);
        }

        .stat-card.warning::before {
            background: var(--warning-color);
        }

        .stat-card.danger::before {
            background: var(--danger-color);
        }

        .stat-card.info::before {
            background: var(--info-color);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.primary {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
            color: var(--primary-color);
        }

        .stat-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .stat-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .stat-icon.danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .stat-icon.info {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info-color);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .stat-change {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .stat-change.positive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .stat-change.negative {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .chart-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }

        .chart-action-btn {
            background: var(--light-color);
            border: none;
            padding: 0.5rem;
            border-radius: 8px;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .chart-action-btn:hover {
            background: var(--primary-color);
            color: white;
        }

        /* Tables Section */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .table-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .table-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .view-all-btn {
            background: transparent;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 0.375rem 0.75rem;
            border-radius: 8px;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .view-all-btn:hover {
            background: var(--primary-color);
            color: white;
        }

        /* Custom Table Styles */
        .custom-table {
            width: 100%;
            border-collapse: collapse;
        }

        .custom-table th {
            text-align: left;
            padding: 0.75rem;
            border-bottom: 2px solid var(--light-color);
            font-weight: 600;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .custom-table td {
            padding: 0.75rem;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.875rem;
        }

        .custom-table tbody tr:hover {
            background: #f9fafb;
        }

        .badge-status {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-status.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .badge-status.pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .badge-status.inactive {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        /* Activity Feed */
        .activity-feed {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            display: flex;
            gap: 0.75rem;
            padding: 1rem 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.875rem;
        }

        .activity-icon.info {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info-color);
        }

        .activity-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .activity-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .activity-icon.danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .activity-content {
            flex: 1;
        }

        .activity-text {
            font-size: 0.875rem;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .activity-time {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-card {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(139, 92, 246, 0.05) 100%);
            border: 1px solid rgba(99, 102, 241, 0.1);
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
            text-decoration: none;
            color: var(--dark-color);
            transition: all 0.3s ease;
        }

        .action-card:hover {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.2);
        }

        .action-icon {
            font-size: 2rem;
            margin-bottom: 0.75rem;
            color: var(--primary-color);
        }

        .action-card:hover .action-icon {
            color: white;
        }

        .action-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .action-description {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .action-card:hover .action-description {
            color: rgba(255, 255, 255, 0.9);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 80px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .charts-grid,
            .tables-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0.75rem;
            }
            
            .dashboard-title {
                font-size: 1.5rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .actions-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 0.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .chart-card,
            .table-card,
            .quick-actions {
                padding: 1rem;
            }
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(99, 102, 241, 0.3);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }

        .empty-state h6 {
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .empty-state p {
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">Dashboard Overview</h1>
            <p class="dashboard-subtitle">Welcome back, <?php echo sanitizeInput($currentUser['username']); ?>! Here's what's happening with your NetSA Bingo platform today.</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        12%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">Total Users</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-gamepad"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        8%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_games']); ?></div>
                <div class="stat-label">Total Games</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        5%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_games']); ?></div>
                <div class="stat-label">Active Games</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info">
                        <i class="fas fa-coins"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        23%
                    </span>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        15%
                    </span>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['today_revenue']); ?></div>
                <div class="stat-label">Today's Revenue</div>
            </div>

            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        18%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_cards']); ?></div>
                <div class="stat-label">Cards Sold</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <span class="stat-change negative">
                        <i class="fas fa-arrow-down"></i>
                        3%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_players']); ?></div>
                <div class="stat-label">Active Players (24h)</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <span class="stat-change negative">
                        <i class="fas fa-arrow-down"></i>
                        7%
                    </span>
                </div>
                <div class="stat-value"><?php echo number_format($stats['pending_confirmations']); ?></div>
                <div class="stat-label">Pending Confirmations</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="table-header">
                <h5 class="table-title">Quick Actions</h5>
            </div>
            <div class="actions-grid">
                <a href="create-game.php" class="action-card">
                    <i class="fas fa-plus-circle action-icon"></i>
                    <div class="action-title">Create Game</div>
                    <div class="action-description">Start a new bingo game</div>
                </a>
                <a href="create-user.php" class="action-card">
                    <i class="fas fa-user-plus action-icon"></i>
                    <div class="action-title">Add User</div>
                    <div class="action-description">Register new player</div>
                </a>
                <a href="transactions.php?action=new" class="action-card">
                    <i class="fas fa-plus action-icon"></i>
                    <div class="action-title">New Transaction</div>
                    <div class="action-description">Add manual transaction</div>
                </a>
                <a href="reports/daily-report.php" class="action-card">
                    <i class="fas fa-file-alt action-icon"></i>
                    <div class="action-title">Generate Report</div>
                    <div class="action-description">View analytics</div>
                </a>
            </div>
        </div>

      

            <div class="chart-card">
                <div class="chart-header">
                    <h5 class="chart-title">Games Status</h5>
                    <div class="chart-actions">
                        <button class="chart-action-btn" onclick="refreshGamesChart()">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <canvas id="gamesChart" height="200"></canvas>
            </div>
        </div>

        <!-- Tables Section -->
        <div class="tables-grid">
            <!-- Recent Games -->
            <div class="table-card">
                <div class="table-header">
                    <h5 class="table-title">Recent Games</h5>
                    <a href="games.php" class="view-all-btn">View All</a>
                </div>
                <?php if (!empty($recentGames)): ?>
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Game</th>
                                    <th>Status</th>
                                    <th>Players</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recentGames, 0, 5) as $game): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo sanitizeInput($game['name']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($game['created_at'])); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge-status <?php echo $game['status']; ?>">
                                                <?php echo ucfirst($game['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $game['players_count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-gamepad"></i>
                        <h6>No games yet</h6>
                        <p>Create your first game to get started</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Top Players -->
            <div class="table-card">
                <div class="table-header">
                    <h5 class="table-title">Top Players</h5>
                    <a href="users.php" class="view-all-btn">View All</a>
                </div>
                <?php if (!empty($topPlayers)): ?>
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Player</th>
                                    <th>Balance</th>
                                    <th>Winnings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($topPlayers, 0, 5) as $player): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo sanitizeInput($player['username']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $player['games_played']; ?> games</small>
                                            </div>
                                        </td>
                                        <td><?php echo formatCurrency($player['balance']); ?></td>
                                        <td><?php echo formatCurrency($player['total_winnings']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-trophy"></i>
                        <h6>No players yet</h6>
                        <p>Players will appear here once they start playing</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="table-card">
            <div class="table-header">
                <h5 class="table-title">Recent Activity</h5>
                <a href="activity-log.php" class="view-all-btn">View All</a>
            </div>
            <div class="activity-feed">
                <?php if (!empty($recentActivities)): ?>
                    <?php foreach (array_slice($recentActivities, 0, 10) as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon info">
                                <i class="fas fa-info"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-text">
                                    <strong><?php echo sanitizeInput($activity['username'] ?? 'System'); ?></strong>
                                    <?php echo sanitizeInput($activity['activity_type']); ?>
                                </div>
                                <div class="activity-time"><?php echo getTimeAgo($activity['created_at']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h6>No recent activity</h6>
                        <p>Activity will appear here as users interact with the platform</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Chart configurations
        const chartColors = {
            primary: '#6366f1',
            secondary: '#8b5cf6',
            success: '#10b981',
            danger: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6'
        };

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueData = <?php echo json_encode($revenueData); ?>;
        
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueData.map(item => new Date(item.date).toLocaleDateString()),
                datasets: [{
                    label: 'Revenue (ETB)',
                    data: revenueData.map(item => parseFloat(item.revenue)),
                    borderColor: chartColors.primary,
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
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
                            callback: function(value) {
                                return 'ETB ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Games Status Chart
        const gamesCtx = document.getElementById('gamesChart').getContext('2d');
        const gamesChart = new Chart(gamesCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Waiting', 'Completed'],
                datasets: [{
                    data: [
                        <?php echo $stats['active_games']; ?>,
                        <?php echo $stats['total_games'] - $stats['active_games']; ?>,
                        0
                    ],
                    backgroundColor: [
                        chartColors.success,
                        chartColors.warning,
                        chartColors.info
                    ],
                    borderWidth: 0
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

        // Utility Functions
        function getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);

            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
            if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
            if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
            return date.toLocaleDateString();
        }

        // Chart Functions
        function refreshRevenueChart() {
            // Show loading state
            revenueChart.data.datasets[0].data = revenueChart.data.datasets[0].data.map(() => 0);
            revenueChart.update();

            // Simulate API call
            setTimeout(() => {
                revenueChart.data.datasets[0].data = revenueData.map(item => parseFloat(item.revenue));
                revenueChart.update();
            }, 1000);
        }

        function refreshGamesChart() {
            // Show loading state
            gamesChart.data.datasets[0].data = [0, 0, 0];
            gamesChart.update();

            // Simulate API call
            setTimeout(() => {
                gamesChart.data.datasets[0].data = [
                    <?php echo $stats['active_games']; ?>,
                    <?php echo $stats['total_games'] - $stats['active_games']; ?>,
                    0
                ];
                gamesChart.update();
            }, 1000);
        }

        function downloadRevenueChart() {
            const link = document.createElement('a');
            link.download = 'revenue-chart.png';
            link.href = revenueChart.toBase64Image();
            link.click();
        }

        // Auto-refresh dashboard data
        setInterval(() => {
            // Refresh stats cards
            location.reload();
        }, 60000); // Refresh every minute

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

        // Listen for sidebar changes
        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });

        // Initialize
        updateMainContentMargin();

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + R to refresh dashboard
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                location.reload();
            }
        });

        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
