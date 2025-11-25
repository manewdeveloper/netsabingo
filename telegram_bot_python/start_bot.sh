#!/bin/bash
# Start Script for NetSa Bingo Telegram Bot
# Use this to manually start the bot

# Get the directory where this script is located
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# Check if bot is already running
if pgrep -f "python.*main.py" > /dev/null; then
    echo "Bot is already running (PID: $(pgrep -f 'python.*main.py'))"
    echo "To stop it, run: pkill -f 'python.*main.py'"
    exit 1
fi

# Check if Python is available
if ! command -v python3 &> /dev/null; then
    echo "ERROR: python3 not found in PATH"
    exit 1
fi

# Start the bot
echo "Starting NetSa Bingo Telegram Bot..."
echo "Logs will be written to: bot.log and bot_error.log"
echo "Press Ctrl+C to stop"

# Run bot in foreground (for testing)
python3 main.py

# If you want to run in background instead, uncomment the line below:
# nohup python3 main.py >> bot.log 2>> bot_error.log &

