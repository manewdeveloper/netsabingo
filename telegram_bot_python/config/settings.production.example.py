# config/settings.production.example.py
# 
# COPY THIS FILE TO settings.py AND UPDATE WITH YOUR PRODUCTION CREDENTIALS
# DO NOT COMMIT settings.py WITH REAL CREDENTIALS TO GIT!

BOT_TOKEN = "YOUR_BOT_TOKEN_HERE"  # Get from @BotFather on Telegram

# Admin Bot Configuration (for notifications)
ADMIN_BOT_TOKEN = "YOUR_ADMIN_BOT_TOKEN_HERE"  # Optional
ADMIN_TELEGRAM_IDS = [123456789]  # Add your admin Telegram ID here

# MySQL Database config - GET THESE FROM PLESK
# Plesk > Databases > Your Database > View Connection Details
DB_HOST = "localhost"  # Usually localhost on Plesk, or your MySQL host
DB_PORT = 3306
DB_USER = "plesk_db_user"  # Your Plesk database username
DB_PASSWORD = "your_secure_password"  # Your Plesk database password
DB_NAME = "bingowebsite"  # Your database name

# MySQL Database config (dictionary format for compatibility)
DB_CONFIG = {
    "host": DB_HOST,
    "port": DB_PORT,
    "user": DB_USER,
    "password": DB_PASSWORD,
    "db": DB_NAME,
}


