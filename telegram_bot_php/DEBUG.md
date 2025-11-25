# Debugging 500 Error

## Step-by-Step Debugging

### Step 1: Test Basic PHP
Visit:
```
https://www.netsabingo.et/telegram_bot_php/test_simple.php
```

This will show:
- ✅ If PHP is working
- ✅ If files exist
- ✅ If config.php can be loaded
- ✅ What errors exist

### Step 2: Check Specific Files

#### Test 1: Simple Dashboard
Try the simplified dashboard:
```
https://www.netsabingo.et/telegram_bot_php/bot_dashboard_simple.php?key=netsabingo_bot_2024_secure_key
```

#### Test 2: Manager API
Test the API directly:
```
https://www.netsabingo.et/telegram_bot_php/bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key
```

### Step 3: Common Issues & Fixes

#### Issue 1: Config.php Syntax Error
**Symptom:** test_simple.php shows parse error

**Fix:**
1. Open `config.php`
2. Check for:
   - Missing semicolons (;)
   - Missing quotes
   - Unclosed brackets
3. Fix syntax errors

#### Issue 2: Database Connection Error
**Symptom:** Database connection fails

**Fix:**
1. Update `config.php`:
   ```php
   define('DB_USER', 'correct_username');
   define('DB_PASSWORD', 'correct_password');
   ```

#### Issue 3: Missing Constants
**Symptom:** Constants not defined

**Fix:**
1. Make sure all constants in `config.php` are defined
2. Check for typos

### Step 4: Check PHP Error Logs

In Plesk:
1. Go to **Logs** → **Error Log**
2. Look for errors related to:
   - `bot_dashboard.php`
   - `bot_manager.php`
   - `config.php`

### Step 5: Manual Testing

Create a test file `test.php`:
```php
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
echo "PHP Working!";
?>
```

If this works, PHP is fine. The issue is in the bot files.

### Step 6: Isolate the Problem

1. **Test config.php alone:**
   ```php
   <?php
   require_once 'config.php';
   echo "Config loaded!";
   ?>
   ```

2. **Test bot_manager.php alone:**
   Visit: `bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key`

3. **Test dashboard alone:**
   Visit: `bot_dashboard_simple.php?key=netsabingo_bot_2024_secure_key`

### Quick Fixes

#### Fix 1: Remove Error Display (if showing)
In `config.php`, change:
```php
ini_set('display_errors', 0); // Hide errors
```

#### Fix 2: Check File Permissions
Make sure files are readable:
- `config.php` - 644
- `bot_dashboard.php` - 644
- `bot_manager.php` - 644

#### Fix 3: Check PHP Version
Make sure PHP 7.4+ is enabled in Plesk

## Still Not Working?

1. Run `test_simple.php` and share the output
2. Check PHP error logs in Plesk
3. Try `bot_dashboard_simple.php` (simpler version)
4. Test `bot_manager.php` directly

The simplified dashboard should work even if config.php has issues!

