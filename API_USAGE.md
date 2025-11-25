# Bot Management API - Complete Guide

## 🚀 Quick Start

Your bot can now be managed entirely through web APIs - **NO SSH REQUIRED!**

## 📋 Available APIs

### 1. Bot Manager API (`/api/bot_manager.php`)

**Base URL:** `https://netsabingo.et/api/bot_manager.php`

#### Actions:

| Action | Method | Description |
|--------|--------|-------------|
| `status` | GET | Get bot status |
| `start` | GET/POST | Start the bot |
| `stop` | GET/POST | Stop the bot |
| `restart` | GET/POST | Restart the bot |
| `logs` | GET | Get bot logs |
| `webhook_setup` | GET/POST | Setup Telegram webhook |

#### Examples:

```bash
# Check status
curl "https://netsabingo.et/api/bot_manager.php?action=status"

# Start bot
curl "https://netsabingo.et/api/bot_manager.php?action=start"

# Stop bot
curl "https://netsabingo.et/api/bot_manager.php?action=stop"

# Get logs
curl "https://netsabingo.et/api/bot_manager.php?action=logs&lines=50"
```

### 2. Keep Bot Alive (`/api/keep_bot_alive.php`)

**Use this in Plesk Task Scheduler!**

**URL:** `https://netsabingo.et/api/keep_bot_alive.php`

This endpoint:
- Checks if bot is running
- Starts it if not running
- Perfect for cron jobs

**Plesk Task Scheduler Setup:**
1. Go to **Plesk > Tools & Settings > Task Scheduler**
2. Click **Add Task**
3. Configure:
   - **Task name**: `Keep Bot Alive`
   - **Run**: `Every 5 minutes`
   - **Command**: 
     ```
     curl -s https://netsabingo.et/api/keep_bot_alive.php
     ```
     OR use wget:
     ```
     wget -q -O /dev/null https://netsabingo.et/api/keep_bot_alive.php
     ```
   - **Run as**: `netsabingo`

### 3. Setup Webhook (`/api/setup_webhook.php`)

**URL:** `https://netsabingo.et/api/setup_webhook.php`

Run this **once** to configure Telegram webhook.

Just visit in browser or:
```bash
curl "https://netsabingo.et/api/setup_webhook.php"
```

### 4. Web Dashboard (`/api/bot_dashboard.php`)

**URL:** `https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key`

A beautiful web interface to manage your bot!

Features:
- ✅ Start/Stop/Restart bot
- ✅ View real-time status
- ✅ View logs
- ✅ Setup webhook
- ✅ Auto-refresh every 10 seconds

## 🔧 Complete Setup Steps

### Step 1: Setup Telegram Webhook (One Time)

Visit in browser:
```
https://netsabingo.et/api/setup_webhook.php
```

Or via command:
```bash
curl "https://netsabingo.et/api/setup_webhook.php"
```

This configures Telegram to send updates to your `telegram_bot.php` file.

### Step 2: Set Up Keep-Alive (Plesk Task Scheduler)

1. **Go to Plesk:**
   - Tools & Settings > Task Scheduler
   - Click "Add Task"

2. **Configure:**
   - **Task name**: `Keep Bot Alive`
   - **Run**: `Every 5 minutes`
   - **Command**: 
     ```
     curl -s https://netsabingo.et/api/keep_bot_alive.php > /dev/null 2>&1
     ```
   - **Run as**: `netsabingo`

3. **Save**

This will check every 5 minutes and start the bot if it's not running.

### Step 3: Start Bot Manually (First Time)

**Option A: Via Web Dashboard**
```
https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
```
Click "Start Bot"

**Option B: Via API**
```bash
curl "https://netsabingo.et/api/bot_manager.php?action=start"
```

**Option C: Direct URL**
```
https://netsabingo.et/api/bot_manager.php?action=start
```

## 📊 Monitoring

### Check Bot Status

```bash
curl "https://netsabingo.et/api/bot_manager.php?action=status"
```

Response:
```json
{
  "running": true,
  "pid": 12345,
  "last_log": "Bot started successfully",
  "last_error": "",
  "log_size": 1024,
  "error_size": 0
}
```

### View Logs

```bash
curl "https://netsabingo.et/api/bot_manager.php?action=logs&lines=50"
```

### Web Dashboard

Visit:
```
https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
```

## 🔐 Security

**Important:** Change the API key in `api/bot_manager.php`:

```php
$valid_key = 'YOUR_SECURE_KEY_HERE'; // Change this!
```

And update the dashboard URL:
```
https://netsabingo.et/api/bot_dashboard.php?key=YOUR_SECURE_KEY_HERE
```

## 🎯 How It Works

1. **Telegram Webhook**: Telegram sends updates to `telegram_bot.php`
2. **PHP Handler**: Your existing `telegram_bot.php` processes messages
3. **Keep-Alive**: Plesk Task Scheduler calls `/api/keep_bot_alive.php` every 5 minutes
4. **Bot Manager**: API endpoints manage the Python bot process

## 🆘 Troubleshooting

### Bot Not Starting?

1. **Check API response:**
   ```bash
   curl "https://netsabingo.et/api/bot_manager.php?action=status"
   ```

2. **Check if Python is available:**
   - The API tries to start the bot
   - Check error logs via dashboard

3. **Verify file permissions:**
   - Make sure `telegram_bot_python/run_bot.sh` is executable
   - Check via Plesk File Manager

### Webhook Not Working?

1. **Setup webhook:**
   ```
   https://netsabingo.et/api/setup_webhook.php
   ```

2. **Check webhook info:**
   ```bash
   curl "https://api.telegram.org/botYOUR_TOKEN/getWebhookInfo"
   ```

3. **Test your endpoint:**
   - Send a message to your bot
   - Check if `telegram_bot.php` receives it

### Task Scheduler Not Working?

1. **Test the URL manually:**
   ```bash
   curl "https://netsabingo.et/api/keep_bot_alive.php"
   ```

2. **Check Plesk logs:**
   - Plesk > Tools & Settings > Task Scheduler
   - Click on your task
   - View execution history

3. **Use full URL in command:**
   ```
   curl -s https://netsabingo.et/api/keep_bot_alive.php
   ```

## ✅ Complete Solution

You now have:

1. ✅ **PHP Webhook Handler** - `telegram_bot.php` (already exists)
2. ✅ **Bot Manager API** - Manage Python bot via HTTP
3. ✅ **Keep-Alive Endpoint** - For Plesk Task Scheduler
4. ✅ **Web Dashboard** - Beautiful management interface
5. ✅ **Webhook Setup** - One-click Telegram configuration

**No SSH required! Everything works through web APIs!**

## 📝 Quick Reference

| What | URL |
|------|-----|
| Dashboard | `https://netsabingo.et/api/bot_dashboard.php?key=YOUR_KEY` |
| Start Bot | `https://netsabingo.et/api/bot_manager.php?action=start` |
| Stop Bot | `https://netsabingo.et/api/bot_manager.php?action=stop` |
| Status | `https://netsabingo.et/api/bot_manager.php?action=status` |
| Setup Webhook | `https://netsabingo.et/api/setup_webhook.php` |
| Keep Alive | `https://netsabingo.et/api/keep_bot_alive.php` |

## 🎉 You're Done!

1. Visit setup webhook URL (one time)
2. Set up Plesk Task Scheduler with keep-alive URL
3. Start bot via dashboard or API
4. Monitor via dashboard

**Everything works through web - no SSH needed!**

