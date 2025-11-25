<?php
/**
 * Keep Bot Alive - Cron Endpoint
 * Call this via Plesk Task Scheduler every 5 minutes
 * URL: https://netsabingo.et/api/keep_bot_alive.php
 */

header('Content-Type: application/json');

$bot_dir = __DIR__ . '/../telegram_bot_python';
$admin_bot_dir = __DIR__ . '/../telegram_bot_admin';

// Find which script files exist (priority order)
$main_scripts = [
    'main_minimal.py',
    'main_final.py',
    'main_ultra_simple.py',
    'main_no_types.py',
    'main_standalone_v13.py',
    'main_v13_simple.py',
    'main_v13_compatible.py',
    'main.py'
];

$admin_scripts = [
    'admin_main_minimal.py',
    'admin_main_final.py',
    'admin_main_ultra_simple.py',
    'admin_main_no_types.py',
    'admin_main_standalone_v13.py',
    'admin_main_v13_simple.py',
    'admin_main_v13.py',
    'admin_main.py'
];

$main_script = null;
foreach ($main_scripts as $script) {
    if (file_exists($bot_dir . '/' . $script)) {
        $main_script = $script;
        break;
    }
}

$admin_script = null;
foreach ($admin_scripts as $script) {
    if (file_exists($admin_bot_dir . '/' . $script)) {
        $admin_script = $script;
        break;
    }
}

// Check if main bot is running
$main_pid_file = $bot_dir . '/bot.pid';
$main_running = false;
$main_pid = null;

if (file_exists($main_pid_file)) {
    $main_pid = trim(file_get_contents($main_pid_file));
    if ($main_pid) {
        exec("ps -p $main_pid 2>/dev/null", $output);
        $main_running = count($output) > 1;
    }
}

// Check for any Python process running the main bot script
if (!$main_running && $main_script) {
    exec("pgrep -f 'python.*$main_script' 2>/dev/null", $output);
    if (!empty($output)) {
        $main_running = true;
        $main_pid = $output[0];
        file_put_contents($main_pid_file, $main_pid);
    }
}

// Check if admin bot is running
$admin_pid_file = $admin_bot_dir . '/admin_bot.pid';
$admin_running = false;
$admin_pid = null;

if (file_exists($admin_pid_file)) {
    $admin_pid = trim(file_get_contents($admin_pid_file));
    if ($admin_pid) {
        exec("ps -p $admin_pid 2>/dev/null", $output);
        $admin_running = count($output) > 1;
    }
}

// Check for any Python process running the admin bot script
if (!$admin_running && $admin_script) {
    exec("pgrep -f 'python.*$admin_script' 2>/dev/null", $output);
    if (!empty($output)) {
        $admin_running = true;
        $admin_pid = $output[0];
        file_put_contents($admin_pid_file, $admin_pid);
    }
}

// Find Python command
function findPythonCmd() {
    $python_versions = ['python3', 'python', 'python3.9', 'python3.8', 'python3.7'];
    foreach ($python_versions as $cmd) {
        exec("which $cmd 2>/dev/null", $output, $return);
        if ($return === 0 && !empty($output)) {
            return $cmd;
        }
    }
    return 'python3'; // fallback
}

$python_cmd = findPythonCmd();

$result = [
    'running' => false,
    'main_bot' => [
        'running' => $main_running,
        'pid' => $main_pid,
        'last_log' => '',
        'last_error' => '',
        'log_size' => 0,
        'error_size' => 0
    ],
    'admin_bot' => [
        'running' => $admin_running,
        'pid' => $admin_pid,
        'last_log' => '',
        'last_error' => '',
        'log_size' => 0,
        'error_size' => 0
    ]
];

// Get error logs
if (file_exists($bot_dir . '/bot_error.log')) {
    $error_log = file($bot_dir . '/bot_error.log');
    if (!empty($error_log)) {
        $result['main_bot']['last_error'] = trim(end($error_log));
        $result['main_bot']['error_size'] = filesize($bot_dir . '/bot_error.log');
    }
}

if (file_exists($admin_bot_dir . '/admin_bot_error.log')) {
    $error_log = file($admin_bot_dir . '/admin_bot_error.log');
    if (!empty($error_log)) {
        $result['admin_bot']['last_error'] = trim(end($error_log));
        $result['admin_bot']['error_size'] = filesize($admin_bot_dir . '/admin_bot_error.log');
    }
}

// Find Python command
function findPythonCmd() {
    $python_versions = ['python3', 'python', 'python3.9', 'python3.8', 'python3.7', 'python3.6'];
    foreach ($python_versions as $cmd) {
        exec("which $cmd 2>/dev/null", $output, $return);
        if ($return === 0 && !empty($output)) {
            return $cmd;
        }
    }
    return 'python3'; // fallback
}

$python_cmd = findPythonCmd();

// Start main bot if not running
if (!$main_running && $main_script) {
    $command = "cd " . escapeshellarg($bot_dir) . " && nohup $python_cmd $main_script >> bot.log 2>> bot_error.log &";
    exec($command, $output, $return_var);
    sleep(3);
    
    exec("pgrep -f 'python.*$main_script' 2>/dev/null", $output);
    if (!empty($output)) {
        $main_pid = $output[0];
        file_put_contents($main_pid_file, $main_pid);
        $result['main_bot']['running'] = true;
        $result['main_bot']['pid'] = $main_pid;
    }
}

// Start admin bot if not running
if (!$admin_running && $admin_script) {
    $command = "cd " . escapeshellarg($admin_bot_dir) . " && PYTHONPATH=\$HOME/.local/lib/python3.6/site-packages:\$PYTHONPATH nohup $python_cmd $admin_script >> admin_bot.log 2>> admin_bot_error.log &";
    exec($command, $output, $return_var);
    sleep(3);
    
    exec("pgrep -f 'python.*$admin_script' 2>/dev/null", $output);
    if (!empty($output)) {
        $admin_pid = $output[0];
        file_put_contents($admin_pid_file, $admin_pid);
        $result['admin_bot']['running'] = true;
        $result['admin_bot']['pid'] = $admin_pid;
    }
}

$result['running'] = $result['main_bot']['running'] || $result['admin_bot']['running'];

echo json_encode($result, JSON_PRETTY_PRINT);

