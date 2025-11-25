-- ============================================
-- Fix MySQL Authentication Method Error 2054
-- ============================================
-- 
-- This script fixes the "Error 2054: The server requested authentication 
-- method unknown to the client" issue by changing the MySQL user's 
-- authentication method from 'caching_sha2_password' to 'mysql_native_password'.
--
-- INSTRUCTIONS:
-- 1. Contact your Plesk hosting support team
-- 2. Ask them to run this SQL script on your database server
-- 3. Or provide them with the command below
--
-- ============================================

-- Change authentication method for the database user
ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';

-- Flush privileges to apply changes
FLUSH PRIVILEGES;

-- Verify the change (optional - for confirmation)
SELECT user, host, plugin 
FROM mysql.user 
WHERE user = 'netsabingo';

-- ============================================
-- ALTERNATIVE: If the above doesn't work, try:
-- ============================================
-- 
-- ALTER USER 'netsabingo'@'%' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
-- ALTER USER 'netsabingo'@'localhost' IDENTIFIED WITH mysql_native_password BY 'Cherean123,@';
-- FLUSH PRIVILEGES;
--
-- ============================================

