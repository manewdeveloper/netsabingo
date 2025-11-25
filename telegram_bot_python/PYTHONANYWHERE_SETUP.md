# PythonAnywhere Setup Guide for NetSa Bingo Telegram Bot

This guide will help you deploy the Telegram bot on PythonAnywhere while connecting to your remote Plesk MySQL database.

## Prerequisites

1. PythonAnywhere account (free or paid)
2. Plesk server with MySQL database
3. Bot token from @BotFather on Telegram

## Step 1: Configure Database Connection

### 1.1 Update `config/settings.py`

Edit the database configuration in `config/settings.py`:

```python
# MySQL Database config - Remote Plesk MySQL Connection
DB_HOST = "your-plesk-server-ip-or-domain.com"  # Your Plesk server's public IP or domain
DB_PORT = 3306
DB_USER = "your_db_username"  # Database user with remote access
DB_PASSWORD = "your_db_password"  # Database password
DB_NAME = "bingowebsite"  # Your database name
```

### 1.2 Enable Remote MySQL Access on Plesk

**Important:** By default, Plesk MySQL only allows local connections. You need to:

1. **Enable Remote MySQL Access:**
   - Log into Plesk
   - Go to **Tools & Settings** > **Database Servers**
   - Click on your MySQL server
   - Enable **Allow remote connections from any host** (or add PythonAnywhere IPs)

2. **Create/Update MySQL User with Remote Access:**
   ```sql
   -- Connect to MySQL via Plesk or phpMyAdmin
   CREATE USER 'your_db_user'@'%' IDENTIFIED BY 'your_password';
   GRANT ALL PRIVILEGES ON bingowebsite.* TO 'your_db_user'@'%';
   FLUSH PRIVILEGES;
   ```

3. **Configure Firewall:**
   - Ensure port 3306 is open on your Plesk server firewall
   - Add PythonAnywhere IP ranges if needed (check PythonAnywhere docs)

## Step 2: Upload Files to PythonAnywhere

### 2.1 Upload via Web Interface

1. Log into PythonAnywhere
2. Go to **Files** tab
3. Create a directory: `telegram_bot_python`
4. Upload all files:
   - `main.py`
   - `database.py`
   - `handlers.py`
   - `callbacks.py`
   - `menu.py`
   - `notifications.py`
   - `requirements.txt`
   - `config/` folder with `settings.py`

### 2.2 Or Upload via Git (Recommended)

```bash
# In PythonAnywhere Bash console
cd ~
git clone https://your-repo-url.git telegram_bot_python
cd telegram_bot_python
```

## Step 3: Install Dependencies

In PythonAnywhere Bash console:

```bash
cd ~/telegram_bot_python
pip3.10 install --user -r requirements.txt
```

**Note:** Replace `3.10` with your Python version (check with `python3 --version`)

## Step 4: Configure Bot Token

Edit `config/settings.py` and set your bot token:

```python
BOT_TOKEN = "YOUR_BOT_TOKEN_FROM_BOTFATHER"
```

## Step 5: Test Database Connection

Test the database connection:

```bash
cd ~/telegram_bot_python
python3 -c "from config.settings import *; from database import create_pool; import asyncio; asyncio.run(create_pool()); print('✅ Database connection successful!')"
```

If you see connection errors:
- Check DB_HOST, DB_USER, DB_PASSWORD in `config/settings.py`
- Verify MySQL allows remote connections
- Check firewall settings
- Test connection from PythonAnywhere IP

## Step 6: Run the Bot

### Option 1: Always-On Task (Paid Accounts)

1. Go to **Tasks** tab in PythonAnywhere
2. Click **Create a new task**
3. Set:
   - **Command:** `cd ~/telegram_bot_python && python3 main.py`
   - **Hour:** (leave empty for always-on)
   - **Minute:** (leave empty)
4. Click **Create**
5. The bot will run continuously

### Option 2: Scheduled Task (Free Accounts)

Free accounts can use scheduled tasks, but the bot will restart daily:

1. Go to **Tasks** tab
2. Create a task that runs every hour:
   - **Command:** `cd ~/telegram_bot_python && python3 main.py`
   - **Hour:** `*` (every hour)
   - **Minute:** `0`

### Option 3: Manual Run (Testing)

For testing, run in Bash console:

```bash
cd ~/telegram_bot_python
python3 main.py
```

Press `Ctrl+C` to stop.

## Step 7: Monitor Bot Logs

Check bot logs in PythonAnywhere:

1. Go to **Tasks** tab
2. Click on your task
3. View **Output** for logs

Or check console output if running manually.

## Troubleshooting

### Database Connection Errors

**Error: "Can't connect to MySQL server"**
- Verify DB_HOST is correct (use IP or domain)
- Check MySQL allows remote connections
- Verify firewall allows port 3306
- Test connection: `mysql -h YOUR_HOST -u USER -p`

**Error: "Access denied for user"**
- Check DB_USER and DB_PASSWORD
- Verify user has remote access privileges
- Check user has permissions on the database

### Bot Not Responding

1. Check bot token is correct
2. Verify bot is running (check Tasks tab)
3. Check logs for errors
4. Test with `/start` command in Telegram

### Import Errors

If you see import errors:
```bash
# Reinstall dependencies
pip3.10 install --user --upgrade -r requirements.txt
```

### Python Version Issues

PythonAnywhere uses Python 3.10 by default. If you need a different version:
- Check available versions: `python3.8 --version`, `python3.9 --version`, etc.
- Update your task command to use the correct version

## Security Notes

1. **Never commit `config/settings.py` with real credentials to Git**
2. Use environment variables for sensitive data (optional)
3. Keep your bot token secret
4. Use strong database passwords
5. Limit MySQL user privileges (only grant what's needed)

## API Key Reference

Your PythonAnywhere API key: `92201525c359a642579a1b0fce27c46c179d9d76`

This can be used for:
- API access to PythonAnywhere services
- Webhook configurations (if needed)
- Integration with other services

## Support

If you encounter issues:
1. Check PythonAnywhere logs
2. Verify database connection settings
3. Test database connection separately
4. Check PythonAnywhere status page
5. Review bot logs for specific error messages

## File Structure

After setup, your PythonAnywhere directory should look like:

```
~/telegram_bot_python/
├── main.py              # Main bot file
├── database.py          # Database functions
├── handlers.py          # Command handlers
├── callbacks.py         # Callback handlers
├── menu.py             # Menu functions
├── notifications.py     # Notification functions
├── requirements.txt     # Dependencies
├── config/
│   └── settings.py      # Configuration (with your credentials)
└── README.md
```

## Next Steps

1. Test the bot with `/start` command
2. Verify user registration works
3. Test database operations
4. Monitor logs for any issues
5. Set up monitoring/alerting if needed

