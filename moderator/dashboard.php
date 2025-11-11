<?php
require_once '../config/database.php';

// Check if user is logged in and is moderator or admin
if (!hasRole('moderator') && !hasRole('admin')) {
    header("Location: ../login.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get moderator statistics
function getModeratorStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active_games FROM games WHERE status IN ('playing', 'waiting')");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_games'] = $result->fetch_assoc()['active_games'];
        
        // Games today
        $stmt = $conn->prepare("SELECT COUNT(*) as games_today FROM games WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games_today'] = $result->fetch_assoc()['games_today'];
        
        // Players online (last 30 minutes)
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as players_online FROM user_activities WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['players_online'] = $result->fetch_assoc()['players_online'];
        
        // Recent disputes
        $stmt = $conn->prepare("SELECT COUNT(*) as disputes FROM game_disputes WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['disputes'] = $result->fetch_assoc()['disputes'];
        
    } catch (Exception $e) {
        error_log("Moderator stats error: " . $e->getMessage());
        $stats = [
            'active_games' => 0,
            'games_today' => 0,
            'players_online' => 0,
            'disputes' => 0
        ];
    }
    
    return $stats;
}

$stats = getModeratorStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderator Dashboard - NetSa Bingo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-card: rgba(23, 42, 69, 0.95);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-gold: #fbbf24;
            --accent-blue: #3b82f6;
            --accent-orange: #f97316;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-glow: 0 0 30px rgba(59, 130, 246, 0.3);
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
            min-height: 100vh;
        }

        .header {
            background: var(--bg-secondary);
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-circle {
            width: 40px;
            height: 40px;
            background: var(--accent-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .balance-btn {
            background: var(--accent-gold);
            color: var(--bg-primary);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .dashboard-title {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(45deg, var(--accent-blue), var(--accent-orange));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-glow);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        .moderator-menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .menu-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-primary);
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-glow);
            text-decoration: none;
            color: var(--text-primary);
        }

        .menu-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .menu-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .menu-description {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .logout-btn {
            background: var(--accent-red);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .role-badge {
            background: var(--accent-blue);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <div class="logo-circle">N</div>
            <h1>NetSa Bingo Moderator</h1>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($currentUser['username']); ?></span>
            <span class="role-badge"><?php echo ucfirst($currentUser['role']); ?></span>
            <button class="balance-btn">ETB <?php echo number_format($balance, 2); ?></button>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Moderator Dashboard</h1>
            <p class="dashboard-subtitle">Monitor and manage bingo games</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--accent-green);">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_games']); ?></div>
                <div class="stat-label">Active Games</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="color: var(--accent-blue);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['games_today']); ?></div>
                <div class="stat-label">Games Today</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="color: var(--accent-orange);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['players_online']); ?></div>
                <div class="stat-label">Players Online</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="color: var(--accent-red);">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['disputes']); ?></div>
                <div class="stat-label">Pending Disputes</div>
            </div>
        </div>

        <div class="moderator-menu">
            <a href="games-monitor.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-green);">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="menu-title">Game Monitor</div>
                <div class="menu-description">Watch live games and intervene if needed</div>
            </a>

            <a href="player-management.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-blue);">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="menu-title">Player Management</div>
                <div class="menu-description">Manage player accounts and activities</div>
            </a>

            <a href="disputes.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-red);">
                    <i class="fas fa-gavel"></i>
                </div>
                <div class="menu-title">Dispute Resolution</div>
                <div class="menu-description">Handle game disputes and complaints</div>
            </a>

            <a href="chat-moderation.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-orange);">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="menu-title">Chat Moderation</div>
                <div class="menu-description">Monitor and moderate player chat</div>
            </a>

            <a href="reports.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-gold);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="menu-title">Activity Reports</div>
                <div class="menu-description">Generate game and player reports</div>
            </a>

            <a href="announcements.php" class="menu-card">
                <div class="menu-icon" style="color: var(--accent-purple);">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="menu-title">Announcements</div>
                <div class="menu-description">Send announcements to players</div>
            </a>
        </div>
    </div>
</body>
</html>
