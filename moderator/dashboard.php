<?php
require_once '../config/database.php';
require_once '../config/referral_processor.php';

// Check if user is logged in and is moderator or admin
if (!hasRole('moderator') && !hasRole('admin')) {
    header("Location: ../login.php");
    exit();
}

// Get current user data
$currentUser = getCurrentUser();
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet['balance'] ?? 0.00;

// Get referral stats for moderator
function getModeratorReferralStats($userId) {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats['total_referrals'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Confirmed referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as confirmed FROM referrals WHERE referrer_user_id = ? AND status = 'confirmed'");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats['confirmed_referrals'] = $stmt->get_result()->fetch_assoc()['confirmed'];
        
        // Total referral earnings
        $stmt = $conn->prepare("SELECT SUM(amount) as earnings FROM transactions WHERE user_id = ? AND type IN ('referral_reward', 'referral_bonus') AND status = 'completed'");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats['referral_earnings'] = $stmt->get_result()->fetch_assoc()['earnings'] ?? 0;
        
        // Total commission earnings (3%)
        $stmt = $conn->prepare("SELECT SUM(amount) as commission FROM transactions WHERE user_id = ? AND type = 'referral_commission' AND status = 'completed'");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats['commission_earnings'] = $stmt->get_result()->fetch_assoc()['commission'] ?? 0;
        
        // Check if eligible for 3% commission
        $stats['commission_eligible'] = $stats['confirmed_referrals'] >= 25;
        
    } catch (Exception $e) {
        error_log("Moderator referral stats error: " . $e->getMessage());
        $stats = [
            'total_referrals' => 0,
            'confirmed_referrals' => 0,
            'referral_earnings' => 0,
            'commission_earnings' => 0,
            'commission_eligible' => false
        ];
    }
    
    return $stats;
}

$referralStats = getModeratorReferralStats($currentUser['id']);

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
        /* Main Content Area */
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            background: #f8fafc;
            transition: margin-left 0.3s;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #6b7280;
            font-size: 0.95rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
        }

        .stat-card.primary::before { background: linear-gradient(90deg, #6366f1, #8b5cf6); }
        .stat-card.success::before { background: linear-gradient(90deg, #10b981, #22c55e); }
        .stat-card.warning::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .stat-card.danger::before { background: linear-gradient(90deg, #ef4444, #f87171); }
        .stat-card.info::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.primary { background: rgba(99,102,241,0.1); color: #6366f1; }
        .stat-icon.success { background: rgba(16,185,129,0.1); color: #10b981; }
        .stat-icon.warning { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .stat-icon.danger { background: rgba(239,68,68,0.1); color: #ef4444; }
        .stat-icon.info { background: rgba(59,130,246,0.1); color: #3b82f6; }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .stat-change {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        .stat-change.up {
            background: #dcfce7;
            color: #16a34a;
        }

        .stat-change.down {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Referral Stats Section */
        .referral-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f3f4f6;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title i {
            color: #6366f1;
        }

        .section-badge {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .referral-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .referral-stat {
            text-align: center;
            padding: 1.5rem;
            background: #f9fafb;
            border-radius: 12px;
            transition: all 0.3s;
        }

        .referral-stat:hover {
            background: #f3f4f6;
            transform: scale(1.05);
        }

        .referral-stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .referral-stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Quick Actions Grid */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border-color: #6366f1;
        }

        .action-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            flex-shrink: 0;
        }

        .action-content {
            flex: 1;
        }

        .action-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }

        .action-description {
            font-size: 0.875rem;
            color: #6b7280;
        }

        /* Commission Alert */
        .commission-alert {
            background: linear-gradient(135deg, #10b981, #22c55e);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 12px rgba(16,185,129,0.3);
        }

        .commission-alert.warning {
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
        }

        .commission-alert-icon {
            width: 48px;
            height: 48px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .commission-alert-content h3 {
            font-size: 1.125rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .commission-alert-content p {
            opacity: 0.9;
            font-size: 0.875rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }

        /* Hide old header {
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
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($currentUser['username']); ?>! Here's what's happening today.</p>
        </div>

        <!-- Commission Alert -->
        <?php if ($referralStats['commission_eligible']): ?>
        <div class="commission-alert">
            <div class="commission-alert-icon">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="commission-alert-content">
                <h3>🎉 3% Commission Active!</h3>
                <p>You're earning 3% commission on all your referrals' transactions. Keep up the great work!</p>
            </div>
        </div>
        <?php else: ?>
        <div class="commission-alert warning">
            <div class="commission-alert-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="commission-alert-content">
                <h3>Get 25 Referrals for 3% Commission!</h3>
                <p>You have <?php echo $referralStats['confirmed_referrals']; ?> confirmed referrals. Get <?php echo 25 - $referralStats['confirmed_referrals']; ?> more to unlock 3% commission on all transactions!</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['active_games']); ?></div>
                        <div class="stat-label">Active Games</div>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-gamepad"></i>
                    </div>
                </div>
                <div class="stat-change up">
                    <i class="fas fa-arrow-up"></i> 12% from yesterday
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['games_today']); ?></div>
                        <div class="stat-label">Games Today</div>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                <div class="stat-change up">
                    <i class="fas fa-arrow-up"></i> 8% from yesterday
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['players_online']); ?></div>
                        <div class="stat-label">Players Online</div>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-change up">
                    <i class="fas fa-arrow-up"></i> Live now
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo number_format($stats['disputes']); ?></div>
                        <div class="stat-label">Pending Disputes</div>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <?php if ($stats['disputes'] > 0): ?>
                <div class="stat-change down">
                    <i class="fas fa-arrow-down"></i> Needs attention
                </div>
                <?php endif; ?>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div>
                        <div class="stat-value">ETB <?php echo number_format($balance, 2); ?></div>
                        <div class="stat-label">Wallet Balance</div>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-wallet"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Referral Stats Section -->
        <div class="referral-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-users"></i>
                    My Referral Stats
                </h2>
                <?php if ($referralStats['commission_eligible']): ?>
                <span class="section-badge">3% Commission Active</span>
                <?php endif; ?>
            </div>
            
            <div class="referral-grid">
                <div class="referral-stat">
                    <div class="referral-stat-value"><?php echo $referralStats['total_referrals']; ?></div>
                    <div class="referral-stat-label">Total Referrals</div>
                </div>
                
                <div class="referral-stat">
                    <div class="referral-stat-value"><?php echo $referralStats['confirmed_referrals']; ?></div>
                    <div class="referral-stat-label">Confirmed Referrals</div>
                </div>
                
                <div class="referral-stat">
                    <div class="referral-stat-value">ETB <?php echo number_format($referralStats['referral_earnings'], 2); ?></div>
                    <div class="referral-stat-label">Referral Earnings</div>
                </div>
                
                <div class="referral-stat">
                    <div class="referral-stat-value">ETB <?php echo number_format($referralStats['commission_earnings'], 2); ?></div>
                    <div class="referral-stat-label">Commission Earnings</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <h2 class="section-title" style="margin-bottom: 1.5rem;">
            <i class="fas fa-bolt"></i>
            Quick Actions
        </h2>
        <div class="quick-actions">
            <a href="games.php" class="action-card">
                <div class="action-icon" style="background: rgba(99,102,241,0.1); color: #6366f1;">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Monitor Games</div>
                    <div class="action-description">Watch live games in progress</div>
                </div>
            </a>

            <a href="my-referrals.php" class="action-card">
                <div class="action-icon" style="background: rgba(16,185,129,0.1); color: #10b981;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">My Referrals</div>
                    <div class="action-description">View and manage referrals</div>
                </div>
            </a>

            <a href="players.php" class="action-card">
                <div class="action-icon" style="background: rgba(59,130,246,0.1); color: #3b82f6;">
                    <i class="fas fa-user-friends"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Player Management</div>
                    <div class="action-description">Manage player accounts</div>
                </div>
            </a>

            <a href="daily-report.php" class="action-card">
                <div class="action-icon" style="background: rgba(245,158,11,0.1); color: #f59e0b;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Daily Report</div>
                    <div class="action-description">View today's statistics</div>
                </div>
            </a>

            <a href="../home.php" class="action-card">
                <div class="action-icon" style="background: rgba(139,92,246,0.1); color: #8b5cf6;">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Play Game</div>
                    <div class="action-description">Join a bingo game</div>
                </div>
            </div>

            <a href="../wallet.php" class="action-card">
                <div class="action-icon" style="background: rgba(236,72,153,0.1); color: #ec4899;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">My Wallet</div>
                    <div class="action-description">Manage your funds</div>
                </div>
            </a>
        </div>
    </div>
</body>
</html>
