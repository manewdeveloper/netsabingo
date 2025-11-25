<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get game history
$conn = getConnection();
$userId = $currentUser['id'];

$gameHistory = [];
$stmt = $conn->prepare("
    SELECT 
        gp.id,
        gp.position,
        gp.prize_amount,
        gp.joined_at,
        g.name as game_name,
        gr.status as round_status,
        gr.started_at,
        gr.completed_at
    FROM game_participants gp
    JOIN game_rounds gr ON gp.round_id = gr.id
    JOIN games g ON gr.game_id = g.id
    WHERE gp.user_id = ?
    ORDER BY gp.joined_at DESC
    LIMIT 50
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $gameHistory[] = $row;
}

// Get transaction history
$transactions = [];
$stmt = $conn->prepare("
    SELECT 
        t.id,
        t.type,
        t.amount,
        t.status,
        t.created_at,
        t.reference_code
    FROM transactions t
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC
    LIMIT 50
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - History</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
        }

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

        html, body {
            overflow-x: hidden;
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        html::-webkit-scrollbar, body::-webkit-scrollbar {
            display: none;
        }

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
        }
        
        .mobile-page-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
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
        }
        
        .mobile-profile-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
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
            color: #565d6d;
            text-decoration: none;
            font-size: 14px;
            font-weight: 400;
            gap: 8px;
            cursor: pointer;
            border: none;
            width: 100%;
            position: relative;
            transition: all 0.2s ease;
            background: transparent;
        }
        
        .drawer-menu-item:hover,
        .drawer-menu-item.active {
            font-weight: 700;
            color: #193ce6;
        }
        
        .drawer-menu-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #193ce6;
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

        main {
            margin-top: 64px;
            margin-bottom: 100px;
            padding: 20px 17px;
            background: #0a192f;
            min-height: calc(100vh - 164px);
        }

        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            background: #172a45;
            padding: 8px;
            border-radius: 12px;
        }

        .tab-btn {
            flex: 1;
            padding: 12px;
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .tab-btn.active {
            background: var(--accent-green);
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .history-card {
            background: #172a45;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .history-title {
            font-size: 16px;
            font-weight: 600;
            color: white;
        }

        .history-badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-win {
            background: rgba(34, 197, 94, 0.1);
            color: var(--accent-green);
        }

        .badge-loss {
            background: rgba(239, 68, 68, 0.1);
            color: var(--accent-red);
        }

        .badge-pending {
            background: rgba(251, 191, 36, 0.1);
            color: var(--accent-gold);
        }

        .badge-completed {
            background: rgba(59, 130, 246, 0.1);
            color: var(--accent-blue);
        }

        .history-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .history-info {
            font-size: 12px;
            color: var(--text-muted);
        }

        .history-amount {
            font-size: 18px;
            font-weight: 700;
        }

        .amount-positive {
            color: var(--accent-green);
        }

        .amount-negative {
            color: var(--accent-red);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            font-size: 64px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }

        .empty-text {
            font-size: 16px;
            color: var(--text-muted);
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
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-page-title">History</div>
        </div>
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="window.location.href='profile-new.php'">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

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
        <a href="history-new.php" class="drawer-menu-item active">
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

    <main>
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('games')">Game History</button>
            <button class="tab-btn" onclick="switchTab('transactions')">Transactions</button>
        </div>

        <div id="games-tab" class="tab-content active">
            <?php if (count($gameHistory) > 0): ?>
                <?php foreach ($gameHistory as $game): ?>
                    <div class="history-card">
                        <div class="history-header">
                            <div class="history-title"><?php echo htmlspecialchars($game['game_name']); ?></div>
                            <div class="history-badge <?php echo $game['position'] == 1 ? 'badge-win' : 'badge-loss'; ?>">
                                <?php echo $game['position'] == 1 ? 'Won' : 'Position #' . $game['position']; ?>
                            </div>
                        </div>
                        <div class="history-details">
                            <div class="history-info">
                                <?php echo date('M d, Y - g:i A', strtotime($game['joined_at'])); ?>
                            </div>
                            <div class="history-amount <?php echo $game['prize_amount'] > 0 ? 'amount-positive' : 'amount-negative'; ?>">
                                <?php echo $game['prize_amount'] > 0 ? '+' : ''; ?><?php echo number_format($game['prize_amount'], 2); ?> ETB
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-gamepad"></i></div>
                    <div class="empty-text">No game history yet</div>
                </div>
            <?php endif; ?>
        </div>

        <div id="transactions-tab" class="tab-content">
            <?php if (count($transactions) > 0): ?>
                <?php foreach ($transactions as $transaction): ?>
                    <div class="history-card">
                        <div class="history-header">
                            <div class="history-title"><?php echo ucfirst($transaction['type']); ?></div>
                            <div class="history-badge badge-<?php echo $transaction['status']; ?>">
                                <?php echo ucfirst($transaction['status']); ?>
                            </div>
                        </div>
                        <div class="history-details">
                            <div class="history-info">
                                <?php echo date('M d, Y - g:i A', strtotime($transaction['created_at'])); ?><br>
                                <small><?php echo $transaction['reference_code']; ?></small>
                            </div>
                            <div class="history-amount <?php echo in_array($transaction['type'], ['deposit', 'win']) ? 'amount-positive' : 'amount-negative'; ?>">
                                <?php echo in_array($transaction['type'], ['deposit', 'win']) ? '+' : '-'; ?><?php echo number_format($transaction['amount'], 2); ?> ETB
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-receipt"></i></div>
                    <div class="empty-text">No transactions yet</div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <nav class="mobile-bottom-nav">
        <a href="home.php" class="mobile-nav-item">
            <i class="fas fa-home mobile-nav-icon"></i>
        </a>
        <a href="leaderboard.php" class="mobile-nav-item">
            <i class="fas fa-trophy mobile-nav-icon"></i>
        </a>
        <a href="betamount.php" class="mobile-nav-item">
            <i class="fas fa-chart-line mobile-nav-icon"></i>
        </a>
        <a href="referral-new.php" class="mobile-nav-item">
            <i class="fas fa-gift mobile-nav-icon"></i>
        </a>
        <a href="contact.php" class="mobile-nav-item">
            <i class="fas fa-phone mobile-nav-icon"></i>
        </a>
    </nav>

    <script>
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
            document.body.style.overflow = drawer.classList.contains('open') ? 'hidden' : '';
        }

        function toggleLanguage() {
            console.log('Language toggle');
        }

        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
