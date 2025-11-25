# Fixing 500 Internal Server Error

## Quick Fix Steps

### Step 1: Test Configuration
Visit this URL to check for errors:
```
https://www.netsabingo.et/telegram_bot_php/test_config.php
```

This will show you:
- ✅ If config.php exists
- ✅ If config.php loads without errors
- ✅ If all constants are defined
- ✅ If database connection works

### Step 2: Check Common Issues

#### Issue 1: Database Connection Error
**Problem:** Database credentials are wrong or database doesn't exist

**Fix:**
1. Edit `config.php`
2. Update:
   ```php
   define('DB_USER', 'your_correct_username');
   define('DB_PASSWORD', 'your_correct_password');
   define('DB_NAME', 'bingowebsite');
   ```

#### Issue 2: PHP Syntax Error
**Problem:** There's a syntax error in config.php or other files

**Fix:**
1. Check PHP error logs in Plesk
2. Look for syntax errors
3. Fix any missing semicolons, brackets, etc.

#### Issue 3: Missing Constants
**Problem:** Required constants are not defined

**Fix:**
1. Make sure all constants in `config.php` are defined
2. Check for typos in constant names

### Step 3: Check PHP Error Logs

In Plesk:
1. Go to **Logs** section
2. Check **Error Log**
3. Look for errors related to `bot_dashboard.php`

### Step 4: Test Files Individually

Test each file:
1. `test_config.php` - Tests configuration
2. `bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key` - Tests API
3. `bot_dashboard.php?key=netsabingo_bot_2024_secure_key` - Tests dashboard

### Step 5: Common Solutions

#### Solution 1: Fix Database Password
If database password is empty, set it:
```php
define('DB_PASSWORD', 'your_password');
```

#### Solution 2: Check File Permissions
Make sure files are readable:
- `config.php` - Should be readable
- `bot_dashboard.php` - Should be executable
- `bot_manager.php` - Should be executable

#### Solution 3: Check PHP Version
Make sure PHP version is 7.4 or higher:
- Check in Plesk PHP settings
- Update if needed

### Step 6: Enable Error Display (Temporary)

If you need to see errors, add to top of `bot_dashboard.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

**⚠️ Remove this in production!**

## Still Having Issues?

1. Check `test_config.php` output
2. Check PHP error logs in Plesk
3. Verify database credentials
4. Test database connection separately

## Quick Test

Run this in browser:
```
https://www.netsabingo.et/telegram_bot_php/test_config.php
```

This will show you exactly what's wrong!

