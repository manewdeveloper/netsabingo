# ✅ Bot Deployment - Ready to Deploy!

Your Python Telegram bot is now fully configured and ready to deploy on Plesk.

## 📋 What Has Been Done

1. ✅ **Updated database configuration** with your Plesk settings:
   - Host: `mysql-db03.remote`
   - Port: `33636`
   - User: `netsabingo`
   - Database: `bingowebsite`

2. ✅ **Created full-featured management scripts**:
   - `run_bot.sh` - Main bot runner (start/stop/restart/status)
   - `install_and_run.sh` - Complete installation script
   - `keep_alive.sh` - Keep-alive script for cron
   - `start_bot.sh` / `stop_bot.sh` - Simple start/stop scripts

3. ✅ **Enhanced bot with**:
   - Database reconnection retry logic
   - Better error handling
   - Automatic log rotation
   - Process management

4. ✅ **Created documentation**:
   - `docs/PLESK_DEPLOYMENT_STEPS.md` - Step-by-step guide
   - `docs/BOT_DEPLOYMENT_GUIDE.md` - Full deployment guide
   - `telegram_bot_python/COMMANDS.md` - Command reference

## 🚀 Quick Start (3 Steps)

### Step 1: Update Database Password

Edit `telegram_bot_python/config/settings.py` and set your database password:

```python
DB_PASSWORD = "YOUR_ACTUAL_PASSWORD_HERE"  # Get from Plesk > Databases
```

### Step 2: Upload to Server

Upload the entire `telegram_bot_python` folder to:
```
httpdocs/netsabingo/telegram_bot_python/
```

### Step 3: Set Up Plesk Task Scheduler

1. Go to **Plesk > Tools & Settings > Task Scheduler**
2. Click **Add Task**
3. Configure:
   - **Task name**: `NetSa Bingo Bot Keep-Alive`
   - **Run**: `Every 5 minutes`
   - **Command**: 
     ```
     /home/netsabingo/httpdocs/netsabingo/telegram_bot_python/run_bot.sh start
     ```
   - **Run as**: `netsabingo`
4. Save

## 📝 Important: Before You Deploy

### ⚠️ You Need to Do:

1. **Set Database Password**:
   - Open `telegram_bot_python/config/settings.py`
   - Find: `DB_PASSWORD = ""`
   - Replace with your actual password from Plesk

2. **Install Python Dependencies** (if possible):
   - If you have Terminal access in Plesk:
     ```bash
     cd httpdocs/netsabingo/telegram_bot_python
     pip3 install -r requirements.txt
     ```
   - Or contact EthioTelecom to enable SSH temporarily

3. **Test First**:
   - After uploading, test manually:
     ```bash
     cd httpdocs/netsabingo/telegram_bot_python
     ./run_bot.sh start
     ./run_bot.sh status
     ```

## 🎯 How It Works

1. **Plesk Task Scheduler** runs `run_bot.sh start` every 5 minutes
2. **run_bot.sh** checks if bot is already running
3. If not running, it starts the bot in the background
4. Bot connects to your database and starts listening for Telegram messages
5. Logs are automatically saved and rotated

## 📊 Monitoring

After deployment, monitor the bot:

```bash
# Check status
./run_bot.sh status

# View logs
./run_bot.sh logs

# View errors
./run_bot.sh errors
```

## 🔧 Available Commands

All commands run from `telegram_bot_python/` directory:

| Command | Description |
|---------|-------------|
| `./run_bot.sh start` | Start the bot |
| `./run_bot.sh stop` | Stop the bot |
| `./run_bot.sh restart` | Restart the bot |
| `./run_bot.sh status` | Check if bot is running |
| `./run_bot.sh logs` | View recent logs |
| `./run_bot.sh errors` | View error logs |

## 📚 Documentation

- **Quick Start**: `docs/PLESK_DEPLOYMENT_STEPS.md`
- **Full Guide**: `docs/BOT_DEPLOYMENT_GUIDE.md`
- **Commands**: `telegram_bot_python/COMMANDS.md`

## ✅ Checklist Before Deploying

- [ ] Database password set in `config/settings.py`
- [ ] All files uploaded to server
- [ ] Python dependencies installed (if possible)
- [ ] Tested bot manually first
- [ ] Plesk Task Scheduler configured
- [ ] Verified bot responds on Telegram

## 🆘 Troubleshooting

### Bot Not Starting?
1. Check `bot_error.log` for specific errors
2. Verify database password is correct
3. Check Python is installed: `python3 --version`
4. Check dependencies: `pip3 list | grep telegram`

### Database Connection Failed?
1. Verify credentials in `config/settings.py`
2. Test connection from Plesk > Databases > phpMyAdmin
3. Check if MySQL service is running

### Task Scheduler Not Working?
1. Verify the exact path to `run_bot.sh`
2. Check file permissions: `chmod +x run_bot.sh`
3. Test command manually in Terminal

## 🎉 You're Ready!

Once you:
1. Set the database password
2. Upload files to server
3. Set up Plesk Task Scheduler

Your bot will run 24/7 and share the same database with your PHP website!

---

**Need Help?** Check the detailed guides in the `docs/` folder.

