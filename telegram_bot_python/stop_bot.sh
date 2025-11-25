#!/bin/bash
# Stop Script for NetSa Bingo Telegram Bot

# Find and kill the bot process
if pgrep -f "python.*main.py" > /dev/null; then
    PID=$(pgrep -f "python.*main.py")
    echo "Stopping bot (PID: $PID)..."
    kill $PID
    
    # Wait a moment
    sleep 2
    
    # Force kill if still running
    if pgrep -f "python.*main.py" > /dev/null; then
        echo "Force stopping bot..."
        kill -9 $PID
    fi
    
    echo "Bot stopped successfully"
else
    echo "Bot is not running"
fi


