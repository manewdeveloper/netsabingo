# Plesk Database Configuration

## ✅ Database Settings Updated

The `config/database.php` file has been updated with your Plesk production database credentials:

### Current Configuration:
- **Host:** `mysql-db03.remote`
- **Port:** `33636`
- **Database:** `bingowebsite`
- **Username:** `netsabingo`
- **Password:** `Cherean123,@`

### Changes Made:
1. ✅ Updated `DB_HOST` from `localhost` to `mysql-db03.remote`
2. ✅ Added `DB_PORT` constant with value `33636`
3. ✅ Updated `DB_USER` from `root` to `netsabingo`
4. ✅ Updated `DB_PASS` from empty to `Cherean123,@`
5. ✅ Updated `getConnection()` to include port parameter
6. ✅ Updated `getPDOConnection()` DSN to include port

## Testing the Connection

After uploading the updated `config/database.php` to your Plesk server, the database connection should work.

### If you still get connection errors:

1. **Check Plesk Database User Permissions:**
   - Ensure the user `netsabingo` has "Read and Write" access
   - Verify "Allow remote connections from any host" is enabled

2. **Check Firewall:**
   - Ensure port `33636` is open
   - Check if your hosting provider allows remote MySQL connections

3. **Verify Database Name:**
   - Confirm the database name is exactly `bingowebsite` (case-sensitive)

4. **Check PHP Error Logs:**
   - Look in Plesk error logs for specific connection error messages
   - Path usually: `/var/log/plesk-php80-fpm/error.log` or similar

## For Local Development

If you need to switch back to localhost for development, you can:

1. **Option 1:** Create a separate config file for local development
2. **Option 2:** Use environment variables to detect environment
3. **Option 3:** Comment/uncomment the appropriate settings

### Quick Local Development Config:
```php
// For local development, uncomment these:
// define('DB_HOST', 'localhost');
// define('DB_PORT', 3306);
// define('DB_USER', 'root');
// define('DB_PASS', '');

// For production, use the current settings
```

## Security Note

⚠️ **Important:** The database password is now hardcoded in the file. For better security in production:

1. Consider using environment variables
2. Store credentials in a `.env` file (not committed to git)
3. Use Plesk's environment variable feature if available

---

**Status:** ✅ Database configuration updated and ready for Plesk deployment!


