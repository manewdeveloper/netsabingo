<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Enhanced security and performance
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';
require_once 'config/enhanced_functions.php';

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

try {
    // Enhanced user data with profile completion tracking
    $currentUser = getCurrentUser();
    if (!$currentUser) {
        throw new Exception("Unable to get current user data");
    }
    
    // Profile completion percentage
    $profileCompletion = calculateProfileCompletion($currentUser);
    
    $userWallet = getUserWallet($currentUser['id']);
    if (!$userWallet) {
        throw new Exception("Unable to get user wallet data");
    }
    $balance = $userWallet['balance'] ?? 0.00;
    $bonusBalance = $userWallet['bonus_balance'] ?? 0.00;

    // Enhanced user statistics with recent activity
    $userStats = getUserStatistics($currentUser['id']);
    if (!$userStats) {
        throw new Exception("Unable to get user statistics");
    }
    
    // Get recent activity for profile
    $recentActivity = getRecentUserActivity($currentUser['id'], 5);
    
} catch (Exception $e) {
    // Log the error
    error_log("Profile page error: " . $e->getMessage());
    
    // Show user-friendly error message
    $errorMessage = "An error occurred while loading your profile: " . $e->getMessage();
    
    // Display error page
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error - NetSa Bingo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #0a192f;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .error-container {
            text-align: center;
            padding: 40px;
            background: rgba(23, 42, 69, 0.8);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .error-title {
            font-size: 32px;
            color: #ef4444;
            margin-bottom: 20px;
        }
        .error-message {
            font-size: 18px;
            margin-bottom: 30px;
        }
        .back-btn {
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        .back-btn:hover {
            background: #16a34a;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-title">⚠️ Error</h1>
        <p class="error-message">' . htmlspecialchars($errorMessage) . '</p>
        <a href="home.php" class="back-btn">← Back to Home</a>
    </div>
</body>
</html>';
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --primary: #007bff;
            --secondary: #6c757d;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --border: #dee2e6;
            --success: #28a745;
            --error: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* Header Navigation (Same as home.php) */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #1e293b, #334155);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid var(--accent-green);
            z-index: 1000;
            padding: 16px 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-circle {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--accent-green), #10b981);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 20px;
            color: white;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.4);
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            gap: 32px;
            list-style: none;
        }

        .nav-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            padding: 8px 16px;
            border-radius: 8px;
            position: relative;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent-green);
            color: var(--accent-green);
        }

        .nav-link.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        /* Right Side Actions */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* Language Selector */
        .lang-selector {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lang-selector:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
        }

        /* User Profile */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
        }

        .user-avatar {
            width: 24px;
            height: 24px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: var(--bg-primary);
        }

        .profile-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            min-width: 160px;
            z-index: 1001;
            margin-top: 8px;
            display: none;
        }

        .profile-menu-item {
            display: block;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            transition: background 0.3s ease;
            font-size: 14px;
        }

        .profile-menu-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* Balance Button */
        .balance-btn {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            color: var(--bg-primary);
            border: 2px solid rgba(251, 191, 36, 0.3);
            padding: 12px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(251, 191, 36, 0.3);
        }

        .balance-btn:hover {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        /* Main Content */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            padding: 40px;
        }

        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .profile-title {
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .profile-subtitle {
            font-size: 20px;
            color: var(--text-secondary);
        }

        /* Profile Content Grid */
        .profile-content {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        /* Profile Card */
        .profile-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px;
            box-shadow: var(--shadow-card);
            text-align: center;
            height: fit-content;
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            color: var(--bg-primary);
            margin: 0 auto 24px;
            box-shadow: 0 10px 30px rgba(251, 191, 36, 0.3);
        }

        .profile-name {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .profile-email {
            font-size: 16px;
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .profile-join-date {
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 32px;
        }

        .profile-stats {
            display: flex;
            justify-content: space-around;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--accent-green);
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Stats Cards */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .stat-icon.games {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
        }

        .stat-icon.wins {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
        }

        .stat-icon.losses {
            background: linear-gradient(135deg, var(--accent-red), #dc2626);
            color: white;
        }

        .stat-icon.balance {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            color: var(--bg-primary);
        }

        .stat-card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .stat-card-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .stat-card-desc {
            font-size: 14px;
            color: var(--text-secondary);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 16px;
            margin-top: 32px;
        }

        .action-btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
        }

        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }

        .action-btn.secondary {
            background: var(--bg-tertiary);
            color: white;
        }

        .action-btn.secondary:hover {
            background: #2d4a6f;
            transform: translateY(-2px);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .profile-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .profile-card {
                max-width: 400px;
                margin: 0 auto;
            }
            
            .stats-section {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            nav {
                padding: 0 20px;
            }
            
            .nav-links {
                gap: 20px;
            }
            
            .nav-link {
                font-size: 14px;
            }
            
            .nav-actions {
                gap: 16px;
            }
            
            main {
                padding: 20px;
            }
            
            .profile-title {
                font-size: 36px;
            }
            
            .profile-subtitle {
                font-size: 18px;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            main {
                padding: 16px;
            }
            
            .profile-card {
                padding: 24px;
            }
            
            .profile-avatar-large {
                width: 80px;
                height: 80px;
                font-size: 32px;
            }
            
            .profile-name {
                font-size: 20px;
            }
            
            .stat-card {
                padding: 24px;
            }
            
            .stat-card-value {
                font-size: 24px;
            }
        }

        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        button:focus-visible {
            outline: 2px solid var(--accent-green);
            outline-offset: 2px;
        }

        /* Mobile Responsive */
    /* Show mobile elements */
    .mobile-header,
    .mobile-bottom-nav {
        display: flex;
    }

    /* Remove scrollbar */
    html, body {
        overflow-x: hidden;
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }
        @media (max-width: 768px) {
            /* Mobile Header */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                background: #1e3a5f;
                z-index: 999;
                padding: 16px 20px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .mobile-header-left {
                display: flex;
                align-items: center;
                gap: 16px;
            }
            
            .hamburger-btn {
                background: none;
    /* Side Drawer Menu */
    .side-drawer {
        position: fixed;
        top: 0;
        left: -280px;
        width: 223px;
        height: 100vh;
        background: #172a45;
        z-index: 2001;
        padding: 102px 0 20px 0;
        box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        transition: left 0.3s ease;
        overflow-y: auto;
        display: block;
    }
    
    .side-drawer.open {
        left: 0;
    }
    
    .drawer-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.7);
        z-index: 2000;
        display: none;
        backdrop-filter: blur(2px);
    }
    
    .drawer-overlay.active {
        display: block;
    }
    
    .drawer-menu-item {
        padding: 16px 24px;
        display: flex;
        align-items: center;
        justify-content: left;
        color: #565d6d;
        background: transparent;
        text-decoration: none;
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        line-height: 22px;
        font-weight: 400;
        gap: 8px;
        cursor: pointer;
        white-space: nowrap;
        border: none;
        width: 100%;
        position: relative;
        transition: all 0.2s ease;
    }
    
    .drawer-menu-item:hover,
    .drawer-menu-item.active {
        font-weight: 700;
        color: #193ce6;
        background: transparent;
    }
    
    .drawer-menu-item.active::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #193ce6;
        border-radius: 0;
    }
    
    .drawer-menu-item i {
        width: 24px;
        height: 24px;
        font-size: 18px;
        text-align: center;
    }
    
    .drawer-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 12px 24px;
    }
                border: none;
                color: white;
                font-size: 24px;
                cursor: pointer;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-balance-display {
                font-family: 'Inter', sans-serif;
                font-size: 18px;
                font-weight: 700;
                color: white;
                letter-spacing: 0.5px;
            }
            
            .mobile-header-right {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            
            .mobile-lang-btn {
                background: none;
                border: none;
                color: white;
                font-size: 20px;
                cursor: pointer;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-profile-btn {
                background: none;
                border: none;
                cursor: pointer;
                padding: 0;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-user-avatar {
                width: 36px;
                height: 36px;
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: 600;
                color: var(--bg-primary);
                border: 2px solid rgba(255, 255, 255, 0.3);
            }
            
            /* Hide desktop header */
            header {
                display: none !important;
            }
            
            /* Mobile Bottom Navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 8px;
                left: 8px;
                right: 8px;
                background: #172a45;
                z-index: 1000;
                padding: 16px 0;
                border-radius: 16px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
                display: flex;
                justify-content: space-around;
                align-items: center;
            }
            
            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 2px 19.3px;
                flex: 1 1 0px;
                background: transparent;
                border: none;
                transition: all 0.2s ease;
                position: relative;
                text-decoration: none;
                cursor: pointer;
            }
            
            .mobile-nav-item.active .mobile-nav-icon {
                color: #22c55e;
            }
            
            .mobile-nav-icon {
                width: 24px;
                height: 24px;
                font-size: 24px;
                color: #565d6d;
                transition: color 0.2s ease;
                fill: currentColor;
            }
            
            .mobile-nav-item:hover .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.8);
            }
            
            .mobile-nav-text {
                display: none;
            }
            
            /* Mobile Balance Display */
            .mobile-balance {
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                color: var(--bg-primary);
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 4px;
                cursor: pointer;
            }
            
            .mobile-balance:hover {
                background: linear-gradient(135deg, #f59e0b, #d97706);
            }
            
            main {
                margin-top: 64px;
                margin-bottom: 100px;
                padding: 0;
                background: #0a192f;
            }
        
            .profile-container {
                padding: 0;
            }
        
            .profile-title {
                font-size: 16px;
                font-weight: 600;
                margin: 0;
                padding: 20px;
                background: transparent;
                color: white;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .mobile-nav-text {
                font-size: 10px;
            }
            
            .mobile-nav-item {
                min-width: 50px;
                padding: 6px 8px;
            }
            
            .mobile-nav-icon {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
           <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="leaderboard.php" class="nav-link active">Leaderboards</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="referrals.php" class="nav-link">Referrals</a></li>
                <li><a href="#" class="nav-link">How To Play</a></li>
            </ul>

            <!-- Right Side Actions -->
            <div class="nav-actions">
                <!-- Language Selector -->
                <button class="lang-selector" onclick="toggleLanguage()">
                    <i class="fas fa-globe"></i>
                    <span id="currentLang">ENG</span>
                    <i class="fas fa-chevron-down"></i>
                </button>

                <!-- User Profile -->
                <div class="profile-dropdown">
                    <button class="profile-btn" onclick="toggleProfile()">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['username'] ?? 'cheream1'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div id="profileMenu" class="profile-menu">
                        <a href="wallet.php" class="profile-menu-item">Wallet</a>
                        <a href="profile.php" class="profile-menu-item">Profile</a>
                        <a href="history.php" class="profile-menu-item">History</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn" onclick="goToWallet()">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-balance-display">ETB <?php echo number_format($balance, 2); ?></div>
        </div>
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()" aria-label="Change language">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="goToProfile()" aria-label="Profile">
                <div class="mobile-user-avatar">
                    <?= $userInitials ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <main>
        <div class="profile-container">
<!-- Side Drawer Menu -->
<div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
<div class="side-drawer" id="sideDrawer">
    <a href="home.php" class="drawer-menu-item">
        <i class="fas fa-th-large"></i>
        <span>Dashboard</span>
    </a>
    <a href="#" class="drawer-menu-item">
        <i class="fas fa-play-circle"></i>
        <span>How to play</span>
    </a>
    <a href="history.php" class="drawer-menu-item">
        <i class="fas fa-history"></i>
        <span>History</span>
    </a>
    <a href="profile.php" class="drawer-menu-item active">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
    <a href="referrals.php" class="drawer-menu-item">
        <i class="fas fa-gift"></i>
        <span>Referrals</span>
    </a>
    <a href="#" class="drawer-menu-item">
        <i class="fas fa-question-circle"></i>
        <span>help</span>
    </a>
    <div class="drawer-divider"></div>
    <a href="#" class="drawer-menu-item">
        <i class="fas fa-user-shield"></i>
        <span>Change moderator</span>
    </a>
    <a href="#" class="drawer-menu-item">
        <i class="fas fa-cog"></i>
        <span>Settings</span>
    </a>
    <a href="logout.php" class="drawer-menu-item">
        <i class="fas fa-sign-out-alt"></i>
        <span>Logout</span>
    </a>
</div>
            <!-- Profile Header -->
            <div class="profile-header">
                <h1 class="profile-title">Player Profile</h1>
                <p class="profile-subtitle">Your gaming statistics and achievements</p>
            </div>

            <!-- Profile Content -->
            <div class="profile-content">
                <!-- Profile Card -->
                <div class="profile-card">
                    <div class="profile-avatar-large">
                        <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                    </div>
                    <h2 class="profile-name"><?php echo htmlspecialchars($currentUser['username'] ?? 'Player'); ?></h2>
                    <p class="profile-email"><?php echo htmlspecialchars($currentUser['email'] ?? 'player@example.com'); ?></p>
                    <p class="profile-join-date">
                        <i class="fas fa-calendar-alt"></i>
                        Member since <?php echo date('F j, Y', strtotime($currentUser['created_at'] ?? 'now')); ?>
                    </p>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($userStats['total_games'] ?? 0); ?></div>
                            <div class="stat-label">Games</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($userStats['win_rate'] ?? 0); ?>%</div>
                            <div class="stat-label">Win Rate</div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <a href="wallet.php" class="action-btn primary">
                            <i class="fas fa-wallet"></i>
                            Wallet
                        </a>
                        <a href="history.php" class="action-btn secondary">
                            <i class="fas fa-history"></i>
                            History
                        </a>
                    </div>
                </div>

                <!-- Stats Section -->
                <div class="stats-section">
                    <div class="stat-card">
                        <div class="stat-icon games">
                            <i class="fas fa-gamepad"></i>
                        </div>
                        <h3 class="stat-card-title">Total Games</h3>
                        <div class="stat-card-value"><?php echo number_format($userStats['total_games'] ?? 0); ?></div>
                        <p class="stat-card-desc">Games played since joining</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon wins">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h3 class="stat-card-title">Total Wins</h3>
                        <div class="stat-card-value"><?php echo number_format($userStats['total_wins'] ?? 0); ?></div>
                        <p class="stat-card-desc">Bingo victories achieved</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon losses">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <h3 class="stat-card-title">Total Losses</h3>
                        <div class="stat-card-value"><?php echo number_format($userStats['total_losses'] ?? 0); ?></div>
                        <p class="stat-card-desc">Games that didn't result in win</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon balance">
                            <i class="fas fa-coins"></i>
                        </div>
                        <h3 class="stat-card-title">Current Balance</h3>
                        <div class="stat-card-value"><?php echo number_format($balance, 0); ?></div>
                        <p class="stat-card-desc">ETB available for playing</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Profile Dropdown Toggle
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' || menu.style.display === '' ? 'block' : 'none';
        }

        // Language Toggle
        function toggleLanguage() {
            const langElement = document.getElementById('currentLang');
            langElement.textContent = langElement.textContent === 'ENG' ? 'Amh' : 'ENG';
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Add some interactivity to stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    </script>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
            <a href="home.php" class="mobile-nav-item" aria-label="Home">
                <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
            </a>
    
            <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
                <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
            </a>
    
            <a href="profile.php" class="mobile-nav-item active" aria-label="Profile" aria-current="page">
                <i class="fas fa-user mobile-nav-icon" aria-hidden="true"></i>
            </a>
    
            <a href="referrals.php" class="mobile-nav-item" aria-label="Referrals">
                <i class="fas fa-gift mobile-nav-icon" aria-hidden="true"></i>
            </a>
    
            <a href="contact.php" class="mobile-nav-item" aria-label="Contact">
                <i class="fas fa-phone mobile-nav-icon" aria-hidden="true"></i>
            </a>
        </nav>

    <script>
    // Profile Dropdown Toggle
    function toggleProfile() {
        const menu = document.getElementById('profileMenu');
        menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    // Language Toggle
    function toggleLanguage() {
        const langElement = document.getElementById('currentLang');
        langElement.textContent = langElement.textContent === 'ENG' ? 'Amh' : 'ENG';
    }

    // Mobile Menu Toggle
    function toggleMobileMenu() {
        // Create mobile menu overlay if it doesn't exist
        let mobileMenu = document.getElementById('mobileMenuOverlay');
        if (!mobileMenu) {
            mobileMenu = document.createElement('div');
            mobileMenu.id = 'mobileMenuOverlay';
            mobileMenu.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.9);
                z-index: 2000;
                display: none;
                padding: 60px 20px;
            `;
            
            mobileMenu.innerHTML = `
                <div style="display: flex; flex-direction: column; gap: 20px; max-width: 300px; margin: 0 auto;">
                    <a href="home.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Home</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Contact</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Leaderboard</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">How To Play</a>
                    <a href="referral.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Referral</a>
                    <a href="wallet.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Wallet</a>
                    <a href="profile.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Profile</a>
                    <a href="history.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">History</a>
                    <a href="logout.php" style="color: #ef4444; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(239,68,68,0.1); border-radius: 8px;">Log out</a>
                    <button onclick="toggleMobileMenu()" style="background: var(--accent-green); color: white; border: none; padding: 15px; border-radius: 8px; font-size: 18px; cursor: pointer;">Close</button>
                </div>
            `;
            document.body.appendChild(mobileMenu);
        }
        
        mobileMenu.style.display = mobileMenu.style.display === 'none' ? 'block' : 'none';
    }

    // Go to Wallet (Mobile Balance Click)
    function goToWallet() {
        window.location.href = 'wallet.php';
    }

    // Go to Referral (Mobile Referral Click)
    function goToReferral() {
        window.location.href = 'referral.php';
    }

    // Go to Profile (Mobile Profile Click)
    function goToProfile() {
        window.location.href = 'profile.php';
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const profileDropdown = document.querySelector('.profile-dropdown');
        if (!profileDropdown.contains(event.target)) {
            document.getElementById('profileMenu').style.display = 'none';
        }
    });
    </script>
</body>
</html>
