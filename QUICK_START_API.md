# 🚀 Quick Start - Bot Management via API

## ✅ NO SSH REQUIRED! Everything works through web APIs!

## 📋 3 Simple Steps

### Step 1: Setup Telegram Webhook (One Time)

**Just visit this URL in your browser:**
```
https://netsabingo.et/api/setup_webhook.php
```

This configures Telegram to send messages to your server.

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

### Step 3: Start Your Bot

**Option A: Web Dashboard (Easiest)**
```
https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
```
Click "Start Bot" button

**Option B: Direct URL**
```
https://netsabingo.et/api/bot_manager.php?action=start
```

**Option C: Via API**
```bash
curl "https://netsabingo.et/api/bot_manager.php?action=start"
```

## 🎯 That's It!

Your bot is now:
- ✅ Receiving messages via webhook
- ✅ Running continuously (kept alive every 5 minutes)
- ✅ Managed via web dashboard

## 📊 Monitor Your Bot

**Web Dashboard:**
```
https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
```

**Check Status:**
```
https://netsabingo.et/api/bot_manager.php?action=status
```

## 🔧 Available Actions

| Action | URL |
|--------|-----|
| Start | `https://netsabingo.et/api/bot_manager.php?action=start` |
| Stop | `https://netsabingo.et/api/bot_manager.php?action=stop` |
| Restart | `https://netsabingo.et/api/bot_manager.php?action=restart` |
| Status | `https://netsabingo.et/api/bot_manager.php?action=status` |
| Logs | `https://netsabingo.et/api/bot_manager.php?action=logs` |

## 🆘 Troubleshooting

### Bot Not Responding?

1. **Check webhook:**
   ```
   https://netsabingo.et/api/setup_webhook.php
   ```

2. **Check bot status:**
   ```
   https://netsabingo.et/api/bot_manager.php?action=status
   ```

3. **View logs:**
   ```
   https://netsabingo.et/api/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
   ```

### Task Scheduler Not Working?

Test the URL manually:
```bash
curl "https://netsabingo.et/api/keep_bot_alive.php"
```

If it works, the issue is with Plesk Task Scheduler configuration.

## 📚 Full Documentation

See `API_USAGE.md` for complete API documentation.

## 🔐 Security Note

**Change the API key** in `api/bot_manager.php`:
```php
$valid_key = 'YOUR_SECURE_KEY_HERE';
```

And update dashboard URL:
```
https://netsabingo.et/api/bot_dashboard.php?key=YOUR_SECURE_KEY_HERE
```

---

**Everything works through web - no SSH needed!** 🎉

