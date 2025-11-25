<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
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

// How to play content sections
$sections = [
    [
        'title' => 'Getting Started',
        'icon' => 'fa-rocket',
        'content' => 'Welcome to NetSa Bingo! Getting started is easy. First, create your account or login to your existing one. Once logged in, you can access your wallet, view available games, and start playing right away.',
        'steps' => [
            'Create an account or login',
            'Add funds to your wallet',
            'Choose your stake amount',
            'Join a game room'
        ]
    ],
    [
        'title' => 'Choosing Your Stake',
        'icon' => 'fa-coins',
        'content' => 'Select from various stake amounts based on your budget. Each stake level has different prize pools. The higher the stake, the bigger the potential winnings!',
        'steps' => [
            'Browse available stake levels',
            'Check active players and possible wins',
            'Click "Join Game" to enter',
            'Wait for the game to start'
        ]
    ],
    [
        'title' => 'Playing the Game',
        'icon' => 'fa-dice',
        'content' => 'Once the game starts, you\'ll receive a bingo card with numbers. Mark off numbers as they are called. Be the first to complete a winning pattern!',
        'steps' => [
            'Receive your bingo card',
            'Listen for called numbers',
            'Mark matching numbers on your card',
            'Complete a winning pattern to claim victory'
        ]
    ],
    [
        'title' => 'Winning Patterns',
        'icon' => 'fa-trophy',
        'content' => 'There are multiple ways to win in NetSa Bingo. Complete any of the following patterns to win prizes: horizontal line, vertical line, diagonal line, or full house.',
        'steps' => [
            'Horizontal line - 5 numbers in a row',
            'Vertical line - 5 numbers in a column',
            'Diagonal line - 5 numbers diagonally',
            'Full house - All 24 numbers marked'
        ],
        'patterns' => [
            [
                'name' => 'Horizontal Line',
                'description' => 'Mark 5 numbers in any horizontal row',
                'class' => 'horizontal-pattern'
            ],
            [
                'name' => 'Vertical Line',
                'description' => 'Mark 5 numbers in any vertical column',
                'class' => 'vertical-pattern'
            ],
            [
                'name' => 'Diagonal Line',
                'description' => 'Mark 5 numbers diagonally across the card',
                'class' => 'diagonal-pattern'
            ],
            [
                'name' => 'Full House',
                'description' => 'Mark all 24 numbers on the card',
                'class' => 'full-house-pattern'
            ]
        ]
    ],
    [
        'title' => 'Prizes & Payouts',
        'icon' => 'fa-gift',
        'content' => 'Win big with NetSa Bingo! Prizes are calculated based on the number of players and stake amount. 80% of the total pot goes to the winner.',
        'steps' => [
            'Prize = 80% of total pot',
            'Higher stakes = bigger prizes',
            'More players = larger prize pool',
            'Instant payout to your wallet'
        ]
    ],
    [
        'title' => 'Tips & Strategies',
        'icon' => 'fa-lightbulb',
        'content' => 'Increase your chances of winning with these helpful tips and strategies for playing NetSa Bingo effectively.',
        'steps' => [
            'Play multiple cards for better odds',
            'Join games with more players for bigger prizes',
            'Manage your bankroll wisely',
            'Stay focused and alert during games'
        ]
    ]
];

// FAQ section
$faqs = [
    [
        'question' => 'How do I add money to my wallet?',
        'answer' => 'You can add money to your wallet through the "Wallet" section. Click on your balance button in the header and select "Add Funds" to see available payment options.'
    ],
    [
        'question' => 'What happens if I disconnect during a game?',
        'answer' => 'If you disconnect, your card remains active and you can rejoin the game. However, you might miss called numbers, so try to maintain a stable connection.'
    ],
    [
        'question' => 'Can I play multiple games at once?',
        'answer' => 'Yes, you can join multiple games with different stake amounts simultaneously. Each game runs independently with its own timer and prize pool.'
    ],
    [
        'question' => 'How are winners determined?',
        'answer' => 'Winners are determined automatically by our system when a player completes a valid winning pattern. The first player to complete a pattern wins the prize.'
    ],
    [
        'question' => 'Is my money safe?',
        'answer' => 'Absolutely! We use secure payment processing and your funds are held in a protected wallet. All transactions are encrypted and monitored for security.'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How to Play NetSa Bingo - Complete Guide for Ethiopian Online Bingo</title>

    <!-- SEO Meta Tags - English -->
    <meta name="description" content="Learn how to play NetSa Bingo with our complete guide. Master bingo patterns, strategies, and tips to win big in Ethiopia's premier online bingo platform. Step-by-step instructions for beginners.">
    <meta name="keywords" content="how to play bingo, NetSa Bingo rules, Ethiopian bingo guide, online bingo tutorial, bingo patterns, bingo strategies, bingo tips Ethiopia, bingo game instructions">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English, Amharic">

    <!-- Open Graph Tags - English -->
    <meta property="og:title" content="How to Play NetSa Bingo - Complete Guide">
    <meta property="og:description" content="Master NetSa Bingo with our comprehensive guide. Learn patterns, strategies, and tips to win big in Ethiopian online bingo.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/howtoplay">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="NetSa Bingo">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="How to Play NetSa Bingo - Complete Guide">
    <meta name="twitter:description" content="Learn how to play NetSa Bingo with our complete guide. Master bingo patterns and strategies to win big.">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional SEO Tags -->
    <link rel="canonical" href="https://netsabingo.com/howtoplay">
    <meta name="theme-color" content="#007bff">

    <!-- SEO Meta Tags - Amharic -->
    <meta name="description" lang="am" content="ኔትሳ ቢንጎ እንዴት እንደሚጫወቱ ለማወቅ ሙሉ መሪአ መመሪያችንን ያንብቡ። ቢንጎ ምልክቶችን፣ ስትራቲጂዎችን እና በኢትዮጵያ የመጀመሪያ ኦንላይን ቢንጎ መስክ ትልቅ ለማሸነፍ ምክሮችን ያስተምሩ። ለጀማሪዎች የተራዘመ መመሪያ።">
    <meta name="keywords" lang="am" content="ቢንጎ እንዴት እንደሚጫወት, ኔትሳ ቢንጎ ህጎች, የኢትዮጵያ ቢንጎ መሪአ, ኦንላይን ቢንጎ ትያትር, ቢንጎ ምልክቶች, ቢንጎ ስትራቲጂዎች, ቢንጎ ምክሮች ኢትዮጵያ, ቢንጎ ጌም መመሪያዎች">

    <!-- Open Graph Tags - Amharic -->
    <meta property="og:title" lang="am" content="ኔትሳ ቢንጎ እንዴት እንደሚጫወት - ሙሉ መሪአ መመሪያ">
    <meta property="og:description" lang="am" content="ኔትሳ ቢንጎን ከሙሉ መሪአ መመሪያችን ጋር ያስተምሩ። ምልክቶችን፣ ስትራቲጂዎችን እና በኢትዮጵያ ኦንላይን ቢንጎ ትልቅ ለማሸንፍ ምክሮችን ያስተምሩ።">
    <meta property="og:locale" content="am_ET">
    <meta property="og:locale:alternate" content="en_US">

    <!-- Alternate Language Links -->
    <link rel="alternate" hreflang="en" href="https://netsabingo.com/howtoplay">
    <link rel="alternate" hreflang="am" href="https://netsabingo.com/howtoplay?lang=am">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "HowTo",
      "name": "How to Play NetSa Bingo",
      "description": "Complete guide on how to play NetSa Bingo, including rules, patterns, and winning strategies",
      "url": "https://netsabingo.com/howtoplay.php",
      "image": "https://netsabingo.com/assets/images/logo.png",
      "totalTime": "PT10M",
      "supply": [
        {
          "@type": "HowToSupply",
          "name": "NetSa Bingo Account"
        },
        {
          "@type": "HowToSupply",
          "name": "Wallet Balance"
        }
      ],
      "step": [
        {
          "@type": "HowToStep",
          "name": "Getting Started",
          "text": "Create an account or login, add funds to wallet, choose stake amount, join game room",
          "position": 1
        },
        {
          "@type": "HowToStep",
          "name": "Choosing Stake",
          "text": "Select from various stake amounts, check active players and possible wins, click Join Game",
          "position": 2
        },
        {
          "@type": "HowToStep",
          "name": "Playing the Game",
          "text": "Receive bingo card, listen for called numbers, mark matching numbers, complete winning pattern",
          "position": 3
        },
        {
          "@type": "HowToStep",
          "name": "Winning Patterns",
          "text": "Complete horizontal line, vertical line, diagonal line, or full house to win",
          "position": 4
        }
      ],
      "publisher": {
        "@type": "Organization",
        "name": "NetSa Bingo"
      }
    }
    </script>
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
            max-width: 1000px;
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

        /* Section Cards */
        .section-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .section-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .section-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-green), var(--accent-blue));
        }

        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .section-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 20px;
        }

        .section-title {
            font-family: 'Inter', sans-serif;
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
        }

        .section-content {
            color: var(--text-secondary);
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .section-steps {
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

        /* Bingo Card Patterns */
        .bingo-patterns {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 20px;
        }

        .pattern-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
        }

        .pattern-name {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .pattern-description {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 12px;
        }

        .bingo-card {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 4px;
            max-width: 200px;
            margin: 0 auto;
            background: var(--bg-tertiary);
            padding: 8px;
            border-radius: 8px;
        }

        .bingo-cell {
            width: 32px;
            height: 32px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .bingo-cell.marked {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
            box-shadow: 0 0 10px rgba(34, 197, 94, 0.5);
        }

        .bingo-cell.free {
            background: var(--accent-gold);
            color: var(--bg-primary);
            border-color: var(--accent-gold);
            font-weight: 700;
        }

        /* Pattern Specific Styles */
        .horizontal-pattern .bingo-card .bingo-cell:nth-child(6),
        .horizontal-pattern .bingo-card .bingo-cell:nth-child(7),
        .horizontal-pattern .bingo-card .bingo-cell:nth-child(8),
        .horizontal-pattern .bingo-card .bingo-cell:nth-child(9),
        .horizontal-pattern .bingo-card .bingo-cell:nth-child(10) {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .vertical-pattern .bingo-card .bingo-cell:nth-child(2),
        .vertical-pattern .bingo-card .bingo-cell:nth-child(7),
        .vertical-pattern .bingo-card .bingo-cell:nth-child(12),
        .vertical-pattern .bingo-card .bingo-cell:nth-child(17),
        .vertical-pattern .bingo-card .bingo-cell:nth-child(22) {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .diagonal-pattern .bingo-card .bingo-cell:nth-child(1),
        .diagonal-pattern .bingo-card .bingo-cell:nth-child(7),
        .diagonal-pattern .bingo-card .bingo-cell:nth-child(13),
        .diagonal-pattern .bingo-card .bingo-cell:nth-child(19),
        .diagonal-pattern .bingo-card .bingo-cell:nth-child(25) {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .full-house-pattern .bingo-card .bingo-cell {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .full-house-pattern .bingo-card .bingo-cell:nth-child(13) {
            background: var(--accent-gold);
            color: var(--bg-primary);
            border-color: var(--accent-gold);
        }

        /* FAQ Section */
        .faq-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 50px;
        }

        .faq-title {
            font-family: 'Inter', sans-serif;
            font-size: 32px;
            font-weight: 600;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 30px;
        }

        .faq-item {
            border-bottom: 1px solid var(--border-color);
            padding: 20px 0;
        }

        .faq-item:last-child {
            border-bottom: none;
        }

        .faq-question {
            font-family: 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .faq-question:hover {
            color: var(--accent-green);
        }

        .faq-toggle {
            transition: transform 0.3s ease;
        }

        .faq-question.active .faq-toggle {
            transform: rotate(180deg);
        }

        .faq-answer {
            color: var(--text-secondary);
            font-size: 16px;
            line-height: 1.6;
            display: none;
        }

        .faq-answer.active {
            display: block;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            margin-bottom: 50px;
        }

        .cta-title {
            font-family: 'Inter', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: white;
            margin-bottom: 15px;
        }

        .cta-text {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 25px;
        }

        .cta-button {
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
            display: inline-block;
        }

        .cta-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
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
            
            .section-grid {
                grid-template-columns: 1fr;
                gap: 17px;
                margin-bottom: 30px;
            }

            .section-card {
                background: #172a45;
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            }

            .section-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
                margin-bottom: 15px;
            }

            .section-title {
                font-size: 18px;
                font-weight: 600;
                margin-bottom: 10px;
            }

            .section-content {
                font-size: 14px;
                margin-bottom: 15px;
            }

            .step-item {
                font-size: 13px;
                margin-bottom: 8px;
            }

            .step-number {
                width: 20px;
                height: 20px;
                font-size: 10px;
            }

            /* Mobile Bingo Patterns */
            .bingo-patterns {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .pattern-card {
                padding: 12px;
            }

            .pattern-name {
                font-size: 13px;
            }

            .pattern-description {
                font-size: 11px;
            }

            .bingo-card {
                max-width: 160px;
                padding: 6px;
                gap: 3px;
            }

            .bingo-cell {
                width: 28px;
                height: 28px;
                font-size: 10px;
            }

            .faq-section {
                background: #172a45;
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
            }

            .faq-title {
                font-size: 20px;
                font-weight: 600;
                margin-bottom: 20px;
            }

            .faq-item {
                padding: 15px 0;
            }

            .faq-question {
                font-size: 16px;
                font-weight: 500;
            }

            .faq-answer {
                font-size: 14px;
            }

            .cta-section {
                background: linear-gradient(135deg, #22c55e, #3b82f6);
                border-radius: 12px;
                padding: 25px 20px;
                margin-bottom: 20px;
            }

            .cta-title {
                font-size: 20px;
                font-weight: 600;
                margin-bottom: 10px;
            }

            .cta-text {
                font-size: 14px;
                margin-bottom: 20px;
            }

            .cta-button {
                padding: 12px 25px;
                font-size: 14px;
                font-weight: 600;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 20px;
            }

            .section-card {
                padding: 15px;
            }

            .section-title {
                font-size: 16px;
            }

            .section-content {
                font-size: 13px;
            }

            .step-item {
                font-size: 12px;
            }

            .faq-question {
                font-size: 14px;
            }

            .faq-answer {
                font-size: 13px;
            }

            .cta-title {
                font-size: 18px;
            }

            .cta-text {
                font-size: 13px;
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
                <li><a href="betamount.php" class="nav-link active">How To Play</a></li>
                <li><a href="leaderboard.php" class="nav-link">Leaderboards</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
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
        <a href="betamount.php" class="drawer-menu-item active">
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
        <a href="moderator.php" class="drawer-menu-item">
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
            <h1 class="page-title">How to Play NetSa Bingo</h1>
            <p class="page-subtitle">Learn the rules, strategies, and tips to maximize your winnings in NetSa Bingo. Get started in just a few simple steps!</p>

            <!-- Section Grid -->
            <div class="section-grid">
                <?php foreach ($sections as $index => $section): ?>
                    <div class="section-card">
                        <div class="section-icon">
                            <i class="fas <?php echo $section['icon']; ?>"></i>
                        </div>
                        <h2 class="section-title"><?php echo $section['title']; ?></h2>
                        <p class="section-content"><?php echo $section['content']; ?></p>
                        
                        <?php if (isset($section['patterns'])): ?>
                            <!-- Bingo Card Patterns -->
                            <div class="bingo-patterns">
                                <?php foreach ($section['patterns'] as $pattern): ?>
                                    <div class="pattern-card">
                                        <div class="pattern-name"><?php echo $pattern['name']; ?></div>
                                        <div class="pattern-description"><?php echo $pattern['description']; ?></div>
                                        
                                        <!-- Bingo Card Grid -->
                                        <div class="bingo-card <?php echo $pattern['class']; ?>">
                                            <!-- Generate 5x5 bingo card -->
                                            <?php for ($i = 1; $i <= 25; $i++): ?>
                                                <?php if ($i == 13): ?>
                                                    <!-- Center Free Space -->
                                                    <div class="bingo-cell free">FREE</div>
                                                <?php else: ?>
                                                    <!-- Regular numbers -->
                                                    <?php 
                                                    $number = '';
                                                    if ($i <= 5) $number = 'B' . $i;
                                                    elseif ($i <= 10) $number = 'I' . ($i - 5);
                                                    elseif ($i <= 15) $number = 'N' . ($i - 10);
                                                    elseif ($i <= 20) $number = 'G' . ($i - 15);
                                                    else $number = 'O' . ($i - 20);
                                                    
                                                    // Skip N3 (center position)
                                                    if ($i == 13) continue;
                                                    ?>
                                                    <div class="bingo-cell"><?php echo $number; ?></div>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- Regular Steps List -->
                            <ul class="section-steps">
                                <?php foreach ($section['steps'] as $stepIndex => $step): ?>
                                    <li class="step-item">
                                        <span class="step-number"><?php echo $stepIndex + 1; ?></span>
                                        <span><?php echo $step; ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- FAQ Section -->
            <div class="faq-section">
                <h2 class="faq-title">Frequently Asked Questions</h2>
                <?php foreach ($faqs as $index => $faq): ?>
                    <div class="faq-item">
                        <div class="faq-question" onclick="toggleFAQ(<?php echo $index; ?>)">
                            <span><?php echo $faq['question']; ?></span>
                            <i class="fas fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer" id="faq-answer-<?php echo $index; ?>">
                            <?php echo $faq['answer']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- CTA Section -->
            <div class="cta-section">
                <h2 class="cta-title">Ready to Start Playing?</h2>
                <p class="cta-text">Join thousands of players winning big every day. Your next big win is just a click away!</p>
                <a href="betamount.php" class="cta-button">
                    <i class="fas fa-play"></i> Start Playing Now
                </a>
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

    <script>
        // FAQ Toggle Function
        function toggleFAQ(index) {
            const question = document.querySelector(`.faq-question:nth-child(${index + 1})`);
            const answer = document.getElementById(`faq-answer-${index}`);
            
            question.classList.toggle('active');
            answer.classList.toggle('active');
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
    </script>
</body>
</html>
