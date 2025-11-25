# Python Telegram Bot Deployment Guide for Plesk

## Overview
This guide explains how to deploy your Python Telegram bot (`netsabingobot`) on Plesk hosting so it runs continuously and shares the same database with your PHP website.

## Problem
- Your bot currently runs manually via `python main.py`
- You need it to run 24/7 on your Plesk server
- The bot and website share the same MySQL database
- Plesk is typically shared hosting, which has limitations for long-running processes

## Solutions (Choose One Based on Your Access Level)

---

## Solution 1: SSH Access + Screen/Tmux (RECOMMENDED if you have SSH)

**Best for:** Users with SSH access to their Plesk server

### Step 1: Connect via SSH
```bash
ssh your_username@your_server_ip
# or
ssh your_username@your_domain.com
```

### Step 2: Navigate to Your Project
```bash
cd /path/to/your/website/netsabingo
# Usually: cd ~/domains/yourdomain.com/public_html/netsabingo
```

### Step 3: Install Python Dependencies (if not already installed)
```bash
# Check Python version
python3 --version

# Install required packages
pip3 install python-telegram-bot mysql-connector-python

# Or if you have a requirements.txt:
pip3 install -r requirements.txt
```

### Step 4: Update Database Configuration
Edit `telegram_bot_python/config/settings.py` with your Plesk database credentials:
```python
DB_HOST = "localhost"  # Usually localhost on Plesk
DB_PORT = 3306
DB_USER = "your_plesk_db_user"  # Get from Plesk > Databases
DB_PASSWORD = "your_plesk_db_password"
DB_NAME = "bingowebsite"  # Your database name
```

### Step 5: Run Bot in Screen (Detached Session)
```bash
# Install screen if not available
# On Ubuntu/Debian: sudo apt-get install screen
# On CentOS: sudo yum install screen

# Start a new screen session
screen -S netsabingo_bot

# Navigate to bot directory
cd telegram_bot_python

# Run the bot
python3 main.py

# Detach from screen: Press Ctrl+A, then D
# To reattach: screen -r netsabingo_bot
# To list sessions: screen -ls
```

### Step 6: Make Bot Auto-Start on Server Reboot
Create a startup script:

**Option A: Using systemd (if you have root access)**
```bash
sudo nano /etc/systemd/system/netsabingo-bot.service
```

Add this content:
```ini
[Unit]
Description=NetSa Bingo Telegram Bot
After=network.target mysql.service

[Service]
Type=simple
User=your_username
WorkingDirectory=/path/to/netsabingo/telegram_bot_python
ExecStart=/usr/bin/python3 /path/to/netsabingo/telegram_bot_python/main.py
Restart=always
RestartSec=10
StandardOutput=append:/path/to/netsabingo/telegram_bot_python/bot.log
StandardError=append:/path/to/netsabingo/telegram_bot_python/bot_error.log

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl enable netsabingo-bot
sudo systemctl start netsabingo-bot
sudo systemctl status netsabingo-bot
```

**Option B: Using cron (if no root access)**
Add to crontab:
```bash
crontab -e
```

Add this line (runs on reboot):
```
@reboot cd /path/to/netsabingo/telegram_bot_python && /usr/bin/python3 main.py >> bot.log 2>&1 &
```

---

## Solution 2: Plesk Task Scheduler (Cron Jobs)

**Best for:** Users without SSH access but with Plesk control panel access

### Step 1: Create a Keep-Alive Script
Create `telegram_bot_python/keep_alive.sh`:
```bash
#!/bin/bash
cd /path/to/netsabingo/telegram_bot_python

# Check if bot is running
if ! pgrep -f "python.*main.py" > /dev/null; then
    # Bot is not running, start it
    nohup python3 main.py >> bot.log 2>&1 &
    echo "$(date): Bot started" >> bot_status.log
else
    echo "$(date): Bot is already running" >> bot_status.log
fi
```

### Step 2: Make Script Executable
```bash
chmod +x telegram_bot_python/keep_alive.sh
```

### Step 3: Set Up Cron Job in Plesk
1. Log into Plesk
2. Go to **Tools & Settings** > **Task Scheduler**
3. Click **Add Task**
4. Configure:
   - **Run**: Every 5 minutes
   - **Command**: `/path/to/netsabingo/telegram_bot_python/keep_alive.sh`
   - **Run as**: Your user account
5. Save

This will check every 5 minutes if the bot is running and restart it if needed.

---

## Solution 3: Separate VPS/Cloud Service (Alternative)

**Best for:** If Plesk doesn't allow long-running processes

### Option A: Use a Free/Cheap VPS
- **Heroku**: Free tier (with limitations)
- **Railway**: Free tier available
- **Render**: Free tier available
- **DigitalOcean**: $5/month droplet
- **AWS EC2**: Free tier available

### Option B: Use PythonAnywhere
1. Sign up at pythonanywhere.com
2. Upload your bot code
3. Configure database connection to your Plesk MySQL (use external IP)
4. Set up a scheduled task to run the bot

**Note:** You'll need to allow external MySQL connections in Plesk:
1. Plesk > Databases > Your Database > **Remote Access**
2. Add your VPS IP address

---

## Solution 4: Webhook Mode (Advanced)

**Best for:** If polling doesn't work, switch to webhooks

### Step 1: Modify main.py to use webhooks
```python
# Instead of app.run_polling(), use:
app.run_webhook(
    listen="0.0.0.0",
    port=8443,
    url_path="BOT_TOKEN",
    webhook_url="https://yourdomain.com:8443/BOT_TOKEN"
)
```

### Step 2: Set up webhook endpoint in PHP
Create `api/telegram_webhook.php` to receive updates and forward to Python.

**Note:** This is more complex and requires SSL certificate.

---

## Recommended: Solution 1 (SSH + Screen) or Solution 2 (Cron Keep-Alive)

---

## Database Configuration for Production

### Update `telegram_bot_python/config/settings.py`:

```python
# Get these from Plesk > Databases > Your Database
DB_HOST = "localhost"  # or your Plesk MySQL host
DB_PORT = 3306
DB_USER = "plesk_db_user"  # From Plesk database settings
DB_PASSWORD = "your_secure_password"  # From Plesk database settings
DB_NAME = "bingowebsite"  # Your database name
```

**Important:** Never commit this file with real credentials to Git!

---

## Testing the Deployment

### 1. Test Database Connection
```bash
cd telegram_bot_python
python3 -c "from database import create_pool; import asyncio; asyncio.run(create_pool()); print('Database connection OK')"
```

### 2. Test Bot Locally First
```bash
python3 main.py
# Send a message to your bot on Telegram
# Press Ctrl+C to stop
```

### 3. Check Bot Logs
```bash
tail -f telegram_bot_python/bot.log
# or
tail -f telegram_bot_python/bot_error.log
```

---

## Monitoring and Maintenance

### Check if Bot is Running
```bash
ps aux | grep "python.*main.py"
```

### View Bot Logs
```bash
tail -f telegram_bot_python/bot.log
```

### Restart Bot
```bash
# Find process
ps aux | grep "python.*main.py"

# Kill process
kill <PID>

# Restart (using your chosen method)
```

### Update Bot Code
1. Upload new code via FTP/SFTP
2. Restart the bot (kill and restart)

---

## Troubleshooting

### Bot Stops After Some Time
- **Solution**: Use the keep-alive script (Solution 2)
- **Check**: Server resource limits in Plesk

### Database Connection Errors
- **Check**: Database credentials in `config/settings.py`
- **Check**: MySQL service is running
- **Check**: Database user has proper permissions

### Python Not Found
- **Check**: Python path: `which python3`
- **Update**: Script paths to use full Python path

### Permission Denied
- **Fix**: `chmod +x keep_alive.sh`
- **Check**: File ownership

### Bot Not Responding
- **Check**: Bot token is correct
- **Check**: Internet connectivity
- **Check**: Firewall allows outbound connections

---

## Security Best Practices

1. **Never commit credentials** to Git
2. **Use environment variables** for sensitive data (if possible)
3. **Restrict file permissions**: `chmod 600 config/settings.py`
4. **Keep Python packages updated**: `pip3 install --upgrade python-telegram-bot`
5. **Monitor logs** regularly for suspicious activity

---

## Next Steps

1. Choose the solution that fits your access level
2. Update database configuration
3. Test locally first
4. Deploy using your chosen method
5. Monitor for 24-48 hours
6. Set up log rotation if needed

---

## Support

If you encounter issues:
1. Check bot logs: `bot.log` and `bot_error.log`
2. Check Plesk error logs
3. Verify database connection
4. Test bot token with Telegram API

---

## Quick Reference Commands

```bash
# Start bot in screen
screen -S bot
python3 main.py
# Ctrl+A, D to detach

# Check if running
ps aux | grep python

# View logs
tail -f bot.log

# Restart bot
pkill -f "python.*main.py"
python3 main.py &
```

