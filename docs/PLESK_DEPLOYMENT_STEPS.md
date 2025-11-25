# Step-by-Step Plesk Deployment Instructions

Based on your Plesk configuration, follow these exact steps:

## Your Server Information
- **Domain**: netsabingo.et
- **Document Root**: `/httpdocs/netsabingo`
- **Database Host**: `mysql-db03.remote:33636`
- **Database Name**: `bingowebsite`
- **Database User**: `netsabingo`
- **SSH Access**: Forbidden (we'll use Task Scheduler)

## Step 1: Upload Bot Files to Server

1. **Via Plesk File Manager:**
   - Go to Plesk > Files
   - Navigate to `httpdocs/netsabingo/`
   - Upload the entire `telegram_bot_python` folder
   - Final path should be: `httpdocs/netsabingo/telegram_bot_python/`

2. **Or via FTP/SFTP:**
   - Connect to your server
   - Upload to: `/httpdocs/netsabingo/telegram_bot_python/`

## Step 2: Update Database Configuration

1. In Plesk File Manager, navigate to `telegram_bot_python/config/`
2. Edit `settings.py`
3. Update these lines with your actual password:
   ```python
   DB_HOST = "mysql-db03.remote"
   DB_PORT = 33636
   DB_USER = "netsabingo"
   DB_PASSWORD = "YOUR_ACTUAL_PASSWORD_HERE"  # Get from Plesk > Databases
   DB_NAME = "bingowebsite"
   ```

## Step 3: Install Python Dependencies

Since SSH is forbidden, you have two options:

### Option A: Request SSH Access (Recommended)
Contact your hosting provider (EthioTelecom) to enable SSH access temporarily to install dependencies.

### Option B: Use Plesk Terminal (if available)
1. Go to Plesk > Tools & Settings > Terminal
2. Navigate to bot directory:
   ```bash
   cd httpdocs/netsabingo/telegram_bot_python
   ```
3. Install dependencies:
   ```bash
   pip3 install -r requirements.txt
   ```
   Or if pip3 is not available:
   ```bash
   python3 -m pip install python-telegram-bot mysql-connector-python
   ```

## Step 4: Test the Bot Manually (First Time)

1. In Plesk Terminal, run:
   ```bash
   cd httpdocs/netsabingo/telegram_bot_python
   ./run_bot.sh start
   ```
2. Check if it's running:
   ```bash
   ./run_bot.sh status
   ```
3. Send a test message to your bot on Telegram
4. Check logs:
   ```bash
   ./run_bot.sh logs
   ```

## Step 5: Set Up Plesk Task Scheduler (Keep Bot Running)

1. **Go to Plesk:**
   - Tools & Settings > Task Scheduler
   - Click "Add Task"

2. **Configure the task:**
   - **Task name**: `NetSa Bingo Bot Keep-Alive`
   - **Run**: `Every 5 minutes`
   - **Command**: 
     ```
     /home/netsabingo/httpdocs/netsabingo/telegram_bot_python/run_bot.sh start
     ```
     OR if that path doesn't work, try:
     ```
     /var/www/vhosts/netsabingo.et/httpdocs/netsabingo/telegram_bot_python/run_bot.sh start
     ```
   - **Run as**: `netsabingo` (your system user)
   - **Description**: `Keeps NetSa Bingo Telegram Bot running continuously`

3. **Save the task**

## Step 6: Verify It's Working

1. **Check bot status** (via Terminal or wait 5 minutes):
   ```bash
   cd httpdocs/netsabingo/telegram_bot_python
   ./run_bot.sh status
   ```

2. **Send a message to your bot** on Telegram: `@netsabingobot`

3. **Check logs**:
   ```bash
   ./run_bot.sh logs
   ```

4. **Monitor for 24 hours** to ensure it stays running

## Troubleshooting

### Bot Not Starting?

1. **Check Python path:**
   ```bash
   which python3
   which python
   ```

2. **Check file permissions:**
   ```bash
   chmod +x run_bot.sh
   chmod +x keep_alive.sh
   ```

3. **Check database connection:**
   ```bash
   python3 -c "from config.settings import *; import mysql.connector; mysql.connector.connect(host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASSWORD, database=DB_NAME)"
   ```

4. **Check error logs:**
   ```bash
   cat bot_error.log
   ```

### Task Scheduler Not Working?

1. **Check the exact path:**
   - In Plesk File Manager, right-click `run_bot.sh`
   - Copy the full path
   - Use that exact path in Task Scheduler

2. **Test the command manually:**
   - Go to Terminal
   - Run the exact command from Task Scheduler
   - Check for errors

3. **Check Task Scheduler logs:**
   - Plesk > Tools & Settings > Task Scheduler
   - Click on your task
   - View execution history

### Database Connection Errors?

1. **Verify credentials:**
   - Plesk > Databases > bingowebsite > Connection information
   - Double-check all values match `config/settings.py`

2. **Test connection:**
   ```bash
   python3 -c "
   import mysql.connector
   conn = mysql.connector.connect(
       host='mysql-db03.remote',
       port=33636,
       user='netsabingo',
       password='YOUR_PASSWORD',
       database='bingowebsite'
   )
   print('Connection OK!')
   conn.close()
   "
   ```

## Monitoring Commands

```bash
# Check status
./run_bot.sh status

# View logs
./run_bot.sh logs

# View errors
./run_bot.sh errors

# Restart bot
./run_bot.sh restart

# Stop bot
./run_bot.sh stop
```

## File Locations

- **Bot directory**: `httpdocs/netsabingo/telegram_bot_python/`
- **Logs**: 
  - `bot.log` - Standard output
  - `bot_error.log` - Error output
  - `bot_status.log` - Status messages
- **PID file**: `bot.pid` - Process ID

## Important Notes

1. **Never commit `config/settings.py`** with real passwords to Git
2. **Keep logs rotated** - The script handles this automatically
3. **Monitor regularly** - Check logs at least once a day
4. **Update bot code** - Upload new files, then restart: `./run_bot.sh restart`

## Support

If you need help:
1. Check `bot_error.log` for specific errors
2. Check `bot_status.log` for status messages
3. Verify database connection
4. Test bot token with Telegram API

