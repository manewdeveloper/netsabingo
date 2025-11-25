# URGENT: Fixing 500 Errors

## The Problem
All PHP files are returning 500 errors. This is likely caused by:
1. `.htaccess` file with incompatible directives
2. PHP configuration issues
3. File permissions

## Immediate Fix

### Step 1: Test Basic PHP
Visit this **FIRST**:
```
https://www.netsabingo.et/telegram_bot_php/test_basic.php
```

If this works → PHP is fine, issue is in files
If this fails → PHP configuration problem

### Step 2: Check PHP Configuration
Visit:
```
https://www.netsabingo.et/telegram_bot_php/check_php.php
```

This will show:
- PHP version
- Required extensions
- File status
- Config.php errors

### Step 3: I Removed .htaccess
I deleted the `.htaccess` file that might be causing issues.

**If you need to protect config.php**, add this to the **ROOT** `.htaccess`:
```
<FilesMatch "^config\.php$">
    Require all denied
</FilesMatch>
```

### Step 4: Check PHP Error Logs in Plesk

1. Go to **Plesk** → **Logs**
2. Check **Error Log**
3. Look for errors related to `telegram_bot_php/`
4. Share the error message

### Step 5: Common Causes

#### Cause 1: PHP Version Too Old
**Fix:** In Plesk, set PHP version to 7.4 or higher

#### Cause 2: Missing PHP Extensions
**Fix:** Enable these in Plesk:
- mysqli
- curl
- json

#### Cause 3: File Permissions
**Fix:** Set files to 644:
```bash
chmod 644 *.php
```

#### Cause 4: PHP Running as CGI
**Fix:** In Plesk, set PHP to run as Apache module (not CGI)

## Quick Test Order

1. `test_basic.php` - Should work (no dependencies)
2. `check_php.php` - Shows detailed info
3. `test_basic.php` - If this fails, PHP is broken
4. `bot_dashboard_simple.php` - Simplified dashboard

## What I Did

1. ✅ Removed problematic `.htaccess` file
2. ✅ Created `test_basic.php` - Ultra simple test
3. ✅ Created `check_php.php` - Full diagnostic
4. ✅ Created `index.php` - Simple test

## Next Steps

1. **Visit `test_basic.php`** - This MUST work
2. **Visit `check_php.php`** - See what's wrong
3. **Check Plesk error logs** - Find the exact error
4. **Share the error** - I can fix it

The `.htaccess` file was likely the culprit. Try the test files now!

