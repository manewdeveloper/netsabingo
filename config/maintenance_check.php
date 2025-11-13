<?php
// Maintenance Mode Check for User Pages
// This file should be included at the top of all user-facing pages

require_once __DIR__ . '/database.php';

// Function to check if maintenance mode is active
function isMaintenanceMode() {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['setting_value'] === 'true';
    } catch (Exception $e) {
        // If database connection fails, assume maintenance mode
        return true;
    }
}

// Function to get maintenance message
function getMaintenanceMessage() {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_message'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['setting_value'] ?? 'The website is currently under maintenance. Please check back later.';
    } catch (Exception $e) {
        return 'The website is currently under maintenance. Please check back later.';
    }
}

// Function to get maintenance end time
function getMaintenanceEndTime() {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT setting_value FROM website_settings WHERE setting_key = 'maintenance_end_time'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['setting_value'] ?? null;
    } catch (Exception $e) {
        return null;
    }
}

// Function to check if user is admin (for bypass)
function isUserAdmin() {
    // Check if user is logged in and has admin role
    if (!isLoggedIn()) {
        return false;
    }
    
    if (!hasRole('admin') && !hasRole('superadmin')) {
        return false;
    }
    
    return true;
}

// Function to check if current page should be excluded from maintenance
function isMaintenanceExcludedPage() {
    $current_file = basename($_SERVER['PHP_SELF']);
    $excluded_pages = [
        'login.php',
        'logout.php',
        'maintenance.php',
        'otp_verification.php',
        'forgot_password.php', // if it exists
        'reset_password.php',  // if it exists
    ];
    
    return in_array($current_file, $excluded_pages);
}

// Function to redirect to maintenance page
function redirectToMaintenance() {
    // Exclude certain pages from maintenance redirect
    if (isMaintenanceExcludedPage()) {
        return;
    }
    
    // Allow admin bypass if enabled
    if (isUserAdmin() && isset($_GET['bypass_maintenance']) && $_GET['bypass_maintenance'] === 'true') {
        $_SESSION['maintenance_bypass'] = true;
        return;
    }
    
    // Check if admin has active bypass
    if (isUserAdmin() && isset($_SESSION['maintenance_bypass']) && $_SESSION['maintenance_bypass'] === true) {
        return;
    }
    
    // Redirect to maintenance page
    header('Location: maintenance.php');
    exit();
}

// Check maintenance mode and redirect if active
if (isMaintenanceMode()) {
    redirectToMaintenance();
}
?>
