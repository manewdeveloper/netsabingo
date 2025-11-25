<?php
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

// Get current user data
$currentUser = getCurrentUser();
$userWallet = null;
$balance = 0.00;
if ($currentUser) {
    $userWallet = getUserWallet($currentUser['id']);
    $balance = $userWallet ? $userWallet['balance'] : 0.00;
}

// Function to get leaderboard data from database
function getLeaderboardData($limit = 10, $timeframe = 'alltime') {
    $conn = getPDOConnection();
    
    try {
        $whereClause = '';
        $orderBy = 'total_wins DESC, total_earnings DESC';
        
        if ($timeframe === 'weekly') {
            $whereClause = "WHERE g.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $orderBy = 'weekly_wins DESC, weekly_earnings DESC';
        }
        
        $sql = "
            SELECT 
                u.id,
                u.username,
                u.last_active,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN 1 ELSE 0 END), 0) as total_wins,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN g.prize_amount ELSE 0 END), 0) as total_earnings,
                COUNT(g.id) as games_played,
                CASE 
                    WHEN COUNT(g.id) > 0 THEN 
                        ROUND((SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN 1 ELSE 0 END) / COUNT(g.id)) * 100, 1)
                    ELSE 0 
                END as win_rate,
                (
                    SELECT COUNT(*) FROM game_streaks gs 
                    WHERE gs.user_id = u.id AND gs.is_active = 1
                ) as current_streak,
                CASE 
                    WHEN u.last_active >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'online'
                    ELSE 'offline'
                END as status,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id AND g.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END), 0) as weekly_wins,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id AND g.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN g.prize_amount ELSE 0 END), 0) as weekly_earnings
            FROM users u
            LEFT JOIN games g ON u.id = g.player_id
            $whereClause
            GROUP BY u.id, u.username, u.last_active
            HAVING games_played > 0
            ORDER BY $orderBy
            LIMIT :limit
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add rank and avatar
        $leaderboard = [];
        foreach ($results as $index => $row) {
            $leaderboard[] = [
                'rank' => $index + 1,
                'username' => htmlspecialchars($row['username']),
                'avatar' => strtoupper(substr($row['username'], 0, 2)),
                'total_wins' => (int)$row['total_wins'],
                'total_earnings' => (float)$row['total_earnings'],
                'win_rate' => (float)$row['win_rate'],
                'games_played' => (int)$row['games_played'],
                'streak' => (int)$row['current_streak'],
                'status' => $row['status'],
                'weekly_wins' => (int)$row['weekly_wins'],
                'weekly_earnings' => (float)$row['weekly_earnings']
            ];
        }
        
        return $leaderboard;
        
    } catch (PDOException $e) {
        error_log("Error fetching leaderboard data: " . $e->getMessage());
        return [];
    }
}

// Function to get user's rank and stats
function getUserRankAndStats($userId) {
    $conn = getPDOConnection();
    
    try {
        // Get user's overall stats
        $sql = "
            SELECT 
                u.id,
                u.username,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN 1 ELSE 0 END), 0) as total_wins,
                COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN g.prize_amount ELSE 0 END), 0) as total_earnings,
                COUNT(g.id) as games_played,
                CASE 
                    WHEN COUNT(g.id) > 0 THEN 
                        ROUND((SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN 1 ELSE 0 END) / COUNT(g.id)) * 100, 1)
                    ELSE 0 
                END as win_rate,
                (
                    SELECT COUNT(*) FROM game_streaks gs 
                    WHERE gs.user_id = u.id AND gs.is_active = 1
                ) as current_streak,
                CASE 
                    WHEN u.last_active >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) THEN 'online'
                    ELSE 'offline'
                END as status
            FROM users u
            LEFT JOIN games g ON u.id = g.player_id
            WHERE u.id = :user_id
            GROUP BY u.id, u.username, u.last_active
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $userStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$userStats || $userStats['games_played'] == 0) {
            return null;
        }
        
        // Get user's rank
        $rankSql = "
            SELECT COUNT(*) + 1 as rank
            FROM (
                SELECT 
                    u.id,
                    COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN 1 ELSE 0 END), 0) as total_wins,
                    COALESCE(SUM(CASE WHEN g.status = 'completed' AND g.winner_id = u.id THEN g.prize_amount ELSE 0 END), 0) as total_earnings
                FROM users u
                LEFT JOIN games g ON u.id = g.player_id
                GROUP BY u.id
                HAVING COUNT(g.id) > 0
                ORDER BY total_wins DESC, total_earnings DESC
            ) ranked_users
            WHERE (
                total_wins > :user_wins OR 
                (total_wins = :user_wins AND total_earnings > :user_earnings)
            )
        ";
        
        $rankStmt = $conn->prepare($rankSql);
        $rankStmt->bindParam(':user_wins', $userStats['total_wins'], PDO::PARAM_INT);
        $rankStmt->bindParam(':user_earnings', $userStats['total_earnings'], PDO::PARAM_STR);
        $rankStmt->execute();
        
        $rankResult = $rankStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'rank' => (int)$rankResult['rank'],
            'username' => htmlspecialchars($userStats['username']),
            'avatar' => strtoupper(substr($userStats['username'], 0, 2)),
            'total_wins' => (int)$userStats['total_wins'],
            'total_earnings' => (float)$userStats['total_earnings'],
            'win_rate' => (float)$userStats['win_rate'],
            'games_played' => (int)$userStats['games_played'],
            'streak' => (int)$userStats['current_streak'],
            'status' => $userStats['status']
        ];
        
    } catch (PDOException $e) {
        error_log("Error fetching user rank: " . $e->getMessage());
        return null;
    }
}

// Function to get user achievements
function getUserAchievements($userId) {
    $conn = getPDOConnection();
    
    try {
        $achievements = [];
        
        // Check for first win
        $firstWinSql = "SELECT COUNT(*) as count FROM games WHERE winner_id = :user_id AND status = 'completed' LIMIT 1";
        $stmt = $conn->prepare($firstWinSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $firstWin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($firstWin['count'] > 0) {
            $achievements[] = ['name' => 'First Win', 'icon' => 'fa-trophy', 'description' => 'Win your first game', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'First Win', 'icon' => 'fa-trophy', 'description' => 'Win your first game', 'earned' => false];
        }
        
        // Check for streak master (10 wins in a row)
        $streakSql = "SELECT MAX(streak_length) as max_streak FROM game_streaks WHERE user_id = :user_id";
        $stmt = $conn->prepare($streakSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $maxStreak = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($maxStreak['max_streak'] >= 10) {
            $achievements[] = ['name' => 'Streak Master', 'icon' => 'fa-fire', 'description' => 'Win 10 games in a row', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'Streak Master', 'icon' => 'fa-fire', 'description' => 'Win 10 games in a row', 'earned' => false];
        }
        
        // Check for big winner (over 10,000 ETB)
        $earningsSql = "SELECT COALESCE(SUM(prize_amount), 0) as total_earnings FROM games WHERE winner_id = :user_id AND status = 'completed'";
        $stmt = $conn->prepare($earningsSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $totalEarnings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($totalEarnings['total_earnings'] >= 10000) {
            $achievements[] = ['name' => 'Big Winner', 'icon' => 'fa-coins', 'description' => 'Earn over 10,000 ETB', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'Big Winner', 'icon' => 'fa-coins', 'description' => 'Earn over 10,000 ETB', 'earned' => false];
        }
        
        // Check for dedicated player (100 games)
        $gamesSql = "SELECT COUNT(*) as game_count FROM games WHERE player_id = :user_id";
        $stmt = $conn->prepare($gamesSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $gameCount = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($gameCount['game_count'] >= 100) {
            $achievements[] = ['name' => 'Dedicated Player', 'icon' => 'fa-star', 'description' => 'Play 100 games', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'Dedicated Player', 'icon' => 'fa-star', 'description' => 'Play 100 games', 'earned' => false];
        }
        
        // Check for perfect score (100% win rate in a week)
        $perfectWeekSql = "
            SELECT 
                COUNT(*) as total_games,
                SUM(CASE WHEN winner_id = :user_id THEN 1 ELSE 0 END) as wins
            FROM games 
            WHERE player_id = :user_id 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            AND status = 'completed'
        ";
        $stmt = $conn->prepare($perfectWeekSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $weekStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($weekStats['total_games'] > 0 && $weekStats['wins'] == $weekStats['total_games']) {
            $achievements[] = ['name' => 'Perfect Score', 'icon' => 'fa-crown', 'description' => 'Achieve 100% win rate in a week', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'Perfect Score', 'icon' => 'fa-crown', 'description' => 'Achieve 100% win rate in a week', 'earned' => false];
        }
        
        // Check for social player (5 referrals)
        $referralSql = "SELECT COUNT(*) as referral_count FROM referrals WHERE referrer_id = :user_id AND status = 'completed'";
        $stmt = $conn->prepare($referralSql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $referralCount = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($referralCount['referral_count'] >= 5) {
            $achievements[] = ['name' => 'Social Player', 'icon' => 'fa-users', 'description' => 'Refer 5 friends', 'earned' => true];
        } else {
            $achievements[] = ['name' => 'Social Player', 'icon' => 'fa-users', 'description' => 'Refer 5 friends', 'earned' => false];
        }
        
        return $achievements;
        
    } catch (PDOException $e) {
        error_log("Error fetching user achievements: " . $e->getMessage());
        return [];
    }
}

// Get leaderboard data
$leaderboardData = getLeaderboardData(10, 'alltime');
$weeklyLeaderboard = getLeaderboardData(5, 'weekly');

// Get current user's rank and stats
$userRank = null;
if ($currentUser) {
    $userRank = getUserRankAndStats($currentUser['id']);
}

// Get user achievements (if logged in)
$achievements = [];
if ($currentUser) {
    $achievements = getUserAchievements($currentUser['id']);
} else {
    // Show default achievements for non-logged users
    $achievements = [
        ['name' => 'First Win', 'icon' => 'fa-trophy', 'description' => 'Win your first game', 'earned' => false],
        ['name' => 'Streak Master', 'icon' => 'fa-fire', 'description' => 'Win 10 games in a row', 'earned' => false],
        ['name' => 'Big Winner', 'icon' => 'fa-coins', 'description' => 'Earn over 10,000 ETB', 'earned' => false],
        ['name' => 'Dedicated Player', 'icon' => 'fa-star', 'description' => 'Play 100 games', 'earned' => false],
        ['name' => 'Perfect Score', 'icon' => 'fa-crown', 'description' => 'Achieve 100% win rate in a week', 'earned' => false],
        ['name' => 'Social Player', 'icon' => 'fa-users', 'description' => 'Refer 5 friends', 'earned' => false]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo Leaderboards - Top Ethiopian Bingo Players & Rankings</title>

    <!-- Logo Meta Tag -->
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- SEO Meta Tags -->
    <meta name="description" content="View NetSa Bingo leaderboards and rankings. See top Ethiopian bingo players, weekly winners, and compete for the highest scores. Track your progress and climb the rankings!">
    <meta name="keywords" content="NetSa Bingo leaderboards, Ethiopian bingo rankings, top bingo players Ethiopia, bingo winners, weekly bingo rankings, bingo player stats, Ethiopian gaming leaderboards, bingo competition">
    <meta name="author" content="NetSa Bingo">
    <meta name="robots" content="index, follow">
    <meta name="language" content="English, Amharic">
    <meta name="geo.region" content="ET">
    <meta name="geo.country" content="Ethiopia">

    <!-- Open Graph Tags -->
    <meta property="og:title" content="NetSa Bingo Leaderboards - Top Ethiopian Bingo Players & Rankings">
    <meta property="og:description" content="View NetSa Bingo leaderboards and rankings. See top Ethiopian bingo players, weekly winners, and compete for the highest scores.">
    <meta property="og:image" content="https://netsabingo.com/assets/images/logo.png">
    <meta property="og:url" content="https://netsabingo.com/leaderboard">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NetSa Bingo">
    <meta property="og:locale" content="en_US">

    <!-- Twitter Card Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="NetSa Bingo Leaderboards - Top Ethiopian Bingo Players">
    <meta name="twitter:description" content="View top Ethiopian bingo players and rankings. Compete for the highest scores in NetSa Bingo!">
    <meta name="twitter:image" content="https://netsabingo.com/assets/images/logo.png">

    <!-- Additional SEO Tags -->
    <link rel="canonical" href="https://netsabingo.com/leaderboard">
    <meta name="theme-color" content="#22c55e">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables - Same as betamount.php */
        :root {
            --bg-primary: #0a192f;
            --bg-secondary: #172a45;
            --bg-tertiary: #1e3a5f;
            --bg-table: rgba(23, 42, 69, 0.6);
            --bg-row: rgba(30, 58, 95, 0.4);
            --bg-row-hover: rgba(30, 58, 95, 0.6);
            --bg-card: rgba(23, 42, 69, 0.8);
            --text-primary: #ffffff;
            --text-secondary: #8892b0;
            --text-muted: #64748b;
            --accent-green: #22c55e;
            --accent-red: #ef4444;
            --accent-blue: #3b82f6;
            --accent-gold: #fbbf24;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow-table: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-glow: 0 0 30px rgba(34, 197, 94, 0.3);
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

        /* Header Navigation - Same as betamount.php */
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
            max-width: 1200px;
            width: 100%;
        }

        /* Page Title */
        .page-title {
            font-family: 'Inter', sans-serif;
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 20px;
        }

        .page-subtitle {
            font-family: 'Inter', sans-serif;
            font-size: 18px;
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 50px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Tab Navigation */
        .tab-navigation {
            display: flex;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 8px;
            margin-bottom: 30px;
            gap: 8px;
            align-items: center;
        }

        .tab-btn {
            flex: 1;
            background: transparent;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: var(--accent-green);
            color: white;
        }

        .tab-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
        }

        .refresh-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-primary);
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-left: 8px;
        }

        .refresh-btn:hover {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .refresh-btn.spinning {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Tab Content */
        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Leaderboard Table */
        .leaderboard-table {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-header {
            display: grid;
            grid-template-columns: 80px 2fr 1fr 1fr 1fr 1fr 80px;
            padding: 20px 24px;
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid var(--border-color);
        }

        .header-cell {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table-row {
            display: grid;
            grid-template-columns: 80px 2fr 1fr 1fr 1fr 1fr 80px;
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            align-items: center;
            transition: all 0.3s ease;
        }

        .table-row:last-child {
            border-bottom: none;
        }

        .table-row:hover {
            background: var(--bg-row-hover);
        }

        .table-row.current-user {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .table-cell {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 500;
            color: var(--text-primary);
        }

        /* Rank Display */
        .rank-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }

        .rank-1 {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #333;
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.5);
        }

        .rank-2 {
            background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
            color: #333;
            box-shadow: 0 0 20px rgba(192, 192, 192, 0.5);
        }

        .rank-3 {
            background: linear-gradient(135deg, #cd7f32, #e8a75d);
            color: white;
            box-shadow: 0 0 20px rgba(205, 127, 50, 0.5);
        }

        .rank-other {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }

        /* Player Info */
        .player-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .player-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color: white;
        }

        .player-avatar.default {
            background: linear-gradient(135deg, var(--accent-blue), #60a5fa);
        }

        .player-avatar.gold {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
        }

        .player-details {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .player-name {
            font-weight: 600;
            color: var(--text-primary);
        }

        .player-status {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .status-dot.online {
            background: var(--accent-green);
        }

        .status-dot.offline {
            background: var(--text-muted);
        }

        /* Stats Display */
        .stat-value {
            font-weight: 600;
            color: var(--text-primary);
        }

        .stat-value.wins {
            color: var(--accent-green);
        }

        .stat-value.earnings {
            color: var(--accent-gold);
        }

        .stat-value.win-rate {
            color: var(--accent-blue);
        }

        .stat-value.games {
            color: var(--text-secondary);
        }

        .stat-value.streak {
            color: var(--accent-red);
        }

        /* Streak Badge */
        .streak-badge {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            color: var(--accent-red);
        }

        .streak-badge i {
            font-size: 12px;
        }

        /* Achievements Section */
        .achievements-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .achievements-title {
            font-family: 'Inter', sans-serif;
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
            text-align: center;
        }

        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .achievement-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .achievement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .achievement-card.earned {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(59, 130, 246, 0.1));
            border-color: rgba(34, 197, 94, 0.3);
        }

        .achievement-card.locked {
            opacity: 0.7;
            background: rgba(255, 255, 255, 0.05);
        }

        .achievement-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 15px auto;
            position: relative;
        }

        .achievement-card.locked .achievement-icon {
            background: var(--bg-tertiary);
            color: var(--text-muted);
        }

        .achievement-card.earned .achievement-icon {
            box-shadow: 0 0 20px rgba(34, 197, 94, 0.5);
        }

        .achievement-status {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        .achievement-status.earned {
            background: var(--accent-green);
            color: white;
        }

        .achievement-status.locked {
            background: var(--text-muted);
            color: var(--bg-primary);
        }

        .achievement-name {
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .achievement-description {
            font-size: 14px;
            color: var(--text-secondary);
        }

        /* User Stats Card */
        .user-stats-card {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }

        .user-stats-title {
            font-family: 'Inter', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: white;
            margin-bottom: 20px;
        }

        .user-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
        }

        .user-stat-item {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            backdrop-filter: blur(10px);
        }

        .user-stat-value {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
        }

        .user-stat-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
        }

        /* Hide mobile elements on desktop by default */
        .mobile-header,
        .mobile-bottom-nav {
            display: none;
        }

        /* Mobile Design - Same as betamount.php */
        @media (max-width: 768px) {
            /* Show mobile elements */
            .mobile-header,
            .mobile-bottom-nav {
                display: flex;
            }

            /* Remove scrollbar */
            html, body {
                overflow-x: hidden;
                -ms-overflow-style: none;
                scrollbar-width: none;
            }

            html::-webkit-scrollbar,
            body::-webkit-scrollbar {
                display: none;
                width: 0;
                height: 0;
            }

            /* Mobile Header - Same as betamount.php */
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
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-balance-display {
                font-family: 'Inter', sans-serif;
                font-size: 18px;
                font-weight: 700;
                color: white;
                letter-spacing: 0.5px;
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
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-profile-btn {
                background: none;
                border: none;
                cursor: pointer;
                padding: 0;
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
                font-weight: 600;
                color: var(--bg-primary);
                border: 2px solid rgba(255, 255, 255, 0.3);
            }
            
            /* Hide desktop header */
            header {
                display: none;
            }

            /* Side Drawer Menu - Same as betamount.php */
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
                display: block;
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
                justify-content: left;
                color: #565d6d;
                background: transparent;
                text-decoration: none;
                font-family: 'Inter', sans-serif;
                font-size: 14px;
                line-height: 22px;
                font-weight: 400;
                gap: 8px;
                cursor: pointer;
                white-space: nowrap;
                border: none;
                width: 100%;
                position: relative;
                transition: all 0.2s ease;
            }
            
            .drawer-menu-item:hover,
            .drawer-menu-item.active {
                font-weight: 700;
                color: #193ce6;
                background: transparent;
            }
            
            .drawer-menu-item.active::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 4px;
                height: 100%;
                background: #193ce6;
                border-radius: 0;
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
            
            /* Mobile Bottom Navigation - Same as betamount.php */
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
                transition: all 0.2s ease;
                position: relative;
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
                fill: currentColor;
            }
            
            .mobile-nav-item:hover .mobile-nav-icon {
                color: rgba(255, 255, 255, 0.8);
            }
            
            .mobile-nav-text {
                display: none;
            }

            /* Mobile Content Adjustments */
            main {
                margin-top: 64px;
                margin-bottom: 100px;
                padding: 0;
                background: #0a192f;
            }

            .content-container {
                padding: 0 17px;
            }
            
            .page-title {
                font-size: 24px;
                font-weight: 600;
                margin: 0;
                padding: 20px 0;
                background: transparent;
                color: white;
                text-align: center;
            }

            .page-subtitle {
                font-size: 14px;
                padding: 0 10px 20px 10px;
                margin-bottom: 20px;
            }

            .tab-navigation {
                background: #172a45;
                border-radius: 12px;
                padding: 6px;
                margin-bottom: 20px;
                gap: 6px;
            }

            .tab-btn {
                padding: 10px 15px;
                font-size: 14px;
                font-weight: 600;
            }

            .leaderboard-table {
                background: #172a45;
                border-radius: 12px;
                margin-bottom: 20px;
                overflow-x: auto;
            }

            .table-header {
                grid-template-columns: 60px 2fr 1fr 1fr 60px;
                padding: 15px 17px;
                min-width: 500px;
            }

            .table-row {
                grid-template-columns: 60px 2fr 1fr 1fr 60px;
                padding: 15px 17px;
                min-width: 500px;
            }

            .header-cell:nth-child(4),
            .header-cell:nth-child(5),
            .table-cell:nth-child(4),
            .table-cell:nth-child(5) {
                display: none;
            }

            .table-cell {
                font-size: 13px;
            }

            .rank-badge {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }

            .player-avatar {
                width: 32px;
                height: 32px;
                font-size: 12px;
            }

            .player-name {
                font-size: 14px;
                font-weight: 600;
            }

            .player-status {
                font-size: 11px;
            }

            .stat-value {
                font-size: 13px;
            }

            .streak-badge {
                font-size: 12px;
                padding: 3px 6px;
            }

            .achievements-section {
                background: #172a45;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
            }

            .achievements-title {
                font-size: 20px;
                font-weight: 600;
                margin-bottom: 15px;
            }

            .achievements-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .achievement-card {
                background: #1e3a5f;
                border-radius: 12px;
                padding: 15px;
            }

            .achievement-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
                margin-bottom: 12px;
            }

            .achievement-name {
                font-size: 14px;
                font-weight: 600;
                margin-bottom: 6px;
            }

            .achievement-description {
                font-size: 12px;
            }

            .user-stats-card {
                background: linear-gradient(135deg, #22c55e, #3b82f6);
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
            }

            .user-stats-title {
                font-size: 18px;
                font-weight: 600;
                margin-bottom: 15px;
            }

            .user-stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .user-stat-item {
                padding: 15px;
            }

            .user-stat-value {
                font-size: 20px;
                font-weight: 700;
            }

            .user-stat-label {
                font-size: 12px;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 20px;
            }

            .tab-btn {
                font-size: 13px;
                padding: 8px 12px;
            }

            .achievements-grid {
                grid-template-columns: 1fr;
            }

            .user-stats-grid {
                grid-template-columns: 1fr;
            }

            .table-header {
                padding: 12px 15px;
            }

            .table-row {
                padding: 12px 15px;
            }
        }

        /* Social Media Sharing Styles */
        .social-sharing-section {
            padding: 60px 0;
            background: var(--bg-secondary);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .social-sharing-section h2 {
            color: var(--text-primary);
            text-align: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .social-sharing-section > div > p {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .social-share-buttons {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
            max-width: 800px;
            margin: 0 auto;
        }

        .share-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 16px 20px;
            background: var(--bg-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 80px;
            font-size: 14px;
            font-weight: 500;
        }

        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            border-color: var(--accent-green);
        }

        .share-btn i {
            font-size: 20px;
            margin-bottom: 4px;
        }

        .share-btn.facebook { color: #1877f2; }
        .share-btn.facebook:hover { background: rgba(24, 119, 242, 0.1); }

        .share-btn.telegram { color: #0088cc; }
        .share-btn.telegram:hover { background: rgba(0, 136, 204, 0.1); }

        .share-btn.instagram { color: #e4405f; }
        .share-btn.instagram:hover { background: rgba(228, 64, 95, 0.1); }

        .share-btn.tiktok { color: #000000; }
        .share-btn.tiktok:hover { background: rgba(0, 0, 0, 0.1); }

        .share-btn.twitter { color: #1da1f2; }
        .share-btn.twitter:hover { background: rgba(29, 161, 242, 0.1); }

        .share-btn.whatsapp { color: #25d366; }
        .share-btn.whatsapp:hover { background: rgba(37, 211, 102, 0.1); }

        .share-btn.copy-link { color: var(--accent-green); }
        .share-btn.copy-link:hover { background: rgba(34, 197, 94, 0.1); }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .social-share-buttons {
                gap: 12px;
                padding: 0 20px;
            }

            .share-btn {
                padding: 12px 16px;
                min-width: 70px;
                font-size: 12px;
            }

            .share-btn i {
                font-size: 18px;
            }

            .share-btn span {
                font-size: 11px;
            }
        }

        @media (max-width: 480px) {
            .social-share-buttons {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            .share-btn {
                padding: 10px 12px;
                min-width: auto;
                flex: 1;
            }

            .share-btn span {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header Navigation - Same as betamount.php -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="betamount.php" class="nav-link">How To Play</a></li>
                <li><a href="leaderboard.php" class="nav-link active">Leaderboards</a></li>
                <li><a href="help.php" class="nav-link">Help</a></li>
                <li><a href="referrals.php" class="nav-link">Referrals</a></li>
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

    <!-- Mobile Header - Same as betamount.php -->
    <div class="mobile-header">
        <!-- Left Side -->
        <div class="mobile-header-left">
            <button class="hamburger-btn" onclick="toggleDrawer()" aria-label="Open menu">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-balance-display">ETB <?php echo number_format($balance, 2); ?></div>
        </div>

        <!-- Right Side -->
        <div class="mobile-header-right">
            <button class="mobile-lang-btn" onclick="toggleLanguage()" aria-label="Change language">
                <i class="fas fa-globe"></i>
            </button>
            <button class="mobile-profile-btn" onclick="goToProfile()" aria-label="Profile">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Side Drawer Menu - Same as betamount.php -->
    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="side-drawer" id="sideDrawer">
        <a href="home.php" class="drawer-menu-item">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>
        <a href="betamount.php" class="drawer-menu-item">
            <i class="fas fa-play-circle"></i>
            <span>How to play</span>
        </a>
        <a href="help.php" class="drawer-menu-item">
            <i class="fas fa-question-circle"></i>
            <span>help</span>
        </a>
        <a href="leaderboard.php" class="drawer-menu-item active">
            <i class="fas fa-trophy"></i>
            <span>Leaderboards</span>
        </a>
        <a href="history.php" class="drawer-menu-item">
            <i class="fas fa-history"></i>
            <span>History</span>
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

    <!-- Main Content -->
    <main>
        <div class="content-container">
            <!-- Page Title -->
            <h1 class="page-title">Leaderboards</h1>
            <p class="page-subtitle">Track your progress, compete with top players, and see how you rank among the best NetSa Bingo players in Ethiopia!</p>

            <!-- User Stats Card (if logged in) -->
            <?php if ($userRank): ?>
                <div class="user-stats-card">
                    <h2 class="user-stats-title">Your Current Stats</h2>
                    <div class="user-stats-grid">
                        <div class="user-stat-item">
                            <div class="user-stat-value">#<?php echo $userRank['rank']; ?></div>
                            <div class="user-stat-label">Your Rank</div>
                        </div>
                        <div class="user-stat-item">
                            <div class="user-stat-value"><?php echo $userRank['total_wins']; ?></div>
                            <div class="user-stat-label">Total Wins</div>
                        </div>
                        <div class="user-stat-item">
                            <div class="user-stat-value"><?php echo number_format($userRank['total_earnings'], 0); ?></div>
                            <div class="user-stat-label">Total Earnings</div>
                        </div>
                        <div class="user-stat-item">
                            <div class="user-stat-value"><?php echo $userRank['win_rate']; ?>%</div>
                            <div class="user-stat-label">Win Rate</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <button class="tab-btn active" onclick="switchTab('alltime')">All Time</button>
                <button class="tab-btn" onclick="switchTab('weekly')">This Week</button>
                <button class="tab-btn" onclick="switchTab('achievements')">Achievements</button>
                <button class="refresh-btn" onclick="refreshLeaderboard()" title="Refresh Leaderboard">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>

            <!-- All Time Tab -->
            <div id="alltimeTab" class="tab-content active">
                <div class="leaderboard-table">
                    <!-- Table Header -->
                    <div class="table-header">
                        <div class="header-cell">Rank</div>
                        <div class="header-cell">Player</div>
                        <div class="header-cell">Wins</div>
                        <div class="header-cell">Earnings</div>
                        <div class="header-cell">Win Rate</div>
                        <div class="header-cell">Games</div>
                        <div class="header-cell">Streak</div>
                    </div>

                    <!-- Table Rows -->
                    <?php foreach ($leaderboardData as $player): ?>
                        <div class="table-row <?php echo ($userRank && $player['username'] === $userRank['username']) ? 'current-user' : ''; ?>">
                            <div class="table-cell">
                                <div class="rank-badge <?php echo $player['rank'] <= 3 ? 'rank-' . $player['rank'] : 'rank-other'; ?>">
                                    <?php echo $player['rank']; ?>
                                </div>
                            </div>
                            <div class="table-cell">
                                <div class="player-info">
                                    <div class="player-avatar <?php echo $player['rank'] <= 3 ? 'gold' : 'default'; ?>">
                                        <?php echo $player['avatar']; ?>
                                    </div>
                                    <div class="player-details">
                                        <div class="player-name"><?php echo $player['username']; ?></div>
                                        <div class="player-status">
                                            <span class="status-dot <?php echo $player['status']; ?>"></span>
                                            <span><?php echo ucfirst($player['status']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value wins"><?php echo $player['total_wins']; ?></span>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value earnings">ETB <?php echo number_format($player['total_earnings'], 0); ?></span>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value win-rate"><?php echo $player['win_rate']; ?>%</span>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value games"><?php echo $player['games_played']; ?></span>
                            </div>
                            <div class="table-cell">
                                <?php if ($player['streak'] > 0): ?>
                                    <div class="streak-badge">
                                        <i class="fas fa-fire"></i>
                                        <?php echo $player['streak']; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="stat-value streak">-</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Weekly Tab -->
            <div id="weeklyTab" class="tab-content">
                <div class="leaderboard-table">
                    <!-- Table Header -->
                    <div class="table-header">
                        <div class="header-cell">Rank</div>
                        <div class="header-cell">Player</div>
                        <div class="header-cell">Weekly Wins</div>
                        <div class="header-cell">Weekly Earnings</div>
                        <div class="header-cell">Win Rate</div>
                    </div>

                    <!-- Table Rows -->
                    <?php foreach ($weeklyLeaderboard as $player): ?>
                        <div class="table-row">
                            <div class="table-cell">
                                <div class="rank-badge <?php echo $player['rank'] <= 3 ? 'rank-' . $player['rank'] : 'rank-other'; ?>">
                                    <?php echo $player['rank']; ?>
                                </div>
                            </div>
                            <div class="table-cell">
                                <div class="player-info">
                                    <div class="player-avatar <?php echo $player['rank'] <= 3 ? 'gold' : 'default'; ?>">
                                        <?php echo $player['avatar']; ?>
                                    </div>
                                    <div class="player-details">
                                        <div class="player-name"><?php echo $player['username']; ?></div>
                                        <div class="player-status">
                                            <span class="status-dot online"></span>
                                            <span>Online</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value wins"><?php echo $player['weekly_wins']; ?></span>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value earnings">ETB <?php echo number_format($player['weekly_earnings'], 0); ?></span>
                            </div>
                            <div class="table-cell">
                                <span class="stat-value win-rate"><?php echo $player['win_rate']; ?>%</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Achievements Tab -->
            <div id="achievementsTab" class="tab-content">
                <div class="achievements-section">
                    <h2 class="achievements-title">
                        <?php if ($currentUser): ?>
                            Your Achievement Progress
                        <?php else: ?>
                            Achievement Badges
                        <?php endif; ?>
                    </h2>
                    <div class="achievements-grid">
                        <?php foreach ($achievements as $achievement): ?>
                            <div class="achievement-card <?php echo $achievement['earned'] ? 'earned' : 'locked'; ?>">
                                <div class="achievement-status <?php echo $achievement['earned'] ? 'earned' : 'locked'; ?>">
                                    <i class="fas <?php echo $achievement['earned'] ? 'fa-check' : 'fa-lock'; ?>"></i>
                                </div>
                                <div class="achievement-icon">
                                    <i class="fas <?php echo $achievement['icon']; ?>"></i>
                                </div>
                                <div class="achievement-name"><?php echo $achievement['name']; ?></div>
                                <div class="achievement-description"><?php echo $achievement['description']; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!$currentUser): ?>
                        <p style="text-align: center; color: var(--text-secondary); margin-top: 20px;">
                            <i class="fas fa-info-circle"></i> 
                            <a href="login.php" style="color: var(--accent-green); text-decoration: none;">Sign in</a> to track your achievement progress
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Social Media Sharing Section -->
    <section class="social-sharing-section">
        <div class="container">
            <h2>Share NetSa Bingo Leaderboards</h2>
            <p>Show off your ranking and invite friends to compete!</p>
            <div class="social-share-buttons">
                <!-- Facebook -->
                <button class="share-btn facebook" onclick="shareOnSocial('facebook')" aria-label="Share on Facebook">
                    <i class="fab fa-facebook-f"></i>
                    <span>Facebook</span>
                </button>

                <!-- Telegram -->
                <button class="share-btn telegram" onclick="shareOnSocial('telegram')" aria-label="Share on Telegram">
                    <i class="fab fa-telegram"></i>
                    <span>Telegram</span>
                </button>

                <!-- Instagram -->
                <button class="share-btn instagram" onclick="shareOnSocial('instagram')" aria-label="Share on Instagram">
                    <i class="fab fa-instagram"></i>
                    <span>Instagram</span>
                </button>

                <!-- TikTok -->
                <button class="share-btn tiktok" onclick="shareOnSocial('tiktok')" aria-label="Share on TikTok">
                    <i class="fab fa-tiktok"></i>
                    <span>TikTok</span>
                </button>

                <!-- Twitter/X -->
                <button class="share-btn twitter" onclick="shareOnSocial('twitter')" aria-label="Share on Twitter">
                    <i class="fab fa-twitter"></i>
                    <span>Twitter</span>
                </button>

                <!-- WhatsApp -->
                <button class="share-btn whatsapp" onclick="shareOnSocial('whatsapp')" aria-label="Share on WhatsApp">
                    <i class="fab fa-whatsapp"></i>
                    <span>WhatsApp</span>
                </button>

                <!-- Copy Link -->
                <button class="share-btn copy-link" onclick="copyShareLink()" aria-label="Copy link">
                    <i class="fas fa-link"></i>
                    <span>Copy Link</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Mobile Bottom Navigation - Same as betamount.php -->
    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item" aria-label="Home">
            <i class="fas fa-home mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Trophy (Active) -->
        <a href="leaderboard.php" class="mobile-nav-item active" aria-label="Leaderboard" aria-current="page">
            <i class="fas fa-trophy mobile-nav-icon" aria-hidden="true"></i>
        </a>

        <!-- Chart/Stats -->
        <a href="game.php" class="mobile-nav-item" aria-label="Game">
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
    </nav>

    <script>
        // Social Media Sharing Functions
        function shareOnSocial(platform) {
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent('Check out the NetSa Bingo Leaderboards - Can you top the rankings?');
            const description = encodeURIComponent('Join NetSa Bingo and compete with players across Ethiopia. See who\'s winning big!');

            let shareUrl = '';

            switch(platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
                    break;
                case 'telegram':
                    shareUrl = `https://t.me/share/url?url=${url}&text=${title}`;
                    break;
                case 'instagram':
                    copyShareLink();
                    alert('Instagram link copied! You can now paste it in your Instagram story or post.');
                    return;
                case 'tiktok':
                    copyShareLink();
                    alert('Link copied! You can now share it on TikTok.');
                    return;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}&hashtags=NetSaBingo,Leaderboard,Ethiopia`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${title}%20${url}`;
                    break;
            }

            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
            }
        }

        function copyShareLink() {
            const url = window.location.href;

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(() => {
                    showShareToast('Link copied to clipboard!');
                }).catch(() => {
                    fallbackCopyTextToClipboard(url);
                });
            } else {
                fallbackCopyTextToClipboard(url);
            }
        }

        function fallbackCopyTextToClipboard(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();

            try {
                document.execCommand('copy');
                showShareToast('Link copied to clipboard!');
            } catch (err) {
                showShareToast('Failed to copy link. Please copy manually: ' + text);
            }

            document.body.removeChild(textArea);
        }

        function showShareToast(message) {
            const existingToast = document.getElementById('shareToast');
            if (existingToast) {
                existingToast.remove();
            }

            const toast = document.createElement('div');
            toast.id = 'shareToast';
            toast.innerHTML = `
                <div class="share-toast-content">
                    <i class="fas fa-check-circle"></i>
                    <span>${message}</span>
                </div>
            `;

            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: rgba(34, 197, 94, 0.95);
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                z-index: 10000;
                font-size: 14px;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
                animation: slideInRight 0.3s ease-out;
            `;

            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                .share-toast-content {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .share-toast-content i {
                    font-size: 16px;
                }
            `;
            document.head.appendChild(style);

            document.body.appendChild(toast);

            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.animation = 'slideOutRight 0.3s ease-in forwards';
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.parentNode.removeChild(toast);
                        }
                    }, 300);
                }
            }, 3000);

            style.textContent += `
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
        }

        // Tab switching functionality
        function switchTab(tabName) {
            // Remove active class from all tabs and buttons
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to selected tab and button
            document.getElementById(tabName + 'Tab').classList.add('active');
            
            // Find and activate the corresponding button
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                if (btn.textContent.toLowerCase().includes(tabName)) {
                    btn.classList.add('active');
                }
            });
        }

        // Profile Dropdown Toggle - Same as betamount.php
        function toggleProfile() {
            const menu = document.getElementById('profileMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Language Toggle - Same as betamount.php
        function toggleLanguage() {
            console.log('Language toggle clicked');
        }

        // Drawer Toggle - Same as betamount.php
        function toggleDrawer() {
            const drawer = document.getElementById('sideDrawer');
            const overlay = document.getElementById('drawerOverlay');
            
            drawer.classList.toggle('open');
            overlay.classList.toggle('active');
        }

        // Navigation Functions - Same as betamount.php
        function goToWallet() {
            window.location.href = 'wallet.php';
        }

        function goToProfile() {
            window.location.href = 'profile.php';
        }

        // Close profile menu when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            const profileMenu = document.getElementById('profileMenu');
            
            if (profileDropdown && !profileDropdown.contains(event.target)) {
                profileMenu.style.display = 'none';
            }
        });

        // Smooth scroll for mobile navigation
        document.querySelectorAll('.mobile-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (this.getAttribute('href') === '#') {
                    e.preventDefault();
                }
            });
        });

        // Refresh leaderboard data
        function refreshLeaderboard() {
            const refreshBtn = document.querySelector('.refresh-btn');
            refreshBtn.classList.add('spinning');
            
            // Show loading state
            const activeTab = document.querySelector('.tab-content.active');
            const originalContent = activeTab.innerHTML;
            
            // Simulate loading (in real implementation, this would be an AJAX call)
            setTimeout(() => {
                // Reload the page to get fresh data from the server
                window.location.reload();
            }, 1000);
            
            console.log('Refreshing leaderboard data...');
        }

        // Auto-refresh every 60 seconds
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                refreshLeaderboard();
            }
        }, 60000);

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Press 'R' to refresh
            if (e.key === 'r' && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const activeElement = document.activeElement;
                if (activeElement.tagName !== 'INPUT' && activeElement.tagName !== 'TEXTAREA') {
                    e.preventDefault();
                    refreshLeaderboard();
                }
            }
            
            // Press numbers 1-3 to switch tabs
            if (e.key === '1') switchTab('alltime');
            if (e.key === '2') switchTab('weekly');
            if (e.key === '3') switchTab('achievements');
        });
    </script>
</body>
</html>
