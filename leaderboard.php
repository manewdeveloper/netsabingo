<?php
/**
 * NetSa Bingo - Leaderboard Page
 * 
 * Displays top players rankings and statistics
 */

// Include database configuration
require_once 'config/database.php';

// Get current user if logged in
$currentUser = getCurrentUser();
$userWallet = $currentUser ? getUserWallet($currentUser['id']) : null;

// Get leaderboard data
function getLeaderboard(string $period = 'all', int $limit = 50, int $offset = 0): array {
    global $conn;
    
    try {
        $whereClause = "";
        $orderBy = "total_winnings DESC";
        
        if ($period === 'today') {
            $whereClause = "WHERE DATE(bg.created_at) = CURDATE()";
        } elseif ($period === 'week') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($period === 'month') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }
        
        $stmt = $conn->prepare("
            SELECT 
                u.id,
                u.username,
                u.avatar,
                COUNT(DISTINCT bg.id) as total_games,
                SUM(CASE WHEN bg.winner_id = u.id THEN 1 ELSE 0 END) as total_wins,
                SUM(CASE WHEN bg.winner_id = u.id THEN bg.pot_amount ELSE 0 END) as total_winnings,
                SUM(CASE WHEN bg.winner_id = u.id THEN 1 ELSE 0 END) / COUNT(DISTINCT bg.id) * 100 as win_rate,
                MAX(bg.created_at) as last_game,
                u.created_at as member_since
            FROM users u
            LEFT JOIN bingo_games bg ON u.id = bg.user_id AND bg.status = 'completed'
            $whereClause
            GROUP BY u.id, u.username, u.avatar, u.created_at
            HAVING total_games > 0
            ORDER BY $orderBy
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $leaderboard = [];
        $rank = $offset + 1;
        while ($row = $result->fetch_assoc()) {
            $row['rank'] = $rank++;
            $row['win_rate'] = round($row['win_rate'], 1);
            $leaderboard[] = $row;
        }
        
        return $leaderboard;
        
    } catch (Exception $e) {
        error_log("Get leaderboard error: " . $e->getMessage());
        return [];
    }
}

// Get user's rank
function getUserRank(int $userId, string $period = 'all'): int {
    global $conn;
    
    try {
        $whereClause = "";
        if ($period === 'today') {
            $whereClause = "WHERE DATE(bg.created_at) = CURDATE()";
        } elseif ($period === 'week') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($period === 'month') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }
        
        $stmt = $conn->prepare("
            SELECT user_rank FROM (
                SELECT 
                    u.id,
                    RANK() OVER (ORDER BY SUM(CASE WHEN bg.winner_id = u.id THEN bg.pot_amount ELSE 0 END) DESC) as user_rank
                FROM users u
                LEFT JOIN bingo_games bg ON u.id = bg.user_id AND bg.status = 'completed'
                $whereClause
                GROUP BY u.id
                HAVING COUNT(DISTINCT bg.id) > 0
            ) ranked_users WHERE id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $row = $result->fetch_assoc();
        return $row ? $row['user_rank'] : 0;
        
    } catch (Exception $e) {
        error_log("Get user rank error: " . $e->getMessage());
        return 0;
    }
}

// Get top achievements
function getTopAchievements(): array {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                a.title,
                a.description,
                a.icon,
                COUNT(ua.id) as earned_count
            FROM achievements a
            LEFT JOIN user_achievements ua ON a.id = ua.achievement_id
            WHERE a.status = 'active'
            GROUP BY a.id, a.title, a.description, a.icon
            ORDER BY earned_count DESC, a.created_at ASC
            LIMIT 5
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get top achievements error: " . $e->getMessage());
        return [];
    }
}

// Get pagination data
function getLeaderboardPagination(string $period = 'all', int $currentPage = 1, int $perPage = 50): array {
    global $conn;
    
    try {
        $whereClause = "";
        if ($period === 'today') {
            $whereClause = "WHERE DATE(bg.created_at) = CURDATE()";
        } elseif ($period === 'week') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($period === 'month') {
            $whereClause = "WHERE bg.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total FROM (
                SELECT u.id
                FROM users u
                LEFT JOIN bingo_games bg ON u.id = bg.user_id AND bg.status = 'completed'
                $whereClause
                GROUP BY u.id
                HAVING COUNT(DISTINCT bg.id) > 0
            ) active_players
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        return [
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => ceil($total / $perPage),
            'has_next' => $currentPage < ceil($total / $perPage),
            'has_prev' => $currentPage > 1
        ];
        
    } catch (Exception $e) {
        error_log("Get pagination error: " . $e->getMessage());
        return [
            'current_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
            'total_pages' => 0,
            'has_next' => false,
            'has_prev' => false
        ];
    }
}

// Get parameters from URL
$period = $_GET['period'] ?? 'all';
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * 50;

// Validate period
$validPeriods = ['all', 'today', 'week', 'month'];
if (!in_array($period, $validPeriods)) {
    $period = 'all';
}

// Get data
$leaderboard = getLeaderboard($period, 50, $offset);
$pagination = getLeaderboardPagination($period, $currentPage);
$topAchievements = getTopAchievements();
$userRank = $currentUser ? getUserRank($currentUser['id'], $period) : 0;

// Find current user in leaderboard
$currentUserPosition = null;
if ($currentUser) {
    foreach ($leaderboard as $index => $player) {
        if ($player['id'] === $currentUser['id']) {
            $currentUserPosition = $index;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - NetSa Bingo</title>
    <meta name="description" content="View top players rankings and statistics on NetSa Bingo leaderboard. Compete with the best bingo players in Ethiopia.">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
    <!-- Header Navigation -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <!-- Logo -->
                <div class="nav-brand">
                    <a href="index.php" class="logo">
                        <div class="logo-icon">
                            <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
                                <circle cx="20" cy="20" r="18" fill="#00572d"/>
                                <path d="M15 15 L25 15 L25 25 L15 25 Z" fill="#f3c300"/>
                                <path d="M15 20 L25 20" fill="#e74c3c"/>
                                <path d="M18 12 L22 12 L20 18 Z" fill="white"/>
                                <circle cx="20" cy="8" r="2" fill="#22c55e"/>
                            </svg>
                        </div>
                        <div class="logo-text">
                            <span class="logo-main">NETSA BINGO</span>
                        </div>
                    </a>
                </div>
                
                <!-- Navigation Menu -->
                <div class="nav-menu">
                    <a href="index.php" class="nav-link">Home</a>
                    <a href="betamount.php" class="nav-link">Play</a>
                    <a href="contact.php" class="nav-link">Contact</a>
                    <a href="leaderboard.php" class="nav-link active">Leaderboard</a>
                    <a href="how-to-play.php" class="nav-link">How To Play</a>
                    <a href="referral.php" class="nav-link">Referral Income</a>
                </div>
                
                <!-- Navigation Actions -->
                <div class="nav-actions">
                    <!-- Theme Toggle -->
                    <div class="theme-toggle">
                        <label class="switch">
                            <input type="checkbox" id="themeToggle" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    
                    <!-- Balance Button -->
                    <?php if ($userWallet): ?>
                        <button class="balance-btn" onclick="showWalletDetails()">
                            <i class="fas fa-wallet"></i>
                            <?php echo formatCurrency($userWallet['balance']); ?>
                        </button>
                    <?php else: ?>
                        <button class="balance-btn" onclick="showLoginPrompt()">
                            <i class="fas fa-wallet"></i>
                            ETB 0.00
                        </button>
                    <?php endif; ?>
                    
                    <!-- Language Selector -->
                    <div class="lang-dropdown">
                        <button class="lang-btn" onclick="toggleLanguageDropdown()">
                            <i class="fas fa-globe"></i>
                            <span id="currentLang">ENG</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="lang-menu" id="langMenu">
                            <a href="#" onclick="changeLanguage('en')">English</a>
                            <a href="#" onclick="changeLanguage('am')">አማርኛ</a>
                            <a href="#" onclick="changeLanguage('or')">Afaan Oromoo</a>
                        </div>
                    </div>
                    
                    <!-- User Profile -->
                    <?php if ($currentUser): ?>
                        <div class="profile-dropdown">
                            <button class="profile-btn" onclick="toggleProfileDropdown()">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($currentUser['username'], 0, 2)); ?>
                                </div>
                                <span class="username"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="profile-menu" id="profileMenu">
                                <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
                                <a href="wallet.php"><i class="fas fa-wallet"></i> Wallet</a>
                                <a href="history.php"><i class="fas fa-history"></i> Game History</a>
                                <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button class="login-btn" onclick="showLoginModal()">
                            <i class="fas fa-user"></i>
                            Login
                        </button>
                        <button class="register-btn" onclick="showRegisterModal()">
                            <i class="fas fa-user-plus"></i>
                            Register
                        </button>
                    <?php endif; ?>
                    
                    <!-- Mobile Menu Toggle -->
                    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </div>
        </nav>
    </header>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <div class="page-header-content">
                    <div class="breadcrumb">
                        <a href="index.php">Home</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Leaderboard</span>
                    </div>
                    <h1 class="page-title">Leaderboard</h1>
                    <p class="page-subtitle">Top players and rankings in NetSa Bingo</p>
                </div>
            </div>
        </section>
        
        <!-- Period Filter -->
        <section class="period-filter">
            <div class="container">
                <div class="filter-tabs">
                    <a href="?period=all" class="filter-tab <?php echo $period === 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-trophy"></i>
                        All Time
                    </a>
                    <a href="?period=month" class="filter-tab <?php echo $period === 'month' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar"></i>
                        This Month
                    </a>
                    <a href="?period=week" class="filter-tab <?php echo $period === 'week' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-week"></i>
                        This Week
                    </a>
                    <a href="?period=today" class="filter-tab <?php echo $period === 'today' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-day"></i>
                        Today
                    </a>
                </div>
                
                <?php if ($currentUser && $userRank > 0): ?>
                    <div class="user-rank-info">
                        <div class="rank-badge">
                            <i class="fas fa-medal"></i>
                            <span>Your Rank: #<?php echo number_format($userRank); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        
        <!-- Top 3 Players -->
        <?php if (!empty($leaderboard) && count($leaderboard) >= 3): ?>
            <section class="top-players">
                <div class="container">
                    <div class="podium">
                        <!-- 2nd Place -->
                        <div class="podium-item second">
                            <div class="rank-badge">2</div>
                            <div class="player-avatar">
                                <?php echo strtoupper(substr($leaderboard[1]['username'], 0, 2)); ?>
                            </div>
                            <h3><?php echo htmlspecialchars($leaderboard[1]['username']); ?></h3>
                            <div class="player-stats">
                                <div class="stat">
                                    <i class="fas fa-trophy"></i>
                                    <?php echo formatCurrency($leaderboard[1]['total_winnings']); ?>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-gamepad"></i>
                                    <?php echo number_format($leaderboard[1]['total_games']); ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 1st Place -->
                        <div class="podium-item first">
                            <div class="rank-badge">1</div>
                            <div class="crown">
                                <i class="fas fa-crown"></i>
                            </div>
                            <div class="player-avatar">
                                <?php echo strtoupper(substr($leaderboard[0]['username'], 0, 2)); ?>
                            </div>
                            <h3><?php echo htmlspecialchars($leaderboard[0]['username']); ?></h3>
                            <div class="player-stats">
                                <div class="stat">
                                    <i class="fas fa-trophy"></i>
                                    <?php echo formatCurrency($leaderboard[0]['total_winnings']); ?>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-gamepad"></i>
                                    <?php echo number_format($leaderboard[0]['total_games']); ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 3rd Place -->
                        <div class="podium-item third">
                            <div class="rank-badge">3</div>
                            <div class="player-avatar">
                                <?php echo strtoupper(substr($leaderboard[2]['username'], 0, 2)); ?>
                            </div>
                            <h3><?php echo htmlspecialchars($leaderboard[2]['username']); ?></h3>
                            <div class="player-stats">
                                <div class="stat">
                                    <i class="fas fa-trophy"></i>
                                    <?php echo formatCurrency($leaderboard[2]['total_winnings']); ?>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-gamepad"></i>
                                    <?php echo number_format($leaderboard[2]['total_games']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
        
        <!-- Leaderboard Table -->
        <section class="leaderboard-section">
            <div class="container">
                <div class="leaderboard-table-wrapper">
                    <?php if (empty($leaderboard)): ?>
                        <div class="empty-leaderboard">
                            <i class="fas fa-trophy fa-3x"></i>
                            <h3>No players yet</h3>
                            <p>Be the first to play and top the leaderboard!</p>
                            <a href="betamount.php" class="btn-primary">Start Playing</a>
                        </div>
                    <?php else: ?>
                        <table class="leaderboard-table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Player</th>
                                    <th>Games</th>
                                    <th>Wins</th>
                                    <th>Win Rate</th>
                                    <th>Total Winnings</th>
                                    <th>Last Game</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaderboard as $player): ?>
                                    <tr class="<?php echo ($currentUserPosition !== null && $player['id'] === $currentUser['id']) ? 'current-user' : ''; ?>">
                                        <td class="rank-cell">
                                            <?php if ($player['rank'] <= 3): ?>
                                                <div class="rank-medal rank-<?php echo $player['rank']; ?>">
                                                    <?php if ($player['rank'] === 1): ?>
                                                        <i class="fas fa-crown"></i>
                                                    <?php else: ?>
                                                        <?php echo $player['rank']; ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="rank-number">#<?php echo number_format($player['rank']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="player-cell">
                                            <div class="player-info">
                                                <div class="player-avatar-small">
                                                    <?php echo strtoupper(substr($player['username'], 0, 2)); ?>
                                                </div>
                                                <div class="player-details">
                                                    <div class="player-name">
                                                        <?php echo htmlspecialchars($player['username']); ?>
                                                        <?php if ($currentUserPosition !== null && $player['id'] === $currentUser['id']): ?>
                                                            <span class="you-badge">YOU</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="member-date">
                                                        Since <?php echo date('M Y', strtotime($player['member_since'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="games-cell">
                                            <?php echo number_format($player['total_games']); ?>
                                        </td>
                                        <td class="wins-cell">
                                            <?php echo number_format($player['total_wins']); ?>
                                        </td>
                                        <td class="winrate-cell">
                                            <div class="winrate-bar">
                                                <div class="winrate-fill" style="width: <?php echo $player['win_rate']; ?>%"></div>
                                            </div>
                                            <span><?php echo $player['win_rate']; ?>%</span>
                                        </td>
                                        <td class="winnings-cell">
                                            <span class="winnings-amount"><?php echo formatCurrency($player['total_winnings']); ?></span>
                                        </td>
                                        <td class="last-game-cell">
                                            <?php 
                                                if ($player['last_game']) {
                                                    $lastGameDate = new DateTime($player['last_game']);
                                                    $now = new DateTime();
                                                    $diff = $now->diff($lastGameDate);
                                                    
                                                    if ($diff->days === 0) {
                                                        echo 'Today';
                                                    } elseif ($diff->days === 1) {
                                                        echo 'Yesterday';
                                                    } elseif ($diff->days < 7) {
                                                        echo $diff->days . ' days ago';
                                                    } else {
                                                        echo date('M j', strtotime($player['last_game']));
                                                    }
                                                } else {
                                                    echo 'Never';
                                                }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?period=<?php echo $period; ?>&page=<?php echo $currentPage - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <div class="pagination-info">
                            Showing <?php echo (($currentPage - 1) * 50) + 1; ?>-<?php echo min($currentPage * 50, $pagination['total']); ?> 
                            of <?php echo number_format($pagination['total']); ?> players
                        </div>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?period=<?php echo $period; ?>&page=<?php echo $currentPage + 1; ?>" class="pagination-btn">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        
        <!-- Top Achievements -->
        <?php if (!empty($topAchievements)): ?>
            <section class="achievements-section">
                <div class="container">
                    <h2>Popular Achievements</h2>
                    <div class="achievements-grid">
                        <?php foreach ($topAchievements as $achievement): ?>
                            <div class="achievement-card">
                                <div class="achievement-icon">
                                    <i class="fas fa-<?php echo $achievement['icon'] ?? 'star'; ?>"></i>
                                </div>
                                <div class="achievement-info">
                                    <h3><?php echo htmlspecialchars($achievement['title']); ?></h3>
                                    <p><?php echo htmlspecialchars($achievement['description']); ?></p>
                                    <div class="achievement-stats">
                                        <span class="earned-count"><?php echo number_format($achievement['earned_count']); ?> earned</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>
    
    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <a href="index.php" class="bottom-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="betamount.php" class="bottom-nav-item">
            <i class="fas fa-play"></i>
            <span>Play</span>
        </a>
        <?php if ($currentUser): ?>
            <a href="wallet.php" class="bottom-nav-item">
                <i class="fas fa-wallet"></i>
                <span>Wallet</span>
            </a>
            <a href="profile.php" class="bottom-nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="bottom-nav-item">
                <i class="fas fa-sign-in-alt"></i>
                <span>Login</span>
            </a>
            <a href="register.php" class="bottom-nav-item">
                <i class="fas fa-user-plus"></i>
                <span>Register</span>
            </a>
        <?php endif; ?>
    </nav>
    
    <style>
        /* Leaderboard specific styles */
        .period-filter {
            padding: var(--spacing-lg) 0;
            background: var(--gradient-primary);
        }
        
        .filter-tabs {
            display: flex;
            justify-content: center;
            gap: var(--spacing-sm);
            margin-bottom: var(--spacing-lg);
        }
        
        .filter-tab {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            padding: var(--spacing-sm) var(--spacing-md);
            background: var(--bg-card);
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--radius-sm);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .filter-tab:hover {
            color: var(--text-primary);
            border-color: var(--accent-yellow);
        }
        
        .filter-tab.active {
            background: var(--accent-yellow);
            color: var(--bg-primary);
            border-color: var(--accent-yellow);
        }
        
        .user-rank-info {
            text-align: center;
        }
        
        .rank-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-xs);
            background: var(--bg-card);
            color: var(--accent-yellow);
            padding: var(--spacing-sm) var(--spacing-md);
            border-radius: var(--radius-sm);
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Top 3 Players */
        .top-players {
            padding: var(--spacing-xl) 0;
            background: var(--bg-secondary);
        }
        
        .podium {
            display: flex;
            justify-content: center;
            align-items: end;
            gap: var(--spacing-lg);
            margin-top: var(--spacing-xl);
        }
        
        .podium-item {
            text-align: center;
            position: relative;
        }
        
        .podium-item.first {
            transform: scale(1.1);
        }
        
        .podium-item .rank-badge {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 30px;
            height: 30px;
            background: var(--accent-yellow);
            color: var(--bg-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            z-index: 1;
        }
        
        .podium-item.second .rank-badge {
            background: #c0c0c0;
        }
        
        .podium-item.third .rank-badge {
            background: #cd7f32;
        }
        
        .crown {
            position: absolute;
            top: -40px;
            left: 50%;
            transform: translateX(-50%);
            color: var(--accent-yellow);
            font-size: 32px;
            z-index: 2;
        }
        
        .player-avatar {
            width: 80px;
            height: 80px;
            background: var(--gradient-card);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 auto var(--spacing-md) auto;
            border: 3px solid var(--accent-yellow);
            box-shadow: var(--shadow-card);
        }
        
        .podium-item.first .player-avatar {
            border-color: var(--accent-yellow);
            border-width: 4px;
        }
        
        .podium-item.second .player-avatar {
            border-color: #c0c0c0;
        }
        
        .podium-item.third .player-avatar {
            border-color: #cd7f32;
        }
        
        .podium-item h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-md) 0;
            font-size: 18px;
        }
        
        .player-stats {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-xs);
        }
        
        .player-stats .stat {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--spacing-xs);
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        /* Leaderboard Table */
        .leaderboard-section {
            padding: var(--spacing-xl) 0;
        }
        
        .leaderboard-table-wrapper {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .leaderboard-table th {
            background: var(--bg-secondary);
            color: var(--text-primary);
            padding: var(--spacing-md);
            text-align: left;
            font-weight: 600;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .leaderboard-table td {
            padding: var(--spacing-md);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
        }
        
        .leaderboard-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .leaderboard-table tr.current-user {
            background: rgba(255, 215, 0, 0.1);
        }
        
        .rank-cell {
            text-align: center;
            width: 80px;
        }
        
        .rank-medal {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin: 0 auto;
        }
        
        .rank-medal.rank-1 {
            background: var(--accent-yellow);
            color: var(--bg-primary);
        }
        
        .rank-medal.rank-2 {
            background: #c0c0c0;
            color: var(--bg-primary);
        }
        
        .rank-medal.rank-3 {
            background: #cd7f32;
            color: white;
        }
        
        .rank-number {
            color: var(--text-secondary);
            font-weight: 600;
        }
        
        .player-cell {
            width: 200px;
        }
        
        .player-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .player-avatar-small {
            width: 40px;
            height: 40px;
            background: var(--bg-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .player-name {
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .you-badge {
            background: var(--accent-yellow);
            color: var(--bg-primary);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
        }
        
        .member-date {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        .games-cell, .wins-cell {
            text-align: center;
            width: 80px;
        }
        
        .winrate-cell {
            width: 120px;
        }
        
        .winrate-bar {
            width: 60px;
            height: 8px;
            background: var(--bg-secondary);
            border-radius: 4px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: var(--spacing-xs);
        }
        
        .winrate-fill {
            height: 100%;
            background: var(--success);
            transition: width 0.3s ease;
        }
        
        .winnings-cell {
            font-weight: 700;
            color: var(--accent-yellow);
            width: 120px;
        }
        
        .last-game-cell {
            color: var(--text-secondary);
            font-size: 14px;
            width: 100px;
        }
        
        .empty-leaderboard {
            text-align: center;
            padding: var(--spacing-xl);
            color: var(--text-secondary);
        }
        
        .empty-leaderboard i {
            margin-bottom: var(--spacing-lg);
            opacity: 0.5;
        }
        
        /* Achievements */
        .achievements-section {
            padding: var(--spacing-xl) 0;
            background: var(--bg-secondary);
        }
        
        .achievements-section h2 {
            color: var(--text-primary);
            text-align: center;
            margin-bottom: var(--spacing-lg);
        }
        
        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
        }
        
        .achievement-card {
            background: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: var(--spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .achievement-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .achievement-icon {
            width: 50px;
            height: 50px;
            background: var(--bg-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-yellow);
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .achievement-info h3 {
            color: var(--text-primary);
            margin: 0 0 var(--spacing-xs) 0;
        }
        
        .achievement-info p {
            color: var(--text-secondary);
            margin: 0 0 var(--spacing-xs) 0;
            font-size: 14px;
        }
        
        .earned-count {
            color: var(--text-muted);
            font-size: 12px;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: var(--spacing-lg);
        }
        
        .pagination-btn {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: var(--spacing-sm) var(--spacing-md);
            border-radius: var(--radius-sm);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .pagination-btn:hover {
            border-color: var(--accent-yellow);
        }
        
        .pagination-info {
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .filter-tabs {
                flex-wrap: wrap;
            }
            
            .podium {
                flex-direction: column;
                align-items: center;
                gap: var(--spacing-xl);
            }
            
            .podium-item.first {
                transform: scale(1);
            }
            
            .leaderboard-table {
                font-size: 14px;
            }
            
            .leaderboard-table th,
            .leaderboard-table td {
                padding: var(--spacing-sm);
            }
            
            .player-cell {
                width: auto;
            }
            
            .winnings-cell {
                width: auto;
            }
            
            .achievements-grid {
                grid-template-columns: 1fr;
            }
            
            .pagination {
                flex-direction: column;
                gap: var(--spacing-md);
            }
        }
    </style>
    
    <script>
        // Language and profile dropdowns (reuse from other pages)
        function toggleLanguageDropdown() {
            document.getElementById('langMenu').classList.toggle('show');
        }
        
        function toggleProfileDropdown() {
            document.getElementById('profileMenu').classList.toggle('show');
        }
        
        function changeLanguage(lang) {
            const langMap = {
                'en': 'ENG',
                'am': 'አማ',
                'or': 'Afa'
            };
            
            document.getElementById('currentLang').textContent = langMap[lang] || 'ENG';
            document.getElementById('langMenu').classList.remove('show');
            
            const url = new URL(window.location);
            url.searchParams.set('lang', lang);
            window.location.href = url.toString();
        }
        
        function toggleMobileMenu() {
            const navMenu = document.querySelector('.nav-menu');
            const navActions = document.querySelector('.nav-actions');
            
            navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
            navActions.style.display = navActions.style.display === 'flex' ? 'none' : 'flex';
        }
        
        function showWalletDetails() {
            <?php if ($currentUser): ?>
                window.location.href = 'wallet.php';
            <?php else: ?>
                showLoginModal();
            <?php endif; ?>
        }
        
        function showLoginModal() {
            showToast('Redirecting to login...', 'info');
            setTimeout(() => {
                window.location.href = 'login.php?redirect=leaderboard.php';
            }, 1000);
        }
        
        function showRegisterModal() {
            showToast('Redirecting to registration...', 'info');
            setTimeout(() => {
                window.location.href = 'register.php';
            }, 1000);
        }
        
        // Theme toggle
        document.getElementById('themeToggle').addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.remove('light-theme');
                localStorage.setItem('theme', 'dark');
            } else {
                document.body.classList.add('light-theme');
                localStorage.setItem('theme', 'light');
            }
        });
        
        // Load saved theme
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            document.body.classList.add('light-theme');
            document.getElementById('themeToggle').checked = false;
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.lang-dropdown')) {
                document.getElementById('langMenu').classList.remove('show');
            }
            if (!event.target.closest('.profile-dropdown')) {
                document.getElementById('profileMenu').classList.remove('show');
            }
        });
        
        // Toast notification
        function showToast(message, type = 'info') {
            // Create toast if it doesn't exist
            let toast = document.getElementById('toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'toast';
                toast.className = 'toast';
                toast.innerHTML = `
                    <div class="toast-content">
                        <span class="toast-message" id="toastMessage"></span>
                        <button class="toast-close" onclick="hideToast()">&times;</button>
                    </div>
                `;
                document.body.appendChild(toast);
                
                // Add styles
                const style = document.createElement('style');
                style.textContent = `
                    .toast {
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: var(--bg-card);
                        border: 1px solid var(--border-color);
                        border-radius: var(--radius-sm);
                        padding: var(--spacing-md);
                        box-shadow: var(--shadow-card);
                        z-index: 1000;
                        transform: translateX(400px);
                        transition: transform 0.3s ease;
                    }
                    .toast.show {
                        transform: translateX(0);
                    }
                    .toast-content {
                        display: flex;
                        align-items: center;
                        gap: var(--spacing-sm);
                    }
                    .toast-message {
                        color: var(--text-primary);
                    }
                    .toast-close {
                        background: none;
                        border: none;
                        color: var(--text-secondary);
                        cursor: pointer;
                        font-size: 18px;
                    }
                `;
                document.head.appendChild(style);
            }
            
            const toastMessage = document.getElementById('toastMessage');
            toastMessage.textContent = message;
            toast.classList.add('show');
            
            setTimeout(() => {
                hideToast();
            }, 3000);
        }
        
        function hideToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.classList.remove('show');
            }
        }
    </script>
</body>
</html>
