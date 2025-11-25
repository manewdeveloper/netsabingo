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
$backup_list = [];
$backup_directory = '../backups/';

// Create backup directory if it doesn't exist
if (!file_exists($backup_directory)) {
    mkdir($backup_directory, 0755, true);
}

// Handle backup actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_backup':
            $backup_type = $_POST['backup_type'] ?? 'full';
            $backup_format = $_POST['backup_format'] ?? 'sql';
            $description = $_POST['description'] ?? '';
            
            try {
                if ($backup_format === 'zip') {
                    $backup_filename = createFullZipBackup($backup_type, $description);
                } else {
                    $backup_filename = createDatabaseBackup($backup_type, $description);
                }
                $message = "Backup created successfully: $backup_filename";
                $message_type = 'success';
                
                // Log backup creation
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                logAdminActivity($currentUser['id'], 'backup_created', "Created $backup_type backup ($backup_format): $backup_filename", $ipAddress);
                
            } catch (Exception $e) {
                $message = "Error creating backup: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'delete_backup':
            $backup_file = $_POST['backup_file'] ?? '';
            
            if (file_exists($backup_directory . $backup_file)) {
                if (unlink($backup_directory . $backup_file)) {
                    // Update database record
                    $conn = getConnection();
                    $stmt = $conn->prepare("UPDATE system_backups SET status = 'deleted' WHERE filename = ?");
                    $stmt->bind_param("s", $backup_file);
                    $stmt->execute();
                    
                    $message = "Backup deleted successfully";
                    $message_type = 'success';
                    
                    // Log backup deletion
                    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    logAdminActivity($currentUser['id'], 'backup_deleted', "Deleted backup: $backup_file", $ipAddress);
                } else {
                    $message = "Error deleting backup file";
                    $message_type = 'error';
                }
            } else {
                $message = "Backup file not found";
                $message_type = 'error';
            }
            break;
            
        case 'download_backup':
            $backup_file = $_POST['backup_file'] ?? '';
            $file_path = $backup_directory . $backup_file;
            
            if (file_exists($file_path)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $backup_file . '"');
                header('Content-Length: ' . filesize($file_path));
                readfile($file_path);
                exit();
            } else {
                $message = "Backup file not found";
                $message_type = 'error';
            }
            break;
            
        case 'schedule_backup':
            $schedule_type = $_POST['schedule_type'] ?? '';
            $backup_format = $_POST['backup_format'] ?? 'sql';
            $backup_time = $_POST['backup_time'] ?? '00:00';
            $backup_email = $_POST['backup_email'] ?? '';
            
            try {
                setupScheduledBackup($schedule_type, $backup_format, $backup_time, $backup_email);
                $message = "Scheduled backup configured successfully";
                $message_type = 'success';
                
                // Log schedule setup
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                logAdminActivity($currentUser['id'], 'backup_scheduled', "Setup $schedule_type scheduled backup", $ipAddress);
                
            } catch (Exception $e) {
                $message = "Error setting up scheduled backup: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'backup_to_external':
            $backup_file = $_POST['backup_file'] ?? '';
            $external_type = $_POST['external_type'] ?? '';
            
            try {
                $result = backupToExternal($backup_file, $external_type);
                $message = "Backup successfully copied to $external_type: $result";
                $message_type = 'success';
                
                // Log external backup
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                logAdminActivity($currentUser['id'], 'backup_external', "Copied $backup_file to $external_type", $ipAddress);
                
            } catch (Exception $e) {
                $message = "Error copying to external storage: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'restore_backup':
            $backup_file = $_POST['backup_file'] ?? '';
            $file_path = $backup_directory . $backup_file;
            
            if (file_exists($file_path)) {
                try {
                    if (pathinfo($backup_file, PATHINFO_EXTENSION) === 'zip') {
                        restoreFromZipBackup($file_path);
                    } else {
                        restoreDatabase($file_path);
                    }
                    $message = "Database restored successfully from: $backup_file";
                    $message_type = 'success';
                    
                    // Log restore action
                    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    logAdminActivity($currentUser['id'], 'database_restored', "Restored database from: $backup_file", $ipAddress);
                    
                } catch (Exception $e) {
                    $message = "Error restoring database: " . $e->getMessage();
                    $message_type = 'error';
                }
            } else {
                $message = "Backup file not found";
                $message_type = 'error';
            }
            break;
    }
}

// Function to create full ZIP backup
function createFullZipBackup($backup_type = 'full', $description = '') {
    global $backup_directory;
    
    $timestamp = date('Y-m-d_H-i-s');
    $backup_filename = "backup_{$backup_type}_{$timestamp}.zip";
    $backup_path = $backup_directory . $backup_filename;
    
    // Create temporary directory
    $temp_dir = $backup_directory . 'temp_' . $timestamp;
    mkdir($temp_dir, 0755, true);
    
    try {
        // Create database backup
        $sql_file = createDatabaseBackup($backup_type, $description, $temp_dir);
        
        // Create ZIP archive
        $zip = new ZipArchive();
        if ($zip->open($backup_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            // Add SQL backup
            $zip->addFile($sql_file, 'database_backup.sql');
            
            // Add configuration files
            $config_files = [
                '../config/database.php' => 'config/database.php',
                '../config/agent_setup.sql' => 'config/agent_setup.sql',
                '../.htaccess' => '.htaccess',
                '../composer.json' => 'composer.json'
            ];
            
            foreach ($config_files as $source => $dest) {
                if (file_exists($source)) {
                    $zip->addFile($source, $dest);
                }
            }
            
            // Add backup info
            $info_content = "Backup Information\n";
            $info_content .= "==================\n";
            $info_content .= "Created: " . date('Y-m-d H:i:s') . "\n";
            $info_content .= "Type: $backup_type\n";
            $info_content .= "Description: $description\n";
            $info_content .= "Created by: " . $GLOBALS['currentUser']['username'] . "\n";
            $info_content .= "PHP Version: " . PHP_VERSION . "\n";
            $info_content .= "Server: " . $_SERVER['SERVER_NAME'] . "\n";
            $zip->addFromString('backup_info.txt', $info_content);
            
            $zip->close();
        }
        
        // Record backup in database
        $file_size = filesize($backup_path);
        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO system_backups (filename, filepath, file_size, backup_type, status, created_by, created_at) VALUES (?, ?, ?, ?, 'completed', ?, NOW())");
        $stmt->bind_param("ssisi", $backup_filename, $backup_path, $file_size, $backup_type, $GLOBALS['currentUser']['id']);
        $stmt->execute();
        
        return $backup_filename;
        
    } finally {
        // Clean up temporary directory
        if (file_exists($temp_dir)) {
            $files = glob($temp_dir . '/*');
            foreach ($files as $file) {
                unlink($file);
            }
            rmdir($temp_dir);
        }
    }
}

// Function to setup scheduled backup
function setupScheduledBackup($schedule_type, $backup_format, $backup_time, $backup_email) {
    $cron_file = '../backup_cron.php';
    
    $cron_content = '<?php\n';
    $cron_content .= '// Scheduled backup - Generated ' . date('Y-m-d H:i:s') . '\n';
    $cron_content .= 'require_once __DIR__ . "/config/database.php";\n\n';
    $cron_content .= '$backup_type = "full";\n';
    $cron_content .= '$backup_format = "' . $backup_format . '";\n';
    $cron_content .= '$backup_email = "' . $backup_email . '";\n\n';
    $cron_content .= 'try {\n';
    $cron_content .= '    if ($backup_format === "zip") {\n';
    $cron_content .= '        $backup_filename = createFullZipBackup($backup_type, "Scheduled backup");\n';
    $cron_content .= '    } else {\n';
    $cron_content .= '        $backup_filename = createDatabaseBackup($backup_type, "Scheduled backup");\n';
    $cron_content .= '    }\n';
    $cron_content .= '    \n';
    $cron_content .= '    // Send email notification\n';
    $cron_content .= '    if (!empty($backup_email)) {\n';
    $cron_content .= '        $to = $backup_email;\n';
    $cron_content .= '        $subject = "Scheduled Backup Completed - NetSa Bingo";\n';
    $cron_content .= '        $message = "A scheduled backup has been completed successfully.\n\nBackup file: $backup_filename\nCreated: " . date("Y-m-d H:i:s");\n';
    $cron_content .= '        $headers = "From: noreply@netsabingo.com";\n';
    $cron_content .= '        mail($to, $subject, $message, $headers);\n';
    $cron_content .= '    }\n';
    $cron_content .= '} catch (Exception $e) {\n';
    $cron_content .= '    error_log("Scheduled backup failed: " . $e->getMessage());\n';
    $cron_content .= '}\n';
    $cron_content .= '?>';
    
    file_put_contents($cron_file, $cron_content);
    
    // Create cron command based on schedule type
    $cron_command = '';
    $php_path = exec('which php');
    if (empty($php_path)) {
        $php_path = '/usr/bin/php'; // Default path
    }
    
    $script_path = realpath($cron_file);
    
    switch ($schedule_type) {
        case 'daily':
            $cron_command = "$backup_time * * * $php_path $script_path";
            break;
        case 'weekly':
            $cron_command = "$backup_time * * 0 $php_path $script_path";
            break;
        case 'monthly':
            $cron_command = "$backup_time 1 * * $php_path $script_path";
            break;
    }
    
    // Save cron command for user to add manually
    $cron_info_file = '../cron_setup.txt';
    $cron_info = "To setup scheduled backup, add the following line to your crontab:\n\n";
    $cron_info .= "$cron_command\n\n";
    $cron_info .= "To edit crontab: crontab -e\n";
    $cron_info .= "To view current crontab: crontab -l\n\n";
    $cron_info .= "Generated: " . date('Y-m-d H:i:s') . "\n";
    file_put_contents($cron_info_file, $cron_info);
    
    return $cron_command;
}

// Function to backup to external storage
function backupToExternal($backup_file, $external_type) {
    $source_file = $GLOBALS['backup_directory'] . $backup_file;
    
    if (!file_exists($source_file)) {
        throw new Exception('Source backup file not found');
    }
    
    switch ($external_type) {
        case 'local_copy':
            $copy_dir = '../backups/external/';
            if (!file_exists($copy_dir)) {
                mkdir($copy_dir, 0755, true);
            }
            $destination = $copy_dir . $backup_file;
            if (copy($source_file, $destination)) {
                return $destination;
            }
            break;
            
        case 'dropbox':
            // Note: This would require Dropbox API integration
            // For now, create a placeholder for manual upload
            $upload_info = '../upload_instructions_dropbox.txt';
            $instructions = "Dropbox Upload Instructions\n";
            $instructions .= "==========================\n";
            $instructions .= "File to upload: $source_file\n";
            $instructions .= "1. Go to dropbox.com\n";
            $instructions .= "2. Login to your account\n";
            $instructions .= "3. Upload the file to your desired folder\n";
            $instructions .= "Generated: " . date('Y-m-d H:i:s') . "\n";
            file_put_contents($upload_info, $instructions);
            return $upload_info;
            break;
            
        case 'google_drive':
            // Note: This would require Google Drive API integration
            // For now, create a placeholder for manual upload
            $upload_info = '../upload_instructions_gdrive.txt';
            $instructions = "Google Drive Upload Instructions\n";
            $instructions .= "================================\n";
            $instructions .= "File to upload: $source_file\n";
            $instructions .= "1. Go to drive.google.com\n";
            $instructions .= "2. Login to your Google account\n";
            $instructions .= "3. Click 'New' > 'File upload'\n";
            $instructions .= "4. Select the backup file\n";
            $instructions .= "Generated: " . date('Y-m-d H:i:s') . "\n";
            file_put_contents($upload_info, $instructions);
            return $upload_info;
            break;
            
        default:
            throw new Exception('Unsupported external storage type');
    }
    
    throw new Exception('Failed to copy backup to external storage');
}

// Function to restore from ZIP backup
function restoreFromZipBackup($zip_file) {
    $temp_dir = $GLOBALS['backup_directory'] . 'restore_temp_' . time();
    mkdir($temp_dir, 0755, true);
    
    try {
        $zip = new ZipArchive();
        if ($zip->open($zip_file) === TRUE) {
            $zip->extractTo($temp_dir);
            $zip->close();
            
            // Find and restore the SQL file
            $sql_file = $temp_dir . '/database_backup.sql';
            if (file_exists($sql_file)) {
                restoreDatabase($sql_file);
            } else {
                throw new Exception('Database backup file not found in ZIP archive');
            }
        } else {
            throw new Exception('Failed to open ZIP archive');
        }
    } finally {
        // Clean up
        if (file_exists($temp_dir)) {
            $files = glob($temp_dir . '/*');
            foreach ($files as $file) {
                unlink($file);
            }
            rmdir($temp_dir);
        }
    }
}

// Function to create database backup (modified to accept custom directory)
function createDatabaseBackup($backup_type = 'full', $description = '', $custom_dir = null) {
    $backup_dir = $custom_dir ?? $GLOBALS['backup_directory'];
    
    $conn = getConnection();
    $timestamp = date('Y-m-d_H-i-s');
    $backup_filename = "backup_{$backup_type}_{$timestamp}.sql";
    $backup_path = $backup_dir . $backup_filename;
    
    // Get all tables
    $tables = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }
    
    // Start building SQL backup
    $sql = "-- phpMyAdmin SQL Dump\n";
    $sql .= "-- version 5.2.1\n";
    $sql .= "-- https://www.phpmyadmin.net/\n";
    $sql .= "--\n";
    $sql .= "-- Host: localhost\n";
    $sql .= "-- Generation Time: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "-- Server version: " . $conn->server_info . "\n";
    $sql .= "-- PHP Version: " . PHP_VERSION . "\n\n";
    
    $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $sql .= "START TRANSACTION;\n";
    $sql .= "SET time_zone = \"+00:00\";\n\n";
    
    $sql .= "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n";
    $sql .= "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n";
    $sql .= "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n";
    $sql .= "/*!40101 SET NAMES utf8mb4 */;\n\n";
    
    $sql .= "--\n";
    $sql .= "-- Database: `netsabingo`\n";
    $sql .= "--\n\n";
    
    // Filter tables based on backup type
    $tables_to_backup = $tables;
    if ($backup_type === 'users') {
        $tables_to_backup = array_filter($tables, function($table) {
            return strpos($table, 'user') !== false || $table === 'wallets' || $table === 'referrals';
        });
    } elseif ($backup_type === 'games') {
        $tables_to_backup = array_filter($tables, function($table) {
            return strpos($table, 'game') !== false || strpos($table, 'card') !== false || $table === 'leaderboard';
        });
    } elseif ($backup_type === 'transactions') {
        $tables_to_backup = array_filter($tables, function($table) {
            return strpos($table, 'transaction') !== false || strpos($table, 'fee') !== false || $table === 'wallets';
        });
    }
    
    // Add table structures and data
    foreach ($tables_to_backup as $table) {
        // Get table structure
        $result = $conn->query("SHOW CREATE TABLE `$table`");
        $row = $result->fetch_row();
        $sql .= $row[1] . ";\n\n";
        
        // Get table data
        $result = $conn->query("SELECT * FROM `$table`");
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        
        if (!empty($rows)) {
            $sql .= "--\n";
            $sql .= "-- Dumping data for table `$table`\n";
            $sql .= "--\n\n";
            
            $sql .= "INSERT INTO `$table` (";
            $columns = array_keys($rows[0]);
            $sql .= "`" . implode("`, `", $columns) . "`) VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $row_values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $row_values[] = 'NULL';
                    } else {
                        $row_values[] = "'" . addslashes($value) . "'";
                    }
                }
                $values[] = "(" . implode(", ", $row_values) . ")";
            }
            
            $sql .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    $sql .= "COMMIT;\n\n";
    $sql .= "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n";
    $sql .= "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n";
    $sql .= "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n";
    
    // Write backup to file
    file_put_contents($backup_path, $sql);
    
    // Record backup in database
    $file_size = filesize($backup_path);
    $stmt = $conn->prepare("INSERT INTO system_backups (filename, filepath, file_size, backup_type, status, created_by, created_at) VALUES (?, ?, ?, ?, 'completed', ?, NOW())");
    $stmt->bind_param("ssisi", $backup_filename, $backup_path, $file_size, $backup_type, $currentUser['id']);
    $stmt->execute();
    
    return $backup_filename;
}

// Function to restore database from backup
function restoreDatabase($backup_file) {
    $conn = getConnection();
    
    // Read SQL file
    $sql = file_get_contents($backup_file);
    
    // Split SQL statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    // Disable foreign key checks
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    
    try {
        // Execute each statement
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^--/', $statement) && !preg_match('/^SET/', $statement) && !preg_match('/^START TRANSACTION/', $statement) && !preg_match('/^COMMIT/', $statement) && !preg_match('/^\/\*/', $statement)) {
                $conn->query($statement);
            }
        }
    } finally {
        // Re-enable foreign key checks
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    }
}

// Function logAdminActivity is defined in config/database.php
// No need to redeclare it here

// Get existing backups
function getBackupList() {
    global $backup_directory;
    
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM system_backups WHERE status != 'deleted' ORDER BY created_at DESC");
    
    $backups = [];
    while ($row = $result->fetch_assoc()) {
        // Check if file still exists
        $row['file_exists'] = file_exists($row['filepath']);
        $backups[] = $row;
    }
    
    return $backups;
}

$backup_list = getBackupList();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup - NetSA Bingo Admin</title>
    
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

        .form-control, .form-select {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            outline: none;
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
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-danger {
            background: var(--danger-color);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-warning {
            background: var(--warning-color);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        .btn-outline-primary {
            background: transparent;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-outline-primary:hover {
            background: var(--primary-color);
            color: white;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .backup-table {
            width: 100%;
            margin: 0;
        }

        .backup-table th {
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

        .backup-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .backup-table tbody tr:hover {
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

        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .empty-state h6 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .file-size {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .backup-description {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .backup-table {
                font-size: 0.875rem;
            }
            
            .backup-table th,
            .backup-table td {
                padding: 0.75rem 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .content-card {
                padding: 1.5rem;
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
                <i class="fas fa-database" style="color: var(--primary-color);"></i>
                Database Backup
            </h1>
            <p class="dashboard-subtitle">Create and manage database backups for your NetSa Bingo platform</p>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Create Backup Section -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-plus-circle"></i>
                Create New Backup
            </h5>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_backup">
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="backup_type" class="form-label">Backup Type</label>
                            <select class="form-select" id="backup_type" name="backup_type" required>
                                <option value="full">Full Database</option>
                                <option value="users">Users & Wallets Only</option>
                                <option value="games">Games & Cards Only</option>
                                <option value="transactions">Transactions Only</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="backup_format" class="form-label">Backup Format</label>
                            <select class="form-select" id="backup_format" name="backup_format" required>
                                <option value="sql">SQL File</option>
                                <option value="zip">ZIP Archive (Full Files)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="description" class="form-label">Description (Optional)</label>
                            <input type="text" class="form-control" id="description" name="description" 
                                   placeholder="e.g., Weekly backup, Before maintenance, etc.">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-download me-2"></i>
                                    Create Backup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Schedule Backup Section -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-clock"></i>
                Schedule Automatic Backups
            </h5>
            <form method="POST" action="">
                <input type="hidden" name="action" value="schedule_backup">
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="schedule_type" class="form-label">Schedule</label>
                            <select class="form-select" id="schedule_type" name="schedule_type" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="schedule_format" class="form-label">Backup Format</label>
                            <select class="form-select" id="schedule_format" name="backup_format" required>
                                <option value="sql">SQL File</option>
                                <option value="zip">ZIP Archive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="backup_time" class="form-label">Time</label>
                            <input type="time" class="form-control" id="backup_time" name="backup_time" value="00:00" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="backup_email" class="form-label">Email Notification</label>
                            <input type="email" class="form-control" id="backup_email" name="backup_email" 
                                   placeholder="admin@example.com">
                        </div>
                    </div>
                    <div class="col-md-1">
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
            </form>
            
            <?php if (file_exists('../cron_setup.txt')): ?>
                <div class="alert alert-info mt-3" style="background: rgba(59, 130, 246, 0.1); color: var(--info-color); border-left: 4px solid var(--info-color);">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Cron Setup Instructions:</strong> Check the generated <code>cron_setup.txt</code> file for the command to add to your crontab.
                </div>
            <?php endif; ?>
        </div>

        <!-- Backup List Section -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-list"></i>
                Existing Backups
            </h5>
            
            <?php if (empty($backup_list)): ?>
                <div class="empty-state">
                    <i class="fas fa-archive"></i>
                    <h6>No Backups Found</h6>
                    <p>Create your first database backup using the form above.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="backup-table">
                        <thead>
                            <tr>
                                <th>Filename</th>
                                <th>Type</th>
                                <th>Size</th>
                                <th>Created</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backup_list as $backup): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($backup['filename']); ?></strong>
                                            <?php if (!empty($backup['description'])): ?>
                                                <div class="backup-description"><?php echo htmlspecialchars($backup['description']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $backup['backup_type'] === 'full' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($backup['backup_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="file-size"><?php echo number_format($backup['file_size'] / 1024 / 1024, 2); ?> MB</span>
                                    </td>
                                    <td><?php echo date('M j, Y H:i', strtotime($backup['created_at'])); ?></td>
                                    <td>
                                        <?php if ($backup['file_exists']): ?>
                                            <span class="badge badge-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Missing</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($backup['file_exists']): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="action" value="download_backup">
                                                    <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                    <button type="submit" class="btn btn-success btn-sm" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </button>
                                                </form>
                                                
                                                <form method="POST" action="" style="display: inline;" 
                                                      onsubmit="return confirm('⚠️ WARNING: This will replace your current database with the backup. Are you absolutely sure you want to continue? This action cannot be undone!');">
                                                    <input type="hidden" name="action" value="restore_backup">
                                                    <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                    <button type="submit" class="btn btn-warning btn-sm" title="Restore Database">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                </form>
                                                
                                                <!-- External Storage Options -->
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" title="Copy to External Storage">
                                                        <i class="fas fa-cloud-upload-alt"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <form method="POST" action="" style="display: block;">
                                                                <input type="hidden" name="action" value="backup_to_external">
                                                                <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                                <input type="hidden" name="external_type" value="local_copy">
                                                                <button type="submit" class="dropdown-item" style="border: none; background: none; width: 100%; text-align: left;">
                                                                    <i class="fas fa-folder me-2"></i>Local Copy
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <form method="POST" action="" style="display: block;">
                                                                <input type="hidden" name="action" value="backup_to_external">
                                                                <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                                <input type="hidden" name="external_type" value="dropbox">
                                                                <button type="submit" class="dropdown-item" style="border: none; background: none; width: 100%; text-align: left;">
                                                                    <i class="fab fa-dropbox me-2"></i>Dropbox
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <form method="POST" action="" style="display: block;">
                                                                <input type="hidden" name="action" value="backup_to_external">
                                                                <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                                <input type="hidden" name="external_type" value="google_drive">
                                                                <button type="submit" class="dropdown-item" style="border: none; background: none; width: 100%; text-align: left;">
                                                                    <i class="fab fa-google-drive me-2"></i>Google Drive
                                                                </button>
                                                            </form>
                                                        </li>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <form method="POST" action="" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this backup?');">
                                                <input type="hidden" name="action" value="delete_backup">
                                                <input type="hidden" name="backup_file" value="<?php echo htmlspecialchars($backup['filename']); ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Backup Information -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-info-circle"></i>
                Backup Information
            </h5>
            <div class="row">
                <div class="col-md-4">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">Backup Types:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Full Database:</strong> Complete backup of all tables and data</li>
                        <li><strong>Users & Wallets:</strong> User accounts, wallets, and related data</li>
                        <li><strong>Games & Cards:</strong> Game data, cards, and gaming history</li>
                        <li><strong>Transactions:</strong> Financial transactions and fee records</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">Backup Formats:</h6>
                    <ul class="list-unstyled">
                        <li><strong>SQL File:</strong> Database dump file (phpMyAdmin compatible)</li>
                        <li><strong>ZIP Archive:</strong> Complete backup with config files and metadata</li>
                        <li><strong>ZIP Contents:</strong> SQL backup, config files, backup info</li>
                        <li><strong>Restore Support:</strong> Both formats support full restore</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">External Storage:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Local Copy:</strong> Copy to external folder on server</li>
                        <li><strong>Dropbox:</strong> Generate upload instructions for Dropbox</li>
                        <li><strong>Google Drive:</strong> Generate upload instructions for Google Drive</li>
                        <li><strong>Cloud API:</strong> Future integration with cloud APIs</li>
                    </ul>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-6">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">Scheduled Backups:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Daily:</strong> Run every day at specified time</li>
                        <li><strong>Weekly:</strong> Run once per week (Sunday)</li>
                        <li><strong>Monthly:</strong> Run on the 1st of each month</li>
                        <li><strong>Email Notifications:</strong> Automatic email on backup completion</li>
                        <li><strong>Cron Setup:</strong> Generates cron command for automation</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">Storage Information:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Location:</strong> ../backups/ directory</li>
                        <li><strong>External:</strong> ../backups/external/ for local copies</li>
                        <li><strong>Retention:</strong> Manual deletion required</li>
                        <li><strong>Security:</strong> Accessible by admin users only</li>
                        <li><strong>File Naming:</strong> backup_[type]_[timestamp].[format]</li>
                    </ul>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); color: var(--danger-color); border-left: 4px solid var(--danger-color);">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>⚠️ Restore Warning:</strong> Restoring a database will completely replace your current data. This action cannot be undone. Always create a backup before restoring.
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="alert alert-info" style="background: rgba(59, 130, 246, 0.1); color: var(--info-color); border-left: 4px solid var(--info-color);">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>💡 Pro Tip:</strong> Use ZIP archives for complete system backups including configuration files. Use SQL files for database-only backups. Schedule regular backups for automated protection.
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Enhanced confirmation for restore actions
        document.querySelectorAll('form[onsubmit*="restore"]').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const message = '⚠️ CRITICAL WARNING:\n\n' +
                               'This will COMPLETELY REPLACE your current database with the selected backup.\n\n' +
                               'All current data will be PERMANENTLY LOST.\n\n' +
                               'This action CANNOT be undone.\n\n' +
                               'Are you absolutely sure you want to continue?';
                               
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            });
        });

        // Confirmation for delete actions
        document.querySelectorAll('form[onsubmit*="delete"]').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                if (!confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
                    e.preventDefault();
                    return false;
                }
            });
        });
    </script>
</body>
</html>
