#!/bin/bash
# Keep-Alive Script for NetSa Bingo Telegram Bot
# This script checks if the bot is running and restarts it if needed
# Run this via cron every 5 minutes

# Get the directory where this script is located
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# Log file
LOG_FILE="$SCRIPT_DIR/bot_status.log"
BOT_LOG="$SCRIPT_DIR/bot.log"
ERROR_LOG="$SCRIPT_DIR/bot_error.log"

# Function to log messages
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" >> "$LOG_FILE"
}

# Check if Python is available
if ! command -v python3 &> /dev/null; then
    log_message "ERROR: python3 not found in PATH"
    exit 1
fi

# Check if bot is already running
if pgrep -f "python.*main.py" > /dev/null; then
    log_message "Bot is already running (PID: $(pgrep -f 'python.*main.py'))"
    exit 0
fi

# Bot is not running, start it
log_message "Bot is not running. Starting bot..."

# Start bot in background with nohup
nohup python3 main.py >> "$BOT_LOG" 2>> "$ERROR_LOG" &

# Wait a moment to check if it started successfully
sleep 2

# Check if bot started successfully
if pgrep -f "python.*main.py" > /dev/null; then
    log_message "Bot started successfully (PID: $(pgrep -f 'python.*main.py'))"
    exit 0
else
    log_message "ERROR: Failed to start bot. Check $ERROR_LOG for details"
    exit 1
fi


