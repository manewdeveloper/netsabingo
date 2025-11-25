<?php
/**
 * Bot Management Dashboard
 * Web interface to manage your Telegram bot
 * URL: https://netsabingo.et/api/bot_dashboard.php
 */

require_once __DIR__ . '/../config/database.php';

// Simple authentication (you can enhance this)
session_start();
if (!isset($_SESSION['bot_admin']) && !isset($_GET['key'])) {
    $key = $_GET['key'] ?? '';
    if ($key === 'netsabingo_bot_2024_secure_key') {
        $_SESSION['bot_admin'] = true;
    } else {
        die('Unauthorized. Add ?key=your_key to URL');
    }
}

// Don't include bot_manager.php here - it outputs JSON
// We'll call it via AJAX instead

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bot Management Dashboard</title>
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🤖 NetSa Bingo Bot Manager</h1>
            <p>Manage your Telegram bot without SSH access</p>
        </div>
        
        <div class="content">
            <div id="status-card" class="status-card">
                <h2>Loading status...</h2>
            </div>
            
            <div style="text-align: center; margin: 20px 0;">
                <button class="btn btn-success" onclick="startBot()">▶ Start Bot</button>
                <button class="btn btn-danger" onclick="stopBot()">⏹ Stop Bot</button>
                <button class="btn" onclick="restartBot()">🔄 Restart Bot</button>
                <button class="btn" onclick="refreshStatus()">🔄 Refresh</button>
                <button class="btn" onclick="setupWebhook()">🔗 Setup Webhook</button>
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
        function refreshStatus() {
            fetch('bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    const card = document.getElementById('status-card');
                    const mainBot = data.main_bot || {};
                    const adminBot = data.admin_bot || {};
                    const bothRunning = mainBot.running && adminBot.running;
                    const anyRunning = mainBot.running || adminBot.running;
                    
                    const statusClass = bothRunning ? 'running' : (anyRunning ? 'info' : 'stopped');
                    const statusText = bothRunning ? '🟢 Both Bots Running' : 
                                     (mainBot.running ? '🟡 Main Bot Running' : 
                                     (adminBot.running ? '🟡 Admin Bot Running' : '🔴 Both Bots Stopped'));
                    
                    card.className = `status-card ${statusClass}`;
                    card.innerHTML = `
                        <h2>${statusText}</h2>
                        <div style="margin-top: 15px;">
                            <h3>Main Bot (telegram_bot_python)</h3>
                            <p>Status: ${mainBot.running ? '🟢 Running' : '🔴 Stopped'}</p>
                            ${mainBot.pid ? `<p>PID: ${mainBot.pid}</p>` : ''}
                            ${mainBot.last_log ? `<p>Last log: ${mainBot.last_log}</p>` : ''}
                            ${mainBot.last_error ? `
                                <p class="log-error">Last error: ${escapeHtml(mainBot.last_error)}</p>
                                ${mainBot.last_error.includes('__dict__ slot') || mainBot.last_error.includes('TypeError') ? `
                                    <div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 10px;">
                                        <strong>⚠️ Python 3.6 Typing Error Detected</strong><br>
                                        The bot is trying to use <code>main_final.py</code> which patches the typing module.<br>
                                        If this error persists, the typing patch may need adjustment.
                                    </div>
                                ` : ''}
                            ` : ''}
                        </div>
                        <div style="margin-top: 15px;">
                            <h3>Admin Bot (telegram_bot_admin)</h3>
                            <p>Status: ${adminBot.running ? '🟢 Running' : '🔴 Stopped'}</p>
                            ${adminBot.pid ? `<p>PID: ${adminBot.pid}</p>` : ''}
                            ${adminBot.last_log ? `<p>Last log: ${adminBot.last_log}</p>` : ''}
                            ${adminBot.last_error ? `
                                <p class="log-error">Last error: ${escapeHtml(adminBot.last_error)}</p>
                                ${adminBot.last_error.includes('__dict__ slot') || adminBot.last_error.includes('TypeError') ? `
                                    <div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 10px;">
                                        <strong>⚠️ Python 3.6 Typing Error Detected</strong><br>
                                        The bot is trying to use <code>admin_main_final.py</code> which patches the typing module.<br>
                                        If this error persists, the typing patch may need adjustment.
                                    </div>
                                ` : ''}
                            ` : ''}
                        </div>
                    `;
                    
                    document.getElementById('info-grid').innerHTML = `
                        <div class="info-item">
                            <div class="info-label">Main Bot Status</div>
                            <div class="info-value">${mainBot.running ? 'Running' : 'Stopped'}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Main Bot PID</div>
                            <div class="info-value">${mainBot.pid || 'N/A'}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Admin Bot Status</div>
                            <div class="info-value">${adminBot.running ? 'Running' : 'Stopped'}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Admin Bot PID</div>
                            <div class="info-value">${adminBot.pid || 'N/A'}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Main Bot Log Size</div>
                            <div class="info-value">${(mainBot.log_size / 1024).toFixed(2)} KB</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Admin Bot Log Size</div>
                            <div class="info-value">${(adminBot.log_size / 1024).toFixed(2)} KB</div>
                        </div>
                    `;
                });
            
            fetch('bot_manager.php?action=logs&lines=50&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    const logsDiv = document.getElementById('logs');
                    let html = '';
                    
                    // Main Bot Logs
                    if (data.main_bot) {
                        html += '<div style="color: #4ec9b0; margin-bottom: 10px;"><strong>📱 Main Bot Logs:</strong></div>';
                        
                        if (data.main_bot.errors && data.main_bot.errors.length > 0) {
                            html += '<div style="color: #f48771; margin-left: 20px;"><strong>Errors:</strong></div>';
                            const typingError = data.main_bot.errors.some(e => e.includes('__dict__ slot') || e.includes('TypeError'));
                            if (typingError) {
                                html += '<div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 20px; color: #856404;">';
                                html += '<strong>⚠️ Typing Error Detected:</strong><br>';
                                html += 'The bot is using <code>main_final.py</code> which patches Python\'s typing module.<br>';
                                html += 'If errors persist, check that <code>main_final.py</code> exists and is being used.';
                                html += '</div>';
                            }
                            data.main_bot.errors.slice(-10).forEach(line => {
                                html += `<div class="log-line log-error" style="margin-left: 20px;">${escapeHtml(line)}</div>`;
                            });
                        }
                        
                        if (data.main_bot.output && data.main_bot.output.length > 0) {
                            html += '<div style="color: #4ec9b0; margin-left: 20px; margin-top: 10px;"><strong>Output:</strong></div>';
                            data.main_bot.output.slice(-15).forEach(line => {
                                html += `<div class="log-line" style="margin-left: 20px;">${escapeHtml(line)}</div>`;
                            });
                        }
                    }
                    
                    // Admin Bot Logs
                    if (data.admin_bot) {
                        html += '<div style="color: #fbbf24; margin-top: 20px; margin-bottom: 10px;"><strong>👑 Admin Bot Logs:</strong></div>';
                        
                        if (data.admin_bot.errors && data.admin_bot.errors.length > 0) {
                            html += '<div style="color: #f48771; margin-left: 20px;"><strong>Errors:</strong></div>';
                            const typingError = data.admin_bot.errors.some(e => e.includes('__dict__ slot') || e.includes('TypeError'));
                            if (typingError) {
                                html += '<div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 20px; color: #856404;">';
                                html += '<strong>⚠️ Typing Error Detected:</strong><br>';
                                html += 'The bot is using <code>admin_main_final.py</code> which patches Python\'s typing module.<br>';
                                html += 'If errors persist, check that <code>admin_main_final.py</code> exists and is being used.';
                                html += '</div>';
                            }
                            data.admin_bot.errors.slice(-10).forEach(line => {
                                html += `<div class="log-line log-error" style="margin-left: 20px;">${escapeHtml(line)}</div>`;
                            });
                        }
                        
                        if (data.admin_bot.output && data.admin_bot.output.length > 0) {
                            html += '<div style="color: #fbbf24; margin-left: 20px; margin-top: 10px;"><strong>Output:</strong></div>';
                            data.admin_bot.output.slice(-15).forEach(line => {
                                html += `<div class="log-line" style="margin-left: 20px;">${escapeHtml(line)}</div>`;
                            });
                        }
                    }
                    
                    logsDiv.innerHTML = html || 'No logs available';
                    logsDiv.scrollTop = logsDiv.scrollHeight;
                });
        }
        
        function startBot() {
            if (!confirm('Start the bot?')) return;
            fetch('bot_manager.php?action=start&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error);
                    refreshStatus();
                });
        }
        
        function stopBot() {
            if (!confirm('Stop the bot?')) return;
            fetch('bot_manager.php?action=stop&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error);
                    refreshStatus();
                });
        }
        
        function restartBot() {
            if (!confirm('Restart the bot?')) return;
            fetch('bot_manager.php?action=restart&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error);
                    refreshStatus();
                });
        }
        
        function setupWebhook() {
            if (!confirm('Setup Telegram webhook? This will configure Telegram to send updates to your server.')) return;
            fetch('bot_manager.php?action=webhook_setup&key=netsabingo_bot_2024_secure_key')
                .then(r => r.json())
                .then(data => {
                    alert(data.message || data.error);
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

