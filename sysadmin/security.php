<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Get security logs
function getSecurityLogs() {
    $conn = getConnection();
    $logs = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT sl.*, u.username 
            FROM security_logs sl 
            LEFT JOIN users u ON sl.user_id = u.id 
            ORDER BY sl.created_at DESC 
            LIMIT 50
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Get security logs error: " . $e->getMessage());
    }
    
    return $logs;
}

// Get security statistics
function getSecurityStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total security events
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM security_logs");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_events'] = $result->fetch_assoc()['total'];
        
        // Critical events
        $stmt = $conn->prepare("SELECT COUNT(*) as critical FROM security_logs WHERE severity = 'critical'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['critical_events'] = $result->fetch_assoc()['critical'];
        
        // Unresolved events
        $stmt = $conn->prepare("SELECT COUNT(*) as unresolved FROM security_logs WHERE is_resolved = 0");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['unresolved_events'] = $result->fetch_assoc()['unresolved'];
        
        // Recent failed logins
        $stmt = $conn->prepare("SELECT COUNT(*) as failed_logins FROM security_logs WHERE event_type = 'failed_login' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['failed_logins_24h'] = $result->fetch_assoc()['failed_logins'];
        
    } catch (Exception $e) {
        error_log("Get security stats error: " . $e->getMessage());
    }
    
    return $stats;
}

// Handle security action
if ($_POST && isset($_POST['security_action'])) {
    $action = sanitizeInput($_POST['action']);
    
    try {
        switch ($action) {
            case 'clear_logs':
                $conn = getConnection();
                $stmt = $conn->prepare("DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $stmt->execute();
                $success = "Old security logs cleared successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'security', 'info', 'Security logs cleared');
                break;
                
            case 'lock_all_users':
                $conn = getConnection();
                $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE role != 'superadmin'");
                $stmt->execute();
                $success = "All non-superadmin users have been suspended!";
                logActivity($_SESSION['superadmin_user_id'], 'security', 'warning', 'All users suspended');
                break;
                
            case 'reset_sessions':
                $conn = getConnection();
                $stmt = $conn->prepare("DELETE FROM sessions");
                $stmt->execute();
                $success = "All user sessions have been reset!";
                logActivity($_SESSION['superadmin_user_id'], 'security', 'warning', 'All sessions reset');
                break;
        }
    } catch (Exception $e) {
        $error = "Security action failed: " . $e->getMessage();
    }
}

$securityLogs = getSecurityLogs();
$securityStats = getSecurityStats();
?>

<style>
/* Security Page Styles */
.security-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.security-stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    text-align: center;
}

.security-stat-value {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.security-stat-value.critical {
    color: #dc2626;
}

.security-stat-value.warning {
    color: #f59e0b;
}

.security-stat-value.info {
    color: #3b82f6;
}

.security-stat-label {
    color: #6b7280;
    font-size: 0.9rem;
}

.security-actions {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 2rem;
}

.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.action-card {
    padding: 1.5rem;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    text-align: center;
    transition: all 0.3s ease;
}

.action-card:hover {
    border-color: #dc2626;
    transform: translateY(-2px);
}

.action-card.critical {
    border-color: #dc2626;
    background: #fef2f2;
}

.action-card.warning {
    border-color: #f59e0b;
    background: #fffbeb;
}

.action-card.info {
    border-color: #3b82f6;
    background: #eff6ff;
}

.action-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.action-card.critical .action-icon {
    color: #dc2626;
}

.action-card.warning .action-icon {
    color: #f59e0b;
}

.action-card.info .action-icon {
    color: #3b82f6;
}

.action-title {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.action-description {
    font-size: 0.85rem;
    color: #6b7280;
    margin-bottom: 1rem;
}

.security-logs {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.logs-header {
    padding: 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: between;
    align-items: center;
}

.logs-table {
    width: 100%;
    border-collapse: collapse;
}

.logs-table th {
    background: #f9fafb;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.logs-table td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.logs-table tr:hover {
    background: #f9fafb;
}

.severity-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 500;
}

.severity-badge.critical {
    background: #fee2e2;
    color: #991b1b;
}

.severity-badge.high {
    background: #fecaca;
    color: #dc2626;
}

.severity-badge.medium {
    background: #fed7aa;
    color: #92400e;
}

.severity-badge.low {
    background: #dbeafe;
    color: #1e40af;
}

.event-type {
    font-family: monospace;
    background: #f3f4f6;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.85rem;
}

@media (max-width: 768px) {
    .security-stats {
        grid-template-columns: 1fr;
    }
    
    .action-grid {
        grid-template-columns: 1fr;
    }
    
    .security-actions {
        padding: 1rem;
    }
    
    .logs-table {
        font-size: 0.85rem;
    }
    
    .logs-table th,
    .logs-table td {
        padding: 0.5rem;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Security Center</h1>
            <p class="text-muted mb-0">Monitor and manage system security</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshSecurityLogs()">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <button class="btn btn-outline-warning" onclick="generateSecurityReport()">
                <i class="fas fa-file-alt me-1"></i>Report
            </button>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Security Statistics -->
    <div class="security-stats">
        <div class="security-stat-card">
            <div class="security-stat-value"><?php echo number_format($securityStats['total_events']); ?></div>
            <div class="security-stat-label">Total Events</div>
        </div>
        <div class="security-stat-card">
            <div class="security-stat-value critical"><?php echo number_format($securityStats['critical_events']); ?></div>
            <div class="security-stat-label">Critical Events</div>
        </div>
        <div class="security-stat-card">
            <div class="security-stat-value warning"><?php echo number_format($securityStats['unresolved_events']); ?></div>
            <div class="security-stat-label">Unresolved</div>
        </div>
        <div class="security-stat-card">
            <div class="security-stat-value info"><?php echo number_format($securityStats['failed_logins_24h']); ?></div>
            <div class="security-stat-label">Failed Logins (24h)</div>
        </div>
    </div>

    <!-- Security Actions -->
    <div class="security-actions">
        <h5 class="mb-0">
            <i class="fas fa-shield-alt me-2"></i>Security Actions
        </h5>
        
        <div class="action-grid">
            <div class="action-card critical">
                <div class="action-icon">
                    <i class="fas fa-user-lock"></i>
                </div>
                <div class="action-title">Lock All Users</div>
                <div class="action-description">Immediately suspend all non-superadmin users</div>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="security_action" value="1">
                    <input type="hidden" name="action" value="lock_all_users">
                    <button type="submit" class="btn btn-danger btn-sm" 
                            onclick="return confirm('This will suspend ALL users. Are you sure?')">
                        <i class="fas fa-lock me-1"></i>Execute
                    </button>
                </form>
            </div>
            
            <div class="action-card warning">
                <div class="action-icon">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <div class="action-title">Reset Sessions</div>
                <div class="action-description">Force all users to log out immediately</div>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="security_action" value="1">
                    <input type="hidden" name="action" value="reset_sessions">
                    <button type="submit" class="btn btn-warning btn-sm"
                            onclick="return confirm('This will log out all users. Continue?')">
                        <i class="fas fa-redo me-1"></i>Execute
                    </button>
                </form>
            </div>
            
            <div class="action-card info">
                <div class="action-icon">
                    <i class="fas fa-trash"></i>
                </div>
                <div class="action-title">Clear Old Logs</div>
                <div class="action-description">Remove security logs older than 30 days</div>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="security_action" value="1">
                    <input type="hidden" name="action" value="clear_logs">
                    <button type="submit" class="btn btn-primary btn-sm"
                            onclick="return confirm('Delete old security logs?')">
                        <i class="fas fa-broom me-1"></i>Execute
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Security Logs -->
    <div class="security-logs">
        <div class="logs-header">
            <h5 class="mb-0">
                <i class="fas fa-list-alt me-2"></i>Recent Security Events
            </h5>
        </div>
        
        <?php if (empty($securityLogs)): ?>
            <div class="text-center py-5">
                <i class="fas fa-shield-alt fa-3x text-muted mb-3"></i>
                <p class="text-muted">No security events found.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Event Type</th>
                            <th>User</th>
                            <th>Description</th>
                            <th>Severity</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($securityLogs as $log): ?>
                            <tr>
                                <td><?php echo date('M j, H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <span class="event-type"><?php echo sanitizeInput($log['event_type']); ?></span>
                                </td>
                                <td><?php echo sanitizeInput($log['username'] ?? 'System'); ?></td>
                                <td><?php echo sanitizeInput(substr($log['event_description'], 0, 50)) . '...'; ?></td>
                                <td>
                                    <span class="severity-badge <?php echo $log['severity']; ?>">
                                        <?php echo ucfirst($log['severity']); ?>
                                    </span>
                                </td>
                                <td><?php echo $log['ip_address'] ? long2ip($log['ip_address']) : '-'; ?></td>
                                <td>
                                    <?php if ($log['is_resolved']): ?>
                                        <span class="badge bg-success">Resolved</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Open</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" onclick="viewLogDetails(<?php echo $log['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if (!$log['is_resolved']): ?>
                                            <button class="btn btn-outline-success" onclick="resolveLog(<?php echo $log['id']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh critical events every 10 seconds
    setInterval(() => {
        fetch('get_security_stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateSecurityStats(data.stats);
                }
            })
            .catch(error => console.error('Error updating security stats:', error));
    }, 10000);
});

function refreshSecurityLogs() {
    location.reload();
}

function generateSecurityReport() {
    alert('Security report generation will be implemented in the next version.');
}

function viewLogDetails(logId) {
    alert('Log details view will be implemented in the next version.');
}

function resolveLog(logId) {
    if (confirm('Mark this security event as resolved?')) {
        // Implement resolve functionality
        alert('Resolve functionality will be implemented in the next version.');
    }
}

function updateSecurityStats(stats) {
    // Update statistics in real-time
    const statValues = document.querySelectorAll('.security-stat-value');
    if (statValues[0]) statValues[0].textContent = stats.total_events.toLocaleString();
    if (statValues[1]) statValues[1].textContent = stats.critical_events.toLocaleString();
    if (statValues[2]) statValues[2].textContent = stats.unresolved_events.toLocaleString();
    if (statValues[3]) statValues[3].textContent = stats.failed_logins_24h.toLocaleString();
}
</script>
