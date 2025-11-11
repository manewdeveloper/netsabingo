<?php
require_once 'config/database.php';
require_once 'config/game_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get game and card data from URL parameters
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 1;
$cardNumber = isset($_GET['card']) ? (int)$_GET['card'] : 35;
$cardPrice = isset($_GET['stake']) ? (int)$_GET['stake'] : 10;
$possibleWin = isset($_GET['possiblewin']) ? (int)$_GET['possiblewin'] : 18;

// Get game details and timer settings
$game = getGameByIdWithTimer($gameId);
$gameTimerSettings = getGameTimerSettings();

// Get user's selected number from database
$userSelectedNumber = getUserSelectedNumber($gameId, $currentUser['id']);

// Get user's confirmed card
$userCard = getUserCard($gameId, $currentUser['id']);

// Get user wallet balance
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Check if user has enough balance for the bet
$canAffordBet = $balance >= $cardPrice;

// Calculate remaining time based on first player join time (same logic as select-card.php)
$remainingSeconds = 50; // Default countdown time
if ($game && isset($game['first_player_joined']) && $game['first_player_joined']) {
    $joinTime = new DateTime($game['first_player_joined']);
    $currentTime = new DateTime();
    $elapsedSeconds = $currentTime->getTimestamp() - $joinTime->getTimestamp();
    $remainingSeconds = max(0, 50 - $elapsedSeconds);
} else {
    // If no first_player_joined time, set it now and start timer
    if ($game) {
        try {
            $pdo = getPDOConnection();
            $sql = "UPDATE games SET first_player_joined = NOW() WHERE id = ? AND first_player_joined IS NULL";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId]);
        } catch (Exception $e) {
            error_log("Error setting first_player_joined: " . $e->getMessage());
        }
    }
}

// If no selected number found, get from session as fallback
if (!$userSelectedNumber && isset($_SESSION['selected_number'])) {
    $userSelectedNumber = $_SESSION['selected_number'];
}

// If no card found, generate one
if (!$userCard && $userSelectedNumber) {
    $cardData = generateBingoCard($gameId, $currentUser['id'], $userSelectedNumber);
} elseif ($userCard) {
    $cardData = json_decode($userCard['grid_json'], true);
} else {
    // Fallback card generation
    $cardData = generateBingoCardFromSelected($userSelectedNumber);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Confirm Your Cards</title>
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
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --text-cell: #1a202c;
            --accent-green: #22c55e;
            --accent-orange: #f3c300;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --bingo-b: #22c55e;
            --bingo-i: #f3c300;
            --bingo-n: #ef4444;
            --bingo-g: #22c55e;
            --bingo-o: #ef4444;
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

        /* Header Navigation */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(10, 25, 47, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            z-index: 1000;
            padding: 20px 0;
        }

        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo-circle {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            color: white;
            box-shadow: 0 0 20px rgba(34, 197, 94, 0.3);
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            gap: 40px;
            list-style: none;
        }

        .nav-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            transition: color 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--text-secondary);
        }

        .nav-link.active {
            text-decoration: underline;
            text-decoration-color: var(--accent-green);
            text-underline-offset: 8px;
        }

        /* Right Side Actions */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        /* Language Selector */
        .lang-selector {
            background: transparent;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lang-selector:hover {
            border-color: var(--text-secondary);
            color: var(--text-secondary);
        }

        /* User Profile */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: transparent;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-btn:hover {
            border-color: var(--text-secondary);
            color: var(--text-secondary);
        }

        .user-avatar {
            width: 24px;
            height: 24px;
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: white;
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
            margin-top: 80px;
            min-height: calc(100vh - 80px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }

        .content-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
            width: 100%;
            max-width: 500px;
        }

        /* Digital Timer */
        .timer-display {
            font-family: 'Courier New', monospace;
            font-size: 64px;
            font-weight: 700;
            color: var(--accent-green);
            text-align: center;
            letter-spacing: 8px;
            text-shadow: 0 0 20px rgba(34, 197, 94, 0.5);
            animation: pulse-green 2s infinite;
        }

        @keyframes pulse-green {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        /* Card Price Button */
        .card-price-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-button);
        }

        .card-price-btn:hover {
            background: #2a4158;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        /* Selected Number Display */
        .selected-number-display {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(22, 163, 74, 0.1));
            border: 2px solid var(--accent-green);
            border-radius: 12px;
            padding: 16px 24px;
            text-align: center;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.2);
        }

        .selected-label {
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .selected-value {
            color: var(--accent-green);
            font-size: 28px;
            font-weight: 700;
            text-shadow: 0 0 10px rgba(34, 197, 94, 0.5);
        }

        /* Bingo Card */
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

        /* Bingo Grid - Vertical Layout */
        .bingo-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            background: var(--bg-secondary);
            padding: 16px;
            border-radius: 12px;
        }

        .bingo-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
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

        .bingo-cell.selected {
            background: var(--accent-green);
            color: white;
            font-weight: 700;
            border-color: var(--accent-green);
            box-shadow: 0 0 15px rgba(34, 197, 94, 0.5);
            transform: scale(1.05);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            width: 100%;
            max-width: 400px;
        }

        .action-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: none;
            padding: 16px 32px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            box-shadow: var(--shadow-button);
        }

        .action-btn:hover {
            background: #2a4158;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .action-btn.confirm {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: white;
        }

        .action-btn.confirm:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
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
            
            .timer-display {
                font-size: 48px;
                letter-spacing: 4px;
            }
            
            .bingo-card {
                padding: 20px;
            }
            
            .bingo-letter {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .bingo-cell {
                height: 50px;
                font-size: 16px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 12px;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            .timer-display {
                font-size: 36px;
                letter-spacing: 2px;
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
        }

        /* Accessibility */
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
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="#" class="nav-link">Leaderboard</a></li>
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
                        <a href="#" class="profile-menu-item">Wallet</a>
                        <a href="#" class="profile-menu-item">Profile</a>
                        <a href="#" class="profile-menu-item">History</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Digital Timer -->
            <div class="timer-display" id="timer">
                <?php echo floor($remainingSeconds / 60); ?>:<?php echo str_pad($remainingSeconds % 60, 2, '0', STR_PAD_LEFT); ?>
            </div>

            <!-- Card Price Button -->
            <button class="card-price-btn">
                <?php echo $cardPrice; ?> Birr Per Card
            </button>

            <!-- Selected Number Display -->
            <div class="selected-number-display" id="selectedNumberDisplay">
                <div class="selected-label">Your Selected Number:</div>
                <div class="selected-value" id="selectedValue">-</div>
            </div>

            <!-- Bingo Card -->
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

                <!-- Bingo Grid - Vertical Layout -->
                <div class="bingo-grid">
                    <?php for ($row = 0; $row < 5; $row++): ?>
                        <div class="bingo-row">
                            <div class="bingo-cell">
                                <?php echo $cardData['B'][$row]; ?>
                            </div>
                            <div class="bingo-cell <?php echo $cardData['I'][$row] === 'FREE' ? 'free' : ''; ?>">
                                <?php echo $cardData['I'][$row]; ?>
                            </div>
                            <div class="bingo-cell <?php echo $cardData['N'][$row] === 'FREE' ? 'free' : ''; ?>">
                                <?php echo $cardData['N'][$row] === 'FREE' ? 'F' : $cardData['N'][$row]; ?>
                            </div>
                            <div class="bingo-cell">
                                <?php echo $cardData['G'][$row]; ?>
                            </div>
                            <div class="bingo-cell">
                                <?php echo $cardData['O'][$row]; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="action-btn back" onclick="goBack()">
                    <i class="fas fa-arrow-left"></i>
                    Go Back
                </button>
                <?php if ($canAffordBet): ?>
                    <button class="action-btn confirm" onclick="confirmCards()" id="confirmBtn">
                        <i class="fas fa-check"></i>
                        Confirm Cards
                    </button>
                <?php else: ?>
                    <button class="action-btn confirm" disabled id="confirmBtn" title="Insufficient balance. You need <?php echo $cardPrice; ?> ETB to confirm.">
                        <i class="fas fa-times"></i>
                        Insufficient Balance (<?php echo $cardPrice; ?> ETB required)
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Get selected number from sessionStorage
        let selectedNumber = null;
        try {
            const selectedNumbers = JSON.parse(sessionStorage.getItem('selectedNumbers') || '[]');
            selectedNumber = selectedNumbers.length > 0 ? selectedNumbers[0] : null;
        } catch (e) {
            selectedNumber = null;
        }

        // Generate bingo card excluding selected number
        function generateBingoCardWithSelected() {
            // Generate card using random numbers, excluding selected number
            const cardData = {
                'B': generateColumn([], 0, 15),
                'I': generateColumn([], 16, 30),
                'N': generateNColumn([]),
                'G': generateColumn([], 46, 60),
                'O': generateColumn([], 61, 75)
            };
            
            return cardData;
        }

        function generateColumn(selected, min, max) {
            let column = selected.slice(0, 5);
            while (column.length < 5) {
                const num = Math.floor(Math.random() * (max - min + 1)) + min;
                if (!column.includes(num) && num !== selectedNumber) {
                    column.push(num);
                }
            }
            return column.sort((a, b) => a - b);
        }

        function generateNColumn(selected) {
            let column = selected.slice(0, 4);
            while (column.length < 4) {
                const num = Math.floor(Math.random() * 15) + 31;
                if (!column.includes(num) && num !== selectedNumber) {
                    column.push(num);
                }
            }
            column.sort((a, b) => a - b);
            column.splice(2, 0, 'FREE'); // Insert FREE in center
            return column;
        }

        // Update bingo grid with generated numbers - Vertical Layout
        function updateBingoGrid() {
            const cardData = generateBingoCardWithSelected();
            const grid = document.querySelector('.bingo-grid');
            grid.innerHTML = '';
            
            // Create 5 rows, each containing B, I, N, G, O values
            for (let row = 0; row < 5; row++) {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'bingo-row';
                
                // Add cells for each column in this row
                const columns = ['B', 'I', 'N', 'G', 'O'];
                columns.forEach(letter => {
                    const value = cardData[letter][row];
                    const cell = document.createElement('div');
                    cell.className = 'bingo-cell' + (value === 'FREE' ? ' free' : '');
                    
                    // No highlighting since selected number is excluded from card
                    cell.textContent = value === 'FREE' ? 'F' : value;
                    cell.dataset.number = value;
                    rowDiv.appendChild(cell);
                });
                
                grid.appendChild(rowDiv);
            }
        }

        // Sync timer with server
        function syncTimerWithServer() {
            fetch('config/game_manager.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=get_timer&game_id=<?php echo $gameId; ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.time_remaining >= 0) {
                    timeLeft = data.time_remaining;
                    updateTimer();
                }
            })
            .catch(error => {
                console.error('Error syncing timer:', error);
            });
        }

        // Timer countdown with PHP initial value
        let timeLeft = <?php echo $remainingSeconds; ?>;
        const timerElement = document.getElementById('timer');
        const userBalance = <?php echo $balance; ?>;
        const cardPrice = <?php echo $cardPrice; ?>;
        let timerExpired = false;

        function updateTimer() {
            if (timeLeft > 0) {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                timeLeft--;
            } else if (!timerExpired) {
                // Timer just reached zero
                timerExpired = true;
                timerElement.textContent = '0:00';
                timerElement.style.color = '#ef4444';
                
                // Disable confirm button when timer expires
                const confirmBtn = document.getElementById('confirmBtn');
                if (confirmBtn) {
                    confirmBtn.disabled = true;
                    confirmBtn.innerHTML = '<i class="fas fa-clock"></i> Time Expired';
                }
                
                // NO AUTO-REDIRECT - user must manually confirm
                // Just show a message that time has expired
                console.log('Timer expired - manual confirmation required');
            }
        }

        // Initial display
        if (timeLeft <= 0) {
            // If time is 0 on load, show 0:50 and sync with server
            timerElement.textContent = '0:50';
            syncTimerWithServer();
        }

        // Start timer and sync every 5 seconds
        setInterval(updateTimer, 1000);
        setInterval(syncTimerWithServer, 5000);

        // Confirm Cards function with balance and time checking
        function confirmCards() {
            // Check balance
            if (userBalance < cardPrice) {
                // Show alert for insufficient balance
                alert('Insufficient balance! You need ' + cardPrice + ' ETB to confirm.');
                return;
            }
            
            // Check if time has expired
            if (timeLeft <= 0) {
                // Show alert for expired time
                alert('Time has expired! Please join a new game.');
                return;
            }
            
            // Check if user has selected a number
            if (!selectedNumber) {
                // Show alert for no selection
                alert('Please select a number first!');
                return;
            }
            
            // All checks passed, show confirmation and process payment
            if (confirm('Confirm your cards and proceed to the game? This will deduct ' + cardPrice + ' ETB from your balance.')) {
                // Disable button and show loading
                const confirmBtn = document.getElementById('confirmBtn');
                const originalContent = confirmBtn.innerHTML;
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                // Process the payment via AJAX
                fetch('config/game_manager.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `ajax_action=confirm_payment&game_id=<?php echo $gameId; ?>&user_id=<?php echo $currentUser['id']; ?>&amount=${cardPrice}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Payment successful, redirect to game
                        window.location.href = `game.php?game=<?php echo $gameId; ?>&stake=<?php echo $cardPrice; ?>&possiblewin=<?php echo $possibleWin; ?>&selected=<?php echo $userSelectedNumber; ?>`;
                    } else {
                        // Payment failed, restore button and show error
                        confirmBtn.disabled = false;
                        confirmBtn.innerHTML = originalContent;
                        alert('Payment failed: ' + (data.message || 'Please try again.'));
                    }
                })
                .catch(error => {
                    console.error('Payment error:', error);
                    // Restore button on error
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = originalContent;
                    alert('Connection error. Please try again.');
                });
            }
        }

        // Go Back function
        function goBack() {
            window.location.href = 'select-card.php';
        }

        // Initialize card on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Display selected number from database
            const selectedValueElement = document.getElementById('selectedValue');
            const dbSelectedNumber = <?php echo $userSelectedNumber ?: 'null'; ?>;
            
            if (dbSelectedNumber) {
                selectedNumber = dbSelectedNumber;
                selectedValueElement.textContent = selectedNumber;
            } else {
                // Fallback to session storage
                const storedNumbers = sessionStorage.getItem('selectedNumbers');
                if (storedNumbers) {
                    const numbers = JSON.parse(storedNumbers);
                    selectedNumber = numbers[0];
                    selectedValueElement.textContent = selectedNumber;
                } else {
                    selectedValueElement.textContent = '-';
                }
            }
            
            // Generate and display bingo card
            updateBingoGrid();
        });
        // Toast Notification
        function showToast(message, type = 'info') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            
            toast.className = 'toast ' + type;
            toastMessage.textContent = message;
            toast.classList.add('show');
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Profile Dropdown
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Language Toggle
        function toggleLanguage() {
            const langElement = document.getElementById('currentLang');
            langElement.textContent = langElement.textContent === 'ENG' ? 'Amh' : 'ENG';
        }

        // Theme Toggle (simplified for demo)
        document.getElementById('themeToggle').addEventListener('change', function() {
            if (this.checked) {
                document.body.style.filter = 'brightness(1.2)';
            } else {
                document.body.style.filter = 'brightness(1)';
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (!profileDropdown.contains(event.target)) {
                document.getElementById('profileMenu').style.display = 'none';
            }
        });

        // Keyboard Navigation
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                goBack();
            }
        });

        // Accessibility: Announce countdown changes
        if ('speechSynthesis' in window) {
            const originalCountdown = updateCountdown;
            updateCountdown = function() {
                originalCountdown();
                if (totalSeconds <= 10 && totalSeconds > 0) {
                    const utterance = new SpeechSynthesisUtterance(`Round starting in ${totalSeconds} seconds`);
                    utterance.rate = 1.2;
                    speechSynthesis.speak(utterance);
                }
            };
        }
    </script>
</body>
</html>
