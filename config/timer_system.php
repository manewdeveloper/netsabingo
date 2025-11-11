<?php
// Centralized Timer System for Bingo Game
require_once 'database.php';

/**
 * Get game timer from database or initialize new timer
 */
function getGameTimer(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        // Get game details and timer info from both select_cards and confirmed_cards
        $sql = "SELECT g.*, 
                       COALESCE(player_counts.total_players, 0) as player_count,
                       first_join.first_player_joined
                FROM games g 
                LEFT JOIN (
                    SELECT game_id, COUNT(DISTINCT user_id) as total_players
                    FROM (
                        SELECT game_id, user_id FROM select_cards WHERE status = 'selected'
                        UNION ALL
                        SELECT game_id, user_id FROM confirmed_cards WHERE status = 'confirmed'
                    ) combined
                    GROUP BY game_id
                ) player_counts ON g.id = player_counts.game_id
                LEFT JOIN (
                    SELECT game_id, 
                           MIN(selection_time) as first_player_joined
                    FROM select_cards 
                    WHERE status = 'selected' 
                    GROUP BY game_id
                ) first_join ON g.id = first_join.game_id
                WHERE g.id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) {
            return [
                'game_id' => $gameId,
                'status' => 'none',
                'time_remaining' => 50,
                'player_count' => 0,
                'first_player_joined' => null,
                'timer_started' => false
            ];
        }
        
        $playerCount = (int)$game['player_count'];
        $timeRemaining = 50;
        $status = 'none';
        $timerStarted = false;
        
        // If no players, show 50 seconds
        if ($playerCount === 0) {
            $status = 'none';
            $timeRemaining = 50;
        }
        // If first player joined, start timer
        elseif ($playerCount === 1 && $game['first_player_joined']) {
            $timerStarted = true;
            $joinTime = new DateTime($game['first_player_joined']);
            $currentTime = new DateTime();
            $elapsedSeconds = $currentTime->getTimestamp() - $joinTime->getTimestamp();
            $timeRemaining = max(0, 50 - $elapsedSeconds);
            $status = $timeRemaining > 0 ? 'waiting' : 'playing';
        }
        // If multiple players, continue timer
        elseif ($playerCount > 1 && $game['first_player_joined']) {
            $timerStarted = true;
            $joinTime = new DateTime($game['first_player_joined']);
            $currentTime = new DateTime();
            $elapsedSeconds = $currentTime->getTimestamp() - $joinTime->getTimestamp();
            $timeRemaining = max(0, 50 - $elapsedSeconds);
            $status = $timeRemaining > 0 ? 'waiting' : 'playing';
        }
        
        return [
            'game_id' => $gameId,
            'status' => $status,
            'time_remaining' => $timeRemaining,
            'player_count' => $playerCount,
            'first_player_joined' => $game['first_player_joined'],
            'timer_started' => $timerStarted
        ];
        
    } catch (Exception $e) {
        error_log("Get game timer error: " . $e->getMessage());
        return [
            'game_id' => $gameId,
            'status' => 'error',
            'time_remaining' => 0,
            'player_count' => 0,
            'first_player_joined' => null,
            'timer_started' => false
        ];
    }
}

/**
 * Update game status based on timer
 */
function updateGameStatusByTimer(int $gameId): array {
    $timer = getGameTimer($gameId);
    
    if ($timer['time_remaining'] <= 0 && $timer['timer_started']) {
        // Timer expired, start game
        $pdo = getPDOConnection();
        try {
            // Check if game is already playing to avoid duplicate fee application
            $checkStmt = $pdo->prepare("SELECT status FROM games WHERE id = ?");
            $checkStmt->execute([$gameId]);
            $currentStatus = $checkStmt->fetchColumn();
            
            if ($currentStatus !== 'playing') {
                // Update game status to playing
                $sql = "UPDATE games SET status = 'playing' WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$gameId]);
                
                // Apply game start fees (only once when status changes to 'playing')
                $feeResult = applyGameStartFees($gameId, null);
                if ($feeResult['success']) {
                    error_log("=== GAME START FEES APPLIED ===");
                    error_log("Game ID: $gameId");
                    error_log("Players: {$feeResult['player_count']}");
                    error_log("Total Pot: {$feeResult['total_pot']} ETB");
                    error_log("Total Fees Collected: {$feeResult['total_fees']} ETB");
                    
                    foreach ($feeResult['fees_applied'] as $fee) {
                        error_log("  - {$fee['fee_name']}: {$fee['amount_collected']} ETB");
                    }
                    error_log("================================");
                } else {
                    error_log("Game Start Fees Info: " . $feeResult['message']);
                }
            }
            
            $timer['status'] = 'playing';
        } catch (Exception $e) {
            error_log("Update game status error: " . $e->getMessage());
        }
    }
    
    return $timer;
}

/**
 * Calculate possible win based on players
 */
function calculatePossibleWin(int $playerCount): int {
    // Each player pays 10 birr, system takes 2 birr fee per player
    // 8 players = 56 birr win ((8 * 10) - (8 * 2) = 80 - 16 = 64, not 56)
    // Wait, you said 8 players = 56 birr, so let me recalculate:
    // If 8 players = 56 birr, then: 56 = (8 * 10) - total_fee
    // total_fee = 80 - 56 = 24 birr
    // fee_per_player = 24 / 8 = 3 birr per player
    
    $stakePerPlayer = 10;
    $feePerPlayer = 3; // 3 birr fee per player to get 56 birr for 8 players
    $totalStake = $playerCount * $stakePerPlayer;
    $totalFees = $playerCount * $feePerPlayer;
    $possibleWin = $totalStake - $totalFees;
    
    // Ensure minimum win amount
    if ($playerCount >= 1) {
        $possibleWin = max($possibleWin, 8); // Minimum 8 birr for 1 player
    }
    
    return max(0, $possibleWin);
}

?>
