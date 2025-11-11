<?php
// Enhanced functions for batch operations
require_once 'database.php';
require_once 'game_functions.php';

/**
 * Calculate profile completion percentage
 */
function calculateProfileCompletion(array $user): int {
    $fields = ['username', 'email', 'phone', 'full_name'];
    $completed = 0;
    
    foreach ($fields as $field) {
        if (!empty($user[$field])) {
            $completed++;
        }
    }
    
    return round(($completed / count($fields)) * 100);
}

/**
 * Get recent user activity
 */
function getRecentUserActivity(int $userId, int $limit = 5): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT 'game' as type, game_id as reference_id, created_at as activity_date, 
                       CONCAT('Played game #', game_id) as description
                FROM game_history 
                WHERE user_id = ? 
                UNION ALL
                SELECT 'transaction' as type, id as reference_id, created_at as activity_date,
                       CONCAT(transaction_type, ' ETB ', amount) as description
                FROM transactions 
                WHERE user_id = ? 
                ORDER BY activity_date DESC 
                LIMIT ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $userId, $limit]);
        return $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Get recent activity error: " . $e->getMessage());
        return [];
    }
}

/**
 * Enhanced wallet transactions with filtering
 */
function getWalletTransactionsEnhanced(int $userId, int $limit = 20, int $offset = 0, string $type = 'all', string $dateRange = 'all'): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM transactions WHERE user_id = ?";
        $params = [$userId];
        
        // Add type filter
        if ($type !== 'all') {
            $sql .= " AND transaction_type = ?";
            $params[] = $type;
        }
        
        // Add date range filter
        if ($dateRange !== 'all') {
            switch ($dateRange) {
                case 'today':
                    $sql .= " AND DATE(created_at) = CURDATE()";
                    break;
                case 'week':
                    $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
            }
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Get wallet transactions error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get total wallet transactions count
 */
function getTotalWalletTransactions(int $userId, string $type = 'all', string $dateRange = 'all'): int {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT COUNT(*) as total FROM transactions WHERE user_id = ?";
        $params = [$userId];
        
        if ($type !== 'all') {
            $sql .= " AND transaction_type = ?";
            $params[] = $type;
        }
        
        if ($dateRange !== 'all') {
            switch ($dateRange) {
                case 'today':
                    $sql .= " AND DATE(created_at) = CURDATE()";
                    break;
                case 'week':
                    $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
            }
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int)$result['total'];
        
    } catch (Exception $e) {
        error_log("Get total transactions error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get monthly spending trend
 */
function getMonthlySpendingTrend(int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                       SUM(CASE WHEN transaction_type = 'stake' THEN amount ELSE 0 END) as spent,
                       SUM(CASE WHEN transaction_type = 'win' THEN amount ELSE 0 END) as won
                FROM transactions 
                WHERE user_id = ? 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Get monthly trend error: " . $e->getMessage());
        return [];
    }
}

/**
 * Enhanced game statistics with caching
 */
function getEnhancedGameStatistics(int $userId): array {
    $cacheKey = "game_stats_$userId";
    $cached = getCachedGameData($cacheKey);
    
    if ($cached !== null) {
        return $cached;
    }
    
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT 
                    COUNT(*) as total_games,
                    SUM(CASE WHEN game_status = 'won' THEN 1 ELSE 0 END) as total_wins,
                    SUM(CASE WHEN game_status = 'lost' THEN 1 ELSE 0 END) as total_losses,
                    SUM(CASE WHEN game_status = 'won' THEN prize_amount ELSE 0 END) as total_winnings,
                    SUM(CASE WHEN game_status IN ('won', 'lost') THEN stake_amount ELSE 0 END) as total_staked,
                    AVG(CASE WHEN game_status = 'won' THEN prize_amount ELSE NULL END) as average_win,
                    MAX(CASE WHEN game_status = 'won' THEN prize_amount ELSE 0 END) as biggest_win
                FROM game_history 
                WHERE user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $stats = $stmt->fetch();
        
        // Calculate win rate
        $stats['win_rate'] = $stats['total_games'] > 0 ? 
            round(($stats['total_wins'] / $stats['total_games']) * 100, 2) : 0;
        
        // Cache for 10 minutes
        cacheGameData($cacheKey, $stats, 600);
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Get enhanced statistics error: " . $e->getMessage());
        return [];
    }
}

/**
 * Clear user cache
 */
function clearUserCache(int $userId): void {
    if (function_exists('apcu_delete')) {
        apcu_delete("game_data_user_data_$userId");
        apcu_delete("game_data_game_stats_$userId");
    }
}

/**
 * Performance monitoring
 */
function logPerformance(string $operation, float $startTime): void {
    $duration = microtime(true) - $startTime;
    error_log("Performance: $operation took " . round($duration * 1000, 2) . "ms");
}

?>
