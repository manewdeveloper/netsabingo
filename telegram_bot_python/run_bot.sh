#!/bin/bash
# Full-Featured Bot Runner Script for Plesk
# This script can be run via Plesk Task Scheduler or manually
# It handles all aspects of bot deployment without SSH access

# Get the directory where this script is located
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# Configuration
BOT_LOG="$SCRIPT_DIR/bot.log"
ERROR_LOG="$SCRIPT_DIR/bot_error.log"
STATUS_LOG="$SCRIPT_DIR/bot_status.log"
PID_FILE="$SCRIPT_DIR/bot.pid"
MAX_LOG_SIZE=10485760  # 10MB
MAX_LOGS=5  # Keep 5 old logs

# Function to log messages with timestamp
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$STATUS_LOG"
}

# Function to rotate logs if they get too large
rotate_logs() {
    if [ -f "$BOT_LOG" ] && [ $(stat -f%z "$BOT_LOG" 2>/dev/null || stat -c%s "$BOT_LOG" 2>/dev/null) -gt $MAX_LOG_SIZE ]; then
        mv "$BOT_LOG" "${BOT_LOG}.old.$(date +%s)"
        touch "$BOT_LOG"
        log_message "Rotated bot.log"
    fi
    
    if [ -f "$ERROR_LOG" ] && [ $(stat -f%z "$ERROR_LOG" 2>/dev/null || stat -c%s "$ERROR_LOG" 2>/dev/null) -gt $MAX_LOG_SIZE ]; then
        mv "$ERROR_LOG" "${ERROR_LOG}.old.$(date +%s)"
        touch "$ERROR_LOG"
        log_message "Rotated bot_error.log"
    fi
    
    # Clean up old logs (keep only MAX_LOGS)
    ls -t ${BOT_LOG}.old.* 2>/dev/null | tail -n +$((MAX_LOGS + 1)) | xargs rm -f 2>/dev/null
    ls -t ${ERROR_LOG}.old.* 2>/dev/null | tail -n +$((MAX_LOGS + 1)) | xargs rm -f 2>/dev/null
}

# Function to check if Python is available
check_python() {
    if command -v python3 &> /dev/null; then
        PYTHON_CMD="python3"
        return 0
    elif command -v python &> /dev/null; then
        PYTHON_CMD="python"
        return 0
    else
        log_message "ERROR: Python not found. Please install Python 3.7+"
        return 1
    fi
}

# Function to check if bot is running
is_bot_running() {
    if [ -f "$PID_FILE" ]; then
        PID=$(cat "$PID_FILE")
        if ps -p "$PID" > /dev/null 2>&1; then
            # Verify it's actually the bot process
            if ps -p "$PID" -o args= | grep -q "main.py"; then
                return 0
            else
                # PID file exists but process is not the bot
                rm -f "$PID_FILE"
            fi
        else
            # PID file exists but process is dead
            rm -f "$PID_FILE"
        fi
    fi
    
    # Check by process name as fallback
    if pgrep -f "python.*main.py" > /dev/null 2>&1; then
        return 0
    fi
    
    return 1
}

# Function to get bot PID
get_bot_pid() {
    if [ -f "$PID_FILE" ]; then
        PID=$(cat "$PID_FILE")
        if ps -p "$PID" > /dev/null 2>&1; then
            echo "$PID"
            return
        fi
    fi
    
    # Fallback: find by process name
    pgrep -f "python.*main.py" | head -1
}

# Function to start the bot
start_bot() {
    if is_bot_running; then
        PID=$(get_bot_pid)
        log_message "Bot is already running (PID: $PID)"
        return 1
    fi
    
    log_message "Starting NetSa Bingo Telegram Bot..."
    
    # Rotate logs if needed
    rotate_logs
    
    # Check Python
    if ! check_python; then
        return 1
    fi
    
    # Check if main.py exists
    if [ ! -f "main.py" ]; then
        log_message "ERROR: main.py not found in $SCRIPT_DIR"
        return 1
    fi
    
    # Check if config exists
    if [ ! -f "config/settings.py" ]; then
        log_message "ERROR: config/settings.py not found"
        return 1
    fi
    
    # Start bot in background
    log_message "Executing: $PYTHON_CMD main.py"
    nohup $PYTHON_CMD main.py >> "$BOT_LOG" 2>> "$ERROR_LOG" &
    
    BOT_PID=$!
    echo "$BOT_PID" > "$PID_FILE"
    
    # Wait a moment to check if it started
    sleep 3
    
    # Verify it's still running
    if ps -p "$BOT_PID" > /dev/null 2>&1; then
        log_message "✅ Bot started successfully (PID: $BOT_PID)"
        log_message "📝 Logs: $BOT_LOG"
        log_message "❌ Error logs: $ERROR_LOG"
        return 0
    else
        log_message "❌ ERROR: Bot failed to start. Check $ERROR_LOG for details"
        rm -f "$PID_FILE"
        return 1
    fi
}

# Function to stop the bot
stop_bot() {
    if ! is_bot_running; then
        log_message "Bot is not running"
        return 0
    fi
    
    PID=$(get_bot_pid)
    if [ -z "$PID" ]; then
        log_message "Could not find bot process"
        rm -f "$PID_FILE"
        return 1
    fi
    
    log_message "Stopping bot (PID: $PID)..."
    
    # Try graceful shutdown first
    kill "$PID" 2>/dev/null
    
    # Wait up to 10 seconds
    for i in {1..10}; do
        if ! ps -p "$PID" > /dev/null 2>&1; then
            log_message "✅ Bot stopped gracefully"
            rm -f "$PID_FILE"
            return 0
        fi
        sleep 1
    done
    
    # Force kill if still running
    if ps -p "$PID" > /dev/null 2>&1; then
        log_message "Force stopping bot..."
        kill -9 "$PID" 2>/dev/null
        sleep 1
        rm -f "$PID_FILE"
        log_message "✅ Bot force stopped"
    fi
    
    return 0
}

# Function to restart the bot
restart_bot() {
    log_message "Restarting bot..."
    stop_bot
    sleep 2
    start_bot
}

# Function to show bot status
show_status() {
    echo "=========================================="
    echo "NetSa Bingo Telegram Bot Status"
    echo "=========================================="
    echo ""
    
    if is_bot_running; then
        PID=$(get_bot_pid)
        echo "✅ Status: RUNNING"
        echo "📌 PID: $PID"
        echo "📁 Directory: $SCRIPT_DIR"
        echo ""
        echo "Recent logs:"
        tail -n 5 "$STATUS_LOG" 2>/dev/null || echo "No status log"
    else
        echo "❌ Status: NOT RUNNING"
        echo ""
        if [ -f "$ERROR_LOG" ]; then
            echo "Last error:"
            tail -n 3 "$ERROR_LOG"
        fi
    fi
    
    echo ""
    echo "Log files:"
    echo "  Status: $STATUS_LOG"
    echo "  Output: $BOT_LOG"
    echo "  Errors: $ERROR_LOG"
    echo ""
}

# Function to show logs
show_logs() {
    if [ "$1" = "error" ]; then
        tail -n 50 "$ERROR_LOG" 2>/dev/null || echo "No error log"
    else
        tail -n 50 "$BOT_LOG" 2>/dev/null || echo "No bot log"
    fi
}

# Main script logic
case "${1:-start}" in
    start)
        start_bot
        ;;
    stop)
        stop_bot
        ;;
    restart)
        restart_bot
        ;;
    status)
        show_status
        ;;
    logs)
        show_logs
        ;;
    errors)
        show_logs error
        ;;
    *)
        echo "Usage: $0 {start|stop|restart|status|logs|errors}"
        echo ""
        echo "Commands:"
        echo "  start   - Start the bot"
        echo "  stop    - Stop the bot"
        echo "  restart - Restart the bot"
        echo "  status  - Show bot status"
        echo "  logs    - Show recent bot logs"
        echo "  errors  - Show recent error logs"
        exit 1
        ;;
esac

exit $?

