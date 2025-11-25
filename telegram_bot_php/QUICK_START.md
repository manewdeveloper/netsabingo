# Quick Start Guide - PHP Telegram Bot

## 🚀 Setup in 3 Steps

### Step 1: Configure
Edit `config.php`:
```php
define('BOT_TOKEN', 'YOUR_BOT_TOKEN');
define('DB_USER', 'your_db_user');
define('DB_PASSWORD', 'your_db_password');
```

### Step 2: Set Webhook
Visit the dashboard:
```
https://www.netsabingo.et/telegram_bot_php/bot_dashboard.php?key=netsabingo_bot_2024_secure_key
```

Click **"🔗 Setup Webhook"** button.

### Step 3: Test
Send `/start` to your bot on Telegram!

## 📊 Dashboard Features

The dashboard (`bot_dashboard.php`) provides:
- ✅ Webhook status monitoring
- ✅ Start/Stop/Restart controls
- ✅ Real-time logs
- ✅ Webhook information
- ✅ Error tracking

## 🔧 Manual Webhook Setup

If dashboard doesn't work, set webhook manually:

```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -d "url=https://www.netsabingo.et/telegram_bot_php/bot_simple.php"
```

## ✅ Verification

Check webhook is set:
```bash
curl "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getWebhookInfo"
```

## 🎯 Bot Features

- ✅ User registration with phone sharing
- ✅ Welcome bonus (20 ETB)
- ✅ Profile management
- ✅ Balance checking
- ✅ Transaction history
- ✅ Game history
- ✅ Leaderboard
- ✅ Referral system
- ✅ Deposit/Withdrawal requests
- ✅ Support tickets
- ✅ Admin notifications

## 📝 Files

- `bot_simple.php` - Main webhook handler (use this)
- `bot_dashboard.php` - Management dashboard
- `bot_manager.php` - API for dashboard
- `config.php` - Configuration
- `database.php` - Database functions
- `handlers.php` - Command handlers
- `callbacks.php` - Menu callbacks
- `menu.php` - Keyboard menus
- `notifications.php` - Admin notifications

## 🆘 Troubleshooting

**Bot not responding?**
1. Check webhook is set (use dashboard)
2. Check webhook URL is accessible
3. Check PHP error logs in Plesk
4. Test webhook URL manually

**Database errors?**
1. Verify credentials in `config.php`
2. Test database connection
3. Check user has proper permissions

**Webhook errors?**
1. Check webhook URL is HTTPS
2. Verify SSL certificate is valid
3. Check firewall allows incoming requests

## 🎉 Done!

Your bot is now running on Plesk with full functionality!


