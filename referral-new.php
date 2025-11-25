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

// Generate referral code if not exists
$conn = getConnection();
$userId = $currentUser['id'];

$referralCode = '';
$stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $referralCode = $row['referral_code'];
    
    // Generate if doesn't exist
    if (empty($referralCode)) {
        $referralCode = 'REF' . strtoupper(substr(md5($userId . time()), 0, 8));
        $updateStmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
        $updateStmt->bind_param("si", $referralCode, $userId);
        $updateStmt->execute();
    }
}

// Get referral stats
$totalReferrals = 0;
$activeReferrals = 0;
$totalEarnings = 0.00;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $totalReferrals = $row['total'];
}

$stmt = $conn->prepare("SELECT COUNT(*) as active FROM users WHERE referred_by = ? AND status = 'active'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $activeReferrals = $row['active'];
}

$stmt = $conn->prepare("SELECT SUM(amount) as earnings FROM transactions WHERE user_id = ? AND type = 'referral_bonus' AND status = 'completed'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $totalEarnings = $row['earnings'] ?? 0.00;
}

// Get referred users
$referredUsers = [];
$stmt = $conn->prepare("
    SELECT 
        u.username,
        u.created_at,
        u.status,
        COUNT(gp.id) as games_played
    FROM users u
    LEFT JOIN game_participants gp ON u.id = gp.user_id
    WHERE u.referred_by = ?
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT 20
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $referredUsers[] = $row;
}

$referralLink = 'https://netsabingo.com/register?ref=' . $referralCode;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Referrals</title>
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

        .referral-banner {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .banner-icon {
            font-size: 48px;
            color: white;
            margin-bottom: 12px;
        }

        .banner-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin-bottom: 8px;
        }

        .banner-text {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #172a45;
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--accent-green);
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .referral-link-card {
            background: #172a45;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin-bottom: 16px;
        }

        .link-container {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }

        .link-input {
            flex: 1;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: white;
            font-size: 14px;
        }

        .copy-btn {
            padding: 12px 20px;
            background: var(--accent-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .copy-btn:hover {
            background: #1b9c4a;
        }

        .share-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .share-btn {
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .share-whatsapp {
            background: #25D366;
            color: white;
        }

        .share-telegram {
            background: #0088cc;
            color: white;
        }

        .share-facebook {
            background: #1877f2;
            color: white;
        }

        .share-twitter {
            background: #1DA1F2;
            color: white;
        }

        .referrals-list {
            background: #172a45;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .referral-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .referral-item:last-child {
            border-bottom: none;
        }

        .referral-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: white;
            margin-bottom: 4px;
        }

        .referral-info p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .referral-badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-active {
            background: rgba(34, 197, 94, 0.1);
            color: var(--accent-green);
        }

        .badge-inactive {
            background: rgba(100, 116, 139, 0.1);
            color: var(--text-muted);
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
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

        .toast {
            position: fixed;
            bottom: 120px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--accent-green);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 9999;
        }

        .toast.show {
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-page-title">Referrals</div>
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
        <a href="history-new.php" class="drawer-menu-item">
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
        <div class="referral-banner">
            <div class="banner-icon"><i class="fas fa-gift"></i></div>
            <div class="banner-title">Earn with Referrals!</div>
            <div class="banner-text">Invite friends and earn 10% of their deposits</div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalReferrals; ?></div>
                <div class="stat-label">Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $activeReferrals; ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($totalEarnings, 0); ?></div>
                <div class="stat-label">Earned</div>
            </div>
        </div>

        <div class="referral-link-card">
            <h3 class="section-title">Your Referral Link</h3>
            <div class="link-container">
                <input type="text" class="link-input" id="referralLink" value="<?php echo $referralLink; ?>" readonly>
                <button class="copy-btn" onclick="copyLink()">
                    <i class="fas fa-copy"></i> Copy
                </button>
            </div>
            <div class="share-buttons">
                <button class="share-btn share-whatsapp" onclick="shareWhatsApp()">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </button>
                <button class="share-btn share-telegram" onclick="shareTelegram()">
                    <i class="fab fa-telegram"></i> Telegram
                </button>
                <button class="share-btn share-facebook" onclick="shareFacebook()">
                    <i class="fab fa-facebook"></i> Facebook
                </button>
                <button class="share-btn share-twitter" onclick="shareTwitter()">
                    <i class="fab fa-twitter"></i> Twitter
                </button>
            </div>
        </div>

        <div class="referrals-list">
            <h3 class="section-title">Your Referrals</h3>
            <?php if (count($referredUsers) > 0): ?>
                <?php foreach ($referredUsers as $user): ?>
                    <div class="referral-item">
                        <div class="referral-info">
                            <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                            <p>Joined: <?php echo date('M d, Y', strtotime($user['created_at'])); ?> • <?php echo $user['games_played']; ?> games</p>
                        </div>
                        <div class="referral-badge badge-<?php echo $user['status']; ?>">
                            <?php echo ucfirst($user['status']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-users"></i></div>
                    <div class="empty-text">No referrals yet. Start sharing!</div>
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
        <a href="referral-new.php" class="mobile-nav-item active">
            <i class="fas fa-gift mobile-nav-icon"></i>
        </a>
        <a href="contact.php" class="mobile-nav-item">
            <i class="fas fa-phone mobile-nav-icon"></i>
        </a>
    </nav>

    <div class="toast" id="toast">Link copied to clipboard!</div>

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

        function copyLink() {
            const linkInput = document.getElementById('referralLink');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999);
            document.execCommand('copy');
            showToast();
        }

        function showToast() {
            const toast = document.getElementById('toast');
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 2000);
        }

        function shareWhatsApp() {
            const text = encodeURIComponent('Join NetSa Bingo and win big! Use my referral link: <?php echo $referralLink; ?>');
            window.open('https://wa.me/?text=' + text, '_blank');
        }

        function shareTelegram() {
            const text = encodeURIComponent('Join NetSa Bingo and win big! Use my referral link: <?php echo $referralLink; ?>');
            window.open('https://t.me/share/url?url=<?php echo urlencode($referralLink); ?>&text=' + text, '_blank');
        }

        function shareFacebook() {
            window.open('https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($referralLink); ?>', '_blank');
        }

        function shareTwitter() {
            const text = encodeURIComponent('Join NetSa Bingo and win big! Use my referral link:');
            window.open('https://twitter.com/intent/tweet?text=' + text + '&url=<?php echo urlencode($referralLink); ?>', '_blank');
        }
    </script>
</body>
</html>
