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

// Handle profile update
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        
        if (!empty($username) && !empty($email)) {
            // Update profile logic here
            $message = "Profile updated successfully!";
            $messageType = 'success';
        } else {
            $message = "Please fill in all fields!";
            $messageType = 'error';
        }
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if ($newPassword === $confirmPassword && strlen($newPassword) >= 6) {
            // Change password logic here
            $message = "Password changed successfully!";
            $messageType = 'success';
        } else {
            $message = "Passwords do not match or too short!";
            $messageType = 'error';
        }
    }
}

// Get user stats
$totalGames = 0;
$totalWins = 0;
$totalEarnings = 0.00;
$winRate = 0;

$conn = getConnection();
$userId = $currentUser['id'];

// Get total games played
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM game_participants WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $totalGames = $row['total'];
}

// Get total wins
$stmt = $conn->prepare("SELECT COUNT(*) as wins FROM game_participants WHERE user_id = ? AND position = 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $totalWins = $row['wins'];
}

// Calculate win rate
if ($totalGames > 0) {
    $winRate = round(($totalWins / $totalGames) * 100, 1);
}

// Get total earnings
$stmt = $conn->prepare("SELECT SUM(amount) as earnings FROM transactions WHERE user_id = ? AND type = 'win' AND status = 'completed'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $totalEarnings = $row['earnings'] ?? 0.00;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - Profile</title>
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

        .profile-header {
            background: linear-gradient(135deg, var(--accent-blue), #8b5cf6);
            border-radius: 16px;
            padding: 32px 24px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .profile-avatar-large {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            color: var(--accent-blue);
            margin: 0 auto 16px;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }

        .profile-name {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }

        .profile-email {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #172a45;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0px 0px 1px rgba(23, 26, 31, 0.05), 0px 0px 2px rgba(23, 26, 31, 0.08);
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--accent-green);
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .section-card {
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

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: white;
            font-size: 16px;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-green);
        }

        .btn-primary {
            width: 100%;
            padding: 14px;
            background: var(--accent-green);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #1b9c4a;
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

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .alert.success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: var(--accent-green);
        }

        .alert.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--accent-red);
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-page-title">Profile</div>
        </div>
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="window.location.href='wallet-new.php'">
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
        <?php if ($message): ?>
            <div class="alert <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <div class="profile-avatar-large">
                <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
            </div>
            <div class="profile-name"><?php echo htmlspecialchars($currentUser['username'] ?? 'User'); ?></div>
            <div class="profile-email"><?php echo htmlspecialchars($currentUser['email'] ?? 'user@example.com'); ?></div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalGames; ?></div>
                <div class="stat-label">Games Played</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalWins; ?></div>
                <div class="stat-label">Total Wins</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $winRate; ?>%</div>
                <div class="stat-label">Win Rate</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($totalEarnings, 0); ?></div>
                <div class="stat-label">Total Earnings</div>
            </div>
        </div>

        <div class="section-card">
            <h3 class="section-title">Edit Profile</h3>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-input" value="<?php echo htmlspecialchars($currentUser['username'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
            </form>
        </div>

        <div class="section-card">
            <h3 class="section-title">Change Password</h3>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-input" required>
                </div>
                <button type="submit" name="change_password" class="btn-primary">Change Password</button>
            </form>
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
    </script>
</body>
</html>
