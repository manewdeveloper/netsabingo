# Configuration Reference

## Quick Configuration Checklist

### 1. Database Settings (`config/settings.py`)

```python
# Remote Plesk MySQL Connection (for PythonAnywhere)
DB_HOST = "your-plesk-server-ip-or-domain.com"  # ⚠️ CHANGE THIS
DB_PORT = 3306
DB_USER = "your_db_username"  # ⚠️ CHANGE THIS
DB_PASSWORD = "your_db_password"  # ⚠️ CHANGE THIS
DB_NAME = "bingowebsite"  # ⚠️ CHANGE IF DIFFERENT
```

### 2. Bot Token (`config/settings.py`)

```python
BOT_TOKEN = "YOUR_BOT_TOKEN_FROM_BOTFATHER"  # ⚠️ ALREADY SET
```

### 3. Admin Settings (Optional)

```python
ADMIN_BOT_TOKEN = "YOUR_ADMIN_BOT_TOKEN"  # Optional
ADMIN_TELEGRAM_IDS = [123456789]  # ⚠️ ADD YOUR TELEGRAM ID
```

## Database Connection Test

Test your database connection:

```bash
python3 -c "
from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT
import mysql.connector
try:
    conn = mysql.connector.connect(
        host=DB_HOST,
        port=DB_PORT,
        user=DB_USER,
        password=DB_PASSWORD,
        database=DB_NAME
    )
    print('✅ Database connection successful!')
    conn.close()
except Exception as e:
    print(f'❌ Database connection failed: {e}')
"
```

## PythonAnywhere API Key

Your PythonAnywhere API key: `92201525c359a642579a1b0fce27c46c179d9d76`

## Important Notes

1. **Never commit `config/settings.py` with real credentials to Git**
2. For remote connections, ensure MySQL allows remote access
3. Check firewall settings if connection fails
4. Use strong passwords for database users

