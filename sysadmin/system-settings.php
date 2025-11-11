<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Get system settings
function getSystemSettings() {
    $conn = getConnection();
    $settings = [];
    
    try {
        $stmt = $conn->prepare("SELECT * FROM system_settings ORDER BY setting_key");
        $stmt->execute();
        $result = $stmt->get_result();
        $settings = $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Get system settings error: " . $e->getMessage());
    }
    
    return $settings;
}

// Handle settings update
if ($_POST && isset($_POST['update_settings'])) {
    try {
        $conn = getConnection();
        
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $conn->prepare("
                UPDATE system_settings 
                SET value = ?, updated_at = NOW() 
                WHERE setting_key = ?
            ");
            $stmt->bind_param("ss", $value, $key);
            $stmt->execute();
        }
        
        $success = "System settings updated successfully!";
        
        // Log the activity
        logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', 'System settings updated');
        
    } catch (Exception $e) {
        $error = "Failed to update settings: " . $e->getMessage();
    }
}

// Handle new setting creation
if ($_POST && isset($_POST['add_setting'])) {
    $key = sanitizeInput($_POST['setting_key']);
    $value = sanitizeInput($_POST['setting_value']);
    $description = sanitizeInput($_POST['setting_description']);
    
    try {
        $conn = getConnection();
        
        // Check if setting already exists
        $stmt = $conn->prepare("SELECT id FROM system_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt = $conn->prepare("
                INSERT INTO system_settings (setting_key, value, description) 
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("sss", $key, $value, $description);
            $stmt->execute();
            
            $success = "New setting added successfully!";
            logActivity($_SESSION['superadmin_user_id'], 'admin', 'info', "New setting added: $key");
        } else {
            $error = "Setting with this key already exists!";
        }
        
    } catch (Exception $e) {
        $error = "Failed to add setting: " . $e->getMessage();
    }
}

$systemSettings = getSystemSettings();
$settingsByCategory = [];
foreach ($systemSettings as $setting) {
    $category = 'general';
    if (strpos($setting['setting_key'], 'maintenance') !== false) $category = 'maintenance';
    elseif (strpos($setting['setting_key'], 'login') !== false) $category = 'security';
    elseif (strpos($setting['setting_key'], 'session') !== false) $category = 'security';
    elseif (strpos($setting['setting_key'], 'deposit') !== false) $category = 'financial';
    elseif (strpos($setting['setting_key'], 'currency') !== false) $category = 'financial';
    elseif (strpos($setting['setting_key'], 'registration') !== false) $category = 'user';
    
    $settingsByCategory[$category][] = $setting;
}
?>

<style>
/* System Settings Styles */
.settings-container {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 2rem;
}

.settings-form {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.settings-header {
    padding: 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.settings-header h5 {
    margin: 0;
    color: #1f2937;
}

.settings-body {
    padding: 1.5rem;
}

.settings-category {
    margin-bottom: 2rem;
}

.settings-category:last-child {
    margin-bottom: 0;
}

.category-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e5e7eb;
}

.setting-item {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    align-items: start;
    margin-bottom: 1rem;
    padding: 1rem;
    background: #f9fafb;
    border-radius: 8px;
}

.setting-label {
    font-weight: 500;
    color: #374151;
    margin-bottom: 0.25rem;
}

.setting-description {
    font-size: 0.85rem;
    color: #6b7280;
}

.setting-input {
    display: flex;
    flex-direction: column;
}

.form-switch {
    padding-top: 0.5rem;
}

.sidebar-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    margin-bottom: 1.5rem;
}

.sidebar-card-header {
    padding: 1rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    border-radius: 12px 12px 0 0;
}

.sidebar-card-body {
    padding: 1rem;
}

.add-setting-form {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-list li {
    padding: 0.5rem 0;
    border-bottom: 1px solid #f3f4f6;
    font-size: 0.9rem;
}

.info-list li:last-child {
    border-bottom: none;
}

.info-list li i {
    width: 20px;
    color: #6b7280;
}

@media (max-width: 992px) {
    .settings-container {
        grid-template-columns: 1fr;
    }
    
    .setting-item {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
}

@media (max-width: 768px) {
    .settings-body {
        padding: 1rem;
    }
    
    .setting-item {
        padding: 0.75rem;
    }
}
</style>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">System Settings</h1>
            <p class="text-muted mb-0">Configure platform-wide settings and preferences</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="exportSettings()">
                <i class="fas fa-download me-1"></i>Export
            </button>
            <button class="btn btn-outline-secondary" onclick="resetDefaults()">
                <i class="fas fa-undo me-1"></i>Reset Defaults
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

    <div class="settings-container">
        <!-- Settings Form -->
        <div class="settings-form">
            <div class="settings-header">
                <h5>
                    <i class="fas fa-cogs me-2"></i>Configuration Settings
                </h5>
            </div>
            
            <div class="settings-body">
                <form method="POST" action="">
                    <?php foreach ($settingsByCategory as $category => $settings): ?>
                        <div class="settings-category">
                            <div class="category-title">
                                <i class="fas fa-<?php 
                                    echo $category === 'general' ? 'globe' : 
                                         ($category === 'security' ? 'shield-alt' : 
                                          ($category === 'financial' ? 'coins' : 
                                           ($category === 'user' ? 'users' : 'wrench'))); 
                                ?> me-2"></i>
                                <?php echo ucfirst($category); ?>
                            </div>
                            
                            <?php foreach ($settings as $setting): ?>
                                <div class="setting-item">
                                    <div>
                                        <div class="setting-label">
                                            <?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?>
                                        </div>
                                        <div class="setting-description">
                                            <?php echo sanitizeInput($setting['description'] ?? 'No description available'); ?>
                                        </div>
                                    </div>
                                    <div class="setting-input">
                                        <?php if ($setting['value'] === 'true' || $setting['value'] === 'false'): ?>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                       value="true" <?php echo $setting['value'] === 'true' ? 'checked' : ''; ?>>
                                                <label class="form-check-label">
                                                    <?php echo $setting['value'] === 'true' ? 'Enabled' : 'Disabled'; ?>
                                                </label>
                                            </div>
                                        <?php elseif (is_numeric($setting['value'])): ?>
                                            <input type="number" class="form-control" 
                                                   name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                   value="<?php echo sanitizeInput($setting['value']); ?>">
                                        <?php else: ?>
                                            <input type="text" class="form-control" 
                                                   name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                   value="<?php echo sanitizeInput($setting['value']); ?>">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" name="update_settings" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Save Changes
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="location.reload()">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar -->
        <div>
            <!-- Add New Setting -->
            <div class="sidebar-card">
                <div class="sidebar-card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-plus me-2"></i>Add New Setting
                    </h6>
                </div>
                <div class="sidebar-card-body">
                    <form method="POST" action="" class="add-setting-form">
                        <input type="text" class="form-control" name="setting_key" placeholder="Setting Key" required>
                        <input type="text" class="form-control" name="setting_value" placeholder="Setting Value" required>
                        <input type="text" class="form-control" name="setting_description" placeholder="Description">
                        <button type="submit" name="add_setting" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-1"></i>Add Setting
                        </button>
                    </form>
                </div>
            </div>

            <!-- System Information -->
            <div class="sidebar-card">
                <div class="sidebar-card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>System Information
                    </h6>
                </div>
                <div class="sidebar-card-body">
                    <ul class="info-list">
                        <li><i class="fas fa-server me-2"></i>PHP Version: <?php echo PHP_VERSION; ?></li>
                        <li><i class="fas fa-database me-2"></i>Database: MySQL</li>
                        <li><i class="fas fa-clock me-2"></i>Server Time: <?php echo date('Y-m-d H:i:s'); ?></li>
                        <li><i class="fas fa-memory me-2"></i>Memory: <?php echo formatBytes(memory_get_usage(true)); ?></li>
                        <li><i class="fas fa-hdd me-2"></i>Disk: <?php echo formatBytes(disk_free_space('/')); ?> free</li>
                        <li><i class="fas fa-cog me-2"></i>Settings: <?php echo count($systemSettings); ?> total</li>
                    </ul>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="sidebar-card">
                <div class="sidebar-card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="sidebar-card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="testEmailSettings()">
                            <i class="fas fa-envelope me-1"></i>Test Email
                        </button>
                        <button class="btn btn-outline-warning btn-sm" onclick="clearCache()">
                            <i class="fas fa-trash me-1"></i>Clear Cache
                        </button>
                        <button class="btn btn-outline-info btn-sm" onclick="viewLogs()">
                            <i class="fas fa-file-alt me-1"></i>View Logs
                        </button>
                        <button class="btn btn-outline-danger btn-sm" onclick="emergencyMode()">
                            <i class="fas fa-exclamation-triangle me-1"></i>Emergency Mode
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportSettings() {
    const settings = <?php echo json_encode($systemSettings); ?>;
    const blob = new Blob([JSON.stringify(settings, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'system-settings-' + new Date().toISOString().split('T')[0] + '.json';
    a.click();
    URL.revokeObjectURL(url);
}

function resetDefaults() {
    if (confirm('Are you sure you want to reset all settings to defaults? This cannot be undone.')) {
        alert('Reset to defaults will be implemented in the next version.');
    }
}

function testEmailSettings() {
    alert('Email testing will be implemented in the next version.');
}

function clearCache() {
    if (confirm('Clear system cache?')) {
        alert('Cache clearing will be implemented in the next version.');
    }
}

function viewLogs() {
    window.location.href = 'activity-logs.php';
}

function emergencyMode() {
    if (confirm('Enable emergency maintenance mode? This will disable user access.')) {
        alert('Emergency mode will be implemented in the next version.');
    }
}

// Auto-save draft every 30 seconds
setInterval(() => {
    const form = document.querySelector('form');
    if (form) {
        localStorage.setItem('settings_draft', JSON.stringify(Object.fromEntries(new FormData(form).entries())));
    }
}, 30000);

// Restore draft on page load
window.addEventListener('load', () => {
    const draft = localStorage.getItem('settings_draft');
    if (draft) {
        const data = JSON.parse(draft);
        Object.keys(data).forEach(key => {
            const input = document.querySelector(`[name="${key}"]`);
            if (input) {
                if (input.type === 'checkbox') {
                    input.checked = data[key] === 'true';
                } else {
                    input.value = data[key];
                }
            }
        });
    }
});
</script>
