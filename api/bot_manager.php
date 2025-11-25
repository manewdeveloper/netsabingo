<?php
/**
 * Bot Manager API
 * Manages the Python Telegram bot via HTTP requests
 * Works without SSH access
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Security: Only allow from localhost or with API key
$api_key = $_GET['key'] ?? $_POST['key'] ?? '';
$valid_key = 'netsabingo_bot_2024_secure_key'; // Change this!

// Allow localhost without key, require key for external
$remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
$server_addr = $_SERVER['SERVER_ADDR'] ?? '';

// Check if it's localhost (127.0.0.1, ::1, or same as server)
$is_localhost = in_array($remote_addr, ['127.0.0.1', '::1', 'localhost']) || 
                $remote_addr === $server_addr ||
                strpos($remote_addr, '127.') === 0 ||
                empty($remote_addr); // Allow if REMOTE_ADDR is empty (some servers)

// For status action, be more lenient - allow without key for status checks
$action = $_GET['action'] ?? $_POST['action'] ?? 'status';
$is_status_action = ($action === 'status' || $action === 'logs');

// Only require key for non-localhost AND non-status actions
if (!$is_localhost && !$is_status_action && $api_key !== $valid_key) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'status';

switch ($action) {
    case 'start':
        startBot();
        break;
    case 'stop':
        stopBot();
        break;
    case 'restart':
        restartBot();
        break;
    case 'status':
        getBotStatus();
        break;
    case 'logs':
        getBotLogs();
        break;
    case 'webhook_setup':
        setupWebhook();
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}

/**
 * Start the bot(s)
 */
function startBot() {
    $main_bot_dir = __DIR__ . '/../telegram_bot_python';
    $admin_bot_dir = __DIR__ . '/../telegram_bot_admin';
    
    $results = [
        'main_bot' => ['started' => false, 'pid' => null, 'error' => null],
        'admin_bot' => ['started' => false, 'pid' => null, 'error' => null]
    ];
    
    // Start Main Bot (telegram_bot_python)
    $main_py = $main_bot_dir . '/main.py';
    if (file_exists($main_py)) {
        // Check if already running
        $main_pid = getBotPID('main');
        if ($main_pid && isProcessRunning($main_pid)) {
            $results['main_bot'] = [
                'started' => true,
                'pid' => $main_pid,
                'message' => 'Already running'
            ];
            } else {
                // Find Python command
                $python_cmd = findPythonCommand();
                if (!$python_cmd) {
                    $results['main_bot']['error'] = 'Python not found. Please install Python 3.7+';
                } else {
                    // Try MINIMAL version first (uses exec to bypass typing)
                    $minimal = $main_bot_dir . '/main_minimal.py';
                    $final = $main_bot_dir . '/main_final.py';
                    $ultra_simple = $main_bot_dir . '/main_ultra_simple.py';
                    $no_types = $main_bot_dir . '/main_no_types.py';
                    $standalone = $main_bot_dir . '/main_standalone_v13.py';
                    $v13_simple = $main_bot_dir . '/main_v13_simple.py';
                    $v13_compatible = $main_bot_dir . '/main_v13_compatible.py';
                    
                    if (file_exists($minimal)) {
                        $script_to_run = 'main_minimal.py';
                    } elseif (file_exists($final)) {
                        $script_to_run = 'main_final.py';
                    } elseif (file_exists($ultra_simple)) {
                        $script_to_run = 'main_ultra_simple.py';
                    } elseif (file_exists($no_types)) {
                        $script_to_run = 'main_no_types.py';
                    } elseif (file_exists($standalone)) {
                        $script_to_run = 'main_standalone_v13.py';
                    } elseif (file_exists($v13_simple)) {
                        $script_to_run = 'main_v13_simple.py';
                    } elseif (file_exists($v13_compatible)) {
                        $script_to_run = 'main_v13_compatible.py';
                    } else {
                        $script_to_run = 'main.py';
                    }
                    
                    // Start main bot
                    $command = "cd " . escapeshellarg($main_bot_dir) . " && nohup $python_cmd $script_to_run >> bot.log 2>> bot_error.log &";
                    exec($command, $output, $return_var);
                    sleep(3);
                
                $main_pid = getBotPID('main');
                if ($main_pid && isProcessRunning($main_pid)) {
                    // Save PID
                    file_put_contents($main_bot_dir . '/bot.pid', $main_pid);
                    $results['main_bot'] = [
                        'started' => true,
                        'pid' => $main_pid,
                        'message' => 'Started successfully'
                    ];
                } else {
                    // Check error log for details
                    $error_log = $main_bot_dir . '/bot_error.log';
                    $error_msg = 'Failed to start. Check logs.';
                    if (file_exists($error_log)) {
                        $error_lines = file($error_log);
                        $last_error = trim(end($error_lines) ?: '');
                        if (!empty($last_error)) {
                            $error_msg = substr($last_error, 0, 100);
                        }
                    }
                    $results['main_bot']['error'] = $error_msg;
                }
            }
        }
    } else {
        $results['main_bot']['error'] = 'main.py not found';
    }
    
    // Start Admin Bot (telegram_bot_admin)
    $admin_py = $admin_bot_dir . '/admin_main.py';
    if (file_exists($admin_py)) {
        // Check if already running
        $admin_pid = getBotPID('admin');
        if ($admin_pid && isProcessRunning($admin_pid)) {
            $results['admin_bot'] = [
                'started' => true,
                'pid' => $admin_pid,
                'message' => 'Already running'
            ];
            } else {
                // Try MINIMAL version first (uses exec to bypass typing)
                $minimal_admin = $admin_bot_dir . '/admin_main_minimal.py';
                $final_admin = $admin_bot_dir . '/admin_main_final.py';
                $ultra_simple_admin = $admin_bot_dir . '/admin_main_ultra_simple.py';
                $no_types_admin = $admin_bot_dir . '/admin_main_no_types.py';
                $standalone_admin = $admin_bot_dir . '/admin_main_standalone_v13.py';
                $v13_simple_admin = $admin_bot_dir . '/admin_main_v13_simple.py';
                $v13_admin = $admin_bot_dir . '/admin_main_v13.py';
                
                if (file_exists($minimal_admin)) {
                    $admin_script_to_run = 'admin_main_minimal.py';
                } elseif (file_exists($final_admin)) {
                    $admin_script_to_run = 'admin_main_final.py';
                } elseif (file_exists($ultra_simple_admin)) {
                    $admin_script_to_run = 'admin_main_ultra_simple.py';
                } elseif (file_exists($no_types_admin)) {
                    $admin_script_to_run = 'admin_main_no_types.py';
                } elseif (file_exists($standalone_admin)) {
                    $admin_script_to_run = 'admin_main_standalone_v13.py';
                } elseif (file_exists($v13_simple_admin)) {
                    $admin_script_to_run = 'admin_main_v13_simple.py';
                } elseif (file_exists($v13_admin)) {
                    $admin_script_to_run = 'admin_main_v13.py';
                } else {
                    $admin_script_to_run = 'admin_main.py';
                }
                
                // Find Python command
                $python_cmd = findPythonCommand();
                if (!$python_cmd) {
                    $results['admin_bot']['error'] = 'Python not found. Please install Python 3.7+';
                } else {
                    // Start admin bot using the selected script
                    $command = "cd " . escapeshellarg($admin_bot_dir) . " && PYTHONPATH=\$HOME/.local/lib/python3.6/site-packages:\$PYTHONPATH nohup $python_cmd $admin_script_to_run >> admin_bot.log 2>> admin_bot_error.log &";
                    exec($command, $output, $return_var);
                    sleep(3);
                
                $admin_pid = getBotPID('admin');
                if ($admin_pid && isProcessRunning($admin_pid)) {
                    // Save PID
                    file_put_contents($admin_bot_dir . '/admin_bot.pid', $admin_pid);
                    $results['admin_bot'] = [
                        'started' => true,
                        'pid' => $admin_pid,
                        'message' => 'Started successfully'
                    ];
                } else {
                    // Check error log for details
                    $error_log = $admin_bot_dir . '/admin_bot_error.log';
                    $error_msg = 'Failed to start. Check logs.';
                    if (file_exists($error_log)) {
                        $error_lines = file($error_log);
                        $last_error = trim(end($error_lines) ?: '');
                        if (!empty($last_error)) {
                            $error_msg = substr($last_error, 0, 100);
                        }
                    }
                    $results['admin_bot']['error'] = $error_msg;
                }
            }
        }
    } else {
        $results['admin_bot']['error'] = 'admin_main.py not found';
    }
    
    // Prepare response
    $all_started = $results['main_bot']['started'] && $results['admin_bot']['started'];
    $any_started = $results['main_bot']['started'] || $results['admin_bot']['started'];
    
    echo json_encode([
        'success' => $all_started,
        'message' => $all_started ? 'Both bots started successfully' : 
                    ($any_started ? 'One or more bots started' : 'Failed to start bots'),
        'results' => $results
    ]);
}

/**
 * Stop the bot(s)
 */
function stopBot() {
    $main_bot_dir = __DIR__ . '/../telegram_bot_python';
    $admin_bot_dir = __DIR__ . '/../telegram_bot_admin';
    
    $results = [
        'main_bot' => ['stopped' => false, 'message' => ''],
        'admin_bot' => ['stopped' => false, 'message' => '']
    ];
    
    // Stop Main Bot
    $main_pid = getBotPID('main');
    if ($main_pid && isProcessRunning($main_pid)) {
        exec("kill $main_pid 2>/dev/null");
        sleep(2);
        if (isProcessRunning($main_pid)) {
            exec("kill -9 $main_pid 2>/dev/null");
        }
        $pid_file = $main_bot_dir . '/bot.pid';
        if (file_exists($pid_file)) {
            unlink($pid_file);
        }
        $results['main_bot'] = ['stopped' => true, 'message' => 'Stopped'];
    } else {
        $results['main_bot'] = ['stopped' => true, 'message' => 'Was not running'];
    }
    
    // Stop Admin Bot
    $admin_pid = getBotPID('admin');
    if ($admin_pid && isProcessRunning($admin_pid)) {
        exec("kill $admin_pid 2>/dev/null");
        sleep(2);
        if (isProcessRunning($admin_pid)) {
            exec("kill -9 $admin_pid 2>/dev/null");
        }
        $pid_file = $admin_bot_dir . '/admin_bot.pid';
        if (file_exists($pid_file)) {
            unlink($pid_file);
        }
        $results['admin_bot'] = ['stopped' => true, 'message' => 'Stopped'];
    } else {
        $results['admin_bot'] = ['stopped' => true, 'message' => 'Was not running'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Bots stopped',
        'results' => $results
    ]);
}

/**
 * Restart the bot
 */
function restartBot() {
    stopBot();
    sleep(2);
    startBot();
}

/**
 * Get bot status
 */
function getBotStatus() {
    $main_bot_dir = __DIR__ . '/../telegram_bot_python';
    $admin_bot_dir = __DIR__ . '/../telegram_bot_admin';
    
    // Main Bot Status
    $main_pid = getBotPID('main');
    $main_running = $main_pid && isProcessRunning($main_pid);
    $main_log_file = $main_bot_dir . '/bot.log';
    $main_error_file = $main_bot_dir . '/bot_error.log';
    
    $main_last_log = '';
    $main_last_error = '';
    
    if (file_exists($main_log_file)) {
        $lines = file($main_log_file);
        $main_last_log = trim(end($lines) ?: '');
    }
    
    if (file_exists($main_error_file)) {
        $lines = file($main_error_file);
        $main_last_error = trim(end($lines) ?: '');
    }
    
    // Admin Bot Status
    $admin_pid = getBotPID('admin');
    $admin_running = $admin_pid && isProcessRunning($admin_pid);
    $admin_log_file = $admin_bot_dir . '/admin_bot.log';
    $admin_error_file = $admin_bot_dir . '/admin_bot_error.log';
    
    $admin_last_log = '';
    $admin_last_error = '';
    
    if (file_exists($admin_log_file)) {
        $lines = file($admin_log_file);
        $admin_last_log = trim(end($lines) ?: '');
    }
    
    if (file_exists($admin_error_file)) {
        $lines = file($admin_error_file);
        $admin_last_error = trim(end($lines) ?: '');
    }
    
    echo json_encode([
        'running' => $main_running || $admin_running,
        'main_bot' => [
            'running' => $main_running,
            'pid' => $main_pid,
            'last_log' => $main_last_log,
            'last_error' => $main_last_error,
            'log_size' => file_exists($main_log_file) ? filesize($main_log_file) : 0,
            'error_size' => file_exists($main_error_file) ? filesize($main_error_file) : 0
        ],
        'admin_bot' => [
            'running' => $admin_running,
            'pid' => $admin_pid,
            'last_log' => $admin_last_log,
            'last_error' => $admin_last_error,
            'log_size' => file_exists($admin_log_file) ? filesize($admin_log_file) : 0,
            'error_size' => file_exists($admin_error_file) ? filesize($admin_error_file) : 0
        ]
    ]);
}

/**
 * Get bot logs
 */
function getBotLogs() {
    $main_bot_dir = __DIR__ . '/../telegram_bot_python';
    $admin_bot_dir = __DIR__ . '/../telegram_bot_admin';
    $lines = (int)($_GET['lines'] ?? 50);
    
    $logs = [
        'main_bot' => ['output' => [], 'errors' => []],
        'admin_bot' => ['output' => [], 'errors' => []]
    ];
    
    // Main Bot Logs
    $main_log_file = $main_bot_dir . '/bot.log';
    $main_error_file = $main_bot_dir . '/bot_error.log';
    
    if (file_exists($main_log_file)) {
        $log_lines = file($main_log_file);
        $logs['main_bot']['output'] = array_slice($log_lines, -$lines);
    }
    
    if (file_exists($main_error_file)) {
        $error_lines = file($main_error_file);
        $logs['main_bot']['errors'] = array_slice($error_lines, -$lines);
    }
    
    // Admin Bot Logs
    $admin_log_file = $admin_bot_dir . '/admin_bot.log';
    $admin_error_file = $admin_bot_dir . '/admin_bot_error.log';
    
    if (file_exists($admin_log_file)) {
        $log_lines = file($admin_log_file);
        $logs['admin_bot']['output'] = array_slice($log_lines, -$lines);
    }
    
    if (file_exists($admin_error_file)) {
        $error_lines = file($admin_error_file);
        $logs['admin_bot']['errors'] = array_slice($error_lines, -$lines);
    }
    
    echo json_encode($logs);
}

/**
 * Setup Telegram webhook
 */
function setupWebhook() {
    require_once __DIR__ . '/../config/telegram_auth.php';
    
    $bot_token = defined('TELEGRAM_BOT_TOKEN') ? TELEGRAM_BOT_TOKEN : '';
    if (empty($bot_token)) {
        echo json_encode([
            'success' => false,
            'error' => 'Bot token not configured'
        ]);
        return;
    }
    
    $domain = $_SERVER['HTTP_HOST'] ?? 'netsabingo.et';
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $webhook_url = $protocol . '://' . $domain . '/telegram_bot.php';
    
    $url = "https://api.telegram.org/bot{$bot_token}/setWebhook";
    $data = ['url' => $webhook_url];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if ($result && $result['ok']) {
        echo json_encode([
            'success' => true,
            'message' => 'Webhook set successfully',
            'webhook_url' => $webhook_url
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => $result['description'] ?? 'Failed to set webhook',
            'response' => $response
        ]);
    }
}

/**
 * Get bot process ID
 */
function getBotPID($bot_type = 'main') {
    if ($bot_type === 'main') {
        $pid_file = __DIR__ . '/../telegram_bot_python/bot.pid';
        $process_pattern = 'python.*main.py';
    } else {
        $pid_file = __DIR__ . '/../telegram_bot_admin/admin_bot.pid';
        $process_pattern = 'python.*admin_main.py';
    }
    
    if (file_exists($pid_file)) {
        $pid = trim(file_get_contents($pid_file));
        if ($pid && isProcessRunning($pid)) {
            return $pid ?: null;
        }
    }
    
    // Try to find by process name
    exec("pgrep -f '$process_pattern'", $output);
    return !empty($output) ? (int)$output[0] : null;
}

/**
 * Check if process is running
 */
function isProcessRunning($pid) {
    if (!$pid) return false;
    
    // Check if process exists
    exec("ps -p $pid 2>/dev/null", $output);
    return count($output) > 1;
}

/**
 * Find Python command
 */
function findPythonCommand() {
    $python_versions = ['python3', 'python', 'python3.9', 'python3.8', 'python3.7'];
    
    foreach ($python_versions as $cmd) {
        exec("which $cmd 2>/dev/null", $output, $return);
        if ($return === 0 && !empty($output)) {
            return $cmd;
        }
    }
    
    return null;
}

