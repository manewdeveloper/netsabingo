# NetSa Bingo Telegram Bot

This is the Python Telegram bot for NetSa Bingo that handles user registration, profile management, and user interactions.

## Files

- `main.py` - Main bot entry point (consolidated version for PythonAnywhere)
- `handlers.py` - Message and command handlers
- `callbacks.py` - Callback query handlers
- `database.py` - Database connection and utilities
- `menu.py` - Menu generation functions
- `notifications.py` - Notification sending functions
- `config/settings.py` - Configuration (UPDATE WITH PRODUCTION CREDENTIALS)

## Deployment Options

### PythonAnywhere (Recommended for Remote Database)

**See `PYTHONANYWHERE_SETUP.md` for detailed setup instructions.**

The bot is configured to run on PythonAnywhere while connecting to your remote Plesk MySQL database.

Quick setup:
1. Update `config/settings.py` with your remote Plesk database credentials
2. Upload files to PythonAnywhere
3. Install dependencies: `pip3 install -r requirements.txt`
4. Configure database connection (see PYTHONANYWHERE_SETUP.md)
5. Run as Always-On Task in PythonAnywhere

### Local/Plesk Deployment

For local deployment or Plesk servers that support Python:

1. Update `config/settings.py` with your database credentials
2. Install dependencies: `pip3 install -r requirements.txt`
3. Test: `python3 main.py`
4. Use provided shell scripts for deployment

## Database Connection

### Remote Connection (PythonAnywhere → Plesk)

The bot connects to your remote Plesk MySQL database. You need to:

1. **Configure `config/settings.py`:**
   - Set `DB_HOST` to your Plesk server's public IP or domain
   - Set `DB_USER` and `DB_PASSWORD` with remote access credentials
   - Set `DB_NAME` to your database name

2. **Enable Remote MySQL Access on Plesk:**
   - Allow remote connections in Plesk MySQL settings
   - Create MySQL user with remote access privileges
   - Configure firewall to allow port 3306

See `PYTHONANYWHERE_SETUP.md` for detailed instructions.

### Local Connection

For local connections, use `localhost` as `DB_HOST` in `config/settings.py`.

## Logs

- `bot.log` - Standard output
- `bot_error.log` - Error output
- `bot_status.log` - Keep-alive script status

## Requirements

- Python 3.7+
- python-telegram-bot >= 20.0
- mysql-connector-python >= 8.0.0

Install: `pip3 install -r requirements.txt`


