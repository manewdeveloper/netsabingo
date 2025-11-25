<?php
// Enhanced confirmation system
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';
require_once 'config/confirm_card_functions.php';
require_once 'config/card_functions.php';
require_once 'config/pregenerated_card_functions.php';

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Rate limiting for card confirmations - only on actual submissions within time window
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_card'])) {
    // Check rate limiting with time window (5 submissions per minute)
    $currentTime = time();
    $rateWindow = 60; // 1 minute window
    
    // Initialize as array if not set or if it's an integer (from old system)
    if (!isset($_SESSION['card_confirmation_attempts']) || !is_array($_SESSION['card_confirmation_attempts'])) {
        $_SESSION['card_confirmation_attempts'] = [];
    }
    
    // Clean old attempts outside the time window
    $_SESSION['card_confirmation_attempts'] = array_filter(
        $_SESSION['card_confirmation_attempts'], 
        function($timestamp) use ($currentTime, $rateWindow) {
            return ($currentTime - $timestamp) < $rateWindow;
        }
    );
    
    // Re-index array to ensure proper array structure
    $_SESSION['card_confirmation_attempts'] = array_values($_SESSION['card_confirmation_attempts']);
    
    // Add current attempt
    $_SESSION['card_confirmation_attempts'][] = $currentTime;
    
    // Check if exceeded rate limit (5 attempts per minute)
    if (count($_SESSION['card_confirmation_attempts']) > 5) {
        header('HTTP/1.0 429 Too Many Requests');
        echo "<!DOCTYPE html><html><head><title>Rate Limit Exceeded</title>";
        echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin:5px;}.btn:hover{background:#16a34a;}</style></head><body>";
        echo "<div class='container'>";
        echo "<h1 class='title'>⏱️ Rate Limit Exceeded</h1>";
        echo "<p class='message'>Too many confirmation attempts. Please wait a moment before trying again.</p>";
        echo "<p style='font-size:14px;color:#94a3b8;margin-bottom:20px;'>Maximum 5 confirmations per minute allowed.</p>";
        echo "<a href='javascript:history.back()' class='btn'>🔙 Go Back</a>";
        echo "<a href='select-card.php' class='btn'>🎯 Select New Card</a>";
        echo "</div></body></html>";
        exit();
    }
}

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get game data from session (POST method)
if (!isset($_SESSION['current_game'])) {
    // Check if user is trying to access with old GET parameters
    if (isset($_GET['game']) && isset($_GET['stake'])) {
        echo "<!DOCTYPE html><html><head><title>Navigation Error</title>";
        echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.details{font-size:14px;color:#94a3b8;margin-bottom:20px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin:5px;}.btn:hover{background:#16a34a;}</style></head><body>";
        echo "<div class='container'>";
        echo "<h1 class='title'>❌ Navigation Error</h1>";
        echo "<p class='message'>You're using an old URL format with GET parameters.</p>";
        echo "<p class='details'>The system has been updated to use secure session-based navigation.</p>";
        echo "<p class='details'>Please start from the bet amount page to continue.</p>";
        echo "<a href='betamount.php' class='btn'>🎯 Go to Bet Amount</a>";
        echo "</div></body></html>";
        exit();
    } else {
        echo "<!DOCTYPE html><html><head><title>Session Error</title>";
        echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;}.btn:hover{background:#16a34a;}</style></head><body>";
        echo "<div class='container'>";
        echo "<h1 class='title'>⚠️ Session Error</h1>";
        echo "<p class='message'>No game session found. Please start a new game.</p>";
        echo "<a href='betamount.php' class='btn'>🎯 Start New Game</a>";
        echo "</div></body></html>";
        exit();
    }
}

$currentGame = $_SESSION['current_game'];
$gameId = $currentGame['game_id'];
$cardPrice = $currentGame['stake_amount'];
$possibleWin = $currentGame['possible_win'];

// Get selected number from URL
$selectedNumber = isset($_GET['number']) ? (int)$_GET['number'] : null;

// Use timer data carried over from select-card.php to keep countdown in sync
$timerTarget = $currentGame['timer_target_time'] ?? null;
$confirmTarget = $currentGame['confirm_timer_target_time'] ?? null;

if ($confirmTarget) {
    $remainingSeconds = max(0, $confirmTarget - time());
} elseif ($timerTarget) {
    $remainingSeconds = max(0, $timerTarget - time());
} else {
    $remainingSeconds = isset($_GET['time']) ? (int)$_GET['time'] : 45;
}

// Fall back to live timer data to avoid drifting out of sync
$timer = getSynchronizedTimer($gameId);
if (isset($timer['time_remaining'])) {
    $remainingSeconds = min($remainingSeconds, max(0, (int)$timer['time_remaining']));
}

// Persist confirmation timer target so reloads keep same countdown
if (!isset($_SESSION['current_game']['confirm_timer_target_time'])) {
    $_SESSION['current_game']['confirm_timer_target_time'] = time() + $remainingSeconds;
}

// Check if time has expired with enhanced messaging
if ($remainingSeconds <= 0) {
    $redirectUrl = "game.php?selected=$selectedNumber";
    echo "<!DOCTYPE html><html><head><title>Time Expired</title>";
    echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;}.btn:hover{background:#16a34a;}</style></head><body>";
    echo "<div class='container'><h1 class='title'>⏰ Time Expired</h1><p class='message'>The confirmation time has expired. Your selected number will be used for the game.</p>";
    echo "<a href='$redirectUrl' class='btn'>🎮 Go to Game</a></div></body></html>";
    exit();
}

// Enhanced card validation with detailed error info
if (!$selectedNumber) {
    echo "<!DOCTYPE html><html><head><title>Missing Number</title>";
    echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.details{font-size:14px;color:#94a3b8;margin-bottom:20px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin:5px;}.btn:hover{background:#16a34a;}</style></head><body>";
    echo "<div class='container'>";
    echo "<h1 class='title'>❌ Missing Number</h1>";
    echo "<p class='message'>No number was selected for confirmation.</p>";
    echo "<p class='details'>URL: " . $_SERVER['REQUEST_URI'] . "</p>";
    echo "<p class='details'>Expected: ?number=34 (where 34 is your selected number)</p>";
    echo "<a href='select-card.php' class='btn'>🎯 Select a Number</a>";
    echo "</div></body></html>";
    exit();
}

if ($selectedNumber < 1 || $selectedNumber > 75) {
    echo "<!DOCTYPE html><html><head><title>Invalid Number</title>";
    echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.details{font-size:14px;color:#94a3b8;margin-bottom:20px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin:5px;}.btn:hover{background:#16a34a;}</style></head><body>";
    echo "<div class='container'>";
    echo "<h1 class='title'>❌ Invalid Number</h1>";
    echo "<p class='message'>Number $selectedNumber is not valid.</p>";
    echo "<p class='details'>Please select a number between 1 and 75.</p>";
    echo "<p class='details'>Current selection: $selectedNumber</p>";
    echo "<a href='select-card.php' class='btn'>🎯 Select Valid Number</a>";
    echo "</div></body></html>";
    exit();
}

// All validation completed above

// Get game details
$game = getGameByIdWithTimer($gameId);
if (!$game) {
    echo "<h1>Error</h1><p>Game not found.</p>";
    exit();
}

// Allow users to confirm different cards even if they have a confirmed card
// The existing confirmed card will be replaced with the new selection

// Fetch pre-generated card data from database
$cardData = getPregeneratedCardData($selectedNumber);
if (!$cardData) {
    echo "<!DOCTYPE html><html><head><title>Card Not Found</title>";
    echo "<style>body{font-family:Arial,sans-serif;background:#0a192f;color:white;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}.container{text-align:center;padding:40px;background:rgba(23,42,69,0.8);border-radius:16px;border:1px solid rgba(255,255,255,0.1);}.title{color:#ef4444;font-size:32px;margin-bottom:20px;}.message{font-size:18px;margin-bottom:30px;}.btn{background:#22c55e;color:white;padding:12px 24px;border:none;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin:5px;}.btn:hover{background:#16a34a;}</style></head><body>";
    echo "<div class='container'>";
    echo "<h1 class='title'>❌ Card Not Found</h1>";
    echo "<p class='message'>Card #$selectedNumber could not be found in the database.</p>";
    echo "<p style='font-size:14px;color:#94a3b8;margin-bottom:20px;'>Please contact support or select a different card.</p>";
    echo "<a href='select-card.php' class='btn'>🎯 Select Different Card</a>";
    echo "</div></body></html>";
    exit();
}

// Get all confirmed cards for this user in this game
$userConfirmedCards = getUserConfirmedCardsForGame($gameId, $currentUser['id']);

// Handle confirmation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_card'])) {
    try {
        // Confirm the card
        $confirmResult = confirmUserCard($gameId, $currentUser['id'], $selectedNumber, $cardData, $cardPrice, $possibleWin);
        
        if ($confirmResult['success']) {
            // Also save to cards table for future retrieval
            $gridJson = json_encode($cardData);
            $cardId = saveCardToDatabase($gameId, $currentUser['id'], $selectedNumber, $gridJson);
            
            if ($cardId > 0) {
                error_log("Card saved to cards table with ID: $cardId for number $selectedNumber");
            } else {
                error_log("Failed to save card to cards table for number $selectedNumber");
            }
            
            // Check if time is still remaining
            $currentTimer = getSynchronizedTimer($gameId);
            $currentTimeRemaining = $currentTimer['time_remaining'];
            
            if ($currentTimeRemaining > 0) {
                // Time still remains - redirect back to select-card page to allow more selections
                unset($_SESSION['current_game']['confirm_timer_target_time'], $_SESSION['current_game']['last_confirm_time_left']);
                header("Location: select-card.php?confirmed=$selectedNumber");
                exit();
            } else {
                // Time expired - redirect to game page
                $_SESSION['current_game']['selected_number'] = $selectedNumber;
                unset($_SESSION['current_game']['confirm_timer_target_time'], $_SESSION['current_game']['last_confirm_time_left']);
                header("Location: game.php?selected=$selectedNumber");
                exit();
            }
        } else {
            $error = $confirmResult['message'];
        }
    } catch (Exception $e) {
        $error = "Failed to confirm card: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Confirm Your Card</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-card: #e7edf4;
            --bg-cell: #ffffff;
            --bg-free: #1e3a5f;
            --bg-button: #22c55e;
            --bg-button-hover: #16a34a;
            --bg-cancel: #ef4444;
            --bg-cancel-hover: #dc2626;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-cell: #1a202c;
            --accent-green: #22c55e;
            --accent-orange: #f3c300;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-card: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-button: 0 4px 16px rgba(0, 0, 0, 0.2);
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
            min-height: 100vh;
        }

        /* Header */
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

        /* Main Content */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            padding: 40px 20px;
        }

        /* Confirmation Container - Desktop */
        .confirmation-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
            align-items: start;
        }

        @media (max-width: 768px) {
            .confirmation-container {
                display: flex;
                flex-direction: column;
                gap: 20px;
            }
        }

        /* Enhanced Timer Section */
        .timer-container {
            background: linear-gradient(135deg, #1e3a5f, #172a45);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            text-align: center;
            border: 2px solid rgba(34, 197, 94, 0.3);
            position: relative;
            overflow: hidden;
        }

        .timer-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(34, 197, 94, 0.1), transparent);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .timer-title {
            font-size: 20px;
            color: var(--text-secondary);
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-weight: 600;
        }

        .digital-timer {
            font-family: 'Courier New', monospace;
            font-size: 56px;
            font-weight: 800;
            color: var(--accent-green);
            text-shadow: 0 0 30px rgba(34, 197, 94, 0.6);
            margin-bottom: 15px;
            letter-spacing: 10px;
            position: relative;
            z-index: 1;
        }

        .timer-seconds {
            font-size: 22px;
            color: var(--text-secondary);
            font-weight: 500;
            position: relative;
            z-index: 1;
        }

        .timer-warning {
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { 
                color: var(--accent-green);
                text-shadow: 0 0 30px rgba(34, 197, 94, 0.6);
            }
            50% { 
                color: var(--accent-orange);
                text-shadow: 0 0 30px rgba(243, 195, 0, 0.6);
            }
        }

        .timer-danger {
            color: var(--accent-red) !important;
            animation: pulse-danger 0.5s infinite;
        }

        @keyframes pulse-danger {
            0%, 100% { 
                color: var(--accent-red);
                text-shadow: 0 0 30px rgba(239, 68, 68, 0.8);
            }
            50% { 
                color: var(--accent-orange);
                text-shadow: 0 0 30px rgba(243, 195, 0, 0.8);
            }
        }

        /* Enhanced Card Preview Section */
        .card-preview-section {
            background: var(--bg-secondary);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
        }

        .card-preview-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-green), var(--accent-blue), var(--accent-orange));
            border-radius: 20px 20px 0 0;
        }

        .section-title {
            font-size: 32px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 25px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--accent-green);
            border-radius: 2px;
        }

        .card-info {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 18px;
            align-items: center;
        }

        .info-label {
            color: var(--text-secondary);
            font-weight: 500;
        }

        .info-value {
            color: var(--text-primary);
            font-weight: 700;
            font-size: 20px;
        }

        .info-value.highlight {
            color: var(--accent-green);
            text-shadow: 0 0 10px rgba(34, 197, 94, 0.5);
        }

        /* Enhanced Confirmation Section */
        .confirmation-section {
            background: var(--bg-secondary);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
        }

        .confirmation-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-red), var(--accent-orange));
            border-radius: 20px 20px 0 0;
        }

        .warning-box {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border: 2px solid var(--accent-red);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            position: relative;
        }

        .warning-box::before {
            content: '⚠️';
            position: absolute;
            top: -15px;
            left: 20px;
            font-size: 30px;
            background: var(--bg-secondary);
            padding: 0 10px;
        }

        .warning-title {
            color: var(--accent-red);
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .warning-text {
            color: var(--text-secondary);
            font-size: 16px;
            line-height: 1.6;
        }

        .terms-list {
            list-style: none;
            margin-top: 20px;
        }

        .terms-list li {
            color: var(--text-secondary);
            font-size: 15px;
            margin-bottom: 12px;
            padding-left: 25px;
            position: relative;
            line-height: 1.5;
        }

        .terms-list li:before {
            content: "🔸";
            position: absolute;
            left: 0;
            color: var(--accent-red);
        }

        /* Enhanced Form Elements */
        .confirmation-form {
            margin-top: 40px;
        }

        .checkbox-group {
            margin-bottom: 30px;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .checkbox-wrapper:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .checkbox-wrapper input[type="checkbox"] {
            margin-top: 3px;
            width: 20px;
            height: 20px;
            accent-color: var(--accent-green);
            cursor: pointer;
        }

        .checkbox-label {
            color: var(--text-secondary);
            font-size: 15px;
            line-height: 1.6;
            cursor: pointer;
            font-weight: 500;
        }

        .error-message {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border: 2px solid var(--accent-red);
            color: var(--accent-red);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 15px;
            font-weight: 500;
            position: relative;
        }

        .error-message::before {
            content: '❌';
            position: absolute;
            top: -10px;
            left: 15px;
            font-size: 20px;
            background: var(--bg-secondary);
            padding: 0 5px;
        }

        .button-group {
            display: flex;
            gap: 20px;
            margin-top: 40px;
        }

        .btn {
            padding: 20px 40px;
            border: none;
            border-radius: 16px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-confirm {
            background: linear-gradient(135deg, var(--bg-button), #16a34a);
            color: white;
            box-shadow: 0 8px 24px rgba(34, 197, 94, 0.4);
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        .btn-confirm:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(34, 197, 94, 0.6);
        }

        .btn-confirm:active {
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: linear-gradient(135deg, var(--bg-cancel), #dc2626);
            color: white;
            box-shadow: 0 8px 24px rgba(239, 68, 68, 0.4);
            border: 2px solid rgba(239, 68, 68, 0.3);
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(239, 68, 68, 0.6);
        }

        .btn-cancel:active {
            transform: translateY(-1px);
        }

        /* Success State */
        .success-message {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(22, 163, 74, 0.1));
            border: 2px solid var(--accent-green);
            color: var(--accent-green);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 15px;
            font-weight: 600;
            text-align: center;
            position: relative;
        }

        .success-message::before {
            content: '✅';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 20px;
            background: var(--bg-secondary);
            padding: 0 5px;
        }

        /* Card preview & bingo grid - Desktop */
        .confirm-container {
            position: relative;
            margin: 0 auto;
            width: 400px;
            padding: 30px;
            background: linear-gradient(135deg, #7b8a9e, #8b9aae);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        @media (max-width: 768px) {
            .confirm-container {
                width: 314px;
                padding: 24px;
            }
        }

        .card-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .card-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin: 0;
        }

        .bingo-letters {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 16px;
        }

        .bingo-letter {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            color: white;
        }

        .bingo-letter.b { background: #22c55e; }
        .bingo-letter.i { background: #fbbf24; color: #000; }
        .bingo-letter.n { background: #ef4444; }
        .bingo-letter.g { background: #22c55e; }
        .bingo-letter.o { background: #3b82f6; }

        @media (max-width: 768px) {
            .bingo-letter.b { background: #2d5f7e; }
            .bingo-letter.i { background: #f59e0b; }
            .bingo-letter.n { background: #ef4444; }
            .bingo-letter.g { background: #22c55e; }
            .bingo-letter.o { background: #ef4444; }
        }

        .bingo-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }

        .bingo-cell {
            aspect-ratio: 1;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
        }

        .bingo-cell.free {
            background: #3b82f6;
            color: white;
            font-size: 14px;
            border-color: #3b82f6;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .confirmation-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            main {
                padding: 20px;
            }

            .bingo-letter {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .bingo-cell {
                height: 40px;
                font-size: 14px;
            }

            .button-group {
                flex-direction: column;
            }
        }

        /* Hide mobile elements on desktop by default */
        @media (min-width: 769px) {
            .mobile-header,
            .mobile-bottom-nav,
            .side-drawer,
            .drawer-overlay {
                display: none !important;
            }
        }

        /* Mobile Responsive */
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
                display: none !important;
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

            /* Page Title - Mobile only */
            .page-title {
                font-size: 18px;
                font-weight: 400;
                color: rgba(255, 255, 255, 0.7);
                text-align: center;
                padding: 24px 20px;
                margin: 0;
            }
        }

        /* Desktop: Hide page title and show timer */
        @media (min-width: 769px) {
            .page-title {
                display: none;
            }
            
            .timer-container {
                display: block;
            }
            
            .confirmation-container {
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: 30px;
                align-items: start;
            }
        }

            /* Confirm Container */
            .confirm-container {
                position: relative;
                margin: 0 auto;
                width: 314px;
                padding: 24px;
                background: linear-gradient(135deg, #7b8a9e, #8b9aae);
                border-radius: 16px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            }

            /* Card Header */
            .card-header {
                text-align: center;
                margin-bottom: 20px;
            }

            .card-header h2 {
                font-size: 24px;
                font-weight: 700;
                color: white;
                margin: 0;
            }

            /* Bingo Letters */
            .bingo-letters {
                display: flex;
                justify-content: center;
                gap: 8px;
                margin-bottom: 16px;
            }

            .bingo-letter {
                width: 44px;
                height: 44px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                font-weight: 700;
                color: white;
            }

            .bingo-letter.b { background: #2d5f7e; }
            .bingo-letter.i { background: #f59e0b; }
            .bingo-letter.n { background: #ef4444; }
            .bingo-letter.g { background: #22c55e; }
            .bingo-letter.o { background: #ef4444; }

            /* Bingo Card Grid */
            .bingo-card {
                background: white;
                border-radius: 12px;
                padding: 12px;
                margin-bottom: 20px;
            }

            .bingo-grid {
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                gap: 8px;
            }

            .bingo-cell {
                aspect-ratio: 1;
                background: white;
                border: 2px solid #e5e7eb;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                font-weight: 600;
                color: #1f2937;
            }

            .bingo-cell.free {
                background: #3b82f6;
                color: white;
                font-size: 14px;
                border-color: #3b82f6;
            }

            /* Action Buttons - Mobile */
            .button-group {
                display: flex;
                gap: 12px;
                margin-top: 20px;
            }

            .btn {
                flex: 1;
                padding: 14px 20px;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 600;
                border: none;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                transition: all 0.2s ease;
            }

            .btn-cancel {
                background: #1e3a5f;
                color: white;
            }

            .btn-cancel:hover {
                background: #2d4a6f;
            }

            .btn-confirm {
                background: #3b82f6;
                color: white;
            }

            .btn-confirm:hover {
                background: #2563eb;
            }
        }

        /* Desktop Button Styles */
        @media (min-width: 769px) {
            .button-group {
                display: flex;
                gap: 16px;
                margin-top: 30px;
            }

            .btn {
                flex: 1;
                padding: 16px 24px;
                border-radius: 10px;
                font-size: 16px;
                font-weight: 600;
                border: none;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                transition: all 0.3s ease;
            }

            .btn-cancel {
                background: white;
                color: #1a202c;
                border: 2px solid #e2e8f0;
            }

            .btn-cancel:hover {
                background: #f1f5f9;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }

            .btn-confirm {
                background: white;
                color: #1a202c;
                border: 2px solid #e2e8f0;
            }

            .btn-confirm:hover {
                background: #f1f5f9;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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

        /* --- Modern confirm layout --- */
        .confirm-wrapper {
            max-width: 420px;
            margin: 0 auto;
            padding: 32px 24px 36px;
            background: linear-gradient(180deg, #1b2c46, #0d1830);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.45);
            border: 1px solid rgba(255,255,255,0.06);
        }

        .confirm-top-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .balance-pill {
            background: rgba(255,255,255,0.08);
            padding: 10px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            color: rgba(255,255,255,0.85);
        }

        .timer-box {
            text-align: right;
        }

        .timer-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .digital-timer {
            font-family: 'Courier New', monospace;
            font-size: 34px;
            font-weight: 700;
            color: #22c55e;
            letter-spacing: 4px;
            margin: 4px 0 0;
        }

        .timer-seconds {
            font-size: 13px;
            color: rgba(255,255,255,0.6);
        }

        .confirm-title {
            text-align: center;
            font-size: 18px;
            font-weight: 600;
            color: rgba(255,255,255,0.9);
            margin-bottom: 18px;
        }

        .stake-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .stake-chip,
        .win-chip,
        .fee-chip {
            background: rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255,255,255,0.85);
        }

        .win-chip {
            color: #16c784;
        }

        .fee-chip {
            color: #ef4444;
        }

        .card-number-pill {
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin-bottom: 16px;
        }

        .card-shell {
            background: linear-gradient(180deg, #5d6e8d, #7c8dab);
            border-radius: 22px;
            padding: 26px 22px 30px;
            text-align: center;
        }

        .bingo-letters {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 16px;
        }

        .bingo-letter {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }

        .bingo-letter.b { background: #22c55e; }
        .bingo-letter.i { background: #f4b400; color: #0f172a; }
        .bingo-letter.n { background: #ef4444; }
        .bingo-letter.g { background: #10b981; }
        .bingo-letter.o { background: #3b82f6; }

        .bingo-card {
            background: white;
            border-radius: 14px;
            padding: 14px;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,0.06);
        }

        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }

        .bingo-cell {
            aspect-ratio: 1;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            font-weight: 600;
            color: #1e293b;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bingo-cell.free {
            background: #1e3a8a;
            color: white;
            border-color: #1e3a8a;
            font-size: 13px;
        }

        .confirm-actions {
            display: flex;
            gap: 14px;
            margin-top: 26px;
        }

        .confirm-btn {
            flex: 1;
            padding: 14px 16px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .confirm-btn:focus-visible {
            outline: 3px solid rgba(34,197,94,0.5);
            outline-offset: 2px;
        }

        .btn-cancel {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .btn-confirm {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            box-shadow: 0 12px 24px rgba(22,163,74,0.35);
        }

        .confirm-btn:hover {
            transform: translateY(-2px);
        }

        .confirmed-cards-section {
            margin-top: 30px;
        }

        .confirmed-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 12px;
        }

        .mini-card {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 12px;
            border: 1px solid rgba(255,255,255,0.08);
        }

        @media (max-width: 600px) {
            .confirm-wrapper {
                padding: 28px 18px 34px;
                border-radius: 20px;
            }

            .digital-timer {
                font-size: 28px;
            }

            .confirm-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <nav>
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>
               <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="leaderboard.php" class="nav-link active">Leaderboards</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="referrals.php" class="nav-link">Referrals</a></li>
                <li><a href="#" class="nav-link">How To Play</a></li>
            </ul>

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
        <div class="confirm-wrapper">
            <div class="confirm-top-row">
                <div class="balance-pill">
                    Balance: ETB <?php echo number_format($balance, 2); ?>
                </div>
                <div class="timer-box">
                    <div class="timer-label">Time left</div>
                    <div class="digital-timer" id="digitalTimer">00:00</div>
                    <div class="timer-seconds" id="timerSeconds">0 seconds</div>
                </div>
            </div>

            <p class="confirm-title">Please Confirm Your Card No.</p>

            <div class="stake-row">
                <span class="stake-chip">Stake: <?php echo number_format($cardPrice, 2); ?> birr</span>
                <span class="win-chip">Possible win: <?php echo number_format($possibleWin, 2); ?> birr</span>
                <span class="fee-chip">- <?php echo number_format($cardPrice, 2); ?> birr confirm</span>
            </div>

            <div class="card-number-pill">Card No. <?php echo $selectedNumber; ?></div>

            <div class="card-shell">
                <div class="bingo-letters">
                    <div class="bingo-letter b">B</div>
                    <div class="bingo-letter i">I</div>
                    <div class="bingo-letter n">N</div>
                    <div class="bingo-letter g">G</div>
                    <div class="bingo-letter o">O</div>
                </div>

                <div class="bingo-card">
                    <div class="bingo-grid">
                        <?php foreach (['B', 'I', 'N', 'G', 'O'] as $letter): ?>
                            <?php for ($row = 0; $row < 5; $row++): ?>
                                <div class="bingo-cell <?php echo $cardData[$letter][$row] === 'FREE' ? 'free' : ''; ?>">
                                    <?php echo $cardData[$letter][$row] === 'FREE' ? 'F' : $cardData[$letter][$row]; ?>
                                </div>
                            <?php endfor; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="confirmation-form">
                <div class="confirm-actions">
                    <button type="button" class="confirm-btn btn-cancel" onclick="goBack()">
                        <i class="fas fa-arrow-left"></i>
                        Go back
                    </button>
                    <button type="submit" name="confirm_card" class="confirm-btn btn-confirm">
                        <i class="fas fa-check"></i>
                        Confirm
                    </button>
                </div>
            </form>

            <?php if (count($userConfirmedCards) > 0): ?>
                <div class="confirmed-cards-section">
                    <h2 class="section-subtitle">Your Confirmed Cards (<?php echo count($userConfirmedCards); ?>)</h2>
                    <div class="confirmed-cards-grid">
                        <?php foreach ($userConfirmedCards as $confirmedCard): ?>
                            <div class="mini-card">
                                <div class="mini-card-number">Card #<?php echo $confirmedCard['selected_number']; ?></div>
                                <div class="mini-card-price">ETB <?php echo number_format($confirmedCard['card_price'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    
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

        // Digital Countdown Timer - using time from select-card page
        let timeLeft = Math.max(0, <?php echo $remainingSeconds; ?>);
        const timerElement = document.getElementById('digitalTimer');
        const secondsElement = document.getElementById('timerSeconds');
        let timerInterval = null;
        
        function updateTimer() {
            if (!timerElement || !secondsElement) {
                clearInterval(timerInterval);
                return;
            }
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                autoRedirectToGame();
                return;
            }
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            secondsElement.textContent = `${timeLeft} seconds`;
            
            if (timeLeft <= 10) {
                timerElement.classList.add('timer-danger');
                timerElement.classList.remove('timer-warning');
            } else if (timeLeft <= 30) {
                timerElement.classList.add('timer-warning');
                timerElement.classList.remove('timer-danger');
            } else {
                timerElement.classList.remove('timer-warning', 'timer-danger');
            }
            
            timeLeft--;
        }
        
        function autoRedirectToGame() {
            if (timerElement && secondsElement) {
                timerElement.textContent = '00:00';
                secondsElement.textContent = 'Time expired! Redirecting...';
                timerElement.classList.add('timer-danger');
            }
            
            setTimeout(() => {
                window.location.href = 'select-card.php';
            }, 1200);
        }
        
        if (timerElement && secondsElement) {
            updateTimer();
            timerInterval = setInterval(updateTimer, 1000);
        }
        
        function goBack() {
            clearInterval(timerInterval); // Stop timer when leaving
            window.location.href = 'select-card.php';
        }

        // Form validation - confirm card and redirect back to select-card if time remains
        const confirmationForm = document.querySelector('.confirmation-form');
        if (confirmationForm) {
            confirmationForm.addEventListener('submit', function(e) {
                clearInterval(timerInterval);
                if (!e.submitter || e.submitter.name !== 'confirm_card') {
                    e.preventDefault();
                }
            });
        }
    </script>

    
    <script>
    // Profile Dropdown Toggle
    function toggleProfile() {
        const menu = document.getElementById('profileMenu');
        if (!menu) return;
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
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
                    <a href="referrals.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Referrals</a>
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
        window.location.href = 'referrals.php';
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
