#!/bin/bash
# Complete Installation and Setup Script
# Run this once to set up everything

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "=========================================="
echo "NetSa Bingo Bot - Installation Script"
echo "=========================================="
echo ""

# Check Python
echo "1. Checking Python installation..."
if command -v python3 &> /dev/null; then
    PYTHON_VERSION=$(python3 --version)
    echo "   ✅ Found: $PYTHON_VERSION"
    PYTHON_CMD="python3"
elif command -v python &> /dev/null; then
    PYTHON_VERSION=$(python --version)
    echo "   ✅ Found: $PYTHON_VERSION"
    PYTHON_CMD="python"
else
    echo "   ❌ Python not found!"
    echo "   Please install Python 3.7 or higher"
    exit 1
fi

# Check if pip is available
echo ""
echo "2. Checking pip installation..."
if command -v pip3 &> /dev/null; then
    echo "   ✅ pip3 found"
    PIP_CMD="pip3"
elif command -v pip &> /dev/null; then
    echo "   ✅ pip found"
    PIP_CMD="pip"
else
    echo "   ⚠️  pip not found, but continuing..."
    PIP_CMD=""
fi

# Install dependencies
if [ -n "$PIP_CMD" ] && [ -f "requirements.txt" ]; then
    echo ""
    echo "3. Installing Python dependencies..."
    $PIP_CMD install -r requirements.txt
    if [ $? -eq 0 ]; then
        echo "   ✅ Dependencies installed"
    else
        echo "   ⚠️  Some dependencies may have failed to install"
    fi
fi

# Check configuration
echo ""
echo "4. Checking configuration..."
if [ ! -f "config/settings.py" ]; then
    echo "   ❌ config/settings.py not found!"
    exit 1
fi

# Check if password is set
if grep -q 'DB_PASSWORD = ""' config/settings.py; then
    echo "   ⚠️  WARNING: Database password is empty!"
    echo "   Please edit config/settings.py and set DB_PASSWORD"
    echo ""
    read -p "   Do you want to edit it now? (y/n) " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        ${EDITOR:-nano} config/settings.py
    fi
fi

# Test database connection
echo ""
echo "5. Testing database connection..."
$PYTHON_CMD -c "
import sys
sys.path.insert(0, '.')
try:
    from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT
    import mysql.connector
    conn = mysql.connector.connect(
        host=DB_HOST,
        user=DB_USER,
        password=DB_PASSWORD,
        database=DB_NAME,
        port=DB_PORT
    )
    print('   ✅ Database connection successful!')
    conn.close()
except Exception as e:
    print(f'   ❌ Database connection failed: {e}')
    print('   Please check your database credentials in config/settings.py')
    sys.exit(1)
"

if [ $? -ne 0 ]; then
    echo ""
    echo "❌ Installation incomplete. Please fix database configuration."
    exit 1
fi

# Make scripts executable
echo ""
echo "6. Setting up scripts..."
chmod +x run_bot.sh keep_alive.sh start_bot.sh stop_bot.sh install_and_run.sh 2>/dev/null
echo "   ✅ Scripts are now executable"

# Show next steps
echo ""
echo "=========================================="
echo "✅ Installation Complete!"
echo "=========================================="
echo ""
echo "Next steps:"
echo ""
echo "1. Test the bot manually:"
echo "   ./run_bot.sh start"
echo ""
echo "2. Check status:"
echo "   ./run_bot.sh status"
echo ""
echo "3. View logs:"
echo "   ./run_bot.sh logs"
echo ""
echo "4. Set up Plesk Task Scheduler:"
echo "   - Go to Plesk > Tools & Settings > Task Scheduler"
echo "   - Add new task"
echo "   - Command: $(pwd)/run_bot.sh start"
echo "   - Run: Every 5 minutes"
echo ""
echo "5. Monitor the bot:"
echo "   tail -f bot.log"
echo "   tail -f bot_status.log"
echo ""
echo "=========================================="

