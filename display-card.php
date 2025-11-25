<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/game_functions.php';
require_once 'config/card_functions.php';
require_once 'config/timer_system.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get parameters from URL
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 1;
$cardPrice = isset($_GET['stake']) ? (int)$_GET['stake'] : 80;
$possibleWin = isset($_GET['possiblewin']) ? (int)$_GET['possiblewin'] : 88;
$selectedNumber = isset($_GET['number']) ? (int)$_GET['number'] : 0;
$cardId = isset($_GET['card_id']) ? (int)$_GET['card_id'] : 0;
$timeLimit = isset($_GET['time']) ? (int)$_GET['time'] : 45;

// Validate inputs
if ($gameId <= 0 || $selectedNumber <= 0 || $cardId <= 0) {
    echo "<h1>Error</h1><p>Invalid parameters.</p>";
    exit();
}

// Get game details
$game = getGameByIdWithTimer($gameId);
if (!$game) {
    echo "<h1>Error</h1><p>Game not found.</p>";
    exit();
}

// Get card details from database
$card = getCardById($cardId);
if (!$card || $card['game_id'] != $gameId || $card['selected_number'] != $selectedNumber) {
    echo "<h1>Error</h1><p>Card not found or invalid.</p>";
    exit();
}

// Parse grid JSON
$gridData = json_decode($card['grid_json'], true);
if (!$gridData) {
    echo "<h1>Error</h1><p>Invalid card data.</p>";
    exit();
}

// Save user selection to select_cards table for tracking
saveSelectedNumber($gameId, $currentUser['id'], $selectedNumber);

// Get timer data
$remainingSeconds = $timeLimit;
$gameStatus = $remainingSeconds > 0 ? 'waiting' : 'ready';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Your Card</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-grid: #e7edf4;
            --bg-button: #64748b;
            --bg-button-hover: #475569;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-button: #ffffff;
            --accent-green: #22c55e;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-card: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-button: 0 4px 16px rgba(0, 0, 0, 0.2);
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

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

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
            flex-direction: column;
            align-items: center;
            padding: 60px 40px;
        }

        .content-container {
            width: 100%;
            max-width: 1000px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Card Info Banner */
        .card-info-banner {
            background: var(--bg-button);
            color: var(--text-button);
            padding: 20px 32px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-button);
            width: 100%;
            max-width: 700px;
        }

        .banner-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-button);
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .selected-number {
            color: var(--accent-green);
            font-weight: 700;
            font-size: 24px;
        }

        .banner-center {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .countdown-display {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            font-weight: 600;
            color: var(--accent-red);
            padding: 8px 16px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 8px;
            min-width: 80px;
            text-align: center;
        }

        .banner-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-price {
            color: var(--accent-gold);
            font-weight: 600;
            font-size: 16px;
        }

        /* Bingo Card */
        .bingo-card-container {
            background: #f8fafc;
            border-radius: 16px;
            padding: 40px;
            box-shadow: var(--shadow-card);
            width: 100%;
            max-width: 600px;
            margin-bottom: 40px;
        }

        .bingo-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .bingo-header {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .bingo-letter {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: 700;
            font-size: 24px;
            border-radius: 8px;
            text-transform: uppercase;
        }

        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }

        .bingo-cell {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            font-weight: 600;
            font-size: 18px;
            color: #000000;
            transition: all 0.2s ease;
        }

        .bingo-cell:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: scale(1.05);
        }

        .bingo-cell.free {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            font-weight: 700;
            border-color: var(--accent-green);
        }

        .bingo-cell.highlighted {
            background: rgba(34, 197, 94, 0.1);
            border-color: var(--accent-green);
            color: var(--accent-green);
            font-weight: 700;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            width: 100%;
            max-width: 500px;
        }

        .action-btn {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }

        .action-btn:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }

        .action-btn.secondary {
            background: var(--bg-button);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }

        .action-btn.secondary:hover {
            background: var(--bg-button-hover);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            main {
                padding: 40px 20px;
            }
            
            .card-info-banner {
                padding: 16px 20px;
                font-size: 16px;
                margin-bottom: 30px;
                flex-direction: column;
                gap: 12px;
            }
            
            .banner-left,
            .banner-center,
            .banner-right {
                width: 100%;
                justify-content: center;
            }
            
            .bingo-card-container {
                padding: 20px;
            }
            
            .bingo-cell {
                padding: 12px;
                font-size: 16px;
            }
            
            .bingo-letter {
                padding: 12px;
                font-size: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 12px;
                max-width: 100%;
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

            <!-- Right Side Actions -->
            <div class="nav-actions">
                <!-- Balance Button -->
                <button class="balance-btn" onclick="goToWallet()">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Card Info Banner -->
            <div class="card-info-banner">
                <div class="banner-left">
                    <button class="back-btn" onclick="goBack()">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back</span>
                    </button>
                    <span>Selected Number:</span>
                    <span class="selected-number"><?php echo $selectedNumber; ?></span>
                </div>
                <div class="banner-center">
                    <div class="countdown-display" id="countdownTimer">
                        <?php echo floor($remainingSeconds / 60); ?>:<?php echo str_pad($remainingSeconds % 60, 2, '0', STR_PAD_LEFT); ?>
                    </div>
                </div>
                <div class="banner-right">
                    <span class="card-price">Stake: <?php echo $cardPrice; ?> ETB</span>
                </div>
            </div>

            <!-- Bingo Card -->
            <div class="bingo-card-container">
                <div class="bingo-card">
                    <div class="bingo-header">
                        <div class="bingo-letter">B</div>
                        <div class="bingo-letter">I</div>
                        <div class="bingo-letter">N</div>
                        <div class="bingo-letter">G</div>
                        <div class="bingo-letter">O</div>
                    </div>
                    <div class="bingo-grid" id="bingoGrid">
                        <?php
                        // Generate bingo card from database data
                        $columns = ['B', 'I', 'N', 'G', 'O'];
                        foreach ($columns as $colIndex => $column) {
                            if (isset($gridData[$column])) {
                                foreach ($gridData[$column] as $rowIndex => $number) {
                                    $cellClass = 'bingo-cell';
                                    if ($column === 'N' && $rowIndex === 2) {
                                        $cellClass .= ' free';
                                        $number = 'FREE';
                                    } elseif ($number == $selectedNumber) {
                                        $cellClass .= ' highlighted';
                                    }
                                    echo "<div class='$cellClass'>$number</div>";
                                }
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="action-btn secondary" onclick="goBack()">
                    <i class="fas fa-arrow-left"></i>
                    Back to Selection
                </button>
                <button class="action-btn" onclick="proceedToGame()">
                    <i class="fas fa-play"></i>
                    Start Game
                </button>
            </div>
        </div>
    </main>

    <script>
        // Countdown timer
        let timeLeft = <?php echo $remainingSeconds; ?>;
        const countdownElement = document.getElementById('countdownTimer');
        let timerExpired = false;
        let timerInterval = null;

        function updateCountdown() {
            if (timeLeft > 0) {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                timeLeft--;
            } else if (!timerExpired) {
                timerExpired = true;
                countdownElement.textContent = '0:00';
                countdownElement.style.color = '#ef4444';
                
                if (timerInterval) {
                    clearInterval(timerInterval);
                }
                
                // Auto redirect to game when timer expires
                setTimeout(() => {
                    proceedToGame();
                }, 1000);
            }
        }

        // Start timer
        if (timeLeft > 0) {
            updateCountdown();
            timerInterval = setInterval(updateCountdown, 1000);
        } else {
            countdownElement.textContent = '0:00';
            countdownElement.style.color = '#ef4444';
            timerExpired = true;
        }

        // Navigation functions
        function goBack() {
            window.location.href = 'select-card.php';
        }

        function goToWallet() {
            window.location.href = 'wallet.php';
        }

        function proceedToGame() {
            window.location.href = 'game.php?game=<?php echo $gameId; ?>&stake=<?php echo $cardPrice; ?>&possiblewin=<?php echo $possibleWin; ?>&selected=<?php echo $selectedNumber; ?>';
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                goBack();
            } else if (event.key === 'Enter') {
                proceedToGame();
            }
        });
    </script>
</body>
</html>
