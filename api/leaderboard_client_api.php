<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/leaderboard_functions.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Get request parameters
$period = $_GET['period'] ?? 'all_time';
$sortBy = $_GET['sort_by'] ?? 'rank';
$limit = intval($_GET['limit'] ?? 50);
$offset = intval($_GET['offset'] ?? 0);
$search = $_GET['search'] ?? '';
$userId = intval($_GET['user_id'] ?? 0);

// Validate parameters
$validPeriods = ['daily', 'weekly', 'monthly', 'all_time'];
$validSortBy = ['rank', 'username', 'games_played', 'score', 'win_rate', 'total_winnings'];

if (!in_array($period, $validPeriods)) {
    $period = 'all_time';
}
if (!in_array($sortBy, $validSortBy)) {
    $sortBy = 'rank';
}

// Get leaderboard manager
$leaderboardManager = new LeaderboardManager();

try {
    // Get base leaderboard data
    $data = $leaderboardManager->getTopPlayers($period, $limit + $offset);
    
    // Apply search filter
    if (!empty($search)) {
        $data = array_filter($data, function($player) use ($search) {
            return stripos($player['username'], $search) !== false;
        });
        $data = array_values($data); // Re-index array
    }
    
    // Apply sorting
    usort($data, function($a, $b) use ($sortBy) {
        switch ($sortBy) {
            case 'username':
                return strcasecmp($a['username'], $b['username']);
            case 'games_played':
                return $b['games_played'] - $a['games_played'];
            case 'score':
                return $b['score'] - $a['score'];
            case 'win_rate':
                return $b['win_percentage'] - $a['win_percentage'];
            case 'total_winnings':
                return $b['total_winnings'] - $a['total_winnings'];
            case 'rank':
            default:
                return $a['rank'] - $b['rank'];
        }
    });
    
    // Apply pagination
    $total = count($data);
    $data = array_slice($data, $offset, $limit);
    
    // Add bonus information
    foreach ($data as &$player) {
        $player['bonus_multiplier'] = $player['rank'] <= 10 ? [10, 8, 6, 5, 4, 3, 2, 1, 1, 1][$player['rank'] - 1] : 0;
        $player['has_bonus'] = $player['rank'] <= 10;
        $player['badge_emoji'] = $player['rank_emoji'] ?? '';
    }
    
    // Get statistics
    $stats = $leaderboardManager->getLeaderboardStats($period);
    
    // Get user-specific data if requested
    $userPosition = null;
    $userAchievements = [];
    if ($userId > 0) {
        $userPosition = $leaderboardManager->getUserRank($userId, $period);
        $userAchievements = $leaderboardManager->getUnlockedAchievements($userId);
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => $offset + $limit < $total
        ],
        'stats' => $stats,
        'user_position' => $userPosition,
        'user_achievements' => $userAchievements,
        'filters' => [
            'period' => $period,
            'sort_by' => $sortBy,
            'search' => $search
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Leaderboard API error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load leaderboard data',
        'message' => $e->getMessage()
    ]);
}

// Handle POST requests for real-time updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'refresh':
            // Force refresh of leaderboard data
            try {
                $leaderboardManager->recalculateLeaderboard($period);
                echo json_encode(['success' => true, 'message' => 'Leaderboard refreshed successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;
            
        case 'export':
            // Export data to CSV
            try {
                $exportData = $leaderboardManager->getTopPlayers($period, 1000);
                $csv = generateCSV($exportData);
                
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="leaderboard-' . $period . '-' . date('Y-m-d') . '.csv"');
                echo $csv;
                exit;
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
}

function generateCSV($data) {
    $csv = "Rank,Username,Email,Score,Games Played,Wins,Win Rate,Total Winnings,Balance,Bonus Multiplier\n";
    
    foreach ($data as $player) {
        $bonus = $player['rank'] <= 10 ? [10, 8, 6, 5, 4, 3, 2, 1, 1, 1][$player['rank'] - 1] : 0;
        $csv .= sprintf(
            "%d,\"%s\",\"%s\",%d,%d,%d,%.2f,%.2f,%.2f,%dx\n",
            $player['rank'],
            $player['username'],
            $player['email'],
            $player['score'],
            $player['games_played'],
            $player['games_won'],
            $player['win_percentage'],
            $player['total_winnings'],
            $player['current_balance'] ?? 0,
            $bonus
        );
    }
    
    return $csv;
}
?>
