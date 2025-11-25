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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Ethiopian Online Bingo Games | Free Bingo & Win Real Money</title>

    <!-- Logo Meta Tag -->
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- SEO Meta Tags -->
    <meta name="description" content="Play NetSa Bingo - Ethiopia's premier online bingo platform. Enjoy free bingo games, win real money prizes, and compete with players across Ethiopia. Join thousands of bingo enthusiasts today!">
    <meta name="keywords" content="NetSa Bingo, Ethiopian bingo, online bingo Ethiopia, free bingo games, win money bingo, Ethiopian online gaming, bingo prizes, real money bingo, Addis Ababa bingo, Ethiopian lottery">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English, Amharic">
    <meta name="geo.region" content="ET">
    <meta name="geo.country" content="Ethiopia">

    <!-- Open Graph Tags -->
    <meta property="og:title" content="NetSa Bingo - Ethiopian Online Bingo Games | Free Bingo & Win Real Money">
    <meta property="og:description" content="Play NetSa Bingo - Ethiopia's premier online bingo platform. Enjoy free bingo games, win real money prizes, and compete with players across Ethiopia.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/home">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NetSa Bingo">
    <meta property="og:locale" content="en_US">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="NetSa Bingo - Ethiopian Online Bingo Games">
    <meta name="twitter:description" content="Play free bingo games and win real money prizes in Ethiopia's premier online bingo platform.">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional SEO Tags -->
    <link rel="canonical" href="https://netsabingo.com/home">
    <meta name="theme-color" content="#22c55e">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-card: rgba(23, 42, 69, 0.8);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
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

        /* Header Navigation */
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

        .logo-image {
            width: 44px;
            height: 44px;
            object-fit: contain;
            filter: drop-shadow(0 4px 16px rgba(34, 197, 94, 0.4));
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
            display: flex;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center;
            width: 100%;
        }

        /* Left Side - Game Card */
        .game-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 60px 40px;
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .game-card:hover {
            transform: translateY(-5px);
        }

        .bingo-number {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-size: 72px;
            font-weight: 700;
            color: white;
            margin: 0 auto 40px;
            box-shadow: var(--shadow-glow);
            position: relative;
            overflow: hidden;
        }

        .bingo-number::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .game-title {
            font-family: 'Poppins', sans-serif;
            font-size: 36px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .game-title-amharic {
            font-size: 24px;
            color: var(--text-secondary);
            margin-bottom: 40px;
            font-weight: 500;
        }

        .play-btn {
            background: white;
            color: var(--bg-primary);
            border: none;
            padding: 16px 48px;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 32px rgba(255, 255, 255, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .play-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(255, 255, 255, 0.3);
            background: linear-gradient(135deg, #ffffff, #f8fafc);
        }

        .play-btn:active {
            transform: translateY(-1px);
        }

        /* Right Side - NETSA BINGO Letters */
        .graphic-container {
            position: relative;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bingo-letters {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            max-width: 400px;
            justify-content: center;
            align-items: center;
        }

        .letter-ball {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            color: white;
            box-shadow: 
                0 10px 30px rgba(0, 0, 0, 0.4),
                inset -5px -5px 15px rgba(0, 0, 0, 0.3),
                inset 5px 5px 15px rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease;
            animation: float-letter 3s ease-in-out infinite;
        }

        .letter-ball:hover {
            transform: scale(1.1) !important;
        }

        /* NETSA Colors */
        .letter-n {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            animation-delay: 0s;
        }

        .letter-e {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            animation-delay: 0.2s;
        }

        .letter-t {
            background: linear-gradient(135deg, #f3c300, #f59e0b);
            animation-delay: 0.4s;
        }

        .letter-s {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            animation-delay: 0.6s;
        }

        .letter-a {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            animation-delay: 0.8s;
        }

        /* BINGO Colors: B-green, I-yellow, N-red, G-green, O-red */
        .letter-b {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            animation-delay: 1s;
        }

        .letter-i {
            background: linear-gradient(135deg, #f3c300, #f59e0b);
            animation-delay: 1.2s;
        }

        .letter-n-bingo {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            animation-delay: 1.4s;
        }

        .letter-g {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            animation-delay: 1.6s;
        }

        .letter-o {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            animation-delay: 1.8s;
        }

        @keyframes float-letter {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        /* Gold Coins Stack */
        .coins-stack {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .coin {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            margin-bottom: -15px;
            box-shadow: 
                0 4px 12px rgba(251, 191, 36, 0.4),
                inset -3px -3px 6px rgba(0, 0, 0, 0.2),
                inset 3px 3px 6px rgba(255, 255, 255, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.2);
            animation: shimmer 2s ease-in-out infinite;
        }

        .coin:nth-child(1) { z-index: 3; }
        .coin:nth-child(2) { z-index: 2; margin-left: 5px; }
        .coin:nth-child(3) { z-index: 1; margin-left: -5px; }

        @keyframes shimmer {
            0%, 100% { 
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                transform: rotateX(0deg);
            }
            50% { 
                background: linear-gradient(135deg, #fbbf24, #f59e0b);
                transform: rotateX(10deg);
            }
        }

        /* Profile Dropdown */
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

        /* Responsive Design */
        @media (max-width: 1024px) {
            .content-container {
                gap: 60px;
            }
            
            .game-card {
                padding: 40px 30px;
            }
            
            .bingo-number {
                width: 100px;
                height: 100px;
                font-size: 60px;
            }
            
            .game-title {
                font-size: 32px;
            }
            
            .graphic-container {
                height: 350px;
            }
            
            .letter-ball {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
        }

        /* Hide mobile elements on desktop by default */
        .mobile-header,
        .drawer-overlay,
        .mobile-greeting,
        .mobile-games-section,
        .mobile-leaderboard-link,
        .mobile-bottom-nav {
            display: none;
        }

        .side-drawer {
            display: none;
        }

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
            
            
            /* Mobile Greeting Section */
            .mobile-greeting {
                padding: 80px 20px 20px 20px;
                background: linear-gradient(135deg, #1e3a5f, #2d4a6f);
            }
            
            .greeting-text {
                font-size: 28px;
                font-weight: 700;
                color: white;
                margin-bottom: 4px;
            }
            
            .greeting-subtext {
                font-size: 14px;
                color: rgba(255, 255, 255, 0.6);
            }
            
            /* Mobile Game Cards Section */
            .mobile-games-section {
                padding: 20px;
                display: grid;
                grid-template-columns: 1fr;
                gap: 16px;
            }
            
            .mobile-game-card {
                background: linear-gradient(135deg, #2d4a6f, #1e3a5f);
                border-radius: 16px;
                padding: 24px;
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
                position: relative;
                overflow: hidden;
            }
            
            .mobile-game-card::before {
                content: '';
                position: absolute;
                top: 0;
                right: 0;
                width: 100px;
                height: 100px;
                background: radial-gradient(circle, rgba(34, 197, 94, 0.1) 0%, transparent 70%);
            }
            
            .mobile-game-title {
                font-size: 24px;
                font-weight: 700;
                color: white;
                margin-bottom: 12px;
            }
            
            .mobile-game-subtitle {
                font-size: 14px;
                color: rgba(255, 255, 255, 0.6);
                margin-bottom: 20px;
            }
            
            .mobile-play-btn {
                background: linear-gradient(135deg, var(--accent-green), #16a34a);
                color: white;
                border: none;
                padding: 12px 32px;
                border-radius: 10px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
            }
            
            .mobile-play-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 16px rgba(34, 197, 94, 0.4);
            }
            
            /* Leaderboard Link */
            .mobile-leaderboard-link {
                padding: 0 20px 20px 20px;
            }
            
            .leaderboard-btn {
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: linear-gradient(135deg, #1e3a5f, #2d4a6f);
                color: var(--accent-green);
                text-decoration: none;
                padding: 16px 20px;
                border-radius: 12px;
                font-size: 18px;
                font-weight: 700;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            }
            
            .leaderboard-btn i {
                font-size: 20px;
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
            }
            
            .mobile-nav-item:hover .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.8);
            }
            
            .mobile-nav-text {
                display: none;
            }
            
            .mobile-nav-item.active .mobile-nav-text {
                color: white;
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

            /* Ensure mobile content has proper spacing */
            .mobile-greeting,
            .mobile-games-section,
            .mobile-leaderboard-link {
                margin-bottom: 100px;
            }

            .mobile-leaderboard-link {
                margin-bottom: 120px;
            }

            .mobile-nav-icon {
                font-size: 24px;
                color: rgba(255, 255, 255, 0.5);
                transition: color 0.3s ease;
            }

            .mobile-nav-item:hover .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.8);
            }

            .mobile-nav-item.active .mobile-nav-icon {
                color: white;
                transform: scale(1.05);
            }

            .mobile-nav-item.balance-nav-item .mobile-nav-icon {
                color: var(--bg-primary);
            }

            .mobile-nav-text {
                display: none;
            }

            .mobile-nav-item.active .mobile-nav-text {
                color: white;
            }

            .mobile-nav-item.balance-nav-item .mobile-nav-text {
                color: var(--bg-primary);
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
                margin-top: 60px;
                margin-bottom: 80px;
                padding: 40px 20px;
            }
            
            .content-container {
                grid-template-columns: 1fr;
                gap: 40px;
                text-align: center;
            }
            
            .game-card {
                background: var(--bg-card);
                backdrop-filter: blur(20px);
                border-radius: 20px;
                padding: 40px 30px;
                border: 1px solid var(--border-color);
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                text-align: center;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                min-height: 350px;
            }
            
            .bingo-number {
                width: 90px;
                height: 90px;
                background: linear-gradient(135deg, var(--accent-green), #16a34a);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: 'Poppins', sans-serif;
                font-size: 54px;
                font-weight: 700;
                color: white;
                margin: 0 auto 30px;
                box-shadow: var(--shadow-glow);
                position: relative;
                overflow: hidden;
            }
            
            .game-title {
                font-size: 32px;
                margin-bottom: 12px;
            }
            
            .game-title-amharic {
                font-size: 22px;
                margin-bottom: 30px;
            }
            
            .play-btn {
                padding: 16px 40px;
                font-size: 18px;
                margin-top: auto;
            }
            
            .graphic-container {
                height: 300px;
            }
            
            .bingo-letters {
                gap: 12px;
                max-width: 300px;
            }
            
            .letter-ball {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .mobile-nav-text {
                font-size: 10px;
            }

            .mobile-nav-item {
                min-width: 60px;
                padding: 8px 12px;
                gap: 4px;
            }

            .mobile-nav-icon {
                font-size: 18px;
            }

            .mobile-bottom-nav {
                padding: 6px 0;
            }
        }
            
            .game-card {
                padding: 20px;
            }
            
            .bingo-number {
                width: 60px;
                height: 60px;
                font-size: 36px;
            }
            
            .game-title {
                font-size: 24px;
            }
            
            .game-title-amharic {
                font-size: 18px;
            }
            
            .play-btn {
                padding: 12px 28px;
                font-size: 14px;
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
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <img src="assets/images/logo.png" alt="NetSa Bingo Logo" class="logo-image">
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

    <!-- Side Drawer Menu -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="side-drawer" id="sideDrawer">
        <a href="home.php" class="drawer-menu-item active">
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
            <span>change moderator</span>
        </a>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </div>

    <!-- Mobile Greeting Section -->
    <div class="mobile-greeting">
        <div class="greeting-text">Hi, <?php echo htmlspecialchars($currentUser['username'] ?? 'User'); ?></div>
        <div class="greeting-subtext">Welcome to Netsa Bingo game as a the name we are free for anything</div>
    </div>

   

    <!-- Mobile Leaderboard Link -->
    <div class="mobile-leaderboard-link">
        <a href="leaderboard.php" class="leaderboard-btn">
            <span>Leaderboard</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Left Side - Game Card -->
            <div class="game-card">
                <div class="bingo-number">8</div>
                <h1 class="game-title">Bingo Game</h1>
                <div class="game-title-amharic">ቢንጎ ጌም</div>
                <button class="play-btn" onclick="playGame()">
                    <i class="fas fa-play"></i>
                    Play
                </button>
            </div>

            <!-- Right Side - NETSA BINGO Letters -->
            <div class="graphic-container">
                <div class="bingo-letters">
                    <!-- NETSA -->
                    <div class="letter-ball letter-n">N</div>
                    <div class="letter-ball letter-e">E</div>
                    <div class="letter-ball letter-t">T</div>
                    <div class="letter-ball letter-s">S</div>
                    <div class="letter-ball letter-a">A</div>
                    
                    <!-- BINGO -->
                    <div class="letter-ball letter-b">B</div>
                    <div class="letter-ball letter-i">I</div>
                    <div class="letter-ball letter-n-bingo">N</div>
                    <div class="letter-ball letter-g">G</div>
                    <div class="letter-ball letter-o">O</div>
                </div>
            </div>
        </div>
    </main>

    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item" style="color: green" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Trophy -->
        <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Chart/Stats -->
        <a href="game.php" class="mobile-nav-item active" aria-label="Game" aria-current="page">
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

        // Side Drawer Toggle
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');

            drawer.classList.toggle('open');
            overlay.classList.toggle('active');

            // Prevent body scroll when drawer is open
            if (drawer.classList.contains('open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        // Play Casino Game
        function playCasino() {
            // Redirect to casino game
            alert('Casino game coming soon!');
        }

        // Go to Wallet (Mobile Balance Click)
        function goToWallet() {
            window.location.href = 'wallet.php';
        }

        // Go to Referral (Mobile Referral Click)
        function goToReferral() {
            window.location.href = 'referrals.php';
        }

        // Go to Profile (Mobile Profile Click)
        function goToProfile() {
            window.location.href = 'profile.php';
        }

        // Play Game Function
        function playGame() {
            // Redirect to bet selection or game start
            window.location.href = 'betamount.php';
        }

       
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' && event.target.classList.contains('play-btn')) {
                playGame();
            }
        });
    </script>

    
</body>
</html>
