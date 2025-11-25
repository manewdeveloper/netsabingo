# Installation Guide - PHP Telegram Bot

## Quick Start (No Composer Required)

### Step 1: Upload Files

Upload all files from `telegram_bot_php/` to your Plesk server:
```
https://www.netsabingo.et/telegram_bot_php/
```

### Step 2: Configure

Edit `config.php`:
```php
define('BOT_TOKEN', 'YOUR_BOT_TOKEN');
define('DB_USER', 'your_db_user');
define('DB_PASSWORD', 'your_db_password');
```

### Step 3: Set Webhook

**Option A: Using setup script**
```bash
php setup_webhook.php
```

**Option B: Manual setup via cURL**
```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -d "url=https://www.netsabingo.et/telegram_bot_php/bot_simple.php"
```

**Option C: Via browser**
Visit: `https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook?url=https://www.netsabingo.et/telegram_bot_php/bot_simple.php`

### Step 4: Test

Send `/start` to your bot on Telegram.

## Which File to Use?

- **`bot_simple.php`** - Recommended (No Composer, direct API calls)
- **`bot.php`** - Requires Composer and longman/telegram-bot library

## Verification

Check webhook is set:
```bash
curl "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getWebhookInfo"
```

You should see your webhook URL in the response.

## Troubleshooting

### 404 Error
- Check file path is correct
- Verify files are uploaded to correct location

### 500 Error
- Check PHP error logs in Plesk
- Verify database credentials
- Check file permissions

### Bot not responding
- Verify webhook is set correctly
- Check webhook info for errors
- Test webhook URL manually

## Next Steps

1. ✅ Files uploaded
2. ✅ Config updated
3. ✅ Webhook set
4. ✅ Test with /start
5. ✅ Monitor logs

Done! Your bot is now running on Plesk! 🎉

