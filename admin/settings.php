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
$message_type = '';
$active_tab = 'general';

// Handle settings actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tab = $_POST['tab'] ?? 'general';
    $active_tab = $tab;
    
    switch ($action) {
        case 'save_settings':
            try {
                $settings = $_POST['settings'] ?? [];
                
                foreach ($settings as $key => $value) {
                    // Validate and sanitize input
                    $key = sanitizeInput($key);
                    $value = sanitizeInput($value);
                    
                    // Update setting in database
                    updateSetting($key, $value);
                }
                
                $message = "Settings saved successfully!";
                $message_type = 'success';
                
                // Log settings update
                logAdminActivity($currentUser['id'], 'settings_updated', "Updated settings in $tab tab");
                
            } catch (Exception $e) {
                $message = "Error saving settings: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'reset_settings':
            $category = $_POST['category'] ?? '';
            
            try {
                resetSettingsToDefault($category);
                $message = "Settings reset to default values!";
                $message_type = 'warning';
                
                // Log settings reset
                logAdminActivity($currentUser['id'], 'settings_reset', "Reset $category settings to default");
                
            } catch (Exception $e) {
                $message = "Error resetting settings: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'export_settings':
            try {
                $export_data = exportSettings();
                $filename = 'netsabingo_settings_' . date('Y-m-d_H-i-s') . '.json';
                
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo json_encode($export_data, JSON_PRETTY_PRINT);
                exit();
                
            } catch (Exception $e) {
                $message = "Error exporting settings: " . $e->getMessage();
                $message_type = 'error';
            }
            break;
            
        case 'import_settings':
            if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
                try {
                    $file_content = file_get_contents($_FILES['import_file']['tmp_name']);
                    $import_data = json_decode($file_content, true);
                    
                    if ($import_data) {
                        importSettings($import_data);
                        $message = "Settings imported successfully!";
                        $message_type = 'success';
                        
                        // Log settings import
                        logAdminActivity($currentUser['id'], 'settings_imported', "Imported settings from file");
                    } else {
                        throw new Exception('Invalid JSON file format');
                    }
                    
                } catch (Exception $e) {
                    $message = "Error importing settings: " . $e->getMessage();
                    $message_type = 'error';
                }
            } else {
                $message = "Please select a valid file to import";
                $message_type = 'error';
            }
            break;
    }
}

// Functions for settings management
function updateSetting($key, $value) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE website_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
    $stmt->bind_param("ss", $value, $key);
    $stmt->execute();
}

function getSetting($key, $default = '') {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['setting_value'] ?? $default;
}

function getSettingsByCategory($category) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM website_settings WHERE setting_category = ? ORDER BY setting_key");
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row;
    }
    return $settings;
}

function resetSettingsToDefault($category) {
    $defaults = getDefaultSettings();
    
    foreach ($defaults as $key => $default) {
        if ($default['category'] === $category) {
            updateSetting($key, $default['value']);
        }
    }
}

function exportSettings() {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT setting_key, setting_value, setting_category FROM website_settings ORDER BY setting_category, setting_key");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $export_data = [
        'exported_at' => date('Y-m-d H:i:s'),
        'exported_by' => $GLOBALS['currentUser']['username'],
        'settings' => []
    ];
    
    while ($row = $result->fetch_assoc()) {
        $category = $row['setting_category'];
        if (!isset($export_data['settings'][$category])) {
            $export_data['settings'][$category] = [];
        }
        $export_data['settings'][$category][$row['setting_key']] = $row['setting_value'];
    }
    
    return $export_data;
}

function importSettings($import_data) {
    if (isset($import_data['settings'])) {
        foreach ($import_data['settings'] as $category => $settings) {
            foreach ($settings as $key => $value) {
                updateSetting($key, $value);
            }
        }
    }
}

function getDefaultSettings() {
    return [
        'site_name' => ['value' => 'NetSa Bingo', 'category' => 'general'],
        'site_description' => ['value' => 'Ethiopia\'s Premier Online Bingo Platform', 'category' => 'general'],
        'site_keywords' => ['value' => 'bingo, online bingo, ethiopia, gaming', 'category' => 'general'],
        'site_url' => ['value' => 'https://netsabingo.com', 'category' => 'general'],
        'admin_email' => ['value' => 'admin@netsabingo.com', 'category' => 'general'],
        'contact_phone' => ['value' => '+251 9XX XXX XXX', 'category' => 'general'],
        'contact_address' => ['value' => 'Addis Ababa, Ethiopia', 'category' => 'general'],
        'maintenance_mode' => ['value' => 'false', 'category' => 'general'],
        'maintenance_message' => ['value' => 'The website is currently under maintenance. Please check back later.', 'category' => 'general'],
        
        'primary_color' => ['value' => '#8b5cf6', 'category' => 'appearance'],
        'secondary_color' => ['value' => '#3b82f6', 'category' => 'appearance'],
        'accent_color' => ['value' => '#22c55e', 'category' => 'appearance'],
        'dark_mode' => ['value' => 'true', 'category' => 'appearance'],
        'logo_url' => ['value' => '/assets/images/logo.png', 'category' => 'appearance'],
        'favicon_url' => ['value' => '/assets/images/favicon.ico', 'category' => 'appearance'],
        
        'min_deposit_amount' => ['value' => '10', 'category' => 'payments'],
        'max_deposit_amount' => ['value' => '10000', 'category' => 'payments'],
        'min_withdrawal_amount' => ['value' => '20', 'category' => 'payments'],
        'max_withdrawal_amount' => ['value' => '50000', 'category' => 'payments'],
        'deposit_fee_percent' => ['value' => '0', 'category' => 'payments'],
        'withdrawal_fee_percent' => ['value' => '2', 'category' => 'payments'],
        'auto_approve_deposits' => ['value' => 'false', 'category' => 'payments'],
        'auto_approve_withdrawals' => ['value' => 'false', 'category' => 'payments'],
        
        'min_card_price' => ['value' => '5', 'category' => 'games'],
        'max_card_price' => ['value' => '100', 'category' => 'games'],
        'default_card_price' => ['value' => '10', 'category' => 'games'],
        'max_cards_per_game' => ['value' => '100', 'category' => 'games'],
        'game_duration_minutes' => ['value' => '5', 'category' => 'games'],
        'auto_start_games' => ['value' => 'true', 'category' => 'games'],
        'enable_chat' => ['value' => 'true', 'category' => 'games'],
        
        'smtp_host' => ['value' => 'smtp.gmail.com', 'category' => 'email'],
        'smtp_port' => ['value' => '587', 'category' => 'email'],
        'smtp_username' => ['value' => '', 'category' => 'email'],
        'smtp_password' => ['value' => '', 'category' => 'email'],
        'email_from_name' => ['value' => 'NetSa Bingo', 'category' => 'email'],
        'email_from_address' => ['value' => 'noreply@netsabingo.com', 'category' => 'email'],
        
        'enable_2fa' => ['value' => 'false', 'category' => 'security'],
        'session_timeout_minutes' => ['value' => '30', 'category' => 'security'],
        'max_login_attempts' => ['value' => '5', 'category' => 'security'],
        'lockout_duration_minutes' => ['value' => '15', 'category' => 'security'],
        'force_https' => ['value' => 'true', 'category' => 'security'],
    ];
}

// Get all settings categories
$general_settings = getSettingsByCategory('general');
$appearance_settings = getSettingsByCategory('appearance');
$payment_settings = getSettingsByCategory('payments');
$game_settings = getSettingsByCategory('games');
$email_settings = getSettingsByCategory('email');
$security_settings = getSettingsByCategory('security');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - NetSa Bingo Admin</title>
    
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

        /* Tabs */
        .settings-tabs {
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .nav-tabs {
            border-bottom: none;
        }

        .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #6b7280;
            font-weight: 500;
            padding: 1rem 1.5rem;
            background: none;
            transition: all 0.2s ease;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
            font-weight: 600;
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

        .form-text {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 0.25rem;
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

        .btn-outline-primary {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-outline-primary:hover {
            background: var(--primary-color);
            color: white;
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

        /* Settings Groups */
        .settings-group {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .settings-group-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e5e7eb;
        }

        /* Color Picker */
        .color-picker-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .color-preview {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            cursor: pointer;
        }

        /* Switch */
        .form-switch .form-check-input {
            width: 3rem;
            height: 1.5rem;
            cursor: pointer;
        }

        .form-switch .form-check-input:checked {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        /* Import/Export */
        .import-export-section {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(139, 92, 246, 0.05));
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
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
            
            .nav-tabs .nav-link {
                padding: 0.75rem 1rem;
                font-size: 0.875rem;
            }
            
            .action-buttons {
                flex-direction: column;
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
                <i class="fas fa-cog" style="color: var(--primary-color);"></i>
                System Settings
            </h1>
            <p class="dashboard-subtitle">Configure and manage all system settings and preferences</p>
        </div>

        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : ($message_type === 'danger' ? 'exclamation-triangle' : 'info-circle')); ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Import/Export Section -->
        <div class="import-export-section">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-3">
                        <i class="fas fa-download me-2"></i>
                        Export Settings
                    </h5>
                    <p class="text-muted mb-3">Download all current settings as a JSON file for backup or migration.</p>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="export_settings">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-download me-2"></i>
                            Export All Settings
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <h5 class="mb-3">
                        <i class="fas fa-upload me-2"></i>
                        Import Settings
                    </h5>
                    <p class="text-muted mb-3">Upload a JSON file to restore settings from backup.</p>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="import_settings">
                        <div class="input-group">
                            <input type="file" class="form-control" name="import_file" accept=".json" required>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>
                                Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Settings Tabs -->
        <div class="content-card">
            <ul class="nav nav-tabs settings-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'general' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#general">
                        <i class="fas fa-globe me-2"></i>General
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'appearance' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#appearance">
                        <i class="fas fa-palette me-2"></i>Appearance
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'payments' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#payments">
                        <i class="fas fa-credit-card me-2"></i>Payments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'games' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#games">
                        <i class="fas fa-gamepad me-2"></i>Games
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'email' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#email">
                        <i class="fas fa-envelope me-2"></i>Email
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_tab === 'security' ? 'active' : ''; ?>" 
                       data-bs-toggle="tab" href="#security">
                        <i class="fas fa-shield-alt me-2"></i>Security
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- General Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'general' ? 'show active' : ''; ?>" id="general">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="general">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-info-circle me-2"></i>Basic Information
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="site_name" class="form-label">Site Name</label>
                                        <input type="text" class="form-control" id="site_name" name="settings[site_name]" 
                                               value="<?php echo htmlspecialchars($general_settings['site_name']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">The name of your website</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="site_url" class="form-label">Site URL</label>
                                        <input type="url" class="form-control" id="site_url" name="settings[site_url]" 
                                               value="<?php echo htmlspecialchars($general_settings['site_url']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">Your website's main URL</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="site_description" class="form-label">Site Description</label>
                                <textarea class="form-control" id="site_description" name="settings[site_description]" rows="3"><?php echo htmlspecialchars($general_settings['site_description']['setting_value'] ?? ''); ?></textarea>
                                <div class="form-text">Brief description of your website</div>
                            </div>
                            <div class="mb-3">
                                <label for="site_keywords" class="form-label">SEO Keywords</label>
                                <input type="text" class="form-control" id="site_keywords" name="settings[site_keywords]" 
                                       value="<?php echo htmlspecialchars($general_settings['site_keywords']['setting_value'] ?? ''); ?>">
                                <div class="form-text">Comma-separated keywords for SEO</div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-phone me-2"></i>Contact Information
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="admin_email" class="form-label">Admin Email</label>
                                        <input type="email" class="form-control" id="admin_email" name="settings[admin_email]" 
                                               value="<?php echo htmlspecialchars($general_settings['admin_email']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">Administrator email address</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="contact_phone" class="form-label">Contact Phone</label>
                                        <input type="tel" class="form-control" id="contact_phone" name="settings[contact_phone]" 
                                               value="<?php echo htmlspecialchars($general_settings['contact_phone']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">Contact phone number</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="contact_address" class="form-label">Contact Address</label>
                                <input type="text" class="form-control" id="contact_address" name="settings[contact_address]" 
                                       value="<?php echo htmlspecialchars($general_settings['contact_address']['setting_value'] ?? ''); ?>">
                                <div class="form-text">Physical address</div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-tools me-2"></i>Maintenance Mode
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" name="settings[maintenance_mode]" 
                                           value="true" <?php echo ($general_settings['maintenance_mode']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="maintenance_mode">
                                        <strong>Enable Maintenance Mode</strong>
                                        <br><small class="text-muted">This will prevent users from accessing the platform</small>
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="maintenance_message" class="form-label">Maintenance Message</label>
                                <textarea class="form-control" id="maintenance_message" name="settings[maintenance_message]" rows="3"><?php echo htmlspecialchars($general_settings['maintenance_message']['setting_value'] ?? ''); ?></textarea>
                                <div class="form-text">Message displayed to users during maintenance</div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save General Settings
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="general">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all general settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>

                <!-- Appearance Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'appearance' ? 'show active' : ''; ?>" id="appearance">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="appearance">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-palette me-2"></i>Color Scheme
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="primary_color" class="form-label">Primary Color</label>
                                        <div class="color-picker-wrapper">
                                            <input type="color" class="form-control form-control-color" id="primary_color" name="settings[primary_color]" 
                                                   value="<?php echo htmlspecialchars($appearance_settings['primary_color']['setting_value'] ?? '#8b5cf6'); ?>">
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($appearance_settings['primary_color']['setting_value'] ?? '#8b5cf6'); ?>" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="secondary_color" class="form-label">Secondary Color</label>
                                        <div class="color-picker-wrapper">
                                            <input type="color" class="form-control form-control-color" id="secondary_color" name="settings[secondary_color]" 
                                                   value="<?php echo htmlspecialchars($appearance_settings['secondary_color']['setting_value'] ?? '#3b82f6'); ?>">
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($appearance_settings['secondary_color']['setting_value'] ?? '#3b82f6'); ?>" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="accent_color" class="form-label">Accent Color</label>
                                        <div class="color-picker-wrapper">
                                            <input type="color" class="form-control form-control-color" id="accent_color" name="settings[accent_color]" 
                                                   value="<?php echo htmlspecialchars($appearance_settings['accent_color']['setting_value'] ?? '#22c55e'); ?>">
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($appearance_settings['accent_color']['setting_value'] ?? '#22c55e'); ?>" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-image me-2"></i>Brand Assets
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="logo_url" class="form-label">Logo URL</label>
                                        <input type="text" class="form-control" id="logo_url" name="settings[logo_url]" 
                                               value="<?php echo htmlspecialchars($appearance_settings['logo_url']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">Path to your logo file</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="favicon_url" class="form-label">Favicon URL</label>
                                        <input type="text" class="form-control" id="favicon_url" name="settings[favicon_url]" 
                                               value="<?php echo htmlspecialchars($appearance_settings['favicon_url']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">Path to your favicon file</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-moon me-2"></i>Theme Settings
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="dark_mode" name="settings[dark_mode]" 
                                           value="true" <?php echo ($appearance_settings['dark_mode']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="dark_mode">
                                        <strong>Enable Dark Mode</strong>
                                        <br><small class="text-muted">Allow users to switch to dark theme</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save Appearance Settings
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="appearance">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all appearance settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>

                <!-- Payment Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'payments' ? 'show active' : ''; ?>" id="payments">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="payments">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-money-bill-wave me-2"></i>Deposit Settings
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="min_deposit_amount" class="form-label">Minimum Deposit Amount</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="min_deposit_amount" name="settings[min_deposit_amount]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['min_deposit_amount']['setting_value'] ?? '10'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="max_deposit_amount" class="form-label">Maximum Deposit Amount</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_deposit_amount" name="settings[max_deposit_amount]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['max_deposit_amount']['setting_value'] ?? '10000'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="auto_approve_deposits" name="settings[auto_approve_deposits]" 
                                           value="true" <?php echo ($payment_settings['auto_approve_deposits']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="auto_approve_deposits">
                                        <strong>Auto-Approve Deposits</strong>
                                        <br><small class="text-muted">Automatically approve deposit requests</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-hand-holding-usd me-2"></i>Withdrawal Settings
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="min_withdrawal_amount" class="form-label">Minimum Withdrawal Amount</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="min_withdrawal_amount" name="settings[min_withdrawal_amount]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['min_withdrawal_amount']['setting_value'] ?? '20'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="max_withdrawal_amount" class="form-label">Maximum Withdrawal Amount</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_withdrawal_amount" name="settings[max_withdrawal_amount]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['max_withdrawal_amount']['setting_value'] ?? '50000'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="auto_approve_withdrawals" name="settings[auto_approve_withdrawals]" 
                                           value="true" <?php echo ($payment_settings['auto_approve_withdrawals']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="auto_approve_withdrawals">
                                        <strong>Auto-Approve Withdrawals</strong>
                                        <br><small class="text-muted">Automatically approve withdrawal requests</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-percentage me-2"></i>Fee Settings
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="deposit_fee_percent" class="form-label">Deposit Fee (%)</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="deposit_fee_percent" name="settings[deposit_fee_percent]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['deposit_fee_percent']['setting_value'] ?? '0'); ?>" min="0" max="100" step="0.01">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="withdrawal_fee_percent" class="form-label">Withdrawal Fee (%)</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="withdrawal_fee_percent" name="settings[withdrawal_fee_percent]" 
                                                   value="<?php echo htmlspecialchars($payment_settings['withdrawal_fee_percent']['setting_value'] ?? '2'); ?>" min="0" max="100" step="0.01">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save Payment Settings
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="payments">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all payment settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>

                <!-- Game Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'games' ? 'show active' : ''; ?>" id="games">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="games">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-ticket-alt me-2"></i>Card Pricing
                            </div>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="min_card_price" class="form-label">Minimum Card Price</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="min_card_price" name="settings[min_card_price]" 
                                                   value="<?php echo htmlspecialchars($game_settings['min_card_price']['setting_value'] ?? '5'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="max_card_price" class="form-label">Maximum Card Price</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_card_price" name="settings[max_card_price]" 
                                                   value="<?php echo htmlspecialchars($game_settings['max_card_price']['setting_value'] ?? '100'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="default_card_price" class="form-label">Default Card Price</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="default_card_price" name="settings[default_card_price]" 
                                                   value="<?php echo htmlspecialchars($game_settings['default_card_price']['setting_value'] ?? '10'); ?>" min="1" step="0.01">
                                            <span class="input-group-text">ETB</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="max_cards_per_game" class="form-label">Max Cards Per Game</label>
                                        <input type="number" class="form-control" id="max_cards_per_game" name="settings[max_cards_per_game]" 
                                               value="<?php echo htmlspecialchars($game_settings['max_cards_per_game']['setting_value'] ?? '100'); ?>" min="1">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-cog me-2"></i>Game Configuration
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="game_duration_minutes" class="form-label">Game Duration (Minutes)</label>
                                        <input type="number" class="form-control" id="game_duration_minutes" name="settings[game_duration_minutes]" 
                                               value="<?php echo htmlspecialchars($game_settings['game_duration_minutes']['setting_value'] ?? '5'); ?>" min="1" max="60">
                                        <div class="form-text">Duration of each game round</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="auto_start_games" name="settings[auto_start_games]" 
                                           value="true" <?php echo ($game_settings['auto_start_games']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="auto_start_games">
                                        <strong>Auto-Start Games</strong>
                                        <br><small class="text-muted">Automatically start new games when previous ones end</small>
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enable_chat" name="settings[enable_chat]" 
                                           value="true" <?php echo ($game_settings['enable_chat']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_chat">
                                        <strong>Enable Game Chat</strong>
                                        <br><small class="text-muted">Allow players to chat during games</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save Game Settings
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="games">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all game settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>

                <!-- Email Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'email' ? 'show active' : ''; ?>" id="email">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="email">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-server me-2"></i>SMTP Configuration
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="smtp_host" class="form-label">SMTP Host</label>
                                        <input type="text" class="form-control" id="smtp_host" name="settings[smtp_host]" 
                                               value="<?php echo htmlspecialchars($email_settings['smtp_host']['setting_value'] ?? 'smtp.gmail.com'); ?>">
                                        <div class="form-text">SMTP server hostname</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="smtp_port" class="form-label">SMTP Port</label>
                                        <input type="number" class="form-control" id="smtp_port" name="settings[smtp_port]" 
                                               value="<?php echo htmlspecialchars($email_settings['smtp_port']['setting_value'] ?? '587'); ?>">
                                        <div class="form-text">SMTP server port (usually 587 for TLS, 465 for SSL)</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="smtp_username" class="form-label">SMTP Username</label>
                                        <input type="text" class="form-control" id="smtp_username" name="settings[smtp_username]" 
                                               value="<?php echo htmlspecialchars($email_settings['smtp_username']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">SMTP authentication username</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="smtp_password" class="form-label">SMTP Password</label>
                                        <input type="password" class="form-control" id="smtp_password" name="settings[smtp_password]" 
                                               value="<?php echo htmlspecialchars($email_settings['smtp_password']['setting_value'] ?? ''); ?>">
                                        <div class="form-text">SMTP authentication password</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-envelope me-2"></i>Email Details
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email_from_name" class="form-label">From Name</label>
                                        <input type="text" class="form-control" id="email_from_name" name="settings[email_from_name]" 
                                               value="<?php echo htmlspecialchars($email_settings['email_from_name']['setting_value'] ?? 'NetSa Bingo'); ?>">
                                        <div class="form-text">Name displayed in email from field</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email_from_address" class="form-label">From Address</label>
                                        <input type="email" class="form-control" id="email_from_address" name="settings[email_from_address]" 
                                               value="<?php echo htmlspecialchars($email_settings['email_from_address']['setting_value'] ?? 'noreply@netsabingo.com'); ?>">
                                        <div class="form-text">Email address used to send emails</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save Email Settings
                            </button>
                            <button type="button" class="btn btn-success" onclick="testEmailSettings()">
                                <i class="fas fa-paper-plane me-2"></i>
                                Test Email
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="email">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all email settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>

                <!-- Security Settings -->
                <div class="tab-pane fade <?php echo $active_tab === 'security' ? 'show active' : ''; ?>" id="security">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        <input type="hidden" name="tab" value="security">
                        
                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-shield-alt me-2"></i>Authentication Security
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="enable_2fa" name="settings[enable_2fa]" 
                                           value="true" <?php echo ($security_settings['enable_2fa']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="enable_2fa">
                                        <strong>Enable Two-Factor Authentication</strong>
                                        <br><small class="text-muted">Require 2FA for admin accounts</small>
                                    </label>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="session_timeout_minutes" class="form-label">Session Timeout (Minutes)</label>
                                        <input type="number" class="form-control" id="session_timeout_minutes" name="settings[session_timeout_minutes]" 
                                               value="<?php echo htmlspecialchars($security_settings['session_timeout_minutes']['setting_value'] ?? '30'); ?>" min="5" max="480">
                                        <div class="form-text">Auto-logout after inactivity</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="max_login_attempts" class="form-label">Max Login Attempts</label>
                                        <input type="number" class="form-control" id="max_login_attempts" name="settings[max_login_attempts]" 
                                               value="<?php echo htmlspecialchars($security_settings['max_login_attempts']['setting_value'] ?? '5'); ?>" min="3" max="10">
                                        <div class="form-text">Maximum failed login attempts</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="lockout_duration_minutes" class="form-label">Lockout Duration (Minutes)</label>
                                        <input type="number" class="form-control" id="lockout_duration_minutes" name="settings[lockout_duration_minutes]" 
                                               value="<?php echo htmlspecialchars($security_settings['lockout_duration_minutes']['setting_value'] ?? '15'); ?>" min="5" max="120">
                                        <div class="form-text">Account lockout duration</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-title">
                                <i class="fas fa-lock me-2"></i>Connection Security
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="force_https" name="settings[force_https]" 
                                           value="true" <?php echo ($security_settings['force_https']['setting_value'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="force_https">
                                        <strong>Force HTTPS</strong>
                                        <br><small class="text-muted">Redirect all HTTP requests to HTTPS</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Save Security Settings
                            </button>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="action" value="reset_settings">
                                <input type="hidden" name="category" value="security">
                                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset all security settings to default values?');">
                                    <i class="fas fa-undo me-2"></i>
                                    Reset to Default
                                </button>
                            </form>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Settings Information -->
        <div class="content-card">
            <h5 class="card-title">
                <i class="fas fa-info-circle"></i>
                Settings Information
            </h5>
            <div class="row">
                <div class="col-md-6">
                    <h6 style="color: var(--primary-color); font-weight: 600; margin-bottom: 1rem;">💡 Tips:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Backup:</strong> Export settings before making major changes</li>
                        <li><strong>Test:</strong> Test email settings before saving</li>
                        <li><strong>Security:</strong> Use strong passwords and enable 2FA</li>
                        <li><strong>Performance:</strong> Optimize images and assets for better loading</li>
                        <li><strong>SEO:</strong> Keep keywords relevant and descriptions updated</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 style="color: var(--warning-color); font-weight: 600; margin-bottom: 1rem;">⚠️ Warnings:</h6>
                    <ul class="list-unstyled">
                        <li><strong>Payment Settings:</strong> Changes affect all transactions</li>
                        <li><strong>Security Settings:</strong> May affect user access</li>
                        <li><strong>Email Settings:</strong> Test before deploying to production</li>
                        <li><strong>Maintenance Mode:</strong> Will lock out all users</li>
                        <li><strong>Reset to Default:</strong> Cannot be undone automatically</li>
                    </ul>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>📝 Note:</strong> Some settings may require a server restart or cache clear to take effect. Always test changes in a development environment first.
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Color picker synchronization
        document.querySelectorAll('input[type="color"]').forEach(function(colorInput) {
            colorInput.addEventListener('input', function() {
                const textInput = this.parentElement.querySelector('input[type="text"]');
                if (textInput) {
                    textInput.value = this.value;
                }
            });
        });

        // Test email settings function
        function testEmailSettings() {
            // This would typically make an AJAX call to test email settings
            alert('Email test functionality would be implemented here. This would send a test email to verify your SMTP configuration.');
        }

        // Form validation
        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const action = this.querySelector('input[name="action"]').value;
                
                if (action === 'save_settings') {
                    // Validate numeric inputs
                    const numericInputs = this.querySelectorAll('input[type="number"]');
                    let isValid = true;
                    
                    numericInputs.forEach(function(input) {
                        const value = parseFloat(input.value);
                        const min = parseFloat(input.min);
                        const max = parseFloat(input.max);
                        
                        if (isNaN(value) || (min && value < min) || (max && value > max)) {
                            isValid = false;
                            input.classList.add('is-invalid');
                        } else {
                            input.classList.remove('is-invalid');
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Please correct the invalid values in the form.');
                        return false;
                    }
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Tab persistence
        document.querySelectorAll('.nav-tabs .nav-link').forEach(function(tab) {
            tab.addEventListener('shown.bs.tab', function(e) {
                const activeTab = e.target.getAttribute('href').substring(1);
                localStorage.setItem('activeSettingsTab', activeTab);
            });
        });

        // Restore active tab on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedTab = localStorage.getItem('activeSettingsTab');
            if (savedTab) {
                const tab = document.querySelector(`.nav-tabs .nav-link[href="#${savedTab}"]`);
                if (tab) {
                    const bsTab = new bootstrap.Tab(tab);
                    bsTab.show();
                }
            }
        });

        // Settings change confirmation
        let hasUnsavedChanges = false;
        
        document.querySelectorAll('input, select, textarea').forEach(function(element) {
            element.addEventListener('change', function() {
                hasUnsavedChanges = true;
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                return e.returnValue;
            }
        });

        // Reset unsaved changes flag when form is submitted
        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function() {
                hasUnsavedChanges = false;
            });
        });
    </script>
</body>
</html>
