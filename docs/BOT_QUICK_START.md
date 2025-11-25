# Quick Start Guide - Deploy Bot on Plesk

## Step-by-Step Instructions

### Step 1: Get Your Database Credentials from Plesk

1. Log into Plesk
2. Go to **Databases** > **Your Database** (bingowebsite)
3. Click **View Connection Details**
4. Note down:
   - Database name: `bingowebsite`
   - Database user: `your_db_user`
   - Database password: `your_password`
   - Host: Usually `localhost`

### Step 2: Update Bot Configuration

1. Edit `telegram_bot_python/config/settings.py`
2. Update these values:
   ```python
   DB_USER = "your_plesk_db_user"
   DB_PASSWORD = "your_plesk_db_password"
   DB_NAME = "bingowebsite"
   DB_HOST = "localhost"
   ```

### Step 3: Choose Your Deployment Method

#### Option A: If You Have SSH Access (RECOMMENDED)

1. Connect via SSH:
   ```bash
   ssh your_username@your_server
   ```

2. Navigate to your project:
   ```bash
   cd ~/domains/yourdomain.com/public_html/netsabingo/telegram_bot_python
   ```

3. Install dependencies:
   ```bash
   pip3 install -r requirements.txt
   ```

4. Test the bot:
   ```bash
   python3 main.py
   # Press Ctrl+C after testing
   ```

5. Run in screen (detached):
   ```bash
   screen -S bot
   python3 main.py
   # Press Ctrl+A, then D to detach
   ```

6. To check if running:
   ```bash
   screen -r bot  # Reattach
   ps aux | grep python  # Check process
   ```

#### Option B: If You Only Have Plesk Access (No SSH)

1. Upload all files via FTP/SFTP to your server

2. In Plesk, go to **Tools & Settings** > **Task Scheduler**

3. Click **Add Task**

4. Configure:
   - **Run**: Every 5 minutes
   - **Command**: 
     ```bash
     /path/to/netsabingo/telegram_bot_python/keep_alive.sh
     ```
   - **Run as**: Your user account

5. Make script executable (via SSH or Plesk File Manager):
   - Right-click `keep_alive.sh` > Properties > Set executable

### Step 4: Test the Bot

1. Send a message to your bot on Telegram: `@netsabingobot`
2. The bot should respond
3. Check logs:
   ```bash
   tail -f telegram_bot_python/bot.log
   ```

### Step 5: Monitor

- Check bot status: `ps aux | grep python`
- View logs: `tail -f telegram_bot_python/bot.log`
- Check keep-alive script: `tail -f telegram_bot_python/bot_status.log`

## Troubleshooting

### Bot Not Responding?
1. Check if running: `ps aux | grep python`
2. Check logs: `cat telegram_bot_python/bot_error.log`
3. Test database connection (see deployment guide)

### Database Connection Error?
1. Verify credentials in `config/settings.py`
2. Test connection from Plesk > Databases > phpMyAdmin
3. Check MySQL service is running

### Bot Stops After Some Time?
- Use the keep-alive script (Option B above)
- Check server resource limits in Plesk

## Need More Help?

See the full guide: `docs/BOT_DEPLOYMENT_GUIDE.md`


