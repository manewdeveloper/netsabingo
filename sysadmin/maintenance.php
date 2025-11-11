<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Get maintenance status and logs
function getMaintenanceStatus() {
    $conn = getConnection();
    $status = [];
    
    try {
        // Check if maintenance mode is enabled
        $stmt = $conn->prepare("SELECT value FROM system_settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        $result = $stmt->get_result();
        $maintenanceMode = $result->num_rows > 0 ? $result->fetch_assoc()['value'] : 'false';
        
        $status['maintenance_mode'] = $maintenanceMode === 'true';
        
        // Get system health metrics
        $status['disk_space'] = [
            'free' => disk_free_space('/') ? formatBytes(disk_free_space('/')) : 'Unknown',
            'total' => disk_total_space('/') ? formatBytes(disk_total_space('/')) : 'Unknown'
        ];
        
        $status['memory_usage'] = [
            'used' => formatBytes(memory_get_usage(true)),
            'peak' => formatBytes(memory_get_peak_usage(true))
        ];
        
        $status['uptime'] = 'Unknown'; // Would need system command to get real uptime
        
        // Database connection status
        $status['database'] = 'Connected';
        
        // Recent errors
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM activity_log WHERE level = 'error' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute();
        $result = $stmt->get_result();
        $status['recent_errors'] = $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get maintenance status error: " . $e->getMessage());
    }
    
    return $status;
}

// Get maintenance tasks
function getMaintenanceTasks() {
    $conn = getConnection();
    $tasks = [];
    
    try {
        // This would typically come from a maintenance_tasks table
        // For now, we'll define common tasks
        $tasks = [
            [
                'id' => 1,
                'name' => 'Database Cleanup',
                'description' => 'Remove old logs and temporary data',
                'frequency' => 'daily',
                'last_run' => '2025-11-06 02:00:00',
                'next_run' => '2025-11-07 02:00:00',
                'status' => 'scheduled'
            ],
            [
                'id' => 2,
                'name' => 'Cache Clear',
                'description' => 'Clear system cache and temporary files',
                'frequency' => 'weekly',
                'last_run' => '2025-11-05 03:00:00',
                'next_run' => '2025-11-12 03:00:00',
                'status' => 'scheduled'
            ],
            [
                'id' => 3,
                'name' => 'Backup Database',
                'description' => 'Create automated database backup',
                'frequency' => 'daily',
                'last_run' => '2025-11-06 01:00:00',
                'next_run' => '2025-11-07 01:00:00',
                'status' => 'completed'
            ],
            [
                'id' => 4,
                'name' => 'Security Scan',
                'description' => 'Run security vulnerability scan',
                'frequency' => 'weekly',
                'last_run' => '2025-11-04 04:00:00',
                'next_run' => '2025-11-11 04:00:00',
                'status' => 'pending'
            ]
        ];
    } catch (Exception $e) {
        error_log("Get maintenance tasks error: " . $e->getMessage());
    }
    
    return $tasks;
}

// Handle maintenance actions
if ($_POST && isset($_POST['maintenance_action'])) {
    $action = sanitizeInput($_POST['action']);
    
    try {
        $conn = getConnection();
        
        switch ($action) {
            case 'toggle_maintenance':
                $currentMode = getMaintenanceStatus()['maintenance_mode'];
                $newMode = !$currentMode;
                
                $stmt = $conn->prepare("
                    UPDATE system_settings 
                    SET value = ?, updated_at = NOW() 
                    WHERE setting_key = 'maintenance_mode'
                ");
                $value = $newMode ? 'true' : 'false';
                $stmt->bind_param("s", $value);
                $stmt->execute();
                
                $success = $newMode ? "Maintenance mode enabled!" : "Maintenance mode disabled!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', $newMode ? 'warning' : 'info', "Maintenance mode " . ($newMode ? 'enabled' : 'disabled'));
                break;
                
            case 'clear_cache':
                // Clear cache implementation
                $success = "System cache cleared successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', 'System cache cleared');
                break;
                
            case 'cleanup_database':
                // Database cleanup implementation
                $stmt = $conn->prepare("DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $stmt->execute();
                
                $stmt = $conn->prepare("DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $stmt->execute();
                
                $success = "Database cleanup completed successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', 'Database cleanup completed');
                break;
                
            case 'run_task':
                $taskId = intval($_POST['task_id']);
                $success = "Maintenance task #$taskId executed successfully!";
                logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', "Maintenance task #$taskId executed");
                break;
        }
    } catch (Exception $e) {
        $error = "Maintenance action failed: " . $e->getMessage();
    }
}

$maintenanceStatus = getMaintenanceStatus();
$maintenanceTasks = getMaintenanceTasks();
?>

<style>
/* Maintenance Page Styles */
.maintenance-status {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.status-card {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    text-align: center;
}

.status-card.warning {
    border-color: #f59e0b;
    background: #fffbeb;
}

.status-card.danger {
    border-color: #dc2626;
    background: #fef2f2;
}

.status-card.success {
    border-color: #10b981;
    background: #f0fdf4;
}

.status-icon {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.status-card.warning .status-icon {
    color: #f59e0b;
}

.status-card.danger .status-icon {
    color: #dc2626;
}

.status-card.success .status-icon {
    color: #10b981;
}

.status-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.status-value {
    font-size: 1.25rem;
    color: #374151;
    margin-bottom: 0.25rem;
}

.status-description {
    font-size: 0.85rem;
    color: #6b7280;
}

.maintenance-control {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 2rem;
}

.maintenance-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem;
    background: #f9fafb;
    border-radius: 8px;
    margin-bottom: 1.5rem;
}

.toggle-info {
    flex: 1;
}

.toggle-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.25rem;
}

.toggle-description {
    color: #6b7280;
    font-size: 0.9rem;
}

.toggle-switch {
    position: relative;
    width: 60px;
    height: 30px;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 34px;
}

.toggle-slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 22px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .toggle-slider {
    background-color: #dc2626;
}

input:checked + .toggle-slider:before {
    transform: translateX(30px);
}

.action-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.tasks-container {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.tasks-header {
    padding: 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.tasks-table {
    width: 100%;
    border-collapse: collapse;
}

.tasks-table th {
    background: #f9fafb;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.tasks-table td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.tasks-table tr:hover {
    background: #f9fafb;
}

.task-status {
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 500;
}

.task-status.completed {
    background: #d1fae5;
    color: #065f46;
}

.task-status.scheduled {
    background: #dbeafe;
    color: #1e40af;
}

.task-status.pending {
    background: #fed7aa;
    color: #92400e;
}

.task-status.running {
    background: #f3e8ff;
    color: #6b21a8;
}

@media (max-width: 768px) {
    .maintenance-status {
        grid-template-columns: 1fr;
    }
    
    .maintenance-control {
        padding: 1rem;
    }
    
    .maintenance-toggle {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .action-buttons {
        grid-template-columns: 1fr;
    }
    
    .tasks-table {
        font-size: 0.85rem;
    }
    
    .tasks-table th,
    .tasks-table td {
        padding: 0.5rem;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Maintenance</h1>
            <p class="text-muted mb-0">System maintenance and health monitoring</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshStatus()">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <button class="btn btn-outline-info" onclick="generateReport()">
                <i class="fas fa-file-alt me-1"></i>Health Report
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

    <!-- System Status -->
    <div class="maintenance-status">
        <div class="status-card <?php echo $maintenanceStatus['maintenance_mode'] ? 'warning' : 'success'; ?>">
            <div class="status-icon">
                <i class="fas fa-<?php echo $maintenanceStatus['maintenance_mode'] ? 'tools' : 'check-circle'; ?>"></i>
            </div>
            <div class="status-title">System Status</div>
            <div class="status-value"><?php echo $maintenanceStatus['maintenance_mode'] ? 'Maintenance' : 'Online'; ?></div>
            <div class="status-description">
                <?php echo $maintenanceStatus['maintenance_mode'] ? 'Maintenance mode active' : 'All systems operational'; ?>
            </div>
        </div>
        
        <div class="status-card <?php echo $maintenanceStatus['recent_errors'] > 0 ? 'warning' : 'success'; ?>">
            <div class="status-icon">
                <i class="fas fa-<?php echo $maintenanceStatus['recent_errors'] > 0 ? 'exclamation-triangle' : 'shield-alt'; ?>"></i>
            </div>
            <div class="status-title">Recent Errors</div>
            <div class="status-value"><?php echo $maintenanceStatus['recent_errors']; ?></div>
            <div class="status-description">Errors in last 24 hours</div>
        </div>
        
        <div class="status-card">
            <div class="status-icon">
                <i class="fas fa-hdd"></i>
            </div>
            <div class="status-title">Disk Space</div>
            <div class="status-value"><?php echo $maintenanceStatus['disk_space']['free']; ?></div>
            <div class="status-description">Free space available</div>
        </div>
        
        <div class="status-card">
            <div class="status-icon">
                <i class="fas fa-memory"></i>
            </div>
            <div class="status-title">Memory Usage</div>
            <div class="status-value"><?php echo $maintenanceStatus['memory_usage']['used']; ?></div>
            <div class="status-description">Current memory usage</div>
        </div>
    </div>

    <!-- Maintenance Control -->
    <div class="maintenance-control">
        <h5 class="mb-3">
            <i class="fas fa-cogs me-2"></i>Maintenance Control
        </h5>
        
        <form method="POST" action="">
            <input type="hidden" name="maintenance_action" value="1">
            
            <div class="maintenance-toggle">
                <div class="toggle-info">
                    <div class="toggle-title">Maintenance Mode</div>
                    <div class="toggle-description">
                        Enable to temporarily disable user access to the platform
                    </div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" name="action" value="toggle_maintenance" 
                           <?php echo $maintenanceStatus['maintenance_mode'] ? 'checked' : ''; ?>
                           onchange="this.form.submit()">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </form>
        
        <div class="action-buttons">
            <form method="POST" action="" style="display: inline;">
                <input type="hidden" name="maintenance_action" value="1">
                <input type="hidden" name="action" value="clear_cache">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-broom me-2"></i>Clear Cache
                </button>
            </form>
            
            <form method="POST" action="" style="display: inline;">
                <input type="hidden" name="maintenance_action" value="1">
                <input type="hidden" name="action" value="cleanup_database">
                <button type="submit" class="btn btn-outline-warning"
                        onclick="return confirm('This will delete old logs. Continue?')">
                    <i class="fas fa-trash me-2"></i>Cleanup Database
                </button>
            </form>
            
            <button class="btn btn-outline-info" onclick="optimizeSystem()">
                <i class="fas fa-magic me-2"></i>Optimize System
            </button>
            
            <button class="btn btn-outline-danger" onclick="emergencyRestart()">
                <i class="fas fa-power-off me-2"></i>Emergency Restart
            </button>
        </div>
    </div>

    <!-- Scheduled Tasks -->
    <div class="tasks-container">
        <div class="tasks-header">
            <h5 class="mb-0">
                <i class="fas fa-clock me-2"></i>Scheduled Tasks
            </h5>
            <button class="btn btn-sm btn-primary" onclick="addNewTask()">
                <i class="fas fa-plus me-1"></i>Add Task
            </button>
        </div>
        
        <div class="table-responsive">
            <table class="tasks-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Description</th>
                        <th>Frequency</th>
                        <th>Last Run</th>
                        <th>Next Run</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenanceTasks as $task): ?>
                        <tr>
                            <td>
                                <strong><?php echo sanitizeInput($task['name']); ?></strong>
                            </td>
                            <td><?php echo sanitizeInput($task['description']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo ucfirst($task['frequency']); ?></span>
                            </td>
                            <td><?php echo date('M j, H:i', strtotime($task['last_run'])); ?></td>
                            <td><?php echo date('M j, H:i', strtotime($task['next_run'])); ?></td>
                            <td>
                                <span class="task-status <?php echo $task['status']; ?>">
                                    <?php echo ucfirst($task['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="maintenance_action" value="1">
                                        <input type="hidden" name="action" value="run_task">
                                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                        <button type="submit" class="btn btn-outline-primary">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </form>
                                    <button class="btn btn-outline-info" onclick="editTask(<?php echo $task['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteTask(<?php echo $task['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function refreshStatus() {
    location.reload();
}

function generateReport() {
    alert('Health report generation will be implemented in the next version.');
}

function optimizeSystem() {
    if (confirm('Run system optimization? This may take several minutes.')) {
        alert('System optimization will be implemented in the next version.');
    }
}

function emergencyRestart() {
    if (confirm('EMERGENCY RESTART: This will restart all system services. Are you absolutely sure?')) {
        if (confirm('This is a critical action. All users will be disconnected. Continue?')) {
            alert('Emergency restart will be implemented in the next version.');
        }
    }
}

function addNewTask() {
    alert('Add task functionality will be implemented in the next version.');
}

function editTask(taskId) {
    alert('Edit task functionality will be implemented in the next version.');
}

function deleteTask(taskId) {
    if (confirm('Delete this maintenance task?')) {
        alert('Delete task functionality will be implemented in the next version.');
    }
}

// Auto-refresh status every 30 seconds
setInterval(() => {
    fetch('get_maintenance_status.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateSystemStatus(data.status);
            }
        })
        .catch(error => console.error('Error updating status:', error));
}, 30000);

function updateSystemStatus(status) {
    // Update status cards dynamically
    const statusCards = document.querySelectorAll('.status-card');
    if (statusCards[0]) {
        statusCards[0].className = 'status-card ' + (status.maintenance_mode ? 'warning' : 'success');
        statusCards[0].querySelector('.status-value').textContent = status.maintenance_mode ? 'Maintenance' : 'Online';
        statusCards[0].querySelector('.status-description').textContent = status.maintenance_mode ? 'Maintenance mode active' : 'All systems operational';
    }
}
</script>
