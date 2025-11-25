<?php
/**
 * Simple Bot Dashboard - Minimal version without config dependency
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple authentication
session_start();
$key = $_GET['key'] ?? '';
if ($key !== 'netsabingo_bot_2024_secure_key') {
    die('Unauthorized. Add ?key=netsabingo_bot_2024_secure_key to URL');
}
$_SESSION['bot_admin'] = true;

// Try to get bot token from config if available
$bot_token = '';
if (file_exists(__DIR__ . '/config.php')) {
    try {
        require_once __DIR__ . '/config.php';
        if (defined('BOT_TOKEN')) {
            $bot_token = BOT_TOKEN;
        }
    } catch (Exception $e) {
        // Ignore config errors for now
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Bot Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #00572d; margin-bottom: 20px; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #00572d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            margin: 5px;
        }
        .btn:hover { background: #1f9345; }
        .status { padding: 15px; background: #f8f9fa; border-radius: 5px; margin: 20px 0; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .success { color: #155724; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 NetSa Bingo PHP Bot Manager</h1>
        
        <?php if (empty($bot_token)): ?>
        <div class="error">
            <strong>⚠️ Warning:</strong> Could not load BOT_TOKEN from config.php. 
            Webhook setup may not work. Please check config.php file.
        </div>
        <?php endif; ?>
        
        <div id="status" class="status">
            <h3>Status</h3>
            <p>Loading...</p>
        </div>
        
        <div style="margin: 20px 0;">
            <button class="btn" onclick="setupWebhook()">🔗 Setup Webhook</button>
            <button class="btn" onclick="checkWebhook()">🔍 Check Webhook</button>
            <button class="btn" onclick="refreshStatus()">🔄 Refresh</button>
        </div>
        
        <div id="webhook-info" style="margin: 20px 0;"></div>
        
        <div id="logs" style="background: #1e1e1e; color: #fff; padding: 15px; border-radius: 5px; font-family: monospace; font-size: 12px; max-height: 300px; overflow-y: auto;">
            Logs will appear here...
        </div>
    </div>
    
    <script>
        const API_KEY = 'netsabingo_bot_2024_secure_key';
        const BOT_TOKEN = '<?php echo $bot_token; ?>';
        
        function refreshStatus() {
            fetch(`bot_manager.php?action=status&key=${API_KEY}`)
                .then(r => {
                    if (!r.ok) {
                        return r.text().then(text => {
                            throw new Error('HTTP ' + r.status + ': ' + text.substring(0, 100));
                        });
                    }
                    return r.json();
                })
                .then(data => {
                    const statusDiv = document.getElementById('status');
                    const webhookInfo = data.webhook_info || {};
                    
                    if (webhookInfo.ok && webhookInfo.result && webhookInfo.result.url) {
                        statusDiv.innerHTML = `
                            <h3>✅ Bot Status: Active</h3>
                            <p><strong>Webhook URL:</strong> <code>${webhookInfo.result.url}</code></p>
                            <p><strong>Pending Updates:</strong> ${webhookInfo.result.pending_update_count || 0}</p>
                        `;
                    } else {
                        statusDiv.innerHTML = `
                            <h3>❌ Bot Status: Webhook Not Set</h3>
                            <p>Click "Setup Webhook" to configure your bot.</p>
                        `;
                    }
                })
                .catch(err => {
                    document.getElementById('status').innerHTML = `
                        <h3>❌ Error</h3>
                        <p>${err.message}</p>
                        <p>Check that bot_manager.php is accessible.</p>
                    `;
                });
        }
        
        function setupWebhook() {
            if (!BOT_TOKEN) {
                alert('BOT_TOKEN not found. Please check config.php');
                return;
            }
            
            if (!confirm('Setup webhook? This will configure Telegram to send updates to your server.')) return;
            
            fetch(`bot_manager.php?action=webhook_setup&key=${API_KEY}`)
                .then(r => r.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error);
                    } else {
                        alert('Success: ' + data.message);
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
                    const infoDiv = document.getElementById('webhook-info');
                    if (data.ok) {
                        const info = data.result;
                        infoDiv.innerHTML = `
                            <div class="success">
                                <h3>Webhook Information</h3>
                                <p><strong>URL:</strong> ${info.url || 'Not set'}</p>
                                <p><strong>Pending Updates:</strong> ${info.pending_update_count || 0}</p>
                                ${info.last_error_message ? `
                                    <p><strong>Last Error:</strong> ${info.last_error_message}</p>
                                ` : '<p>✅ No errors</p>'}
                            </div>
                        `;
                    } else {
                        infoDiv.innerHTML = '<div class="error">Could not get webhook info</div>';
                    }
                })
                .catch(err => {
                    document.getElementById('webhook-info').innerHTML = `<div class="error">Error: ${err.message}</div>`;
                });
        }
        
        // Auto-refresh
        setInterval(refreshStatus, 10000);
        refreshStatus();
    </script>
</body>
</html>

