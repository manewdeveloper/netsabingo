<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Helper functions
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Create system_backups table if it doesn't exist
function createBackupTable() {
    $conn = getConnection();
    try {
        $sql = "
            CREATE TABLE IF NOT EXISTS system_backups (
                id INT AUTO_INCREMENT PRIMARY KEY,
                filename VARCHAR(255) NOT NULL,
                filepath VARCHAR(500) NOT NULL,
                backup_type VARCHAR(50) NOT NULL,
                description TEXT,
                status ENUM('pending', 'in_progress', 'completed', 'failed') DEFAULT 'pending',
                file_size BIGINT DEFAULT 0,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                completed_at TIMESTAMP NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            )
        ";
        $conn->query($sql);
    } catch (Exception $e) {
        error_log("Create backup table error: " . $e->getMessage());
    }
}

// Initialize table
createBackupTable();

// Get backup settings and history
function getBackupHistory() {
    $conn = getConnection();
    $backups = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT sb.*, u.username as created_by_name 
            FROM system_backups sb 
            LEFT JOIN users u ON sb.created_by = u.id 
            ORDER BY sb.created_at DESC 
            LIMIT 20
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $backups = $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Get backup history error: " . $e->getMessage());
    }
    
    return $backups;
}

function getBackupStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total backups
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM system_backups");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_backups'] = $result->fetch_assoc()['total'];
        
        // Last backup
        $stmt = $conn->prepare("SELECT created_at FROM system_backups WHERE status = 'completed' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['last_backup'] = $result->num_rows > 0 ? $result->fetch_assoc()['created_at'] : 'Never';
        
        // Backup size
        $stmt = $conn->prepare("SELECT SUM(file_size) as total_size FROM system_backups WHERE status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_size'] = $result->fetch_assoc()['total_size'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Get backup stats error: " . $e->getMessage());
    }
    
    return $stats;
}

// Create actual database backup
function createDatabaseBackup($backupType, $filepath) {
    $conn = getConnection();
    
    try {
        // Get database configuration
        $dbConfig = require __DIR__ . '/../../config/database.php';
        $database = $dbConfig['database'];
        
        // Build mysqldump command
        $tables = '';
        switch ($backupType) {
            case 'users':
                $tables = 'users';
                break;
            case 'games':
                $tables = 'games rounds';
                break;
            case 'transactions':
                $tables = 'transactions';
                break;
            case 'full':
            default:
                $tables = $database;
                break;
        }
        
        // Create backup using mysqldump
        $command = sprintf(
            'mysqldump --user=%s --password=%s --host=%s %s > %s',
            escapeshellarg($dbConfig['username']),
            escapeshellarg($dbConfig['password']),
            escapeshellarg($dbConfig['host']),
            escapeshellarg($tables),
            escapeshellarg($filepath)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($filepath) && filesize($filepath) > 0) {
            // Add backup header
            $existingContent = file_get_contents($filepath);
            $header = "-- NetSA Bingo Database Backup\n";
            $header .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
            $header .= "-- Type: $backupType\n";
            $header .= "-- Database: $database\n";
            $header .= "-- Tables: $tables\n\n";
            
            file_put_contents($filepath, $header . $existingContent);
            
            return ['success' => true];
        } else {
            // Fallback to manual backup if mysqldump fails
            return createManualBackup($conn, $backupType, $filepath);
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Manual backup creation (fallback)
function createManualBackup($conn, $backupType, $filepath) {
    try {
        $backupContent = "-- NetSA Bingo Database Backup\n";
        $backupContent .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $backupContent .= "-- Type: $backupType\n\n";
        
        // Define tables based on backup type
        $tables = [];
        switch ($backupType) {
            case 'users':
                $tables = ['users'];
                break;
            case 'games':
                $tables = ['games', 'rounds'];
                break;
            case 'transactions':
                $tables = ['transactions'];
                break;
            case 'full':
            default:
                $tables = ['users', 'games', 'rounds', 'transactions', 'activity_log', 'login_attempts', 'security_logs'];
                break;
        }
        
        foreach ($tables as $table) {
            $backupContent .= "-- Table structure for `$table`\n";
            $backupContent .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Get table structure
            $result = $conn->query("SHOW CREATE TABLE `$table`");
            if ($result && $row = $result->fetch_assoc()) {
                $backupContent .= $row['Create Table'] . ";\n\n";
            }
            
            // Get table data
            $result = $conn->query("SELECT * FROM `$table`");
            if ($result && $result->num_rows > 0) {
                $backupContent .= "-- Data for table `$table`\n";
                while ($row = $result->fetch_assoc()) {
                    $values = [];
                    foreach ($row as $value) {
                        $values[] = $value === null ? 'NULL' : "'" . $conn->real_escape_string($value) . "'";
                    }
                    $backupContent .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
                }
                $backupContent .= "\n";
            }
        }
        
        if (file_put_contents($filepath, $backupContent)) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Failed to write backup file'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Handle backup creation
if ($_POST && isset($_POST['create_backup'])) {
    $backupType = sanitizeInput($_POST['backup_type']);
    $description = sanitizeInput($_POST['backup_description'] ?? '');
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '_' . $backupType . '.sql';
    $filepath = __DIR__ . '/backups/' . $filename;
    
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("
            INSERT INTO system_backups (filename, filepath, backup_type, description, status, created_by) 
            VALUES (?, ?, ?, ?, 'pending', ?)
        ");
        $stmt->bind_param("ssssi", $filename, $filepath, $backupType, $description, $_SESSION['superadmin_user_id']);
        $stmt->execute();
        
        $backupId = $conn->insert_id;
        
        // Create backup directory if it doesn't exist
        $backupDir = __DIR__ . '/backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Update status to in_progress
        $stmt = $conn->prepare("UPDATE system_backups SET status = 'in_progress' WHERE id = ?");
        $stmt->bind_param("i", $backupId);
        $stmt->execute();
        
        // Generate actual database backup
        $backupResult = createDatabaseBackup($backupType, $filepath);
        
        if ($backupResult['success']) {
            $fileSize = filesize($filepath);
            $stmt = $conn->prepare("
                UPDATE system_backups 
                SET status = 'completed', file_size = ?, completed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $fileSize, $backupId);
            $stmt->execute();
            
            $success = "Backup created successfully: $filename (" . formatBytes($fileSize) . ")";
        } else {
            $stmt = $conn->prepare("UPDATE system_backups SET status = 'failed' WHERE id = ?");
            $stmt->bind_param("i", $backupId);
            $stmt->execute();
            
            $error = "Failed to create backup: " . $backupResult['error'];
        }
        
    } catch (Exception $e) {
        $error = "Failed to create backup: " . $e->getMessage();
    }
}

// Handle backup deletion
if ($_POST && isset($_POST['delete_backup'])) {
    $backupId = (int)$_POST['backup_id'];
    
    try {
        $conn = getConnection();
        
        // Get backup info
        $stmt = $conn->prepare("SELECT filepath FROM system_backups WHERE id = ?");
        $stmt->bind_param("i", $backupId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $backup = $result->fetch_assoc();
            
            // Delete file if exists
            if (file_exists($backup['filepath'])) {
                unlink($backup['filepath']);
            }
            
            // Delete database record
            $stmt = $conn->prepare("DELETE FROM system_backups WHERE id = ?");
            $stmt->bind_param("i", $backupId);
            $stmt->execute();
            
            $success = "Backup deleted successfully.";
        } else {
            $error = "Backup not found.";
        }
    } catch (Exception $e) {
        $error = "Failed to delete backup: " . $e->getMessage();
    }
}

// Handle backup download
if ($_GET && isset($_GET['download'])) {
    $backupId = (int)$_GET['download'];
    
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT filename, filepath FROM system_backups WHERE id = ? AND status = 'completed'");
        $stmt->bind_param("i", $backupId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $backup = $result->fetch_assoc();
            
            if (file_exists($backup['filepath'])) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $backup['filename'] . '"');
                header('Content-Length: ' . filesize($backup['filepath']));
                readfile($backup['filepath']);
                exit;
            } else {
                $error = "Backup file not found.";
            }
        } else {
            $error = "Backup not found or not completed.";
        }
    } catch (Exception $e) {
        $error = "Failed to download backup: " . $e->getMessage();
    }
}

$backupHistory = getBackupHistory();
$backupStats = getBackupStats();
?>

<style>
/* Backup Page Styles */
.backup-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.backup-stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    text-align: center;
}

.backup-stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.backup-stat-label {
    color: #6b7280;
    font-size: 0.9rem;
}

.backup-form {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 2rem;
}

.backup-history {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.backup-table {
    width: 100%;
    border-collapse: collapse;
}

.backup-table th {
    background: #f9fafb;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.backup-table td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
}

.backup-table tr:hover {
    background: #f9fafb;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-badge.completed {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.failed {
    background: #fee2e2;
    color: #991b1b;
}

.status-badge.in_progress {
    background: #fed7aa;
    color: #92400e;
}

.status-badge.pending {
    background: #e0e7ff;
    color: #3730a3;
}

.backup-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.85rem;
}

@media (max-width: 768px) {
    .backup-stats {
        grid-template-columns: 1fr;
    }
    
    .backup-form {
        padding: 1rem;
    }
    
    .backup-table {
        font-size: 0.85rem;
    }
    
    .backup-table th,
    .backup-table td {
        padding: 0.5rem;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header with Breadcrumb -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="dashboard.php" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="#" class="text-decoration-none">
                            <i class="fas fa-cogs me-1"></i>System
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-database me-1"></i>Backup & Restore
                    </li>
                </ol>
            </nav>
            <h1 class="h3 mb-1">
                <i class="fas fa-database me-2 text-primary"></i>Backup & Restore
            </h1>
            <p class="text-muted mb-0">Manage database backups and system restoration</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshBackupList()">
                <i class="fas fa-sync-alt me-1"></i>Refresh
            </button>
            <button class="btn btn-outline-info" onclick="showBackupHelp()">
                <i class="fas fa-question-circle me-1"></i>Help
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

    <!-- Quick System Overview -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 bg-light">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                    <i class="fas fa-info-circle text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">System Status</h6>
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>Operational
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                    <i class="fas fa-database text-info"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Database</h6>
                                    <small class="text-muted">Connected</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                    <i class="fas fa-clock text-warning"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Last Backup</h6>
                                    <small class="text-muted"><?php echo $backupStats['last_backup'] === 'Never' ? 'Never' : 'Today ' . date('H:i', strtotime($backupStats['last_backup'])); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3">
                                    <i class="fas fa-hdd text-success"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Storage</h6>
                                    <small class="text-muted"><?php echo formatBytes($backupStats['total_size']); ?> used</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Backup Statistics -->
    <div class="backup-stats">
        <div class="backup-stat-card">
            <div class="backup-stat-value"><?php echo number_format($backupStats['total_backups']); ?></div>
            <div class="backup-stat-label">Total Backups</div>
        </div>
        <div class="backup-stat-card">
            <div class="backup-stat-value"><?php echo $backupStats['last_backup'] === 'Never' ? 'Never' : date('M j, H:i', strtotime($backupStats['last_backup'])); ?></div>
            <div class="backup-stat-label">Last Backup</div>
        </div>
        <div class="backup-stat-card">
            <div class="backup-stat-value"><?php echo formatBytes($backupStats['total_size']); ?></div>
            <div class="backup-stat-label">Total Size</div>
        </div>
        <div class="backup-stat-card">
            <div class="backup-stat-value"><?php echo date('H:i:s'); ?></div>
            <div class="backup-stat-label">Current Time</div>
        </div>
    </div>

    <!-- Create Backup Form -->
    <div class="backup-form">
        <h5 class="mb-3">
            <i class="fas fa-download me-2"></i>Create New Backup
        </h5>
        <form method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <label for="backup_type" class="form-label">Backup Type</label>
                    <select class="form-select" id="backup_type" name="backup_type" required>
                        <option value="full">Full Database Backup</option>
                        <option value="users">Users Only</option>
                        <option value="games">Games & Rounds</option>
                        <option value="transactions">Transactions</option>
                        <option value="partial">Custom Selection</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="backup_description" class="form-label">Description (Optional)</label>
                    <input type="text" class="form-control" id="backup_description" name="backup_description" placeholder="Backup description">
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <button type="submit" name="create_backup" class="btn btn-primary">
                        <i class="fas fa-download me-1"></i>Create Backup
                    </button>
                    <button type="button" class="btn btn-outline-secondary ms-2" onclick="scheduleBackup()">
                        <i class="fas fa-clock me-1"></i>Schedule Backup
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Backup History -->
    <div class="backup-history">
        <div class="p-3 border-bottom bg-light">
            <h5 class="mb-0">
                <i class="fas fa-history me-2"></i>Backup History
            </h5>
        </div>
        
        <?php if (empty($backupHistory)): ?>
            <div class="text-center py-5">
                <i class="fas fa-archive fa-3x text-muted mb-3"></i>
                <p class="text-muted">No backups found. Create your first backup above.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="backup-table">
                    <thead>
                        <tr>
                            <th>Filename</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Size</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Completed At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backupHistory as $backup): ?>
                            <tr>
                                <td>
                                    <i class="fas fa-file-archive me-2"></i>
                                    <?php echo sanitizeInput($backup['filename']); ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo ucfirst($backup['backup_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $backup['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $backup['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo $backup['file_size'] ? formatBytes($backup['file_size']) : '-'; ?></td>
                                <td><?php echo sanitizeInput($backup['created_by_name'] ?? 'System'); ?></td>
                                <td><?php echo date('M j, H:i', strtotime($backup['created_at'])); ?></td>
                                <td><?php echo $backup['completed_at'] ? date('M j, H:i', strtotime($backup['completed_at'])) : '-'; ?></td>
                                <td>
                                    <div class="backup-actions">
                                        <?php if ($backup['status'] === 'completed'): ?>
                                            <button class="btn btn-sm btn-outline-primary" onclick="downloadBackup(<?php echo $backup['id']; ?>)">
                                                <i class="fas fa-download"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-success" onclick="restoreBackup(<?php echo $backup['id']; ?>)">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteBackup(<?php echo $backup['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
function refreshBackupList() {
    location.reload();
}

function showBackupHelp() {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-question-circle me-2"></i>Backup & Restore Help
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="accordion" id="helpAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#help1">
                                    <i class="fas fa-download me-2"></i>Creating Backups
                                </button>
                            </h2>
                            <div id="help1" class="accordion-collapse collapse show" data-bs-parent="#helpAccordion">
                                <div class="accordion-body">
                                    <p>Backups are essential for data protection. Follow these steps:</p>
                                    <ol>
                                        <li>Select the backup type (Full, Users, Games, or Transactions)</li>
                                        <li>Add an optional description for easy identification</li>
                                        <li>Click "Create Backup" to start the process</li>
                                        <li>Wait for the backup to complete (status will update automatically)</li>
                                    </ol>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Full backups include all database tables and are recommended for complete system restoration.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help2">
                                    <i class="fas fa-upload me-2"></i>Restoring Backups
                                </button>
                            </h2>
                            <div id="help2" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                <div class="accordion-body">
                                    <p><strong>Important:</strong> Restoration will overwrite current data and cannot be undone.</p>
                                    <ol>
                                        <li>Download the desired backup file first</li>
                                        <li>Use phpMyAdmin or MySQL command line to restore</li>
                                        <li>For command line: <code>mysql -u username -p database_name < backup_file.sql</code></li>
                                        <li>Verify data integrity after restoration</li>
                                    </ol>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Always create a backup before attempting restoration to prevent data loss.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help3">
                                    <i class="fas fa-clock me-2"></i>Scheduled Backups
                                </button>
                            </h2>
                            <div id="help3" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                <div class="accordion-body">
                                    <p>Automated backups ensure regular data protection:</p>
                                    <ul>
                                        <li><strong>Daily:</strong> Recommended for active systems</li>
                                        <li><strong>Weekly:</strong> Good for moderate activity</li>
                                        <li><strong>Monthly:</strong> Minimum recommended frequency</li>
                                    </ul>
                                    <p>Best practices:</p>
                                    <ul>
                                        <li>Schedule backups during low-traffic hours (2:00 AM - 4:00 AM)</li>
                                        <li>Monitor disk space regularly</li>
                                        <li>Test backup restoration periodically</li>
                                        <li>Keep backup files in multiple locations</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help4">
                                    <i class="fas fa-shield-alt me-2"></i>Security & Storage
                                </button>
                            </h2>
                            <div id="help4" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                <div class="accordion-body">
                                    <p>Keep your backups secure and accessible:</p>
                                    <ul>
                                        <li>Store backups in secure, off-site locations</li>
                                        <li>Use encryption for sensitive data</li>
                                        <li>Implement proper file permissions</li>
                                        <li>Regular cleanup of old backups (keep 30-90 days)</li>
                                        <li>Monitor backup file sizes for unusual growth</li>
                                    </ul>
                                    <div class="alert alert-info">
                                        <i class="fas fa-lightbulb me-2"></i>
                                        Consider cloud storage for additional backup redundancy.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Clean up modal when hidden
    modal.addEventListener('hidden.bs.modal', () => {
        document.body.removeChild(modal);
    });
}

function downloadBackup(backupId) {
    window.location.href = '?download=' + backupId;
}

function restoreBackup(backupId) {
    if (confirm('Are you sure you want to restore this backup? This will overwrite current data and cannot be undone.')) {
        // Show loading state
        const button = event.target.closest('button');
        const originalHtml = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Simulate restore process (in real implementation, this would handle SQL import)
        setTimeout(() => {
            alert('Restore functionality requires manual implementation. Please download the backup file and restore it manually using phpMyAdmin or MySQL command line.');
            button.innerHTML = originalHtml;
            button.disabled = false;
        }, 2000);
    }
}

function deleteBackup(backupId) {
    if (confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
        // Create and submit form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_backup';
        input.value = '1';
        
        const backupIdInput = document.createElement('input');
        backupIdInput.type = 'hidden';
        backupIdInput.name = 'backup_id';
        backupIdInput.value = backupId;
        
        form.appendChild(input);
        form.appendChild(backupIdInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function scheduleBackup() {
    // Show schedule modal
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-clock me-2"></i>Schedule Backup
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Backup Frequency</label>
                        <select class="form-select" id="scheduleFrequency">
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Backup Time</label>
                        <input type="time" class="form-control" id="scheduleTime" value="02:00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Backup Type</label>
                        <select class="form-select" id="scheduleType">
                            <option value="full">Full Database Backup</option>
                            <option value="users">Users Only</option>
                            <option value="games">Games & Rounds</option>
                            <option value="transactions">Transactions</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Scheduled backups will be created automatically. Make sure the server has sufficient disk space.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveSchedule()">Save Schedule</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Clean up modal when hidden
    modal.addEventListener('hidden.bs.modal', () => {
        document.body.removeChild(modal);
    });
}

function saveSchedule() {
    // In a real implementation, this would save to database or cron job
    alert('Backup scheduling will be implemented in the next version. This would typically involve setting up cron jobs or a scheduled task system.');
    bootstrap.Modal.getInstance(document.querySelector('.modal')).hide();
}

// Auto-refresh every 30 seconds
setTimeout(() => {
    location.reload();
}, 30000);

// Add real-time status updates for in-progress backups
function updateBackupStatus() {
    const inProgressElements = document.querySelectorAll('.status-badge.in_progress');
    if (inProgressElements.length > 0) {
        // Refresh page if there are in-progress backups
        setTimeout(() => {
            location.reload();
        }, 5000);
    }
}

// Initialize status updates
updateBackupStatus();
</script>
