<?php
require_once 'config/database.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

// Get current user data
$currentUser = getCurrentUser();
$userWallet = null;
$balance = 0.00;
if ($currentUser) {
    $userWallet = getUserWallet($currentUser['id']);
    $balance = $userWallet ? $userWallet['balance'] : 0.00;
}

// Help categories
$helpCategories = [
    [
        'title' => 'Account Management',
        'icon' => 'fa-user-circle',
        'description' => 'Everything about your account, profile, and settings',
        'articles' => [
            [
                'title' => 'How to Create an Account',
                'content' => 'Creating an account is simple and takes just a few minutes. Click on the "Sign Up" button, fill in your details including phone number, and verify with OTP. Once verified, you can start playing immediately.',
                'steps' => ['Click Sign Up', 'Enter your details', 'Verify phone with OTP', 'Start playing']
            ],
            [
                'title' => 'Updating Profile Information',
                'content' => 'You can update your profile information anytime. Go to Profile section to change your username, update personal details, or modify your preferences.',
                'steps' => ['Go to Profile', 'Click Edit Profile', 'Update information', 'Save changes']
            ],
            [
                'title' => 'Changing Password',
                'content' => 'Keep your account secure by regularly changing your password. Use a strong password with letters, numbers, and special characters.',
                'steps' => ['Go to Settings', 'Click Change Password', 'Enter old and new password', 'Confirm changes']
            ],
            [
                'title' => 'Deleting Your Account',
                'content' => 'If you wish to delete your account, please contact our support team. Note that all your data and remaining balance will be permanently deleted.',
                'steps' => ['Contact support', 'Request account deletion', 'Verify identity', 'Confirm deletion']
            ]
        ]
    ],
    [
        'title' => 'Wallet & Payments',
        'icon' => 'fa-wallet',
        'description' => 'Managing your funds, deposits, withdrawals, and transactions',
        'articles' => [
            [
                'title' => 'Adding Funds to Your Wallet',
                'content' => 'Add money to your wallet using various payment methods including mobile banking, bank transfer, or other available options in your region.',
                'steps' => ['Go to Wallet', 'Click Add Funds', 'Choose payment method', 'Enter amount', 'Complete payment']
            ],
            [
                'title' => 'Withdrawing Winnings',
                'content' => 'Withdraw your winnings quickly and securely. Processing times vary by payment method, typically 1-3 business days.',
                'steps' => ['Go to Wallet', 'Click Withdraw', 'Enter amount', 'Select withdrawal method', 'Confirm']
            ],
            [
                'title' => 'Viewing Transaction History',
                'content' => 'Track all your deposits, withdrawals, game entries, and winnings in your transaction history. Filter by date or transaction type.',
                'steps' => ['Go to History', 'Select transaction type', 'Choose date range', 'View details']
            ],
            [
                'title' => 'Understanding Fees',
                'content' => 'NetSa Bingo charges minimal fees for transactions. Deposit fees may apply based on payment method. Withdrawal fees are competitive and transparent.',
                'steps' => ['Check fee schedule', 'View before transaction', 'Confirm net amount', 'Proceed with payment']
            ]
        ]
    ],
    [
        'title' => 'Gameplay & Rules',
        'icon' => 'fa-gamepad',
        'description' => 'Learn how to play, rules, and winning strategies',
        'articles' => [
            [
                'title' => 'Basic Game Rules',
                'content' => 'NetSa Bingo follows traditional bingo rules with modern twists. Mark numbers as they are called, complete patterns to win prizes.',
                'steps' => ['Join a game', 'Get your bingo card', 'Mark called numbers', 'Complete winning pattern', 'Claim prize']
            ],
            [
                'title' => 'Understanding Game Timers',
                'content' => 'Each game has a countdown timer. Games start when enough players join or when timer expires. Stay alert to not miss the start!',
                'steps' => ['Check timer display', 'Join before countdown ends', 'Wait for game start', 'Play actively']
            ],
            [
                'title' => 'Winning Combinations',
                'content' => 'Multiple ways to win: horizontal lines, vertical lines, diagonal lines, four corners, and full house. Each pattern has different prize values.',
                'steps' => ['Learn patterns', 'Mark numbers strategically', 'Watch for multiple patterns', 'Claim wins quickly']
            ],
            [
                'title' => 'Fair Play & Randomness',
                'content' => 'Our system uses certified random number generators to ensure fair play. All games are monitored for integrity and transparency.',
                'steps' => ['Numbers are randomly generated', 'All players have equal chances', 'Games are monitored', 'Results are verifiable']
            ]
        ]
    ],
    [
        'title' => 'Technical Support',
        'icon' => 'fa-tools',
        'description' => 'Technical issues, troubleshooting, and system requirements',
        'articles' => [
            [
                'title' => 'Connection Issues',
                'content' => 'Experiencing connection problems? Check your internet connection, clear browser cache, or try a different browser.',
                'steps' => ['Check internet connection', 'Clear browser cache', 'Disable VPN', 'Try different browser', 'Contact support if needed']
            ],
            [
                'title' => 'Game Not Loading',
                'content' => 'If games won\'t load, ensure JavaScript is enabled, update your browser, and check for any browser extensions blocking the game.',
                'steps' => ['Enable JavaScript', 'Update browser', 'Disable ad-blockers', 'Check browser extensions', 'Restart browser']
            ],
            [
                'title' => 'Mobile App Issues',
                'content' => 'For mobile users, ensure you have the latest app version, sufficient storage space, and stable internet connection.',
                'steps' => ['Update app', 'Clear app cache', 'Check storage space', 'Restart app', 'Reinstall if needed']
            ],
            [
                'title' => 'Sound & Display Problems',
                'content' => 'Adjust your device settings for optimal gaming experience. Check volume settings and display resolution.',
                'steps' => ['Check device volume', 'Adjust display settings', 'Update graphics drivers', 'Test with different games']
            ]
        ]
    ],
    [
        'title' => 'Security & Safety',
        'icon' => 'fa-shield-alt',
        'description' => 'Keeping your account secure and protecting your information',
        'articles' => [
            [
                'title' => 'Account Security Best Practices',
                'content' => 'Protect your account with strong passwords, two-factor authentication, and regular security checks.',
                'steps' => ['Use strong password', 'Enable 2FA', 'Regular security checks', 'Monitor login activity']
            ],
            [
                'title' => 'Recognizing Phishing Attempts',
                'content' => 'Be cautious of fake emails or messages asking for your login details. NetSa Bingo will never ask for your password via email.',
                'steps' => ['Verify sender identity', 'Check for spelling errors', 'Don\'t click suspicious links', 'Report to support']
            ],
            [
                'title' => 'Responsible Gaming',
                'content' => 'Play responsibly and within your means. Set limits, take breaks, and seek help if gaming becomes problematic.',
                'steps' => ['Set deposit limits', 'Take regular breaks', 'Monitor playing time', 'Seek help if needed']
            ],
            [
                'title' => 'Privacy Protection',
                'content' => 'Your personal information is protected by advanced encryption and privacy policies. We never share your data without consent.',
                'steps' => ['Review privacy policy', 'Control data sharing', 'Use secure connections', 'Report privacy concerns']
            ]
        ]
    ],
    [
        'title' => 'Promotions & Bonuses',
        'icon' => 'fa-gift',
        'description' => 'Understanding bonuses, promotions, and special offers',
        'articles' => [
            [
                'title' => 'Welcome Bonus',
                'content' => 'New players receive a welcome bonus on their first deposit. Terms and conditions apply to bonus usage and withdrawals.',
                'steps' => ['Register account', 'Make first deposit', 'Claim welcome bonus', 'Meet wagering requirements', 'Enjoy bonus funds']
            ],
            [
                'title' => 'Referral Program',
                'content' => 'Earn bonuses by referring friends to NetSa Bingo. Both you and your friend receive rewards when they sign up and play.',
                'steps' => ['Get referral link', 'Share with friends', 'Friend registers and deposits', 'Both receive bonuses']
            ],
            [
                'title' => 'Daily & Weekly Promotions',
                'content' => 'Participate in regular promotions for extra chances to win. Check the promotions page daily for new offers.',
                'steps' => ['Check promotions page', 'Read terms carefully', 'Opt-in to promotions', 'Meet requirements', 'Claim rewards']
            ],
            [
                'title' => 'Loyalty Rewards',
                'content' => 'Earn loyalty points for playing regularly. Redeem points for bonuses, free games, and exclusive rewards.',
                'steps' => ['Play games regularly', 'Earn loyalty points', 'Track progress', 'Redeem rewards', 'Enjoy VIP benefits']
            ]
        ]
    ]
];

// Quick links for common issues
$quickLinks = [
    ['title' => 'Forgot Password', 'url' => '#forgot-password', 'icon' => 'fa-key'],
    ['title' => 'Deposit Issues', 'url' => '#deposit-help', 'icon' => 'fa-credit-card'],
    ['title' => 'Game Rules', 'url' => '#game-rules', 'icon' => 'fa-book'],
    ['title' => 'Contact Support', 'url' => '#contact-support', 'icon' => 'fa-headset'],
    ['title' => 'Account Verification', 'url' => '#verification', 'icon' => 'fa-check-circle'],
    ['title' => 'Withdrawal Problems', 'url' => '#withdrawal-help', 'icon' => 'fa-money-bill-wave']
];

// Contact information
$contactInfo = [
    'email' => 'support@netsabingo.com',
    'phone' => '+251 911 234 567',
    'hours' => '24/7 Support Available',
    'response_time' => 'Usually within 2 hours'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Help & Support</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables - Same as betamount.php */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-table: rgba(23, 42, 69, 0.6);
            --bg-row: rgba(30, 58, 95, 0.4);
            --bg-row-hover: rgba(30, 58, 95, 0.6);
            --bg-card: rgba(23, 42, 69, 0.8);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-table: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-glow: 0 0 30px rgba(34, 197, 94, 0.3);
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

        /* Header Navigation - Same as betamount.php */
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

        /* Balance Button */
        .balance-btn {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }

        .balance-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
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

        /* Main Content */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            max-width: 1200px;
            width: 100%;
        }

        /* Page Title */
        .page-title {
            font-family: 'Inter', sans-serif;
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 20px;
        }

        .page-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 18px;
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 50px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Search Bar */
        .search-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 50px;
            text-align: center;
        }

        .search-bar {
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
        }

        .search-input {
            flex: 1;
            background: transparent;
            border: none;
            padding: 15px 20px;
            color: var(--text-primary);
            font-size: 16px;
            outline: none;
        }

        .search-input::placeholder {
            color: var(--text-muted);
        }

        .search-btn {
            background: var(--accent-green);
            border: none;
            padding: 15px 25px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            background: #16a34a;
        }

        /* Quick Links */
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 50px;
        }

        .quick-link-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-primary);
        }

        .quick-link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            border-color: var(--accent-green);
        }

        .quick-link-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin: 0 auto 15px auto;
        }

        .quick-link-title {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .quick-link-description {
            font-size: 14px;
            color: var(--text-secondary);
        }

        /* Help Categories */
        .help-categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .category-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .category-header {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            padding: 25px;
            text-align: center;
        }

        .category-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 15px auto;
        }

        .category-title {
            font-family: 'Inter', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: white;
            margin-bottom: 8px;
        }

        .category-description {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
        }

        .category-content {
            padding: 25px;
        }

        .article-list {
            list-style: none;
        }

        .article-item {
            border-bottom: 1px solid var(--border-color);
            padding: 15px 0;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .article-item:last-child {
            border-bottom: none;
        }

        .article-item:hover {
            padding-left: 10px;
        }

        .article-title {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .article-title i {
            color: var(--accent-green);
            font-size: 14px;
        }

        .article-preview {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        /* Contact Section */
        .contact-section {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            margin-bottom: 50px;
        }

        .contact-title {
            font-family: 'Inter', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: white;
            margin-bottom: 20px;
        }

        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .contact-item {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            backdrop-filter: blur(10px);
        }

        .contact-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin: 0 auto 15px auto;
        }

        .contact-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 5px;
        }

        .contact-value {
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .contact-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .contact-btn {
            background: white;
            color: var(--accent-green);
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .contact-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .contact-btn.secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        /* Article Modal */
        .article-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .article-modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            max-width: 600px;
            width: 100%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            padding: 25px;
            border-radius: 16px 16px 0 0;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .modal-title {
            font-family: 'Inter', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }

        .modal-category {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .modal-body {
            padding: 25px;
        }

        .article-content {
            color: var(--text-secondary);
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .article-steps {
            background: var(--bg-secondary);
            border-radius: 12px;
            padding: 20px;
        }

        .steps-title {
            font-family: 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
        }

        .steps-list {
            list-style: none;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 12px;
            color: var(--text-primary);
            font-size: 14px;
        }

        .step-number {
            width: 24px;
            height: 24px;
            background: var(--accent-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: white;
            flex-shrink: 0;
        }

        /* Hide mobile elements on desktop by default */
        .mobile-header,
        .mobile-bottom-nav {
            display: none;
        }

        /* Mobile Design - Same as betamount.php */
        @media (max-width: 768px) {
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

            /* Mobile Header - Same as betamount.php */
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
                display: none;
            }

            /* Side Drawer Menu - Same as betamount.php */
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
            
            /* Mobile Bottom Navigation - Same as betamount.php */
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

            /* Mobile Content Adjustments */
            main {
                margin-top: 64px;
                margin-bottom: 100px;
                padding: 0;
                background: #0a192f;
            }

            .content-container {
                padding: 0 17px;
            }
            
            .page-title {
                font-size: 24px;
                font-weight: 600;
                margin: 0;
                padding: 20px 0;
                background: transparent;
                color: white;
                text-align: center;
            }

            .page-subtitle {
                font-size: 14px;
                padding: 0 10px 20px 10px;
                margin-bottom: 20px;
            }

            .search-section {
                background: #172a45;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            }

            .search-bar {
                background: #0a192f;
                border: 1px solid rgba(255, 255, 255, 0.1);
            }

            .search-input {
                padding: 12px 15px;
                font-size: 14px;
            }

            .search-btn {
                padding: 12px 20px;
                font-size: 14px;
            }
            
            .quick-links {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
                margin-bottom: 20px;
            }

            .quick-link-card {
                background: #172a45;
                border-radius: 12px;
                padding: 15px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            }

            .quick-link-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
                margin-bottom: 10px;
            }

            .quick-link-title {
                font-size: 14px;
                font-weight: 600;
            }

            .quick-link-description {
                font-size: 12px;
            }

            .help-categories {
                grid-template-columns: 1fr;
                gap: 17px;
                margin-bottom: 20px;
            }

            .category-card {
                background: #172a45;
                border-radius: 12px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            }

            .category-header {
                padding: 20px;
            }

            .category-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
                margin-bottom: 12px;
            }

            .category-title {
                font-size: 18px;
                font-weight: 600;
            }

            .category-description {
                font-size: 13px;
            }

            .category-content {
                padding: 20px;
            }

            .article-item {
                padding: 12px 0;
            }

            .article-title {
                font-size: 14px;
                font-weight: 600;
            }

            .article-preview {
                font-size: 13px;
            }

            .contact-section {
                background: linear-gradient(135deg, #22c55e, #3b82f6);
                border-radius: 12px;
                padding: 25px 20px;
                margin-bottom: 20px;
            }

            .contact-title {
                font-size: 20px;
                font-weight: 600;
                margin-bottom: 15px;
            }

            .contact-info {
                grid-template-columns: 1fr;
                gap: 15px;
                margin-bottom: 20px;
            }

            .contact-item {
                padding: 15px;
            }

            .contact-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
                margin-bottom: 10px;
            }

            .contact-label {
                font-size: 12px;
            }

            .contact-value {
                font-size: 16px;
                font-weight: 600;
            }

            .contact-buttons {
                flex-direction: column;
                gap: 12px;
            }

            .contact-btn {
                padding: 12px 20px;
                font-size: 14px;
                font-weight: 600;
                justify-content: center;
            }

            .modal-content {
                margin: 10px;
                max-height: 90vh;
            }

            .modal-header {
                padding: 20px;
            }

            .modal-title {
                font-size: 18px;
                font-weight: 600;
            }

            .modal-body {
                padding: 20px;
            }

            .article-content {
                font-size: 14px;
            }

            .steps-title {
                font-size: 16px;
                font-weight: 600;
            }

            .step-item {
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .quick-links {
                grid-template-columns: 1fr;
            }

            .contact-buttons {
                flex-direction: column;
            }

            .page-title {
                font-size: 20px;
            }

            .search-input {
                font-size: 13px;
            }

            .search-btn {
                font-size: 13px;
                padding: 12px 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Navigation - Same as betamount.php -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="betamount.php" class="nav-link">How To Play</a></li>
                <li><a href="help.php" class="nav-link active">Help</a></li>
                <li><a href="leaderboard.php" class="nav-link">Leaderboards</a></li>
                <li><a href="referrals.php" class="nav-link">Referrals</a></li>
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

    <!-- Mobile Header - Same as betamount.php -->
    <div class="mobile-header">
        <!-- Left Side -->
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-balance-display">ETB <?php echo number_format($balance, 2); ?></div>
        </div>

        <!-- Right Side -->
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()" aria-label="Change language">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="goToProfile()" aria-label="Profile">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Side Drawer Menu - Same as betamount.php -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="side-drawer" id="sideDrawer">
        <a href="home.php" class="drawer-menu-item">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>
        <a href="betamount.php" class="drawer-menu-item">
            <i class="fas fa-play-circle"></i>
            <span>How to play</span>
        </a>
        <a href="help.php" class="drawer-menu-item active">
            <i class="fas fa-question-circle"></i>
            <span>help</span>
        </a>
        <a href="history.php" class="drawer-menu-item">
            <i class="fas fa-history"></i>
            <span>History</span>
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

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Page Title -->
            <h1 class="page-title">Help & Support Center</h1>
            <p class="page-subtitle">Find answers to common questions, get technical support, and learn how to make the most of your NetSa Bingo experience.</p>

            <!-- Search Section -->
            <div class="search-section">
                <div class="search-bar">
                    <input type="text" class="search-input" placeholder="Search for help articles..." id="searchInput">
                    <button class="search-btn" onclick="searchHelp()">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="quick-links">
                <?php foreach ($quickLinks as $link): ?>
                    <a href="<?php echo $link['url']; ?>" class="quick-link-card" onclick="handleQuickLink(event, '<?php echo $link['title']; ?>')">
                        <div class="quick-link-icon">
                            <i class="fas <?php echo $link['icon']; ?>"></i>
                        </div>
                        <div class="quick-link-title"><?php echo $link['title']; ?></div>
                        <div class="quick-link-description">Get quick help</div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Help Categories -->
            <div class="help-categories">
                <?php foreach ($helpCategories as $categoryIndex => $category): ?>
                    <div class="category-card">
                        <div class="category-header">
                            <div class="category-icon">
                                <i class="fas <?php echo $category['icon']; ?>"></i>
                            </div>
                            <h2 class="category-title"><?php echo $category['title']; ?></h2>
                            <p class="category-description"><?php echo $category['description']; ?></p>
                        </div>
                        <div class="category-content">
                            <ul class="article-list">
                                <?php foreach ($category['articles'] as $articleIndex => $article): ?>
                                    <li class="article-item" onclick="openArticle(<?php echo $categoryIndex; ?>, <?php echo $articleIndex; ?>)">
                                        <div class="article-title">
                                            <span><?php echo $article['title']; ?></span>
                                            <i class="fas fa-chevron-right"></i>
                                        </div>
                                        <div class="article-preview"><?php echo substr($article['content'], 0, 100) . '...'; ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Contact Section -->
            <div class="contact-section">
                <h2 class="contact-title">Still Need Help?</h2>
                <p style="color: rgba(255, 255, 255, 0.9); margin-bottom: 30px;">Our support team is available 24/7 to assist you with any questions or issues.</p>
                
                <div class="contact-info">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-label">Email Support</div>
                        <div class="contact-value"><?php echo $contactInfo['email']; ?></div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-label">Phone Support</div>
                        <div class="contact-value"><?php echo $contactInfo['phone']; ?></div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-label">Response Time</div>
                        <div class="contact-value"><?php echo $contactInfo['response_time']; ?></div>
                    </div>
                </div>
                
                <div class="contact-buttons">
                    <a href="mailto:<?php echo $contactInfo['email']; ?>" class="contact-btn">
                        <i class="fas fa-envelope"></i>
                        Email Support
                    </a>
                    <a href="tel:<?php echo $contactInfo['phone']; ?>" class="contact-btn secondary">
                        <i class="fas fa-phone"></i>
                        Call Now
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Mobile Bottom Navigation - Same as betamount.php -->
    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Trophy -->
        <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Chart/Stats -->
        <a href="game.php" class="mobile-nav-item" aria-label="Game">
            <i class="fas fa-chart-line mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Gift -->
        <a href="referrals.php" class="mobile-nav-item" aria-label="Referrals">
            <i class="fas fa-gift mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Phone -->
        <a href="contact.php" class="mobile-nav-item" aria-label="Contact">
            <i class="fas fa-phone mobile-nav-icon" aria-hidden="true"></i>
        </a>
    </nav>

    <!-- Article Modal -->
    <div class="article-modal" id="articleModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Article Title</h3>
                <p class="modal-category" id="modalCategory">Category</p>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="article-content" id="modalContent">
                    Article content goes here...
                </div>
                <div class="article-steps">
                    <h4 class="steps-title">Step-by-Step Instructions</h4>
                    <ul class="steps-list" id="modalSteps">
                        <!-- Steps will be populated here -->
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Help categories data (passed from PHP)
        const helpCategories = <?php echo json_encode($helpCategories); ?>;

        // Open article modal
        function openArticle(categoryIndex, articleIndex) {
            const category = helpCategories[categoryIndex];
            const article = category.articles[articleIndex];
            
            document.getElementById('modalTitle').textContent = article.title;
            document.getElementById('modalCategory').textContent = category.title;
            document.getElementById('modalContent').textContent = article.content;
            
            // Populate steps
            const stepsList = document.getElementById('modalSteps');
            stepsList.innerHTML = '';
            
            if (article.steps && article.steps.length > 0) {
                article.steps.forEach((step, index) => {
                    const stepItem = document.createElement('li');
                    stepItem.className = 'step-item';
                    stepItem.innerHTML = `
                        <span class="step-number">${index + 1}</span>
                        <span>${step}</span>
                    `;
                    stepsList.appendChild(stepItem);
                });
            } else {
                stepsList.innerHTML = '<li class="step-item"><span>No specific steps required for this article.</span></li>';
            }
            
            document.getElementById('articleModal').classList.add('active');
        }

        // Close modal
        function closeModal() {
            document.getElementById('articleModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('articleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Search functionality
        function searchHelp() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            
            if (!searchTerm) {
                alert('Please enter a search term.');
                return;
            }
            
            // Search through all articles
            let results = [];
            helpCategories.forEach((category, categoryIndex) => {
                category.articles.forEach((article, articleIndex) => {
                    if (article.title.toLowerCase().includes(searchTerm) || 
                        article.content.toLowerCase().includes(searchTerm)) {
                        results.push({ categoryIndex, articleIndex, article, category });
                    }
                });
            });
            
            if (results.length > 0) {
                // Open first result
                const firstResult = results[0];
                openArticle(firstResult.categoryIndex, firstResult.articleIndex);
            } else {
                alert('No articles found for "' + searchTerm + '". Try different keywords or contact support.');
            }
        }

        // Handle search on Enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchHelp();
            }
        });

        // Handle quick links
        function handleQuickLink(event, title) {
            event.preventDefault();
            
            // Find relevant article based on quick link title
            let foundArticle = null;
            let foundCategory = null;
            
            helpCategories.forEach((category, categoryIndex) => {
                category.articles.forEach((article, articleIndex) => {
                    if (article.title.toLowerCase().includes(title.toLowerCase()) ||
                        category.title.toLowerCase().includes(title.toLowerCase())) {
                        foundArticle = { categoryIndex, articleIndex };
                        foundCategory = category;
                    }
                });
            });
            
            if (foundArticle) {
                openArticle(foundArticle.categoryIndex, foundArticle.articleIndex);
            } else {
                // For quick links that don't match articles, show a message
                alert('For help with ' + title + ', please contact our support team directly.');
            }
        }

        // Profile Dropdown Toggle - Same as betamount.php
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Language Toggle - Same as betamount.php
        function toggleLanguage() {
            console.log('Language toggle clicked');
        }

        // Drawer Toggle - Same as betamount.php
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
        }

        // Navigation Functions - Same as betamount.php
        function goToWallet() {
            window.location.href = 'wallet.php';
        }

        function goToProfile() {
            window.location.href = 'profile.php';
        }

        // Close profile menu when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            const profileMenu = document.getElementById('profileMenu');
            
            if (profileDropdown && !profileDropdown.contains(event.target)) {
                profileMenu.style.display = 'none';
            }
        });

        // Smooth scroll for mobile navigation
        document.querySelectorAll('.mobile-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (this.getAttribute('href') === '#') {
                    e.preventDefault();
                }
            });
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
