<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Get system statistics
function getSystemStatistics() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_users'] = $result->fetch_assoc()['total'];
        
        // Active users
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM users WHERE status = 'active'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_users'] = $result->fetch_assoc()['active'];
        
        // Total games
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM games");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_games'] = $result->fetch_assoc()['total'];
        
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM games WHERE status = 'playing'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_games'] = $result->fetch_assoc()['active'];
        
        // Total transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_transactions'] = $result->fetch_assoc()['total'];
        
        // Today's transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM transactions WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['today_transactions'] = $result->fetch_assoc()['today'];
        
        // Total revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE type IN ('purchase_card', 'fee') AND status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_revenue'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Today's revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as today FROM transactions WHERE DATE(created_at) = CURDATE() AND type IN ('purchase_card', 'fee') AND status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['today_revenue'] = $result->fetch_assoc()['today'] ?? 0;
        
        // System health
        $stats['database_status'] = 'Connected';
        $stats['disk_space'] = disk_free_space('/') ? formatBytes(disk_free_space('/')) : 'Unknown';
        $stats['memory_usage'] = formatBytes(memory_get_usage(true));
        $stats['php_version'] = PHP_VERSION;
        
    } catch (Exception $e) {
        error_log("Get system statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function getRecentActivity() {
    $conn = getConnection();
    $activities = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT al.message, al.scope, al.level, al.created_at, u.username 
            FROM activity_log al 
            LEFT JOIN users u ON al.actor_user_id = u.id 
            ORDER BY al.created_at DESC 
            LIMIT 10
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $activities = $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Get recent activity error: " . $e->getMessage());
    }
    
    return $activities;
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

$systemStats = getSystemStatistics();
$recentActivity = getRecentActivity();
?>

<style>
/* Main Content */
.main-content {
    margin-left: 280px;
    margin-top: 70px;
    padding: 2rem;
    min-height: calc(100vh - 70px);
    transition: all 0.3s ease;
}

.main-content.sidebar-open {
    margin-left: 0;
}

/* Dashboard Cards */
.dashboard-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.dashboard-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

/* Stat Cards */
.stat-card {
    text-align: center;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    color: white;
}

.stat-icon.users { background: linear-gradient(135deg, #3b82f6, #2563eb); }
.stat-icon.games { background: linear-gradient(135deg, #10b981, #059669); }
.stat-icon.transactions { background: linear-gradient(135deg, #f59e0b, #d97706); }
.stat-icon.revenue { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6b7280;
    font-weight: 500;
    margin-bottom: 0.5rem;
}

.stat-change {
    font-size: 0.85rem;
    font-weight: 500;
}

.stat-change.positive { color: #10b981; }
.stat-change.negative { color: #ef4444; }

/* Activity List */
.activity-item {
    display: flex;
    align-items: start;
    gap: 1rem;
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
    transition: all 0.3s ease;
}

.activity-item:hover {
    background: #f9fafb;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.activity-icon.info { background: #dbeafe; color: #3b82f6; }
.activity-icon.success { background: #d1fae5; color: #10b981; }
.activity-icon.warning { background: #fed7aa; color: #f59e0b; }
.activity-icon.error { background: #fee2e2; color: #ef4444; }

.activity-content {
    flex: 1;
}

.activity-message {
    font-weight: 500;
    color: #1f2937;
    margin-bottom: 0.25rem;
}

.activity-meta {
    font-size: 0.85rem;
    color: #6b7280;
}

/* Quick Actions */
.quick-action {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 1.5rem;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    text-decoration: none;
    color: #1f2937;
    transition: all 0.3s ease;
}

.quick-action:hover {
    border-color: var(--primary-color);
    color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(220, 38, 38, 0.15);
    text-decoration: none;
}

.quick-action i {
    font-size: 2rem;
    margin-bottom: 1rem;
    color: var(--primary-color);
}

.quick-action h6 {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.quick-action small {
    color: #6b7280;
}

/* System Health */
.health-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.health-item:last-child {
    border-bottom: none;
}

.health-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 500;
    color: #1f2937;
}

.health-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.status-dot.online { background: #10b981; }
.status-dot.warning { background: #f59e0b; }
.status-dot.offline { background: #ef4444; }

/* Responsive */
@media (max-width: 1200px) {
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .stat-value {
        font-size: 2rem;
    }
}

@media (max-width: 768px) {
    .main-content {
        padding: 1rem;
    }
    
    .dashboard-card {
        padding: 1rem;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .quick-action {
        padding: 1rem;
    }
    
    .quick-action i {
        font-size: 1.5rem;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">SuperAdmin Dashboard</h1>
            <p class="text-muted mb-0">Complete system overview and control</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshDashboard()">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <button class="btn btn-primary" onclick="exportData()">
                <i class="fas fa-download me-1"></i>Export
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo number_format($systemStats['total_users']); ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up me-1"></i>
                    <?php echo number_format($systemStats['active_users']); ?> active
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div class="stat-icon games">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="stat-value"><?php echo number_format($systemStats['total_games']); ?></div>
                <div class="stat-label">Total Games</div>
                <div class="stat-change positive">
                    <i class="fas fa-play me-1"></i>
                    <?php echo number_format($systemStats['active_games']); ?> active
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div class="stat-icon transactions">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($systemStats['total_transactions']); ?></div>
                <div class="stat-label">Total Transactions</div>
                <div class="stat-change positive">
                    <i class="fas fa-calendar-day me-1"></i>
                    <?php echo number_format($systemStats['today_transactions']); ?> today
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
            <div class="dashboard-card stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-value"><?php echo formatCurrency($systemStats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up me-1"></i>
                    <?php echo formatCurrency($systemStats['today_revenue']); ?> today
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Activity -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>Recent Activity
                    </h5>
                    <a href="activity-logs.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                
                <?php if (empty($recentActivity)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                        <p class="text-muted">No recent activity found</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recentActivity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?php echo $activity['level']; ?>">
                                    <i class="fas fa-<?php echo $activity['level'] === 'info' ? 'info' : ($activity['level'] === 'warning' ? 'exclamation' : 'check'); ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-message"><?php echo sanitizeInput($activity['message']); ?></div>
                                    <div class="activity-meta">
                                        <?php if ($activity['username']): ?>
                                            <i class="fas fa-user me-1"></i><?php echo sanitizeInput($activity['username']); ?> •
                                        <?php endif; ?>
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M j, H:i', strtotime($activity['created_at'])); ?> •
                                        <i class="fas fa-tag me-1"></i><?php echo ucfirst($activity['scope']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- System Health & Quick Actions -->
        <div class="col-xl-4 col-lg-5">
            <!-- System Health -->
            <div class="dashboard-card mb-4">
                <h5 class="mb-3">
                    <i class="fas fa-heartbeat me-2"></i>System Health
                </h5>
                <div class="health-list">
                    <div class="health-item">
                        <div class="health-label">
                            <i class="fas fa-database"></i>
                            Database
                        </div>
                        <div class="health-status">
                            <span class="status-dot online"></span>
                            <span>Connected</span>
                        </div>
                    </div>
                    <div class="health-item">
                        <div class="health-label">
                            <i class="fas fa-hdd"></i>
                            Disk Space
                        </div>
                        <div class="health-status">
                            <span class="status-dot online"></span>
                            <span><?php echo $systemStats['disk_space']; ?> free</span>
                        </div>
                    </div>
                    <div class="health-item">
                        <div class="health-label">
                            <i class="fas fa-memory"></i>
                            Memory
                        </div>
                        <div class="health-status">
                            <span class="status-dot warning"></span>
                            <span><?php echo $systemStats['memory_usage']; ?></span>
                        </div>
                    </div>
                    <div class="health-item">
                        <div class="health-label">
                            <i class="fas fa-code"></i>
                            PHP Version
                        </div>
                        <div class="health-status">
                            <span class="status-dot online"></span>
                            <span><?php echo $systemStats['php_version']; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <h5 class="mb-3">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </h5>
                <div class="row g-2">
                    <div class="col-6">
                        <a href="users.php" class="quick-action">
                            <i class="fas fa-users-cog"></i>
                            <h6>Users</h6>
                            <small>Manage users</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="games.php" class="quick-action">
                            <i class="fas fa-gamepad"></i>
                            <h6>Games</h6>
                            <small>Control games</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="transactions.php" class="quick-action">
                            <i class="fas fa-coins"></i>
                            <h6>Finance</h6>
                            <small>View transactions</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="system-settings.php" class="quick-action">
                            <i class="fas fa-cogs"></i>
                            <h6>Settings</h6>
                            <small>System config</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function refreshDashboard() {
    location.reload();
}

function exportData() {
    // Export dashboard data
    try {
        const data = {
            stats: <?php echo json_encode($systemStats, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            timestamp: new Date().toISOString()
        };
        
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'superadmin-dashboard-' + new Date().toISOString().split('T')[0] + '.json';
        a.click();
        URL.revokeObjectURL(url);
    } catch (error) {
        console.error('Export error:', error);
        alert('Error exporting data. Please try again.');
    }
}

// Auto-refresh every 30 seconds
setTimeout(() => {
    location.reload();
}, 30000);
</script>
