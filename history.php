<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

try {
    // Get current user data
    $currentUser = getCurrentUser();
    if (!$currentUser) {
        throw new Exception("Unable to get current user data");
    }
    
    $userWallet = getUserWallet($currentUser['id']);
    if (!$userWallet) {
        throw new Exception("Unable to get user wallet data");
    }
    $balance = $userWallet['balance'] ?? 0.00;

    // Get game history
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 20;
    $offset = ($page - 1) * $limit;

    $gameHistory = getGameHistory($currentUser['id'], $limit, $offset);
    $userStats = getUserStatistics($currentUser['id']);
    $totalGames = $userStats['total_games'] ?? 0;
    $totalPages = ceil($totalGames / $limit);
    
} catch (Exception $e) {
    // Log the error
    error_log("History page error: " . $e->getMessage());
    
    // Show user-friendly error message
    $errorMessage = "An error occurred while loading your history: " . $e->getMessage();
    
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
    <title>NetSa Bingo - Game History</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-card: rgba(23, 42, 69, 0.8);
            --bg-tertiary: #1e3a5f;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-gold: #fbbf24;
            --accent-blue: #3b82f6;
            --border-color: #ffffff1a;
            --shadow-glow: 0 0 30px rgba(34, 197, 94, 0.3);
            --shadow-card: 0 10px 40px rgba(0, 0, 0, 0.3);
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
            background: linear-gradient(135deg, #1e293b, #334135);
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

        .history-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .history-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .history-title {
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .history-subtitle {
            font-size: 20px;
            color: var(--text-secondary);
        }

        /* Stats Overview */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .overview-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            box-shadow: var(--shadow-card);
        }

        .overview-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .overview-value.total {
            color: var(--accent-blue);
        }

        .overview-value.wins {
            color: var(--accent-green);
        }

        .overview-value.losses {
            color: var(--accent-red);
        }

        .overview-value.winrate {
            color: var(--accent-gold);
        }

        .overview-label {
            font-size: 14px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* History Table */
        .history-table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            margin-bottom: 40px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .table-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
        }

        .filter-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: #2d4a6f;
        }

        .filter-btn.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        /* Table Styles */
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table thead {
            border-bottom: 2px solid var(--border-color);
        }

        .history-table th {
            text-align: left;
            padding: 16px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .history-table td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 14px;
        }

        .history-table tbody tr {
            transition: background 0.3s ease;
        }

        .history-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .game-id {
            font-weight: 600;
            color: var(--accent-blue);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.won {
            background: rgba(34, 197, 94, 0.2);
            color: var(--accent-green);
            border: 1px solid var(--accent-green);
        }

        .status-badge.lost {
            background: rgba(239, 68, 68, 0.2);
            color: var(--accent-red);
            border: 1px solid var(--accent-red);
        }

        .status-badge.in-progress {
            background: rgba(251, 191, 36, 0.2);
            color: var(--accent-gold);
            border: 1px solid var(--accent-gold);
        }

        .amount {
            font-weight: 600;
        }

        .amount.stake {
            color: var(--text-secondary);
        }

        .amount.prize {
            color: var(--accent-green);
        }

        .date {
            color: var(--text-muted);
            font-size: 13px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .action-btn.view-btn:hover {
            background: var(--accent-blue);
            border-color: var(--accent-blue);
        }

        .action-btn.win-btn:hover {
            background: var(--accent-gold);
            border-color: var(--accent-gold);
        }

        .action-btn.replay-btn:hover {
            background: var(--accent-green);
            border-color: var(--accent-green);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            max-width: 600px;
            margin: 50px auto;
            position: relative;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 24px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        .modal-close {
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 18px;
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }

        .modal-body {
            padding: 24px;
        }

        .card-info {
            margin-bottom: 24px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .info-value {
            color: var(--text-primary);
            font-weight: 500;
            font-size: 14px;
        }

        .bingo-card-display {
            display: flex;
            justify-content: center;
            padding: 20px;
            background: var(--bg-primary);
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .mini-bingo-card {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            max-width: 300px;
        }

        .mini-bingo-header {
            display: contents;
        }

        .mini-bingo-letter {
            background: var(--accent-green);
            color: white;
            padding: 8px;
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            border-radius: 6px;
        }

        .mini-bingo-cell {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 12px 8px;
            text-align: center;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-primary);
            border-radius: 6px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mini-bingo-cell.free {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            color: var(--bg-primary);
            font-weight: 700;
        }

        .mini-bingo-cell.called {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            font-weight: 700;
            transform: scale(0.95);
            box-shadow: 0 2px 8px rgba(34, 197, 94, 0.4);
        }

        .called-numbers-display {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            max-width: 300px;
        }

        .called-number-chip {
            background: var(--accent-green);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            font-size: 64px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }

        .empty-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .empty-desc {
            font-size: 16px;
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        .play-btn {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .play-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 32px;
        }

        .pagination-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .pagination-btn:hover {
            background: #2d4a6f;
        }

        .pagination-btn.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Responsive Design */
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
            
            .history-title {
                font-size: 36px;
            }
            
            .history-subtitle {
                font-size: 18px;
            }
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .history-table-container {
                padding: 20px;
                overflow-x: auto;
            }
            
            .history-table {
                min-width: 600px;
            }
            
            .table-header {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }
            
            .filter-buttons {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            main {
                padding: 16px;
            }
            
            .history-title {
                font-size: 28px;
            }
            
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .overview-card {
                padding: 20px;
            }
            
            .overview-value {
                font-size: 24px;
            }
            
            .history-table th,
            .history-table td {
                padding: 12px 8px;
                font-size: 12px;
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
        @media (max-width: 768px) {
            /* Mobile Header */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e193b, #334155);
                border-bottom: 2px solid var(--accent-green);
                z-index: 999;
                padding: 12px 20px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .mobile-logo {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .mobile-logo-circle {
                width: 32px;
                height: 32px;
                background: linear-gradient(135deg, var(--accent-green), #10b981);
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 700;
                font-size: 16px;
                color: white;
                box-shadow: 0 2px 8px rgba(34, 197, 94, 0.4);
            }
            
            .mobile-header-actions {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            
            .mobile-referral-header {
                background: linear-gradient(135deg, var(--accent-green), #10b981);
                color: white;
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 4px;
                border: 2px solid rgba(34, 197, 94, 0.3);
            }
            
            .mobile-referral-header:hover {
                background: linear-gradient(135deg, #16a34a, #15803d);
            }
            
            .mobile-profile-btn {
                background: rgba(255, 255, 255, 0.1);
                color: var(--text-primary);
                border: 1px solid rgba(255, 255, 255, 0.2);
                padding: 8px;
                border-radius: 8px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-profile-btn:hover {
                background: rgba(255, 255, 255, 0.15);
                border-color: var(--accent-green);
            }
            
            .mobile-user-avatar {
                width: 20px;
                height: 20px;
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: 600;
                color: var(--bg-primary);
            }
            
            /* Hide desktop header */
            header {
                display: none !important;
            }
            
            /* Mobile Bottom Navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e293b, #334155);
                border-top: 2px solid var(--accent-green);
                z-index: 1000;
                padding: 12px 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
                display: flex;
                justify-content: space-around;
                align-items: center;
            }
            
            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
                padding: 8px 12px;
                border-radius: 8px;
                background: rgba(255, 255, 255, 0.05);
                border: 1px solid transparent;
                min-width: 60px;
                text-decoration: none;
                color: inherit;
            }
            
            .mobile-nav-item:hover {
                background: rgba(255, 255, 255, 0.1);
                border-color: var(--accent-green);
            }
            
            .mobile-nav-item.active {
                background: var(--accent-green);
                color: white;
                border-color: var(--accent-green);
            }
            
            .mobile-nav-icon {
                font-size: 18px;
                color: var(--text-primary);
            }
            
            .mobile-nav-item.active .mobile-nav-icon {
                color: white;
            }
            
            .mobile-nav-text {
                font-size: 11px;
                font-weight: 500;
                color: var(--text-primary);
            }
            
            .mobile-nav-item.active .mobile-nav-text {
                color: white;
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
                margin-top: 60px !important;
                margin-bottom: 80px !important;
                padding: 20px;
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
        <!-- Mobile Logo -->
        <div class="mobile-logo">
            <div class="mobile-logo-circle">N</div>
        </div>

        <!-- Mobile Header Actions -->
        <div class="mobile-header-actions">
            <!-- Mobile Referral Button -->
            <button class="mobile-referral-header" onclick="goToReferral()">
                <i class="fas fa-gift"></i>
                <span>Referral</span>
            </button>

            <!-- Mobile Profile Button -->
            <button class="mobile-profile-btn" onclick="goToProfile()">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <main>
        <div class="history-container">
            <!-- History Header -->
            <div class="history-header">
                <h1 class="history-title">Game History</h1>
                <p class="history-subtitle">Track your gaming performance and results</p>
            </div>

            <!-- Stats Overview -->
            <div class="stats-overview">
                <div class="overview-card">
                    <div class="overview-value total"><?php echo number_format($totalGames); ?></div>
                    <div class="overview-label">Total Games</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value wins"><?php echo number_format(getUserStatistics($currentUser['id'])['total_wins']); ?></div>
                    <div class="overview-label">Total Wins</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value losses"><?php echo number_format(getUserStatistics($currentUser['id'])['total_losses']); ?></div>
                    <div class="overview-label">Total Losses</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value winrate"><?php echo getUserStatistics($currentUser['id'])['win_rate']; ?>%</div>
                    <div class="overview-label">Win Rate</div>
                </div>
            </div>

            <!-- History Table -->
            <div class="history-table-container">
                <div class="table-header">
                    <h2 class="table-title">Recent Games</h2>
                    <div class="filter-buttons">
                        <button class="filter-btn active" onclick="filterGames('all')">All</button>
                        <button class="filter-btn" onclick="filterGames('won')">Won</button>
                        <button class="filter-btn" onclick="filterGames('lost')">Lost</button>
                        <button class="filter-btn" onclick="filterGames('in-progress')">In Progress</button>
                    </div>
                </div>

                <?php if (count($gameHistory) > 0): ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Game ID</th>
                                <th>Card Number</th>
                                <th>Stake Amount</th>
                                <th>Prize Amount</th>
                                <th>Status</th>
                                <th>Date Played</th>
                                <th>Result</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody">
                            <?php foreach ($gameHistory as $game): ?>
                                <tr data-status="<?php echo $game['is_winner'] ? 'won' : ($game['game_status'] === 'completed' ? 'lost' : 'in-progress'); ?>">
                                    <td class="game-id">#<?php echo $game['game_id']; ?></td>
                                    <td><?php echo $game['card_number'] ?: 'N/A'; ?></td>
                                    <td class="amount stake">ETB <?php echo number_format($game['stake_amount'], 2); ?></td>
                                    <td class="amount prize">ETB <?php echo number_format($game['prize_amount'], 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php 
                                            echo $game['is_winner'] ? 'won' : 
                                                 ($game['game_status'] === 'completed' ? 'lost' : 'in-progress'); 
                                        ?>">
                                            <?php 
                                            echo $game['is_winner'] ? 'Won' : 
                                                 ($game['game_status'] === 'completed' ? 'Lost' : 'In Progress'); 
                                            ?>
                                        </span>
                                    </td>
                                    <td class="date"><?php echo date('M j, Y H:i', strtotime($game['date_played'])); ?></td>
                                    <td class="amount <?php echo $game['is_winner'] ? 'prize' : 'stake'; ?>">
                                        <?php echo $game['result']; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn view-btn" onclick="viewBingoCard(<?php echo $game['game_id']; ?>, <?php echo $game['card_number'] ?: 'null'; ?>)" title="View Bingo Card">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($game['game_status'] === 'completed' && $game['is_winner']): ?>
                                                <button class="action-btn win-btn" onclick="viewWinDetails(<?php echo $game['game_id']; ?>)" title="View Win Details">
                                                    <i class="fas fa-trophy"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="action-btn replay-btn" onclick="replayGame(<?php echo $game['game_id']; ?>)" title="Play Similar Game">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-gamepad"></i>
                        </div>
                        <h3 class="empty-title">No Games Yet</h3>
                        <p class="empty-desc">Start playing to see your game history here</p>
                        <a href="home.php" class="play-btn">
                            <i class="fas fa-play"></i>
                            Play Now
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page || $i == $page - 1 || $i == $page + 1 || $i == 1 || $i == $totalPages): ?>
                                <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php elseif ($i == $page - 2 || $i == $page + 2): ?>
                                <span class="pagination-btn" style="border: none; background: none;">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Bingo Card Modal -->
    <div id="bingoCardModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Bingo Card Details</h3>
                <button class="modal-close" onclick="closeBingoCardModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="card-info">
                    <div class="info-row">
                        <span class="info-label">Game ID:</span>
                        <span class="info-value" id="modalGameId">#</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Card Number:</span>
                        <span class="info-value" id="modalCardNumber">#</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date Played:</span>
                        <span class="info-value" id="modalDatePlayed">#</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value" id="modalStatus">#</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Called Numbers:</span>
                        <span class="info-value" id="modalCalledNumbers">Loading...</span>
                    </div>
                </div>
                <div class="bingo-card-display" id="bingoCardDisplay">
                    <!-- Bingo card will be loaded here -->
                </div>
            </div>
        </div>
    </div>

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

        // Filter games
        function filterGames(status) {
            const rows = document.querySelectorAll('#historyTableBody tr');
            const buttons = document.querySelectorAll('.filter-btn');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter rows
            rows.forEach(row => {
                if (status === 'all') {
                    row.style.display = '';
                } else {
                    const rowStatus = row.getAttribute('data-status');
                    row.style.display = rowStatus === status ? '' : 'none';
                }
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Add hover effects to table rows
        document.querySelectorAll('.history-table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.background = 'rgba(34, 197, 94, 0.05)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.background = '';
            });
        });

        // Bingo Card Modal Functions
        function viewBingoCard(gameId, cardNumber) {
            console.log('Viewing bingo card for game:', gameId, 'card:', cardNumber);
            
            // Show loading state
            document.getElementById('bingoCardDisplay').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; color: var(--accent-green);"></i><p style="margin-top: 16px; color: var(--text-secondary);">Loading bingo card...</p></div>';
            
            // Update modal info
            document.getElementById('modalGameId').textContent = '#' + gameId;
            document.getElementById('modalCardNumber').textContent = cardNumber ? '#' + cardNumber : 'N/A';
            
            // Fetch bingo card data
            fetch('config/get_bingo_card.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `game_id=${gameId}&card_number=${cardNumber || ''}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayBingoCard(data.cardData, data.gameInfo, data.calledNumbers);
                } else {
                    document.getElementById('bingoCardDisplay').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-exclamation-triangle" style="font-size: 24px; color: var(--accent-red);"></i><p style="margin-top: 16px; color: var(--text-secondary);">' + (data.message || 'Unable to load bingo card') + '</p></div>';
                }
            })
            .catch(error => {
                console.error('Error loading bingo card:', error);
                document.getElementById('bingoCardDisplay').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-exclamation-triangle" style="font-size: 24px; color: var(--accent-red);"></i><p style="margin-top: 16px; color: var(--text-secondary);">Error loading bingo card</p></div>';
            });
            
            // Show modal
            document.getElementById('bingoCardModal').style.display = 'block';
        }

        function displayBingoCard(cardData, gameInfo, calledNumbers = []) {
            // Update modal info with game details
            document.getElementById('modalDatePlayed').textContent = gameInfo.date_played ? new Date(gameInfo.date_played).toLocaleString() : 'N/A';
            
            const statusElement = document.getElementById('modalStatus');
            if (gameInfo.is_winner) {
                statusElement.innerHTML = '<span class="status-badge won">Won</span>';
            } else if (gameInfo.game_status === 'completed') {
                statusElement.innerHTML = '<span class="status-badge lost">Lost</span>';
            } else {
                statusElement.innerHTML = '<span class="status-badge in-progress">In Progress</span>';
            }
            
            // Display called numbers
            const calledNumbersElement = document.getElementById('modalCalledNumbers');
            if (calledNumbers && calledNumbers.length > 0) {
                const calledNumbersHTML = calledNumbers.map(num => 
                    `<span class="called-number-chip">${num}</span>`
                ).join('');
                calledNumbersElement.innerHTML = `<div class="called-numbers-display">${calledNumbersHTML}</div>`;
            } else {
                calledNumbersElement.innerHTML = '<span style="color: var(--text-muted);">No numbers called yet</span>';
            }
            
            // Generate bingo card HTML
            let cardHTML = '<div class="mini-bingo-card">';
            
            // Add header row
            const letters = ['B', 'I', 'N', 'G', 'O'];
            letters.forEach(letter => {
                cardHTML += `<div class="mini-bingo-letter">${letter}</div>`;
            });
            
            // Add card data
            if (cardData && typeof cardData === 'object') {
                const columns = ['B', 'I', 'N', 'G', 'O'];
                for (let row = 0; row < 5; row++) {
                    columns.forEach((col, colIndex) => {
                        if (col === 'N' && row === 2) {
                            // Center FREE space
                            cardHTML += '<div class="mini-bingo-cell free">FREE</div>';
                        } else if (cardData[col] && cardData[col][row] !== undefined) {
                            const number = cardData[col][row];
                            const isCalled = calledNumbers.includes(number);
                            const cellClass = isCalled ? 'mini-bingo-cell called' : 'mini-bingo-cell';
                            cardHTML += `<div class="${cellClass}">${number}</div>`;
                        } else {
                            cardHTML += '<div class="mini-bingo-cell">-</div>';
                        }
                    });
                }
            } else {
                // Fallback if no card data
                for (let i = 0; i < 25; i++) {
                    cardHTML += '<div class="mini-bingo-cell">-</div>';
                }
            }
            
            cardHTML += '</div>';
            document.getElementById('bingoCardDisplay').innerHTML = cardHTML;
        }

        function closeBingoCardModal() {
            document.getElementById('bingoCardModal').style.display = 'none';
        }

        function viewWinDetails(gameId) {
            alert('Win details for game #' + gameId + ' - Feature coming soon!');
        }

        function replayGame(gameId) {
            // Redirect to select card with similar game parameters
            window.location.href = 'select-card.php?game=' + gameId + '&stake=80&possiblewin=88';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bingoCardModal');
            if (event.target === modal) {
                closeBingoCardModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeBingoCardModal();
            }
        });
    </script>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item">
            <i class="fas fa-home mobile-nav-icon"></i>
            <span class="mobile-nav-text">Home</span>
        </a>
        
        <!-- Leaderboard -->
        <a href="#" class="mobile-nav-item">
            <i class="fas fa-trophy mobile-nav-icon"></i>
            <span class="mobile-nav-text">Leaderboard</span>
        </a>
        
        <!-- Balance -->
        <div class="mobile-balance" onclick="goToWallet()">
            <i class="fas fa-coins"></i>
            <span>ETB <?php echo number_format($balance, 2); ?></span>
        </div>
        
        <!-- Profile -->
        <a href="profile.php" class="mobile-nav-item">
            <i class="fas fa-user mobile-nav-icon"></i>
            <span class="mobile-nav-text">Profile</span>
        </a>
        
        <!-- Menu -->
        <a href="#" class="mobile-nav-item" onclick="toggleMobileMenu(); return false;">
            <i class="fas fa-bars mobile-nav-icon"></i>
            <span class="mobile-nav-text">Menu</span>
        </a>
    </div>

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
