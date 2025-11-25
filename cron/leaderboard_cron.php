<?php
/**
 * Cron Job for Automatic Leaderboard Updates
 * This script should be run periodically to update leaderboard rankings
 * 
 * Recommended schedules:
 * - Every minute for real-time updates: * * * * *
 * - Every 5 minutes for frequent updates: */5 * * * *
 * - Every hour for hourly updates: 0 * * * *
 * - Daily at midnight for daily resets: 0 0 * * *
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/leaderboard_functions.php';

// Set execution time limit
set_time_limit(300); // 5 minutes

// Log function
function logCron($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    echo $logMessage;
    file_put_contents(__DIR__ . '/../logs/leaderboard_cron.log', $logMessage, FILE_APPEND | LOCK_EX);
}

// Check if script is already running
$lockFile = __DIR__ . '/leaderboard_cron.lock';
if (file_exists($lockFile)) {
    $lockTime = filemtime($lockFile);
    if (time() - $lockTime < 300) { // If lock is less than 5 minutes old
        logCron("Script already running. Exiting.");
        exit(1);
    } else {
        // Lock is stale, remove it
        unlink($lockFile);
    }
}

// Create lock file
touch($lockFile);

try {
    logCron("Starting leaderboard cron job");
    
    $conn = getConnection();
    $leaderboardManager = new LeaderboardManager();
    
    // Get settings
    $settings = getLeaderboardSettings();
    $autoRefreshInterval = $settings['auto_refresh_interval'] ?? 60;
    
    // 1. Update all-time leaderboard
    logCron("Updating all-time leaderboard");
    updateAllTimeLeaderboard($conn);
    
    // 2. Update daily leaderboard
    logCron("Updating daily leaderboard");
    updateDailyLeaderboard($conn);
    
    // 3. Update weekly leaderboard
    logCron("Updating weekly leaderboard");
    updateWeeklyLeaderboard($conn);
    
    // 4. Update monthly leaderboard
    logCron("Updating monthly leaderboard");
    updateMonthlyLeaderboard($conn);
    
    // 5. Check for daily reset (if configured)
    $resetTime = $settings['reset_daily_time'] ?? '00:00';
    if (shouldResetDaily($resetTime)) {
        logCron("Performing daily leaderboard reset");
        resetDailyLeaderboard($conn);
    }
    
    // 6. Check for weekly reset (if configured)
    $resetDay = $settings['reset_weekly_day'] ?? 'monday';
    if (shouldResetWeekly($resetDay)) {
        logCron("Performing weekly leaderboard reset");
        resetWeeklyLeaderboard($conn);
    }
    
    // 7. Check for monthly reset (if configured)
    $resetDay = $settings['reset_monthly_day'] ?? 1;
    if (shouldResetMonthly($resetDay)) {
        logCron("Performing monthly leaderboard reset");
        resetMonthlyLeaderboard($conn);
    }
    
    // 8. Update top players cache
    logCron("Updating top players cache");
    updateTopPlayersCache($conn);
    
    // 9. Create leaderboard snapshot
    logCron("Creating leaderboard snapshot");
    createLeaderboardSnapshot($conn);
    
    // 10. Clean up old data
    logCron("Cleaning up old data");
    cleanupOldData($conn);
    
    // 11. Update achievement progress
    logCron("Updating achievement progress");
    updateAchievementProgress($conn);
    
    logCron("Leaderboard cron job completed successfully");
    
} catch (Exception $e) {
    logCron("ERROR: " . $e->getMessage());
    exit(1);
} finally {
    // Remove lock file
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}

/**
 * Update all-time leaderboard
 */
function updateAllTimeLeaderboard($conn) {
    try {
        $conn->begin_transaction();
        
        // Calculate all-time stats
        $stmt = $conn->prepare("
            INSERT INTO leaderboard (period_type, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            SELECT 
                'all_time' as period_type,
                gh.user_id,
                SUM(CASE 
                    WHEN gh.game_status = 'won' THEN gh.prize_amount * 10
                    ELSE gh.stake_amount * 0.5
                END) as score,
                COUNT(*) as games_played,
                SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                SUM(gh.prize_amount) as total_winnings,
                SUM(gh.stake_amount) as total_spent,
                0 as rank
            FROM game_history gh
            JOIN users u ON gh.user_id = u.id AND u.status = 'active'
            GROUP BY gh.user_id
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                games_played = VALUES(games_played),
                games_won = VALUES(games_won),
                total_winnings = VALUES(total_winnings),
                total_spent = VALUES(total_spent),
                win_rate = ROUND((games_won / games_played) * 100, 2),
                avg_score = ROUND(score / games_played, 2),
                last_calculated = CURRENT_TIMESTAMP
        ");
        $stmt->execute();
        
        // Update ranks
        updateRanks($conn, 'all_time');
        
        $conn->commit();
        logCron("All-time leaderboard updated successfully");
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception("Failed to update all-time leaderboard: " . $e->getMessage());
    }
}

/**
 * Update daily leaderboard
 */
function updateDailyLeaderboard($conn) {
    try {
        $conn->begin_transaction();
        
        $today = date('Y-m-d');
        
        $stmt = $conn->prepare("
            INSERT INTO leaderboard (period_type, period_start, period_end, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            SELECT 
                'daily' as period_type,
                ? as period_start,
                ? as period_end,
                gh.user_id,
                SUM(CASE 
                    WHEN gh.game_status = 'won' THEN gh.prize_amount * 10
                    ELSE gh.stake_amount * 0.5
                END) as score,
                COUNT(*) as games_played,
                SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                SUM(gh.prize_amount) as total_winnings,
                SUM(gh.stake_amount) as total_spent,
                0 as rank
            FROM game_history gh
            JOIN users u ON gh.user_id = u.id AND u.status = 'active'
            WHERE DATE(gh.created_at) = ?
            GROUP BY gh.user_id
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                games_played = VALUES(games_played),
                games_won = VALUES(games_won),
                total_winnings = VALUES(total_winnings),
                total_spent = VALUES(total_spent),
                win_rate = ROUND((games_won / games_played) * 100, 2),
                avg_score = ROUND(score / games_played, 2),
                last_calculated = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("sss", $today, $today, $today);
        $stmt->execute();
        
        // Update ranks
        updateRanks($conn, 'daily');
        
        $conn->commit();
        logCron("Daily leaderboard updated successfully");
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception("Failed to update daily leaderboard: " . $e->getMessage());
    }
}

/**
 * Update weekly leaderboard
 */
function updateWeeklyLeaderboard($conn) {
    try {
        $conn->begin_transaction();
        
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        
        $stmt = $conn->prepare("
            INSERT INTO leaderboard (period_type, period_start, period_end, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            SELECT 
                'weekly' as period_type,
                ? as period_start,
                ? as period_end,
                gh.user_id,
                SUM(CASE 
                    WHEN gh.game_status = 'won' THEN gh.prize_amount * 10
                    ELSE gh.stake_amount * 0.5
                END) as score,
                COUNT(*) as games_played,
                SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                SUM(gh.prize_amount) as total_winnings,
                SUM(gh.stake_amount) as total_spent,
                0 as rank
            FROM game_history gh
            JOIN users u ON gh.user_id = u.id AND u.status = 'active'
            WHERE DATE(gh.created_at) >= ? AND DATE(gh.created_at) <= ?
            GROUP BY gh.user_id
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                games_played = VALUES(games_played),
                games_won = VALUES(games_won),
                total_winnings = VALUES(total_winnings),
                total_spent = VALUES(total_spent),
                win_rate = ROUND((games_won / games_played) * 100, 2),
                avg_score = ROUND(score / games_played, 2),
                last_calculated = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("ssss", $weekStart, $weekEnd, $weekStart, $weekEnd);
        $stmt->execute();
        
        // Update ranks
        updateRanks($conn, 'weekly');
        
        $conn->commit();
        logCron("Weekly leaderboard updated successfully");
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception("Failed to update weekly leaderboard: " . $e->getMessage());
    }
}

/**
 * Update monthly leaderboard
 */
function updateMonthlyLeaderboard($conn) {
    try {
        $conn->begin_transaction();
        
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        
        $stmt = $conn->prepare("
            INSERT INTO leaderboard (period_type, period_start, period_end, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            SELECT 
                'monthly' as period_type,
                ? as period_start,
                ? as period_end,
                gh.user_id,
                SUM(CASE 
                    WHEN gh.game_status = 'won' THEN gh.prize_amount * 10
                    ELSE gh.stake_amount * 0.5
                END) as score,
                COUNT(*) as games_played,
                SUM(CASE WHEN gh.game_status = 'won' THEN 1 ELSE 0 END) as games_won,
                SUM(gh.prize_amount) as total_winnings,
                SUM(gh.stake_amount) as total_spent,
                0 as rank
            FROM game_history gh
            JOIN users u ON gh.user_id = u.id AND u.status = 'active'
            WHERE DATE(gh.created_at) >= ? AND DATE(gh.created_at) <= ?
            GROUP BY gh.user_id
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                games_played = VALUES(games_played),
                games_won = VALUES(games_won),
                total_winnings = VALUES(total_winnings),
                total_spent = VALUES(total_spent),
                win_rate = ROUND((games_won / games_played) * 100, 2),
                avg_score = ROUND(score / games_played, 2),
                last_calculated = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("ssss", $monthStart, $monthEnd, $monthStart, $monthEnd);
        $stmt->execute();
        
        // Update ranks
        updateRanks($conn, 'monthly');
        
        $conn->commit();
        logCron("Monthly leaderboard updated successfully");
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception("Failed to update monthly leaderboard: " . $e->getMessage());
    }
}

/**
 * Update ranks for a specific period
 */
function updateRanks($conn, $period) {
    $stmt = $conn->prepare("
        UPDATE leaderboard l1
        JOIN (
            SELECT user_id, ROW_NUMBER() OVER (ORDER BY score DESC, games_won DESC, games_played ASC) as new_rank
            FROM leaderboard 
            WHERE period_type = ?
        ) l2 ON l1.user_id = l2.user_id AND l1.period_type = ?
        SET l1.rank = l2.new_rank
    ");
    $stmt->bind_param("ss", $period, $period);
    $stmt->execute();
}

/**
 * Check if daily reset should occur
 */
function shouldResetDaily($resetTime) {
    $currentTime = date('H:i');
    $lastReset = getLastResetTime('daily');
    
    // Check if current time matches reset time and we haven't reset today
    if ($currentTime === $resetTime && date('Y-m-d') !== $lastReset) {
        return true;
    }
    
    return false;
}

/**
 * Check if weekly reset should occur
 */
function shouldResetWeekly($resetDay) {
    $currentDay = strtolower(date('l'));
    $lastReset = getLastResetTime('weekly');
    
    // Check if current day matches reset day and we haven't reset this week
    if ($currentDay === $resetDay && date('Y-W') !== $lastReset) {
        return true;
    }
    
    return false;
}

/**
 * Check if monthly reset should occur
 */
function shouldResetMonthly($resetDay) {
    $currentDay = intval(date('d'));
    $lastReset = getLastResetTime('monthly');
    
    // Check if current day matches reset day and we haven't reset this month
    if ($currentDay === $resetDay && date('Y-m') !== $lastReset) {
        return true;
    }
    
    return false;
}

/**
 * Get last reset time for a period
 */
function getLastResetTime($period) {
    $resetFile = __DIR__ . "/../logs/last_reset_$period.txt";
    if (file_exists($resetFile)) {
        return trim(file_get_contents($resetFile));
    }
    return '';
}

/**
 * Update last reset time
 */
function updateLastResetTime($period) {
    $resetFile = __DIR__ . "/../logs/last_reset_$period.txt";
    
    if ($period === 'daily') {
        file_put_contents($resetFile, date('Y-m-d'));
    } elseif ($period === 'weekly') {
        file_put_contents($resetFile, date('Y-W'));
    } elseif ($period === 'monthly') {
        file_put_contents($resetFile, date('Y-m'));
    }
}

/**
 * Reset daily leaderboard
 */
function resetDailyLeaderboard($conn) {
    $stmt = $conn->prepare("DELETE FROM leaderboard WHERE period_type = 'daily'");
    $stmt->execute();
    updateLastResetTime('daily');
    logCron("Daily leaderboard reset completed");
}

/**
 * Reset weekly leaderboard
 */
function resetWeeklyLeaderboard($conn) {
    $stmt = $conn->prepare("DELETE FROM leaderboard WHERE period_type = 'weekly'");
    $stmt->execute();
    updateLastResetTime('weekly');
    logCron("Weekly leaderboard reset completed");
}

/**
 * Reset monthly leaderboard
 */
function resetMonthlyLeaderboard($conn) {
    $stmt = $conn->prepare("DELETE FROM leaderboard WHERE period_type = 'monthly'");
    $stmt->execute();
    updateLastResetTime('monthly');
    logCron("Monthly leaderboard reset completed");
}

/**
 * Update top players cache
 */
function updateTopPlayersCache($conn) {
    // Clear existing cache
    $stmt = $conn->prepare("DELETE FROM top_players");
    $stmt->execute();
    
    // Update games played metric
    $stmt = $conn->prepare("
        INSERT INTO top_players (user_id, metric, value)
        SELECT 
            user_id,
            'games_played' as metric,
            COUNT(*) as value
        FROM game_history
        GROUP BY user_id
    ");
    $stmt->execute();
    
    // Update wins metric
    $stmt = $conn->prepare("
        INSERT INTO top_players (user_id, metric, value)
        SELECT 
            user_id,
            'wins' as metric,
            SUM(CASE WHEN game_status = 'won' THEN 1 ELSE 0 END) as value
        FROM game_history
        GROUP BY user_id
    ");
    $stmt->execute();
    
    // Update earnings metric
    $stmt = $conn->prepare("
        INSERT INTO top_players (user_id, metric, value)
        SELECT 
            user_id,
            'earnings' as metric,
            SUM(prize_amount) as value
        FROM game_history
        GROUP BY user_id
    ");
    $stmt->execute();
    
    logCron("Top players cache updated");
}

/**
 * Create leaderboard snapshot
 */
function createLeaderboardSnapshot($conn) {
    $periods = ['daily', 'weekly', 'monthly', 'all_time'];
    
    foreach ($periods as $period) {
        $stmt = $conn->prepare("
            SELECT * FROM leaderboard WHERE period_type = ? ORDER BY rank ASC LIMIT 100
        ");
        $stmt->bind_param("s", $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $snapshotData = [];
        while ($row = $result->fetch_assoc()) {
            $snapshotData[] = $row;
        }
        
        if (!empty($snapshotData)) {
            $jsonData = json_encode($snapshotData);
            $totalPlayers = count($snapshotData);
            
            $periodStart = date('Y-m-d');
            $periodEnd = date('Y-m-d');
            
            $stmt = $conn->prepare("
                INSERT INTO leaderboard_snapshots (period_type, period_start, period_end, snapshot_data, total_players)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssi", $period, $periodStart, $periodEnd, $jsonData, $totalPlayers);
            $stmt->execute();
        }
    }
    
    logCron("Leaderboard snapshots created");
}

/**
 * Clean up old data
 */
function cleanupOldData($conn) {
    // Delete snapshots older than 30 days
    $stmt = $conn->prepare("DELETE FROM leaderboard_snapshots WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    
    // Delete old user achievement progress (expired)
    $stmt = $conn->prepare("DELETE FROM user_achievements WHERE expires_at IS NOT NULL AND expires_at < NOW()");
    $stmt->execute();
    
    logCron("Old data cleanup completed");
}

/**
 * Update achievement progress for all users
 */
function updateAchievementProgress($conn) {
    // Get all active achievements
    $stmt = $conn->prepare("SELECT * FROM achievements WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($achievement = $result->fetch_assoc()) {
        // Get users who might qualify for this achievement
        $users = getUsersForAchievement($conn, $achievement);
        
        foreach ($users as $userId) {
            $progress = calculateAchievementProgress($conn, $achievement, $userId);
            
            if ($progress >= $achievement['target_value']) {
                // Award achievement if not already awarded
                $stmt = $conn->prepare("
                    INSERT INTO user_achievements (user_id, achievement_id, progress, is_completed, completed_at)
                    VALUES (?, ?, ?, 1, NOW())
                    ON DUPLICATE KEY UPDATE
                        progress = GREATEST(progress, VALUES(progress)),
                        is_completed = 1,
                        completed_at = IF(is_completed = 0, NOW(), completed_at)
                ");
                $stmt->bind_param("iid", $userId, $achievement['id'], $progress);
                $stmt->execute();
            } else {
                // Update progress
                $stmt = $conn->prepare("
                    INSERT INTO user_achievements (user_id, achievement_id, progress, is_completed)
                    VALUES (?, ?, ?, 0)
                    ON DUPLICATE KEY UPDATE
                        progress = GREATEST(progress, VALUES(progress))
                ");
                $stmt->bind_param("iid", $userId, $achievement['id'], $progress);
                $stmt->execute();
            }
        }
    }
    
    logCron("Achievement progress updated");
}

/**
 * Get users who might qualify for an achievement
 */
function getUsersForAchievement($conn, $achievement) {
    $users = [];
    
    switch ($achievement['achievement_type']) {
        case 'score':
        case 'wins':
        case 'games_played':
            $stmt = $conn->prepare("SELECT DISTINCT user_id FROM game_history");
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $users[] = $row['user_id'];
            }
            break;
            
        case 'streak':
            // Get users with recent activity
            $stmt = $conn->prepare("SELECT DISTINCT user_id FROM game_history WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $users[] = $row['user_id'];
            }
            break;
    }
    
    return $users;
}

/**
 * Calculate achievement progress for a user
 */
function calculateAchievementProgress($conn, $achievement, $userId) {
    switch ($achievement['achievement_type']) {
        case 'score':
            $stmt = $conn->prepare("
                SELECT SUM(prize_amount) as total_score FROM game_history WHERE user_id = ?
            ");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->fetch_assoc()['total_score'] ?? 0;
            
        case 'wins':
            $stmt = $conn->prepare("
                SELECT COUNT(*) as total_wins FROM game_history WHERE user_id = ? AND game_status = 'won'
            ");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->fetch_assoc()['total_wins'] ?? 0;
            
        case 'games_played':
            $stmt = $conn->prepare("
                SELECT COUNT(*) as total_games FROM game_history WHERE user_id = ?
            ");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->fetch_assoc()['total_games'] ?? 0;
            
        case 'streak':
            // Calculate current winning streak
            $stmt = $conn->prepare("
                SELECT COUNT(*) as streak FROM (
                    SELECT game_status, 
                           CASE WHEN game_status != 'won' THEN 1 ELSE 0 END as loss_flag
                    FROM game_history
                    WHERE user_id = ?
                    ORDER BY created_at DESC
                ) ranked
                WHERE loss_flag = 0
            ");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->fetch_assoc()['streak'] ?? 0;
            
        default:
            return 0;
    }
}

echo "Leaderboard cron job completed successfully\n";
?>
