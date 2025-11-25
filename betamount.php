<?php
session_start();
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get current user data
$debugJoin = isset($_GET['debug']);

$currentUser = getCurrentUser();
$userWallet = null;
$balance = 0.00;
if ($currentUser) {
    $userWallet = getUserWallet($currentUser['id']);
    $balance = $userWallet ? $userWallet['balance'] : 0.00;
}

// Safe display values for guests and logged-in users
$displayName = 'Guest';
$userInitials = 'U';
if (!empty($currentUser['username'])) {
    $displayName = htmlspecialchars($currentUser['username']);
    $userInitials = strtoupper(substr($currentUser['username'], 0, 2));
}

// Get selected game from URL parameter
$selectedGameId = isset($_GET['game']) ? (int)$_GET['game'] : null;

// Calculate possible win based on players and stake amount
function calculatePossibleWin(int $currentPlayers, int $maxPlayers, float $stakeAmount): float {
    // 80% of total pot goes to winner
    $totalPot = $currentPlayers * $stakeAmount;
    $winnerPrize = $totalPot * 0.8;
    return $winnerPrize;
}

// Handle form submission
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_game'])) {
    try {
        $gameId = (int)$_POST['game_id'];
        $stakeAmount = (float)$_POST['stake_amount'];
        $possibleWin = (float)$_POST['possible_win'];
        
        // Check current timer status
        $timer = getSynchronizedTimer($gameId);
        
        if (!$timer || !isset($timer['time_remaining'])) {
            throw new RuntimeException('Timer data unavailable for game ' . $gameId);
        }
        
        // Get actual remaining time from current countdown
        $actualRemainingTime = max(1, (int)$timer['time_remaining']); // At least 1 second
        
        // Create a proper timer for this user's game using ACTUAL remaining time
        // Delete old continuous countdown rounds
        $conn->query("DELETE FROM game_rounds WHERE game_id = $gameId AND status IN ('scheduled', 'ready')");
        
        // Create new round with ACTUAL remaining time (not 50 seconds)
        $startTime = date('Y-m-d H:i:s', strtotime("+{$actualRemainingTime} seconds"));
        $roundNumber = getNextRoundNumber($gameId);
        $stmt = $conn->prepare("INSERT INTO game_rounds (game_id, round_number, status, scheduled_start_at, created_at) VALUES (?, ?, 'scheduled', ?, NOW())");
        $stmt->bind_param("iis", $gameId, $roundNumber, $startTime);
        $stmt->execute();
        
        error_log("Created game timer with ACTUAL remaining time: {$actualRemainingTime} seconds for game $gameId");
        
        // Store in session for other pages
        $_SESSION['current_game'] = [
            'game_id' => $gameId,
            'stake_amount' => $stakeAmount,
            'possible_win' => $possibleWin,
            'joined_at' => time(),
            'time_remaining' => $actualRemainingTime, // Use actual remaining time
            'timer_target_time' => time() + $actualRemainingTime // Target time based on actual countdown
        ];
        
        header("Location: select-card.php?game=$gameId");
        exit();
    } catch (Throwable $joinError) {
        error_log('Join game error: ' . $joinError->getMessage() . ' at ' . $joinError->getFile() . ':' . $joinError->getLine());
        http_response_code(500);
        if ($debugJoin) {
            echo "Join Game Debug Error:\n";
            echo $joinError->getMessage() . "\n";
            echo 'File: ' . $joinError->getFile() . ':' . $joinError->getLine() . "\n";
            echo $joinError->getTraceAsString();
        } else {
            echo "We couldn't join the game right now. Please try again in a moment or contact support.";
        }
        exit();
    }
}

// Get active games from database
$activeGames = getActiveGames();
$gameTimerSettings = getGameTimerSettings();

// Process games for display with new timer system
$stakeTiers = [];
foreach ($activeGames as $game) {
    // Get synchronized timer data
    $timer = getSynchronizedTimer($game['id']);
    
    // Use ticket_price from database (the actual field name)
    $stakeAmount = $game['ticket_price'] ?? 0;
    
    // Calculate possible win based on actual player count (80% of total pot)
    $playerCount = $timer['player_count'];
    $maxPlayers = $game['max_players'] ?? 100;
    // Calculate: 80% of total pot (playerCount * stakeAmount)
    // If no players yet, show minimum (1 player * stakeAmount * 0.8)
    $totalPot = max(1, $playerCount) * $stakeAmount; // Minimum 1 player for display
    $possibleWin = $totalPot * 0.8; // 80% goes to winner, 20% is fee
    
    // Determine countdown display
    $countdownDisplay = 'Waiting';
    if ($timer['status'] === 'playing') {
        $countdownDisplay = 'Playing Now';
    } elseif ($timer['status'] === 'waiting' && $playerCount > 0) {
        // Only show countdown if there are players
        $countdownDisplay = $timer['countdown_display'];
    } elseif ($playerCount === 0) {
        $countdownDisplay = 'Waiting';
    }
    
    $stakeTiers[] = [
        'id' => $game['id'],
        'name' => $game['name'],
        'stake_amount' => $stakeAmount,
        'currency' => 'ETB',
        'max_players' => $maxPlayers,
        'current_players' => $playerCount,
        'status' => $timer['status'],
        'time_remaining' => $timer['time_remaining'],
        'countdown_display' => $countdownDisplay,
        'status_display' => $timer['status'],
        'possible_win' => $possibleWin,
        'timer_started' => $timer['timer_started'],
        'time_remaining_seconds' => $timer['time_remaining'],
        'can_join' => true // Always enable join buttons for testing
    ];
}

// Sort stake tiers by stake amount (ascending order - small to large)
usort($stakeTiers, function($a, $b) {
    return $a['stake_amount'] <=> $b['stake_amount'];
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Choose Your Stake</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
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
            margin-bottom: 50px;
        }

        /* Stake Table */
        .stake-table {
            background: var(--bg-table);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-table);
            overflow: hidden;
        }

        /* Table Header */
        .table-header {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 120px;
            padding: 24px 32px;
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid var(--border-color);
        }

        .header-cell {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Table Rows */
        .table-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 120px;
            padding: 24px 32px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            align-items: center;
            transition: all 0.3s ease;
        }

        .table-row:last-child {
            border-bottom: none;
        }

        .table-row:hover {
            background: var(--bg-row-hover);
        }

        .table-cell {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 500;
            color: var(--text-primary);
        }

        /* Stake Amount */
        .stake-amount {
            color: var(--accent-green);
            font-weight: 600;
            font-size: 18px;
        }

        /* Active Status */
        .active-status {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-badge {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 6px;
            min-width: 60px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .status-badge.status-waiting {
            color: var(--accent-blue);
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .status-badge.timer-danger {
            color: #ef4444 !important;
            background: rgba(239, 68, 68, 0.1) !important;
            border: 1px solid rgba(239, 68, 68, 0.3) !important;
            animation: pulse-red 1s infinite;
        }

        @keyframes pulse-red {
            0%, 100% { 
                background: rgba(239, 68, 68, 0.1);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4);
            }
            50% { 
                background: rgba(239, 68, 68, 0.2);
                box-shadow: 0 0 0 10px rgba(239, 68, 68, 0);
            }
        }

        .status-timer {
            font-family: 'Courier New', monospace;
            font-size: 16px;
            font-weight: 600;
            color: var(--accent-red);
            padding: 6px 12px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 6px;
            min-width: 60px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .status-playing {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: var(--accent-red);
            padding: 6px 12px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 6px;
            min-width: 80px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            animation: pulse-red 2s infinite;
        }

        @keyframes pulse-red {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .status-none {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-muted);
            padding: 6px 12px;
            background: rgba(100, 116, 139, 0.1);
            border: 1px solid rgba(100, 116, 139, 0.3);
            border-radius: 6px;
            min-width: 60px;
            text-align: center;
        }

        /* Join Button */
        .join-btn {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }

        .join-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(34, 197, 94, 0.4);
            background: linear-gradient(135deg, #16a34a, #15803d);
        }

        .join-btn:active {
            transform: translateY(0);
        }

        .join-btn:disabled {
            background: var(--bg-tertiary);
            color: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Loading State */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 200px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--border-color);
            border-top: 3px solid var(--accent-green);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Hide mobile elements on desktop by default */
        .mobile-header,
        .mobile-bottom-nav {
            display: none;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .page-title {
                font-size: 40px;
            }
            
            .table-header,
            .table-row {
                padding: 20px 24px;
            }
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

            .content-container {
                padding: 0;
            }
            
            .page-title {
                font-size: 16px;
                font-weight: 600;
                margin: 0;
                padding: 20px;
                background: transparent;
                color: white;
                text-align: center;
            }
            
            .stake-table {
                margin: 0 17px 17px 17px;
                background: #172a45;
                border-radius: 16px;
                box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
                padding: 20px;
            }

            .table-header {
                display: grid;
                grid-template-columns: 1fr 1fr 1.2fr 0.8fr;
                gap: 12px;
                padding: 0 0 16px 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            .header-cell {
                font-size: 12px;
                font-weight: 600;
                color: rgba(255, 255, 255, 0.8);
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .table-row {
                display: grid;
                grid-template-columns: 1fr 1fr 1.2fr 0.8fr;
                gap: 12px;
                padding: 16px 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
                align-items: center;
            }

            .table-row:last-child {
                border-bottom: none;
            }
            
            .table-cell {
                font-size: 13px;
                color: white;
            }

            .stake-amount {
                font-size: 14px;
                font-weight: 600;
                color: white;
            }

            .possible-win {
                font-size: 13px;
                font-weight: 500;
                color: rgba(255, 255, 255, 0.9);
            }

            .status-badge {
                font-size: 11px;
                padding: 4px 8px;
                border-radius: 4px;
                display: inline-block;
            }
            
            .join-btn {
                width: 49px;
                height: 40px;
                padding: 0 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: 'Inter', sans-serif;
                font-size: 12px;
                line-height: 20px;
                font-weight: 500;
                color: #ffffff;
                background: #22c55e;
                opacity: 1;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                transition: all 0.2s ease;
            }

            .join-btn:hover {
                background: #1b9c4a;
            }

            .join-btn:active {
                background: #157a3a;
            }

            .join-btn:disabled {
                opacity: 0.4;
                cursor: not-allowed;
            }

            .join-btn span {
                display: none;
            }

            .join-btn i {
                display: none;
            }

            .join-btn::after {
                content: 'Join';
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .table-header,
            .table-row {
                padding: 12px 16px;
            }
            
            .stake-amount,
            .possible-win {
                font-size: 16px;
            }
            
            .status-timer {
                font-size: 14px;
                padding: 4px 8px;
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
                            <?= $userInitials ?>
                        </div>
                        <span><?= $displayName ?></span>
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
                    <?= $userInitials ?>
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
            <span>Change moderator</span>
        </a>
        <a href="referrals.php" class="drawer-menu-item">
            <i class="fas fa-gift"></i>
            <span>Referrals</span>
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
            <h1 class="page-title">Please Choose Your Stake</h1>

            <!-- Stake Table -->
            <div class="stake-table">
                <!-- Table Header -->
                <div class="table-header">
                    <div class="header-cell">Stake</div>
                    <div class="header-cell">Active</div>
                    <div class="header-cell">Possible Win</div>
                    <div class="header-cell">Join</div>
                </div>

                <!-- Table Rows -->
                <?php if (!empty($stakeTiers)): ?>
                    <?php foreach ($stakeTiers as $stake): ?>
                        <div class="table-row" data-game-id="<?php echo $stake['id']; ?>" data-max-players="<?php echo $stake['max_players']; ?>" data-stake-amount="<?php echo $stake['stake_amount']; ?>">
                            <div class="table-cell">
                                <span class="stake-amount"><?php echo number_format($stake['stake_amount'], 2); ?> birr</span>
                            </div>
                            <div class="table-cell">
                                <div class="active-status">
                                    <span class="status-badge status-<?php echo $stake['status']; ?> <?php echo ($stake['status'] === 'waiting' && $stake['current_players'] > 0) ? 'timer-danger' : ''; ?>" 
                                          id="status-<?php echo $stake['id']; ?>"
                                          data-game-id="<?php echo $stake['id']; ?>"
                                          data-time-remaining="<?php echo $stake['time_remaining_seconds']; ?>"
                                          data-player-count="<?php echo $stake['current_players']; ?>">
                                        <?php echo $stake['countdown_display']; ?>
                                    </span>
                                </div>
                            </div>
                        
                            <div class="table-cell">
                                <span class="possible-win" id="possible-win-<?php echo $stake['id']; ?>"><?php echo number_format($stake['possible_win'], 2); ?> Birr</span>
                            </div>
                            <div class="table-cell">
                                <?php if ($stake['can_join']): ?>
                                    <button class="join-btn stake-button" 
                                            onclick="joinGame(<?php echo $stake['id']; ?>, <?php echo $stake['stake_amount']; ?>, <?php echo $stake['possible_win']; ?>)">
                                        <span>Join Game</span>
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                <?php else: ?>
                                    <button class="join-btn" disabled>
                                        <span><?php echo $stake['status'] === 'playing' ? 'Game in Progress' : 'Room Full'; ?></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">
                        <div class="spinner"></div>
                        <p style="margin-top: 20px; color: #8892b0;">
                            <?php 
                            echo "Debug: Active games = " . count($activeGames) . ", Stake tiers = " . count($stakeTiers);
                            if (!empty($activeGames)) {
                                echo "<br>Game 1 ID: " . $activeGames[0]['id'];
                                echo "<br>Game 1 Name: " . $activeGames[0]['name'];
                                echo "<br>Game 1 Price: " . ($activeGames[0]['ticket_price'] ?? 'N/A');
                            }
                            ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Mobile Bottom Navigation -->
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
        // Game status management
        const GAME_STATUS_ENDPOINT = 'game-status.php';
        const gameTimers = {};
        const gameStatuses = {};

        // Update game status from server
        function updateGameStatus(gameId) {
            fetch(GAME_STATUS_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=get_status&game_id=${gameId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateGameDisplay(gameId, data);
                }
            })
            .catch(error => {
                console.error('Error updating game status:', error);
            });
        }

        // Update game display based on status
        function updateGameDisplay(gameId, data) {
            const gameCard = document.querySelector(`[data-game-id="${gameId}"]`);
            if (!gameCard) return;

            const statusBadge = gameCard.querySelector('.status-badge');
            const playersInfo = gameCard.querySelector('.players-info');
            const joinButton = gameCard.querySelector('.stake-button');
            
            // Update status display
            if (data.status === 'playing') {
                statusBadge.className = 'status-badge status-playing';
                statusBadge.textContent = 'Playing Now';
                if (joinButton) {
                    joinButton.disabled = true;
                    joinButton.textContent = 'Game in Progress';
                }
                // Clear timer if exists
                if (gameTimers[gameId]) {
                    clearInterval(gameTimers[gameId]);
                    delete gameTimers[gameId];
                }
            } else if (data.status === 'waiting') {
                statusBadge.className = 'status-badge status-waiting';
                if (data.time_remaining > 0) {
                    statusBadge.textContent = formatTime(data.time_remaining);
                    // Start countdown
                    startCountdown(gameId, data.time_remaining);
                } else {
                    statusBadge.textContent = 'Starting...';
                }
                if (joinButton) {
                    joinButton.disabled = false;
                    joinButton.textContent = 'Join Game';
                }
            } else if (data.status === 'none') {
                statusBadge.className = 'status-badge status-none';
                statusBadge.textContent = 'Open';
                if (joinButton) {
                    joinButton.disabled = false;
                    joinButton.textContent = 'Join Game';
                }
            }

            // Update player count
            if (playersInfo) {
                const playerCount = playersInfo.querySelector('span');
                const playerBar = playersInfo.querySelector('.players-fill');
                if (playerCount) {
                    playerCount.textContent = `${data.player_count}/${gameCard.dataset.maxPlayers}`;
                }
                if (playerBar) {
                    const percentage = (data.player_count / parseInt(gameCard.dataset.maxPlayers)) * 100;
                    playerBar.style.width = `${percentage}%`;
                }
            }

            // Update possible win amount
            const possibleWinElement = gameCard.querySelector('.possible-win');
            if (possibleWinElement) {
                const stakeAmount = parseFloat(gameCard.dataset.stakeAmount);
                const totalPot = Math.max(1, data.player_count) * stakeAmount;
                const possibleWin = totalPot * 0.8;
                possibleWinElement.textContent = `${possibleWin.toFixed(2)} Birr`;
            }
        }

        // Start countdown for a game
        function startCountdown(gameId, initialTime) {
            if (gameTimers[gameId]) {
                clearInterval(gameTimers[gameId]);
            }

            let timeLeft = initialTime;
            gameTimers[gameId] = setInterval(() => {
                timeLeft--;
                
                const gameCard = document.querySelector(`[data-game-id="${gameId}"]`);
                const statusBadge = gameCard.querySelector('.status-badge');
                
                if (timeLeft <= 0) {
                    clearInterval(gameTimers[gameId]);
                    delete gameTimers[gameId];
                    
                    // Timer expired - update status
                    statusBadge.textContent = 'Starting...';
                    statusBadge.className = 'status-badge status-playing';
                    
                    // If user has joined this game, redirect to select-card.php
                    const currentGameData = <?php echo json_encode($_SESSION['current_game'] ?? null); ?>;
                    if (currentGameData && currentGameData.game_id == gameId) {
                        console.log('Timer expired for joined game, redirecting to select-card.php');
                        window.location.href = 'select-card.php';
                    }
                    
                    return;
                }
                
                // Update display
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                statusBadge.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
                
                // Add warning styling
                if (timeLeft <= 10) {
                    statusBadge.style.color = '#ef4444';
                    statusBadge.style.fontWeight = 'bold';
                } else if (timeLeft <= 30) {
                    statusBadge.style.color = '#f59e0b';
                }
            }, 1000);
        }

        // Format time as MM:SS
        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            return String(minutes).padStart(2, '0') + ':' + String(remainingSeconds).padStart(2, '0');
        }

        // Join game with POST method
        function joinGame(gameId, stakeAmount, possibleWin) {
            // Check user balance
            const userBalance = <?php echo $balance; ?>;
            
            if (userBalance < stakeAmount) {
                alert('Insufficient balance! Please add funds to your wallet.');
                return;
            }

            // Create and submit form with POST method
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'betamount.php';
            
            // Add hidden inputs
            const gameIdInput = document.createElement('input');
            gameIdInput.type = 'hidden';
            gameIdInput.name = 'game_id';
            gameIdInput.value = gameId;
            form.appendChild(gameIdInput);
            
            const stakeInput = document.createElement('input');
            stakeInput.type = 'hidden';
            stakeInput.name = 'stake_amount';
            stakeInput.value = stakeAmount;
            form.appendChild(stakeInput);
            
            const winInput = document.createElement('input');
            winInput.type = 'hidden';
            winInput.name = 'possible_win';
            winInput.value = possibleWin;
            form.appendChild(winInput);
            
            const joinInput = document.createElement('input');
            joinInput.type = 'hidden';
            joinInput.name = 'join_game';
            joinInput.value = '1';
            form.appendChild(joinInput);
            
            // Submit form
            document.body.appendChild(form);
            form.submit();
        }

        // Profile Dropdown Toggle
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Language Toggle
        function toggleLanguage() {
            // Language toggle functionality
            console.log('Language toggle clicked');
        }

        // Individual game countdown timers
        const gameCountdowns = {};
        
        function startIndividualCountdown(gameId, initialTime, playerCount, delaySeconds = 5) {
            // Only start countdown if there are players
            if (playerCount === 0) {
                return;
            }
            
            // Clear existing interval if any
            if (gameCountdowns[gameId]) {
                clearInterval(gameCountdowns[gameId]);
            }
            
            const statusBadge = document.querySelector(`[data-game-id="${gameId}"]`);
            if (!statusBadge) return;
            
            // Show initial status during delay
            let delayTime = delaySeconds;
            statusBadge.textContent = 'Starting in ' + delayTime + 's';
            statusBadge.className = 'status-badge status-waiting';
            
            // Start delay countdown
            gameCountdowns[gameId] = setInterval(function() {
                delayTime--;
                
                if (delayTime <= 0) {
                    // Delay finished - start actual game countdown
                    clearInterval(gameCountdowns[gameId]);
                    startGameCountdown(gameId, initialTime, statusBadge);
                    return;
                }
                
                // Update delay display
                statusBadge.textContent = 'Starting in ' + delayTime + 's';
            }, 1000);
        }
        
        function startGameCountdown(gameId, initialTime, statusBadge) {
            let timeLeft = initialTime;
            
            gameCountdowns[gameId] = setInterval(function() {
                timeLeft--;
                
                if (timeLeft <= 0) {
                    // Timer expired - show "Playing Now"
                    clearInterval(gameCountdowns[gameId]);
                    delete gameCountdowns[gameId];
                    statusBadge.textContent = 'Playing Now';
                    statusBadge.className = 'status-badge status-playing';
                    
                    // Disable join button
                    const gameRow = document.querySelector(`[data-game-id="${gameId}"]`);
                    if (gameRow) {
                        const joinBtn = gameRow.querySelector('.join-btn');
                        if (joinBtn) {
                            joinBtn.disabled = true;
                            joinBtn.innerHTML = '<span>Game in Progress</span>';
                        }
                    }
                    return;
                }
                
                // Update countdown display
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                statusBadge.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                statusBadge.className = 'status-badge status-waiting timer-danger';
                
                // Add danger styling for low time
                if (timeLeft <= 10) {
                    statusBadge.style.color = '#ef4444';
                    statusBadge.style.fontWeight = 'bold';
                }
            }, 1000);
        }
        
        // Update possible win when players join
        function updatePossibleWin(gameId, playerCount, stakeAmount, gameStatus) {
            const possibleWinElement = document.getElementById(`possible-win-${gameId}`);
            if (possibleWinElement) {
                // Only update if game is not playing (waiting or none status)
                if (gameStatus === 'playing') {
                    return; // Don't update once game has started
                }
                
                // Calculate: totalPot = playerCount * stakeAmount, possibleWin = totalPot * 0.8
                const totalPot = Math.max(1, playerCount) * stakeAmount; // Minimum 1 player
                const possibleWin = totalPot * 0.8; // 80% to winner, 20% fee
                possibleWinElement.textContent = possibleWin.toFixed(2) + ' Birr';
                
                // Also update the data attribute for the join button
                const gameRow = document.querySelector(`[data-game-id="${gameId}"]`);
                if (gameRow) {
                    const joinBtn = gameRow.querySelector('.join-btn');
                    if (joinBtn) {
                        // Update onclick to use new possible win value
                        joinBtn.setAttribute('onclick', `joinGame(${gameId}, ${stakeAmount}, ${possibleWin})`);
                    }
                }
            }
        }

        // Start countdowns when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize countdown for each game with players
            const statusBadges = document.querySelectorAll('.status-badge');
            statusBadges.forEach(function(badge) {
                const gameId = badge.dataset.gameId;
                const timeRemaining = parseInt(badge.dataset.timeRemaining);
                const playerCount = parseInt(badge.dataset.playerCount);
                
                // Only start countdown if game has players and time remaining
                if (playerCount > 0 && timeRemaining > 0) {
                    startIndividualCountdown(gameId, timeRemaining, playerCount);
                }
            });
            
            // Poll for updates every 2 seconds to update possible win in real-time
            setInterval(function() {
                // Refresh page data to get latest player counts and statuses
                fetch(GAME_STATUS_ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'ajax_action=get_all_games&game_id=0' // game_id=0 means get all games
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.games) {
                            data.games.forEach(game => {
                                // Get stake amount from the row data attribute
                                const gameRow = document.querySelector(`[data-game-id="${game.id}"]`);
                                if (!gameRow) return;
                                
                                const stakeAmount = parseFloat(gameRow.dataset.stakeAmount) || game.stake_amount;
                                
                                // Update possible win only if game is not playing (waiting or none)
                                if (game.status !== 'playing') {
                                    updatePossibleWin(game.id, game.player_count, stakeAmount, game.status);
                                    
                                    // Update player count in status badge data attribute
                                    const statusBadge = gameRow.querySelector('.status-badge');
                                    if (statusBadge) {
                                        statusBadge.setAttribute('data-player-count', game.player_count);
                                    }
                                }

                                // Update status if changed to playing
                                if (game.status === 'playing') {
                                    const statusBadge = gameRow.querySelector('.status-badge');
                                    if (statusBadge && statusBadge.textContent !== 'Playing Now') {
                                        statusBadge.textContent = 'Playing Now';
                                        statusBadge.className = 'status-badge status-playing';
                                        
                                        // Disable join button
                                        const joinBtn = gameRow.querySelector('.join-btn');
                                        if (joinBtn) {
                                            joinBtn.disabled = true;
                                            joinBtn.innerHTML = '<span>Game in Progress</span>';
                                        }
                                    }
                                }
                            });
                        }
                    })
                    .catch(error => console.error('Error fetching game updates:', error));
            }, 2000);
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });
    </script>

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
