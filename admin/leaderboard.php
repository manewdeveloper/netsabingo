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

// Initialize variables
$message = '';
$messageType = '';
$activeTab = 'overview';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'recalculate_leaderboard':
            if (recalculateLeaderboard()) {
                $message = 'Leaderboard recalculated successfully!';
                $messageType = 'success';
                logLeaderboardActivity($currentUser['id'], 'leaderboard_recalculated', 'Admin recalculated leaderboard');
            } else {
                $message = 'Failed to recalculate leaderboard. Please try again.';
                $messageType = 'error';
            }
            break;
            
        case 'add_achievement':
            $title = sanitizeInput($_POST['title'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $achievement_type = sanitizeInput($_POST['achievement_type'] ?? 'score');
            $target_value = floatval($_POST['target_value'] ?? 0);
            $time_limit_days = intval($_POST['time_limit_days'] ?? 0);
            $reward_type = sanitizeInput($_POST['reward_type'] ?? 'points');
            $reward_value = floatval($_POST['reward_value'] ?? 0);
            $badge_color = sanitizeInput($_POST['badge_color'] ?? 'gold');
            $icon = sanitizeInput($_POST['icon'] ?? 'trophy');
            
            if (addAchievement($title, $description, $achievement_type, $target_value, $time_limit_days, $reward_type, $reward_value, $badge_color, $icon, $currentUser['id'])) {
                $message = 'Achievement added successfully!';
                $messageType = 'success';
                logLeaderboardActivity($currentUser['id'], 'achievement_added', "Admin added achievement: $title");
            } else {
                $message = 'Failed to add achievement. Please check your input.';
                $messageType = 'error';
            }
            $activeTab = 'achievements';
            break;
            
        case 'update_settings':
            $settings = $_POST['settings'] ?? [];
            if (updateLeaderboardSettings($settings)) {
                $message = 'Settings updated successfully!';
                $messageType = 'success';
                logLeaderboardActivity($currentUser['id'], 'leaderboard_settings_updated', 'Admin updated leaderboard settings');
            } else {
                $message = 'Failed to update settings.';
                $messageType = 'error';
            }
            $activeTab = 'settings';
            break;
            
        case 'reset_leaderboard':
            $period_type = sanitizeInput($_POST['period_type'] ?? 'daily');
            if (resetLeaderboard($period_type)) {
                $message = ucfirst($period_type) . ' leaderboard reset successfully!';
                $messageType = 'success';
                logLeaderboardActivity($currentUser['id'], 'leaderboard_reset', "Admin reset $period_type leaderboard");
            } else {
                $message = 'Failed to reset leaderboard.';
                $messageType = 'error';
            }
            $activeTab = 'manage';
            break;
    }
}

// Get leaderboard data
$leaderboardData = getLeaderboardData();
$achievements = getAchievements();
$settings = getLeaderboardSettings();
$stats = getLeaderboardStats();

// Functions
function getLeaderboardData($period = 'all_time', $limit = 50) {
    $conn = getConnection();
    $data = [];
    
    try {
        $whereClause = $period === 'all_time' ? "1=1" : "period_type = '$period'";
        
        $stmt = $conn->prepare("
            SELECT l.*, u.username, u.email, u.avatar_url,
                   w.balance as current_balance,
                   CASE 
                       WHEN l.games_played > 0 THEN ROUND((l.games_won / l.games_played) * 100, 2)
                       ELSE 0 
                   END as win_percentage
            FROM leaderboard l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            WHERE $whereClause
            ORDER BY l.rank ASC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get leaderboard data error: " . $e->getMessage());
    }
    
    return $data;
}

function getAchievements() {
    $conn = getConnection();
    $achievements = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT a.*, COUNT(ua.id) as total_earned,
                   COUNT(CASE WHEN ua.is_completed = 1 THEN 1 END) as completed_count
            FROM achievements a
            LEFT JOIN user_achievements ua ON a.id = ua.achievement_id
            WHERE a.is_active = 1
            GROUP BY a.id
            ORDER BY a.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $achievements[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get achievements error: " . $e->getMessage());
    }
    
    return $achievements;
}

function getLeaderboardSettings() {
    $conn = getConnection();
    $settings = [];
    
    try {
        $stmt = $conn->prepare("SELECT setting_key, setting_value FROM leaderboard_settings WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
    } catch (Exception $e) {
        error_log("Get leaderboard settings error: " . $e->getMessage());
    }
    
    return $settings;
}

function getLeaderboardStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total active players
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as total_players FROM leaderboard WHERE period_type = 'all_time'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_players'] = $result->fetch_assoc()['total_players'] ?? 0;
        
        // Games played today
        $stmt = $conn->prepare("SELECT COUNT(*) as games_today FROM game_history WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games_today'] = $result->fetch_assoc()['games_today'] ?? 0;
        
        // Active achievements
        $stmt = $conn->prepare("SELECT COUNT(*) as active_achievements FROM achievements WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_achievements'] = $result->fetch_assoc()['active_achievements'] ?? 0;
        
        // Achievement completions today
        $stmt = $conn->prepare("SELECT COUNT(*) as completions_today FROM user_achievements WHERE DATE(completed_at) = CURDATE() AND is_completed = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['completions_today'] = $result->fetch_assoc()['completions_today'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Get leaderboard stats error: " . $e->getMessage());
    }
    
    return $stats;
}

function recalculateLeaderboard() {
    $conn = getConnection();
    
    try {
        // Begin transaction
        $conn->begin_transaction();
        
        // Calculate all-time leaderboard
        $stmt = $conn->prepare("
            INSERT INTO leaderboard (period_type, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            SELECT 
                'all_time' as period_type,
                gh.user_id,
                SUM(gh.prize_amount) as score,
                COUNT(*) as games_played,
                SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                SUM(gh.prize_amount) as total_winnings,
                SUM(gh.stake_amount) as total_spent,
                0 as rank
            FROM game_history gh
            JOIN users u ON gh.user_id = u.id AND u.status = 'active'
            GROUP BY gh.user_id
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                games_played = VALUES(games_played),
                games_won = VALUES(games_won),
                total_winnings = VALUES(total_winnings),
                total_spent = VALUES(total_spent),
                last_calculated = CURRENT_TIMESTAMP
        ");
        $stmt->execute();
        
        // Update ranks
        $stmt = $conn->prepare("
            UPDATE leaderboard l1
            JOIN (
                SELECT user_id, ROW_NUMBER() OVER (ORDER BY score DESC) as new_rank
                FROM leaderboard 
                WHERE period_type = 'all_time'
            ) l2 ON l1.user_id = l2.user_id AND l1.period_type = 'all_time'
            SET l1.rank = l2.new_rank
        ");
        $stmt->execute();
        
        // Calculate other periods (daily, weekly, monthly)
        $periods = [
            'daily' => 'CURDATE()',
            'weekly' => 'DATE_SUB(CURDATE(), INTERVAL 7 DAY)',
            'monthly' => 'DATE_SUB(CURDATE(), INTERVAL 30 DAY)'
        ];
        
        foreach ($periods as $period => $dateCondition) {
            $stmt = $conn->prepare("
                INSERT INTO leaderboard (period_type, period_start, period_end, user_id, score, games_played, games_won, rank)
                SELECT 
                    '$period' as period_type,
                    $dateCondition as period_start,
                    CURDATE() as period_end,
                    gh.user_id,
                    SUM(gh.prize_amount) as score,
                    COUNT(*) as games_played,
                    SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                    0 as rank
                FROM game_history gh
                JOIN users u ON gh.user_id = u.id AND u.status = 'active'
                WHERE DATE(gh.created_at) >= $dateCondition
                GROUP BY gh.user_id
                ON DUPLICATE KEY UPDATE
                    score = VALUES(score),
                    games_played = VALUES(games_played),
                    games_won = VALUES(games_won),
                    last_calculated = CURRENT_TIMESTAMP
            ");
            $stmt->execute();
            
            // Update ranks for this period
            $stmt = $conn->prepare("
                UPDATE leaderboard l1
                JOIN (
                    SELECT user_id, ROW_NUMBER() OVER (ORDER BY score DESC) as new_rank
                    FROM leaderboard 
                    WHERE period_type = '$period'
                ) l2 ON l1.user_id = l2.user_id AND l1.period_type = '$period'
                SET l1.rank = l2.new_rank
            ");
            $stmt->execute();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Recalculate leaderboard error: " . $e->getMessage());
        return false;
    }
}

function addAchievement($title, $description, $type, $targetValue, $timeLimitDays, $rewardType, $rewardValue, $badgeColor, $icon, $createdBy) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO achievements (title, description, achievement_type, target_value, time_limit_days, 
                                     reward_type, reward_value, badge_color, icon, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssdidsssi", $title, $description, $type, $targetValue, $timeLimitDays, 
                          $rewardType, $rewardValue, $badgeColor, $icon, $createdBy);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Add achievement error: " . $e->getMessage());
        return false;
    }
}

function updateLeaderboardSettings($settings) {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("
                INSERT INTO leaderboard_settings (setting_key, setting_value)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update leaderboard settings error: " . $e->getMessage());
        return false;
    }
}

function resetLeaderboard($periodType) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM leaderboard WHERE period_type = ?");
        $stmt->bind_param("s", $periodType);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Reset leaderboard error: " . $e->getMessage());
        return false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard Management - NetSA Bingo Admin</title>
    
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

        /* Tabs */
        .nav-tabs {
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #6b7280;
            font-weight: 500;
            padding: 1rem 1.5rem;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background-color: rgba(99, 102, 241, 0.05);
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background-color: transparent;
            border-bottom-color: var(--primary-color);
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid #e5e7eb;
            padding: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* Tables */
        .table {
            border-collapse: collapse;
        }

        .table th {
            border-bottom: 2px solid #e5e7eb;
            font-weight: 600;
            color: #6b7280;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .table td {
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #f9fafb;
        }

        /* Badges */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }

        .badge-gold { background: linear-gradient(135deg, #FFD700, #FFA500); color: white; }
        .badge-silver { background: linear-gradient(135deg, #C0C0C0, #808080); color: white; }
        .badge-bronze { background: linear-gradient(135deg, #CD7F32, #8B4513); color: white; }

        /* Achievement Cards */
        .achievement-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            position: relative;
        }

        .achievement-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .achievement-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        /* Buttons */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }
        }

        @media (max-width: 768px) {
            .dashboard-title {
                font-size: 1.5rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .nav-tabs .nav-link {
                padding: 0.75rem 1rem;
                font-size: 0.875rem;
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

        /* Alert Styles */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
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
            <h1 class="dashboard-title">Leaderboard Management</h1>
            <p class="text-muted">Manage player rankings, achievements, and competition settings</p>
        </div>

        <!-- Alert Message -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="d-flex align-items-center">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="ms-3">
                        <div class="stat-value"><?php echo number_format($stats['total_players']); ?></div>
                        <div class="stat-label">Total Players</div>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="d-flex align-items-center">
                    <div class="stat-icon success">
                        <i class="fas fa-gamepad"></i>
                    </div>
                    <div class="ms-3">
                        <div class="stat-value"><?php echo number_format($stats['games_today']); ?></div>
                        <div class="stat-label">Games Today</div>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="d-flex align-items-center">
                    <div class="stat-icon warning">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="ms-3">
                        <div class="stat-value"><?php echo number_format($stats['active_achievements']); ?></div>
                        <div class="stat-label">Active Achievements</div>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="d-flex align-items-center">
                    <div class="stat-icon info">
                        <i class="fas fa-medal"></i>
                    </div>
                    <div class="ms-3">
                        <div class="stat-value"><?php echo number_format($stats['completions_today']); ?></div>
                        <div class="stat-label">Completed Today</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs" id="leaderboardTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $activeTab === 'overview' ? 'active' : ''; ?>" 
                        id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button">
                    <i class="fas fa-chart-line me-2"></i>Overview
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $activeTab === 'manage' ? 'active' : ''; ?>" 
                        id="manage-tab" data-bs-toggle="tab" data-bs-target="#manage" type="button">
                    <i class="fas fa-trophy me-2"></i>Leaderboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $activeTab === 'achievements' ? 'active' : ''; ?>" 
                        id="achievements-tab" data-bs-toggle="tab" data-bs-target="#achievements" type="button">
                    <i class="fas fa-medal me-2"></i>Achievements
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $activeTab === 'settings' ? 'active' : ''; ?>" 
                        id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button">
                    <i class="fas fa-cog me-2"></i>Settings
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="leaderboardTabsContent">
            <!-- Overview Tab -->
            <div class="tab-pane fade <?php echo $activeTab === 'overview' ? 'show active' : ''; ?>" 
                 id="overview" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Top Players - All Time</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Rank</th>
                                                <th>Player</th>
                                                <th>Score</th>
                                                <th>Games</th>
                                                <th>Win Rate</th>
                                                <th>Winnings</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($leaderboardData, 0, 10) as $player): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($player['rank'] <= 3): ?>
                                                            <span class="badge badge-<?php echo ['gold', 'silver', 'bronze'][$player['rank'] - 1]; ?>">
                                                                <?php echo $player['rank']; ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <?php echo $player['rank']; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php if ($player['avatar_url']): ?>
                                                                <img src="<?php echo $player['avatar_url']; ?>" 
                                                                     class="rounded-circle me-2" width="32" height="32">
                                                            <?php else: ?>
                                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                                     style="width: 32px; height: 32px; font-size: 0.875rem;">
                                                                    <?php echo strtoupper(substr($player['username'], 0, 2)); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div>
                                                                <strong><?php echo sanitizeInput($player['username']); ?></strong>
                                                                <br>
                                                                <small class="text-muted"><?php echo sanitizeInput($player['email']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><strong><?php echo number_format($player['score']); ?></strong></td>
                                                    <td><?php echo number_format($player['games_played']); ?></td>
                                                    <td>
                                                        <div class="progress" style="height: 6px;">
                                                            <div class="progress-bar bg-success" 
                                                                 style="width: <?php echo min($player['win_percentage'], 100); ?>%">
                                                            </div>
                                                        </div>
                                                        <small><?php echo $player['win_percentage']; ?>%</small>
                                                    </td>
                                                    <td><?php echo formatCurrency($player['total_winnings']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="recalculate_leaderboard">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sync-alt me-2"></i>Recalculate Leaderboard
                                    </button>
                                </form>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Last Calculation:</strong><br>
                                    The leaderboard is automatically updated every hour. You can manually recalculate it if needed.
                                </div>

                                <h6 class="mt-4 mb-3">Period Statistics</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Daily Active:</span>
                                    <strong><?php echo count(getLeaderboardData('daily', 100)); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Weekly Active:</span>
                                    <strong><?php echo count(getLeaderboardData('weekly', 100)); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Monthly Active:</span>
                                    <strong><?php echo count(getLeaderboardData('monthly', 100)); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Manage Tab -->
            <div class="tab-pane fade <?php echo $activeTab === 'manage' ? 'show active' : ''; ?>" 
                 id="manage" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Leaderboard Management</h5>
                        <div>
                            <select class="form-select form-select-sm d-inline-block w-auto me-2" id="periodFilter">
                                <option value="all_time">All Time</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" onclick="refreshLeaderboard()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="leaderboardTable">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Player</th>
                                        <th>Score</th>
                                        <th>Games</th>
                                        <th>Won</th>
                                        <th>Win Rate</th>
                                        <th>Winnings</th>
                                        <th>Balance</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="leaderboardTableBody">
                                    <?php foreach ($leaderboardData as $player): ?>
                                        <tr>
                                            <td>
                                                <?php if ($player['rank'] <= 3): ?>
                                                    <span class="badge badge-<?php echo ['gold', 'silver', 'bronze'][$player['rank'] - 1]; ?>">
                                                        <?php echo $player['rank']; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <?php echo $player['rank']; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($player['avatar_url']): ?>
                                                        <img src="<?php echo $player['avatar_url']; ?>" 
                                                             class="rounded-circle me-2" width="32" height="32">
                                                    <?php else: ?>
                                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 32px; height: 32px; font-size: 0.875rem;">
                                                            <?php echo strtoupper(substr($player['username'], 0, 2)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?php echo sanitizeInput($player['username']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo sanitizeInput($player['email']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><strong><?php echo number_format($player['score']); ?></strong></td>
                                            <td><?php echo number_format($player['games_played']); ?></td>
                                            <td><?php echo number_format($player['games_won']); ?></td>
                                            <td>
                                                <?php $winRate = $player['games_played'] > 0 ? round(($player['games_won'] / $player['games_played']) * 100, 2) : 0; ?>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo min($winRate, 100); ?>%"></div>
                                                </div>
                                                <small><?php echo $winRate; ?>%</small>
                                            </td>
                                            <td><?php echo formatCurrency($player['total_winnings']); ?></td>
                                            <td><?php echo formatCurrency($player['current_balance'] ?? 0); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewPlayerDetails(<?php echo $player['user_id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Reset Leaderboard Section -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Reset Leaderboard</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Reset specific period leaderboards. This action cannot be undone.</p>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="reset_leaderboard">
                            <select name="period_type" class="form-select form-select-sm d-inline-block w-auto me-2" required>
                                <option value="">Select Period</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-danger" 
                                    onclick="return confirm('Are you sure you want to reset this leaderboard?')">
                                <i class="fas fa-trash me-2"></i>Reset Leaderboard
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Achievements Tab -->
            <div class="tab-pane fade <?php echo $activeTab === 'achievements' ? 'show active' : ''; ?>" 
                 id="achievements" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Active Achievements</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($achievements as $achievement): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="achievement-card">
                                                <div class="d-flex align-items-start">
                                                    <div class="achievement-icon bg-<?php echo $achievement['badge_color']; ?> text-white">
                                                        <i class="fas fa-<?php echo $achievement['icon']; ?>"></i>
                                                    </div>
                                                    <div class="ms-3 flex-grow-1">
                                                        <h6 class="mb-1"><?php echo sanitizeInput($achievement['title']); ?></h6>
                                                        <p class="text-muted small mb-2"><?php echo sanitizeInput($achievement['description']); ?></p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-trophy me-1"></i>
                                                                <?php echo $achievement['completed_count']; ?>/<?php echo $achievement['total_earned']; ?> Earned
                                                            </span>
                                                            <small class="text-muted">
                                                                Reward: <?php echo $achievement['reward_value']; ?> <?php echo strtoupper($achievement['reward_type']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Add New Achievement</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="add_achievement">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Title</label>
                                        <input type="text" name="title" class="form-control" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="3" required></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Type</label>
                                        <select name="achievement_type" class="form-select" required>
                                            <option value="score">Score Based</option>
                                            <option value="wins">Win Based</option>
                                            <option value="games_played">Games Played</option>
                                            <option value="streak">Streak</option>
                                            <option value="special">Special</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Target Value</label>
                                        <input type="number" name="target_value" step="0.01" class="form-control" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Time Limit (Days)</label>
                                        <input type="number" name="time_limit_days" class="form-control" placeholder="Leave empty for no limit">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Reward Type</label>
                                        <select name="reward_type" class="form-select" required>
                                            <option value="points">Points</option>
                                            <option value="badge">Badge</option>
                                            <option value="currency">Currency</option>
                                            <option value="bonus">Bonus</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Reward Value</label>
                                        <input type="number" name="reward_value" step="0.01" class="form-control" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Badge Color</label>
                                        <select name="badge_color" class="form-select" required>
                                            <option value="gold">Gold</option>
                                            <option value="silver">Silver</option>
                                            <option value="bronze">Bronze</option>
                                            <option value="blue">Blue</option>
                                            <option value="green">Green</option>
                                            <option value="purple">Purple</option>
                                            <option value="red">Red</option>
                                            <option value="orange">Orange</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Icon</label>
                                        <select name="icon" class="form-select" required>
                                            <option value="trophy">Trophy</option>
                                            <option value="star">Star</option>
                                            <option value="crown">Crown</option>
                                            <option value="medal">Medal</option>
                                            <option value="bolt">Bolt</option>
                                            <option value="fire">Fire</option>
                                            <option value="gamepad">Gamepad</option>
                                            <option value="coins">Coins</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-plus me-2"></i>Add Achievement
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Tab -->
            <div class="tab-pane fade <?php echo $activeTab === 'settings' ? 'show active' : ''; ?>" 
                 id="settings" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Leaderboard Settings</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_settings">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">General Settings</h6>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Auto Refresh Interval (seconds)</label>
                                        <input type="number" name="settings[auto_refresh_interval]" 
                                               class="form-control" value="<?php echo $settings['auto_refresh_interval'] ?? 60; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Max Display Players</label>
                                        <input type="number" name="settings[max_display_players]" 
                                               class="form-control" value="<?php echo $settings['max_display_players'] ?? 100; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Enable Notifications</label>
                                        <select name="settings[enable_notifications]" class="form-select">
                                            <option value="true" <?php echo ($settings['enable_notifications'] ?? 'true') === 'true' ? 'selected' : ''; ?>>Yes</option>
                                            <option value="false" <?php echo ($settings['enable_notifications'] ?? 'true') === 'false' ? 'selected' : ''; ?>>No</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="mb-3">Reset Schedule</h6>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Daily Reset Time</label>
                                        <input type="time" name="settings[reset_daily_time]" 
                                               class="form-control" value="<?php echo $settings['reset_daily_time'] ?? '00:00'; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Weekly Reset Day</label>
                                        <select name="settings[reset_weekly_day]" class="form-select">
                                            <option value="monday" <?php echo ($settings['reset_weekly_day'] ?? 'monday') === 'monday' ? 'selected' : ''; ?>>Monday</option>
                                            <option value="sunday" <?php echo ($settings['reset_weekly_day'] ?? 'monday') === 'sunday' ? 'selected' : ''; ?>>Sunday</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Monthly Reset Day</label>
                                        <input type="number" name="settings[reset_monthly_day]" 
                                               class="form-control" value="<?php echo $settings['reset_monthly_day'] ?? 1; ?>" min="1" max="31">
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Points System</h6>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Points per Win</label>
                                        <input type="number" name="settings[points_per_win]" 
                                               class="form-control" value="<?php echo $settings['points_per_win'] ?? 100; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Points per Game</label>
                                        <input type="number" name="settings[points_per_game]" 
                                               class="form-control" value="<?php echo $settings['points_per_game'] ?? 10; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Bonus Points Top 10</label>
                                        <input type="number" name="settings[bonus_points_top_10]" 
                                               class="form-control" value="<?php echo $settings['bonus_points_top_10'] ?? 50; ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="mb-3">Multipliers</h6>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Streak Multiplier</label>
                                        <input type="number" name="settings[streak_multiplier]" 
                                               class="form-control" step="0.1" value="<?php echo $settings['streak_multiplier'] ?? 1.5; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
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

        // Period filter change
        document.getElementById('periodFilter').addEventListener('change', function() {
            const period = this.value;
            loadLeaderboardData(period);
        });

        // Load leaderboard data via AJAX
        function loadLeaderboardData(period = 'all_time') {
            fetch(`../api/leaderboard_data.php?period=${period}`)
                .then(response => response.json())
                .then(data => {
                    updateLeaderboardTable(data);
                })
                .catch(error => {
                    console.error('Error loading leaderboard data:', error);
                });
        }

        // Update leaderboard table
        function updateLeaderboardTable(data) {
            const tbody = document.getElementById('leaderboardTableBody');
            tbody.innerHTML = '';
            
            data.forEach(player => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        ${player.rank <= 3 ? 
                            `<span class="badge badge-${['gold', 'silver', 'bronze'][player.rank - 1]}">${player.rank}</span>` : 
                            player.rank
                        }
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            ${player.avatar_url ? 
                                `<img src="${player.avatar_url}" class="rounded-circle me-2" width="32" height="32">` :
                                `<div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; font-size: 0.875rem;">
                                    ${player.username.substring(0, 2).toUpperCase()}
                                </div>`
                            }
                            <div>
                                <strong>${player.username}</strong><br>
                                <small class="text-muted">${player.email}</small>
                            </div>
                        </div>
                    </td>
                    <td><strong>${Number(player.score).toLocaleString()}</strong></td>
                    <td>${Number(player.games_played).toLocaleString()}</td>
                    <td>${Number(player.games_won).toLocaleString()}</td>
                    <td>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: ${Math.min(player.win_percentage || 0, 100)}%"></div>
                        </div>
                        <small>${player.win_percentage || 0}%</small>
                    </td>
                    <td>${formatCurrency(player.total_winnings)}</td>
                    <td>${formatCurrency(player.current_balance || 0)}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="viewPlayerDetails(${player.user_id})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Refresh leaderboard
        function refreshLeaderboard() {
            const period = document.getElementById('periodFilter').value;
            loadLeaderboardData(period);
        }

        // View player details (placeholder)
        function viewPlayerDetails(userId) {
            // Implement player details modal or redirect
            console.log('View details for user:', userId);
        }

        // Format currency (simple version)
        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'ETB'
            }).format(amount || 0);
        }

        // Auto-refresh leaderboard
        setInterval(() => {
            const activeTab = document.querySelector('.tab-pane.active').id;
            if (activeTab === 'manage' || activeTab === 'overview') {
                refreshLeaderboard();
            }
        }, 60000); // Refresh every minute
    </script>
</body>
</html>
