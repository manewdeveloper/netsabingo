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
$date_range = $_GET['date_range'] ?? '7days';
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
        $start_date = $custom_start ? date('Y-m-d 00:00:00', strtotime($custom_start)) : date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = $custom_end ? date('Y-m-d 23:59:59', strtotime($custom_end)) : date('Y-m-d 23:59:59');
        break;
    default:
        $start_date = date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = date('Y-m-d 23:59:59');
}

// Get overall statistics
function getOverallStats($conn, $start_date, $end_date) {
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['new_users'] = $result->fetch_assoc()['total'];
        
        // Total games played
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT gr.id) as total FROM game_rounds gr 
                               WHERE gr.created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games_played'] = $result->fetch_assoc()['total'];
        
        // Total revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions 
                               WHERE type = 'purchase_card' AND status = 'completed' 
                               AND created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['revenue'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Total winners
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.user_id) as total FROM cards c 
                               JOIN game_rounds gr ON c.round_id = gr.id 
                               WHERE c.is_winner = 1 AND gr.created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['winners'] = $result->fetch_assoc()['total'];
        
        // Active users (users who played at least one game)
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT gp.user_id) as total FROM game_players gp 
                               JOIN game_rounds gr ON gp.round_id = gr.id 
                               WHERE gr.created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_users'] = $result->fetch_assoc()['total'];
        
        // Total transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions 
                               WHERE created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['transactions'] = $result->fetch_assoc()['total'];
        
        // Total prizes paid
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions 
                               WHERE type = 'prize' AND status = 'completed' 
                               AND created_at BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['prizes_paid'] = $result->fetch_assoc()['total'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Analytics error: " . $e->getMessage());
        // Return default values on error
        return [
            'new_users' => 0,
            'games_played' => 0,
            'revenue' => 0,
            'winners' => 0,
            'active_users' => 0,
            'transactions' => 0,
            'prizes_paid' => 0
        ];
    }
    
    return $stats;
}

// Get daily revenue data
function getDailyRevenue($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(created_at) as date, SUM(amount) as revenue 
                           FROM transactions 
                           WHERE type = 'purchase_card' AND status = 'completed' 
                           AND created_at BETWEEN ? AND ? 
                           GROUP BY DATE(created_at) 
                           ORDER BY date");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get user growth data
function getUserGrowth($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as users 
                           FROM users 
                           WHERE created_at BETWEEN ? AND ? 
                           GROUP BY DATE(created_at) 
                           ORDER BY date");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get game statistics
function getGameStats($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT g.name, COUNT(DISTINCT gr.id) as games_played, 
                           COUNT(DISTINCT gp.user_id) as unique_players,
                           COUNT(DISTINCT c.id) as total_cards,
                           COALESCE(SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END), 0) as winners
                           FROM games g
                           LEFT JOIN game_rounds gr ON g.id = gr.game_id
                           LEFT JOIN game_players gp ON gr.id = gp.round_id
                           LEFT JOIN cards c ON gr.id = c.round_id
                           WHERE gr.created_at BETWEEN ? AND ?
                           GROUP BY g.id, g.name
                           ORDER BY games_played DESC
                           LIMIT 10");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get top players
function getTopPlayers($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT u.username, u.email, 
                           COUNT(DISTINCT gp.round_id) as games_played,
                           COUNT(DISTINCT c.id) as cards_purchased,
                           SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END) as games_won,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as total_winnings,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as total_spent
                           FROM users u
                           LEFT JOIN game_players gp ON u.id = gp.user_id
                           LEFT JOIN game_rounds gr ON gp.round_id = gr.id
                           LEFT JOIN cards c ON gr.id = c.round_id AND c.user_id = u.id
                           LEFT JOIN transactions t ON u.id = t.user_id
                           WHERE (gr.created_at BETWEEN ? AND ? OR t.created_at BETWEEN ? AND ?)
                           GROUP BY u.id, u.username, u.email
                           HAVING games_played > 0
                           ORDER BY games_won DESC, total_winnings DESC
                           LIMIT 10");
    $stmt->bind_param("ssss", $start_date, $end_date, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get transaction breakdown
function getTransactionBreakdown($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT type, COUNT(*) as count, SUM(amount) as total_amount 
                           FROM transactions 
                           WHERE created_at BETWEEN ? AND ? 
                           GROUP BY type 
                           ORDER BY total_amount DESC");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get data
try {
    $overall_stats = getOverallStats($conn, $start_date, $end_date);
    $daily_revenue = getDailyRevenue($conn, $start_date, $end_date);
    $user_growth = getUserGrowth($conn, $start_date, $end_date);
    $game_stats = getGameStats($conn, $start_date, $end_date);
    $top_players = getTopPlayers($conn, $start_date, $end_date);
    $transaction_breakdown = getTransactionBreakdown($conn, $start_date, $end_date);
    
    // Log admin activity
    if (function_exists('logAdminActivity')) {
        logAdminActivity($currentUser['id'], 'viewed_analytics', 'Viewed analytics dashboard', $_SERVER['REMOTE_ADDR']);
    }
    
} catch (Exception $e) {
    error_log("Analytics page error: " . $e->getMessage());
    $error_message = "An error occurred while loading analytics data. Please try again later.";
    
    // Set default values to prevent page crashes
    $overall_stats = ['new_users' => 0, 'games_played' => 0, 'revenue' => 0, 'winners' => 0, 'active_users' => 0, 'transactions' => 0, 'prizes_paid' => 0];
    $daily_revenue = [];
    $user_growth = [];
    $game_stats = [];
    $top_players = [];
    $transaction_breakdown = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - NetSa Bingo Admin</title>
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

        .date-filter {
            background: white;
            border-radius: 8px;
            padding: 16px;
            box-shadow: var(--card-shadow);
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 40px;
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-chart-line me-2"></i>Analytics
                    </h4>
                    <nav class="nav flex-column">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="analytics.php" class="nav-link active">
                            <i class="fas fa-chart-bar me-2"></i>Overview
                        </a>
                        <a href="user-analytics.php" class="nav-link">
                            <i class="fas fa-users me-2"></i>User Analytics
                        </a>
                        <a href="game-analytics.php" class="nav-link">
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
                        <h2 class="mb-1">Analytics Dashboard</h2>
                        <p class="text-muted">Comprehensive overview of platform performance and metrics</p>
                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($error_message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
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
                            <input type="date" class="form-control" id="start_date" value="<?php echo $custom_start ?? date('Y-m-d', strtotime('-7 days')); ?>">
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

                <!-- Key Metrics -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-primary"><?php echo number_format($overall_stats['new_users']); ?></div>
                                    <div class="stat-label">New Users</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Active growth
                                    </div>
                                </div>
                                <div class="text-primary opacity-50">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo number_format($overall_stats['games_played']); ?></div>
                                    <div class="stat-label">Games Played</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> High engagement
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-gamepad fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-warning">ETB <?php echo number_format($overall_stats['revenue'], 2); ?></div>
                                    <div class="stat-label">Revenue</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Strong performance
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
                                    <div class="stat-value text-info"><?php echo number_format($overall_stats['active_users']); ?></div>
                                    <div class="stat-label">Active Users</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Good retention
                                    </div>
                                </div>
                                <div class="text-info opacity-50">
                                    <i class="fas fa-user-check fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Metrics Row -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo number_format($overall_stats['winners']); ?></div>
                                    <div class="stat-label">Winners</div>
                                    <div class="stat-change">
                                        <span class="metric-badge success">
                                            <?php echo $overall_stats['games_played'] > 0 ? round(($overall_stats['winners'] / $overall_stats['games_played']) * 100, 1) : 0; ?>% win rate
                                        </span>
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-trophy fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-primary"><?php echo number_format($overall_stats['transactions']); ?></div>
                                    <div class="stat-label">Transactions</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Healthy activity
                                    </div>
                                </div>
                                <div class="text-primary opacity-50">
                                    <i class="fas fa-exchange-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-danger">ETB <?php echo number_format($overall_stats['prizes_paid'], 2); ?></div>
                                    <div class="stat-label">Prizes Paid</div>
                                    <div class="stat-change">
                                        <span class="metric-badge warning">
                                            <?php echo $overall_stats['revenue'] > 0 ? round(($overall_stats['prizes_paid'] / $overall_stats['revenue']) * 100, 1) : 0; ?>% payout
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
                                    <div class="stat-value text-info">ETB <?php echo number_format($overall_stats['revenue'] - $overall_stats['prizes_paid'], 2); ?></div>
                                    <div class="stat-label">Net Profit</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Good margin
                                    </div>
                                </div>
                                <div class="text-info opacity-50">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1 -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-line me-2 text-primary"></i>
                                Revenue Trend
                            </div>
                            <canvas id="revenueChart" height="100"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-pie me-2 text-success"></i>
                                Transaction Breakdown
                            </div>
                            <canvas id="transactionChart" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-user-plus me-2 text-info"></i>
                                User Growth
                            </div>
                            <canvas id="userGrowthChart" height="150"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-gamepad me-2 text-warning"></i>
                                Game Performance
                            </div>
                            <canvas id="gamePerformanceChart" height="150"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Tables Row -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-trophy me-2 text-warning"></i>
                                    Top Players
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Player</th>
                                            <th>Games</th>
                                            <th>Wins</th>
                                            <th>Winnings</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_players as $player): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                                        <?php echo strtoupper(substr($player['username'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-medium"><?php echo htmlspecialchars($player['username']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($player['email']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo number_format($player['games_played']); ?></td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($player['games_won']); ?></span>
                                            </td>
                                            <td>ETB <?php echo number_format($player['total_winnings'], 2); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-gamepad me-2 text-primary"></i>
                                    Game Statistics
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Game</th>
                                            <th>Played</th>
                                            <th>Players</th>
                                            <th>Winners</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($game_stats as $game): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-medium"><?php echo htmlspecialchars($game['name']); ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo number_format($game['games_played']); ?></span>
                                            </td>
                                            <td><?php echo number_format($game['unique_players']); ?></td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($game['winners']); ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div class="loading-spinner" id="loadingSpinner">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading analytics data...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart data
        const dailyRevenueData = <?php echo json_encode($daily_revenue); ?>;
        const userGrowthData = <?php echo json_encode($user_growth); ?>;
        const gameStatsData = <?php echo json_encode($game_stats); ?>;
        const transactionData = <?php echo json_encode($transaction_breakdown); ?>;

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: dailyRevenueData.map(d => d.date),
                datasets: [{
                    label: 'Revenue (ETB)',
                    data: dailyRevenueData.map(d => d.revenue),
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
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

        // Transaction Chart
        const transactionCtx = document.getElementById('transactionChart').getContext('2d');
        new Chart(transactionCtx, {
            type: 'doughnut',
            data: {
                labels: transactionData.map(d => d.type),
                datasets: [{
                    data: transactionData.map(d => d.total_amount),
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

        // User Growth Chart
        const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
        new Chart(userGrowthCtx, {
            type: 'bar',
            data: {
                labels: userGrowthData.map(d => d.date),
                datasets: [{
                    label: 'New Users',
                    data: userGrowthData.map(d => d.users),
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

        // Game Performance Chart
        const gamePerformanceCtx = document.getElementById('gamePerformanceChart').getContext('2d');
        new Chart(gamePerformanceCtx, {
            type: 'bar',
            data: {
                labels: gameStatsData.map(d => d.name),
                datasets: [{
                    label: 'Games Played',
                    data: gameStatsData.map(d => d.games_played),
                    backgroundColor: '#22c55e',
                    borderColor: '#22c55e',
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
            
            let url = 'analytics.php?date_range=' + dateRange;
            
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
            
            let url = 'export_analytics.php?date_range=' + dateRange;
            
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
