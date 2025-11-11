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
                backdrop-filter: blur(10px);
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
                transition: all 0.3s ease;
                -webkit-tap-highlight-color: transparent;
            }

            .mobile-nav-item:hover {
                background: rgba(255, 255, 255, 0.1);
                border-color: var(--accent-green);
                transform: translateY(-2px);
            }

            .mobile-nav-item:active {
                transform: translateY(0);
                background: rgba(255, 255, 255, 0.15);
            }

            .mobile-nav-item.active {
                background: var(--accent-green);
                color: white;
                border-color: var(--accent-green);
                box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
            }

            .mobile-nav-icon {
                font-size: 18px;
                color: var(--text-primary);
                transition: color 0.3s ease;
            }

            .mobile-nav-item.active .mobile-nav-icon {
                color: white;
            }

            .mobile-nav-text {
                font-size: 11px;
                font-weight: 500;
                color: var(--text-primary);
                transition: color 0.3s ease;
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
                margin-top: 60px !important;
                margin-bottom: 80px !important;
                padding: 16px;
                flex-direction: column;
                gap: 16px;
            }

            /* Touch-friendly interactions */
            .called-number-btn {
                -webkit-tap-highlight-color: transparent;
                touch-action: manipulation;
            }

            .bingo-cell {
                -webkit-tap-highlight-color: transparent;
                touch-action: manipulation;
            }

            .bingo-btn {
                -webkit-tap-highlight-color: transparent;
                touch-action: manipulation;
            }

            .speaker-icon {
                -webkit-tap-highlight-color: transparent;
                touch-action: manipulation;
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

            .mobile-balance {
                padding: 6px 10px;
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
            }

            .bingo-cell {
                min-height: 40px;
                min-width: 40px;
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
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                <li><a href="leaderboard.php" class="nav-link">Leaderboard</a></li>
                <li><a href="#" class="nav-link">How To Play</a></li>
                <li><a href="#" class="nav-link">Referral Income</a></li>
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
                        <i class="fas fa-volume-up speaker-icon" onclick="toggleSound()" title="Toggle Sound"></i>
                        <i class="fas fa-play speaker-icon" onclick="callNextNumber()" title="Call Next Number" style="cursor: pointer; color: #22c55e;"></i>
                    </div>
                </div>
            </div>
        </div>


        <!-- Right Side Content -->
        <div class="right-content">
            <!-- Called Numbers Grid -->
            <div class="called-numbers-section">
                <h2 class="section-title">Good Luck !!!</h2>
                
                <!-- Game Timer Display -->
                <div class="game-timer-container">
                    <div class="timer-header">
                        <h3>Game Timer</h3>
                        <span class="timer-status <?php echo $gameTimerStatus === 'waiting' ? 'waiting' : 'playing'; ?>" id="timerStatus">
                            <?php echo $gameTimerStatus === 'waiting' ? 'Waiting to Start' : 'Game in Progress'; ?>
                        </span>
                    </div>
                    <div class="timer-display">
                        <div class="timer-circle <?php echo $remainingSeconds <= 10 ? 'danger' : ''; ?>" id="gameTimer">
                            <?php 
                            $minutes = floor($remainingSeconds / 60);
                            $seconds = $remainingSeconds % 60;
                            echo $minutes . ':' . str_pad($seconds, 2, '0', STR_PAD_LEFT); 
                            ?>
                        </div>
                        <div class="timer-info">
                            <p id="timerMessage">
                                <?php echo $remainingSeconds > 0 ? 'Game starts when timer reaches zero' : 'Game in progress - Numbers are being called!'; ?>
                            </p>
                            <div id="chooseNumberSection" style="display: <?php echo $remainingSeconds > 0 ? 'block' : 'none'; ?>; margin-top: 15px;">
                                <button class="choose-number-btn" onclick="goToSelectCard()">
                                    <i class="fas fa-redo"></i>
                                    Select Another Number
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
           
                <!-- Numbers Grid (Rows by Letter: B: 1-15, I: 16-30, N: 31-45, G: 46-60, O: 61-75) -->
                <style>
                /* Disable animations and transitions for called numbers and ball display */
                .called-number-btn, .ball-circle, .ball-number {
                    animation: none !important;
                    transition: none !important;
                }
                .called-number-btn { box-shadow: none !important; }
                .ball-number { text-shadow: none !important; }

                /* Auto shade called numbers */
                .called-number-btn[data-called="true"] {
                    background: #16a34a !important;
                    color: #ffffff !important;
                    border-color: #16a34a !important;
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
                    // B Row: Numbers 1-15
                    echo '<div class="number-row">';
                    echo '<div class="row-label">B</div>';
                    for ($i = 1; $i <= 15; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#16a34a' : '#1e3a5f';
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
                    
                    // I Row: Numbers 16-30
                    echo '<div class="number-row">';
                    echo '<div class="row-label">I</div>';
                    for ($i = 16; $i <= 30; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#16a34a' : '#1e3a5f';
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
                    
                    // N Row: Numbers 31-45
                    echo '<div class="number-row">';
                    echo '<div class="row-label">N</div>';
                    for ($i = 31; $i <= 45; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#16a34a' : '#1e3a5f';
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
                    
                    // G Row: Numbers 46-60
                    echo '<div class="number-row">';
                    echo '<div class="row-label">G</div>';
                    for ($i = 46; $i <= 60; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#16a34a' : '#1e3a5f';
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
                    
                    // O Row: Numbers 61-75
                    echo '<div class="number-row">';
                    echo '<div class="row-label">O</div>';
                    for ($i = 61; $i <= 75; $i++): 
                        $isCalled = in_array($i, $calledNumbers);
                        $bgColor = $isCalled ? '#a31f16ff' : '#1e3a5f';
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
        
        console.log('Game timer initialized:', gameTimer, 'seconds');
        console.log('Game started:', gameStarted);
        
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
                // Timer reached zero - start the game immediately
                console.log('🎯 Timer reached zero - starting game automatically NOW!');
                timerElement.textContent = '0:00';
                timerElement.classList.add('danger');
                
                statusElement.textContent = 'Game in Progress';
                statusElement.className = 'timer-status playing';
                messageElement.textContent = 'Game started! Numbers are being called!';
                chooseNumberSection.style.display = 'none'; // Hide button when game starts
                
                gameStarted = true;
                startAutoCallNumbers(); // Start calling immediately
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
        
        // Audio context for sound effects
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        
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
        
        // Amharic number conversion
        function getAmharicNumber(number) {
            const amharicNumbers = {
                0: 'ዜሮ', 1: 'አንድ', 2: 'ሁለት', 3: 'ሰላሳ', 4: 'አራት', 5: 'አምስት',
                6: 'ስድስት', 7: 'ሰባት', 8: 'ስምንት', 9: 'ዘጠኝ', 10: 'አስር',
                11: 'አስራ አንድ', 12: 'አስራ ሁለት', 13: 'አስራ ሰላሳ', 14: 'አስራ አራት', 15: 'አስራ አምስት',
                16: 'አስራ ስድስት', 17: 'አስራ ሰባት', 18: 'አስራ ስምንት', 19: 'አስራ ዘጠኝ', 20: 'ሃያ',
                21: 'ሃያ አንድ', 22: 'ሃያ ሁለት', 23: 'ሃያ ሰላሳ', 24: 'ሃያ አራት', 25: 'ሃያ አምስት',
                26: 'ሃያ ስድስት', 27: 'ሃያ ሰባት', 28: 'ሃያ ስምንት', 29: 'ሃያ ዘጠኝ', 30: 'ሰላሳ',
                31: 'ሰላሳ አንድ', 32: 'ሰላሳ ሁለት', 33: 'ሰላሳ ሰላሳ', 34: 'ሰላሳ አራት', 35: 'ሰላሳ አምስት',
                36: 'ሰላሳ ስድስት', 37: 'ሰላሳ ሰባት', 38: 'ሰላሳ ስምንት', 39: 'ሰላሳ ዘጠኝ', 40: 'አርባ',
                41: 'አርባ አንድ', 42: 'አርባ ሁለት', 43: 'አርባ ሰላሳ', 44: 'አርባ አራት', 45: 'አርባ አምስት',
                46: 'አርባ ስድስት', 47: 'አርባ ሰባት', 48: 'አርባ ስምንት', 49: 'አርባ ዘጠኝ', 50: 'ሃምሳ',
                51: 'ሃምሳ አንድ', 52: 'ሃምሳ ሁለት', 53: 'ሃምሳ ሰላሳ', 54: 'ሃምሳ አራት', 55: 'ሃምሳ አምስት',
                56: 'ሃምሳ ስድስት', 57: 'ሃምሳ ሰባት', 58: 'ሃምሳ ስምንት', 59: 'ሃምሳ ዘጠኝ', 60: 'ስልሳ',
                61: 'ስልሳ አንድ', 62: 'ስልሳ ሁለት', 63: 'ስልሳ ሰላሳ', 64: 'ስልሳ አራት', 65: 'ስልሳ አምስት',
                66: 'ስልሳ ስድስት', 67: 'ስልሳ ሰባት', 68: 'ስልሳ ስምንት', 69: 'ስልሳ ዘጠኝ', 70: 'ሰባ',
                71: 'ሰባ አንድ', 72: 'ሰባ ሁለት', 73: 'ሰባ ሰላሳ', 74: 'ሰባ አራት', 75: 'ሰባ አምስት'
            };
            
            return amharicNumbers[number] || number.toString();
        }
        
        // Voice call the number in Amharic
        function callNumberVoice(number) {
            if (!soundEnabled) return;
            
            // Cancel any previous speech
            window.speechSynthesis.cancel();
            
            const columnLetter = getColumnLetter(number);
            const amharicNumber = getAmharicNumber(number);
            const textToSpeak = `${columnLetter} ${amharicNumber}`;
            
            const utterance = new SpeechSynthesisUtterance(textToSpeak);
            
            // Configure voice settings for Amharic
            utterance.rate = 0.8; // Even slower for Amharic clarity
            utterance.pitch = 1.0;
            utterance.volume = 0.8;
            utterance.lang = 'am-ET'; // Amharic language code
            
            // Try to find Amharic voice
            const voices = window.speechSynthesis.getVoices();
            const amharicVoice = voices.find(voice => 
                voice.lang.includes('am') || 
                voice.name.includes('Amharic') ||
                voice.name.includes('Ethiopian')
            );
            
            // Fallback to English voice if Amharic not available
            const fallbackVoice = voices.find(voice => 
                voice.name.includes('English') && 
                (voice.name.includes('US') || voice.name.includes('UK'))
            );
            
            if (amharicVoice) {
                utterance.voice = amharicVoice;
            } else if (fallbackVoice) {
                utterance.voice = fallbackVoice;
                // If using English voice, speak the Amharic words as they are
                utterance.rate = 0.7; // Slower for Amharic words
            }
            
            // Speak the number
            window.speechSynthesis.speak(utterance);
            
            // Also play a short beep for emphasis
            playBeep();
        }
        
        // Play short beep for emphasis
        function playBeep() {
            if (!soundEnabled) return;
            
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 600;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.2);
        }
        
        // Load already called numbers from PHP
        <?php if (!empty($calledNumbers)): ?>
        <?php foreach ($calledNumbers as $num): ?>
        calledNumbers.add(<?php echo $num; ?>);
        ballsCalledCount++;
        console.log('Loading called number from PHP:', <?php echo $num; ?>);
        // Mark on card
        const cell<?php echo $num; ?> = document.getElementById('cell-<?php echo $num; ?>');
        if (cell<?php echo $num; ?>) {
            cell<?php echo $num; ?>.classList.add('called');
            console.log('Marked cell for number <?php echo $num; ?>');
        }
        // Mark number button
        const btn<?php echo $num; ?> = document.getElementById('number-btn-<?php echo $num; ?>');
        if (btn<?php echo $num; ?>) {
            btn<?php echo $num; ?>.style.background = '#16a34a';
            btn<?php echo $num; ?>.dataset.called = 'true';
            console.log('Marked button for number <?php echo $num; ?>');
        }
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
                const ballElement = document.getElementById('currentBall');
                if (ballElement) {
                    ballElement.textContent = `${columnLetter}-${lastNumber}`;
                    console.log('Updated current ball to:', `${columnLetter}-${lastNumber}`);
                }
            }
        } else {
            console.log('No called numbers to display');
        }
        
        // Shuffle available numbers for random calling
        shuffleArray(availableNumbers);
        console.log('Available numbers shuffled, remaining:', availableNumbers.length);
        
        // Ensure speech synthesis voices are loaded
        if (window.speechSynthesis.onvoiceschanged !== undefined) {
            window.speechSynthesis.onvoiceschanged = function() {
                // Voices are loaded
            };
        }
        
        // Load voices immediately if available
        window.speechSynthesis.getVoices();


        // Toggle sound
        function toggleSound() {
            soundEnabled = !soundEnabled;
            const speakerIcon = document.querySelector('.speaker-icon');
            speakerIcon.className = soundEnabled ? 'fas fa-volume-up speaker-icon' : 'fas fa-volume-mute speaker-icon';
        }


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

            // Voice call the number
            callNumberVoice(number);

            // Mark the number and update UI (no animations)
            markCalledNumber(number);

            // DON'T auto-mark the player's card - make it manually clickable (mind/ability game)
            // Players must click numbers on their own card to mark them
            console.log('Number called:', number, '- Player must manually mark their card');
        }

        // Mark a number as called and update the UI (no animations/transforms)
        function markCalledNumber(number) {
            if (calledNumbers.has(number)) return;
            calledNumbers.add(number);
            currentBallNumber = number;
            ballsCalledCount++;

            // Update current ball display
            const ballElement = document.getElementById('currentBall');
            if (ballElement) {
                const columnLetter = getColumnLetter(number);
                ballElement.textContent = `${columnLetter}-${number}`;
            }

            // Update balls called counter
            const ballsCalledElement = document.getElementById('ballsCalled');
            if (ballsCalledElement) {
                ballsCalledElement.textContent = `${ballsCalledCount} Balls Called`;
            }

            // Update number button
            const numberBtn = document.getElementById(`number-btn-${number}`);
            if (numberBtn) {
                numberBtn.dataset.called = 'true';
                numberBtn.style.background = '#16a34a';
                numberBtn.style.borderColor = '#16a34a';
                numberBtn.style.color = '#ffffff';
                numberBtn.style.fontWeight = 'bold';
            }

            // Mark the number on player's card visually (no scaling)
            const cardCell = document.querySelector(`[data-number="${number}"]`);
            if (cardCell) {
                cardCell.classList.add('called');
            }
        }

        // Manual card marking function (mind/ability game)
        function manuallyMarkCell(cellElement) {
            const number = parseInt(cellElement.dataset.number);
            
            // Check if this number has been called
            const numberBtn = document.getElementById(`number-btn-${number}`);
            if (!numberBtn || numberBtn.dataset.called !== 'true') {
                console.log('Number', number, 'has not been called yet');
                return;
            }
            
            // Toggle the marked state
            if (cellElement.classList.contains('manually-marked')) {
                cellElement.classList.remove('manually-marked');
                cellElement.style.background = '';
                console.log('Unmarked number:', number);
            } else {
                cellElement.classList.add('manually-marked');
                cellElement.style.background = '#16a34a';
                cellElement.style.color = 'white';
                console.log('Manually marked number:', number);
            }
        }

        // Add click listeners to all bingo cells
        function initializeCardClickListeners() {
            const bingoCells = document.querySelectorAll('.bingo-cell:not(.free)');
            bingoCells.forEach(cell => {
                cell.addEventListener('click', function() {
                    manuallyMarkCell(this);
                });
                cell.style.cursor = 'pointer';
                cell.title = 'Click to mark/unmark this number';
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
                    const isCalled = value === 'FREE' || calledNumbers.has(parseInt(value));
                    grid[row][col] = { value, isCalled, row, col };
                }
            }
            
            // Check rows
            for (let row = 0; row < 5; row++) {
                if (grid[row].every(cell => cell.isCalled)) {
                    patterns.push({ type: 'row', cells: grid[row], name: `Row ${row + 1}` });
                }
            }
            
            // Check columns
            for (let col = 0; col < 5; col++) {
                const column = grid.map(row => row[col]);
                if (column.every(cell => cell.isCalled)) {
                    patterns.push({ type: 'column', cells: column, name: `Column ${['B', 'I', 'N', 'G', 'O'][col]}` });
                }
            }
            
            // Check diagonals
            const diagonal1 = [grid[0][0], grid[1][1], grid[2][2], grid[3][3], grid[4][4]];
            if (diagonal1.every(cell => cell.isCalled)) {
                patterns.push({ type: 'diagonal', cells: diagonal1, name: 'Diagonal (Top-Left to Bottom-Right)' });
            }
            
            const diagonal2 = [grid[0][4], grid[1][3], grid[2][2], grid[3][1], grid[4][0]];
            if (diagonal2.every(cell => cell.isCalled)) {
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
            
            // Show result after delay
            setTimeout(() => {
                modalResult.style.display = 'block';
                
                if (hasWon) {
                    modalTitle.textContent = 'BINGO!';
                    modalSubtitle.textContent = 'Congratulations!';
                    modalResult.className = 'modal-result win';
                    modalIcon.innerHTML = '🎉';
                    modalResultText.textContent = 'You Won!';
                    modalResultDesc.textContent = `Pattern: ${patterns[0].name} - Prize: <?php echo $possibleWin; ?> ETB`;
                    
                    modalFooter.innerHTML = `
                        <button class="modal-btn modal-btn-primary" onclick="claimWin()">
                            Claim Prize
                        </button>
                        <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
                            Close
                        </button>
                    `;
                } else {
                    modalTitle.textContent = 'No Bingo Yet';
                    modalSubtitle.textContent = 'Keep Playing!';
                    modalResult.className = 'modal-result lose';
                    modalIcon.innerHTML = '😔';
                    modalResultText.textContent = 'Not a Winner';
                    modalResultDesc.textContent = 'You need a complete row, column, or diagonal to win.';
                    
                    modalFooter.innerHTML = `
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


        // Claim win
        function claimWin() {
            // Stop the auto-calling
            if (autoCallInterval) {
                clearInterval(autoCallInterval);
                autoCallInterval = null;
            }
            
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
                    alert(`Congratulations! You won ${prizeAmount} ETB! Prize credited to your account.`);
                    // Redirect to betamount.php with new game parameters
                    window.location.href = 'betamount.php';
                } else {
                    alert('Error processing win: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing win. Please contact support.');
            });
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
                    
                    // Add to called numbers
                    calledNumbers.add(number);
                    
                    // Call the number (voice and visual)
                    callNumberVoice(number);
                    markCalledNumber(number);
                    
                    console.log('Auto-called number:', number);
                } else {
                    // All numbers called, stop auto-calling
                    clearInterval(autoCallInterval);
                    console.log('All numbers have been called!');
                }
            }, 3000); // Call every 3 seconds
        }

        // Initialize timer when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, starting timer...');
            startTimer();
            initializeCardClickListeners(); // Initialize manual card marking
            
            // If game already started (timer was already zero), start auto-calling
            if (gameStarted) {
                console.log('Game already in progress, starting auto-call...');
                startAutoCallNumbers();
            }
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
