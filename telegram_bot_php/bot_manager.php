<?php
/**
 * Bot Manager API
 * Handles bot operations: start, stop, restart, status, logs
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display, but log

// Try to load config, but don't fail if it has errors
$config_loaded = false;
if (file_exists(__DIR__ . '/config.php')) {
    try {
        require_once __DIR__ . '/config.php';
        $config_loaded = true;
    } catch (Exception $e) {
        error_log("Config load error: " . $e->getMessage());
    } catch (Error $e) {
        error_log("Config PHP error: " . $e->getMessage());
    }
}

// Simple authentication
$key = $_GET['key'] ?? '';
if ($key !== 'netsabingo_bot_2024_secure_key') {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? 'status';
$bot_dir = __DIR__;
$log_file = $bot_dir . '/bot.log';
$error_log_file = $bot_dir . '/bot_error.log';
$pid_file = $bot_dir . '/bot.pid';

function getBotStatus() {
    global $pid_file, $log_file, $error_log_file;
    
    $running = false;
    $pid = null;
    $last_log = null;
    $last_error = null;
    $log_size = 0;
    
    // Check if PID file exists and process is running
    if (file_exists($pid_file)) {
        $pid = trim(file_get_contents($pid_file));
        if ($pid && is_numeric($pid)) {
            // Check if process is actually running (Linux/Unix)
            if (function_exists('posix_kill')) {
                $running = posix_kill($pid, 0);
            } else {
                // Windows or no posix - check if file exists and is recent
                $running = file_exists($pid_file) && (time() - filemtime($pid_file) < 300);
            }
        }
    }
    
    // Get last log entries
    if (file_exists($log_file)) {
        $log_size = filesize($log_file);
        $lines = file($log_file);
        if ($lines) {
            $last_log = trim(end($lines));
        }
    }
    
    // Get last error
    if (file_exists($error_log_file)) {
        $error_lines = file($error_log_file);
        if ($error_lines) {
            $last_error = trim(end($error_lines));
        }
    }
    
    return [
        'running' => $running,
        'pid' => $pid,
        'last_log' => $last_log,
        'last_error' => $last_error,
        'log_size' => $log_size
    ];
}

function getLogs($lines = 50) {
    global $log_file, $error_log_file;
    
    $output = [];
    $errors = [];
    
    if (file_exists($log_file)) {
        $all_lines = file($log_file);
        if ($all_lines) {
            $output = array_map('trim', array_slice($all_lines, -$lines));
        }
    }
    
    if (file_exists($error_log_file)) {
        $all_errors = file($error_log_file);
        if ($all_errors) {
            $errors = array_map('trim', array_slice($all_errors, -$lines));
        }
    }
    
    return [
        'output' => $output,
        'errors' => $errors
    ];
}

function startBot() {
    global $bot_dir, $pid_file, $log_file, $error_log_file;
    
    $status = getBotStatus();
    if ($status['running']) {
        return ['error' => 'Bot is already running (PID: ' . $status['pid'] . ')'];
    }
    
    // For webhook-based bot, we don't need to start a process
    // But we can verify webhook is set
    $webhook_url = WEBSITE_URL . '/telegram_bot_php/bot_simple.php';
    
    // Check webhook
    $check_url = "https://api.telegram.org/bot" . BOT_TOKEN . "/getWebhookInfo";
    $ch = curl_init($check_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $webhook_info = json_decode($response, true);
    $webhook_set = false;
    $webhook_url_set = '';
    
    if ($webhook_info && $webhook_info['ok']) {
        $webhook_set = !empty($webhook_info['result']['url']);
        $webhook_url_set = $webhook_info['result']['url'] ?? '';
    }
    
    if (!$webhook_set) {
        return [
            'error' => 'Webhook not set. Please setup webhook first.',
            'webhook_url' => $webhook_url,
            'action_required' => 'setup_webhook'
        ];
    }
    
    // Log that bot is "started" (webhook is active)
    $log_entry = date('Y-m-d H:i:s') . " - Bot webhook is active. URL: " . $webhook_url_set . "\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // Create PID file with timestamp (for tracking)
    file_put_contents($pid_file, time());
    
    return [
        'message' => 'Bot webhook is active and ready to receive updates!',
        'webhook_url' => $webhook_url_set,
        'status' => getBotStatus()
    ];
}

function stopBot() {
    global $pid_file, $log_file;
    
    $status = getBotStatus();
    
    // For webhook, we just remove the PID file and log
    if (file_exists($pid_file)) {
        unlink($pid_file);
    }
    
    $log_entry = date('Y-m-d H:i:s') . " - Bot webhook stopped (webhook still active, but tracking stopped)\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    return [
        'message' => 'Bot tracking stopped. Webhook is still active on Telegram.',
        'note' => 'To fully stop, you need to delete webhook via Telegram API'
    ];
}

function restartBot() {
    stopBot();
    sleep(1);
    return startBot();
}

function setupWebhook() {
    global $log_file;
    
    // Get constants if config loaded, otherwise use defaults
    $website_url = defined('WEBSITE_URL') ? WEBSITE_URL : 'https://www.netsabingo.et';
    $bot_token = defined('BOT_TOKEN') ? BOT_TOKEN : '';
    
    if (empty($bot_token)) {
        return [
            'error' => 'BOT_TOKEN not defined in config.php'
        ];
    }
    
    $webhook_url = $website_url . '/telegram_bot_php/bot_simple.php';
    
    $url = "https://api.telegram.org/bot" . $bot_token . "/setWebhook";
    $data = [
        'url' => $webhook_url,
        'allowed_updates' => json_encode(['message', 'callback_query'])
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    $log_entry = date('Y-m-d H:i:s') . " - Webhook setup attempted. URL: " . $webhook_url . "\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    if ($result && $result['ok']) {
        return [
            'message' => 'Webhook set successfully!',
            'webhook_url' => $webhook_url,
            'telegram_response' => $result['description']
        ];
    } else {
        return [
            'error' => 'Failed to set webhook',
            'telegram_response' => $result['description'] ?? 'Unknown error',
            'http_code' => $http_code
        ];
    }
}

function getWebhookInfo() {
    $bot_token = defined('BOT_TOKEN') ? BOT_TOKEN : '';
    
    if (empty($bot_token)) {
        return ['ok' => false, 'description' => 'BOT_TOKEN not defined'];
    }
    
    $url = "https://api.telegram.org/bot" . $bot_token . "/getWebhookInfo";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

// Handle actions
switch ($action) {
    case 'status':
        echo json_encode([
            'php_bot' => getBotStatus(),
            'webhook_info' => getWebhookInfo()
        ]);
        break;
        
    case 'logs':
        $lines = intval($_GET['lines'] ?? 50);
        echo json_encode([
            'php_bot' => getLogs($lines)
        ]);
        break;
        
    case 'start':
        echo json_encode(startBot());
        break;
        
    case 'stop':
        echo json_encode(stopBot());
        break;
        
    case 'restart':
        echo json_encode(restartBot());
        break;
        
    case 'webhook_setup':
        echo json_encode(setupWebhook());
        break;
        
    case 'webhook_info':
        echo json_encode(getWebhookInfo());
        break;
        
    default:
        echo json_encode(['error' => 'Unknown action']);
        break;
}


