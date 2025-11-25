<?php
/**
 * Configuration file for NetSa Bingo Telegram Bot
 * 
 * IMPORTANT: Update these values with your actual credentials
 */

// Bot Token from @BotFather
define('BOT_TOKEN', '8237184223:AAGArpFFh1FQ9Vvf1vp_cITaTx2WFM-dVwA');

// Admin Bot Token (for notifications)
define('ADMIN_BOT_TOKEN', '8454230826:AAEtSAB4YhgeS6XAlWzW-ATiwvOCnTKzbwM');

// Admin Telegram IDs (add your admin IDs here)
define('ADMIN_TELEGRAM_IDS', [123456789]); // Add your Telegram ID here

// Database Configuration - Local Plesk MySQL
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root'); // Your database username
define('DB_PASSWORD', ''); // Your database password
define('DB_NAME', 'bingowebsite');

// Website URL
define('WEBSITE_URL', 'https://www.netsabingo.et');

// Bot Username (for links)
define('BOT_USERNAME', 'netsabingobot');

// Timezone
date_default_timezone_set('Africa/Addis_Ababa');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

