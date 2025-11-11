<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Enhanced session and security
session_start();
require_once 'config/database.php';
require_once 'config/game_functions.php';
require_once 'config/game_manager.php';
require_once 'config/confirm_card_functions.php';
require_once 'config/game_logic.php';

// Performance optimization
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');


// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}


try {
    // Performance: Get current user data with caching
    $cacheKey = "user_data_" . ($_SESSION['user_id'] ?? 0);
    $currentUser = getCachedGameData($cacheKey);
    
    if (!$currentUser) {
        $currentUser = getCurrentUser();
        if (!$currentUser) {
            throw new Exception("Unable to get current user data");
        }
        cacheGameData($cacheKey, $currentUser);
    }
    
    // Enhanced wallet data with bonus balance tracking
    $userWallet = getUserWallet($currentUser['id']);
    if (!$userWallet) {
        throw new Exception("Unable to get user wallet data");
    }
    $balance = $userWallet['balance'] ?? 0.00;
    $bonusBalance = $userWallet['bonus_balance'] ?? 0.00;
    $totalBalance = $balance + $bonusBalance;


    // Get game data from session (POST method)
    if (!isset($_SESSION['current_game'])) {
        header("Location: betamount.php");
        exit();
    }

    $currentGame = $_SESSION['current_game'];
    $gameId = $currentGame['game_id'];
    $cardPrice = $currentGame['stake_amount'];
    $possibleWin = $currentGame['possible_win'];
    $selectedNumber = isset($_GET['selected']) ? (int)$_GET['selected'] : null;

    // Get timer data from session (continue from previous pages)
    $remainingSeconds = isset($currentGame['timer_target_time']) ? 
        max(0, $currentGame['timer_target_time'] - time()) : 0;
    $gameTimerStatus = $remainingSeconds > 0 ? 'waiting' : 'playing';


    // Get game details
    $game = getGameByIdWithTimer($gameId);
    if (!$game) {
        throw new Exception("Game not found with ID: $gameId");
    }


    // Initialize game state with new logic system
    $gameState = initializeGameState($gameId, $currentUser['id']);
    
    if (!$gameState['success']) {
        // Enhanced error display
        $errorMessage = $gameState['message'];
        $debugInfo = [
            'Game ID' => $gameId,
            'User ID' => $currentUser['id'],
            'Selected Number' => $selectedNumber,
            'Error' => $errorMessage
        ];
        
        // Check if user has a confirmed card
        $pdo = getPDOConnection();
        $checkCard = $pdo->prepare("SELECT * FROM confirmed_cards WHERE game_id = ? AND user_id = ?");
        $checkCard->execute([$gameId, $currentUser['id']]);
        $cardExists = $checkCard->fetch();
        
        if (!$cardExists) {
            $debugInfo['Issue'] = 'No confirmed card found - user needs to complete card selection and confirmation';
            $debugInfo['Solution'] = 'Redirect to select-card.php';
            
            // Redirect back to select-card.php
            header("Location: select-card.php?game=$gameId");
            exit();
        }
        
        throw new Exception($errorMessage);
    }
    
    // Use game state data
    $cardData = $gameState['card_data'];
    $selectedNumber = $gameState['selected_number'];
    $calledNumbers = $gameState['called_numbers']; // Should be empty initially
    $markedNumbers = $gameState['marked_numbers']; // Should be empty initially
    $gameStatus = $gameState['status'];
    $cardSource = "game_logic_system";
    echo "<!-- Using new game logic system with no pre-called numbers -->";

    // Insert game history record when game starts
    if ($selectedNumber && $cardData) {
        $gameHistoryData = [
            'card_number' => $selectedNumber,
            'card_data' => $cardData,
            'selected_number' => $selectedNumber,
            'is_selected' => 1,
            'status' => 'confirmed',
            'stake_amount' => $cardPrice,
            'prize_amount' => $possibleWin,
            'game_status' => 'playing',
            'started_at' => date('Y-m-d H:i:s'),
            'numbers_called' => $calledNumbers
        ];
        
        // Insert card history
        insertCardHistory($gameId, $currentUser['id'], $gameHistoryData);
        
        // Insert game history
        insertGameHistory($gameId, $currentUser['id'], $gameHistoryData);
        
        // Create stake transaction
        createTransaction($currentUser['id'], [
            'game_id' => $gameId,
            'amount' => -$cardPrice,
            'transaction_type' => 'stake',
            'description' => "Game stake for game ID $gameId",
            'reference_id' => "GAME-$gameId-" . time()
        ]);
    }


} catch (Exception $e) {
    // Log the error
    error_log("Game page error: " . $e->getMessage());
    
    // Show user-friendly error message
    $errorMessage = "An error occurred while loading the game: " . $e->getMessage();
    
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
            max-width: 500px;
        }
        .error-title {
            font-size: 32px;
            color: #ef4444;
            margin-bottom: 20px;
        }
        .error-message {
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.5;
        }
        .error-details {
            font-size: 14px;
            color: #8892b0;
            margin-bottom: 30px;
            background: rgba(0, 0, 0, 0.3);
            padding: 15px;
            border-radius: 8px;
            text-align: left;
        }
        .back-btn {
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
            display: inline-block;
        }
        .back-btn:hover {
            background: #16a34a;
        }
        .debug-btn {
            background: #3b82f6;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
            display: inline-block;
        }
        .debug-btn:hover {
            background: #2563eb;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-title">⚠️ Game Error</h1>
        <p class="error-message">' . htmlspecialchars($errorMessage) . '</p>
        <div class="error-details">
            <strong>Debug Info:</strong><br>
            Game ID: ' . ($gameId ?? 'N/A') . '<br>
            User ID: ' . ($currentUser['id'] ?? 'N/A') . '<br>
            Selected Number: ' . ($selectedNumber ?? 'N/A') . '<br>
            Error: ' . $e->getMessage() . '
        </div>
        <div>
            <a href="home.php" class="back-btn">← Back to Home</a>
            <a href="test_history.php" class="debug-btn">🔧 Debug Test</a>
        </div>
    </div>
</body>
</html>';
    exit();
}


// Card number for display
$cardNumber = $confirmedCard['id'] ?? $userCard['id'] ?? $selectedNumber ?? 34;
$prizeAmount = $possibleWin;


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Game in Progress</title>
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
            --bg-called: #16a34a;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --text-cell: #1a202c;
            --text-called: #ffffff;
            --accent-green: #22c55e;
            --accent-orange: #f3c300;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --bingo-b: #22c55e;
            --bingo-i: #f3c300;
            --bingo-n: #ef4444;
            --bingo-g: #22c55e;
            --bingo-o: #ef4444;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-card: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-button: 0 4px 16px rgba(0, 0, 0, 0.2);
            --shadow-glow: 0 0 30px rgba(34, 197, 94, 0.3);
            --glow-white: 0 0 40px rgba(255, 255, 255, 0.3);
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
            display: flex;
            padding: 40px;
            gap: 40px;
        }


        /* Left Side Panel */
        .left-panel {
            flex: 0 0 300px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }


        .ball-holder-panel {
            background: rgba(23, 42, 69, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }


        .ball-circle {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #ffffff, #e2e8f0);
            box-shadow: var(--glow-white), inset 0 0 20px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: pulse-glow 3s infinite;
        }


        @keyframes pulse-glow {
            0%, 100% { box-shadow: var(--glow-white), inset 0 0 20px rgba(0, 0, 0, 0.1); }
            50% { box-shadow: 0 0 60px rgba(255, 255, 255, 0.5), inset 0 0 20px rgba(0, 0, 0, 0.1); }
        }


        .ball-number {
            font-size: 72px;
            font-weight: 700;
            color: var(--bg-primary);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }


        .game-info {
            text-align: center;
            width: 100%;
        }


        .balls-called {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }


        .win-amount {
            font-size: 20px;
            font-weight: 700;
            color: var(--accent-green);
            margin-bottom: 16px;
        }


        .speaker-icon {
            font-size: 24px;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.3s ease;
        }


        .speaker-icon:hover {
            color: var(--text-primary);
        }


        /* Right Side Content */
        .right-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }


        /* Called Numbers Grid */
        .called-numbers-section {
            background: var(--bg-secondary);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-card);
        }


        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 20px;
            letter-spacing: 2px;
        }


        .called-numbers-rows {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-width: 900px;
            margin: 0 auto;
        }

        .number-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .row-label {
            width: 30px;
            height: 40px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            font-weight: 700;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            flex-shrink: 0;
        }

        .column-header {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 10px;
        }


        .column-labels {
            display: grid;
            grid-template-columns: repeat(15, 1fr);
            gap: 6px;
            max-width: 900px;
            margin: 0 auto 20px auto;
        }


        .column-label {
            text-align: center;
            font-weight: 700;
            color: var(--text-primary);
        }


        .label-b { color: var(--bingo-b); }
        .label-i { color: var(--bingo-i); }
        .label-n { color: var(--bingo-n); }
        .label-g { color: var(--bingo-g); }
        .label-o { color: var(--bingo-o); }


        .called-number-btn {
            aspect-ratio: 1;
            background: var(--bg-called);
            border: none;
            border-radius: 6px;
            color: var(--text-called);
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
        }


        .called-number-btn:hover {
            background: #15803d;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }


        /* Player's Bingo Card */
        .player-card-section {
            background: var(--bg-secondary);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            align-items: center;
        }


        .bingo-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-card);
            width: 100%;
            max-width: 400px;
        }


        .card-header {
            text-align: center;
            margin-bottom: 20px;
        }


        .card-number {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 16px;
        }


        /* BINGO Letters */
        .bingo-letters {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }


        .bingo-letter {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin: 0 auto;
        }


        .letter-b { background: var(--bingo-b); }
        .letter-i { background: var(--bingo-i); }
        .letter-n { background: var(--bingo-n); }
        .letter-g { background: var(--bingo-g); }
        .letter-o { background: var(--bingo-o); }


        /* Bingo Grid */
        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            background: var(--bg-secondary);
            padding: 16px;
            border-radius: 12px;
        }


        .bingo-cell {
            background: var(--bg-cell);
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-cell);
            transition: all 0.2s ease;
        }


        .bingo-cell:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }


        .bingo-cell.free {
            background: var(--bg-free);
            color: white;
            font-size: 20px;
            font-weight: 700;
        }


        .bingo-cell.called {
            background: var(--bg-called);
            color: white;
            font-weight: 700;
        }


        /* Bingo Button */
        .bingo-button-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }


        .bingo-btn {
            background: var(--accent-blue);
            color: white;
            border: none;
            padding: 18px 48px;
            border-radius: 12px;
            font-size: 20px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
            text-transform: uppercase;
            letter-spacing: 2px;
        }


        .bingo-btn:hover {
            background: #2563eb;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.5);
        }


        .bingo-btn:active {
            transform: translateY(-1px);
        }


        /* Responsive Design */
        @media (max-width: 1024px) {
            main {
                flex-direction: column;
                align-items: center;
                padding: 20px;
                gap: 20px;
            }

            .left-panel {
                flex: none;
                width: 100%;
                max-width: 500px;
                order: 2;
            }

            .right-content {
                order: 1;
                width: 100%;
            }

            .called-numbers-section {
                margin-bottom: 20px;
            }

            .player-card-section {
                margin-bottom: 20px;
            }

            .called-numbers-grid {
                grid-template-columns: repeat(10, 1fr);
                gap: 4px;
            }

            .called-number-btn {
                min-height: 32px;
                font-size: 11px;
                padding: 4px;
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
                padding: 16px;
                gap: 16px;
                margin-top: 60px;
                margin-bottom: 80px;
            }

            .left-panel {
                max-width: 100%;
                padding: 20px;
            }

            .ball-holder-panel {
                padding: 20px;
            }

            .ball-circle {
                width: 160px;
                height: 160px;
            }

            .ball-number {
                font-size: 64px;
            }

            .game-info {
                padding: 16px;
            }

            .balls-called {
                font-size: 1.2rem;
            }

            .win-amount {
                font-size: 1.4rem;
            }

            .right-content {
                gap: 16px;
            }

            .called-numbers-section {
                padding: 20px;
            }

            .section-title {
                font-size: 2rem;
                margin-bottom: 20px;
            }

            .called-numbers-rows {
                padding: 16px;
            }

            .called-numbers-grid {
                grid-template-columns: repeat(8, 1fr);
                gap: 3px;
            }

            .called-number-btn {
                font-size: 10px;
                min-height: 28px;
                padding: 2px;
            }

            .row-label {
                width: 32px;
                height: 32px;
                font-size: 1rem;
            }

            .player-card-section {
                padding: 20px;
            }

            .bingo-card {
                max-width: 100%;
                padding: 20px;
            }

            .bingo-letters {
                margin-bottom: 12px;
            }

            .bingo-letter {
                width: 50px;
                height: 50px;
                font-size: 18px;
            }

            .bingo-grid {
                padding: 12px;
                gap: 6px;
            }

            .bingo-cell {
                height: 45px;
                font-size: 14px;
                min-width: 45px;
            }

            .bingo-button-container {
                margin-top: 20px;
            }

            .bingo-btn {
                padding: 16px 40px;
                font-size: 18px;
            }

            .game-timer-container {
                padding: 16px;
                margin: 16px 0;
            }

            .timer-header {
                margin-bottom: 12px;
            }

            .timer-header h3 {
                font-size: 1.3rem;
            }

            .timer-display {
                gap: 20px;
            }

            .timer-circle {
                width: 100px;
                height: 100px;
                font-size: 1.8rem;
            }

            .timer-info p {
                font-size: 0.9rem;
                max-width: 180px;
            }
        }


        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }

            main {
                padding: 12px;
                gap: 12px;
                margin-top: 60px;
                margin-bottom: 80px;
            }

            .left-panel {
                padding: 16px;
            }

            .ball-holder-panel {
                padding: 16px;
            }

            .ball-circle {
                width: 140px;
                height: 140px;
            }

            .ball-number {
                font-size: 56px;
            }

            .game-info {
                padding: 12px;
            }

            .balls-called {
                font-size: 1.1rem;
            }

            .win-amount {
                font-size: 1.3rem;
            }

            .speaker-icon {
                font-size: 1.2rem;
                padding: 8px;
            }

            .called-numbers-section {
                padding: 16px;
            }

            .section-title {
                font-size: 1.8rem;
                margin-bottom: 16px;
            }

            .called-numbers-rows {
                padding: 12px;
            }

            .called-numbers-grid {
                grid-template-columns: repeat(6, 1fr);
                gap: 2px;
            }

            .called-number-btn {
                font-size: 9px;
                min-height: 24px;
                padding: 1px;
            }

            .row-label {
                width: 28px;
                height: 28px;
                font-size: 0.9rem;
            }

            .player-card-section {
                padding: 16px;
            }

            .card-number {
                font-size: 16px;
                margin-bottom: 12px;
            }

            .bingo-letters {
                margin-bottom: 10px;
            }

            .bingo-letter {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .bingo-grid {
                padding: 10px;
                gap: 4px;
            }

            .bingo-cell {
                height: 38px;
                font-size: 12px;
                min-width: 38px;
            }

            .bingo-button-container {
                margin-top: 16px;
            }

            .bingo-btn {
                padding: 14px 32px;
                font-size: 16px;
            }

            .game-timer-container {
                padding: 12px;
                margin: 12px 0;
            }

            .timer-header {
                margin-bottom: 10px;
            }

            .timer-header h3 {
                font-size: 1.2rem;
            }

            .timer-display {
                flex-direction: column;
                gap: 16px;
                align-items: center;
            }

            .timer-circle {
                width: 80px;
                height: 80px;
                font-size: 1.5rem;
            }

            .timer-info {
                text-align: center;
            }

            .timer-info p {
                font-size: 0.85rem;
                max-width: none;
            }

            .choose-number-btn {
                margin: 8px auto 0;
                padding: 10px 16px;
                font-size: 0.9rem;
            }
        }

        /* Extra small screens */
        @media (max-width: 360px) {
            main {
                padding: 8px;
                gap: 8px;
            }

            .left-panel {
                padding: 12px;
            }

            .ball-circle {
                width: 120px;
                height: 120px;
            }

            .ball-number {
                font-size: 48px;
            }

            .called-numbers-grid {
                grid-template-columns: repeat(5, 1fr);
            }

            .bingo-cell {
                height: 32px;
                font-size: 11px;
                min-width: 32px;
            }

            .bingo-letter {
                width: 35px;
                height: 35px;
                font-size: 14px;
            }

            .timer-circle {
                width: 70px;
                height: 70px;
                font-size: 1.3rem;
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


        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
        }


        .modal-content {
            background: var(--bg-secondary);
            margin: 5% auto;
            padding: 40px;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            animation: slideDown 0.3s ease;
        }


        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }


        .modal-header {
            text-align: center;
            margin-bottom: 30px;
        }


        .modal-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
        }


        .modal-subtitle {
            font-size: 18px;
            color: var(--text-secondary);
        }


        .modal-body {
            margin-bottom: 30px;
        }


        .modal-card-preview {
            background: var(--bg-card);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }


        .modal-bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 6px;
            margin-top: 10px;
        }


        .modal-cell {
            background: var(--bg-cell);
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-cell);
        }


        .modal-cell.free {
            background: var(--bg-free);
            color: white;
        }


        .modal-cell.called {
            background: var(--bg-called);
            color: white;
        }


        .modal-cell.winning {
            background: #f59e0b;
            color: white;
            animation: pulse 0.5s infinite;
        }


        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }


        .modal-result {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }


        .modal-result.win {
            background: rgba(34, 197, 94, 0.2);
            border: 2px solid var(--accent-green);
        }


        .modal-result.lose {
            background: rgba(239, 68, 68, 0.2);
            border: 2px solid var(--accent-red);
        }


        .modal-result-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }


        .modal-result-text {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }


        .modal-result-desc {
            font-size: 16px;
            color: var(--text-secondary);
        }


        .modal-footer {
            display: flex;
            gap: 16px;
            justify-content: center;
        }


        .modal-btn {
            padding: 14px 32px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }


        .modal-btn-primary {
            background: var(--accent-green);
            color: white;
        }


        .modal-btn-primary:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }


        .modal-btn-secondary {
            background: var(--bg-tertiary);
            color: white;
        }


        .modal-btn-secondary:hover {
            background: #2d4a6f;
        }


        .close {
            color: var(--text-secondary);
            float: right;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }


        .close:hover {
            color: var(--text-primary);
        }

        /* Game Timer Styles */
        .game-timer-container {
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }

        .timer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .timer-header h3 {
            color: var(--text-primary);
            font-size: 1.5rem;
            margin: 0;
        }

        .timer-status {
            background: var(--accent-green);
            color: var(--text-primary);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .timer-status.waiting {
            background: var(--accent-orange);
        }

        .timer-status.playing {
            background: var(--accent-red);
        }

        .timer-display {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
        }

        .timer-circle {
            background: var(--bg-tertiary);
            border: 4px solid var(--accent-green);
            border-radius: 50%;
            width: 120px;
            height: 120px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-primary);
            box-shadow: 0 0 30px rgba(34, 197, 94, 0.3);
            transition: all 0.3s ease;
        }

        .timer-circle.danger {
            border-color: var(--accent-red);
            box-shadow: 0 0 30px rgba(239, 68, 68, 0.3);
            color: var(--accent-red);
        }

        .timer-info p {
            color: var(--text-secondary);
            font-size: 1rem;
            margin: 0;
            max-width: 200px;
        }

        .choose-number-btn {
            background: var(--accent-orange);
            color: var(--text-primary);
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 10px auto 0;
        }

        .choose-number-btn:hover {
            background: #e6a800;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(243, 195, 0, 0.3);
        }

        /* Manual card marking styles */
        .bingo-cell:not(.free) {
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        .bingo-cell:not(.free):hover {
            transform: scale(1.05);
            box-shadow: 0 0 15px rgba(34, 197, 94, 0.3);
        }

        .bingo-cell:not(.free):active {
            transform: scale(0.95);
        }

        .bingo-cell.manually-marked {
            background: #16a34a !important;
            color: white !important;
            border: 2px solid #22c55e;
            font-weight: bold;
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.2);
        }

        .bingo-cell.manually-marked::after {
            content: '✓';
            position: absolute;
            top: 2px;
            right: 2px;
            font-size: 12px;
            color: white;
            font-weight: bold;
            text-shadow: 0 0 3px rgba(0, 0, 0, 0.5);
        }

        /* Mobile-specific touch improvements */
        @media (max-width: 768px) {
            .bingo-cell:not(.free) {
                min-height: 44px;
                min-width: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .bingo-cell:not(.free):hover {
                transform: scale(1.02);
            }

            .bingo-cell:not(.free):active {
                transform: scale(0.98);
                transition: transform 0.1s ease;
            }

            .bingo-cell.manually-marked::after {
                font-size: 14px;
                top: 1px;
                right: 1px;
            }
        }

        @media (max-width: 480px) {
            .bingo-cell:not(.free) {
                min-height: 38px;
                min-width: 38px;
            }

            .bingo-cell.manually-marked::after {
                font-size: 12px;
            }
        }

        /* Amazing Eye-Catching Number Calling Section */
        .called-numbers-section {
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
        }

        .called-numbers-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg,
                transparent 30%,
                rgba(34, 197, 94, 0.1) 50%,
                transparent 70%);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: bold;
            text-align: center;
            margin-bottom: 30px;
            background: linear-gradient(45deg, var(--accent-green), var(--accent-orange), var(--accent-red));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 0 30px rgba(34, 197, 94, 0.5);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .called-numbers-rows {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
            padding: 20px;
            backdrop-filter: blur(10px);
        }

        .number-row {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
            align-items: center;
        }

        .row-label {
            background: linear-gradient(135deg, var(--bingo-b), var(--bingo-i), var(--bingo-n), var(--bingo-g), var(--bingo-o));
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            flex-shrink: 0;
        }

        .called-number-btn {
            background: #1e3a5f;
            border: 2px solid var(--border-color);
            color: var(--text-primary);
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        .called-number-btn[data-called="true"] {
            background: rgba(243, 25, 9, 1);
            border-color: rgba(243, 25, 9, 1);
            color: white;
            font-weight: bold;
            animation: calledPulse 1s ease-in-out;
            box-shadow: 0 0 20px rgba(243, 25, 9, 0.6);
        }

        @keyframes calledPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }

        .called-number-btn:hover:not([data-called="true"]) {
            background: var(--accent-blue);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .called-number-btn:active {
            transform: translateY(0);
            transition: transform 0.1s ease;
        }

        .called-number-btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .called-number-btn:active::after {
            width: 100px;
            height: 100px;
        }

        /* Mobile optimizations for called numbers */
        @media (max-width: 768px) {
            .called-numbers-section {
                padding: 20px;
                border-radius: 16px;
            }

            .section-title {
                font-size: 2rem;
                margin-bottom: 20px;
            }

            .called-numbers-rows {
                padding: 16px;
                border-radius: 12px;
            }

            .number-row {
                gap: 6px;
                margin-bottom: 10px;
            }

            .row-label {
                width: 36px;
                height: 36px;
                font-size: 1.1rem;
            }

            .called-number-btn {
                width: 36px;
                height: 36px;
                font-size: 11px;
                min-width: 36px;
            }
        }

        @media (max-width: 480px) {
            .called-numbers-section {
                padding: 16px;
            }

            .section-title {
                font-size: 1.8rem;
                margin-bottom: 16px;
            }

            .called-numbers-rows {
                padding: 12px;
            }

            .number-row {
                gap: 4px;
                margin-bottom: 8px;
            }

            .row-label {
                width: 32px;
                height: 32px;
                font-size: 1rem;
            }

            .called-number-btn {
                width: 32px;
                height: 32px;
                font-size: 10px;
                min-width: 32px;
            }
        }

        /* Amazing Left Side Calling Sections */
        .left-panel {
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            position: relative;
        }

        .ball-holder-panel {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .ball-circle {
            width: 200px;
            height: 200px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-green));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            position: relative;
            box-shadow: 
                0 0 50px rgba(59, 130, 246, 0.5),
                inset 0 0 30px rgba(0, 0, 0, 0.3);
            animation: ballPulse 2s infinite;
        }

        @keyframes ballPulse {
            0%, 100% { 
                transform: scale(1);
                box-shadow: 
                    0 0 50px rgba(59, 130, 246, 0.5),
                    inset 0 0 30px rgba(0, 0, 0, 0.3);
            }
            50% { 
                transform: scale(1.05);
                box-shadow: 
                    0 0 80px rgba(59, 130, 246, 0.8),
                    inset 0 0 40px rgba(0, 0, 0, 0.4);
            }
        }

        .ball-circle::before {
            content: '';
            position: absolute;
            top: 10px;
            left: 10px;
            width: 30px;
            height: 30px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            filter: blur(10px);
        }

        .ball-number {
            font-size: 3.5rem;
            font-weight: bold;
            color: white;
            text-shadow: 
                0 0 20px rgba(255, 255, 255, 0.8),
                0 0 40px rgba(59, 130, 246, 0.8);
            animation: numberGlow 3s infinite;
        }

        @keyframes numberGlow {
            0%, 100% { 
                text-shadow: 
                    0 0 20px rgba(255, 255, 255, 0.8),
                    0 0 40px rgba(59, 130, 246, 0.8);
            }
            50% { 
                text-shadow: 
                    0 0 30px rgba(255, 255, 255, 1),
                    0 0 60px rgba(59, 130, 246, 1);
            }
        }

        .game-info {
            background: rgba(0, 0, 0, 0.4);
            border-radius: 15px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
        }

        .balls-called {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--accent-green);
            margin-bottom: 10px;
            text-shadow: 0 0 10px rgba(34, 197, 94, 0.5);
        }

        .win-amount {
            font-size: 1.8rem;
            font-weight: bold;
            background: linear-gradient(45deg, var(--accent-orange), var(--accent-red));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            animation: winAmountPulse 2s infinite;
        }

        @keyframes winAmountPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .speaker-icon {
            font-size: 1.5rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 10px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
        }

        .speaker-icon:hover {
            color: var(--accent-green);
            background: rgba(34, 197, 94, 0.2);
            transform: scale(1.2);
            box-shadow: 0 0 20px rgba(34, 197, 94, 0.5);
        }

        .speaker-icon:nth-child(2) {
            color: var(--accent-green);
        }

        .speaker-icon:nth-child(2):hover {
            background: rgba(34, 197, 94, 0.3);
            transform: scale(1.3);
            box-shadow: 0 0 30px rgba(34, 197, 94, 0.8);
        }

        /* Hide mobile UI on desktop */
        .mobile-header,
        .mobile-stats-panel,
        .mobile-game-container,
        .mobile-player-card,
        .mobile-bingo-btn,
        .mobile-bottom-nav,
        .side-drawer,
        .drawer-overlay {
            display: none !important;
        }

        /* Mobile Responsive - Clean Layout */
        @media (max-width: 768px) {
            /* Base mobile body */
            body {
                position: relative;
                width: 100vw;
                height: 100vh;
                overflow: hidden;
                background: #1e3a5f;
            }

            /* Main Container - No Scroll */
            .mobile-game-container {
                position: fixed;
                top: 64px;
                left: 0;
                right: 0;
                bottom: 60px;
                background: #1e3a5f;
                display: flex !important;
                flex-direction: column;
                padding: 8px;
                overflow: hidden;
                gap: 8px;
            }

            /* Mobile Header */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                height: 64px;
                background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
                display: flex !important;
                align-items: center;
                justify-content: space-between;
                padding: 0 16px;
                z-index: 1000;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
                border-bottom: 2px solid rgba(34, 197, 94, 0.3);
            }

            .hamburger-btn {
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                color: white;
                font-size: 20px;
                cursor: pointer;
                padding: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
                transition: all 0.3s ease;
            }

            .hamburger-btn:active {
                background: rgba(255, 255, 255, 0.2);
                transform: scale(0.95);
            }

            .mobile-balance-title {
                position: absolute;
                left: 50%;
                transform: translateX(-50%);
                font-size: 16px;
                font-weight: 700;
                color: white;
                background: linear-gradient(135deg, #fbbf24, #f59e0b);
                padding: 8px 20px;
                border-radius: 20px;
                box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
                border: 2px solid rgba(251, 191, 36, 0.3);
            }

            .mobile-header-right {
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .mobile-lang-btn {
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.2);
                color: white;
                font-size: 18px;
                cursor: pointer;
                padding: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
                transition: all 0.3s ease;
            }

            .mobile-lang-btn:active {
                background: rgba(255, 255, 255, 0.2);
                transform: scale(0.95);
            }

            .mobile-profile-btn {
                background: transparent;
                border: none;
                padding: 0;
                cursor: pointer;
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
                font-weight: 700;
                color: var(--bg-primary);
                box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
                border: 2px solid rgba(251, 191, 36, 0.3);
            }

            /* Stats Panel - Modern Design */
            .mobile-stats-panel {
                background: rgba(30, 41, 59, 0.9);
                backdrop-filter: blur(10px);
                border-radius: 16px;
                display: flex !important;
                gap: 6px;
                padding: 5px;
                align-items: stretch;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
                border: 1px solid rgba(255, 255, 255, 0.1);
                flex-shrink: 0;
            }

            .stat-box {
                flex: 1;
                background: linear-gradient(135deg, rgba(59, 130, 246, 0.25), rgba(34, 197, 94, 0.25));
                border-radius: 10px;
                padding: 4px 2px;
                text-align: center;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
                border: 1px solid rgba(255, 255, 255, 0.15);
                transition: all 0.3s ease;
                display: flex;
                flex-direction: column;
                justify-content: center;
                min-width: 0;
            }

            .stat-box:active {
                transform: scale(0.95);
            }

            .stat-label {
                font-size: 2px;
                font-weight: 300;
                color: rgba(255, 255, 255, 0.8);
                margin-bottom: 2px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                white-space: nowrap;
            }

            .stat-value {
                font-size: 4px;
                font-weight: 700;
                color: white;
                text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
                line-height: 1.2;
            }

            .sound-btn {
                background: linear-gradient(135deg, rgba(251, 191, 36, 0.3), rgba(245, 158, 11, 0.3));
                border: 1px solid rgba(251, 191, 36, 0.5);
                border-radius: 10px;
                width: 44px;
                min-width: 44px;
                height: auto;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #fbbf24;
                font-size: 18px;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
                transition: all 0.3s ease;
                flex-shrink: 0;
            }

            .sound-btn:active {
                transform: scale(0.95);
                background: linear-gradient(135deg, rgba(251, 191, 36, 0.4), rgba(245, 158, 11, 0.4));
            }

            /* Current Ball Display - Bingo Ball Style */
            .mobile-current-ball {
                padding: 20px;
                text-align: center;
                position: relative;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 12px;
            }

            /* Main Bingo Ball */
            .mobile-ball-display {
                width: 140px;
                height: 140px;
                border-radius: 50%;
                background: linear-gradient(135deg, #c2410c 0%, #ea580c 50%, #c2410c 100%);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                position: relative;
                box-shadow: 0 8px 32px rgba(234, 88, 12, 0.6), inset 0 -4px 8px rgba(0, 0, 0, 0.3);
                border: 8px solid #92400e;
            }

            .mobile-ball-display::before {
                content: '';
                position: absolute;
                width: 110px;
                height: 110px;
                border-radius: 50%;
                background: white;
                box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.2);
            }

            .mobile-ball-display::after {
                content: '';
                position: absolute;
                width: 90px;
                height: 90px;
                border-radius: 50%;
                background: #f5f5f5;
                box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            /* Ball Letter */
            .mobile-ball-letter {
                position: relative;
                z-index: 2;
                font-size: 28px;
                font-weight: 700;
                color: #1f2937;
                line-height: 1;
                margin-bottom: -8px;
            }

            /* Ball Number */
            .mobile-ball-number {
                position: relative;
                z-index: 2;
                font-size: 52px;
                font-weight: 900;
                color: #000;
                line-height: 1;
                text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            /* Recent Balls Container */
            .mobile-recent-balls {
                display: flex;
                gap: 12px;
                justify-content: center;
                align-items: center;
            }

            /* Recent Ball Style */
            .mobile-recent-ball {
                width: 50px;
                height: 50px;
                border-radius: 50%;
                background: linear-gradient(135deg, #64748b 0%, #94a3b8 50%, #64748b 100%);
                border: 4px solid #475569;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                font-weight: 700;
                color: white;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4), inset 0 -2px 4px rgba(0, 0, 0, 0.3);
                position: relative;
            }

            .mobile-recent-ball::before {
                content: '';
                position: absolute;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.9);
                z-index: 0;
            }

            .mobile-recent-ball::after {
                content: attr(data-number);
                position: relative;
                z-index: 1;
                color: #1f2937;
                font-weight: 700;
            }

            /* Bingo Board - Full Width */
            .mobile-bingo-board {
                background: rgba(30, 41, 59, 0.9);
                backdrop-filter: blur(10px);
                border-radius: 16px;
                padding: 16px;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
                border: 1px solid rgba(255, 255, 255, 0.1);
                width: 100%;
            }

            /* Bingo Board Header */
            .board-header {
                display: flex;
                gap: 6px;
                margin-bottom: 12px;
                justify-content: space-between;
            }

            .board-letter {
                width: 20px;
                height: 20px;
                border-radius: 25px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: 700;
                color: white;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                border: 2px solid rgba(255, 255, 255, 0.2);
            }

            .board-letter.b { background: linear-gradient(135deg, #22c55e, #16a34a); }
            .board-letter.i { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #000; }
            .board-letter.n { background: linear-gradient(135deg, #ef4444, #dc2626); }
            .board-letter.g { background: linear-gradient(135deg, #22c55e, #16a34a); }
            .board-letter.o { background: linear-gradient(135deg, #3b82f6, #2563eb); }

            /* Board Rows and Cells */
            .board-row {
                display: flex;
                gap: 4px;
                margin-bottom: 4px;
            }

            .board-cell {
                flex: 1;
                min-width: 28px;
                height: 28px;
                background: rgba(30, 58, 95, 0.8);
                border-radius: 6px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 600;
                color: white;
                border: 1px solid rgba(255, 255, 255, 0.2);
                transition: all 0.3s ease;
            }

            .board-cell.called {
                background: linear-gradient(135deg, #ef4444, #dc2626);
                border-color: #ef4444;
                box-shadow: 0 0 12px rgba(239, 68, 68, 0.6);
                animation: callPulse 0.5s ease;
            }

            @keyframes callPulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.15); }
            }

          

            /* Hide scrollbar for bingo board */
         

            /* Game Content Layout - Single Column */
            .mobile-game-content {
                display: flex;
                flex-direction: column;
                gap: 16px;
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
                display: flex !important;
                justify-content: space-around;
                align-items: center;
            }

            /* Bingo Button - Full Width */
            .mobile-bingo-btn {
                background: white;
                color: #1e3a5f;
                border: none;
                padding: 16px;
                border-radius: 12px;
                font-size: 18px;
                font-weight: 700;
                cursor: pointer;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
                text-transform: capitalize;
                letter-spacing: 1px;
                transition: all 0.3s ease;
                display: flex !important;
                align-items: center;
                justify-content: center;
                width: 100%;
            }

            .mobile-bingo-btn:active {
                transform: scale(0.98);
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            }

            .mobile-bingo-btn:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }

            /* Show mobile elements */
            .side-drawer,
            .mobile-player-card {
                display: block !important;
            }

            /* Mobile Game Content Wrapper */
            .mobile-game-content {
                position: relative;
                width: 100%;
                height: 100%;
            }


            /* Hide desktop header and sections */
            header {
                display: none !important;
            }

            /* Hide desktop game sections */
            .left-panel,
            .right-content,
            .called-numbers-section,
            .bingo-card-section {
                display: none !important;
            }

            main {
                display: block !important;
            }

            /* Remove old absolute positioning styles - using flex layout now */

            /* Mobile Player Card - Full Width */
            .mobile-player-card {
                background: rgba(30, 41, 59, 0.9);
                backdrop-filter: blur(10px);
                border-radius: 16px;
                padding: 16px;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
                border: 1px solid rgba(255, 255, 255, 0.1);
                width: 100%;
            }

            /* Card Title */
            .card-title {
                text-align: center;
                font-size: 13px;
                font-weight: 700;
                color: white;
                margin-bottom: 8px;
                text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            }

            /* Card BINGO Letters */
            .card-bingo-letters {
                display: flex;
                justify-content: center;
                gap: 6px;
                margin-bottom: 10px;
            }

            .card-letter {
                width: 28px;
                height: 28px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                backgroung: green;
                font-size: 13px;
                font-weight: 700;
                color: white;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                border: 2px solid rgba(255, 255, 255, 0.2);
            }

            .card-letter.b { background: linear-gradient(135deg, #22c55e, #16a34a); }
            .card-letter.i { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #000; }
            .card-letter.n { background: linear-gradient(135deg, #ef4444, #dc2626); }
            .card-letter.g { background: linear-gradient(135deg, #22c55e, #16a34a); }
            .card-letter.o { background: linear-gradient(135deg, #3b82f6, #2563eb); }

            /* Card Grid */
            .card-grid {
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                gap: 4px;
                background: rgba(0, 0, 0, 0.3);
                border-radius: 12px;
                padding: 8px;
            }

            .card-cell {
                aspect-ratio: 1;
                background: rgba(255, 255, 255, 0.9);
                border-radius: 6px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
                font-weight: 700;
                color: #0d2340;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
                cursor: pointer;
                transition: all 0.3s ease;
                border: 2px solid rgba(255, 255, 255, 0.3);
            }

            .card-cell:active {
                transform: scale(0.95);
            }

            .card-cell.free {
                background: linear-gradient(135deg, #3b82f6, #2563eb);
                color: white;
                font-size: 10px;
                box-shadow: 0 4px 12px rgba(59, 130, 246, 0.5);
            }

            .card-cell.matched {
                background: linear-gradient(135deg, #22c55e, #16a34a);
                color: white;
                box-shadow: 0 0 16px rgba(34, 197, 94, 0.8);
                animation: matchPulse 0.5s ease;
            }

            @keyframes matchPulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.1); }
            }

            /* Mobile Bottom Navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
                z-index: 1000;
                padding: 12px 0;
                border-top: 2px solid rgba(34, 197, 94, 0.3);
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.5);
                display: flex !important;
                justify-content: space-around;
                align-items: center;
                backdrop-filter: blur(10px);
            }

            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 8px 12px;
                flex: 1;
                background: transparent;
                border: none;
                transition: all 0.3s ease;
                position: relative;
                text-decoration: none;
                cursor: pointer;
                border-radius: 12px;
            }

            .mobile-nav-item.active {
                background: rgba(34, 197, 94, 0.2);
            }

            .mobile-nav-item.active .mobile-nav-icon {
                color: #22c55e;
                transform: scale(1.1);
            }

            .mobile-nav-icon {
                width: 24px;
                height: 24px;
                font-size: 24px;
                color: rgba(255, 255, 255, 0.6);
                transition: all 0.3s ease;
                fill: currentColor;
            }

            .mobile-nav-item:active {
                transform: scale(0.95);
            }

            .mobile-nav-item:active .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.9);
            }

            .mobile-nav-text {
                display: none;
            }

            /* Side Drawer */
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
            }

                .side-drawer.open {
                    left: 0;
            }

            .drawer-overlay {
                position: absolute;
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
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 12px 24px;
                color: #565d6d;
                text-decoration: none;
                font-family: 'Inter', sans-serif;
                font-size: 14px;
                line-height: 22px;
                transition: all 0.2s ease;
                position: relative;
            }

            .drawer-menu-item:hover,
            .drawer-menu-item.active {
                color: #193ce6;
                background: rgba(25, 60, 230, 0.05);
            }

            .drawer-menu-item.active::before {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                width: 4px;
                background: #193ce6;
            }

            .drawer-menu-item i {
                width: 24px;
                height: 24px;
                font-size: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .drawer-divider {
                height: 1px;
                background: rgba(255, 255, 255, 0.1);
                margin: 8px 24px;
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
                transition: all 0.3s ease;
                border: 2px solid rgba(251, 191, 36, 0.3);
                box-shadow: 0 2px 8px rgba(251, 191, 36, 0.2);
                -webkit-tap-highlight-color: transparent;
            }

            .mobile-balance:hover {
                background: linear-gradient(135deg, #f59e0b, #d97706);
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
            }

            .mobile-balance:active {
                transform: translateY(0);
            }

            main {
                margin-top: 64px !important;
                margin-bottom: 80px !important;
                padding: 0;
                background: #0d2340;
                overflow-y: auto;
            }

            /* Stats Panel */
            .mobile-stats-panel {
                display: flex;
                gap: 4px;
                padding: 4px;
                background: #0d2340;
                align-items: center;
            }

            .stat-box {
                flex: 1;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.05));
                border-radius: 12px;
                padding: 12px 8px;
                text-align: center;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
                backdrop-filter: blur(10px);
            }

            .stat-label {
                font-size: 11px;
                font-weight: 600;
                color: rgba(255, 255, 255, 0.7);
                margin-bottom: 4px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .stat-value {
                font-size: 16px;
                font-weight: 700;
                color: white;
            }

            .sound-btn {
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.05));
                border: none;
                border-radius: 12px;
                width: 48px;
                height: 48px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-size: 20px;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            }

            /* Game Layout Container */
            .mobile-game-container {
                display: flex;
                flex-direction: column;
                gap: 0;
                padding: 0;
                margin-bottom: 12px;
            }

            /* Game Content Wrapper */
            .mobile-game-content {
                display: flex;
                gap: 8px;
                padding: 0 8px;
                align-items: stretch;
                height: 500px;
            }

            /* Left Side Bingo Board */
            .mobile-bingo-board {
                flex-shrink: 0;
                width: 145px;
                background: #1a335f;
                border-radius: 12px;
                padding: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                max-height: 300px;
                overflow-y: auto;
            }

            .mobile-bingo-board::-webkit-scrollbar {
                width: 4px;
            }

            .mobile-bingo-board::-webkit-scrollbar-track {
                background: rgba(255, 255, 255, 0.1);
                border-radius: 4px;
            }

            .mobile-bingo-board::-webkit-scrollbar-thumb {
                background: rgba(255, 255, 255, 0.3);
                border-radius: 4px;
            }
        }

        @media (max-width: 480px) {
            .mobile-nav-text {
                font-size: 10px;
            }

            .mobile-nav-item {
                min-width: 30px;
                padding: 3px 5px;
            }

            .mobile-nav-icon {
                font-size: 10px;
            }

            .mobile-balance {
                padding: 2px 6px;
                font-size: 11px;
            }

            main {
                padding: 12px;
                gap: 12px;
                margin-bottom: 75px !important;
            }

            /* Better touch targets for small screens */
            .called-number-btn {
                min-height: 32px;
                min-width: 32px;
                color: red;
            }

            .bingo-cell {
                min-height: 30px;
                min-width: 30px;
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

    <!-- Side Drawer -->
    <div class="side-drawer" id="sideDrawer">
        <a href="home.php" class="drawer-menu-item">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-question-circle"></i>
            <span>How to play</span>
        </a>
        <a href="history.php" class="drawer-menu-item">
            <i class="fas fa-history"></i>
            <span>History</span>
        </a>
        <a href="contact.php" class="drawer-menu-item">
            <i class="fas fa-headset"></i>
            <span>help</span>
        </a>
        <div class="drawer-divider"></div>
        <a href="#" class="drawer-menu-item">
            <i class="fas fa-user-shield"></i>
            <span>Change moderator</span>
        </a>
        <a href="profile.php" class="drawer-menu-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        <a href="logout.php" class="drawer-menu-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Drawer Overlay -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <div class="mobile-balance-title">ETB <?php echo number_format($totalBalance, 2); ?></div>
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="goToProfile()">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Mobile Game Container -->
    <div class="mobile-game-container" style="display: none;">
        <!-- Mobile Stats Panel -->
        <div class="mobile-stats-panel">
            <div class="stat-box">
                <div class="stat-label">Win</div>
                <div class="stat-value" id="mobileWin"><?php echo number_format($prizeAmount ?? 0); ?></div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Stake</div>
                <div class="stat-value" id="mobileStake"><?php echo number_format($cardPrice ?? 0); ?></div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Call</div>
                <div class="stat-value" id="mobileCall">0</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Player</div>
                <div class="stat-value" id="mobilePlayers"><?php echo $totalPlayers ?? 0; ?></div>
            </div>
            <button class="sound-btn" onclick="toggleSound()">
                <i class="fas fa-volume-up" id="mobileSoundIcon"></i>
            </button>
        </div>

        <!-- Current Ball Display -->
        <div class="mobile-current-ball">
            <div class="mobile-ball-display">
                <div class="mobile-ball-letter" id="mobileBallLetter">O</div>
                <div class="mobile-ball-number" id="mobileBallNumber">--</div>
            </div>
            <div class="mobile-recent-balls">
                <div class="mobile-recent-ball" data-number="--" id="mobileRecent1"></div>
                <div class="mobile-recent-ball" data-number="--" id="mobileRecent2"></div>
            </div>
        </div>

        <!-- Game Content Grid -->
        <div class="mobile-game-content">
            <!-- Left: Bingo Board -->
            <div class="mobile-bingo-board">
                <div class="board-header">
                    <div class="board-letter b">B</div>
                    <div class="board-letter i">I</div>
                    <div class="board-letter n">N</div>
                    <div class="board-letter g">G</div>
                    <div class="board-letter o">O</div>
                </div>
                <div id="mobileBingoBoard">
                    <!-- 15 rows will be generated by JavaScript -->
                </div>
            </div>

            <!-- Right: Player Card -->
            <div class="mobile-player-card">
                <div class="card-title">Card No. <?php echo $selectedNumber ?? '26'; ?></div>
                
                <div class="card-bingo-letters">
                    <div class="card-letter b">B</div>
                    <div class="card-letter i">I</div>
                    <div class="card-letter n">N</div>
                    <div class="card-letter g">G</div>
                    <div class="card-letter o">O</div>
                </div>

                <div class="card-grid" id="mobileCardGrid">
                    <!-- 5x5 grid will be generated by JavaScript -->
                </div>
            </div>
        </div>

        <!-- Mobile Bingo Button -->
        <button class="mobile-bingo-btn" onclick="callBingo()">
            <i class="fas fa-trophy"></i> BINGO
        </button>
    </div>


    <!-- Main Content -->
    <main>
        <!-- Left Side Panel -->
        <div class="left-panel">
            <div class="ball-holder-panel">
                <div class="ball-circle">
                    <div class="ball-number" id="currentBall">--</div>
                </div>
                <div class="game-info">
                    <div class="balls-called" id="ballsCalled">0 Balls Called</div>
                    <div class="win-amount">Win - <?php echo $prizeAmount; ?> ETB</div>
                    <div style="display: flex; gap: 10px; justify-content: center; margin-top: 10px;">
                        <i class="fas fa-volume-up speaker-icon" id="soundToggle" onclick="toggleSound()" title="Toggle Sound"></i>
                    </div>
                </div>
            </div>
            
        </div>


        <!-- Right Side Content -->
        <div class="right-content">
            <!-- Good Luck Numbers Grid -->
            <div class="called-numbers-section">
                <h2 class="section-title">Good Luck !!!</h2>
                
                <!-- Numbers Grid (Rows by Letter: B: 1-15, I: 16-30, N: 31-45, G: 46-60, O: 61-75) -->
                <style>
                /* Left Side Called Numbers Display */
                .called-numbers-section-left {
                    background: var(--bg-secondary);
                    border: 2px solid var(--border-color);
                    border-radius: 12px;
                    padding: 15px;
                    margin-top: 20px;
                }
                
                .section-title-small {
                    color: var(--text-primary);
                    font-size: 1rem;
                    margin-bottom: 10px;
                    text-align: center;
                }
                
                .called-numbers-list-small {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 5px;
                    justify-content: center;
                    min-height: 30px;
                    align-items: center;
                    max-height: 120px;
                    overflow-y: auto;
                }
                
                .called-number-badge {
                    background: #dc2626;
                    color: white;
                    padding: 4px 8px;
                    border-radius: 12px;
                    font-weight: bold;
                    font-size: 0.8rem;
                }
                
                .no-numbers-small {
                    color: var(--text-secondary);
                    font-style: italic;
                    font-size: 0.8rem;
                }
                
                /* Compact Timer */
             

                /* Disable animations and transitions for called numbers and ball display */
                .called-number-btn, .ball-circle, .ball-number {
                    animation: none !important;
                    transition: none !important;
                }
                .called-number-btn { box-shadow: none !important; }
                .ball-number { text-shadow: none !important; }

                /* Auto shade called numbers - RED color */
                .called-number-btn[data-called="true"] {
                    background: #dc2626 !important;
                    color: #ffffff !important;
                    border-color: #dc2626 !important;
                    font-weight: bold !important;
                }

                /* Responsive grid and touch targets */
                .called-numbers-rows { display:flex; flex-wrap:wrap; gap:8px; justify-content:space-between; }
                .number-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; width:100%; }
                .row-label { min-width:32px; font-weight:bold; margin-right:6px; }
                .called-number-btn { min-width:36px; min-height:36px; padding:6px 8px; border-radius:6px; font-size:0.95rem; }

                @media (max-width: 768px) {
                    .called-numbers-rows { gap:6px; }
                    .called-number-btn { min-width:44px; min-height:44px; font-size:1.05rem; padding:8px 10px; }
                    .row-label { min-width:28px; font-size:0.95rem; }
                }
                </style>
                <div class="called-numbers-rows" id="calledNumbersGrid">
                    <?php 
                    // B Row: Numbers 1-15 (GREEN)
                    echo '<div class="number-row">';
                    echo '<div class="row-label" style="background: #22c55e;">B</div>';
                    for ($i = 1; $i <= 15; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#22c55e' : '#1e3a5f'; // Green for called, blue for available
                    ?>
                        <button class="called-number-btn" 
                                id="number-btn-<?php echo $i; ?>"
                                style="background: <?php echo $bgColor; ?>;"
                                data-called="<?php echo $isCalled ? 'true' : 'false'; ?>"
                                data-column="B">
                            <?php echo $i; ?>
                        </button>
                    <?php endfor; 
                    echo '</div>';
                    
                    // I Row: Numbers 16-30 (YELLOW)
                    echo '<div class="number-row">';
                    echo '<div class="row-label" style="background: #f3c300;">I</div>';
                    for ($i = 16; $i <= 30; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#f3c300' : '#1e3a5f'; // Yellow for called, blue for available
                    ?>
                        <button class="called-number-btn" 
                                id="number-btn-<?php echo $i; ?>"
                                style="background: <?php echo $bgColor; ?>;"
                                data-called="<?php echo $isCalled ? 'true' : 'false'; ?>"
                                data-column="I">
                            <?php echo $i; ?>
                        </button>
                    <?php endfor; 
                    echo '</div>';
                    
                    // N Row: Numbers 31-45 (RED)
                    echo '<div class="number-row">';
                    echo '<div class="row-label" style="background: #ef4444;">N</div>';
                    for ($i = 31; $i <= 45; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#ef4444' : '#1e3a5f'; // Red for called, blue for available
                    ?>
                        <button class="called-number-btn" 
                                id="number-btn-<?php echo $i; ?>"
                                style="background: <?php echo $bgColor; ?>;"
                                data-called="<?php echo $isCalled ? 'true' : 'false'; ?>"
                                data-column="N">
                            <?php echo $i; ?>
                        </button>
                    <?php endfor; 
                    echo '</div>';
                    
                    // G Row: Numbers 46-60 (GREEN)
                    echo '<div class="number-row">';
                    echo '<div class="row-label" style="background: #22c55e;">G</div>';
                    for ($i = 46; $i <= 60; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#22c55e' : '#1e3a5f'; // Green for called, blue for available
                    ?>
                        <button class="called-number-btn" 
                                id="number-btn-<?php echo $i; ?>"
                                style="background: <?php echo $bgColor; ?>;"
                                data-called="<?php echo $isCalled ? 'true' : 'false'; ?>"
                                data-column="G">
                            <?php echo $i; ?>
                        </button>
                    <?php endfor; 
                    echo '</div>';
                    
                    // O Row: Numbers 61-75 (YELLOW)
                    echo '<div class="number-row">';
                    echo '<div class="row-label" style="background: #f3c300;">O</div>';
                    for ($i = 61; $i <= 75; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#f3c300' : '#1e3a5f'; // Yellow for called, blue for available
                    ?>
                        <button class="called-number-btn" 
                                id="number-btn-<?php echo $i; ?>"
                                style="background: <?php echo $bgColor; ?>;"
                                data-called="<?php echo $isCalled ? 'true' : 'false'; ?>"
                                data-column="O">
                            <?php echo $i; ?>
                        </button>
                    <?php endfor; 
                    echo '</div>';
                    ?>
                </div>
            </div>


            <!-- Player's Bingo Card -->
            <div class="player-card-section">
                <div class="bingo-card">
                    <div class="card-header">
                        <div class="card-number">Card No. <?php echo $cardNumber; ?></div>
                    </div>


                    <!-- BINGO Letters -->
                    <div class="bingo-letters">
                        <div class="bingo-letter letter-b">B</div>
                        <div class="bingo-letter letter-i">I</div>
                        <div class="bingo-letter letter-n">N</div>
                        <div class="bingo-letter letter-g">G</div>
                        <div class="bingo-letter letter-o">O</div>
                    </div>

                    <!-- Bingo Grid -->
                    <div class="bingo-grid" id="playerBingoGrid">
                        <?php 
                        // Display card in row-major order (5 rows x 5 columns)
                        for ($row = 0; $row < 5; $row++): 
                            foreach (['B', 'I', 'N', 'G', 'O'] as $letter): 
                                $value = $cardData[$letter][$row];
                        ?>
                                <div class="bingo-cell <?php echo $value === 'FREE' ? 'free' : ''; ?>" 
                                     id="cell-<?php echo $value; ?>"
                                     data-number="<?php echo $value; ?>">
                                    <?php echo $value === 'FREE' ? 'F' : $value; ?>
                                </div>
                        <?php 
                            endforeach;
                        endfor; 
                        ?>
                    </div>
                </div>


                <!-- Bingo Button -->
                <div class="bingo-button-container">
                    <button class="bingo-btn" onclick="callBingo()">
                        Bingo
                    </button>
                </div>
            </div>
        </div>
    </main>


    <!-- Bingo Validation Modal -->
    <div id="bingoModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Checking Your Bingo...</h2>
                <p class="modal-subtitle" id="modalSubtitle">Please wait</p>
            </div>
            <div class="modal-body">
                <div class="modal-card-preview">
                    <div class="modal-bingo-grid" id="modalBingoGrid">
                        <!-- Card will be populated by JavaScript -->
                    </div>
                </div>
                <div class="modal-result" id="modalResult" style="display: none;">
                    <div class="modal-result-icon" id="modalIcon"></div>
                    <div class="modal-result-text" id="modalResultText"></div>
                    <div class="modal-result-desc" id="modalResultDesc"></div>
                </div>
            </div>
            <div class="modal-footer" id="modalFooter">
                <!-- Buttons will be added by JavaScript -->
            </div>
        </div>
    </div>


    <script>
        // Timer and Game state
        let gameTimer = <?php echo $remainingSeconds; ?>; // Timer from previous pages
        let gameStarted = <?php echo $gameTimerStatus === 'playing' ? 'true' : 'false'; ?>;
        let timerInterval = null;
        let calledNumbers = new Set();
        let currentBallNumber = null;
        let soundEnabled = true;
        let ballsCalledCount = 0;
        let playerCard = <?php echo json_encode($cardData); ?>;
        let availableNumbers = [];
        let autoCallInterval = null;
        let gameActive = false;
        let recentBalls = [];
        
        console.log('Game timer initialized:', gameTimer, 'seconds');
        console.log('Game started:', gameStarted);

        // Mobile UI Initialization
        function initMobileUI() {
            if (window.innerWidth <= 768) {
                // Show mobile game container
                const gameContainer = document.querySelector('.mobile-game-container');
                if (gameContainer) gameContainer.style.display = 'flex';
                
                // Generate mobile UI
                generateMobileBingoBoard();
                generateMobilePlayerCard();
                
                console.log('Mobile UI initialized');
            }
        }

        function generateMobileBingoBoard() {
            const board = document.getElementById('mobileBingoBoard');
            board.innerHTML = '';
            for (let row = 0; row < 15; row++) {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'board-row';
                for (let col = 0; col < 5; col++) {
                    const cell = document.createElement('div');
                    cell.className = 'board-cell';
                    const num = row + 1 + (col * 15);
                    cell.textContent = num;
                    cell.dataset.number = num;
                    rowDiv.appendChild(cell);
                }
                board.appendChild(rowDiv);
            }
        }

        function generateMobilePlayerCard() {
            const grid = document.getElementById('mobileCardGrid');
            grid.innerHTML = '';
            
            // Generate in row order (5 rows × 5 columns)
            for (let row = 0; row < 5; row++) {
                ['B', 'I', 'N', 'G', 'O'].forEach(letter => {
                    const cell = document.createElement('div');
                    cell.className = 'card-cell';
                    const value = playerCard[letter][row];
                    
                    if (value === 'FREE') {
                        cell.classList.add('free');
                        cell.textContent = 'F';
                        cell.style.background = '#0804ecff';
                        cell.style.color = 'white';
                    } else {
                        cell.textContent = value;
                        cell.dataset.number = value;
                        // Add click handler for manual marking
                        cell.addEventListener('click', function() {
                            if (calledNumbers.has(parseInt(value))) {
                                cell.classList.toggle('matched');
                            }
                        });
                    }
                    grid.appendChild(cell);
                });
            }
        }

        function updateMobileBall(number) {
            if (window.innerWidth > 768) return;
            
            // Get letter for the number
            const letters = ['B','I','N','G','O'];
            const letter = letters[Math.floor((number-1)/15)];
            
            // Update main ball display - separate letter and number
            const ballLetter = document.getElementById('mobileBallLetter');
            const ballNumber = document.getElementById('mobileBallNumber');
            
            if (ballLetter) ballLetter.textContent = letter;
            if (ballNumber) ballNumber.textContent = number;
            
            // Update recent balls
            recentBalls.unshift(number);
            if (recentBalls.length > 2) recentBalls.pop();
            
            const recent1 = document.getElementById('mobileRecent1');
            const recent2 = document.getElementById('mobileRecent2');
            
            if (recent1) recent1.setAttribute('data-number', recentBalls[0] || '--');
            if (recent2) recent2.setAttribute('data-number', recentBalls[1] || '--');
            
            // Update call count
            const callElement = document.getElementById('mobileCall');
            if (callElement) callElement.textContent = ballsCalledCount;
            
            // Mark on bingo board only (not on player card - user must click)
            const boardCell = document.querySelector(`.mobile-bingo-board .board-cell[data-number="${number}"]`);
            if (boardCell) {
                boardCell.classList.add('called');
                
                // Check if number exists on player card (for board highlighting)
                const cardCell = document.querySelector(`.card-grid .card-cell[data-number="${number}"]`);
                if (cardCell) {
                    boardCell.classList.add('matched');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', initMobileUI);
        
        // Voice playback functions - only using voices folder
        function playVoiceFile(filename) {
            if (!soundEnabled) return;
            
            const audio = new Audio(`voices/${filename}`);
            audio.play().catch(error => {
                console.error('Error playing voice file:', error);
            });
        }
        
        function playStartVoice() {
            playVoiceFile('start.m4a');
        }
        
        function playNumberVoice(number) {
            playVoiceFile(`${number}.m4a`);
        }
        
        function playStopVoice() {
            playVoiceFile('stop.m4a');
        }
        
        // Toggle sound
        function toggleSound() {
            soundEnabled = !soundEnabled;
            const speakerIcon = document.getElementById('soundToggle');
            const mobileSoundIcon = document.getElementById('mobileSoundIcon');
            
            if (soundEnabled) {
                if (speakerIcon) speakerIcon.className = 'fas fa-volume-up speaker-icon';
                if (mobileSoundIcon) mobileSoundIcon.className = 'fas fa-volume-up';
            } else {
                if (speakerIcon) speakerIcon.className = 'fas fa-volume-mute speaker-icon';
                if (mobileSoundIcon) mobileSoundIcon.className = 'fas fa-volume-mute';
            }
            console.log('Sound enabled:', soundEnabled);
        }
        
        // Timer display and countdown
        function updateTimer() {
            const timerElement = document.getElementById('gameTimer');
            const statusElement = document.getElementById('timerStatus');
            const messageElement = document.getElementById('timerMessage');
            const chooseNumberSection = document.getElementById('chooseNumberSection');
            
            if (gameTimer > 0) {
                // Timer counting down
                const minutes = Math.floor(gameTimer / 60);
                const seconds = gameTimer % 60;
                timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                // Update styling based on time remaining
                if (gameTimer <= 10) {
                    timerElement.classList.add('danger');
                } else {
                    timerElement.classList.remove('danger');
                }
                
                // Update status and message
                statusElement.textContent = 'Waiting to Start';
                statusElement.className = 'timer-status waiting';
                messageElement.textContent = 'Game starts when timer reaches zero';
                chooseNumberSection.style.display = 'block'; // Show button during countdown
                
                gameTimer--;
            } else if (!gameStarted) {
                // Timer reached zero - start the game immediately with voice
                console.log('🎯 Timer reached zero - starting game automatically NOW!');
                timerElement.textContent = '0:00';
                timerElement.classList.add('danger');
                
                statusElement.textContent = 'Game in Progress';
                statusElement.className = 'timer-status playing';
                messageElement.textContent = 'Game started! Numbers are being called!';
                chooseNumberSection.style.display = 'none'; // Hide button when game starts
                
                gameStarted = true;
                gameActive = true;
                
                // Play start voice and begin auto-calling
                playStartVoice();
                setTimeout(() => {
                    startAutoCallNumbers(); // Start calling after voice
                }, 2000); // Wait for start voice to finish
            }
        }
        
        // Go to select card page to choose different number
        function goToSelectCard() {
            window.location.href = 'select-card.php?game=<?php echo $gameId; ?>';
        }
        
        // Start the timer countdown
        function startTimer() {
            if (timerInterval) {
                clearInterval(timerInterval);
            }
            timerInterval = setInterval(updateTimer, 1000);
            updateTimer(); // Update immediately
        }
        
        // Debug: Log initial state
        console.log('Game initializing...');
        console.log('Player card:', playerCard);
        console.log('Selected number:', <?php echo $selectedNumber ?: 'null'; ?>);
        console.log('Card source:', '<?php echo $cardSource ?? 'unknown'; ?>');
        console.log('Card price:', <?php echo $cardPrice ?: 'null'; ?>);
        console.log('Possible win:', <?php echo $possibleWin ?: 'null'; ?>);
        
        // Initialize available numbers (1-75) for random calling
        const selectedNumber = <?php echo $selectedNumber ?: 'null'; ?>;
        console.log('Creating available numbers array...');
        for (let i = 1; i <= 75; i++) {
            availableNumbers.push(i);
        }
        console.log('Available numbers created:', availableNumbers.length, 'numbers');
        
        // Remove already called numbers from available numbers
        <?php if (!empty($calledNumbers)): ?>
        <?php foreach ($calledNumbers as $num): ?>
        const idx<?php echo $num; ?> = availableNumbers.indexOf(<?php echo $num; ?>);
        if (idx<?php echo $num; ?> > -1) {
            availableNumbers.splice(idx<?php echo $num; ?>, 1);
            console.log('Removed called number <?php echo $num; ?> from available numbers');
        }
        <?php endforeach; ?>
        <?php endif; ?>
        
        console.log('Available numbers after removing called:', availableNumbers.length);
        
        // Shuffle array for random calling
        function shuffleArray(array) {
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
            return array;
        }
        
        // Get column letter for number
        function getColumnLetter(number) {
            if (number >= 1 && number <= 15) return 'B';
            if (number >= 16 && number <= 30) return 'I';
            if (number >= 31 && number <= 45) return 'N';
            if (number >= 46 && number <= 60) return 'G';
            if (number >= 61 && number <= 75) return 'O';
            return '';
        }
        
                
        // Load already called numbers from PHP
        <?php if (!empty($calledNumbers)): ?>
        <?php foreach ($calledNumbers as $num): ?>
        calledNumbers.add(<?php echo $num; ?>);
        ballsCalledCount++;
        console.log('Loading called number from PHP:', <?php echo $num; ?>);
        // Mark number button as RED in Good Luck section
        const btn<?php echo $num; ?> = document.getElementById('number-btn-<?php echo $num; ?>');
        if (btn<?php echo $num; ?>) {
            btn<?php echo $num; ?>.style.background = '#dc2626'; // Red color
            btn<?php echo $num; ?>.dataset.called = 'true';
            console.log('Marked button for number <?php echo $num; ?>');
        }
        // DON'T auto-mark the card - player must manually click
        console.log('Number <?php echo $num; ?> was called - player must manually mark on card');
        <?php endforeach; ?>
        <?php endif; ?>
        
        // Update initial display
        console.log('Updating initial display...');
        console.log('Balls called count:', ballsCalledCount);
        console.log('Called numbers set size:', calledNumbers.size);
        
        if (ballsCalledCount > 0) {
            const ballsCalledElement = document.getElementById('ballsCalled');
            if (ballsCalledElement) {
                ballsCalledElement.textContent = `${ballsCalledCount} Balls Called`;
                console.log('Updated balls called display to:', ballsCalledCount);
            }
            
            if (calledNumbers.size > 0) {
                const lastNumber = Array.from(calledNumbers).pop();
                const columnLetter = getColumnLetter(lastNumber);
                
                // Update desktop ball
                const ballElement = document.getElementById('currentBall');
                if (ballElement) {
                    ballElement.textContent = `${columnLetter}-${lastNumber}`;
                    console.log('Updated current ball to:', `${columnLetter}-${lastNumber}`);
                }
                
                // Update mobile ball display - separate letter and number
                const mobileBallLetter = document.getElementById('mobileBallLetter');
                const mobileBallNumber = document.getElementById('mobileBallNumber');
                if (mobileBallLetter) {
                    mobileBallLetter.textContent = columnLetter;
                    console.log('Updated mobile ball letter to:', columnLetter);
                }
                if (mobileBallNumber) {
                    mobileBallNumber.textContent = lastNumber;
                    console.log('Updated mobile ball number to:', lastNumber);
                }
                
                // Update mobile call count
                const mobileCallElement = document.getElementById('mobileCall');
                if (mobileCallElement) {
                    mobileCallElement.textContent = ballsCalledCount;
                }
            }
        } else {
            console.log('No called numbers to display');
        }
        
        // Shuffle available numbers for random calling
        shuffleArray(availableNumbers);
        console.log('Available numbers shuffled, remaining:', availableNumbers.length);
        
        

        

        // Call next random number
        function callNextNumber() {
            console.log('callNextNumber called, available numbers:', availableNumbers.length);
            
            if (availableNumbers.length === 0) {
                console.log('No more numbers available, stopping auto-call');
                clearInterval(autoCallInterval);
                return;
            }
            
            // Get next random number
            const number = availableNumbers.shift();
            console.log('Calling number:', number);

            if (calledNumbers.has(number)) {
                console.log('Number already called, skipping:', number);
                return; // Skip if already called
            }

            // Play voice for the number
            playNumberVoice(number);

            // Mark the number and update UI
            markCalledNumber(number);

            console.log('Number called:', number, '- Player must manually mark their card');
        }

        // Update called numbers display
        function updateCalledNumbersDisplay() {
            console.log('Updating called numbers display...');
            const displayElement = document.getElementById('calledNumbersList');
            if (!displayElement) {
                console.log('Called numbers display element not found!');
                return;
            }
            
            const sortedNumbers = Array.from(calledNumbers).sort((a, b) => a - b);
            console.log('Called numbers:', sortedNumbers);
            
            if (sortedNumbers.length === 0) {
                displayElement.innerHTML = '<span class="no-numbers-small">No numbers called yet</span>';
                console.log('No numbers to display');
            } else {
                const badgesHTML = sortedNumbers.map(number => {
                    const columnLetter = getColumnLetter(number);
                    return `<span class="called-number-badge">${columnLetter}-${number}</span>`;
                }).join('');
                displayElement.innerHTML = badgesHTML;
                console.log('Display updated with badges:', badgesHTML);
            }
        }

        // Mark a number as called and update the UI
        function markCalledNumber(number) {
            console.log('markCalledNumber called with:', number);
            console.log('Current calledNumbers before:', Array.from(calledNumbers));
            
            if (calledNumbers.has(number)) {
                console.log('Number', number, 'already in calledNumbers, skipping');
                return;
            }
            
            calledNumbers.add(number);
            console.log('Added number to calledNumbers:', Array.from(calledNumbers));
            
            currentBallNumber = number;
            ballsCalledCount++;

            // Update current ball display
            const ballElement = document.getElementById('currentBall');
            if (ballElement) {
                const columnLetter = getColumnLetter(number);
                ballElement.textContent = `${columnLetter}-${number}`;
                console.log('Updated ball display to:', `${columnLetter}-${number}`);
            }

            // Update balls called counter
            const ballsCalledElement = document.getElementById('ballsCalled');
            if (ballsCalledElement) {
                ballsCalledElement.textContent = `${ballsCalledCount} Balls Called`;
                console.log('Updated balls called count to:', ballsCalledCount);
            }

            // Update mobile UI
            updateMobileBall(number);

            // Update number button - color based on column (B=green, I=yellow, N=red, G=green, O=yellow)
            const numberBtn = document.getElementById(`number-btn-${number}`);
            if (numberBtn) {
                numberBtn.dataset.called = 'true';
                const columnLetter = getColumnLetter(number);
                let bgColor = '#dc2626'; // Default red
                
                // Set color based on column
                if (columnLetter === 'B' || columnLetter === 'G') {
                    bgColor = '#22c55e'; // Green
                } else if (columnLetter === 'I' || columnLetter === 'O') {
                    bgColor = '#f3c300'; // Yellow
                } else if (columnLetter === 'N') {
                    bgColor = '#ef4444'; // Red
                }
                
                numberBtn.style.background = bgColor;
                numberBtn.style.borderColor = bgColor;
                numberBtn.style.color = '#ffffff';
                numberBtn.style.fontWeight = 'bold';
                console.log('Updated number button for:', number, 'with color:', bgColor);
            }

            // Update the called numbers display
            updateCalledNumbersDisplay();

            console.log('Number', number, 'successfully marked and displayed');
        }

        // Manual card marking function - mark cells green when clicked
        function manuallyMarkCell(cellElement) {
            const number = parseInt(cellElement.dataset.number);
            
            console.log('Manual click on cell:', number);
            
            // Check if this number has been called
            const numberBtn = document.getElementById(`number-btn-${number}`);
            if (!numberBtn || numberBtn.dataset.called !== 'true') {
                console.log('Number', number, 'has not been called yet');
                return;
            }
            
            // Toggle the marked state with green color
            if (cellElement.classList.contains('manually-marked')) {
                cellElement.classList.remove('manually-marked');
                cellElement.style.background = ''; // Remove green background
                cellElement.style.color = ''; // Remove white text
                console.log('Unmarked number:', number);
            } else {
                cellElement.classList.add('manually-marked');
                cellElement.style.background = '#16a34a'; // Green background
                cellElement.style.color = 'white'; // White text
                console.log('Manually marked number:', number);
            }
        }

        // Add click listeners to all bingo cells
        function initializeCardClickListeners() {
            const bingoCells = document.querySelectorAll('.bingo-cell:not(.free)');
            console.log('Initializing click listeners for', bingoCells.length, 'cells');
            
            bingoCells.forEach(cell => {
                cell.addEventListener('click', function() {
                    console.log('Cell clicked:', this.dataset.number);
                    manuallyMarkCell(this);
                });
                
                // Add cursor pointer for clickable cells
                cell.style.cursor = 'pointer';
            });
        }

        // Check for bingo patterns
        function checkBingoPattern() {
            const patterns = [];
            
            // Build card grid for checking
            const grid = [];
            for (let row = 0; row < 5; row++) {
                grid[row] = [];
                for (let col = 0; col < 5; col++) {
                    const letter = ['B', 'I', 'N', 'G', 'O'][col];
                    const value = playerCard[letter][row];
                    const cellElement = document.querySelector(`[data-number="${value}"]`);
                    // Check if cell is marked (either called or manually marked)
                    const isMarked = value === 'FREE' || 
                                    (cellElement && cellElement.classList.contains('manually-marked'));
                    grid[row][col] = { value, isMarked, row, col };
                }
            }
            
            // Check rows
            for (let row = 0; row < 5; row++) {
                if (grid[row].every(cell => cell.isMarked)) {
                    patterns.push({ type: 'row', cells: grid[row], name: `Row ${row + 1}` });
                }
            }
            
            // Check columns
            for (let col = 0; col < 5; col++) {
                const column = grid.map(row => row[col]);
                if (column.every(cell => cell.isMarked)) {
                    patterns.push({ type: 'column', cells: column, name: `Column ${['B', 'I', 'N', 'G', 'O'][col]}` });
                }
            }
            
            // Check diagonals
            const diagonal1 = [grid[0][0], grid[1][1], grid[2][2], grid[3][3], grid[4][4]];
            if (diagonal1.every(cell => cell.isMarked)) {
                patterns.push({ type: 'diagonal', cells: diagonal1, name: 'Diagonal (Top-Left to Bottom-Right)' });
            }
            
            const diagonal2 = [grid[0][4], grid[1][3], grid[2][2], grid[3][1], grid[4][0]];
            if (diagonal2.every(cell => cell.isMarked)) {
                patterns.push({ type: 'diagonal', cells: diagonal2, name: 'Diagonal (Top-Right to Bottom-Left)' });
            }
            
            return patterns;
        }


        // Show bingo validation modal
        function showBingoModal(hasWon, patterns) {
            const modal = document.getElementById('bingoModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalSubtitle = document.getElementById('modalSubtitle');
            const modalResult = document.getElementById('modalResult');
            const modalIcon = document.getElementById('modalIcon');
            const modalResultText = document.getElementById('modalResultText');
            const modalResultDesc = document.getElementById('modalResultDesc');
            const modalFooter = document.getElementById('modalFooter');
            const modalGrid = document.getElementById('modalBingoGrid');
            
            // Populate modal card
            modalGrid.innerHTML = '';
            for (let row = 0; row < 5; row++) {
                for (let col = 0; col < 5; col++) {
                    const letter = ['B', 'I', 'N', 'G', 'O'][col];
                    const value = playerCard[letter][row];
                    const isCalled = value === 'FREE' || calledNumbers.has(parseInt(value));
                    const isWinning = hasWon && patterns.some(p => 
                        p.cells.some(c => c.row === row && c.col === col)
                    );
                    
                    const cell = document.createElement('div');
                    cell.className = 'modal-cell';
                    if (value === 'FREE') cell.classList.add('free');
                    if (isCalled) cell.classList.add('called');
                    if (isWinning) cell.classList.add('winning');
                    cell.textContent = value === 'FREE' ? 'F' : value;
                    modalGrid.appendChild(cell);
                }
            }
            
            // Stop number calling when user wins
            if (hasWon && patterns.length > 0) {
                // Stop auto-calling immediately
                if (autoCallInterval) {
                    clearInterval(autoCallInterval);
                    autoCallInterval = null;
                    gameActive = false;
                    console.log('🛑 Number calling stopped - Player won!');
                }
                
                // Play stop voice
                playStopVoice();
            }
            
            // Show result after delay
            setTimeout(() => {
                modalResult.style.display = 'block';
                
                if (hasWon) {
                    modalTitle.textContent = '🎉 BINGO! 🎉';
                    modalSubtitle.textContent = 'Congratulations! You Won!';
                    modalResult.className = 'modal-result win';
                    modalIcon.innerHTML = '🏆';
                    modalResultText.textContent = 'Winner!';
                    modalResultDesc.textContent = `Pattern: ${patterns[0].name} - You won <?php echo $possibleWin; ?> ETB (Exact Prize)!`;
                    
                    // Auto-claim ONLY the possible win amount (no 2x multiplier)
                    const prizeAmount = <?php echo $possibleWin; ?>; // Exact amount only
                    
                    fetch('config/game_manager.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `ajax_action=claim_win&game_id=<?php echo $gameId; ?>&user_id=<?php echo $currentUser['id']; ?>&prize_amount=${prizeAmount}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            console.log('✅ Prize claimed:', prizeAmount, 'ETB (exact amount)');
                            modalResultDesc.textContent = `Pattern: ${patterns[0].name} - Prize of ${prizeAmount} ETB claimed successfully!`;
                        } else {
                            console.error('❌ Failed to claim prize:', data.message);
                            modalResultDesc.textContent = `Pattern: ${patterns[0].name} - Error claiming prize. Please contact support.`;
                        }
                    })
                    .catch(error => {
                        console.error('❌ Error claiming prize:', error);
                    });
                    
                    modalFooter.innerHTML = `
                        <button class="modal-btn modal-btn-primary" onclick="goToNewGame()">
                            🎮 Play Again
                        </button>
                        <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
                            Close
                        </button>
                    `;
                } else {
                    modalTitle.textContent = '😔 No Bingo';
                    modalSubtitle.textContent = 'Better Luck Next Time!';
                    modalResult.className = 'modal-result lose';
                    modalIcon.innerHTML = '❌';
                    modalResultText.textContent = 'Not a Winner';
                    modalResultDesc.textContent = 'You need a complete row, column, or diagonal to win. Keep trying!';
                    
                    modalFooter.innerHTML = `
                        <button class="modal-btn modal-btn-primary" onclick="goToNewGame()">
                            🎮 Play Again
                        </button>
                        <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
                            Continue Playing
                        </button>
                    `;
                }
            }, 1000);
            
            modal.style.display = 'block';
        }


        // Close modal
        function closeModal() {
            document.getElementById('bingoModal').style.display = 'none';
        }


        // Save game history to database
        function saveGameHistory(gameStatus, hasWon, patterns) {
            const numbersCalledArray = Array.from(calledNumbers).sort((a, b) => a - b);
            const numbersCalledJson = JSON.stringify(numbersCalledArray);
            
            let winningPattern = null;
            let patternDetails = null;
            let markedNumbers = [];
            
            // Always get the marked numbers from the player's card (for admin pattern view)
            const cardCells = document.querySelectorAll('.bingo-cell.marked');
            markedNumbers = Array.from(cardCells).map(cell => parseInt(cell.dataset.number));
            
            if (hasWon && patterns.length > 0) {
                winningPattern = patterns[0].name;
                patternDetails = JSON.stringify(patterns[0]);
            }
            
            const bingoAchieved = hasWon ? 1 : 0;
            
            // Send AJAX request to save game history
            fetch('config/game_manager.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=save_game_history&game_id=<?php echo $gameId; ?>&user_id=<?php echo $currentUser['id']; ?>&card_id=<?php echo $cardId ?? ''; ?>&card_number=<?php echo $cardNumber ?? ''; ?>&numbers_called=${encodeURIComponent(numbersCalledJson)}&bingo_achieved=${bingoAchieved}&winning_pattern=${encodeURIComponent(winningPattern || '')}&pattern_details=${encodeURIComponent(patternDetails || '')}&marked_numbers=${encodeURIComponent(JSON.stringify(markedNumbers))}&game_status=${gameStatus}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Game history saved successfully');
                } else {
                    console.error('Failed to save game history:', data.message);
                }
            })
            .catch(error => {
                console.error('Error saving game history:', error);
            });
        }

        // Claim win - auto-claim without alerts
        function claimWin() {
            // Stop the auto-calling
            if (autoCallInterval) {
                clearInterval(autoCallInterval);
                autoCallInterval = null;
            }
            
            // Play stop voice when someone wins
            playStopVoice();
            
            // Save game history for win
            saveGameHistory('won', true, []);
            
            // Update user balance via AJAX
            const prizeAmount = <?php echo $possibleWin; ?>;
            
            fetch('config/game_manager.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=claim_win&game_id=<?php echo $gameId; ?>&user_id=<?php echo $currentUser['id']; ?>&prize_amount=${prizeAmount}` 
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message in modal and redirect
                    const modalResult = document.getElementById('modalResult');
                    const modalResultText = document.getElementById('modalResultText');
                    const modalResultDesc = document.getElementById('modalResultDesc');
                    const modalFooter = document.getElementById('modalFooter');
                    
                    modalResultText.textContent = 'Prize Claimed Successfully!';
                    modalResultDesc.textContent = `Congratulations! You won ${prizeAmount} ETB! Redirecting to new game...`;
                    modalFooter.innerHTML = `
                        <button class="modal-btn modal-btn-primary" onclick="goToNewGame()">
                            Start New Game
                        </button>
                    `;
                    
                    // Auto-redirect after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'betamount.php';
                    }, 3000);
                } else {
                    // Show error in modal
                    const modalResult = document.getElementById('modalResult');
                    const modalResultText = document.getElementById('modalResultText');
                    const modalResultDesc = document.getElementById('modalResultDesc');
                    
                    modalResultText.textContent = 'Error Claiming Prize';
                    modalResultDesc.textContent = data.message || 'Please contact support';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Show error in modal
                const modalResult = document.getElementById('modalResult');
                const modalResultText = document.getElementById('modalResultText');
                const modalResultDesc = document.getElementById('modalResultDesc');
                
                modalResultText.textContent = 'Connection Error';
                modalResultDesc.textContent = 'Failed to claim prize. Please try again.';
            });
        }
        
        // Go to new game
        function goToNewGame() {
            window.location.href = 'betamount.php';
        }


        // Call bingo
        function callBingo() {
            console.log('Bingo button clicked!');
            console.log('Balls called count:', ballsCalledCount);
            console.log('Called numbers:', Array.from(calledNumbers));
            console.log('Player card:', playerCard);
            
            if (ballsCalledCount < 5) {
                alert('Not enough numbers called yet! Wait for more numbers.');
                return;
            }
            
            // Check for bingo patterns
            console.log('Checking for bingo patterns...');
            const patterns = checkBingoPattern();
            console.log('Patterns found:', patterns);
            const hasWon = patterns.length > 0;
            console.log('Has won:', hasWon);
            
            // Save game history based on result
            if (hasWon) {
                saveGameHistory('won', true, patterns);
            } else {
                saveGameHistory('lost', false, patterns);
            }
            
            // Show modal with result
            showBingoModal(hasWon, patterns);
        }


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


        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bingoModal');
            if (event.target == modal) {
                closeModal();
            }
        }


        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'b' || event.key === 'B') {
                callBingo();
            }
            if (event.key === 's' || event.key === 'S') {
                toggleSound();
            }
            if (event.key === 'Escape') {
                closeModal();
            }
        });


        // Auto-call numbers when timer reaches zero
        function startAutoCallNumbers() {
            console.log('Starting automatic number calling...');
            
            // Start calling numbers every 3 seconds
            autoCallInterval = setInterval(function() {
                if (availableNumbers.length > 0) {
                    // Pick a random number
                    const randomIndex = Math.floor(Math.random() * availableNumbers.length);
                    const number = availableNumbers[randomIndex];
                    
                    // Remove from available numbers
                    availableNumbers.splice(randomIndex, 1);
                    
                    // Call the number (voice file and visual) - markCalledNumber will add to calledNumbers
                    playNumberVoice(number);
                    markCalledNumber(number);
                    
                    console.log('Auto-called number:', number);
                    
                    // Check if all numbers have been called
                    if (availableNumbers.length === 0) {
                        console.log('All numbers have been called - game over');
                        clearInterval(autoCallInterval);
                        autoCallInterval = null;
                        
                        // Save game history as completed without win
                        saveGameHistory('lost', false, []);
                        
                        // Show game over message
                        setTimeout(() => {
                            alert('Game Over! All numbers have been called. No winner this round.');
                            window.location.href = 'betamount.php';
                        }, 2000);
                    }
                } else {
                    // All numbers called, stop auto-calling
                    clearInterval(autoCallInterval);
                    autoCallInterval = null;
                    console.log('All numbers have been called!');
                }
            }, 3000); // Call every 3 seconds
        }

        // Prevent page refresh during number calling
        window.addEventListener('beforeunload', function(e) {
            if (gameActive && autoCallInterval) {
                e.preventDefault();
                e.returnValue = 'Numbers are being called! Are you sure you want to leave?';
                return e.returnValue;
            }
        });
        
        // Initialize game when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, initializing game...');
            initializeCardClickListeners(); // Initialize manual card marking
            
            // Load initial called numbers display
            updateCalledNumbersDisplay();
            
            // Start game immediately with voice
            console.log('🎮 Starting game automatically with voice...');
            gameStarted = true;
            gameActive = true;
            
            // Play start voice
            playStartVoice();
            
            // Start calling numbers after 2 seconds (wait for voice)
            setTimeout(() => {
                console.log('🎯 Starting automatic number calling...');
                startAutoCallNumbers();
            }, 2000);
        });

        // Start auto-calling numbers randomly
        function startAutoCall() {
            console.log('Starting auto-call...');
            console.log('Available numbers before shuffle:', availableNumbers.length);
            
            // Shuffle the available numbers
            shuffleArray(availableNumbers);
            console.log('Numbers shuffled, first 5:', availableNumbers.slice(0, 5));
            
            autoCallInterval = setInterval(() => {
                console.log('Auto-call interval triggered');
                if (availableNumbers.length > 0) {
                    callNextNumber();
                } else {
                    console.log('No more numbers, stopping auto-call');
                    clearInterval(autoCallInterval);
                }
            }, 3000); // Call every 3 seconds
        }


        // Start game after 2 seconds
        // Manual number clicking - no auto-calling
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Game loaded - manual clicking enabled');
            
            // Add click event listeners to all number buttons
            const numberButtons = document.querySelectorAll('.called-number-btn');
            numberButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const number = parseInt(this.textContent);
                    const isCalled = this.dataset.called === 'true';
                    
                    if (isCalled) {
                        // Mark the number if it's called
                        markNumberOnCard(number);
                    } else {
                        // Show message that number hasn't been called yet
                        showMessage('Number ' + number + ' has not been called yet!');
                    }
                });
            });
        });

        // Function to mark number on card
        function markNumberOnCard(number) {
            // Send AJAX request to mark the number
            fetch('config/mark_number.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `number=${number}&game_id=<?php echo $gameId; ?>&user_id=<?php echo $currentUser['id']; ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.is_winner) {
                        // User won!
                        showWinMessage();
                        setTimeout(() => {
                            window.location.href = 'betamount.php';
                        }, 5000);
                    } else {
                        // Update the card display
                        updateCardDisplay(data.marked_numbers);
                        showMessage('Number ' + number + ' marked successfully!');
                    }
                } else {
                    showMessage(data.message);
                }
            })
            .catch(error => {
                console.error('Error marking number:', error);
                showMessage('Failed to mark number. Please try again.');
            });
        }

        // Function to update card display
        function updateCardDisplay(markedNumbers) {
            // Update the visual display of marked numbers on the bingo card
            markedNumbers.forEach(number => {
                const cardCell = document.querySelector(`[data-number="${number}"]`);
                if (cardCell) {
                    cardCell.classList.add('marked');
                }
            });
        }

        // Function to show win message
        function showWinMessage() {
            const winDiv = document.createElement('div');
            winDiv.className = 'win-message';
            winDiv.innerHTML = `
                <div class="win-content">
                    <h2>🎉 BINGO! YOU WON! 🎉</h2>
                    <p>Congratulations! You've won the game!</p>
                    <p>Redirecting to bet amount page in 5 seconds...</p>
                </div>
            `;
            document.body.appendChild(winDiv);
        }

        // Function to show messages
        function showMessage(message) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'game-message';
            messageDiv.textContent = message;
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 3000);
        }

        // Add CSS for messages
        const messageStyles = document.createElement('style');
        messageStyles.textContent = `
            .win-message {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.9);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 10000;
            }
            
            .win-content {
                background: linear-gradient(135deg, #22c55e, #16a34a);
                color: white;
                padding: 40px;
                border-radius: 16px;
                text-align: center;
                max-width: 400px;
            }
            
            .win-content h2 {
                font-size: 32px;
                margin-bottom: 20px;
            }
            
            .win-content p {
                font-size: 18px;
                margin-bottom: 15px;
            }
            
            .game-message {
                position: fixed;
                top: 20px;
                right: 20px;
                background: rgba(23, 42, 69, 0.95);
                color: white;
                padding: 15px 20px;
                border-radius: 8px;
                border-left: 4px solid #22c55e;
                z-index: 9999;
                max-width: 300px;
            }
        `;
        document.head.appendChild(messageStyles);
    </script>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>
        
        <!-- Trophy -->
        <a href="leaderboard.php" class="mobile-nav-item" aria-label="Leaderboard">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>
        
        <!-- Game (Active) -->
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

    // Toggle Side Drawer
    function toggleDrawer() {
        const drawer = document.getElementById('sideDrawer');
        const overlay = document.getElementById('drawerOverlay');
        
        if (drawer && overlay) {
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
            
            // Prevent body scroll when drawer is open
            if (drawer.classList.contains('open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }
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
