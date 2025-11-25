# Plesk Support Request - PHP Upgrade + MySQL Authentication Fix

## Issue Summary
I'm experiencing **Error 2054** when connecting to MySQL from PHP. I have two issues:

1. **PHP Version is Outdated:** Currently using PHP 7.2.24 which doesn't support MySQL 8.4's `caching_sha2_password`
2. **MySQL Authentication Method:** MySQL user needs to be changed to `mysql_native_password`

## Current Configuration
- **Domain:** netsabingo.et
- **PHP Version:** 7.2.24 (Outdated - shown in Plesk PHP Settings)
- **MySQL Version:** 8.4.0
- **Database:** bingowebsite
- **Database User:** netsabingo
- **Error:** 2054 - "The server requested authentication method unknown to the client"

## Request 1: Upgrade PHP Version

**Can you please:**
1. Install PHP 8.0 or 8.1 for my domain `netsabingo.et`
2. Make it available in Plesk PHP Settings so I can select it
3. Or upgrade the system-wide PHP version if possible

**Why:** PHP 7.2.24 is too old and doesn't support the newer MySQL authentication methods.

## Request 2: Change MySQL Authentication Method (PRIORITY)

**This is the main fix!** Please run this SQL command with admin privileges:

```sql
ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
FLUSH PRIVILEGES;
```

**Why:** Even with newer PHP, changing the MySQL user authentication method is the most reliable solution.

## Which Fix Should Be Done First?

**Option 1 (Recommended):** Change MySQL authentication method first
- This will fix Error 2054 immediately
- Works with PHP 7.2.24
- Most reliable solution

**Option 2:** Upgrade PHP first, then change MySQL auth method
- Better long-term solution
- PHP 8.0+ has better MySQL 8 support
- Still need to change MySQL auth method for full compatibility

**Option 3 (Best):** Do both at the same time
- Upgrade PHP to 8.0+
- Change MySQL user to `mysql_native_password`
- This ensures maximum compatibility

## Verification

After the changes, I will test using:
- `test_db_connection.php` script
- My application database connections
- Check PHP version in `phpinfo()`

## Contact Information
- **Domain:** netsabingo.et
- **Database:** bingowebsite
- **User:** netsabingo
- **Current PHP:** 7.2.24 (needs upgrade)

Thank you for your assistance!

