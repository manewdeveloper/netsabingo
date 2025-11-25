<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Handle deposit/withdrawal
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['deposit'])) {
        $amount = floatval($_POST['amount']);
        if ($amount > 0) {
            // Process deposit
            $message = "Deposit request of ETB " . number_format($amount, 2) . " submitted successfully!";
            $messageType = 'success';
        }
    } elseif (isset($_POST['withdraw'])) {
        $amount = floatval($_POST['amount']);
        if ($amount > 0 && $amount <= $balance) {
            // Process withdrawal
            $message = "Withdrawal request of ETB " . number_format($amount, 2) . " submitted successfully!";
            $messageType = 'success';
        } else {
            $message = "Insufficient balance or invalid amount!";
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo Wallet - Manage Your Balance & Transactions</title>

    <!-- SEO Meta Tags - English -->
    <meta name="description" content="Manage your NetSa Bingo wallet balance, view transaction history, deposit funds via TeleBirr and CBE Birr, and withdraw winnings securely.">
    <meta name="keywords" content="netsabingo, bingo wallet, ethiopian bingo, telebirr deposit, cbe birr, bingo balance, online bingo ethiopia, free bingo">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English">

    <!-- Open Graph Tags for Social Media -->
    <meta property="og:title" content="NetSa Bingo Wallet - Manage Your Balance">
    <meta property="og:description" content="Manage your NetSa Bingo wallet balance, view transaction history, deposit funds via TeleBirr and CBE Birr, and withdraw winnings securely.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/wallet.php">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NetSa Bingo">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="NetSa Bingo Wallet - Manage Your Balance">
    <meta name="twitter:description" content="Manage your NetSa Bingo wallet balance, view transaction history, deposit funds via TeleBirr and CBE Birr, and withdraw winnings securely.">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional Meta Tags -->
    <meta name="theme-color" content="#22c55e">
    <meta name="msapplication-TileColor" content="#22c55e">
    <link rel="icon" href="assets/images/logo-removebg-preview.ico" type="image/x-icon">

    <!-- Social Sharing Module -->
    <script src="assets/js/social-sharing.js"></script>

    <!-- Canonical URL -->
    <link rel="canonical" href="https://netsabingo.com/wallet.php">

    <!-- Logo Meta Tag -->
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebPage",
      "name": "NetSa Bingo Wallet",
      "description": "Manage your NetSa Bingo wallet balance and transactions",
      "url": "https://netsabingo.com/wallet.php",
      "mainEntity": {
        "@type": "FinancialService",
        "name": "NetSa Bingo Wallet",
        "description": "Online wallet service for NetSa Bingo platform",
        "provider": {
          "@type": "Organization",
          "name": "NetSa Bingo",
          "url": "https://netsabingo.com"
        }
      }
    }
    </script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-card: rgba(23, 42, 69, 0.8);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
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

        /* Desktop Header Navigation */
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

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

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

        .profile-dropdown {
            position: relative;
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

        /* Main Content - Desktop */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            max-width: 1000px;
            width: 100%;
        }

        .page-title {
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 50px;
        }

        /* Hide mobile elements on desktop */
        .mobile-header,
        .mobile-bottom-nav {
            display: none;
        }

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
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .mobile-page-title {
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

        /* Main Content */
        main {
            margin-top: 64px;
            margin-bottom: 100px;
            padding: 20px 17px;
            background: #0a192f;
            min-height: calc(100vh - 164px);
        }

        /* Desktop Grid Layout */
        .wallet-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            max-width: 600px;
            margin: 0 auto;
        }

        @media (min-width: 769px) {
            .wallet-grid {
                max-width: 1200px;
                grid-template-columns: 1fr 1fr;
                gap: 24px;
            }

            .balance-card {
                grid-column: 1 / -1;
                max-width: 600px;
                margin: 0 auto;
            }

            .quick-actions {
                grid-column: 1 / 2;
            }

            .transaction-history {
                grid-column: 2 / 3;
                grid-row: 2 / 4;
            }
        }

        /* Balance Card */
        .balance-card {
            background: #07244e;
            border-radius: 20px;
            padding: 32px;
            margin-bottom: 0;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            text-align: center;
        }

        .balance-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .balance-amount {
            font-size: 48px;
            font-weight: 700;
            color: white;
            margin-bottom: 24px;
        }

        .balance-actions {
            display: flex;
            gap: 16px;
            justify-content: center;
        }

        .balance-btn {
            flex: 0 1 auto;
            min-width: 140px;
            padding: 14px 24px;
            background: white;
            color: var(--accent-green);
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .balance-btn:hover {
            background: rgba(255, 255, 255, 0.9);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2);
        }

        /* Balance Type Cards */
        .balance-types {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }

        .balance-type-card {
            background: #0d1f38;
            border-radius: 8px;
            padding: 12px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .balance-type-card:hover {
            background: #1a3a5f;
        }

        .balance-type-card.active {
            background: #1a3a5f;
            border: 1px solid var(--accent-blue);
        }

        .balance-type-icon {
            font-size: 20px;
            margin-bottom: 6px;
        }

        .balance-type-label {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
        }

        /* Action Buttons Grid */
        .wallet-actions-grid {
            display: none;
        }

        .wallet-action-btn {
            background: #0d1f38;
            border: none;
            border-radius: 8px;
            padding: 14px 12px;
            color: white;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .wallet-action-btn:hover {
            background: #1a3a5f;
        }

        .wallet-action-btn i {
            font-size: 16px;
        }

        @media (min-width: 769px) {
            .balance-types {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .balance-card {
                position: absolute;
                top: 10px;
                left: 12px;
                width: calc(100% - 15px);
                max-width: 393px;
                height: auto;
                min-height: 300px;
                background: #172A45FF;
                border-radius: 10px 10px 10px 0px;
                padding: 20px;
                text-align: left;
                display: flex;
                flex-direction: column;
            }

            .balance-label {
                font-size: 12px;
                margin-bottom: 4px;
                text-transform: none;
                letter-spacing: 0;
            }

            .balance-amount {
                font-size: 28px;
                margin-bottom: 12px;
            }

            .balance-actions {
                display: none;
            }

            .wallet-actions-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
                margin-top: auto;
            }

            .transaction-history {
                position: absolute;
                top: 350px;
                left: 12px;
                width: calc(100% - 12px);
                max-width: 393px;
                height: auto;
                max-height: calc(100vh - 490px);
                background: #172A45FF;
                border-radius: 10px 10px 10px 0px;
                overflow-y: auto;
                padding-bottom: 20px;
            }

            .quick-actions {
                display: none;
            }

            main {
                position: relative;
                min-height: calc(100vh - 164px);
                padding-bottom: 0;
            }

            .mobile-bottom-nav {
                bottom: 0;
                left: 0;
                right: 0;
                border-radius: 0;
                padding: 12px 0;
            }
        }

        /* Quick Actions */
        .quick-actions {
            background: #172a45;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin-bottom: 16px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .action-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .action-card:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent-green);
        }

        .action-icon {
            font-size: 32px;
            color: var(--accent-green);
            margin-bottom: 8px;
        }

        .action-label {
            font-size: 14px;
            color: white;
            font-weight: 500;
        }

        /* Transaction History */
        .transaction-history {
            background: #172a45;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .transaction-item:last-child {
            border-bottom: none;
        }

        .transaction-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .transaction-icon.deposit {
            background: rgba(34, 197, 94, 0.1);
            color: var(--accent-green);
        }

        .transaction-icon.withdraw {
            background: rgba(239, 68, 68, 0.1);
            color: var(--accent-red);
        }

        .transaction-details h4 {
            font-size: 14px;
            font-weight: 600;
            color: white;
            margin-bottom: 4px;
        }

        .transaction-details p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .transaction-amount {
            font-size: 16px;
            font-weight: 600;
        }

        .transaction-amount.positive {
            color: var(--accent-green);
        }

        .transaction-amount.negative {
            color: var(--accent-red);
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

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 3000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: #172a45;
            border-radius: 16px;
            padding: 24px;
            max-width: 400px;
            width: 100%;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: white;
            font-size: 16px;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-green);
        }

        .submit-btn {
            width: 100%;
            padding: 14px;
            background: var(--accent-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #1b9c4a;
        }

        /* Alert */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .alert.success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: var(--accent-green);
        }

        .alert.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--accent-red);
        }

        /* Payment Method Cards */
        .payment-methods-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .payment-method-card {
            background: #172a45;
            border: 2px solid transparent;
            border-radius: 12px;
            padding: 5px 8px;
            text-align: center;
            cursor: pointer;
            color: white;
            transition: all 0.2s ease;
            position: relative;
        }

        .payment-method-card:hover {
            border-color: var(--accent-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
        }

        .payment-method-card.selected {
            border-color: var(--accent-green);
            background: rgba(34, 197, 94, 0.05);
        }

        .payment-method-card input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .payment-method-logo {
            height: 40px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .payment-method-logo img {
            max-height: 100%;
            max-width: 100%;
        }

        .payment-method-name {
            font-size: 15px;
            font-weight: 600;
            color: white;
            margin-bottom: 4px;
        }

        .payment-method-subtitle {
            font-size: 11px;
            color: var(--accent-green);
            font-weight: 500;
        }

        .star-icon {
            color: #fbbf24;
            font-size: 16px;
            margin-right: 4px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            /* Show mobile elements */
            .mobile-header,
            .mobile-bottom-nav {
                display: flex !important;
            }

            /* Hide desktop header */
            header {
                display: none;
            }

            /* Adjust main content for mobile */
            main {
                margin-top: 64px;
                margin-bottom: 0;
                padding: 0;
            }

            .content-container {
                padding: 0;
            }

            .page-title {
                font-size: 20px;
                margin-bottom: 20px;
            }

            .wallet-grid {
                grid-template-columns: 1fr;
            }

            /* Remove scrollbar on mobile */
            html, body {
                overflow-x: hidden;
                -ms-overflow-style: none;
                scrollbar-width: none;
            }

            html::-webkit-scrollbar,
            body::-webkit-scrollbar {
                display: none;
            }
        }

        @media (min-width: 769px) {
            /* Hide mobile elements on desktop */
            .mobile-header,
            .mobile-bottom-nav,
            .side-drawer {
                display: none !important;
            }

            main {
                margin-bottom: 60px;
            }
        }
    </style>
</head>
<body>
    <!-- Desktop Header Navigation -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="leaderboard.php" class="nav-link">Leaderboards</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="referral-new.php" class="nav-link">Referrals</a></li>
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
                        <span><?php echo htmlspecialchars($currentUser['username'] ?? 'User'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div id="profileMenu" class="profile-menu">
                        <a href="wallet-new.php" class="profile-menu-item">Wallet</a>
                        <a href="profile-new.php" class="profile-menu-item">Profile</a>
                        <a href="history-new.php" class="profile-menu-item">History</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn" onclick="window.location.href='wallet-new.php'">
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
            <div class="mobile-page-title">Balance</div>
        </div>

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

    <!-- Main Content -->
    <main>
        <?php if ($message): ?>
            <div class="alert <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="wallet-grid">
            <!-- Balance Card -->
            <div class="balance-card">
                <!-- Balance Type Cards -->
                <div class="balance-types">
                    <div class="balance-type-card" onclick="switchBalanceType('referral')">
                        <div class="balance-type-icon">
                            <i class="fas fa-users" style="color: #8b5cf6;"></i>
                        </div>
                        <div class="balance-type-label">referral<br>balance</div>
                    </div>
                    <div class="balance-type-card active" onclick="switchBalanceType('main')">
                        <div class="balance-type-icon">
                            <i class="fas fa-wallet" style="color: #3b82f6;"></i>
                        </div>
                        <div class="balance-type-label">Main<br>balance</div>
                    </div>
                    <div class="balance-type-card" onclick="switchBalanceType('bonus')">
                        <div class="balance-type-icon">
                            <i class="fas fa-plus-circle" style="color: #22c55e;"></i>
                        </div>
                        <div class="balance-type-label">bonus<br>balance</div>
                    </div>
                </div>

                <!-- Current Balance Display -->
                <div class="balance-label">Main Balance</div>
                <div class="balance-amount">ETB <?php echo number_format($balance, 2); ?></div>

                <!-- Desktop Actions (hidden on mobile) -->
                <div class="balance-actions">
                    <button class="balance-btn" onclick="openModal('depositModal')">
                        <i class="fas fa-plus"></i>
                        Deposit
                    </button>
                    <button class="balance-btn" onclick="openModal('withdrawModal')">
                        <i class="fas fa-minus"></i>
                        Withdraw
                    </button>
                </div>

                <!-- Mobile Action Buttons Grid -->
                <div class="wallet-actions-grid">
                    <button class="wallet-action-btn" onclick="openModal('depositModal')">
                        <i class="fas fa-plus"></i>
                        Deposit
                    </button>
                    <button class="wallet-action-btn" onclick="openModal('withdrawModal')">
                        <i class="fas fa-minus"></i>
                        withdraw
                    </button>
                    <button class="wallet-action-btn" onclick="window.location.href='history-new.php'">
                        <i class="fas fa-receipt"></i>
                        check transactio
                    </button>
                    <button class="wallet-action-btn" onclick="alert('Withdrawal request feature coming soon')">
                        <i class="fas fa-file-invoice"></i>
                        withdrawal request
                    </button>
                </div>
            </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3 class="section-title">Quick Actions</h3>
            <div class="action-grid">
                <div class="action-card" onclick="openModal('depositModal')">
                    <div class="action-icon"><i class="fas fa-wallet"></i></div>
                    <div class="action-label">Add Funds</div>
                </div>
                <div class="action-card" onclick="openModal('withdrawModal')">
                    <div class="action-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="action-label">Withdraw</div>
                </div>
                <div class="action-card" onclick="window.location.href='history.php'">
                    <div class="action-icon"><i class="fas fa-history"></i></div>
                    <div class="action-label">History</div>
                </div>
                <div class="action-card" onclick="window.location.href='referrals.php'">
                    <div class="action-icon"><i class="fas fa-gift"></i></div>
                    <div class="action-label">Referrals</div>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="transaction-history">
            <h3 class="section-title">Recent Transactions</h3>
            
            <div class="transaction-item">
                <div class="transaction-info">
                    <div class="transaction-icon deposit">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="transaction-details">
                        <h4>Deposit</h4>
                        <p>Nov 10, 2025 - 6:30 PM</p>
                    </div>
                </div>
                <div class="transaction-amount positive">+500.00 ETB</div>
            </div>

            <div class="transaction-item">
                <div class="transaction-info">
                    <div class="transaction-icon withdraw">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="transaction-details">
                        <h4>Game Entry</h4>
                        <p>Nov 10, 2025 - 5:15 PM</p>
                    </div>
                </div>
                <div class="transaction-amount negative">-50.00 ETB</div>
            </div>

            <div class="transaction-item">
                <div class="transaction-info">
                    <div class="transaction-icon deposit">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="transaction-details">
                        <h4>Game Win</h4>
                        <p>Nov 10, 2025 - 4:45 PM</p>
                    </div>
                </div>
                <div class="transaction-amount positive">+200.00 ETB</div>
            </div>
        </div>
        </div><!-- End wallet-grid -->

        <!-- Social Media Sharing Section -->
        <section class="social-sharing-section">
            <div class="container">
                <h2>Share NetSa Bingo</h2>
                <p>Join the fun! Share NetSa Bingo with friends and family.</p>
                <div class="social-share-buttons">
                    <!-- Facebook -->
                    <button class="share-btn facebook" data-share-platform="facebook" aria-label="Share on Facebook" tabindex="0">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        <span>Facebook</span>
                    </button>

                    <!-- Telegram -->
                    <button class="share-btn telegram" data-share-platform="telegram" aria-label="Share on Telegram" tabindex="0">
                        <i class="fab fa-telegram" aria-hidden="true"></i>
                        <span>Telegram</span>
                    </button>

                    <!-- Instagram -->
                    <button class="share-btn instagram" data-share-platform="instagram" aria-label="Share on Instagram" tabindex="0">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                        <span>Instagram</span>
                    </button>

                    <!-- TikTok -->
                    <button class="share-btn tiktok" data-share-platform="tiktok" aria-label="Share on TikTok" tabindex="0">
                        <i class="fab fa-tiktok" aria-hidden="true"></i>
                        <span>TikTok</span>
                    </button>

                    <!-- Twitter/X -->
                    <button class="share-btn twitter" data-share-platform="twitter" aria-label="Share on Twitter" tabindex="0">
                        <i class="fab fa-twitter" aria-hidden="true"></i>
                        <span>Twitter</span>
                    </button>

                    <!-- WhatsApp -->
                    <button class="share-btn whatsapp" data-share-platform="whatsapp" aria-label="Share on WhatsApp" tabindex="0">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <span>WhatsApp</span>
                    </button>

                    <!-- Copy Link -->
                    <button class="share-btn copy-link" data-share-platform="copy-link" aria-label="Copy link" tabindex="0">
                        <i class="fas fa-link" aria-hidden="true"></i>
                        <span>Copy Link</span>
                    </button>
                </div>
            </div>
        </section>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <a href="home.php" class="mobile-nav-item" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>
        <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>
        <a href="betamount.php" class="mobile-nav-item" aria-label="Game">
            <i class="fas fa-chart-line mobile-nav-icon" aria-hidden="true"></i>
        </a>
        <a href="referrals.php" class="mobile-nav-item" aria-label="Referrals">
            <i class="fas fa-gift mobile-nav-icon" aria-hidden="true"></i>
        </a>
        <a href="contact.php" class="mobile-nav-item" aria-label="Contact">
            <i class="fas fa-phone mobile-nav-icon" aria-hidden="true"></i>
        </a>
    </nav>

    <!-- Deposit Modal -->
    <div class="modal" id="depositModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Deposit Funds</h3>
                <button class="close-btn" onclick="closeModal('depositModal')">&times;</button>
            </div>
            <form method="POST" id="depositForm">
                <div class="form-group">
                    <label class="form-label">Select Payment Method</label>
                    <div class="payment-methods-grid">
                        <!-- TeleBirr Transfer -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'telebirr_transfer')">
                            <input type="radio" name="payment_method" value="telebirr_transfer" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-mobile-alt" style="font-size: 32px; color: #ff6b00;"></i>
                            </div>
                            <div class="payment-method-name">
                                <i class="fas fa-star star-icon"></i>Transfer
                            </div>
                            <div class="payment-method-subtitle">Better Transaction Fee</div>
                        </label>

                        <!-- TeleBirr Checker -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'telebirr_checker')">
                            <input type="radio" name="payment_method" value="telebirr_checker" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-mobile-alt" style="font-size: 32px; color: #ff6b00;"></i>
                            </div>
                            <div class="payment-method-name">Transaction Checker</div>
                            <div class="payment-method-subtitle"></div>
                        </label>

                        <!-- TeleBirr -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'telebirr')">
                            <input type="radio" name="payment_method" value="telebirr" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-mobile-alt" style="font-size: 32px; color: #ff6b00;"></i>
                            </div>
                            <div class="payment-method-name">Telebirr</div>
                            <div class="payment-method-subtitle"></div>
                        </label>

                        <!-- CBE Birr Transfer -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'cbe_transfer')">
                            <input type="radio" name="payment_method" value="cbe_transfer" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-university" style="font-size: 32px; color: #8b1874;"></i>
                            </div>
                            <div class="payment-method-name">
                                <i class="fas fa-star star-icon"></i>Transfer
                            </div>
                            <div class="payment-method-subtitle">Better Transaction Fee</div>
                        </label>

                        <!-- CBE Birr Checker -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'cbe_checker')">
                            <input type="radio" name="payment_method" value="cbe_checker" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-university" style="font-size: 32px; color: #8b1874;"></i>
                            </div>
                            <div class="payment-method-name">Transaction Checker</div>
                            <div class="payment-method-subtitle"></div>
                        </label>

                        <!-- CBE Birr -->
                        <label class="payment-method-card" onclick="selectPaymentMethod(this, 'cbebirr')">
                            <input type="radio" name="payment_method" value="cbebirr" required>
                            <div class="payment-method-logo">
                                <i class="fas fa-university" style="font-size: 32px; color: #8b1874;"></i>
                            </div>
                            <div class="payment-method-name">CBE birr</div>
                            <div class="payment-method-subtitle"></div>
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Amount (ETB)</label>
                    <input type="number" name="amount" class="form-input" placeholder="Enter amount" min="10" step="0.01" required>
                </div>
                <button type="submit" name="deposit" class="submit-btn">Continue to Deposit</button>
            </form>
        </div>
    </div>

    <!-- TeleBirr Transfer Deposit Modal -->
    <div class="modal" id="telebirrTransferModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Telebirr Transfer Deposit</h3>
                <button class="close-btn" onclick="closeModal('telebirrTransferModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <p style="color: #fbbf24; font-size: 14px; margin-bottom: 20px;">
                    ማስታወሻ የራሴንትን መጠን ከእርስ ቀሪሲር ወደዚ ስልክ ቁጥር ቀሪሲር ተረካሪር ሲያሩ ወደ እኛት በኩን አከው-ቱ ገቢ ይደረጋሉ-ታል
                </p>

                <ol style="color: white; font-size: 14px; line-height: 1.8; margin-bottom: 20px;">
                    <li>Telebirr App ወይም *127# ገብተው</li>
                    <li>ስልክ ቁጥሩ ላይ ተረካሪር ያርጉ</li>
                    <li>Transaction Checker ውስጥ ገብተው የኑዎን ቁጥር ( Transaction Number ) ቁጥር ያስገቡ</li>
                </ol>

                <div style="background: white; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="color: #1e293b; font-weight: 600;">ስልክ ቁጥር :</span>
                        <span style="color: #1e293b; font-weight: 600;">0924****29</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #1e293b; font-weight: 600;">ስም:</span>
                        <span style="color: #1e293b; font-weight: 600;">Henok Abera</span>
                    </div>
                </div>

                <p style="color: #ef4444; font-size: 13px; text-align: center; margin-bottom: 20px;">
                    ተረካሪር የምታረጉበት ቁጥር ከእኛት በኩን አከው-ቱ ጋር ላይልቅት መሆን አለበት ገቢ የሚደረጋሉት አቅ ላይ ብቻ ነው
                </p>

                <form method="POST" onsubmit="return handleTelebirrTransfer(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">ወይ Henok Abera (0924****29) በቀሪሲር ልከው ያለገበ ገንዘብ አሎት?</label>
                        <label class="form-label" style="color: white; font-size: 13px;">Transaction ቁጥርን ያስገቡ</label>
                        <input type="text" name="transaction_id" class="form-input" placeholder="Cherinet Afewerk" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            Telebirr ማልከስት ወይም Receipt ላይ ያገኛሉ ለምሳሌ: CA999DASAD
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ቻክ ይደረግ</button>
                </form>
            </div>
        </div>
    </div>

    <!-- TeleBirr Transfer Checker Modal -->
    <div class="modal" id="telebirrCheckerModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Telebirr Transfer Deposit Checker</h3>
                <button class="close-btn" onclick="closeModal('telebirrCheckerModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="POST" onsubmit="return handleTelebirrChecker(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">ወይ Henok Abera (0924****29) በቀሪሲር ልከው ያለገበ ገንዘብ አሎት?</label>
                        <label class="form-label" style="color: white; font-size: 13px;">Transaction ቁጥርን ያስገቡ</label>
                        <input type="text" name="transaction_id" class="form-input" placeholder="Cherinet Afewerk" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            Telebirr ማልከስት ወይም Receipt ላይ ያገኛሉ ለምሳሌ: CA999DASAD
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ቻክ ይደረግ</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CBE Birr Transfer Checker Modal -->
    <div class="modal" id="cbeCheckerModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Cbebirr Transfer Deposit Checker</h3>
                <button class="close-btn" onclick="closeModal('cbeCheckerModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="POST" onsubmit="return handleCbeChecker(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">ከሲቢኢ ብር ያለገበ ገንዘብ አሎት?</label>
                        <label class="form-label" style="color: white; font-size: 13px;">Transaction ቁጥርን ያስገቡ</label>
                        <input type="text" name="transaction_id" class="form-input" placeholder="Cherinet Afewerk" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            Cbebirr ማልከስት ወይም Receipt ላይ ያገኛሉ ለምሳሌ: CAA2K819ZY
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ቻክ ይደረግ</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CBE Birr Transfer Deposit Modal -->
    <div class="modal" id="cbeTransferModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">CBE Birr Transfer Deposit</h3>
                <button class="close-btn" onclick="closeModal('cbeTransferModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <p style="color: #fbbf24; font-size: 14px; margin-bottom: 20px;">
                    ማስታወሻ የራሴንትን መጠን ከሲቢኢ ብር ወደዚ ስልክ ቁጥር ሲቢኢ ብር ተረካሪር ሲያሩ ወደ እኛት በኩን አከው-ቱ ገቢ ይደረጋሉ-ታል
                </p>

                <ol style="color: white; font-size: 14px; line-height: 1.8; margin-bottom: 20px;">
                    <li>CBE-Birr App ወይም *847# ገብተው</li>
                    <li>በዚ ቁጥር ብቻ ተረካሪር ያርጉ</li>
                    <li>ወዳይወኑ እኛትBingo አከው-ቱ ላይ ይገባሉ-ታል</li>
                </ol>

                <div style="background: white; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="color: #1e293b; font-weight: 600;">ስልክ ቁጥር :</span>
                        <span style="color: #1e293b; font-weight: 600;">0988434978</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #1e293b; font-weight: 600;">ስም:</span>
                        <span style="color: #1e293b; font-weight: 600;">ሃና ወይድሙ</span>
                    </div>
                </div>

                <p style="color: #ef4444; font-size: 13px; text-align: center; margin-bottom: 20px;">
                    ተረካሪር የምታረጉበት ቁጥር ከእኛት በኩን አከው-ቱ ጋር ላይልቅት መሆን አለበት ገቢ የሚደረጋሉት አቅ ላይ ብቻ ነው
                </p>

                <form method="POST" onsubmit="return handleCbeTransfer(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">ከሲቢኢ ብር ያለገበ ገንዘብ አሎት?</label>
                        <label class="form-label" style="color: white; font-size: 13px;">Transaction ቁጥርን ያስገቡ</label>
                        <input type="text" name="transaction_id" class="form-input" placeholder="Cherinet Afewerk" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            Cbebirr ማልከስት ወይም Receipt ላይ ያገኛሉ ለምሳሌ: CAA2K819ZY
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ቻክ ይደረግ</button>
                </form>
            </div>
        </div>
    </div>

    <!-- TeleBirr Standard Modal -->
    <div class="modal" id="telebirrModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Telebirr Deposit</h3>
                <button class="close-btn" onclick="closeModal('telebirrModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="POST" onsubmit="return handleTelebirrStandard(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">የማስገባት መጠን (Amount to Deposit)</label>
                        <input type="number" name="amount" class="form-input" placeholder="Enter amount in ETB" min="10" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="color: white;">የእርስዎ ስልክ ቁጥር (Your Phone Number)</label>
                        <input type="tel" name="phone" class="form-input" placeholder="09xxxxxxxx" pattern="[0-9]{10}" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            የመክፈያ ጥያቄ ወደ ስልክዎ ይላካል (Payment request will be sent to your phone)
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ጥያቄ ላክ (Send Request)</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CBE Birr Standard Modal -->
    <div class="modal" id="cbebirrModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">CBE Birr Deposit</h3>
                <button class="close-btn" onclick="closeModal('cbebirrModal')">&times;</button>
            </div>
            <div style="padding: 20px;">
                <form method="POST" onsubmit="return handleCbeStandard(event)">
                    <div class="form-group">
                        <label class="form-label" style="color: white;">የማስገባት መጠን (Amount to Deposit)</label>
                        <input type="number" name="amount" class="form-input" placeholder="Enter amount in ETB" min="10" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="color: white;">የእርስዎ ስልክ ቁጥር (Your Phone Number)</label>
                        <input type="tel" name="phone" class="form-input" placeholder="09xxxxxxxx" pattern="[0-9]{10}" required>
                        <p style="color: white; font-size: 11px; margin-top: 8px;">
                            የመክፈያ ጥያቄ ወደ ስልክዎ ይላካል (Payment request will be sent to your phone)
                        </p>
                    </div>
                    <button type="submit" class="submit-btn">ጥያቄ ላክ (Send Request)</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Withdraw Modal -->
    <div class="modal" id="withdrawModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Withdraw Funds</h3>
                <button class="close-btn" onclick="closeModal('withdrawModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Amount (ETB)</label>
                    <input type="number" name="amount" class="form-input" placeholder="Enter amount" min="10" max="<?php echo $balance; ?>" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Withdrawal Method</label>
                    <select name="withdrawal_method" class="form-input">
                        <option value="telebirr">TeleBirr</option>
                        <option value="cbebirr">CBE Birr</option>
                        <option value="bank">Bank Transfer</option>
                    </select>
                </div>
                <button type="submit" name="withdraw" class="submit-btn">Withdraw Now</button>
            </form>
        </div>
    </div>

    <script>
        // Side Drawer Toggle
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
            
            if (drawer.classList.contains('open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        // Desktop Profile Dropdown Toggle
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        }

        // Language Toggle
        function toggleLanguage() {
            const langElement = document.getElementById('currentLang');
            if (langElement) {
                langElement.textContent = langElement.textContent === 'ENG' ? 'አማ' : 'ENG';
            }
        }

        // Go to Profile
        function goToProfile() {
            window.location.href = 'profile-new.php';
        }

        // Switch Balance Type
        function switchBalanceType(type) {
            // Remove active class from all cards
            document.querySelectorAll('.balance-type-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // Add active class to clicked card
            event.currentTarget.classList.add('active');
            
            // Update balance label and amount based on type
            const balanceLabel = document.querySelector('.balance-label');
            const balanceAmount = document.querySelector('.balance-amount');
            
            if (type === 'referral') {
                balanceLabel.textContent = 'Referral Balance';
                balanceAmount.textContent = 'ETB 0.00'; // Replace with actual referral balance
            } else if (type === 'main') {
                balanceLabel.textContent = 'Main Balance';
                balanceAmount.textContent = 'ETB <?php echo number_format($balance, 2); ?>';
            } else if (type === 'bonus') {
                balanceLabel.textContent = 'Bonus Balance';
                balanceAmount.textContent = 'ETB 0.00'; // Replace with actual bonus balance
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown && !profileDropdown.contains(event.target)) {
                const menu = document.getElementById('profileMenu');
                if (menu) {
                    menu.style.display = 'none';
                }
            }
        });

        // Modal Functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = '';
        }

        // Payment Method Selection
        function selectPaymentMethod(card, method) {
            // Remove selected class from all cards
            document.querySelectorAll('.payment-method-card').forEach(c => {
                c.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            card.classList.add('selected');
            
            // Check the radio button
            card.querySelector('input[type="radio"]').checked = true;
            
            // Close main deposit modal
            closeModal('depositModal');
            
            // Open specific modal based on method
            setTimeout(() => {
                if (method === 'telebirr_transfer') {
                    openModal('telebirrTransferModal');
                } else if (method === 'telebirr_checker') {
                    openModal('telebirrCheckerModal');
                } else if (method === 'telebirr') {
                    openModal('telebirrModal');
                } else if (method === 'cbe_transfer') {
                    openModal('cbeTransferModal');
                } else if (method === 'cbe_checker') {
                    openModal('cbeCheckerModal');
                } else if (method === 'cbebirr') {
                    openModal('cbebirrModal');
                }
            }, 300);
        }

        // Form Handlers
        function handleTelebirrTransfer(event) {
            event.preventDefault();
            const transactionId = event.target.transaction_id.value;
            verifyPayment('telebirr_transfer', transactionId, 'telebirrTransferModal');
            return false;
        }

        function handleTelebirrChecker(event) {
            event.preventDefault();
            const transactionId = event.target.transaction_id.value;
            verifyPayment('telebirr_checker', transactionId, 'telebirrCheckerModal');
            return false;
        }

        function handleCbeTransfer(event) {
            event.preventDefault();
            const transactionId = event.target.transaction_id.value;
            verifyPayment('cbe_transfer', transactionId, 'cbeTransferModal');
            return false;
        }

        function handleCbeChecker(event) {
            event.preventDefault();
            const transactionId = event.target.transaction_id.value;
            verifyPayment('cbe_checker', transactionId, 'cbeCheckerModal');
            return false;
        }

        function handleTelebirrStandard(event) {
            event.preventDefault();
            const amount = event.target.amount.value;
            const phone = event.target.phone.value;
            
            // Send direct payment request to TeleBirr
            sendTelebirrPaymentRequest(amount, phone);
            closeModal('telebirrModal');
            
            return false;
        }

        function handleCbeStandard(event) {
            event.preventDefault();
            const amount = event.target.amount.value;
            const phone = event.target.phone.value;
            
            alert('የመክፈያ ጥያቄ ወደ ' + phone + ' ተልኳል\nመጠን: ETB ' + amount + '\nእባክዎ የሚያስተላልፉትን ጥያቄ ይቀበሉ');
            closeModal('cbebirrModal');
            
            // Here you would integrate with CBE Birr payment gateway API
            // For now, we'll show a success message
            setTimeout(() => {
                alert('✅ ጥያቄ ተልኳል! እባክዎ የሚያስተላልፉትን ጥያቄ በCBE Birr ውስጥ ይቀበሉ');
            }, 1000);
            
            return false;
        }

        // Verify Payment via AJAX
        function verifyPayment(paymentMethod, transactionId, modalId) {
            // Disable submit button
            const submitBtn = document.querySelector(`#${modalId} .submit-btn`);
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'በማረጋገጥ ላይ...';

            fetch('api/verify_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    payment_method: paymentMethod,
                    transaction_id: transactionId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeModal(modalId);
                    // Reload page to update balance
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    alert('❌ ' + data.message);
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Network error. Please check your connection and try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        }

        // Send TeleBirr Direct Payment Request
        function sendTelebirrPaymentRequest(amount, phone) {
            // Show loading modal
            showPaymentModal('⏳ Sending payment request...', 'Please wait while we send the request to your TeleBirr app.');

            fetch('api/telebirr_payment_request.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    amount: amount,
                    phone: phone,
                    description: 'NetSaBingo Deposit'
                })
            })
            .then(response => response.json())
            .then(data => {
                hidePaymentModal();
                
                if (data.success) {
                    if (data.insufficient_balance) {
                        // Show insufficient balance message
                        showPaymentModal('❌ Insufficient Balance', 
                            'Your TeleBirr account has insufficient balance.<br><br>' +
                            'Please add funds to your TeleBirr account and try again.<br><br>' +
                            '<button onclick="hidePaymentModal()" class="btn btn-secondary">Close</button>'
                        );
                    } else {
                        // Show payment request sent with options
                        showPaymentModal('✅ Payment Request Sent!', 
                            'ETB ' + amount + ' payment request sent to ' + phone + '<br><br>' +
                            'Please check your TeleBirr app to approve this payment.<br><br>' +
                            '<div id="paymentStatus">Checking payment status...</div><br><br>' +
                            '<button onclick="checkPaymentStatus(\'' + data.order_id + '\')" class="btn btn-primary">Check Status</button> ' +
                            '<button onclick="hidePaymentModal()" class="btn btn-secondary">Close</button>'
                        );
                        
                        // Auto-check payment status every 10 seconds
                        window.paymentCheckInterval = setInterval(() => {
                            checkPaymentStatus(data.order_id, true);
                        }, 10000);
                    }
                } else {
                    showPaymentModal('❌ Payment Request Failed', 
                        data.message + '<br><br>' +
                        '<button onclick="hidePaymentModal()" class="btn btn-secondary">Close</button>'
                    );
                }
            })
            .catch(error => {
                console.error('Error:', error);
                hidePaymentModal();
                alert('❌ Network error. Please try again.');
            });
        }

        function checkPaymentStatus(orderId, autoCheck = false) {
            fetch('api/check_payment_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderId
                })
            })
            .then(response => response.json())
            .then(data => {
                const statusDiv = document.getElementById('paymentStatus');
                if (statusDiv) {
                    if (data.success) {
                        if (data.status === 'SUCCESS') {
                            statusDiv.innerHTML = '✅ <strong>Payment Approved!</strong><br>ETB ' + data.amount + ' has been credited to your wallet.';
                            clearInterval(window.paymentCheckInterval);
                            setTimeout(() => {
                                hidePaymentModal();
                                window.location.reload();
                            }, 3000);
                        } else if (data.status === 'PENDING') {
                            statusDiv.innerHTML = '⏳ Payment pending... Please check your TeleBirr app.';
                        } else if (data.status === 'FAILED' || data.status === 'CANCELLED') {
                            statusDiv.innerHTML = '❌ Payment failed or cancelled.';
                            clearInterval(window.paymentCheckInterval);
                        } else {
                            statusDiv.innerHTML = '⏳ Checking status...';
                        }
                    } else {
                        if (!autoCheck) {
                            statusDiv.innerHTML = '❌ Unable to check status. Please try again.';
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Status check error:', error);
                if (!autoCheck) {
                    const statusDiv = document.getElementById('paymentStatus');
                    if (statusDiv) {
                        statusDiv.innerHTML = '❌ Network error. Please try again.';
                    }
                }
            });
        }

        function showPaymentModal(title, content) {
            // Create or update payment modal
            let modal = document.getElementById('paymentStatusModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'paymentStatusModal';
                modal.className = 'modal';
                modal.style.display = 'block';
                modal.innerHTML = `
                    <div class="modal-content" style="max-width: 400px; margin: 10% auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <span class="close" onclick="hidePaymentModal()" style="float: right; font-size: 24px; cursor: pointer;">&times;</span>
                        <h3 id="paymentModalTitle" style="margin-top: 0;"></h3>
                        <div id="paymentModalContent"></div>
                    </div>
                `;
                document.body.appendChild(modal);
            }
            
            document.getElementById('paymentModalTitle').innerHTML = title;
            document.getElementById('paymentModalContent').innerHTML = content;
            modal.style.display = 'block';
        }

        function hidePaymentModal() {
            const modal = document.getElementById('paymentStatusModal');
            if (modal) {
                modal.style.display = 'none';
            }
            clearInterval(window.paymentCheckInterval);
        }

        // Close modal when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });

    </script>

    <style>
        /* Social Media Sharing Styles */
        .social-sharing-section {
            padding: 60px 20px;
            background: var(--bg-secondary);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 40px;
        }

        .social-sharing-section h2 {
            color: var(--text-primary);
            text-align: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .social-sharing-section > div > p {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .social-share-buttons {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
            max-width: 800px;
            margin: 0 auto;
        }

        .share-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 16px 20px;
            background: var(--bg-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 80px;
            font-size: 14px;
            font-weight: 500;
        }

        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            border-color: var(--accent-green);
        }

        .share-btn i {
            font-size: 20px;
            margin-bottom: 4px;
        }

        .share-btn.facebook { color: #1877f2; }
        .share-btn.facebook:hover { background: rgba(24, 119, 242, 0.1); }

        .share-btn.telegram { color: #0088cc; }
        .share-btn.telegram:hover { background: rgba(0, 136, 204, 0.1); }

        .share-btn.instagram { color: #e4405f; }
        .share-btn.instagram:hover { background: rgba(228, 64, 95, 0.1); }

        .share-btn.tiktok { color: #000000; }
        .share-btn.tiktok:hover { background: rgba(0, 0, 0, 0.1); }

        .share-btn.twitter { color: #1da1f2; }
        .share-btn.twitter:hover { background: rgba(29, 161, 242, 0.1); }

        .share-btn.whatsapp { color: #25d366; }
        .share-btn.whatsapp:hover { background: rgba(37, 211, 102, 0.1); }

        .share-btn.copy-link { color: var(--accent-green); }
        .share-btn.copy-link:hover { background: rgba(34, 197, 94, 0.1); }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .social-share-buttons {
                gap: 12px;
                padding: 0 20px;
            }

            .share-btn {
                padding: 12px 16px;
                min-width: 70px;
                font-size: 12px;
            }

            .share-btn i {
                font-size: 18px;
            }

            .share-btn span {
                font-size: 11px;
            }
        }

        @media (max-width: 480px) {
            .social-share-buttons {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            .share-btn {
                padding: 10px 12px;
                min-width: auto;
                flex: 1;
            }

            .share-btn span {
                display: none;
            }
        }
    </style>
</body>
</html>
