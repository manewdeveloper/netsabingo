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

// Track admin access to user activities page
trackAdminAction('view_user_activities', null, 'Admin accessed user activities dashboard');

// Track specific admin actions based on URL parameters
if (isset($_GET['export'])) {
    trackAdminAction('export_activities', null, 'Admin exported user activities data');
}

if (isset($_GET['user_id']) && !empty($_GET['user_id'])) {
    trackAdminAction('filter_user_activities', (int)$_GET['user_id'], 'Admin filtered activities for specific user');
}

if (isset($_GET['activity_type']) && !empty($_GET['activity_type'])) {
    trackAdminAction('filter_activity_type', null, 'Admin filtered activities by type: ' . $_GET['activity_type']);
}

// Check if user_activities table exists
function checkUserActivitiesTable() {
    $conn = getConnection();
    try {
        $result = $conn->query("SHOW TABLES LIKE 'user_activities'");
        return $result->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

function checkEnhancedColumns() {
    $conn = getConnection();
    try {
        $result = $conn->query("SHOW COLUMNS FROM user_activities LIKE 'scope'");
        return $result->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Basic user activities function (works with existing table structure)
function getUserActivities($filters = [], $limit = 50, $offset = 0) {
    $conn = getConnection();
    $activities = [];
    
    try {
        // Build WHERE clause
        $where = [];
        $params = [];
        $types = '';
        
        if (!empty($filters['user_id'])) {
            $where[] = "ua.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['activity_type'])) {
            $where[] = "ua.activity_type = ?";
            $params[] = $filters['activity_type'];
            $types .= 's';
        }
        
        if (!empty($filters['date_from'])) {
            $where[] = "DATE(ua.created_at) >= ?";
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(ua.created_at) <= ?";
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        if (!empty($filters['ip_address'])) {
            $where[] = "ua.ip_address = ?";
            $params[] = $filters['ip_address'];
            $types .= 's';
        }
        
        if (!empty($filters['scope'])) {
            $where[] = "ua.scope = ?";
            $params[] = $filters['scope'];
            $types .= 's';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "
            SELECT 
                ua.*,
                u.username,
                u.email,
                u.role as user_role,
                u.status as user_status,
                w.balance as current_balance,
                (SELECT COUNT(*) FROM user_activities ua2 WHERE ua2.user_id = ua.user_id) as total_activities,
                (SELECT MAX(created_at) FROM user_activities ua3 WHERE ua3.user_id = ua.user_id AND ua3.created_at < ua.created_at) as previous_activity,
                DATEDIFF(NOW(), ua.created_at) as days_ago,
                TIME_TO_SEC(TIMEDIFF(NOW(), ua.created_at)) as seconds_ago
            FROM user_activities ua
            LEFT JOIN users u ON ua.user_id = u.id
            LEFT JOIN wallets w ON u.id = w.user_id
            $whereClause
            ORDER BY ua.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Parse meta data
            $row['meta_data'] = !empty($row['meta_json']) ? json_decode($row['meta_json'], true) : [];
            
            // Determine activity category
            $row['category'] = getActivityCategory($row['activity_type']);
            
            // Calculate time ago
            $row['time_ago'] = getTimeAgo($row['created_at']);
            
            // Get location from IP (simplified)
            $row['location'] = getLocationFromIP($row['ip_address']);
            
            // Risk assessment
            $row['risk_level'] = assessActivityRisk($row);
            
            $activities[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get enhanced user activities error: " . $e->getMessage());
    }
    
    return $activities;
}

function getActivityCategory($activityType) {
    $categories = [
        'login' => 'Authentication',
        'logout' => 'Authentication',
        'register' => 'Authentication',
        'profile_update' => 'Account',
        'password_change' => 'Security',
        'card_purchase' => 'Gaming',
        'game_join' => 'Gaming',
        'game_leave' => 'Gaming',
        'card_select' => 'Gaming',
        'payment_initiate' => 'Financial',
        'payment_complete' => 'Financial',
        'payment_failed' => 'Financial',
        'deposit' => 'Financial',
        'withdrawal' => 'Financial',
        'refund' => 'Financial',
        'admin_login' => 'Admin',
        'admin_action' => 'Admin',
        'system_access' => 'System',
        'api_access' => 'System',
        'suspicious_activity' => 'Security',
        'failed_login' => 'Security',
        'account_locked' => 'Security',
        'password_reset' => 'Security',
        'email_verification' => 'Account',
        'phone_verification' => 'Account',
        'referral_join' => 'Social',
        'share_activity' => 'Social',
        'achievement_unlock' => 'Gaming',
        'tournament_join' => 'Gaming',
        'bonus_claim' => 'Financial'
    ];
    
    return $categories[$activityType] ?? 'General';
}

function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M j, Y', $time);
    }
}

function getLocationFromIP($ip) {
    if (empty($ip)) {
        return 'Unknown';
    }
    
    // Simplified location detection - in production, use a proper IP geolocation service
    $ipStr = inet_ntop($ip);
    
    // Local/private IPs
    if (in_array($ipStr, ['127.0.0.1', '::1']) || strpos($ipStr, '192.168.') === 0 || strpos($ipStr, '10.') === 0) {
        return 'Local Network';
    }
    
    // For demo purposes, return a placeholder
    return 'Ethiopia';
}

function assessActivityRisk($activity) {
    $riskScore = 0;
    
    // High-risk activities
    if (in_array($activity['activity_type'], ['suspicious_activity', 'account_locked', 'failed_login'])) {
        $riskScore += 40;
    }
    
    // Financial activities
    if (in_array($activity['category'], ['Financial'])) {
        $riskScore += 20;
    }
    
    // Unusual timing (late night/early morning)
    $hour = date('H', strtotime($activity['created_at']));
    if ($hour < 6 || $hour > 23) {
        $riskScore += 15;
    }
    
    // Multiple activities in short time
    if ($activity['seconds_ago'] < 60) {
        $riskScore += 10;
    }
    
    // New account activity
    if ($activity['days_ago'] < 7) {
        $riskScore += 10;
    }
    
    if ($riskScore >= 50) {
        return 'High';
    } elseif ($riskScore >= 30) {
        return 'Medium';
    } else {
        return 'Low';
    }
}

function getActivityStats($filters = []) {
    $conn = getConnection();
    $stats = [];
    
    try {
        $where = [];
        $params = [];
        $types = '';
        
        if (!empty($filters['date_from'])) {
            $where[] = "DATE(created_at) >= ?";
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(created_at) <= ?";
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Total activities
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_activities $whereClause");
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_activities'] = $result->fetch_assoc()['total'];
        
        // Unique users
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as unique_users FROM user_activities $whereClause");
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['unique_users'] = $result->fetch_assoc()['unique_users'];
        
        // Top activity types
        $stmt = $conn->prepare("
            SELECT activity_type, COUNT(*) as count 
            FROM user_activities $whereClause 
            GROUP BY activity_type 
            ORDER BY count DESC 
            LIMIT 10
        ");
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['top_activities'] = [];
        while ($row = $result->fetch_assoc()) {
            $stats['top_activities'][] = $row;
        }
        
        // Risk breakdown
        $riskStmt = $conn->prepare("
            SELECT 
                SUM(CASE WHEN activity_type IN ('suspicious_activity', 'account_locked', 'failed_login') THEN 1 ELSE 0 END) as high_risk,
                SUM(CASE WHEN activity_type IN ('payment_initiate', 'payment_complete', 'withdrawal', 'password_change') THEN 1 ELSE 0 END) as medium_risk,
                SUM(CASE WHEN activity_type NOT IN ('suspicious_activity', 'account_locked', 'failed_login', 'payment_initiate', 'payment_complete', 'withdrawal', 'password_change') THEN 1 ELSE 0 END) as low_risk
            FROM user_activities $whereClause
        ");
        if (!empty($params)) {
            $riskStmt->bind_param($types, ...$params);
        }
        $riskStmt->execute();
        $riskResult = $riskStmt->get_result();
        $stats['risk_breakdown'] = $riskResult->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get activity stats error: " . $e->getMessage());
    }
    
    return $stats;
}

function getActivityTypes() {
    $conn = getConnection();
    $types = [];
    
    try {
        $stmt = $conn->prepare("SELECT DISTINCT activity_type FROM user_activities ORDER BY activity_type");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $types[] = $row['activity_type'];
        }
        
    } catch (Exception $e) {
        error_log("Get activity types error: " . $e->getMessage());
    }
    
    return $types;
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    trackAdminAction('export_activities_csv', null, 'Admin exported user activities to CSV');
    
    // Set CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="user_activities_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Write CSV headers
    fputcsv($output, [
        'ID', 'User ID', 'Username', 'Activity Type', 'Category', 'Description', 
        'IP Address', 'Location', 'Risk Level', 'Created At'
    ]);
    
    // Get all activities for export (remove limit)
    $exportActivities = getUserActivities($filters, 10000, 0);
    
    // Write data rows
    foreach ($exportActivities as $activity) {
        fputcsv($output, [
            $activity['id'],
            $activity['user_id'],
            $activity['username'] ?? 'Unknown',
            $activity['activity_type'],
            $activity['category'],
            $activity['description'] ?? '',
            $activity['ip_address'] ? (is_string($activity['ip_address']) ? $activity['ip_address'] : inet_ntop($activity['ip_address'])) : 'N/A',
            $activity['location'] ?? 'Unknown',
            $activity['risk_level'],
            $activity['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}

// Handle filters
$filters = [];
if (isset($_GET['user_id']) && !empty($_GET['user_id'])) {
    $filters['user_id'] = (int)$_GET['user_id'];
}
if (isset($_GET['activity_type']) && !empty($_GET['activity_type'])) {
    $filters['activity_type'] = $_GET['activity_type'];
}
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $filters['date_from'] = $_GET['date_from'];
}
if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $filters['date_to'] = $_GET['date_to'];
}
if (isset($_GET['ip_address']) && !empty($_GET['ip_address'])) {
    $filters['ip_address'] = $_GET['ip_address'];
}
if (isset($_GET['scope']) && !empty($_GET['scope'])) {
    $filters['scope'] = $_GET['scope'];
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Get data
$activities = getUserActivities($filters, $limit, $offset);
$stats = getActivityStats($filters);
$activityTypes = getActivityTypes();

// Get total count for pagination
$conn = getConnection();
$whereClause = '';
$params = [];
$types = '';

if (!empty($filters)) {
    $where = [];
    if (!empty($filters['user_id'])) {
        $where[] = "user_id = ?";
        $params[] = $filters['user_id'];
        $types .= 'i';
    }
    if (!empty($filters['activity_type'])) {
        $where[] = "activity_type = ?";
        $params[] = $filters['activity_type'];
        $types .= 's';
    }
    if (!empty($filters['date_from'])) {
        $where[] = "DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= 's';
    }
    if (!empty($filters['date_to'])) {
        $where[] = "DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= 's';
    }
    if (!empty($filters['ip_address'])) {
        $where[] = "ip_address = ?";
        $params[] = $filters['ip_address'];
        $types .= 's';
    }
    $whereClause = 'WHERE ' . implode(' AND ', $where);
}

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_activities $whereClause");
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$totalCount = $result->fetch_assoc()['total'];
$totalPages = ceil($totalCount / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Activities - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- jQuery (must be loaded before DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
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

        .stat-card.danger::before {
            background: var(--danger-color);
        }

        .stat-card.warning::before {
            background: var(--warning-color);
        }

        .stat-card.success::before {
            background: var(--success-color);
        }

        /* Activity Table */
        .activity-table {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .risk-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .risk-badge.high {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .risk-badge.medium {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .risk-badge.low {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .category-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 500;
            background: var(--light-color);
            color: var(--dark-color);
        }

        /* Filters */
        .filters-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .activity-detail {
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .activity-detail:hover {
            background: var(--light-color);
        }

        .meta-data {
            font-size: 0.8rem;
            color: #6b7280;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 80px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 0.75rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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

        /* Activity Timeline */
        .timeline-item {
            position: relative;
            padding-left: 40px;
            margin-bottom: 1rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 8px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--primary-color);
        }

        .timeline-item::after {
            content: '';
            position: absolute;
            left: 11px;
            top: 16px;
            width: 2px;
            height: calc(100% + 8px);
            background: #e5e7eb;
        }

        .timeline-item:last-child::after {
            display: none;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">User Activities</h1>
                <p class="text-muted">Comprehensive user activity monitoring and analysis</p>
            </div>
            <div>
                <button class="btn btn-outline-primary" onclick="exportActivities()">
                    <i class="fas fa-download me-2"></i>Export
                </button>
                <button class="btn btn-primary" onclick="refreshActivities()">
                    <i class="fas fa-sync-alt me-2"></i>Refresh
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="stat-icon text-primary">
                        <i class="fas fa-chart-line fa-2x"></i>
                    </div>
                    <span class="text-success">
                        <i class="fas fa-arrow-up"></i>
                        <small>12%</small>
                    </span>
                </div>
                <h4 class="mb-1"><?php echo number_format($stats['total_activities']); ?></h4>
                <p class="text-muted mb-0">Total Activities</p>
            </div>

            <div class="stat-card success">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="stat-icon text-success">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
                <h4 class="mb-1"><?php echo number_format($stats['unique_users']); ?></h4>
                <p class="text-muted mb-0">Unique Users</p>
            </div>

            <div class="stat-card warning">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="stat-icon text-warning">
                        <i class="fas fa-exclamation-triangle fa-2x"></i>
                    </div>
                </div>
                <h4 class="mb-1"><?php echo number_format($stats['risk_breakdown']['medium_risk'] ?? 0); ?></h4>
                <p class="text-muted mb-0">Medium Risk Activities</p>
            </div>

            <div class="stat-card danger">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="stat-icon text-danger">
                        <i class="fas fa-shield-alt fa-2x"></i>
                    </div>
                </div>
                <h4 class="mb-1"><?php echo number_format($stats['risk_breakdown']['high_risk'] ?? 0); ?></h4>
                <p class="text-muted mb-0">High Risk Activities</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-card">
            <h5 class="mb-3">Filters</h5>
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">User ID</label>
                    <input type="number" name="user_id" class="form-control" value="<?php echo htmlspecialchars($_GET['user_id'] ?? ''); ?>" placeholder="Enter User ID">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Activity Type</label>
                    <select name="activity_type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($activityTypes as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>" <?php echo (isset($_GET['activity_type']) && $_GET['activity_type'] === $type) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $type))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">IP Address</label>
                    <input type="text" name="ip_address" class="form-control" value="<?php echo htmlspecialchars($_GET['ip_address'] ?? ''); ?>" placeholder="IP Address">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Apply Filters
                    </button>
                    <a href="user-activities.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Activities Table -->
        <div class="activity-table">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent Activities</h5>
                <div class="text-muted">
                    Showing <?php echo count($activities); ?> of <?php echo number_format($totalCount); ?> activities
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover" id="activitiesTable">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Activity</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Location</th>
                            <th>Risk</th>
                            <th>Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($activities)): ?>
                            <?php foreach ($activities as $activity): ?>
                                <tr class="activity-detail" onclick="showActivityDetails(<?php echo $activity['id']; ?>)">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-2">
                                                <?php echo strtoupper(substr($activity['username'] ?? 'U', 0, 2)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($activity['username'] ?? 'Unknown'); ?></div>
                                                <small class="text-muted">ID: <?php echo $activity['user_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $activity['activity_type']))); ?></div>
                                        <small class="text-muted"><?php echo $activity['total_activities']; ?> total activities</small>
                                    </td>
                                    <td>
                                        <span class="category-badge"><?php echo htmlspecialchars($activity['category']); ?></span>
                                    </td>
                                    <td>
                                        <div class="meta-data" title="<?php echo htmlspecialchars($activity['description'] ?? ''); ?>">
                                            <?php echo htmlspecialchars($activity['description'] ?? 'No description'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <code><?php echo $activity['ip_address'] ? inet_ntop($activity['ip_address']) : 'N/A'; ?></code>
                                    </td>
                                    <td>
                                        <span class="text-muted"><?php echo htmlspecialchars($activity['location']); ?></span>
                                    </td>
                                    <td>
                                        <span class="risk-badge <?php echo strtolower($activity['risk_level']); ?>">
                                            <?php echo $activity['risk_level']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-muted">
                                            <small><?php echo $activity['time_ago']; ?></small>
                                            <br>
                                            <small><?php echo date('M j, Y H:i', strtotime($activity['created_at'])); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="viewUser(<?php echo $activity['user_id']; ?>)">
                                                <i class="fas fa-user"></i>
                                            </button>
                                            <button class="btn btn-outline-info" onclick="viewDetails(<?php echo $activity['id']; ?>)">
                                                <i class="fas fa-info-circle"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No activities found matching your criteria</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>">Previous</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . http_build_query(array_diff_key($_GET, ['page' => ''])) : ''; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>

        <!-- Activity Chart -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title mb-0">Activity Categories</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="categoryChart" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title mb-0">Risk Assessment</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="riskChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Activity Details Modal -->
    <div class="modal fade" id="activityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Activity Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="activityDetails">
                    <div class="text-center">
                        <div class="loading-spinner"></div>
                        <p class="mt-2">Loading details...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#activitiesTable').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[7, 'desc']]
            });
        });

        // Show activity details
        function showActivityDetails(activityId) {
            const modal = new bootstrap.Modal(document.getElementById('activityModal'));
            
            // Load activity details via AJAX
            fetch(`ajax/get_activity_details.php?id=${activityId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayActivityDetails(data.activity);
                    } else {
                        document.getElementById('activityDetails').innerHTML = 
                            '<div class="alert alert-danger">Failed to load activity details</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('activityDetails').innerHTML = 
                        '<div class="alert alert-danger">Error loading activity details</div>';
                });
            
            modal.show();
        }

        function displayActivityDetails(activity) {
            const detailsHtml = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>User Information</h6>
                        <table class="table table-sm">
                            <tr><td>Username:</td><td>${activity.username || 'N/A'}</td></tr>
                            <tr><td>User ID:</td><td>${activity.user_id}</td></tr>
                            <tr><td>Email:</td><td>${activity.email || 'N/A'}</td></tr>
                            <tr><td>Role:</td><td>${activity.user_role || 'N/A'}</td></tr>
                            <tr><td>Status:</td><td>${activity.user_status || 'N/A'}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Activity Information</h6>
                        <table class="table table-sm">
                            <tr><td>Type:</td><td>${activity.activity_type}</td></tr>
                            <tr><td>Category:</td><td>${activity.category}</td></tr>
                            <tr><td>IP Address:</td><td>${activity.ip_address}</td></tr>
                            <tr><td>Location:</td><td>${activity.location}</td></tr>
                            <tr><td>Risk Level:</td><td><span class="risk-badge ${activity.risk_level.toLowerCase()}">${activity.risk_level}</span></td></tr>
                        </table>
                    </div>
                </div>
                <div class="mt-3">
                    <h6>Description</h6>
                    <p>${activity.description || 'No description available'}</p>
                </div>
                <div class="mt-3">
                    <h6>Meta Data</h6>
                    <pre class="bg-light p-3 rounded">${JSON.stringify(activity.meta_data, null, 2)}</pre>
                </div>
                <div class="mt-3">
                    <h6>Timestamp</h6>
                    <p>${activity.created_at}</p>
                </div>
            `;
            
            document.getElementById('activityDetails').innerHTML = detailsHtml;
        }

        // View user profile
        function viewUser(userId) {
            // Track admin action via AJAX before redirect
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'view_user_profile',
                    target_user_id: userId,
                    description: 'Admin viewed user profile from activities page'
                })
            });
            
            window.location.href = `users.php?view=${userId}`;
        }

        // View activity details
        function viewDetails(activityId) {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'view_activity_details',
                    activity_id: activityId,
                    description: 'Admin viewed detailed activity information'
                })
            });
            
            showActivityDetails(activityId);
        }

        // Refresh activities
        function refreshActivities() {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'refresh_activities',
                    description: 'Admin refreshed user activities dashboard'
                })
            });
            
            location.reload();
        }

        // Export activities
        function exportActivities() {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'export_activities',
                    description: 'Admin exported user activities data'
                })
            });
            
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            window.location.href = `user-activities.php?${params.toString()}`;
        }

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Category Chart
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Gaming', 'Financial', 'Authentication', 'Security', 'General'],
                    datasets: [{
                        data: [
                            <?php echo $stats['risk_breakdown']['low_risk'] ?? 0; ?>,
                            <?php echo $stats['risk_breakdown']['medium_risk'] ?? 0; ?>,
                            <?php echo $stats['risk_breakdown']['high_risk'] ?? 0; ?>,
                            50,
                            25
                        ],
                        backgroundColor: [
                            '#6366f1',
                            '#8b5cf6',
                            '#10b981',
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

            // Risk Chart
            const riskCtx = document.getElementById('riskChart').getContext('2d');
            new Chart(riskCtx, {
                type: 'bar',
                data: {
                    labels: ['Low Risk', 'Medium Risk', 'High Risk'],
                    datasets: [{
                        label: 'Number of Activities',
                        data: [
                            <?php echo $stats['risk_breakdown']['low_risk'] ?? 0; ?>,
                            <?php echo $stats['risk_breakdown']['medium_risk'] ?? 0; ?>,
                            <?php echo $stats['risk_breakdown']['high_risk'] ?? 0; ?>
                        ],
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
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
        });
    </script>
</body>
</html>
