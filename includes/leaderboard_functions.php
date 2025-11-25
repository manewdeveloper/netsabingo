<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/activity_tracker.php';

/**
 * Comprehensive Leaderboard System for NetSA Bingo
 * Handles real-time score updates, ranking calculations, and achievement tracking
 */

class LeaderboardManager {
    private $conn;
    private $settings;
    
    public function __construct() {
        $this->conn = getConnection();
        $this->settings = $this->getSettings();
    }
    
    /**
     * Update player score after a game
     */
    public function updatePlayerScore($userId, $gameId, $score, $gameStatus = 'completed', $prizeAmount = 0, $stakeAmount = 0) {
        try {
            $this->conn->begin_transaction();
            
            // Record game performance
            $this->recordGamePerformance($userId, $gameId, $score, $gameStatus, $prizeAmount, $stakeAmount);
            
            // Calculate points based on settings
            $pointsEarned = $this->calculatePoints($score, $gameStatus, $prizeAmount, $userId);
            
            // Update all-time leaderboard
            $this->updateAllTimeLeaderboard($userId, $score, $pointsEarned, $prizeAmount, $stakeAmount, $gameStatus);
            
            // Update period leaderboards (daily, weekly, monthly)
            $this->updatePeriodLeaderboards($userId, $score, $pointsEarned, $prizeAmount, $stakeAmount, $gameStatus);
            
            // Check and update achievements
            $this->updateAchievements($userId, $score, $gameStatus, $prizeAmount);
            
            // Update top players table
            $this->updateTopPlayers($userId);
            
            $this->conn->commit();
            
            // Log activity
            $this->logLeaderboardUpdate($userId, $score, $pointsEarned);
            
            return [
                'success' => true,
                'points_earned' => $pointsEarned,
                'new_rank' => $this->getUserRank($userId, 'all_time'),
                'achievements_unlocked' => $this->getUnlockedAchievements($userId)
            ];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Update player score error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Record game performance for detailed tracking
     */
    private function recordGamePerformance($userId, $gameId, $score, $gameStatus, $prizeAmount, $stakeAmount) {
        $stmt = $this->conn->prepare("
            INSERT INTO game_performance (user_id, game_id, score, prize_won, performance_rating)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $performanceRating = $this->calculatePerformanceRating($score, $gameStatus);
        $stmt->bind_param("iidid", $userId, $gameId, $score, $prizeAmount, $performanceRating);
        $stmt->execute();
    }
    
    /**
     * Calculate performance rating based on score and game status
     */
    private function calculatePerformanceRating($score, $gameStatus) {
        $baseRating = 50; // Base rating
        
        if ($gameStatus === 'won') {
            $baseRating += 30;
        }
        
        // Add score-based rating
        $scoreBonus = min($score / 100, 20); // Max 20 points from score
        
        return round($baseRating + $scoreBonus, 2);
    }
    
    /**
     * Calculate points earned based on game performance
     */
    private function calculatePoints($score, $gameStatus, $prizeAmount, $userId) {
        $points = 0;
        
        // Points for playing
        $points += $this->settings['points_per_game'] ?? 10;
        
        // Bonus points for winning
        if ($gameStatus === 'won') {
            $points += $this->settings['points_per_win'] ?? 100;
        }
        
        // Points based on score
        $points += $score;
        
        // Bonus points based on prize amount
        if ($prizeAmount > 0) {
            $points += $prizeAmount * 0.1; // 10% of prize as bonus points
        }
        
        // Apply streak multiplier if applicable
        $streakMultiplier = $this->getStreakMultiplier($userId);
        $points *= $streakMultiplier;
        
        return round($points);
    }
    
    /**
     * Get streak multiplier for consecutive wins
     */
    private function getStreakMultiplier($userId) {
        // Check last 5 games for consecutive wins
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as consecutive_wins
            FROM game_history
            WHERE user_id = ? AND game_status = 'won'
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $consecutiveWins = $result->fetch_assoc()['consecutive_wins'] ?? 0;
        
        if ($consecutiveWins >= 3) {
            return $this->settings['streak_multiplier'] ?? 1.5;
        }
        
        return 1.0;
    }
    
    /**
     * Update all-time leaderboard
     */
    private function updateAllTimeLeaderboard($userId, $score, $points, $prizeAmount, $stakeAmount, $gameStatus) {
        $stmt = $this->conn->prepare("
            INSERT INTO leaderboard (period_type, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
            VALUES ('all_time', ?, ?, 1, ?, ?, ?, 0)
            ON DUPLICATE KEY UPDATE
                score = score + VALUES(score),
                games_played = games_played + VALUES(games_played),
                games_won = games_won + VALUES(games_won),
                total_winnings = total_winnings + VALUES(total_winnings),
                total_spent = total_spent + VALUES(total_spent),
                win_rate = ROUND((games_won / games_played) * 100, 2),
                avg_score = ROUND(score / games_played, 2),
                last_calculated = CURRENT_TIMESTAMP
        ");
        
        $gamesWon = ($gameStatus === 'won') ? 1 : 0;
        $stmt->bind_param("iiddd", $userId, $points, $gamesWon, $prizeAmount, $stakeAmount);
        $stmt->execute();
        
        // Update ranks
        $this->updateRanks('all_time');
    }
    
    /**
     * Update period leaderboards (daily, weekly, monthly)
     */
    private function updatePeriodLeaderboards($userId, $score, $points, $prizeAmount, $stakeAmount, $gameStatus) {
        $periods = [
            'daily' => date('Y-m-d'),
            'weekly' => date('Y-m-d', strtotime('monday this week')),
            'monthly' => date('Y-m-01')
        ];
        
        $gamesWon = ($gameStatus === 'won') ? 1 : 0;
        
        foreach ($periods as $period => $startDate) {
            $stmt = $this->conn->prepare("
                INSERT INTO leaderboard (period_type, period_start, period_end, user_id, score, games_played, games_won, total_winnings, total_spent, rank)
                VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, 0)
                ON DUPLICATE KEY UPDATE
                    score = score + VALUES(score),
                    games_played = games_played + VALUES(games_played),
                    games_won = games_won + VALUES(games_won),
                    total_winnings = total_winnings + VALUES(total_winnings),
                    total_spent = total_spent + VALUES(total_spent),
                    win_rate = ROUND((games_won / games_played) * 100, 2),
                    avg_score = ROUND(score / games_played, 2),
                    last_calculated = CURRENT_TIMESTAMP
            ");
            
            $endDate = ($period === 'daily') ? $startDate : 
                      (($period === 'weekly') ? date('Y-m-d', strtotime('sunday this week')) : 
                       date('Y-m-t', strtotime($startDate)));
            
            $stmt->bind_param("sssididd", $period, $startDate, $endDate, $userId, $points, $gamesWon, $prizeAmount, $stakeAmount);
            $stmt->execute();
            
            // Update ranks for this period
            $this->updateRanks($period);
        }
    }
    
    /**
     * Update ranks for a specific period
     */
    private function updateRanks($period) {
        $stmt = $this->conn->prepare("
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
     * Update achievements for a user
     */
    private function updateAchievements($userId, $score, $gameStatus, $prizeAmount) {
        // Get user's current stats
        $userStats = $this->getUserStats($userId);
        $unlockedAchievements = [];
        
        // Get all active achievements
        $stmt = $this->conn->prepare("
            SELECT * FROM achievements 
            WHERE is_active = 1
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($achievement = $result->fetch_assoc()) {
            $progress = $this->calculateAchievementProgress($achievement, $userStats, $score, $gameStatus, $prizeAmount);
            
            if ($progress >= $achievement['target_value']) {
                // Check if user already has this achievement
                $stmt = $this->conn->prepare("
                    SELECT id, is_completed FROM user_achievements 
                    WHERE user_id = ? AND achievement_id = ?
                ");
                $stmt->bind_param("ii", $userId, $achievement['id']);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                
                if (!$existing) {
                    // Award new achievement
                    $stmt = $this->conn->prepare("
                        INSERT INTO user_achievements (user_id, achievement_id, progress, is_completed, completed_at)
                        VALUES (?, ?, ?, 1, CURRENT_TIMESTAMP)
                    ");
                    $stmt->bind_param("iid", $userId, $achievement['id'], $progress);
                    $stmt->execute();
                    
                    $unlockedAchievements[] = $achievement;
                    
                    // Grant reward
                    $this->grantAchievementReward($userId, $achievement);
                    
                } elseif (!$existing['is_completed']) {
                    // Complete existing achievement
                    $stmt = $this->conn->prepare("
                        UPDATE user_achievements 
                        SET progress = ?, is_completed = 1, completed_at = CURRENT_TIMESTAMP
                        WHERE user_id = ? AND achievement_id = ?
                    ");
                    $stmt->bind_param("dii", $progress, $userId, $achievement['id']);
                    $stmt->execute();
                    
                    $unlockedAchievements[] = $achievement;
                    
                    // Grant reward
                    $this->grantAchievementReward($userId, $achievement);
                }
            } else {
                // Update progress
                $stmt = $this->conn->prepare("
                    INSERT INTO user_achievements (user_id, achievement_id, progress, is_completed)
                    VALUES (?, ?, ?, 0)
                    ON DUPLICATE KEY UPDATE
                        progress = GREATEST(progress, VALUES(progress))
                ");
                $stmt->bind_param("iid", $userId, $achievement['id'], $progress);
                $stmt->execute();
            }
        }
        
        return $unlockedAchievements;
    }
    
    /**
     * Calculate achievement progress
     */
    private function calculateAchievementProgress($achievement, $userStats, $score, $gameStatus, $prizeAmount) {
        switch ($achievement['achievement_type']) {
            case 'score':
                return $userStats['total_score'] + $score;
                
            case 'wins':
                return $userStats['total_wins'] + (($gameStatus === 'won') ? 1 : 0);
                
            case 'games_played':
                return $userStats['total_games'] + 1;
                
            case 'streak':
                // Check current streak
                return $this->getCurrentStreak($userStats['user_id']);
                
            case 'special':
                // Special achievements handled individually
                if (strpos($achievement['title'], 'Speed') !== false && $gameStatus === 'won') {
                    // Speed achievement - would need game time data
                    return 1; // Placeholder
                }
                return 0;
                
            default:
                return 0;
        }
    }
    
    /**
     * Get user statistics
     */
    private function getUserStats($userId) {
        $stmt = $this->conn->prepare("
            SELECT 
                user_id,
                SUM(score) as total_score,
                COUNT(*) as total_games,
                SUM(CASE WHEN game_status = 'won' THEN 1 ELSE 0 END) as total_wins,
                SUM(prize_amount) as total_winnings,
                SUM(stake_amount) as total_spent
            FROM game_history
            WHERE user_id = ?
            GROUP BY user_id
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: [
            'user_id' => $userId,
            'total_score' => 0,
            'total_games' => 0,
            'total_wins' => 0,
            'total_winnings' => 0,
            'total_spent' => 0
        ];
    }
    
    /**
     * Get current winning streak
     */
    private function getCurrentStreak($userId) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as streak
            FROM (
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
        return $stmt->get_result()->fetch_assoc()['streak'] ?? 0;
    }
    
    /**
     * Grant achievement reward
     */
    private function grantAchievementReward($userId, $achievement) {
        switch ($achievement['reward_type']) {
            case 'points':
                // Add points to leaderboard
                $this->addPointsToUser($userId, $achievement['reward_value']);
                break;
                
            case 'currency':
                // Add currency to wallet
                $this->addCurrencyToWallet($userId, $achievement['reward_value']);
                break;
                
            case 'bonus':
                // Grant special bonus
                $this->grantBonus($userId, $achievement['reward_value']);
                break;
        }
    }
    
    /**
     * Add points to user's leaderboard score
     */
    private function addPointsToUser($userId, $points) {
        $stmt = $this->conn->prepare("
            UPDATE leaderboard
            SET score = score + ?
            WHERE user_id = ? AND period_type = 'all_time'
        ");
        $stmt->bind_param("di", $points, $userId);
        $stmt->execute();
    }
    
    /**
     * Add currency to user's wallet
     */
    private function addCurrencyToWallet($userId, $amount) {
        $stmt = $this->conn->prepare("
            UPDATE wallets
            SET balance = balance + ?
            WHERE user_id = ? AND currency = 'ETB'
        ");
        $stmt->bind_param("di", $amount, $userId);
        $stmt->execute();
        
        // Record transaction
        $this->recordTransaction($userId, $amount, 'achievement_reward');
    }
    
    /**
     * Record achievement reward transaction
     */
    private function recordTransaction($userId, $amount, $type) {
        $stmt = $this->conn->prepare("
            INSERT INTO transactions (user_id, type, status, amount, currency, reference_code)
            VALUES (?, ?, 'completed', ?, 'ETB', ?)
        ");
        $referenceCode = 'ACHIEVEMENT-' . $userId . '-' . time();
        $stmt->bind_param("idss", $userId, $type, $amount, $referenceCode);
        $stmt->execute();
    }
    
    /**
     * Grant special bonus
     */
    private function grantBonus($userId, $bonusValue) {
        // Implement special bonus logic
        logActivity($userId, 'bonus_granted', "Achievement bonus: $bonusValue");
    }
    
    /**
     * Update top players table
     */
    private function updateTopPlayers($userId) {
        $userStats = $this->getUserStats($userId);
        
        // Update games played metric
        $stmt = $this->conn->prepare("
            INSERT INTO top_players (user_id, metric, value)
            VALUES (?, 'games_played', ?)
            ON DUPLICATE KEY UPDATE
                value = VALUES(value),
                calculated_at = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("id", $userId, $userStats['total_games']);
        $stmt->execute();
        
        // Update wins metric
        $stmt = $this->conn->prepare("
            INSERT INTO top_players (user_id, metric, value)
            VALUES (?, 'wins', ?)
            ON DUPLICATE KEY UPDATE
                value = VALUES(value),
                calculated_at = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("id", $userId, $userStats['total_wins']);
        $stmt->execute();
        
        // Update earnings metric
        $stmt = $this->conn->prepare("
            INSERT INTO top_players (user_id, metric, value)
            VALUES (?, 'earnings', ?)
            ON DUPLICATE KEY UPDATE
                value = VALUES(value),
                calculated_at = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("id", $userId, $userStats['total_winnings']);
        $stmt->execute();
    }
    
    /**
     * Get surrounding players for a user
     */
    public function getSurroundingPlayers($userId, $period, $range = 5) {
        $conn = getConnection();
        $players = [];
        
        try {
            $whereClause = $period === 'all_time' ? "1=1" : "l.period_type = '$period'";
            
            // Get user's rank first
            $userPosition = $this->getUserRank($userId, $period);
            if (!$userPosition) {
                return $players;
            }
            
            $userRank = $userPosition;
            $startRank = max(1, $userRank - $range);
            $endRank = $userRank + $range;
            
            $stmt = $conn->prepare("
                SELECT 
                    l.user_id,
                    u.username,
                    u.email,
                    u.avatar_url,
                    l.score,
                    l.rank,
                    l.games_played,
                    l.games_won,
                    l.total_winnings,
                    w.balance as current_balance,
                    CASE 
                        WHEN l.games_played > 0 THEN ROUND((l.games_won / l.games_played) * 100, 2)
                        ELSE 0 
                    END as win_percentage,
                    CASE 
                        WHEN l.rank = 1 THEN '🥇'
                        WHEN l.rank = 2 THEN '🥈'
                        WHEN l.rank = 3 THEN '🥉'
                        ELSE ''
                    END as rank_emoji
                FROM leaderboard l
                JOIN users u ON l.user_id = u.id AND u.status = 'active'
                LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
                WHERE $whereClause AND l.rank BETWEEN ? AND ?
                ORDER BY l.rank ASC
            ");
            $stmt->bind_param("ii", $startRank, $endRank);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $row['is_current_user'] = ($row['user_id'] == $userId);
                $players[] = $row;
            }
            
        } catch (Exception $e) {
            error_log("Get surrounding players error: " . $e->getMessage());
        }
        
        return $players;
    }
    
    /**
     * Get user's current rank
     */
    public function getUserRank($userId, $period = 'all_time') {
        $stmt = $this->conn->prepare("
            SELECT rank FROM leaderboard
            WHERE user_id = ? AND period_type = ?
        ");
        $stmt->bind_param("is", $userId, $period);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['rank'] ?? null;
    }
    
    /**
     * Get top players for a period
     */
    public function getTopPlayers($period = 'all_time', $limit = 10) {
        $stmt = $this->conn->prepare("
            SELECT 
                l.user_id,
                u.username,
                u.email,
                u.avatar_url,
                l.rank,
                l.score,
                l.games_played,
                l.games_won,
                l.total_winnings,
                w.balance as current_balance,
                CASE 
                    WHEN l.games_played > 0 THEN ROUND((l.games_won / l.games_played) * 100, 2)
                    ELSE 0 
                END as win_percentage
            FROM leaderboard l
            JOIN users u ON l.user_id = u.id AND u.status = 'active'
            LEFT JOIN wallets w ON u.id = w.user_id AND w.currency = 'ETB'
            WHERE l.period_type = ?
            ORDER BY l.rank ASC
            LIMIT ?
        ");
        $stmt->bind_param("si", $period, $limit);
        $stmt->execute();
        
        $players = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
        
        return $players;
    }
    
    /**
     * Get user's unlocked achievements
     */
    public function getUnlockedAchievements($userId) {
        $stmt = $this->conn->prepare("
            SELECT a.*, ua.completed_at
            FROM achievements a
            JOIN user_achievements ua ON a.id = ua.achievement_id
            WHERE ua.user_id = ? AND ua.is_completed = 1
            ORDER BY ua.completed_at DESC
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        $achievements = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $achievements[] = $row;
        }
        
        return $achievements;
    }
    
    /**
     * Get leaderboard statistics
     */
    public function getLeaderboardStats($period) {
        $conn = getConnection();
        $stats = [];
        
        try {
            $whereClause = $period === 'all_time' ? "1=1" : "period_type = '$period'";
            
            // Total players
            $stmt = $conn->prepare("
                SELECT COUNT(DISTINCT user_id) as total_players
                FROM leaderboard
                WHERE $whereClause
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $stats['total_players'] = $result->fetch_assoc()['total_players'] ?? 0;
            
            // Average score
            $stmt = $conn->prepare("
                SELECT AVG(score) as avg_score, MAX(score) as max_score, MIN(score) as min_score
                FROM leaderboard
                WHERE $whereClause AND score > 0
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $scoreStats = $result->fetch_assoc();
            $stats['average_score'] = round($scoreStats['avg_score'] ?? 0, 2);
            $stats['highest_score'] = $scoreStats['max_score'] ?? 0;
            $stats['lowest_score'] = $scoreStats['min_score'] ?? 0;
            
            // Total games played
            $stmt = $conn->prepare("
                SELECT SUM(games_played) as total_games, SUM(games_won) as total_wins
                FROM leaderboard
                WHERE $whereClause
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $gameStats = $result->fetch_assoc();
            $stats['total_games'] = $gameStats['total_games'] ?? 0;
            $stats['total_wins'] = $gameStats['total_wins'] ?? 0;
            
            // Total winnings
            $stmt = $conn->prepare("
                SELECT SUM(total_winnings) as total_winnings
                FROM leaderboard
                WHERE $whereClause
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $stats['total_winnings'] = $result->fetch_assoc()['total_winnings'] ?? 0;
            
        } catch (Exception $e) {
            error_log("Get leaderboard stats error: " . $e->getMessage());
        }
        
        return $stats;
    }
    
    /**
     * Get leaderboard settings
     */
    private function getSettings() {
        $settings = [];
        $stmt = $this->conn->prepare("SELECT setting_key, setting_value FROM leaderboard_settings WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        return $settings;
    }
    
    /**
     * Log leaderboard update activity
     */
    private function logLeaderboardUpdate($userId, $score, $points) {
        $user = getCurrentUser();
        $meta = json_encode([
            'score' => $score,
            'points_earned' => $points
        ]);
        
        logActivity($userId, 'leaderboard_updated', "Score updated: $score points, $points earned", $meta);
    }
    
    /**
     * Reset leaderboard for a specific period
     */
    public function resetPeriodLeaderboard($period) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM leaderboard WHERE period_type = ?");
            $stmt->bind_param("s", $period);
            $stmt->execute();
            
            // Create snapshot before reset
            $this->createLeaderboardSnapshot($period);
            
            return true;
        } catch (Exception $e) {
            error_log("Reset leaderboard error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create leaderboard snapshot
     */
    private function createLeaderboardSnapshot($period) {
        $stmt = $this->conn->prepare("
            SELECT * FROM leaderboard WHERE period_type = ? ORDER BY rank ASC
        ");
        $stmt->bind_param("s", $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $snapshotData = [];
        while ($row = $result->fetch_assoc()) {
            $snapshotData[] = $row;
        }
        
        $jsonData = json_encode($snapshotData);
        $totalPlayers = count($snapshotData);
        
        $stmt = $this->conn->prepare("
            INSERT INTO leaderboard_snapshots (period_type, period_start, period_end, snapshot_data, total_players)
            VALUES (?, CURDATE() - INTERVAL 1 DAY, CURDATE(), ?, ?)
        ");
        $stmt->bind_param("ssi", $period, $jsonData, $totalPlayers);
        $stmt->execute();
    }
}

// Helper functions for backward compatibility
function updatePlayerScore($userId, $gameId, $score, $gameStatus = 'completed', $prizeAmount = 0, $stakeAmount = 0) {
    $leaderboard = new LeaderboardManager();
    return $leaderboard->updatePlayerScore($userId, $gameId, $score, $gameStatus, $prizeAmount, $stakeAmount);
}

function getUserRank($userId, $period = 'all_time') {
    $leaderboard = new LeaderboardManager();
    return $leaderboard->getUserRank($userId, $period);
}

function getTopPlayers($period = 'all_time', $limit = 10) {
    $leaderboard = new LeaderboardManager();
    return $leaderboard->getTopPlayers($period, $limit);
}

function getLeaderboardStats($period) {
    $leaderboard = new LeaderboardManager();
    return $leaderboard->getLeaderboardStats($period);
}

// Global logActivity function for backward compatibility
function logLeaderboardActivity($userId, $activityType, $description = null, $metaData = []) {
    try {
        $tracker = new ActivityTracker();
        return $tracker->logActivity($activityType, $description, $metaData, 'user');
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}
?>
