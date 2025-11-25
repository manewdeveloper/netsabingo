# NetSa Bingo Telegram Bot - PHP Version

Complete PHP implementation of the Telegram bot for NetSa Bingo, designed to run directly on Plesk servers.

## Features

✅ All Python bot functionality converted to PHP
✅ Direct MySQL connection (no remote connection issues)
✅ Webhook-based (no polling needed)
✅ Admin notifications
✅ User registration with phone sharing
✅ Profile management
✅ Balance checking
✅ Transaction history
✅ Game history
✅ Leaderboard
✅ Referral system
✅ Deposit/Withdrawal requests
✅ Support tickets

## Installation

### 1. Install Dependencies

```bash
cd telegram_bot_php
composer install
```

Or if composer is not available, download the library manually:
- Download `longman/telegram-bot` library
- Place in `vendor/` directory

### 2. Configure

Edit `config.php`:

```php
define('BOT_TOKEN', 'YOUR_BOT_TOKEN');
define('ADMIN_BOT_TOKEN', 'YOUR_ADMIN_BOT_TOKEN');
define('ADMIN_TELEGRAM_IDS', [YOUR_TELEGRAM_ID]);
define('DB_USER', 'your_db_user');
define('DB_PASSWORD', 'your_db_password');
define('DB_NAME', 'bingowebsite');
```

### 3. Set Up Webhook

Run the setup script:

```bash
php setup_webhook.php
```

Or manually set webhook via Telegram API:

```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -d "url=https://www.netsabingo.et/telegram_bot_php/bot.php"
```

### 4. Test

Send `/start` to your bot on Telegram to test.

## File Structure

```
telegram_bot_php/
├── bot.php              # Main webhook handler
├── config.php           # Configuration
├── database.php         # Database functions
├── handlers.php         # Command handlers
├── callbacks.php        # Callback query handlers
├── menu.php            # Menu/keyboard functions
├── notifications.php    # Admin notifications
├── setup_webhook.php    # Webhook setup script
├── composer.json        # Dependencies
└── README.md           # This file
```

## Webhook Setup on Plesk

1. **Upload files** to your Plesk server:
   - Upload entire `telegram_bot_php/` folder to your domain root

2. **Set webhook URL**:
   - Your webhook URL: `https://www.netsabingo.et/telegram_bot_php/bot.php`
   - Run `setup_webhook.php` or set manually

3. **Verify webhook**:
   - Check webhook info: `https://api.telegram.org/bot<TOKEN>/getWebhookInfo`

## Database Connection

The bot uses **local MySQL connection** (no remote connection needed):
- Host: `localhost`
- Port: `3306`
- Uses same database as your PHP website

## Commands

- `/start` - Register and get started
- `/cancel` - Cancel current operation
- `/help` - Show help menu

## Menu Options

- 🎮 Play Game
- 🏆 Winning Patterns
- 📘 Game Instructions
- 💰 My Balance
- 👤 My Profile
- 📊 Leaderboard
- 📜 Game History
- 💳 Deposit
- 🏧 Withdraw
- 💸 Transfer
- 📜 Transactions
- 👥 Referrals
- 🎟 Referral Voucher
- 📞 Contact Support
- ❓ Help

## Troubleshooting

### Webhook not working

1. Check webhook URL is accessible:
   ```bash
   curl https://www.netsabingo.et/telegram_bot_php/bot.php
   ```

2. Check webhook info:
   ```bash
   curl https://api.telegram.org/bot<TOKEN>/getWebhookInfo
   ```

3. Check PHP error logs in Plesk

### Database connection errors

1. Verify database credentials in `config.php`
2. Check database user has proper permissions
3. Test connection: `php -r "require 'config.php'; require 'database.php'; Database::getConnection();"`

### Bot not responding

1. Check webhook is set correctly
2. Check PHP error logs
3. Test webhook manually by sending update to bot.php
4. Verify BOT_TOKEN is correct

## Security Notes

1. **Never commit `config.php` with real credentials to Git**
2. Keep `bot.php` accessible only via webhook (not direct browser access)
3. Use HTTPS for webhook URL
4. Keep bot tokens secret

## Differences from Python Version

- ✅ No remote database connection needed
- ✅ Runs directly on Plesk (no PythonAnywhere)
- ✅ Webhook-based (more efficient than polling)
- ✅ Uses same database as PHP website
- ✅ No firewall configuration needed

## Support

For issues or questions:
- Check PHP error logs in Plesk
- Verify webhook is set correctly
- Test database connection separately
- Review Telegram Bot API documentation

