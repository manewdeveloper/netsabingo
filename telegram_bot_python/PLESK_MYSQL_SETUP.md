# Plesk MySQL Remote Access Setup

## Step-by-Step Configuration

### 1. Configure MySQL User for Remote Access

In the Plesk dialog you're seeing:

**Option A: Allow from Any Host (Easiest for Testing)**
- Select: **"Allow remote connections from any host"**
- Click **OK** or **Apply**

**Option B: Allow from Specific IPs (More Secure)**
- Select: **"Allow remote connections from"**
- In the text field, enter: `%` (allows all IPs - use for testing)
- Or enter specific PythonAnywhere IP ranges if known
- Click **OK** or **Apply**

### 2. Create/Update MySQL User

After setting remote access, you need to ensure your database user has remote privileges:

1. Go to **Plesk > Databases**
2. Click on your database (`bingowebsite`)
3. Click **"Manage users"** or **"phpMyAdmin"**
4. In phpMyAdmin, run this SQL:

```sql
-- Grant remote access to your user
GRANT ALL PRIVILEGES ON bingowebsite.* TO 'your_db_username'@'%' IDENTIFIED BY 'your_password';
FLUSH PRIVILEGES;
```

Replace:
- `your_db_username` with your actual database username
- `your_password` with your actual password

### 3. Configure Firewall

Ensure port 3306 is open:

1. Go to **Plesk > Tools & Settings > Firewall**
2. Add rule for port **3306** (MySQL)
3. Allow from **Any** or specific IPs

### 4. Test Connection

From PythonAnywhere Bash console:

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
        database=DB_NAME,
        connect_timeout=10
    )
    print('✅ Database connection successful!')
    cursor = conn.cursor()
    cursor.execute('SELECT DATABASE()')
    result = cursor.fetchone()
    print(f'Connected to database: {result[0]}')
    conn.close()
except Exception as e:
    print(f'❌ Connection failed: {e}')
"
```

### 5. Common Issues

**Error: "Access denied for user"**
- Check username and password in `config/settings.py`
- Verify user has `@'%'` privileges (not just `@'localhost'`)

**Error: "Can't connect to MySQL server"**
- Check firewall allows port 3306
- Verify DB_HOST is correct (use IP or domain)
- Check MySQL is running on Plesk

**Error: "Connection timeout"**
- Increase `DB_CONNECT_TIMEOUT` in `config/settings.py`
- Check network connectivity from PythonAnywhere

### 6. Security Notes

⚠️ **Important Security Considerations:**

1. **After testing, restrict IP access:**
   - Instead of `%`, use specific PythonAnywhere IP ranges
   - Or use a VPN/SSH tunnel for more security

2. **Use strong passwords:**
   - Database passwords should be complex
   - Don't use default passwords

3. **Limit user privileges:**
   - Only grant necessary permissions
   - Don't use root user for bot

4. **Monitor connections:**
   - Check MySQL logs regularly
   - Monitor for suspicious activity

### 7. Finding Your Plesk Server IP/Domain

To find your Plesk server's public IP or domain:

1. Check your domain's DNS A record
2. Or check Plesk > Server Information
3. Use this in `config/settings.py` as `DB_HOST`

Example:
```python
DB_HOST = "yourdomain.com"  # or "123.45.67.89"
```

