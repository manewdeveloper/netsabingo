<?php
/**
 * Bot Management Dashboard for PHP Telegram Bot
 * Web interface to manage your Telegram bot
 */

// Enable error display for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple authentication
session_start();
$key = $_GET['key'] ?? '';
if (!isset($_SESSION['bot_admin']) && $key !== 'netsabingo_bot_2024_secure_key') {
    if (empty($key)) {
        die('Unauthorized. Add ?key=netsabingo_bot_2024_secure_key to URL');
    }
} else {
    if ($key === 'netsabingo_bot_2024_secure_key') {
        $_SESSION['bot_admin'] = true;
    }
}

// Try to load config, but don't fail if it doesn't exist
$config_loaded = false;
if (file_exists(__DIR__ . '/config.php')) {
    try {
        require_once __DIR__ . '/config.php';
        $config_loaded = true;
    } catch (Exception $e) {
        $config_error = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Bot Management Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #00572d 0%, #1f9345 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 2em; margin-bottom: 10px; }
        .content { padding: 30px; }
        .status-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #00572d;
        }
        .status-card.running { border-left-color: #28a745; }
        .status-card.stopped { border-left-color: #dc3545; }
        .status-card.info { border-left-color: #17a2b8; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #00572d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            margin: 5px;
            transition: background 0.3s;
        }
        .btn:hover { background: #1f9345; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-info { background: #17a2b8; }
        .btn-info:hover { background: #138496; }
        .logs {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 15px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            max-height: 400px;
            overflow-y: auto;
            margin-top: 20px;
        }
        .log-line { margin: 2px 0; }
        .log-error { color: #f48771; }
        .log-success { color: #4ec9b0; }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .info-label { font-size: 12px; color: #666; margin-bottom: 5px; }
        .info-value { font-size: 18px; font-weight: bold; color: #333; }
        .webhook-info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 5px;
            padding: 15px;
            margin: 15px 0;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
        }
        .alert-success {
            background: #d4edda;
            border: 1px solid #28a745;
            color: #155724;
        }
        .alert-danger {
            background: #f8d7da;
            border: 1px solid #dc3545;
            color: #721c24;
        }
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #17a2b8;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🤖 NetSa Bingo PHP Bot Manager</h1>
            <p>Manage your Telegram bot webhook and monitor status</p>
        </div>
        
        <div class="content">
            <?php if (!$config_loaded): ?>
            <div class="alert alert-warning">
                <strong>⚠️ Config File Issue</strong><br>
                Could not load config.php. Please check:
                <ul style="margin-top: 10px; margin-left: 20px;">
                    <li>File exists: <?php echo file_exists(__DIR__ . '/config.php') ? '✅ Yes' : '❌ No'; ?></li>
                    <li>File is readable</li>
                    <li>No PHP syntax errors in config.php</li>
                </ul>
            </div>
            <?php endif; ?>
            
            <div id="status-card" class="status-card">
                <h2>Loading status...</h2>
            </div>
            
            <div style="text-align: center; margin: 20px 0;">
                <button class="btn btn-success" onclick="startBot()">▶ Start Bot</button>
                <button class="btn btn-danger" onclick="stopBot()">⏹ Stop Bot</button>
                <button class="btn" onclick="restartBot()">🔄 Restart Bot</button>
                <button class="btn" onclick="refreshStatus()">🔄 Refresh</button>
                <button class="btn btn-info" onclick="setupWebhook()">🔗 Setup Webhook</button>
                <button class="btn btn-info" onclick="checkWebhook()">🔍 Check Webhook</button>
            </div>
            
            <div id="webhook-info" class="webhook-info" style="display: none;">
                <!-- Webhook info will be loaded here -->
            </div>
            
            <div class="info-grid" id="info-grid">
                <!-- Info will be loaded here -->
            </div>
            
            <div>
                <h3>Recent Logs</h3>
                <div id="logs" class="logs">
                    Loading logs...
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const API_KEY = 'netsabingo_bot_2024_secure_key';
        
        function refreshStatus() {
            fetch(`bot_manager.php?action=status&key=${API_KEY}`)
                .then(r => {
                    if (!r.ok) {
                        throw new Error('HTTP ' + r.status);
                    }
                    return r.json();
                })
                .then(data => {
                    const card = document.getElementById('status-card');
                    const botStatus = data.php_bot || {};
                    const webhookInfo = data.webhook_info || {};
                    
                    const webhookSet = webhookInfo.ok && webhookInfo.result && webhookInfo.result.url;
                    const webhookUrl = webhookInfo.result?.url || 'Not set';
                    const pendingUpdates = webhookInfo.result?.pending_update_count || 0;
                    const lastError = webhookInfo.result?.last_error_message || null;
                    
                    const statusClass = webhookSet ? 'running' : 'stopped';
                    const statusText = webhookSet ? '🟢 Bot Webhook Active' : '🔴 Bot Webhook Not Set';
                    
                    card.className = `status-card ${statusClass}`;
                    card.innerHTML = `
                        <h2>${statusText}</h2>
                        <div style="margin-top: 15px;">
                            <h3>PHP Bot Status</h3>
                            <p>Webhook Status: ${webhookSet ? '🟢 Active' : '🔴 Not Set'}</p>
                            ${webhookUrl !== 'Not set' ? `<p>Webhook URL: <code>${escapeHtml(webhookUrl)}</code></p>` : ''}
                            ${pendingUpdates > 0 ? `<p style="color: #ff9800;">⚠️ Pending Updates: ${pendingUpdates}</p>` : ''}
                            ${lastError ? `<p class="log-error">Last Error: ${escapeHtml(lastError)}</p>` : ''}
                            ${botStatus.last_log ? `<p>Last log: ${escapeHtml(botStatus.last_log)}</p>` : ''}
                            ${botStatus.last_error ? `<p class="log-error">Last error: ${escapeHtml(botStatus.last_error)}</p>` : ''}
                        </div>
                    `;
                    
                    // Show webhook info
                    const webhookDiv = document.getElementById('webhook-info');
                    if (webhookSet) {
                        webhookDiv.style.display = 'block';
                        webhookDiv.innerHTML = `
                            <h3>📡 Webhook Information</h3>
                            <p><strong>URL:</strong> <code>${escapeHtml(webhookUrl)}</code></p>
                            <p><strong>Pending Updates:</strong> ${pendingUpdates}</p>
                            ${webhookInfo.result.last_error_date ? `
                                <p><strong>Last Error Date:</strong> ${new Date(webhookInfo.result.last_error_date * 1000).toLocaleString()}</p>
                            ` : ''}
                            ${lastError ? `
                                <div class="alert alert-danger">
                                    <strong>⚠️ Webhook Error:</strong><br>
                                    ${escapeHtml(lastError)}
                                </div>
                            ` : ''}
                        `;
                    } else {
                        webhookDiv.style.display = 'block';
                        webhookDiv.innerHTML = `
                            <div class="alert alert-warning">
                                <strong>⚠️ Webhook Not Set</strong><br>
                                Click "Setup Webhook" button to configure your bot webhook.
                            </div>
                        `;
                    }
                    
                    document.getElementById('info-grid').innerHTML = `
                        <div class="info-item">
                            <div class="info-label">Webhook Status</div>
                            <div class="info-value">${webhookSet ? 'Active' : 'Not Set'}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Pending Updates</div>
                            <div class="info-value">${pendingUpdates}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Log Size</div>
                            <div class="info-value">${(botStatus.log_size / 1024).toFixed(2)} KB</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Last Update</div>
                            <div class="info-value">${new Date().toLocaleTimeString()}</div>
                        </div>
                    `;
                })
                .catch(err => {
                    document.getElementById('status-card').innerHTML = `
                        <h2>❌ Error Loading Status</h2>
                        <p>Error: ${escapeHtml(err.message)}</p>
                        <p style="margin-top: 10px;">Check that bot_manager.php is accessible and working.</p>
                    `;
                });
            
            fetch(`bot_manager.php?action=logs&lines=50&key=${API_KEY}`)
                .then(r => {
                    if (!r.ok) {
                        throw new Error('HTTP ' + r.status);
                    }
                    return r.json();
                })
                .then(data => {
                    const logsDiv = document.getElementById('logs');
                    let html = '';
                    
                    const botLogs = data.php_bot || {};
                    
                    if (botLogs.errors && botLogs.errors.length > 0) {
                        html += '<div style="color: #f48771; margin-bottom: 10px;"><strong>❌ Errors:</strong></div>';
                        botLogs.errors.slice(-10).forEach(line => {
                            html += `<div class="log-line log-error">${escapeHtml(line)}</div>`;
                        });
                    }
                    
                    if (botLogs.output && botLogs.output.length > 0) {
                        html += '<div style="color: #4ec9b0; margin-top: 10px; margin-bottom: 10px;"><strong>📝 Output:</strong></div>';
                        botLogs.output.slice(-20).forEach(line => {
                            html += `<div class="log-line">${escapeHtml(line)}</div>`;
                        });
                    }
                    
                    logsDiv.innerHTML = html || '<div class="log-line">No logs available</div>';
                    logsDiv.scrollTop = logsDiv.scrollHeight;
                })
                .catch(err => {
                    document.getElementById('logs').innerHTML = `<div class="log-line log-error">Error loading logs: ${escapeHtml(err.message)}</div>`;
                });
        }
        
        function startBot() {
            if (!confirm('Start the bot? (This will verify webhook is set)')) return;
            fetch(`bot_manager.php?action=start&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error + (data.action_required ? '\n\nPlease setup webhook first!' : ''));
                        if (data.action_required === 'setup_webhook') {
                            if (confirm('Would you like to setup webhook now?')) {
                                setupWebhook();
                            }
                        }
                    } else {
                        alert(data.message || 'Bot started successfully!');
                    }
                    refreshStatus();
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                });
        }
        
        function stopBot() {
            if (!confirm('Stop bot tracking? (Webhook will remain active on Telegram)')) return;
            fetch(`bot_manager.php?action=stop&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error || 'Bot stopped');
                    refreshStatus();
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                });
        }
        
        function restartBot() {
            if (!confirm('Restart the bot?')) return;
            fetch(`bot_manager.php?action=restart&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error || 'Bot restarted');
                    refreshStatus();
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                });
        }
        
        function setupWebhook() {
            if (!confirm('Setup Telegram webhook? This will configure Telegram to send updates to your server.')) return;
            fetch(`bot_manager.php?action=webhook_setup&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error + '\n\n' + (data.telegram_response || ''));
                    } else {
                        alert('Success: ' + data.message + '\n\nWebhook URL: ' + data.webhook_url);
                    }
                    refreshStatus();
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                });
        }
        
        function checkWebhook() {
            fetch(`bot_manager.php?action=webhook_info&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    if (data.ok) {
                        const info = data.result;
                        let message = 'Webhook Information:\n\n';
                        message += 'URL: ' + (info.url || 'Not set') + '\n';
                        message += 'Pending Updates: ' + (info.pending_update_count || 0) + '\n';
                        if (info.last_error_message) {
                            message += '\nLast Error: ' + info.last_error_message + '\n';
                            message += 'Error Date: ' + new Date(info.last_error_date * 1000).toLocaleString();
                        } else {
                            message += '\n✅ No errors';
                        }
                        alert(message);
                    } else {
                        alert('Error getting webhook info');
                    }
                    refreshStatus();
                })
                .catch(err => {
                    alert('Error: ' + err.message);
                });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Auto-refresh every 10 seconds
        setInterval(refreshStatus, 10000);
        
        // Initial load
        refreshStatus();
    </script>
</body>
</html>
