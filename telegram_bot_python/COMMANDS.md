# Bot Management Commands

## Quick Command Reference

All commands should be run from the `telegram_bot_python` directory.

### Basic Commands

```bash
# Start the bot
./run_bot.sh start

# Stop the bot
./run_bot.sh stop

# Restart the bot
./run_bot.sh restart

# Check bot status
./run_bot.sh status

# View recent logs
./run_bot.sh logs

# View error logs
./run_bot.sh errors
```

### Installation

```bash
# Run complete installation and setup
./install_and_run.sh
```

### Manual Testing

```bash
# Test bot manually (foreground)
python3 main.py

# Test bot in background
nohup python3 main.py >> bot.log 2>> bot_error.log &
```

### Monitoring

```bash
# Watch logs in real-time
tail -f bot.log

# Watch error logs
tail -f bot_error.log

# Watch status logs
tail -f bot_status.log

# Check if bot is running
ps aux | grep "python.*main.py"
```

### Plesk Task Scheduler Command

Use this exact command in Plesk > Tools & Settings > Task Scheduler:

```
/home/netsabingo/httpdocs/netsabingo/telegram_bot_python/run_bot.sh start
```

Or if that path doesn't work:

```
/var/www/vhosts/netsabingo.et/httpdocs/netsabingo/telegram_bot_python/run_bot.sh start
```

**Settings:**
- Run: Every 5 minutes
- Run as: netsabingo

## File Locations

- **Bot directory**: `httpdocs/netsabingo/telegram_bot_python/`
- **Configuration**: `config/settings.py`
- **Logs**: 
  - `bot.log` - Standard output
  - `bot_error.log` - Errors
  - `bot_status.log` - Status messages
- **PID file**: `bot.pid` - Process ID

## Troubleshooting

### Bot won't start?
```bash
# Check Python
python3 --version

# Check dependencies
pip3 list | grep telegram

# Test database connection
python3 -c "from config.settings import *; import mysql.connector; mysql.connector.connect(host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASSWORD, database=DB_NAME)"
```

### Check permissions
```bash
chmod +x run_bot.sh
chmod +x keep_alive.sh
chmod +x install_and_run.sh
```

### View full error details
```bash
cat bot_error.log
tail -n 50 bot_status.log
```

