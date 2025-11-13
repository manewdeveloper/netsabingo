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

// User analytics functions
function getUserOverview($conn, $start_date, $end_date) {
    $stats = [];
    
    // Total users
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['new_users'] = $result->fetch_assoc()['total'];
    
    // Active users (played games)
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT u.id) as total FROM users u 
                           JOIN game_players gp ON u.id = gp.user_id 
                           JOIN game_rounds gr ON gp.round_id = gr.id 
                           WHERE gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['active_users'] = $result->fetch_assoc()['total'];
    
    // Total users all time
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_users'] = $result->fetch_assoc()['total'];
    
    // Verified users
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE is_verified = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['verified_users'] = $result->fetch_assoc()['total'];
    
    // Suspended users
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE status = 'suspended'");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['suspended_users'] = $result->fetch_assoc()['total'];
    
    // Users with deposits
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT u.id) as total FROM users u 
                           JOIN wallets w ON u.id = w.user_id 
                           WHERE w.balance > 0");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['users_with_balance'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

function getUserRegistrationTrend($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as registrations 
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

function getUserActivityTrend($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(gr.created_at) as date, COUNT(DISTINCT gp.user_id) as active_users 
                           FROM game_rounds gr 
                           JOIN game_players gp ON gr.id = gp.round_id 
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

function getUserDemographics($conn) {
    $data = [];
    
    // Users by role
    $stmt = $conn->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $stmt->execute();
    $result = $stmt->get_result();
    $data['by_role'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Users by status
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM users GROUP BY status");
    $stmt->execute();
    $result = $stmt->get_result();
    $data['by_status'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // Users by country (if available)
    $stmt = $conn->prepare("SELECT country, COUNT(*) as count FROM users WHERE country IS NOT NULL AND country != '' GROUP BY country ORDER BY count DESC LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();
    $data['by_country'] = $result->fetch_all(MYSQLI_ASSOC);
    
    return $data;
}

function getTopUsersBySpending($conn, $start_date, $end_date, $limit = 10) {
    $data = [];
    $stmt = $conn->prepare("SELECT u.id, u.username, u.email, u.created_at,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as total_spent,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as total_won,
                           COUNT(DISTINCT gp.round_id) as games_played,
                           COALESCE(w.balance, 0) as current_balance
                           FROM users u
                           LEFT JOIN transactions t ON u.id = t.user_id AND t.created_at BETWEEN ? AND ?
                           LEFT JOIN game_players gp ON u.id = gp.user_id
                           LEFT JOIN game_rounds gr ON gp.round_id = gr.id AND gr.created_at BETWEEN ? AND ?
                           LEFT JOIN wallets w ON u.id = w.user_id
                           GROUP BY u.id, u.username, u.email, u.created_at, w.balance
                           HAVING total_spent > 0
                           ORDER BY total_spent DESC
                           LIMIT ?");
    $stmt->bind_param("ssssi", $start_date, $end_date, $start_date, $end_date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

function getTopUsersByWinning($conn, $start_date, $end_date, $limit = 10) {
    $data = [];
    $stmt = $conn->prepare("SELECT u.id, u.username, u.email,
                           COUNT(DISTINCT c.id) as total_cards,
                           COALESCE(SUM(CASE WHEN c.is_winner = 1 THEN 1 ELSE 0 END), 0) as games_won,
                           COALESCE(SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END), 0) as total_winnings,
                           COALESCE(SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END), 0) as total_spent
                           FROM users u
                           LEFT JOIN cards c ON u.id = c.user_id
                           LEFT JOIN game_rounds gr ON c.round_id = gr.id AND gr.created_at BETWEEN ? AND ?
                           LEFT JOIN transactions t ON u.id = t.user_id AND t.created_at BETWEEN ? AND ?
                           GROUP BY u.id, u.username, u.email
                           HAVING games_won > 0
                           ORDER BY games_won DESC, total_winnings DESC
                           LIMIT ?");
    $stmt->bind_param("sssi", $start_date, $end_date, $start_date, $end_date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

function getUserRetentionData($conn) {
    $data = [];
    
    // New users in last 7 days who returned
    $seven_days_ago = date('Y-m-d 00:00:00', strtotime('-7 days'));
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT u.id) as new_users_last_7_days 
                           FROM users u WHERE u.created_at >= ?");
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['new_users_last_7_days'] = $result->fetch_assoc()['new_users_last_7_days'];
    
    // Of those, how many played again
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT u.id) as returning_users 
                           FROM users u 
                           JOIN game_players gp ON u.id = gp.user_id 
                           WHERE u.created_at >= ? AND gp.created_at > DATE_ADD(u.created_at, INTERVAL 1 DAY)");
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $result = $stmt->get_result();
    $data['returning_users'] = $result->fetch_assoc()['returning_users'];
    
    // Calculate retention rate
    $data['retention_rate'] = $data['new_users_last_7_days'] > 0 ? 
        round(($data['returning_users'] / $data['new_users_last_7_days']) * 100, 2) : 0;
    
    return $data;
}

function getUserLoginActivity($conn, $start_date, $end_date) {
    $data = [];
    $stmt = $conn->prepare("SELECT DATE(last_login_at) as date, COUNT(*) as logins 
                           FROM users 
                           WHERE last_login_at BETWEEN ? AND ? 
                           GROUP BY DATE(last_login_at) 
                           ORDER BY date");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    return $data;
}

// Get data
$user_overview = getUserOverview($conn, $start_date, $end_date);
$registration_trend = getUserRegistrationTrend($conn, $start_date, $end_date);
$activity_trend = getUserActivityTrend($conn, $start_date, $end_date);
$demographics = getUserDemographics($conn);
$top_spenders = getTopUsersBySpending($conn, $start_date, $end_date);
$top_winners = getTopUsersByWinning($conn, $start_date, $end_date);
$retention_data = getUserRetentionData($conn);
$login_activity = getUserLoginActivity($conn, $start_date, $end_date);

// Log admin activity
logAdminActivity($_SESSION['admin_id'], 'viewed_user_analytics', 'Viewed user analytics dashboard', $_SERVER['REMOTE_ADDR']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Analytics - NetSa Bingo Admin</title>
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

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-details .username {
            font-weight: 600;
            color: var(--dark-color);
        }

        .user-details .email {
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

        .retention-metric {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-radius: 12px;
            border: 1px solid #bae6fd;
        }

        .retention-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #0369a1;
        }

        .retention-label {
            color: #075985;
            font-size: 0.875rem;
            margin-top: 8px;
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
                        <i class="fas fa-users me-2"></i>User Analytics
                    </h4>
                    <nav class="nav flex-column">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                        <a href="analytics.php" class="nav-link">
                            <i class="fas fa-chart-bar me-2"></i>Overview
                        </a>
                        <a href="user-analytics.php" class="nav-link active">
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
                        <h2 class="mb-1">User Analytics</h2>
                        <p class="text-muted">Detailed user behavior and demographics analysis</p>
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

                <!-- User Overview Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-primary"><?php echo number_format($user_overview['new_users']); ?></div>
                                    <div class="stat-label">New Users</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Growth period
                                    </div>
                                </div>
                                <div class="text-primary opacity-50">
                                    <i class="fas fa-user-plus fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo number_format($user_overview['active_users']); ?></div>
                                    <div class="stat-label">Active Users</div>
                                    <div class="stat-change">
                                        <span class="metric-badge success">
                                            <?php echo $user_overview['new_users'] > 0 ? round(($user_overview['active_users'] / $user_overview['new_users']) * 100, 1) : 0; ?>% activation
                                        </span>
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-user-check fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-info"><?php echo number_format($user_overview['total_users']); ?></div>
                                    <div class="stat-label">Total Users</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> All time
                                    </div>
                                </div>
                                <div class="text-info opacity-50">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-warning"><?php echo number_format($user_overview['verified_users']); ?></div>
                                    <div class="stat-label">Verified Users</div>
                                    <div class="stat-change">
                                        <span class="metric-badge info">
                                            <?php echo $user_overview['total_users'] > 0 ? round(($user_overview['verified_users'] / $user_overview['total_users']) * 100, 1) : 0; ?>% verified
                                        </span>
                                    </div>
                                </div>
                                <div class="text-warning opacity-50">
                                    <i class="fas fa-user-shield fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional User Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-danger"><?php echo number_format($user_overview['suspended_users']); ?></div>
                                    <div class="stat-label">Suspended Users</div>
                                    <div class="stat-change negative">
                                        <i class="fas fa-exclamation-triangle"></i> Need attention
                                    </div>
                                </div>
                                <div class="text-danger opacity-50">
                                    <i class="fas fa-user-slash fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-value text-success"><?php echo number_format($user_overview['users_with_balance']); ?></div>
                                    <div class="stat-label">Users with Balance</div>
                                    <div class="stat-change positive">
                                        <i class="fas fa-arrow-up"></i> Financially active
                                    </div>
                                </div>
                                <div class="text-success opacity-50">
                                    <i class="fas fa-wallet fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="retention-metric">
                            <div class="retention-value"><?php echo $retention_data['retention_rate']; ?>%</div>
                            <div class="retention-label">7-Day User Retention Rate</div>
                            <small class="text-muted">
                                <?php echo $retention_data['returning_users']; ?> of <?php echo $retention_data['new_users_last_7_days']; ?> new users returned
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
                                User Registration Trend
                            </div>
                            <canvas id="registrationChart" height="100"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-pie me-2 text-success"></i>
                                Users by Role
                            </div>
                            <canvas id="roleChart" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-bar me-2 text-info"></i>
                                User Activity Trend
                            </div>
                            <canvas id="activityChart" height="150"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="chart-title">
                                <i class="fas fa-chart-pie me-2 text-warning"></i>
                                Users by Status
                            </div>
                            <canvas id="statusChart" height="150"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Users Tables -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-crown me-2 text-warning"></i>
                                    Top Spenders
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Spent</th>
                                            <th>Won</th>
                                            <th>Games</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_spenders as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar">
                                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                    </div>
                                                    <div class="user-details">
                                                        <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
                                                        <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-primary">ETB <?php echo number_format($user['total_spent'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-success">ETB <?php echo number_format($user['total_won'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo number_format($user['games_played']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold">ETB <?php echo number_format($user['current_balance'], 2); ?></span>
                                            </td>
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
                                    <i class="fas fa-trophy me-2 text-success"></i>
                                    Top Winners
                                </h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Games</th>
                                            <th>Wins</th>
                                            <th>Winnings</th>
                                            <th>Win Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_winners as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar">
                                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                    </div>
                                                    <div class="user-details">
                                                        <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
                                                        <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo number_format($user['total_cards']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($user['games_won']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">ETB <?php echo number_format($user['total_winnings'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="metric-badge success">
                                                    <?php echo $user['total_cards'] > 0 ? round(($user['games_won'] / $user['total_cards']) * 100, 1) : 0; ?>%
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

                <!-- Country Distribution -->
                <?php if (!empty($demographics['by_country'])): ?>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="table-container">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="fas fa-globe me-2 text-info"></i>
                                    Users by Country
                                </h5>
                            </div>
                            <div class="row">
                                <?php foreach ($demographics['by_country'] as $country): ?>
                                <div class="col-md-3 mb-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span><?php echo htmlspecialchars($country['country']); ?></span>
                                        <span class="badge bg-primary"><?php echo number_format($country['count']); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart data
        const registrationData = <?php echo json_encode($registration_trend); ?>;
        const activityData = <?php echo json_encode($activity_trend); ?>;
        const roleData = <?php echo json_encode($demographics['by_role']); ?>;
        const statusData = <?php echo json_encode($demographics['by_status']); ?>;

        // Registration Chart
        const registrationCtx = document.getElementById('registrationChart').getContext('2d');
        new Chart(registrationCtx, {
            type: 'line',
            data: {
                labels: registrationData.map(d => d.date),
                datasets: [{
                    label: 'New Registrations',
                    data: registrationData.map(d => d.registrations),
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
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: activityData.map(d => d.date),
                datasets: [{
                    label: 'Active Users',
                    data: activityData.map(d => d.active_users),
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

        // Role Chart
        const roleCtx = document.getElementById('roleChart').getContext('2d');
        new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: roleData.map(d => d.role),
                datasets: [{
                    data: roleData.map(d => d.count),
                    backgroundColor: [
                        '#8b5cf6',
                        '#3b82f6',
                        '#22c55e',
                        '#f59e0b'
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

        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(d => d.status),
                datasets: [{
                    data: statusData.map(d => d.count),
                    backgroundColor: [
                        '#22c55e',
                        '#ef4444',
                        '#6b7280'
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
            
            let url = 'user-analytics.php?date_range=' + dateRange;
            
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
            
            let url = 'export_user_analytics.php?date_range=' + dateRange;
            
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
