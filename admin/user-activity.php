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
                case 'clear_user_activities':
                    $userId = intval($_POST['user_id'] ?? 0);
                    if (clearUserActivities($userId)) {
                        echo json_encode(['success' => true, 'message' => 'User activities cleared successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to clear user activities']);
                    }
                    break;
                    
                case 'delete_activity':
                    $activityId = intval($_POST['activity_id'] ?? 0);
                    if (deleteActivity($activityId)) {
                        echo json_encode(['success' => true, 'message' => 'Activity deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete activity']);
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

// Get activities for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$activityType = isset($_GET['activity_type']) ? $_GET['activity_type'] : 'all';
$scope = isset($_GET['scope']) ? $_GET['scope'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

try {
    $activities = getAllUserActivities($page, $limit, [
        'user_id' => $userId,
        'activity_type' => $activityType,
        'scope' => $scope,
        'search' => $search,
        'date_from' => $dateFrom,
        'date_to' => $dateTo
    ]);
    $totalActivities = getUserActivitiesCount([
        'user_id' => $userId,
        'activity_type' => $activityType,
        'scope' => $scope,
        'search' => $search,
        'date_from' => $dateFrom,
        'date_to' => $dateTo
    ]);
    $pagination = getPaginationData($page, $limit, $totalActivities);
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $activities = [];
    $totalActivities = 0;
    $pagination = getPaginationData(1, 50, 0);
}

// Additional functions for user activity management
function getAllUserActivities(int $page = 1, int $limit = 50, array $filters = []): array {
    $conn = getConnection();
    $activities = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT al.*, u.username, u.email, u.role
            FROM activity_log al
            LEFT JOIN users u ON al.actor_user_id = u.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        // Apply filters
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND al.actor_user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['scope']) && $filters['scope'] !== 'all') {
            $sql .= " AND al.scope = ?";
            $params[] = $filters['scope'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (al.message LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'sss';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND al.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND al.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Set actor_name based on whether actor_user_id exists
            $row['actor_name'] = $row['actor_user_id'] ? ($row['username'] ?? 'Unknown User') : 'System';
            $activities[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all user activities error: " . $e->getMessage());
    }
    
    return $activities;
}

function getUserActivitiesCount(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM activity_log al LEFT JOIN users u ON al.actor_user_id = u.id WHERE 1=1";
        
        $params = [];
        $types = '';
        
        // Apply filters
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $sql .= " AND al.actor_user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['scope']) && $filters['scope'] !== 'all') {
            $sql .= " AND al.scope = ?";
            $params[] = $filters['scope'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (al.message LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $types .= 'sss';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND al.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND al.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get user activities count error: " . $e->getMessage());
        return 0;
    }
}

function clearUserActivities(int $userId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM activity_log WHERE actor_user_id = ?");
        $stmt->bind_param("i", $userId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Clear user activities error: " . $e->getMessage());
        return false;
    }
}

function deleteActivity(int $activityId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM activity_log WHERE id = ?");
        $stmt->bind_param("i", $activityId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete activity error: " . $e->getMessage());
        return false;
    }
}

function getActivityStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_activities' => 0,
        'today_activities' => 0,
        'security_activities' => 0,
        'admin_activities' => 0,
        'active_users' => 0
    ];
    
    try {
        // Total activities
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM activity_log");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_activities'] = $result->fetch_assoc()['total'];
        }
        
        // Today's activities
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM activity_log WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['today_activities'] = $result->fetch_assoc()['today'];
        }
        
        // Security activities
        $stmt = $conn->prepare("SELECT COUNT(*) as security FROM activity_log WHERE scope = 'security'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['security_activities'] = $result->fetch_assoc()['security'];
        }
        
        // Admin activities
        $stmt = $conn->prepare("SELECT COUNT(*) as admin FROM activity_log WHERE scope = 'admin'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['admin_activities'] = $result->fetch_assoc()['admin'];
        }
        
        // Active users (users with activities in last 7 days)
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT actor_user_id) as active_users FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND actor_user_id IS NOT NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['active_users'] = $result->fetch_assoc()['active_users'];
        }
        
    } catch (Exception $e) {
        error_log("Get activity statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function getAllUsersForFilter(): array {
    $conn = getConnection();
    $users = [];
    
    try {
        $stmt = $conn->prepare("SELECT id, username, email FROM users WHERE status = 'active' ORDER BY username");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get users for filter error: " . $e->getMessage());
    }
    
    return $users;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Activity Monitor - NetSA Bingo Admin</title>
    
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
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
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
            justify-content: between;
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

        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .activities-table {
            width: 100%;
            border-collapse: collapse;
        }

        .activities-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .activities-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .activities-table tbody tr:hover {
            background: #f9fafb;
        }

        .scope-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .scope-badge.system { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .scope-badge.admin { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .scope-badge.game { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .scope-badge.security { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .level-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .level-badge.info { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .level-badge.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .level-badge.error { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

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
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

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

        .activity-message {
            max-width: 300px;
            word-wrap: break-word;
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
            .search-filters { flex-direction: column; align-items: stretch; }
            .activities-table { font-size: 0.875rem; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            .card-header { flex-direction: column; align-items: stretch; }
            .action-buttons { flex-direction: column; }
            .activity-message { max-width: 200px; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">User Activity Monitor</h1>
            <p class="text-muted">Monitor and track all user activities across the platform</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php $stats = getActivityStatistics(); ?>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_activities']); ?></div>
                <div class="stat-label">Total Activities</div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['today_activities']); ?></div>
                <div class="stat-label">Today's Activities</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-icon danger">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['security_activities']); ?></div>
                <div class="stat-label">Security Events</div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_users']); ?></div>
                <div class="stat-label">Active Users (7 days)</div>
            </div>
        </div>

        <!-- Activities Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Activity Log</h5>
                <div class="search-filters">
                    <form method="GET" class="d-flex gap-2 flex-wrap">
                        <select name="user_id" class="form-select">
                            <option value="0">All Users</option>
                            <?php foreach (getAllUsersForFilter() as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $userId === $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="scope" class="form-select">
                            <option value="all" <?php echo $scope === 'all' ? 'selected' : ''; ?>>All Scopes</option>
                            <option value="system" <?php echo $scope === 'system' ? 'selected' : ''; ?>>System</option>
                            <option value="admin" <?php echo $scope === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="game" <?php echo $scope === 'game' ? 'selected' : ''; ?>>Game</option>
                            <option value="security" <?php echo $scope === 'security' ? 'selected' : ''; ?>>Security</option>
                        </select>
                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>" placeholder="From">
                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>" placeholder="To">
                        <input type="text" name="search" class="form-control" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="activities-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Scope</th>
                            <th>Level</th>
                            <th>Message</th>
                            <th>Actor</th>
                            <th>Date/Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($activities)): ?>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td>#<?php echo $activity['id']; ?></td>
                                    <td>
                                        <?php if ($activity['actor_user_id']): ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($activity['email']); ?></small>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="scope-badge <?php echo $activity['scope']; ?>">
                                            <?php echo ucfirst($activity['scope']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="level-badge <?php echo $activity['level']; ?>">
                                            <?php echo ucfirst($activity['level']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="activity-message">
                                            <?php echo htmlspecialchars($activity['message']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($activity['actor_name']); ?>
                                    </td>
                                    <td>
                                        <?php echo date('M j, o H:i:s', strtotime($activity['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-delete" onclick="deleteActivity(<?php echo $activity['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No activities found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&user_id=<?php echo $userId; ?>&scope=<?php echo $scope; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&user_id=<?php echo $userId; ?>&scope=<?php echo $scope; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&user_id=<?php echo $userId; ?>&scope=<?php echo $scope; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-refresh every 30 seconds
            setInterval(() => {
                const currentUrl = new URL(window.location);
                currentUrl.searchParams.set('refresh', Date.now());
                window.location.href = currentUrl.toString();
            }, 30000);
        });

        function deleteActivity(activityId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('user-activity.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_activity&activity_id=${activityId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete activity', 'error');
                    });
                }
            });
        }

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

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();
    </script>
</body>
</html>
