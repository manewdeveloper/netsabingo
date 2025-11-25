<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}


// Get current user data
$currentUser = getCurrentUser();

// Initialize variables
$message = '';
$message_type = '';
$warning_message = '';

// Get current maintenance status
function getMaintenanceStatus() {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_mode'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['setting_value'] ?? 'false';
}

// Get maintenance message
function getMaintenanceMessage() {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_message'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['setting_value'] ?? 'The website is currently under maintenance. Please check back later.';
}

// Get maintenance end time
function getMaintenanceEndTime() {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_end_time'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['setting_value'] ?? null;
}

// Update maintenance setting
function updateMaintenanceSetting($key, $value) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE website_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
    $stmt->bind_param("ss", $value, $key);
    return $stmt->execute();
}

// Log maintenance activity
function logMaintenanceActivity($action, $description) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $stmt->bind_param("issss", $GLOBALS['currentUser']['id'], $action, $description, $ip_address, $user_agent);
    $stmt->execute();
}

// Get maintenance history
function getMaintenanceHistory($limit = 20) {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT * FROM admin_activity_log 
        WHERE action LIKE '%maintenance%' 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $history = [];
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
    return $history;
}

// Get system status
function getSystemStatus() {
    $conn = getConnection();
    $status = [];
    
    // Database connection status
    try {
        $stmt = $conn->query("SELECT 1");
        $status['database'] = 'Connected';
        $status['database_status'] = 'success';
    } catch (Exception $e) {
        $status['database'] = 'Error: ' . $e->getMessage();
        $status['database_status'] = 'danger';
    }
    
    // Backup directory status
    $backup_dir = '../backups/';
    if (is_dir($backup_dir) && is_writable($backup_dir)) {
        $status['backup_dir'] = 'Writable';
        $status['backup_status'] = 'success';
    } else {
        $status['backup_dir'] = 'Not writable or missing';
        $status['backup_status'] = 'danger';
    }
    
    // Active users
    $stmt = $conn->prepare("SELECT COUNT(*) as active_users FROM users WHERE status = 'active'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $status['active_users'] = $row['active_users'];
    
    // Active games
    $stmt = $conn->prepare("SELECT COUNT(*) as active_games FROM games WHERE status = 'playing'");
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $status['active_games'] = $row['active_games'];
    
    return $status;
}

// Handle maintenance actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'toggle_maintenance':
            $enable = $_POST['enable_maintenance'] ?? 'false';
            $maintenance_message = $_POST['maintenance_message'] ?? '';
            $end_time = $_POST['end_time'] ?? '';
            $force_mode = $_POST['force_mode'] ?? 'false';
            
            // Enhanced warnings for enabling maintenance
            if ($enable === 'true') {
                $system_status = getSystemStatus();
                $warning = "⚠️ CRITICAL WARNING: You are about to enable MAINTENANCE MODE!\n\n";
                $warning .= "This will:\n";
                $warning .= "• Lock out ALL users from the platform\n";
                $warning .= "• Stop all new game sessions\n";
                $warning .= "• Display maintenance message to visitors\n";
                $warning .= "• Potentially affect {$system_status['active_users']} active users\n";
                $warning .= "• Interrupt {$system_status['active_games']} active games\n\n";
                $warning .= "Current System Status:\n";
                $warning .= "• Database: {$system_status['database']}\n";
                $warning .= "• Active Users: {$system_status['active_users']}\n";
                $warning .= "• Active Games: {$system_status['active_games']}\n\n";
                
                if ($force_mode !== 'true') {
                    $warning .= "⚠️ RECOMMENDATIONS:\n";
                    $warning .= "• Create a backup first\n";
                    $warning .= "• Notify users in advance\n";
                    $warning .= "• Schedule during low traffic hours\n";
                    $warning .= "• Ensure all critical data is saved\n\n";
                    $warning .= "Type 'FORCE' in the confirmation box to override these warnings.\n\n";
                    $warning .= "Are you absolutely sure you want to continue?";
                    
                    if (!isset($_POST['confirmed']) || $_POST['confirmed'] !== 'FORCE') {
                        $message = $warning;
                        $message_type = 'error';
                        break;
                    }
                } else {
                    $warning .= "⚠️ FORCE MODE: You have overridden safety warnings.\n\n";
                    $warning .= "Are you absolutely sure you want to continue?";
                    
                    if (!confirm($warning)) {
                        $message = "Maintenance activation cancelled.";
                        $message_type = 'info';
                        break;
                    }
                }
            }
            
            try {
                // Update maintenance mode
                updateMaintenanceSetting('maintenance_mode', $enable);
                
                // Update maintenance message
                updateMaintenanceSetting('maintenance_message', $maintenance_message);
                
                // Update end time
                updateMaintenanceSetting('maintenance_end_time', $end_time);
                
                if ($enable === 'true') {
                    $message = "🔧 MAINTENANCE MODE ENABLED - Users are now locked out";
                    $message_type = 'warning';
                    logMaintenanceActivity('maintenance_enabled', "Enabled maintenance mode: $maintenance_message");
                    
                    // Create maintenance log file
                    $log_entry = date('Y-m-d H:i:s') . " - Maintenance enabled by {$currentUser['username']} - Message: $maintenance_message\n";
                    file_put_contents('../maintenance.log', $log_entry, FILE_APPEND);
                } else {
                    $message = "✅ MAINTENANCE MODE DISABLED - Users can now access the platform";
                    $message_type = 'success';
                    logMaintenanceActivity('maintenance_disabled', "Disabled maintenance mode");
                    
                    // Create maintenance log file
                    $log_entry = date('Y-m-d H:i:s') . " - Maintenance disabled by {$currentUser['username']}\n";
                    file_put_contents('../maintenance.log', $log_entry, FILE_APPEND);
                }
                
            } catch (Exception $e) {
                $message = "Error updating maintenance settings: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'schedule_maintenance':
            $schedule_time = $_POST['schedule_time'] ?? '';
            $duration = $_POST['duration'] ?? '';
            $message = $_POST['schedule_message'] ?? '';
            $notify_users = $_POST['notify_users'] ?? 'false';
            
            try {
                // Create scheduled maintenance file
                $schedule_data = [
                    'scheduled_time' => $schedule_time,
                    'duration' => $duration,
                    'message' => $message,
                    'notify_users' => $notify_users,
                    'created_by' => $currentUser['username'],
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                file_put_contents('../scheduled_maintenance.json', json_encode($schedule_data, JSON_PRETTY_PRINT));
                
                $message = "Maintenance scheduled for $schedule_time (Duration: $duration)";
                $message_type = 'success';
                logMaintenanceActivity('maintenance_scheduled', "Scheduled maintenance for $schedule_time");
                
            } catch (Exception $e) {
                $message = "Error scheduling maintenance: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'cancel_scheduled_maintenance':
            try {
                if (file_exists('../scheduled_maintenance.json')) {
                    unlink('../scheduled_maintenance.json');
                }
                
                $message = "Scheduled maintenance cancelled successfully";
                $message_type = 'success';
                logMaintenanceActivity('maintenance_cancelled', "Cancelled scheduled maintenance");
                
            } catch (Exception $e) {
                $message = "Error cancelling scheduled maintenance: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'emergency_shutdown':
            $shutdown_reason = $_POST['shutdown_reason'] ?? 'Emergency shutdown';
            
            try {
                // Force enable maintenance mode
                updateMaintenanceSetting('maintenance_mode', 'true');
                updateMaintenanceSetting('maintenance_message', 'EMERGENCY SHUTDOWN: ' . $shutdown_reason);
                
                // Log emergency shutdown
                $message = "🚨 EMERGENCY SHUTDOWN ACTIVATED - All access immediately blocked";
                $message_type = 'danger';
                logMaintenanceActivity('emergency_shutdown', "Emergency shutdown: $shutdown_reason");
                
                // Create emergency log
                $log_entry = date('Y-m-d H:i:s') . " - EMERGENCY SHUTDOWN by {$currentUser['username']}: $shutdown_reason\n";
                file_put_contents('../emergency_shutdown.log', $log_entry, FILE_APPEND);
                
            } catch (Exception $e) {
                $message = "Error during emergency shutdown: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
    }
}

// Get current settings
$current_maintenance_status = getMaintenanceStatus();
$current_maintenance_message = getMaintenanceMessage();
$current_end_time = getMaintenanceEndTime();
$maintenance_history = getMaintenanceHistory();
$system_status = getSystemStatus();

// Check if maintenance is scheduled
$scheduled_maintenance = null;
if (file_exists('../scheduled_maintenance.json')) {
    $scheduled_maintenance = json_decode(file_get_contents('../scheduled_maintenance.json'), true);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Control - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #0c1cf0ff;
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

        /* Status Cards */
        .status-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            border-left: 4px solid var(--info-color);
        }

        .status-card.active {
            border-left-color: var(--danger-color);
            background: rgba(239, 68, 68, 0.05);
        }

        .status-card.inactive {
            border-left-color: var(--success-color);
            background: rgba(16, 185, 129, 0.05);
        }

        .status-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .status-card.active .status-icon {
            color: var(--danger-color);
        }

        .status-card.inactive .status-icon {
            color: var(--success-color);
        }

        /* Cards */
        .content-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-title i {
            color: var(--primary-color);
        }

        /* Forms */
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select, .form-textarea {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus, .form-textarea:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            outline: none;
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Buttons */
        .btn-primary {
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: #5558e3;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-success {
            background: var(--success-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-warning {
            background: var(--warning-color);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        /* Alerts */
        .alert {
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border: none;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
            border-left: 4px solid var(--warning-color);
        }

        .alert-info {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info-color);
            border-left: 4px solid var(--info-color);
        }

        /* Emergency Section */
        .emergency-section {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border: 2px solid var(--danger-color);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .emergency-title {
            color: var(--danger-color);
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* System Status */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .status-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid var(--info-color);
        }

        .status-item.success {
            border-left-color: var(--success-color);
        }

        .status-item.danger {
            border-left-color: var(--danger-color);
        }

        .status-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .status-value {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* History Table */
        .history-table {
            width: 100%;
            margin: 0;
        }

        .history-table th {
            background: #f8fafc;
            color: var(--dark-color);
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .history-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .history-table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Badges */
        .badge {
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        /* Toggle Switch */
        .form-switch .form-check-input {
            width: 3rem;
            height: 1.5rem;
            cursor: pointer;
        }

        .form-switch .form-check-input:checked {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .content-card {
                padding: 1.5rem;
            }
            
            .status-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">
                <i class="fas fa-tools" style="color: var(--warning-color);"></i>
                Maintenance Control
            </h1>
            <p class="dashboard-subtitle">Manage system maintenance mode, scheduling, and emergency shutdown procedures</p>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : ($message_type === 'danger' ? 'exclamation-triangle' : 'info-circle')); ?> me-2"></i>
                <?php echo nl2br(htmlspecialchars($message)); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Current Status -->
        <div class="status-card <?php echo $current_maintenance_status === 'true' ? 'active' : 'inactive'; ?>">
            <div class="text-center">
                <div class="status-icon">
                    <i class="fas fa-<?php echo $current_maintenance_status === 'true' ? 'exclamation-triangle' : 'check-circle'; ?>"></i>
                </div>
                <h3 class="mb-3">
                    <?php echo $current_maintenance_status === 'true' ? '🔧 MAINTENANCE MODE ACTIVE' : '✅ SYSTEM OPERATIONAL'; ?>
                </h3>
                <p class="mb-3">
                    <?php 
                    if ($current_maintenance_status === 'true') {
                        echo 'The website is currently in maintenance mode. Users cannot access the platform.';
                        if (!empty($current_end_time)) {
                            echo '<br><strong>Expected end time:</strong> ' . htmlspecialchars($current_end_time);
                        }
                    } else {
                        echo 'The website is running normally. All users can access the platform.';
                    }
                    ?>
                </p>
                <?php if ($current_maintenance_status === 'true'): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Current Message:</strong> <?php echo htmlspecialchars($current_maintenance_message); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Emergency Shutdown Section -->
        <div class="emergency-section">
            <h4 class="emergency-title">
                <i class="fas fa-skull-crossbones"></i>
                Emergency Shutdown
            </h4>
            <p class="mb-3" style="color: var(--danger-color); font-weight: 500;">
                ⚠️ Use this ONLY in critical emergencies. This will immediately block all access to the platform.
            </p>
            <form method="POST" action="" onsubmit="return confirm('🚨 EMERGENCY SHUTDOWN CONFIRMATION\n\nThis will immediately:\n• Block ALL user access\n• Display emergency message\n• Stop all platform functions\n\nThis should only be used in critical situations like:\n• Security breach\n• Data corruption\n• Critical system failure\n\nAre you absolutely sure?');">
                <input type="hidden" name="action" value="emergency_shutdown">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="shutdown_reason" class="form-label">Emergency Reason (will be displayed to users)</label>
                            <input type="text" class="form-control" id="shutdown_reason" name="shutdown_reason" 
                                   placeholder="e.g., Critical security issue, Data corruption investigation" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="fas fa-power-off me-2"></i>
                                    EMERGENCY SHUTDOWN
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Maintenance Control -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-cogs"></i>
                Maintenance Control
            </h5>
            <form method="POST" action="" id="maintenanceForm">
                <input type="hidden" name="action" value="toggle_maintenance">
                
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="enable_maintenance" name="enable_maintenance" 
                                   value="true" <?php echo $current_maintenance_status === 'true' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="enable_maintenance">
                                <strong>Enable Maintenance Mode</strong>
                                <br><small class="text-muted">This will prevent users from accessing the platform</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="maintenance_message" class="form-label">Maintenance Message</label>
                            <textarea class="form-textarea w-100" id="maintenance_message" name="maintenance_message" 
                                      placeholder="Enter the message that will be displayed to users during maintenance"><?php echo htmlspecialchars($current_maintenance_message); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="end_time" class="form-label">Expected End Time (Optional)</label>
                            <input type="datetime-local" class="form-control" id="end_time" name="end_time" 
                                   value="<?php echo htmlspecialchars($current_end_time); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="force_mode" class="form-label">Override Safety Warnings</label>
                            <select class="form-select" id="force_mode" name="force_mode">
                                <option value="false">Show Safety Warnings (Recommended)</option>
                                <option value="true">Force Mode (Override Warnings)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-<?php echo $current_maintenance_status === 'true' ? 'success' : 'warning'; ?> me-2">
                            <i class="fas fa-<?php echo $current_maintenance_status === 'true' ? 'check' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo $current_maintenance_status === 'true' ? 'Disable Maintenance Mode' : 'Enable Maintenance Mode'; ?>
                        </button>
                        <button type="button" class="btn btn-outline-primary" onclick="previewMaintenance()">
                            <i class="fas fa-eye me-2"></i>
                            Preview Message
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- System Status -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-heartbeat"></i>
                System Status
            </h5>
            <div class="status-grid">
                <div class="status-item <?php echo $system_status['database_status']; ?>">
                    <div class="status-label">Database</div>
                    <div class="status-value"><?php echo htmlspecialchars($system_status['database']); ?></div>
                </div>
                <div class="status-item <?php echo $system_status['backup_status']; ?>">
                    <div class="status-label">Backup Directory</div>
                    <div class="status-value"><?php echo htmlspecialchars($system_status['backup_dir']); ?></div>
                </div>
                <div class="status-item">
                    <div class="status-label">Active Users</div>
                    <div class="status-value"><?php echo number_format($system_status['active_users']); ?></div>
                </div>
                <div class="status-item">
                    <div class="status-label">Active Games</div>
                    <div class="status-value"><?php echo number_format($system_status['active_games']); ?></div>
                </div>
            </div>
        </div>

        <!-- Schedule Maintenance -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-calendar-alt"></i>
                Schedule Maintenance
            </h5>
            
            <?php if ($scheduled_maintenance): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Scheduled Maintenance:</strong> <?php echo htmlspecialchars($scheduled_maintenance['scheduled_time']); ?>
                    <br><strong>Duration:</strong> <?php echo htmlspecialchars($scheduled_maintenance['duration']); ?>
                    <br><strong>Message:</strong> <?php echo htmlspecialchars($scheduled_maintenance['message']); ?>
                    <br><strong>Created by:</strong> <?php echo htmlspecialchars($scheduled_maintenance['created_by']); ?>
                    <br><strong>Created at:</strong> <?php echo htmlspecialchars($scheduled_maintenance['created_at']); ?>
                </div>
                <form method="POST" action="" class="mb-3">
                    <input type="hidden" name="action" value="cancel_scheduled_maintenance">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>
                        Cancel Scheduled Maintenance
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="schedule_maintenance">
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="schedule_time" class="form-label">Schedule Time</label>
                                <input type="datetime-local" class="form-control" id="schedule_time" name="schedule_time" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="duration" class="form-label">Duration</label>
                                <select class="form-select" id="duration" name="duration" required>
                                    <option value="30 minutes">30 minutes</option>
                                    <option value="1 hour">1 hour</option>
                                    <option value="2 hours">2 hours</option>
                                    <option value="4 hours">4 hours</option>
                                    <option value="8 hours">8 hours</option>
                                    <option value="24 hours">24 hours</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="schedule_message" class="form-label">Maintenance Message</label>
                                <input type="text" class="form-control" id="schedule_message" name="schedule_message" 
                                       placeholder="Brief description of maintenance" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-calendar-plus me-2"></i>
                                        Schedule
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="notify_users" name="notify_users" value="true">
                                <label class="form-check-label" for="notify_users">
                                    Notify users in advance (when implemented)
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Maintenance History -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-history"></i>
                Maintenance History
            </h5>
            
            <?php if (empty($maintenance_history)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-history fa-3x mb-3" style="opacity: 0.3;"></i>
                    <p>No maintenance history available</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maintenance_history as $entry): ?>
                                <tr>
                                    <td><?php echo date('M j, Y H:i:s', strtotime($entry['created_at'])); ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo strpos($entry['action'], 'enabled') !== false ? 'danger' : 
                                                 (strpos($entry['action'], 'disabled') !== false ? 'success' : 'warning'); 
                                        ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $entry['action'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($entry['description']); ?></td>
                                    <td><?php echo htmlspecialchars($entry['ip_address']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Important Information -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-exclamation-triangle"></i>
                Important Information
            </h5>
            <div class="row">
                <div class="col-md-6">
                    <h6 style="color: var(--danger-color); font-weight: 600; margin-bottom: 1rem;">⚠️ Warnings:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Active Users:</strong> Enabling maintenance will lock out <?php echo number_format($system_status['active_users']); ?> active users</li>
                        <li><strong>Active Games:</strong> <?php echo number_format($system_status['active_games']); ?> games may be interrupted</li>
                        <li><strong>Revenue Impact:</strong> No new deposits or gameplay during maintenance</li>
                        <li><strong>User Experience:</strong> Poor user experience if maintenance is frequent</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 style="color: var(--success-color); font-weight: 600; margin-bottom: 1rem;">✅ Best Practices:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Backup First:</strong> Always create a backup before maintenance</li>
                        <li><strong>Notify Users:</strong> Give advance notice when possible</li>
                        <li><strong>Off-Peak Hours:</strong> Schedule during low traffic periods</li>
                        <li><strong>Test Changes:</strong> Test on staging before production</li>
                        <li><strong>Monitor Progress:</strong> Keep track of maintenance duration</li>
                    </ul>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="alert alert-danger">
                        <i class="fas fa-skull-crossbones me-2"></i>
                        <strong>🚨 Emergency Use Only:</strong> The Emergency Shutdown should only be used in critical situations like security breaches, data corruption, or system failures. Normal maintenance should use the standard Maintenance Mode toggle.
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Enhanced form submission with multiple confirmations
        document.getElementById('maintenanceForm').addEventListener('submit', function(e) {
            const enableMaintenance = document.getElementById('enable_maintenance').checked;
            const forceMode = document.getElementById('force_mode').value;
            
            if (enableMaintenance) {
                if (forceMode === 'false') {
                    // Standard warning with confirmation
                    const message = '⚠️ MAINTENANCE MODE WARNING\n\n' +
                                  'You are about to enable maintenance mode which will:\n\n' +
                                  '• Lock out ALL users from the platform\n' +
                                  '• Stop all new game sessions\n' +
                                  '• Display maintenance message to visitors\n' +
                                  '• Potentially affect <?php echo number_format($system_status["active_users"]); ?> active users\n' +
                                  '• Interrupt <?php echo number_format($system_status["active_games"]); ?> active games\n\n' +
                                  'RECOMMENDATIONS:\n' +
                                  '• Create a backup first\n' +
                                  '• Notify users in advance\n' +
                                  '• Schedule during low traffic hours\n\n' +
                                  'Are you sure you want to continue?';
                    
                    if (!confirm(message)) {
                        e.preventDefault();
                        return false;
                    }
                }
            }
        });

        // Preview maintenance message
        function previewMaintenance() {
            const message = document.getElementById('maintenance_message').value;
            const endTime = document.getElementById('end_time').value;
            
            let preview = 'MAINTENANCE MODE PREVIEW\n\n';
            preview += '========================\n\n';
            preview += 'Message to Users:\n';
            preview += message || 'No message set\n\n';
            
            if (endTime) {
                preview += 'Expected End Time:\n';
                preview += new Date(endTime).toLocaleString() + '\n\n';
            }
            
            preview += 'This is how users will see the maintenance message.';
            
            alert(preview);
        }

        // Auto-hide alerts after 8 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 8000);

        // Real-time status updates (optional)
        setInterval(function() {
            // You could implement AJAX status updates here
        }, 30000); // Check every 30 seconds
    </script>
</body>
</html>
