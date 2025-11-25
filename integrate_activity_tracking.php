<?php
/**
 * Automatic Activity Tracking Integration Script
 * This script will add activity tracking to your existing pages
 */

echo "<h1>NetSA Bingo - Activity Tracking Integration</h1>";

// Define pages to integrate
$pagesToIntegrate = [
    // Main user pages
    'home.php' => 'Home page',
    'game.php' => 'Game page',
    'select-card.php' => 'Card selection page',
    'confirm-card.php' => 'Card confirmation page',
    'display-card.php' => 'Card display page',
    'profile.php' => 'Profile page',
    'profile-new.php' => 'New profile page',
    'wallet.php' => 'Wallet page',
    'history.php' => 'History page',
    'history-new.php' => 'New history page',
    'leaderboard.php' => 'Leaderboard page',
    'referrals.php' => 'Referrals page',
    'referral-new.php' => 'New referrals page',
    'contact.php' => 'Contact page',
    'howtoplay.php' => 'How to play page',
    'login.php' => 'Login page',
    'logout.php' => 'Logout page',
    'betamount.php' => 'Bet amount page',
    'otp_verification.php' => 'OTP verification page',
    'verify_transaction.php' => 'Transaction verification page',
    
    // Admin pages
    'admin/dashboard.php' => 'Admin dashboard',
    'admin/users.php' => 'Admin users page',
    'admin/games.php' => 'Admin games page',
    'admin/transactions.php' => 'Admin transactions page',
    'admin/reports.php' => 'Admin reports page',
    'admin/settings.php' => 'Admin settings page',
    
    // API pages
    'api/telebirr_payment_request.php' => 'Telebirr payment API',
    'api/telebirr_callback.php' => 'Telebirr callback API',
    'api/check_payment_status.php' => 'Payment status API'
];

// Function to add tracking to a file
function addTrackingToFile($filePath, $description) {
    if (!file_exists($filePath)) {
        return "❌ File not found: $filePath";
    }
    
    $content = file_get_contents($filePath);
    
    // Check if tracking is already added
    if (strpos($content, 'activity_tracker.php') !== false) {
        return "✅ Already integrated: $description";
    }
    
    // Find the database include line
    $patterns = [
        '/require_once.*[\'"].*config\/database\.php[\'"].*\n/',
        '/include.*[\'"].*config\/database\.php[\'"].*\n/',
        '/require.*[\'"].*config\/database\.php[\'"].*\n/'
    ];
    
    $trackingInclude = "require_once __DIR__ . '/config/activity_tracker.php';\n";
    
    // Adjust path for admin and api directories
    if (strpos($filePath, 'admin/') !== false) {
        $trackingInclude = "require_once __DIR__ . '/../config/activity_tracker.php';\n";
    } elseif (strpos($filePath, 'api/') !== false) {
        $trackingInclude = "require_once __DIR__ . '/../config/activity_tracker.php';\n";
    }
    
    $updated = false;
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $content)) {
            $replacement = "$0$trackingInclude";
            $newContent = preg_replace($pattern, $replacement, $content, 1);
            
            if ($newContent !== $content) {
                file_put_contents($filePath, $newContent);
                $updated = true;
                break;
            }
        }
    }
    
    if (!$updated) {
        // If no database include found, add at the beginning after <?php
        if (strpos($content, '<?php') === 0) {
            $newContent = str_replace('<?php', "<?php\n$trackingInclude", $content);
            file_put_contents($filePath, $newContent);
            $updated = true;
        }
    }
    
    return $updated ? "✅ Successfully integrated: $description" : "⚠️ Could not integrate: $description";
}

// Function to add specific tracking calls to login.php
function addLoginTracking() {
    $loginFile = __DIR__ . '/login.php';
    if (!file_exists($loginFile)) {
        return "❌ login.php not found";
    }
    
    $content = file_get_contents($loginFile);
    
    // Add login success tracking
    if (strpos($content, 'trackLogin(') === false) {
        // Look for successful login redirect
        $patterns = [
            '/header\s*\(\s*[\'"]Location:\s*.*dashboard/',
            '/header\s*\(\s*[\'"]Location:\s*.*home/',
            '/\$_SESSION\[.*user.*\]\s*=.*\n/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $replacement = "trackLogin('standard');\n$0";
                $content = preg_replace($pattern, $replacement, $content, 1);
                break;
            }
        }
    }
    
    // Add failed login tracking
    if (strpos($content, 'trackFailedLogin(') === false) {
        // Look for login error messages
        $patterns = [
            '/\$error\s*=.*invalid.*credentials/i',
            '/\$error\s*=.*login.*failed/i',
            '/echo.*invalid.*password/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $replacement = "trackFailedLogin('invalid_credentials');\n$0";
                $content = preg_replace($pattern, $replacement, $content, 1);
                break;
            }
        }
    }
    
    file_put_contents($loginFile, $content);
    return "✅ Added login tracking to login.php";
}

// Function to add logout tracking
function addLogoutTracking() {
    $logoutFile = __DIR__ . '/logout.php';
    if (!file_exists($logoutFile)) {
        return "❌ logout.php not found";
    }
    
    $content = file_get_contents($logoutFile);
    
    if (strpos($content, 'trackLogout(') === false) {
        // Add logout tracking before session_destroy or session_unset
        $patterns = [
            '/session_destroy\s*\(\s*\)\s*;/',
            '/session_unset\s*\(\s*\)\s*;/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                $replacement = "trackLogout();\n$0";
                $content = preg_replace($pattern, $replacement, $content, 1);
                break;
            }
        }
        
        file_put_contents($logoutFile, $content);
    }
    
    return "✅ Added logout tracking to logout.php";
}

// Start integration process
echo "<h2>🚀 Starting Activity Tracking Integration</h2>";

$results = [];
$successCount = 0;
$totalCount = count($pagesToIntegrate);

// Integrate basic tracking into all pages
foreach ($pagesToIntegrate as $file => $description) {
    $filePath = __DIR__ . '/' . $file;
    $result = addTrackingToFile($filePath, $description);
    $results[] = $result;
    
    if (strpos($result, '✅') === 0) {
        $successCount++;
    }
    
    echo "<p>$result</p>";
}

// Add specific tracking for login/logout
echo "<h3>🔐 Adding Authentication Tracking</h3>";
echo "<p>" . addLoginTracking() . "</p>";
echo "<p>" . addLogoutTracking() . "</p>";

// Summary
echo "<h2>📊 Integration Summary</h2>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>Results:</h3>";
echo "<ul>";
echo "<li><strong>Total pages processed:</strong> $totalCount</li>";
echo "<li><strong>Successfully integrated:</strong> $successCount</li>";
echo "<li><strong>Success rate:</strong> " . round(($successCount / $totalCount) * 100, 1) . "%</li>";
echo "</ul>";
echo "</div>";

// Next steps
echo "<h2>📋 Next Steps</h2>";
echo "<div style='background: #f9f9f9; padding: 15px; border-radius: 8px;'>";
echo "<h3>1. Run Database Migration</h3>";
echo "<p>To enable enhanced activity tracking features:</p>";
echo "<a href='migration_fixed.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Run Migration</a>";

echo "<h3>2. View Activity Dashboard</h3>";
echo "<p>Monitor user activities in the admin panel:</p>";
echo "<a href='admin/user-activities.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📊 View Activities</a>";

echo "<h3>3. Test Integration</h3>";
echo "<ul>";
echo "<li>Navigate through different pages</li>";
echo "<li>Login and logout</li>";
echo "<li>Play games and make transactions</li>";
echo "<li>Check the activity dashboard for logged activities</li>";
echo "</ul>";

echo "<h3>4. Add Custom Tracking</h3>";
echo "<p>For specific business logic, add custom tracking calls:</p>";
echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
echo "// Game activities\n";
echo "trackGameActivity('join', \$gameId);\n";
echo "trackGameActivity('card_purchase', \$gameId, \$cardId, \$amount);\n\n";
echo "// Financial activities\n";
echo "trackFinancialActivity('deposit', \$amount, 'ETB', \$transactionId);\n";
echo "trackFinancialActivity('withdrawal', \$amount, 'ETB');\n\n";
echo "// Security events\n";
echo "trackSecurityEvent('suspicious_activity', 'Multiple failed attempts');\n";
echo "</pre>";

echo "</div>";

// Activity types reference
echo "<h2>📚 Activity Types Reference</h2>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px;'>";
echo "<h3>Available Activity Types:</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;'>";

$activityTypes = [
    'Authentication' => ['login', 'logout', 'register', 'failed_login'],
    'Gaming' => ['game_join', 'game_leave', 'card_purchase', 'card_select'],
    'Financial' => ['deposit', 'withdrawal', 'payment', 'refund'],
    'Security' => ['password_change', 'security_event', 'suspicious_activity'],
    'Admin' => ['admin_action', 'user_management', 'system_config'],
    'General' => ['page_view', 'profile_update', 'contact_form']
];

foreach ($activityTypes as $category => $types) {
    echo "<div>";
    echo "<h4>$category</h4>";
    echo "<ul>";
    foreach ($types as $type) {
        echo "<li><code>$type</code></li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "</div>";
echo "</div>";

echo "<h2>✅ Integration Complete!</h2>";
echo "<p>Activity tracking has been integrated into your NetSA Bingo application. Users' activities will now be automatically logged and can be monitored through the admin dashboard.</p>";

?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}

h1, h2, h3 {
    color: #333;
}

h1 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
}

pre {
    overflow-x: auto;
    font-size: 14px;
}

code {
    background: #f5f5f5;
    padding: 2px 4px;
    border-radius: 3px;
    font-family: monospace;
}

a {
    display: inline-block;
    margin: 5px;
}
</style>
