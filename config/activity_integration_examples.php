<?php
/**
 * Activity Tracking Integration Examples
 * This file shows how to integrate activity tracking into different pages
 */

// ============================================================================
// 1. BASIC PAGE INTEGRATION
// ============================================================================

/*
Add this to the top of EVERY page (after database.php include):
*/

// Example for any page:
/*
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';

// Page will automatically track page views
// Additional tracking can be added as needed
?>
*/

// ============================================================================
// 2. LOGIN PAGE INTEGRATION
// ============================================================================

/*
In your login.php file:
*/

function handleLogin() {
    // Your existing login logic here...
    
    if ($loginSuccessful) {
        // Track successful login
        trackLogin('standard');
        
        // Redirect to dashboard
        header('Location: dashboard.php');
    } else {
        // Track failed login
        trackFailedLogin('invalid_credentials');
        
        // Show error message
        $error = "Invalid credentials";
    }
}

// ============================================================================
// 3. GAME PAGES INTEGRATION
// ============================================================================

/*
In your game.php file:
*/

function joinGame($gameId) {
    // Your existing game join logic...
    
    if ($joinSuccessful) {
        trackGameActivity('join', $gameId);
        return true;
    }
    return false;
}

function purchaseCard($gameId, $cardId, $amount) {
    // Your existing card purchase logic...
    
    if ($purchaseSuccessful) {
        trackGameActivity('card_purchase', $gameId, $cardId, $amount);
        trackFinancialActivity('card_purchase', $amount, 'ETB', $transactionId);
        return true;
    }
    return false;
}

function selectCard($gameId, $cardId) {
    // Your existing card selection logic...
    
    trackGameActivity('card_select', $gameId, $cardId);
}

function leaveGame($gameId) {
    // Your existing game leave logic...
    
    trackGameActivity('leave', $gameId);
}

// ============================================================================
// 4. FINANCIAL PAGES INTEGRATION
// ============================================================================

/*
In your wallet.php or payment pages:
*/

function processDeposit($amount, $method) {
    // Your existing deposit logic...
    
    if ($depositSuccessful) {
        trackFinancialActivity('deposit', $amount, 'ETB', $transactionId);
        return true;
    } else {
        trackSecurityEvent('failed_deposit', "Deposit attempt failed: $amount ETB", 'medium');
        return false;
    }
}

function processWithdrawal($amount) {
    // Your existing withdrawal logic...
    
    if ($withdrawalSuccessful) {
        trackFinancialActivity('withdrawal', $amount, 'ETB', $transactionId);
        return true;
    } else {
        trackSecurityEvent('failed_withdrawal', "Withdrawal attempt failed: $amount ETB", 'high');
        return false;
    }
}

function processTelebirrPayment($amount, $phoneNumber) {
    // Your existing Telebirr payment logic...
    
    trackFinancialActivity('telebirr_payment', $amount, 'ETB');
    
    if ($paymentSuccessful) {
        trackActivity('payment_success', "Telebirr payment successful", [
            'amount' => $amount,
            'phone' => $phoneNumber,
            'method' => 'telebirr'
        ], 'financial');
    } else {
        trackSecurityEvent('payment_failed', "Telebirr payment failed", 'medium');
    }
}

// ============================================================================
// 5. PROFILE PAGES INTEGRATION
// ============================================================================

/*
In your profile.php file:
*/

function updateProfile($field, $oldValue, $newValue) {
    // Your existing profile update logic...
    
    if ($updateSuccessful) {
        trackProfileUpdate($field, $oldValue, $newValue);
        return true;
    }
    return false;
}

function changePassword($oldPassword, $newPassword) {
    // Your existing password change logic...
    
    if ($changeSuccessful) {
        trackSecurityEvent('password_change', 'User changed password', 'low');
        return true;
    } else {
        trackSecurityEvent('failed_password_change', 'Password change attempt failed', 'medium');
        return false;
    }
}

function updateEmail($oldEmail, $newEmail) {
    // Your existing email update logic...
    
    if ($updateSuccessful) {
        trackProfileUpdate('email', $oldEmail, $newEmail);
        trackSecurityEvent('email_change', "Email changed from $oldEmail to $newEmail", 'medium');
        return true;
    }
    return false;
}

// ============================================================================
// 6. ADMIN PAGES INTEGRATION
// ============================================================================

/*
In your admin pages:
*/

function approveDeposit($depositId, $userId) {
    // Your existing deposit approval logic...
    
    if ($approvalSuccessful) {
        trackAdminAction('approve_deposit', $userId, "Approved deposit ID: $depositId");
        return true;
    }
    return false;
}

function createUser($userData) {
    // Your existing user creation logic...
    
    if ($creationSuccessful) {
        trackAdminAction('create_user', $newUserId, "Created new user: " . $userData['username']);
        return true;
    }
    return false;
}

function banUser($userId, $reason) {
    // Your existing user ban logic...
    
    if ($banSuccessful) {
        trackAdminAction('ban_user', $userId, "Banned user. Reason: $reason");
        trackSecurityEvent('user_banned', "User ID $userId was banned", 'high');
        return true;
    }
    return false;
}

// ============================================================================
// 7. AJAX REQUESTS INTEGRATION
// ============================================================================

/*
In your AJAX handlers:
*/

// Disable auto page tracking for AJAX
define('DISABLE_AUTO_TRACKING', true);
require_once __DIR__ . '/../../config/activity_tracker.php';

function handleAjaxGameAction() {
    $action = $_POST['action'] ?? '';
    $gameId = $_POST['game_id'] ?? null;
    
    switch ($action) {
        case 'join_game':
            trackGameActivity('join', $gameId);
            break;
        case 'leave_game':
            trackGameActivity('leave', $gameId);
            break;
        case 'call_number':
            trackGameActivity('call_number', $gameId, null, null);
            break;
    }
}

// ============================================================================
// 8. SECURITY EVENTS INTEGRATION
// ============================================================================

/*
Add these throughout your application for security monitoring:
*/

function detectSuspiciousActivity() {
    // Multiple failed logins
    $failedLogins = getRecentFailedLogins($_SESSION['user_id']);
    if ($failedLogins > 3) {
        trackSecurityEvent('multiple_failed_logins', "User has $failedLogins failed login attempts", 'high');
    }
    
    // Unusual access patterns
    $currentHour = date('H');
    if ($currentHour < 6 || $currentHour > 23) {
        trackSecurityEvent('unusual_access_time', "User accessing system at unusual hour: $currentHour", 'medium');
    }
    
    // New device detection
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isNewDevice($userAgent)) {
        trackSecurityEvent('new_device_login', "User logged in from new device", 'medium');
    }
}

// ============================================================================
// 9. BATCH INTEGRATION SCRIPT
// ============================================================================

/*
Create this script to add tracking to existing pages:
*/

function addTrackingToExistingPages() {
    $pages = [
        'home.php',
        'game.php',
        'profile.php',
        'wallet.php',
        'history.php',
        'leaderboard.php',
        'contact.php'
    ];
    
    foreach ($pages as $page) {
        $filePath = __DIR__ . "/../$page";
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            
            // Check if tracking is already added
            if (strpos($content, 'activity_tracker.php') === false) {
                // Find the database include and add tracking after it
                $pattern = '/require_once.*database\.php.*\n/';
                $replacement = "$0require_once __DIR__ . '/config/activity_tracker.php';\n";
                
                $newContent = preg_replace($pattern, $replacement, $content);
                
                if ($newContent !== $content) {
                    file_put_contents($filePath, $newContent);
                    echo "Added tracking to: $page\n";
                }
            }
        }
    }
}

// ============================================================================
// 10. CUSTOM TRACKING EXAMPLES
// ============================================================================

/*
Custom tracking for specific business logic:
*/

function trackReferralActivity($referrerId, $newUserId) {
    trackActivity('referral_signup', "New user signed up via referral", [
        'referrer_id' => $referrerId,
        'new_user_id' => $newUserId
    ], 'social');
}

function trackBonusActivity($bonusType, $amount) {
    trackActivity('bonus_received', "User received $bonusType bonus", [
        'bonus_type' => $bonusType,
        'amount' => $amount
    ], 'financial');
}

function trackSystemMaintenance($action, $description) {
    trackActivity('system_maintenance', $description, [
        'maintenance_action' => $action,
        'performed_by' => 'system'
    ], 'system');
}

// ============================================================================
// 11. INTEGRATION CHECKLIST
// ============================================================================

/*
INTEGRATION CHECKLIST:

□ 1. Add activity_tracker.php include to all pages
□ 2. Add login/logout tracking to authentication pages
□ 3. Add game activity tracking to game pages
□ 4. Add financial tracking to payment/wallet pages
□ 5. Add profile tracking to profile update pages
□ 6. Add admin action tracking to admin pages
□ 7. Add security event tracking throughout the application
□ 8. Test tracking on development environment
□ 9. Run database migration for enhanced features
□ 10. Monitor activity logs in admin panel

PAGES TO UPDATE:
□ login.php - Add login/logout tracking
□ register.php - Add registration tracking
□ game.php - Add game activity tracking
□ select-card.php - Add card selection tracking
□ confirm-card.php - Add card confirmation tracking
□ wallet.php - Add financial activity tracking
□ profile.php - Add profile update tracking
□ admin/*.php - Add admin action tracking
□ api/*.php - Add API access tracking

TESTING:
□ Test page view tracking
□ Test login/logout tracking
□ Test game activity tracking
□ Test financial activity tracking
□ Test admin action tracking
□ Test security event tracking
□ Verify data appears in admin panel
□ Test performance impact
*/

?>
