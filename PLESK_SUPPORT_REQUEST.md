# Support Request for EthioTelecom - MySQL Authentication Error 2054

**Note:** This request is for **EthioTelecom hosting support** (your hosting provider), not Plesk support. Plesk is just the control panel software.

## ⚠️ URGENT: Requires Admin Privileges

**IMPORTANT:** I tried to run the SQL command myself but got:
```
#1227 - Access denied; you need (at least one of) the CREATE USER privilege(s) for this operation
```

This confirms that **admin-level access is required** to fix this issue. Please help!

---

## Issue Description
I'm experiencing **Error 2054: "The server requested authentication method unknown to the client"** when trying to connect to my MySQL database from PHP.

## Technical Details
- **Database Server:** `mysql-db03.remote:33636`
- **Database Name:** `bingowebsite`
- **Database User:** `netsabingo`
- **MySQL Version:** 8.4.0
- **PHP Version:** 7.2.24 (Outdated - doesn't support caching_sha2_password)
- **Error Code:** 2054
- **Error Message:** "The server requested authentication method unknown to the client"

## Additional Issue Found
**PHP 7.2.24 is outdated** and doesn't support the `caching_sha2_password` authentication method used by MySQL 8.4.0. Even if we upgrade PHP, changing the MySQL user authentication method is still the recommended solution.

## Root Cause
MySQL 8.0+ uses `caching_sha2_password` as the default authentication method, but older PHP MySQL extensions don't support it. The database user needs to be changed to use `mysql_native_password` instead.

## Request
**Please run the following SQL command on the database server with admin privileges:**

```sql
ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
FLUSH PRIVILEGES;
```

**Or if the user exists with a different host:**
```sql
ALTER USER 'netsabingo'@'localhost' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
FLUSH PRIVILEGES;
```

## Alternative Solution
If you have access to phpMyAdmin or MySQL command line, you can also:

1. **Via phpMyAdmin:**
   - Go to phpMyAdmin
   - Click on "SQL" tab
   - Run the SQL command above

2. **Via Plesk Database Management:**
   - Go to Databases → User Management
   - Edit the `netsabingo` user
   - Change authentication plugin to "mysql_native_password" (if option available)

## Verification
After the change, you can verify it worked by running:
```sql
SELECT user, host, plugin FROM mysql.user WHERE user = 'netsabingo';
```

The `plugin` column should show `mysql_native_password` instead of `caching_sha2_password`.

## Additional Information
- This is a common issue with MySQL 8.0+ and older PHP versions
- The change is safe and will not affect database functionality
- All existing data and permissions will remain intact
- This only changes the authentication method, not the password

---

**Contact Information:**
- **Hosting Provider:** EthioTelecom
- **Domain:** netsabingo.et
- **Database:** bingowebsite
- **User:** netsabingo
- **Plesk Server:** lin5.ethiotelecom.et:8443

**How to Contact:**
- See `CONTACT_ETHIOTELECOM_SUPPORT.md` for detailed contact instructions
- Look for "Support" section in Plesk control panel
- Or contact EthioTelecom hosting support directly

Thank you for your assistance!

