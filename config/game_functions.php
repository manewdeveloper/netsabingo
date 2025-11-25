<?php
require_once 'database.php';

// Performance optimization constants
define('CACHE_DURATION', 300); // 5 minutes
define('MAX_GAMES_PER_PAGE', 20);

/**
 * Enhanced caching function for game data
 */
function cacheGameData($key, $data, $duration = CACHE_DURATION) {
    if (function_exists('apcu_store')) {
        apcu_store("game_data_$key", $data, $duration);
    }
}

/**
 * Get cached game data
 */
function getCachedGameData($key) {
    if (function_exists('apcu_fetch')) {
        return apcu_fetch("game_data_$key");
    }
    return null;
}

/**
 * Get active games from database with caching
 */
function getActiveGames(): array {
    // Try cache first
    $cachedGames = getCachedGameData('active_games');
    if ($cachedGames !== null) {
        return $cachedGames;
    }
    
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT g.*, 
                       COALESCE(player_counts.total_players, 0) as current_players,
                       gs.setting_value as timer_seconds,
                       COALESCE(player_counts.total_players, 0) as total_participants
                FROM games g 
                LEFT JOIN game_settings gs ON gs.setting_key = 'default_timer_seconds' 
                LEFT JOIN (
                    SELECT game_id, COUNT(DISTINCT user_id) as total_players
                    FROM (
                        SELECT game_id, user_id FROM select_cards WHERE status IN ('selected', 'confirmed')
                        UNION ALL
                        SELECT game_id, user_id FROM confirmed_cards WHERE status = 'confirmed'
                    ) combined
                    GROUP BY game_id
                ) player_counts ON g.id = player_counts.game_id
                WHERE (g.status IN ('playing', 'waiting', 'none') OR g.status = '' OR g.status IS NULL) 
                ORDER BY g.created_at DESC
                LIMIT " . MAX_GAMES_PER_PAGE;
        
        $stmt = $pdo->query($sql);
        $games = $stmt->fetchAll();
        
        // Cache the results
        cacheGameData('active_games', $games);
        
        return $games;
        
    } catch (Exception $e) {
        error_log("Get active games error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get game by ID with timer settings
 */
function getGameByIdWithTimer(int $gameId): ?array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT g.*, 
                       gs.setting_value as timer_seconds
                FROM games g 
                LEFT JOIN game_settings gs ON gs.setting_key = 'default_timer_seconds' 
                WHERE g.id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $result = $stmt->fetch();
        
        return $result ?: null;
        
    } catch (Exception $e) {
        error_log("Get game by ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Save user's selected number
 */
function saveSelectedNumber(int $gameId, int $userId, int $selectedNumber): bool {
    $pdo = getPDOConnection();
    
    try {
        // Check if user already has a selection for this game
        $sql = "SELECT id FROM select_cards WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update existing selection
            $sql = "UPDATE select_cards 
                    SET selected_number = ?, is_selected = 1, selection_time = NOW(), status = 'pending'
                    WHERE game_id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$selectedNumber, $gameId, $userId]);
        } else {
            // Insert new selection
            $sql = "INSERT INTO select_cards 
                    (game_id, user_id, selected_number, is_selected, selection_time, status) 
                    VALUES (?, ?, ?, 1, NOW(), 'pending')";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$gameId, $userId, $selectedNumber]);
        }
        
    } catch (Exception $e) {
        error_log("Save selected number error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user's selected number for a game
 */
function getUserSelectedNumber(int $gameId, int $userId): ?int {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT selected_number FROM select_cards 
                WHERE game_id = ? AND user_id = ? AND is_selected = 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $result = $stmt->fetch();
        
        return $result ? (int)$result['selected_number'] : null;
        
    } catch (Exception $e) {
        error_log("Get user selected number error: " . $e->getMessage());
        return null;
    }
}

/**
 * Clear user's selected number
 */
function clearUserSelection(int $gameId, int $userId): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "UPDATE select_cards 
                SET is_selected = 0, status = 'cancelled'
                WHERE game_id = ? AND user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$gameId, $userId]);
        
    } catch (Exception $e) {
        error_log("Clear user selection error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all selected numbers for a game (for showing other players' selections)
 */
function getAllSelectedNumbers(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT sc.selected_number, sc.user_id, u.username
                FROM select_cards sc
                JOIN users u ON sc.user_id = u.id
                WHERE sc.game_id = ? AND sc.is_selected = 1
                ORDER BY sc.selection_time";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        return $stmt->fetchAll();
        
    } catch (Exception $e) {
        error_log("Get all selected numbers error: " . $e->getMessage());
        return [];
    }
}

/**
 * Confirm user's selection
 */
function confirmUserSelection(int $gameId, int $userId): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "UPDATE select_cards 
                SET status = 'confirmed'
                WHERE game_id = ? AND user_id = ? AND is_selected = 1";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$gameId, $userId]);
        
    } catch (Exception $e) {
        error_log("Confirm user selection error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get game timer settings
 */
function getGameTimerSettings(): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT setting_key, setting_value 
                FROM game_settings 
                WHERE setting_key IN ('default_timer_seconds', 'selection_time_limit', 'auto_start_timer')
                AND is_active = 1";
        
        $stmt = $pdo->query($sql);
        $settings = [];
        
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = (int)$row['setting_value'];
        }
        
        return $settings;
        
    } catch (Exception $e) {
        error_log("Get game timer settings error: " . $e->getMessage());
        return [
            'default_timer_seconds' => 45,
            'selection_time_limit' => 60,
            'auto_start_timer' => 30
        ];
    }
}

/**
 * Get user statistics for profile from the new game_history table
 */
function getUserStatistics(int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        // Try to get from the new game_history table first
        $sql = "SELECT 
                    COUNT(*) as total_games,
                    SUM(CASE WHEN game_status = 'won' THEN 1 ELSE 0 END) as total_wins,
                    SUM(CASE WHEN game_status = 'lost' THEN 1 ELSE 0 END) as total_losses,
                    SUM(stake_amount) as total_staked,
                    SUM(prize_amount) as total_winnings
                FROM game_history 
                WHERE user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($stats) {
            $totalGames = (int)$stats['total_games'];
            $totalWins = (int)$stats['total_wins'];
            $totalLosses = (int)$stats['total_losses'];
            $totalStaked = (float)$stats['total_staked'];
            $totalWinnings = (float)$stats['total_winnings'];
            
            // Calculate win rate
            $winRate = $totalGames > 0 ? round(($totalWins / $totalGames) * 100, 1) : 0;
            
            return [
                'total_games' => $totalGames,
                'total_wins' => $totalWins,
                'total_losses' => $totalLosses,
                'win_rate' => $winRate,
                'total_staked' => $totalStaked,
                'total_winnings' => $totalWinnings,
                'net_profit' => $totalWinnings - $totalStaked
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get user statistics error: " . $e->getMessage());
    }
    
    // Fallback to old method if new table doesn't exist
    try {
        // Get total games played
        $sql = "SELECT COUNT(*) as total_games FROM select_cards WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $totalGames = (int)$stmt->fetchColumn();
        
        // Get total wins
        $sql = "SELECT COUNT(*) as total_wins FROM select_cards WHERE user_id = ? AND status = 'winner'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $totalWins = (int)$stmt->fetchColumn();
        
        // Calculate losses
        $totalLosses = $totalGames - $totalWins;
        
        // Calculate win rate
        $winRate = $totalGames > 0 ? round(($totalWins / $totalGames) * 100, 1) : 0;
        
        return [
            'total_games' => $totalGames,
            'total_wins' => $totalWins,
            'total_losses' => $totalLosses,
            'win_rate' => $winRate,
            'total_staked' => $totalGames * 80, // Estimate
            'total_winnings' => $totalWins * 88, // Estimate
            'net_profit' => ($totalWins * 88) - ($totalGames * 80) // Estimate
        ];
        
    } catch (Exception $e) {
        error_log("Fallback user statistics error: " . $e->getMessage());
        return [
            'total_games' => 0,
            'total_wins' => 0,
            'total_losses' => 0,
            'win_rate' => 0,
            'total_staked' => 0,
            'total_winnings' => 0,
            'net_profit' => 0
        ];
    }
}

/**
 * Get user game history from the new game_history table
 */
function getGameHistory(int $userId, int $limit = 50, int $offset = 0): array {
    $pdo = getPDOConnection();
    
    try {
        // Try to get from the new game_history table first
        $sql = "SELECT 
                    id,
                    game_id,
                    card_number,
                    stake_amount,
                    prize_amount,
                    numbers_called,
                    bingo_achieved,
                    winning_pattern,
                    game_status,
                    started_at,
                    completed_at,
                    created_at as date_played
                FROM game_history 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $limit, $offset]);
        $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format the data
        $formattedGames = [];
        foreach ($games as $game) {
            $formattedGames[] = [
                'id' => $game['id'],
                'game_id' => $game['game_id'],
                'card_number' => $game['card_number'],
                'stake_amount' => (float)$game['stake_amount'],
                'prize_amount' => (float)$game['prize_amount'],
                'numbers_called' => json_decode($game['numbers_called'] ?? '[]', true),
                'bingo_achieved' => (bool)$game['bingo_achieved'],
                'winning_pattern' => $game['winning_pattern'],
                'status' => $game['game_status'],
                'game_status' => $game['game_status'],
                'is_winner' => $game['game_status'] === 'won',
                'date_played' => $game['date_played'],
                'date_completed' => $game['completed_at'],
                'result' => $game['game_status'] === 'won' ? 'Won' : 
                           ($game['game_status'] === 'lost' ? 'Lost' : 'In Progress')
            ];
        }
        
        return $formattedGames;
        
    } catch (Exception $e) {
        error_log("Get game history error: " . $e->getMessage());
        
        // Fallback to old method if new table doesn't exist
        try {
            $sql = "SELECT 
                        g.id as game_id,
                        g.stake_amount,
                        g.prize_amount,
                        g.status as game_status,
                        g.created_at as game_created_at,
                        g.completed_at,
                        sc.status as selection_status,
                        sc.card_number,
                        sc.created_at as selection_created_at
                    FROM select_cards sc
                    LEFT JOIN games g ON sc.game_id = g.id
                    WHERE sc.user_id = ?
                    ORDER BY sc.created_at DESC
                    LIMIT ? OFFSET ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $limit, $offset]);
            $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format the data
            $formattedGames = [];
            foreach ($games as $game) {
                $formattedGames[] = [
                    'game_id' => $game['game_id'],
                    'card_number' => $game['card_number'],
                    'stake_amount' => (float)$game['stake_amount'],
                    'prize_amount' => (float)$game['prize_amount'],
                    'status' => $game['selection_status'] ?: 'pending',
                    'game_status' => $game['game_status'] ?: 'active',
                    'is_winner' => $game['selection_status'] === 'winner',
                    'date_played' => $game['selection_created_at'],
                    'date_completed' => $game['completed_at'],
                    'result' => $game['selection_status'] === 'winner' ? 'Won' : 
                               ($game['game_status'] === 'completed' ? 'Lost' : 'In Progress')
                ];
            }
            
            return $formattedGames;
            
        } catch (Exception $fallbackError) {
            error_log("Fallback game history error: " . $fallbackError->getMessage());
            return [];
        }
    }
}

/**
 * Get wallet transaction history
 */
function getWalletTransactions(int $userId, int $limit = 50, int $offset = 0): array {
    $pdo = getPDOConnection();
    
    try {
        // Try to get transactions from transactions table
        $sql = "SELECT 
                    amount,
                    transaction_type,
                    description,
                    created_at
                FROM transactions 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $limit, $offset]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format transactions
        $formattedTransactions = [];
        foreach ($transactions as $transaction) {
            $formattedTransactions[] = [
                'amount' => (float)$transaction['amount'],
                'type' => $transaction['transaction_type'],
                'description' => $transaction['description'],
                'date' => $transaction['created_at'],
                'is_credit' => in_array($transaction['transaction_type'], ['win', 'deposit', 'bonus'])
            ];
        }
        
        return $formattedTransactions;
        
    } catch (Exception $e) {
        error_log("Get wallet transactions error: " . $e->getMessage());
        
        // If transactions table doesn't exist, return empty array
        // In production, you might want to create mock data or use a different approach
        return [];
    }
}

/**
 * Insert game history record
 */
function insertGameHistory(int $gameId, int $userId, array $gameData): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "INSERT INTO game_history 
                (game_id, user_id, card_id, card_number, stake_amount, prize_amount, 
                 numbers_called, bingo_achieved, winning_pattern, game_status, 
                 started_at, completed_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $gameId,
            $userId,
            $gameData['card_id'] ?? null,
            $gameData['card_number'] ?? null,
            $gameData['stake_amount'] ?? 0,
            $gameData['prize_amount'] ?? 0,
            json_encode($gameData['numbers_called'] ?? []),
            $gameData['bingo_achieved'] ?? 0,
            $gameData['winning_pattern'] ?? null,
            $gameData['game_status'] ?? 'playing',
            $gameData['started_at'] ?? null,
            $gameData['completed_at'] ?? date('Y-m-d H:i:s')
        ]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Insert game history error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update game history when completed
 */
function updateGameHistory(int $gameId, int $userId, array $updateData): bool {
    $pdo = getPDOConnection();
    
    try {
        $setClause = [];
        $values = [];
        
        foreach ($updateData as $key => $value) {
            $setClause[] = "$key = ?";
            if ($key === 'numbers_called') {
                $values[] = json_encode($value);
            } else {
                $values[] = $value;
            }
        }
        
        $setClause[] = "completed_at = NOW()";
        $values[] = $gameId;
        $values[] = $userId;
        
        $sql = "UPDATE game_history SET " . implode(', ', $setClause) . 
               " WHERE game_id = ? AND user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($values);
        
    } catch (Exception $e) {
        error_log("Update game history error: " . $e->getMessage());
        return false;
    }
}

/**
 * Insert card history record
 */
function insertCardHistory(int $gameId, int $userId, array $cardData): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "INSERT INTO card_history 
                (game_id, user_id, card_number, card_data, selected_number, 
                 is_selected, selection_time, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $gameId,
            $userId,
            $cardData['card_number'] ?? 0,
            json_encode($cardData['card_data'] ?? []),
            $cardData['selected_number'] ?? null,
            $cardData['is_selected'] ?? 0,
            $cardData['selection_time'] ?? date('Y-m-d H:i:s'),
            $cardData['status'] ?? 'pending'
        ]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Insert card history error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update card history status
 */
function updateCardHistoryStatus(int $gameId, int $userId, string $status): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "UPDATE card_history SET status = ?, confirmation_time = NOW() 
                WHERE game_id = ? AND user_id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$status, $gameId, $userId]);
        
    } catch (Exception $e) {
        error_log("Update card history status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Create transaction record
 */
function createTransaction(int $userId, array $transactionData): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "INSERT INTO transactions 
                (user_id, game_id, amount, transaction_type, description, 
                 reference_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $userId,
            $transactionData['game_id'] ?? null,
            $transactionData['amount'] ?? 0,
            $transactionData['transaction_type'] ?? 'stake',
            $transactionData['description'] ?? '',
            $transactionData['reference_id'] ?? null,
            $transactionData['status'] ?? 'completed'
        ]);
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Create transaction error: " . $e->getMessage());
        return false;
    }
}


/**
 * Get game start time for timer calculation
 */
function getGameStartTime(int $gameId): ?DateTime {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT created_at FROM games WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $result = $stmt->fetch();
        
        return $result ? new DateTime($result['created_at']) : null;
        
    } catch (Exception $e) {
        error_log("Get game start time error: " . $e->getMessage());
        return null;
    }
}

/**
 * Generate bingo card for user
 */
function generateBingoCard(int $gameId, int $userId, int $selectedNumber): array {
    $pdo = getPDOConnection();
    
    try {
        // Generate card numbers excluding selected number
        $cardData = generateBingoCardFromSelected($selectedNumber);
        
        // Save card to database
        $cardHash = hash('sha256', json_encode($cardData));
        $serial = 'CARD-' . $userId . '-' . $gameId . '-' . time();
        
        $sql = "INSERT INTO cards 
                (round_id, user_id, serial, card_hash, grid_json, selected_number) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            1, // Default round_id, should be updated based on actual game round
            $userId,
            $serial,
            $cardHash,
            json_encode($cardData),
            $selectedNumber
        ]);
        
        return $cardData;
        
    } catch (Exception $e) {
        error_log("Generate bingo card error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get user's confirmed card
 */
function getUserCard(int $gameId, int $userId): ?array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT c.*, sc.selected_number 
                FROM cards c
                JOIN select_cards sc ON c.select_card_id = sc.id
                WHERE c.user_id = ? AND sc.game_id = ? AND sc.status = 'confirmed'";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $gameId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $result['grid_data'] = json_decode($result['grid_json'], true);
            return $result;
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Get user card error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get next round number for a game
 */
function getNextRoundNumber(int $gameId): int {
    global $conn;

    try {
        $stmt = $conn->prepare("SELECT COALESCE(MAX(round_number), 0) + 1 AS next_round FROM game_rounds WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return (int)($row['next_round'] ?? 1);
    } catch (Exception $e) {
        error_log("Get next round number error: " . $e->getMessage());
        return 1;
    }
}

/**
 * Start game timer for a specific game
 */
function startGameTimer(int $gameId): bool {
    global $conn;
    
    try {
        // Check if there's already an active round for this game
        $stmt = $conn->prepare("
            SELECT id FROM game_rounds 
            WHERE game_id = ? AND status IN ('scheduled', 'in_progress')
            ORDER BY scheduled_start_at DESC 
            LIMIT 1
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Timer already exists for this game
            return true;
        }
        
        $roundNumber = getNextRoundNumber($gameId);
        
        // Create a new round with timer starting now + 60 seconds
        $startTime = date('Y-m-d H:i:s', strtotime('+60 seconds'));
        $stmt = $conn->prepare("
            INSERT INTO game_rounds (game_id, round_number, status, scheduled_start_at, created_at) 
            VALUES (?, ?, 'scheduled', ?, NOW())
        ");
        $stmt->bind_param("iis", $gameId, $roundNumber, $startTime);
        
        if ($stmt->execute()) {
            error_log("Started new game round for game $gameId with start time: $startTime");
            return true;
        } else {
            error_log("Failed to create game round for game ID: $gameId");
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Start game timer error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get synchronized timer data for a game
 */
function getSynchronizedTimer(int $gameId): array {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                gr.id as round_id,
                gr.status,
                gr.scheduled_start_at,
                gr.started_at,
                gr.ended_at,
                COUNT(DISTINCT gp.id) as player_count
            FROM game_rounds gr
            LEFT JOIN game_players gp ON gr.id = gp.round_id
            WHERE gr.game_id = ? AND gr.status IN ('scheduled', 'in_progress')
            GROUP BY gr.id
            ORDER BY gr.scheduled_start_at ASC
            LIMIT 1
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $round = $result->fetch_assoc();
        
        // If no active round, create one with a 60-second timer
        if (!$round) {
            // Start a new round if players are active
            startGameTimer($gameId);
            
            // Get the newly created round
            $stmt = $conn->prepare("
                SELECT 
                    gr.id as round_id,
                    gr.status,
                    gr.scheduled_start_at,
                    gr.started_at,
                    gr.ended_at,
                    COUNT(DISTINCT gp.id) as player_count
                FROM game_rounds gr
                LEFT JOIN game_players gp ON gr.id = gp.round_id
                WHERE gr.game_id = ? AND gr.status IN ('scheduled', 'in_progress')
                GROUP BY gr.id
                ORDER BY gr.scheduled_start_at ASC
                LIMIT 1
            ");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
            $result = $stmt->get_result();
            $round = $result->fetch_assoc();
        }
        
        if (!$round) {
            // Still no round - return default timer
            return [
                'status' => 'none',
                'player_count' => 0,
                'time_remaining' => 60,
                'countdown_display' => '01:00',
                'timer_started' => true
            ];
        }
        
        $now = time();
        $status = 'none';
        $timeRemaining = 0;
        $countdownDisplay = '01:00';
        
        if ($round['status'] === 'scheduled') {
            $startTime = strtotime($round['scheduled_start_at']);
            $timeRemaining = max(0, $startTime - $now);
            
            if ($timeRemaining > 0) {
                $status = 'waiting';
                $minutes = floor($timeRemaining / 60);
                $seconds = $timeRemaining % 60;
                $countdownDisplay = str_pad($minutes, 2, '0', STR_PAD_LEFT) . ":" . str_pad($seconds, 2, '0', STR_PAD_LEFT);
            } else {
                // Timer expired - create new 50-second timer for continuous countdown
                $newStartTime = date('Y-m-d H:i:s', strtotime('+50 seconds'));
                $updateStmt = $conn->prepare("UPDATE game_rounds SET scheduled_start_at = ? WHERE id = ?");
                $updateStmt->bind_param("si", $newStartTime, $round['round_id']);
                $updateStmt->execute();
                
                $status = 'waiting';
                $timeRemaining = 50;
                $countdownDisplay = '00:50';
            }
        } elseif ($round['status'] === 'in_progress') {
            $status = 'playing';
            $countdownDisplay = 'Playing Now';
            $timeRemaining = 0;
        }
        
        return [
            'status' => $status,
            'player_count' => (int)$round['player_count'],
            'time_remaining' => $timeRemaining,
            'countdown_display' => $countdownDisplay,
            'timer_started' => $timeRemaining > 0 || $status === 'waiting'
        ];
        
    } catch (Exception $e) {
        error_log("Get synchronized timer error: " . $e->getMessage());
        return [
            'status' => 'none',
            'player_count' => 0,
            'time_remaining' => 60,
            'countdown_display' => '01:00',
            'timer_started' => true
        ];
    }
}

/**
 * Helper function to generate bingo card numbers (from confirm-cards.php)
 */
function generateBingoCardFromSelected($selectedNumber = null) {
    // Initialize empty arrays for each column
    $B = [];
    $I = [];
    $N = [];
    $G = [];
    $O = [];
    
    // Generate random numbers for each column, excluding the selected number
    // B column: 0-15 (exclude selected number if it's in this range)
    while (count($B) < 5) {
        $num = rand(0, 15);
        if (!in_array($num, $B) && $num != $selectedNumber) {
            $B[] = $num;
        }
    }
    sort($B);
    
    // I column: 16-30 (exclude selected number if it's in this range)
    while (count($I) < 5) {
        $num = rand(16, 30);
        if (!in_array($num, $I) && $num != $selectedNumber) {
            $I[] = $num;
        }
    }
    sort($I);
    
    // N column: 31-45 (with FREE space in center, exclude selected number if it's in this range)
    while (count($N) < 4) {
        $num = rand(31, 45);
        if (!in_array($num, $N) && $num != $selectedNumber) {
            $N[] = $num;
        }
    }
    sort($N);
    // Insert FREE space in middle position (after 2 numbers)
    array_splice($N, 2, 0, 'FREE');
    
    // G column: 46-60 (exclude selected number if it's in this range)
    while (count($G) < 5) {
        $num = rand(46, 60);
        if (!in_array($num, $G) && $num != $selectedNumber) {
            $G[] = $num;
        }
    }
    sort($G);
    
    // O column: 61-75 (exclude selected number if it's in this range)
    while (count($O) < 5) {
        $num = rand(61, 75);
        if (!in_array($num, $O) && $num != $selectedNumber) {
            $O[] = $num;
        }
    }
    sort($O);
    
    return [
        'B' => $B,
        'I' => $I,
        'N' => $N,
        'G' => $G,
        'O' => $O
    ];
}
?>
