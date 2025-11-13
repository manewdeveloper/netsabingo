<?php
/**
 * NetSa Bingo - Main Entry Point
 * 
 * This is the main index file that redirects users appropriately
 */

require_once 'config/database.php';
require_once 'config/maintenance_check.php';

// Check if user is logged in
if (isLoggedIn()) {
    // Redirect to home page if logged in
    header('Location: home.php');
    exit();
} else {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit();
}
?>
