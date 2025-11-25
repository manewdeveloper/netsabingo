# Fix Database Connection - Quick Guide

## Problem
Error: `Unknown MySQL server host 'mysql-db03.remote'`

## Solution

### Step 1: Update `config/settings.py` on PythonAnywhere

Edit the file and change:

```python
DB_HOST = "netsabingo.et"  # Use your domain
DB_PORT = 3306
DB_USER = "your_db_username"  # Your actual MySQL username
DB_PASSWORD = "your_db_password"  # Your actual MySQL password
DB_NAME = "bingowebsite"
```

### Step 2: Find Your Actual Server IP (If domain doesn't work)

If `netsabingo.et` doesn't work, find the IP address:

**Option A: From Plesk**
1. Go to **Plesk > Tools & Settings > IP Addresses**
2. Find your server's public IP address
3. Use that IP in `DB_HOST` instead of domain

**Option B: From Command Line**
```bash
# In PythonAnywhere bash console
nslookup netsabingo.et
# or
ping netsabingo.et
```

**Option C: From DNS**
- Check your domain's A record
- Use the IP address shown there

### Step 3: Test Connection

In PythonAnywhere bash console:

```bash
cd ~/mysite  # or wherever your bot files are
python3 -c "from config.settings import *; from database import create_pool; import asyncio; asyncio.run(create_pool()); print('✅ Database connection successful!')"
```

### Step 4: If Still Failing - Try IP Address

If domain doesn't work, try using the IP address directly:

```python
DB_HOST = "123.45.67.89"  # Replace with your actual server IP
```

### Step 5: Verify MySQL User Has Remote Access

In Plesk phpMyAdmin, run:

```sql
-- Check current user privileges
SHOW GRANTS FOR 'your_db_username'@'%';

-- If not exists, grant remote access
GRANT ALL PRIVILEGES ON bingowebsite.* TO 'your_db_username'@'%' IDENTIFIED BY 'your_password';
FLUSH PRIVILEGES;
```

### Step 6: Check Firewall

Ensure port 3306 is open:
- Plesk > Tools & Settings > Firewall
- Add rule: Port 3306, Protocol TCP, Allow

## Common Issues

**Issue: "Unknown MySQL server host"**
- ✅ Use `netsabingo.et` or actual IP address
- ✅ Don't use internal hostnames like `mysql-db03.remote`

**Issue: "Access denied"**
- ✅ Check username and password
- ✅ Ensure user has `@'%'` privileges (not just `@'localhost'`)

**Issue: "Connection timeout"**
- ✅ Check firewall allows port 3306
- ✅ Verify MySQL allows remote connections in Plesk

## Quick Test Commands

```bash
# Test DNS resolution
nslookup netsabingo.et

# Test port connectivity
telnet netsabingo.et 3306
# or
nc -zv netsabingo.et 3306

# Test MySQL connection
mysql -h netsabingo.et -u your_username -p -e "SELECT 1"
```

