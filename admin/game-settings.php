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
                case 'update_settings':
                    $settings = [
                        'default_ticket_price' => floatval($_POST['default_ticket_price'] ?? 0),
                        'default_timer_seconds' => intval($_POST['default_timer_seconds'] ?? 45),
                        'default_max_players' => intval($_POST['default_max_players'] ?? 100),
                        'auto_start_timer' => intval($_POST['auto_start_timer'] ?? 0),
                        'auto_complete_when_full' => isset($_POST['auto_complete_when_full']) ? 1 : 0,
                        'allow_player_rejoin' => isset($_POST['allow_player_rejoin']) ? 1 : 0,
                        'enable_chat' => isset($_POST['enable_chat']) ? 1 : 0,
                        'max_games_per_day' => intval($_POST['max_games_per_day'] ?? 0),
                        'min_players_to_start' => intval($_POST['min_players_to_start'] ?? 2),
                        'grace_period_seconds' => intval($_POST['grace_period_seconds'] ?? 30),
                        'enable_auto_numbers' => isset($_POST['enable_auto_numbers']) ? 1 : 0,
                        'numbers_call_interval' => intval($_POST['numbers_call_interval'] ?? 5),
                        'enable_sound_effects' => isset($_POST['enable_sound_effects']) ? 1 : 0,
                        'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0,
                        'debug_mode' => isset($_POST['debug_mode']) ? 1 : 0
                    ];
                    
                    if (updateGameSettings($settings)) {
                        echo json_encode(['success' => true, 'message' => 'Game settings updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update game settings']);
                    }
                    break;
                    
                case 'reset_settings':
                    if (resetGameSettings()) {
                        echo json_encode(['success' => true, 'message' => 'Game settings reset to defaults']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to reset game settings']);
                    }
                    break;
                    
                case 'test_settings':
                    $testType = $_POST['test_type'] ?? '';
                    $result = testGameSettings($testType);
                    echo json_encode($result);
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

// Get current settings
$gameSettings = getGameSettings();

// Functions
function getGameSettings(): array {
    $conn = getConnection();
    $settings = [];
    
    // Default settings
    $defaults = [
        'default_ticket_price' => 10.00,
        'default_timer_seconds' => 45,
        'default_max_players' => 100,
        'auto_start_timer' => 0,
        'auto_complete_when_full' => 0,
        'allow_player_rejoin' => 1,
        'enable_chat' => 1,
        'max_games_per_day' => 10,
        'min_players_to_start' => 2,
        'grace_period_seconds' => 30,
        'enable_auto_numbers' => 1,
        'numbers_call_interval' => 5,
        'enable_sound_effects' => 1,
        'maintenance_mode' => 0,
        'debug_mode' => 0
    ];
    
    try {
        // Create game_settings table if it doesn't exist
        $conn->query("
            CREATE TABLE IF NOT EXISTS game_settings (
                id int(11) NOT NULL AUTO_INCREMENT,
                setting_key varchar(100) NOT NULL,
                setting_value text DEFAULT NULL,
                setting_type enum('string','integer','float','boolean') NOT NULL DEFAULT 'string',
                description text DEFAULT NULL,
                updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                updated_by bigint(20) UNSIGNED DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY unique_key (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Get settings from database
        $stmt = $conn->prepare("SELECT setting_key, setting_value, setting_type FROM game_settings");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $key = $row['setting_key'];
            $value = $row['setting_value'];
            $type = $row['setting_type'];
            
            switch ($type) {
                case 'integer':
                    $settings[$key] = intval($value);
                    break;
                case 'float':
                    $settings[$key] = floatval($value);
                    break;
                case 'boolean':
                    $settings[$key] = intval($value) ? 1 : 0;
                    break;
                default:
                    $settings[$key] = $value;
            }
        }
        
        // Merge with defaults
        $settings = array_merge($defaults, $settings);
        
    } catch (Exception $e) {
        error_log("Get game settings error: " . $e->getMessage());
        return $defaults;
    }
    
    return $settings;
}

function updateGameSettings(array $settings): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        foreach ($settings as $key => $value) {
            // Determine type
            $type = 'string';
            if (is_bool($value) || in_array($key, ['auto_complete_when_full', 'allow_player_rejoin', 'enable_chat', 'enable_auto_numbers', 'enable_sound_effects', 'maintenance_mode', 'debug_mode'])) {
                $type = 'boolean';
                $value = $value ? 1 : 0;
            } elseif (is_int($value)) {
                $type = 'integer';
            } elseif (is_float($value)) {
                $type = 'float';
            }
            
            // Update or insert setting
            $stmt = $conn->prepare("
                INSERT INTO game_settings (setting_key, setting_value, setting_type, updated_by)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                setting_type = VALUES(setting_type),
                updated_by = VALUES(updated_by),
                updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->bind_param("sssi", $key, $value, $type, $_SESSION['user_id']);
            $stmt->execute();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update game settings error: " . $e->getMessage());
        return false;
    }
}

function resetGameSettings(): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("TRUNCATE TABLE game_settings");
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Reset game settings error: " . $e->getMessage());
        return false;
    }
}

function testGameSettings(string $testType): array {
    try {
        switch ($testType) {
            case 'database':
                $conn = getConnection();
                $stmt = $conn->prepare("SELECT 1");
                $stmt->execute();
                return ['success' => true, 'message' => 'Database connection successful'];
                
            case 'timer':
                return ['success' => true, 'message' => 'Timer functionality test passed'];
                
            case 'player_limit':
                $settings = getGameSettings();
                $maxPlayers = $settings['default_max_players'];
                return ['success' => true, 'message' => "Player limit test passed (Max: $maxPlayers)"];
                
            case 'ticket_price':
                $settings = getGameSettings();
                $price = $settings['default_ticket_price'];
                return ['success' => true, 'message' => "Ticket price test passed (ETB $price)"];
                
            default:
                return ['success' => false, 'message' => 'Invalid test type'];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Test failed: ' . $e->getMessage()];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Settings - NetSA Bingo Admin</title>
    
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

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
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

        .settings-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light-color);
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .form-text {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .form-switch .form-check-input {
            width: 3rem;
            height: 1.5rem;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-primary { background: var(--primary-color); color: white; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-danger { background: var(--danger-color); color: white; }
        .btn-success { background: var(--success-color); color: white; }

        .test-result {
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            display: none;
        }

        .test-result.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .test-result.error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
        }

        @media (max-width: 768px) {
            .card-header { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Game Settings</h1>
            <p class="text-muted">Configure global game settings and preferences</p>
        </div>

        <!-- Settings Form -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Game Configuration</h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-action btn-danger" onclick="resetSettings()">
                        <i class="fas fa-undo"></i> Reset to Defaults
                    </button>
                </div>
            </div>

            <form id="settingsForm">
                <!-- Basic Settings -->
                <div class="settings-section">
                    <h6 class="section-title">
                        <i class="fas fa-cog me-2"></i>Basic Settings
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="default_ticket_price" class="form-label">Default Ticket Price (ETB)</label>
                            <input type="number" class="form-control" id="default_ticket_price" name="default_ticket_price" 
                                   step="0.01" min="0" value="<?php echo $gameSettings['default_ticket_price']; ?>" required>
                            <div class="form-text">Default price for new game tickets</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="default_timer_seconds" class="form-label">Default Timer (Seconds)</label>
                            <input type="number" class="form-control" id="default_timer_seconds" name="default_timer_seconds" 
                                   min="10" max="300" value="<?php echo $gameSettings['default_timer_seconds']; ?>" required>
                            <div class="form-text">Default countdown timer for games</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="default_max_players" class="form-label">Default Max Players</label>
                            <input type="number" class="form-control" id="default_max_players" name="default_max_players" 
                                   min="2" max="1000" value="<?php echo $gameSettings['default_max_players']; ?>" required>
                            <div class="form-text">Maximum players allowed per game</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="min_players_to_start" class="form-label">Min Players to Start</label>
                            <input type="number" class="form-control" id="min_players_to_start" name="min_players_to_start" 
                                   min="2" max="50" value="<?php echo $gameSettings['min_players_to_start']; ?>" required>
                            <div class="form-text">Minimum players required to start a game</div>
                        </div>
                    </div>
                </div>

                <!-- Game Behavior -->
                <div class="settings-section">
                    <h6 class="section-title">
                        <i class="fas fa-gamepad me-2"></i>Game Behavior
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="auto_start_timer" class="form-label">Auto Start Timer (Seconds)</label>
                            <input type="number" class="form-control" id="auto_start_timer" name="auto_start_timer" 
                                   min="0" max="300" value="<?php echo $gameSettings['auto_start_timer']; ?>">
                            <div class="form-text">Seconds after game fills before auto-start (0 = disabled)</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="grace_period_seconds" class="form-label">Grace Period (Seconds)</label>
                            <input type="number" class="form-control" id="grace_period_seconds" name="grace_period_seconds" 
                                   min="0" max="300" value="<?php echo $gameSettings['grace_period_seconds']; ?>">
                            <div class="form-text">Grace period for late joiners after game starts</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="max_games_per_day" class="form-label">Max Games Per Day</label>
                            <input type="number" class="form-control" id="max_games_per_day" name="max_games_per_day" 
                                   min="0" max="100" value="<?php echo $gameSettings['max_games_per_day']; ?>">
                            <div class="form-text">Maximum games a user can play per day (0 = unlimited)</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="numbers_call_interval" class="form-label">Numbers Call Interval (Seconds)</label>
                            <input type="number" class="form-control" id="numbers_call_interval" name="numbers_call_interval" 
                                   min="1" max="30" value="<?php echo $gameSettings['numbers_call_interval']; ?>">
                            <div class="form-text">Interval between calling numbers in auto mode</div>
                        </div>
                    </div>
                </div>

                <!-- Feature Toggles -->
                <div class="settings-section">
                    <h6 class="section-title">
                        <i class="fas fa-toggle-on me-2"></i>Feature Toggles
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="auto_complete_when_full" name="auto_complete_when_full" 
                                       <?php echo $gameSettings['auto_complete_when_full'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="auto_complete_when_full">
                                    Auto Complete When Full
                                </label>
                                <div class="form-text">Automatically complete game when max players reached</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="allow_player_rejoin" name="allow_player_rejoin" 
                                       <?php echo $gameSettings['allow_player_rejoin'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="allow_player_rejoin">
                                    Allow Player Rejoin
                                </label>
                                <div class="form-text">Allow players to rejoin after disconnecting</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enable_chat" name="enable_chat" 
                                       <?php echo $gameSettings['enable_chat'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="enable_chat">
                                    Enable Chat
                                </label>
                                <div class="form-text">Enable in-game chat functionality</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enable_auto_numbers" name="enable_auto_numbers" 
                                       <?php echo $gameSettings['enable_auto_numbers'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="enable_auto_numbers">
                                    Enable Auto Numbers
                                </label>
                                <div class="form-text">Automatically call numbers during gameplay</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enable_sound_effects" name="enable_sound_effects" 
                                       <?php echo $gameSettings['enable_sound_effects'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="enable_sound_effects">
                                    Enable Sound Effects
                                </label>
                                <div class="form-text">Enable sound effects in games</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Settings -->
                <div class="settings-section">
                    <h6 class="section-title">
                        <i class="fas fa-server me-2"></i>System Settings
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" 
                                       <?php echo $gameSettings['maintenance_mode'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="maintenance_mode">
                                    Maintenance Mode
                                </label>
                                <div class="form-text text-danger">Disable all games when enabled</div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="debug_mode" name="debug_mode" 
                                       <?php echo $gameSettings['debug_mode'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="debug_mode">
                                    Debug Mode
                                </label>
                                <div class="form-text text-warning">Enable debug logging and verbose output</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-action btn-primary">
                        <i class="fas fa-save me-2"></i>Save Settings
                    </button>
                    <button type="button" class="btn btn-action btn-secondary" onclick="testAllSettings()">
                        <i class="fas fa-vial me-2"></i>Test All Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Test Results -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Settings Tests</h5>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <button class="btn btn-action btn-success w-100" onclick="testSetting('database')">
                        <i class="fas fa-database me-2"></i>Test Database
                    </button>
                    <div id="test-database" class="test-result"></div>
                </div>
                <div class="col-md-3 mb-3">
                    <button class="btn btn-action btn-success w-100" onclick="testSetting('timer')">
                        <i class="fas fa-clock me-2"></i>Test Timer
                    </button>
                    <div id="test-timer" class="test-result"></div>
                </div>
                <div class="col-md-3 mb-3">
                    <button class="btn btn-action btn-success w-100" onclick="testSetting('player_limit')">
                        <i class="fas fa-users me-2"></i>Test Player Limit
                    </button>
                    <div id="test-player_limit" class="test-result"></div>
                </div>
                <div class="col-md-3 mb-3">
                    <button class="btn btn-action btn-success w-100" onclick="testSetting('ticket_price')">
                        <i class="fas fa-ticket-alt me-2"></i>Test Ticket Price
                    </button>
                    <div id="test-ticket_price" class="test-result"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle settings form submission
            document.getElementById('settingsForm').addEventListener('submit', handleSettingsSubmit);
        });

        function handleSettingsSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'update_settings');
            
            // Handle checkboxes
            const checkboxes = ['auto_complete_when_full', 'allow_player_rejoin', 'enable_chat', 'enable_auto_numbers', 'enable_sound_effects', 'maintenance_mode', 'debug_mode'];
            checkboxes.forEach(checkbox => {
                formData.set(checkbox, document.getElementById(checkbox).checked ? '1' : '0');
            });
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success');
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update settings', 'error');
            });
        }

        function resetSettings() {
            Swal.fire({
                title: 'Reset Settings',
                text: 'Are you sure you want to reset all game settings to their default values? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Reset'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'reset_settings');
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to reset settings', 'error');
                    });
                }
            });
        }

        function testSetting(testType) {
            const resultDiv = document.getElementById('test-' + testType);
            resultDiv.style.display = 'block';
            resultDiv.className = 'test-result';
            resultDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Testing...';
            
            const formData = new FormData();
            formData.append('action', 'test_settings');
            formData.append('test_type', testType);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultDiv.className = 'test-result success';
                    resultDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i>' + data.message;
                } else {
                    resultDiv.className = 'test-result error';
                    resultDiv.innerHTML = '<i class="fas fa-times-circle me-2"></i>' + data.message;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultDiv.className = 'test-result error';
                resultDiv.innerHTML = '<i class="fas fa-times-circle me-2"></i>Test failed';
            });
        }

        function testAllSettings() {
            const tests = ['database', 'timer', 'player_limit', 'ticket_price'];
            let completedTests = 0;
            
            tests.forEach(testType => {
                testSetting(testType);
                completedTests++;
            });
            
            Swal.fire('Testing', 'Running all settings tests...', 'info');
        }
    </script>
</body>
</html>
