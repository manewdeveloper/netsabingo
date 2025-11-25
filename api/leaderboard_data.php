<?php
require_once __DIR__ . '/../config/database.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Get request parameters
$period = $_GET['period'] ?? 'all_time';
$limit = intval($_GET['limit'] ?? 50);
$userId = intval($_GET['user_id'] ?? 0);

// Validate period
$validPeriods = ['daily', 'weekly', 'monthly', 'all_time'];
if (!in_array($period, $validPeriods)) {
    $period = 'all_time';
}

// Get leaderboard data
function getLeaderboardData($period, $limit, $userId = 0) {
    $conn = getConnection();
    $data = [];
    
    try {
        $whereClause = $period === 'all_time' ? "1=1" : "l.period_type = '$period'";
        $userClause = $userId > 0 ? "AND l.user_id = $userId" : "";
        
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
                l.total_spent,
                l.win_rate,
                l.avg_score,
                l.last_calculated,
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
            WHERE $whereClause $userClause
            ORDER BY l.rank ASC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get leaderboard data error: " . $e->getMessage());
    }
    
    return $data;
}

// Get user's position in leaderboard
function getUserPosition($userId, $period) {
    $conn = getConnection();
    
    try {
        $whereClause = $period === 'all_time' ? "1=1" : "period_type = '$period'";
        
        $stmt = $conn->prepare("
            SELECT rank, score
            FROM leaderboard
            WHERE user_id = ? AND ($whereClause)
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return [
                'rank' => $row['rank'],
                'score' => $row['score']
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get user position error: " . $e->getMessage());
    }
    
    return null;
}

// Get surrounding players for a user
function getSurroundingPlayers($userId, $period, $range = 5) {
    $conn = getConnection();
    $players = [];
    
    try {
        $whereClause = $period === 'all_time' ? "1=1" : "l.period_type = '$period'";
        
        // Get user's rank first
        $userPosition = getUserPosition($userId, $period);
        if (!$userPosition) {
            return $players;
        }
        
        $userRank = $userPosition['rank'];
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

// Get leaderboard statistics
function getLeaderboardStats($period) {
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

// Main execution
try {
    $response = [
        'success' => true,
        'data' => [],
        'stats' => [],
        'user_position' => null,
        'surrounding_players' => []
    ];
    
    if ($userId > 0) {
        // Get specific user data
        $response['data'] = getLeaderboardData($period, 1, $userId);
        $response['user_position'] = getUserPosition($userId, $period);
        $response['surrounding_players'] = getSurroundingPlayers($userId, $period);
    } else {
        // Get general leaderboard data
        $response['data'] = getLeaderboardData($period, $limit);
    }
    
    $response['stats'] = getLeaderboardStats($period);
    $response['period'] = $period;
    $response['limit'] = $limit;
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Leaderboard API error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load leaderboard data',
        'message' => $e->getMessage()
    ]);
}
?>
