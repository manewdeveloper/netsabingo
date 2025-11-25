<?php
require_once 'database.php';
require_once 'game_functions.php';

/**
 * Process referral registration
 */
function processReferralRegistration(int $referredUserId, string $referralCode): array {
    $pdo = getPDOConnection();
    
    try {
        // Find referrer by code
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? AND id != ?");
        $stmt->execute([$referralCode, $referredUserId]);
        $referrer = $stmt->fetch();
        
        if (!$referrer) {
            return ['success' => false, 'message' => 'Invalid referral code'];
        }
        
        $referrerId = $referrer['id'];
        
        // Check if referral already exists
        $stmt = $pdo->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id = ?");
        $stmt->execute([$referrerId, $referredUserId]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Referral already exists'];
        }
        
        // Create referral record
        $stmt = $pdo->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, referral_code, reward_amount, status)
            VALUES (?, ?, ?, 0.00, 'pending')
        ");
        $stmt->execute([$referrerId, $referredUserId, $referralCode]);
        
        // Log referral creation
        error_log("Referral created: Referrer $referrerId referred user $referredUserId with code $referralCode");
        
        return ['success' => true, 'message' => 'Referral processed successfully'];
        
    } catch (Exception $e) {
        error_log("Process referral registration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error processing referral'];
    }
}

/**
 * Confirm referral when referred user makes first deposit/plays first game
 */
function confirmReferral(int $referredUserId): array {
    $pdo = getPDOConnection();
    
    try {
        // Find pending referral for this user
        $stmt = $pdo->prepare("
            SELECT id, referrer_user_id, referral_code 
            FROM referrals 
            WHERE referred_user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$referredUserId]);
        $referral = $stmt->fetch();
        
        if (!$referral) {
            return ['success' => false, 'message' => 'No pending referral found'];
        }
        
        // Update referral status to confirmed
        $stmt = $pdo->prepare("
            UPDATE referrals 
            SET status = 'confirmed', confirmed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$referral['id']]);
        
        // Add reward to referrer's balance (assuming users table has balance column)
        $rewardAmount = 5.00; // Default reward amount
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET balance = balance + ? 
            WHERE id = ?
        ");
        $stmt->execute([$rewardAmount, $referral['referrer_user_id']]);
        
        // Update referral with reward amount and mark as rewarded
        $stmt = $pdo->prepare("
            UPDATE referrals 
            SET reward_amount = ?, status = 'rewarded' 
            WHERE id = ?
        ");
        $stmt->execute([$rewardAmount, $referral['id']]);
        
        // Get referrer info for notification
        $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
        $stmt->execute([$referral['referrer_user_id']]);
        $referrer = $stmt->fetch();
        
        // Get referred user info
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$referredUserId]);
        $referredUser = $stmt->fetch();
        
        error_log("Referral confirmed and rewarded: {$referrer['username']} earned $rewardAmount for referring {$referredUser['username']}");
        
        return [
            'success' => true, 
            'message' => 'Referral confirmed and reward paid',
            'reward_amount' => $rewardAmount,
            'referrer' => $referrer
        ];
        
    } catch (Exception $e) {
        error_log("Confirm referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error confirming referral'];
    }
}

/**
 * Get referral statistics for admin dashboard
 */
function getReferralStatistics(): array {
    $pdo = getPDOConnection();
    
    try {
        $stats = [];
        
        // Total referrals
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM referrals");
        $stmt->execute();
        $stats['total_referrals'] = $stmt->fetch()['total'];
        
        // Pending referrals
        $stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM referrals WHERE status = 'pending'");
        $stmt->execute();
        $stats['pending_referrals'] = $stmt->fetch()['pending'];
        
        // Confirmed referrals
        $stmt = $pdo->prepare("SELECT COUNT(*) as confirmed FROM referrals WHERE status = 'confirmed'");
        $stmt->execute();
        $stats['confirmed_referrals'] = $stmt->fetch()['confirmed'];
        
        // Rewarded referrals
        $stmt = $pdo->prepare("SELECT COUNT(*) as rewarded FROM referrals WHERE status = 'rewarded'");
        $stmt->execute();
        $stats['rewarded_referrals'] = $stmt->fetch()['rewarded'];
        
        // Total rewards paid
        $stmt = $pdo->prepare("SELECT SUM(reward_amount) as total_rewards FROM referrals WHERE status = 'rewarded'");
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_rewards_paid'] = $result['total_rewards'] ?? 0;
        
        // This month referrals
        $stmt = $pdo->prepare("SELECT COUNT(*) as this_month FROM referrals WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
        $stmt->execute();
        $stats['this_month_referrals'] = $stmt->fetch()['this_month'];
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Get referral statistics error: " . $e->getMessage());
        return [];
    }
}

/**
 * Update game status based on player activity
*/
function updateGameStatusManager(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        // Get current game info
        $game = getGameByIdWithTimer($gameId);
        if (!$game) {
            return ['success' => false, 'message' => 'Game not found'];
        }
        
        // Count confirmed players
        $sql = "SELECT COUNT(*) as player_count FROM select_cards WHERE game_id = ? AND status = 'confirmed'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $playerCount = $stmt->fetch()['player_count'];
        
        $newStatus = $game['status'];
        $timeRemaining = null;
        
        // Status logic based on player count and time
        if ($playerCount == 0) {
            // No players - status should be 'none' (open for joining)
            $newStatus = 'none';
        } elseif ($playerCount == 1) {
            // First player joined - start countdown and set to 'waiting'
            if ($game['status'] == 'none') {
                $newStatus = 'waiting';
                // Record the time when first player joined
                $sql = "UPDATE games SET first_player_joined = NOW() WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$gameId]);
            } else {
                $newStatus = 'waiting';
            }
        } elseif ($playerCount >= 2) {
            // Multiple players - check if countdown should start
            if ($game['status'] == 'waiting') {
                // Check if 50 seconds have passed since first player joined
                $sql = "SELECT first_player_joined FROM games WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$gameId]);
                $result = $stmt->fetch();
                
                if ($result && $result['first_player_joined']) {
                    $joinTime = new DateTime($result['first_player_joined']);
                    $currentTime = new DateTime();
                    $elapsedSeconds = $currentTime->getTimestamp() - $joinTime->getTimestamp();
                    
                    if ($elapsedSeconds >= 50) {
                        $newStatus = 'playing';
                    } else {
                        $timeRemaining = 50 - $elapsedSeconds;
                    }
                }
            } else if ($game['status'] == 'none') {
                // First player just joined, start waiting
                $newStatus = 'waiting';
                $sql = "UPDATE games SET first_player_joined = NOW() WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$gameId]);
            }
        }
        
        // Update game status in database
        $sql = "UPDATE games SET status = ?, players_count = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$newStatus, $playerCount, $gameId]);
        
        return [
            'success' => true,
            'status' => $newStatus,
            'player_count' => $playerCount,
            'time_remaining' => $timeRemaining
        ];
        
    } catch (Exception $e) {
        error_log("Update game status error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Get game time remaining for countdown
 */
function getGameTimeRemaining(int $gameId): int {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT status, first_player_joined, created_at FROM games WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) {
            return 0;
        }
        
        if ($game['status'] === 'playing') {
            return 0; // Game is already playing
        }
        
        if ($game['status'] === 'none') {
            return 50; // Default countdown time
        }
        
        // For waiting status, calculate time since first player joined
        if ($game['first_player_joined']) {
            $joinTime = new DateTime($game['first_player_joined']);
            $currentTime = new DateTime();
            $elapsedSeconds = $currentTime->getTimestamp() - $joinTime->getTimestamp();
            return max(0, 50 - $elapsedSeconds);
        }
        
        return 50;
        
    } catch (Exception $e) {
        error_log("Get game time remaining error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Handle player joining game
 */
function playerJoinGame(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        // Debug: Log the attempt
        error_log("DEBUG: playerJoinGame called with game_id=$gameId, user_id=$userId");
        
        // Check if user is valid
        if ($userId <= 0) {
            error_log("DEBUG: Invalid user_id: $userId");
            return ['success' => false, 'message' => 'User not logged in'];
        }
        
        // Check if game exists
        $sql = "SELECT id FROM games WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) {
            error_log("DEBUG: Game not found with id: $gameId");
            return ['success' => false, 'message' => 'Game not found'];
        }
        
        // Check if user already has a selection for this game
        $sql = "SELECT id FROM select_cards WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            // Create initial selection record
            $sql = "INSERT INTO select_cards (game_id, user_id, selected_number, is_selected, status) 
                    VALUES (?, ?, 0, 0, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId, $userId]);
            error_log("DEBUG: Created new select_cards record for game_id=$gameId, user_id=$userId");
        } else {
            error_log("DEBUG: User already has selection record for game_id=$gameId, user_id=$userId");
        }
        
    // Update game status (use manager implementation)
    $result = updateGameStatusManager($gameId);
        error_log("DEBUG: Updated game status result: " . json_encode($result));
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Player join game error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Process win claim and update user balance
 */
function processWinClaim(int $gameId, int $userId, float $prizeAmount): array {
    $pdo = getPDOConnection();
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get current user balance
        $wallet = getUserWallet($userId);
        
        if (!$wallet) {
            throw new Exception('User wallet not found');
        }
        
        $currentBalance = (float)$wallet['balance'];
        
        // Add prize to balance using updateUserWallet with credit type
        $updateSuccess = updateUserWallet($userId, $prizeAmount, 'credit');
        
        if (!$updateSuccess) {
            throw new Exception('Failed to update wallet balance');
        }
        
        $newBalance = $currentBalance + $prizeAmount;
        
        // Create transaction record for win
        try {
            $sql = "INSERT INTO transactions (user_id, amount, transaction_type, description, created_at) 
                    VALUES (?, ?, 'win', 'Bingo win for game ID: $gameId', NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $prizeAmount]);
        } catch (Exception $e) {
            // Transaction table might have different structure - log but continue
            error_log("Transaction record failed: " . $e->getMessage());
        }
        
        // Update game status to completed
        try {
            $sql = "UPDATE games SET status = 'completed', winner_id = ?, completed_at = NOW() 
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $gameId]);
        } catch (Exception $e) {
            error_log("Game status update failed: " . $e->getMessage());
        }
        
        // Update user's selection status to winner
        try {
            $sql = "UPDATE select_cards SET status = 'winner' 
                    WHERE game_id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId, $userId]);
        } catch (Exception $e) {
            error_log("Selection status update failed: " . $e->getMessage());
        }
        
        // Update game history record
        try {
            require_once 'game_functions.php';
            $updateData = [
                'game_status' => 'won',
                'bingo_achieved' => 1,
                'prize_amount' => $prizeAmount
            ];
            updateGameHistory($gameId, $userId, $updateData);
        } catch (Exception $e) {
            error_log("Game history update failed: " . $e->getMessage());
        }
        
        // Commit transaction
        $pdo->commit();
        
        error_log("Win processed: User $userId, Prize $prizeAmount, New balance $newBalance");
        
        return [
            'success' => true,
            'message' => 'Win processed successfully',
            'new_balance' => $newBalance,
            'prize_amount' => $prizeAmount
        ];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log("Win processing error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Process game payment and deduct balance
 */
function processGamePayment(int $gameId, int $userId, float $amount): array {
    $pdo = getPDOConnection();
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Check user balance using existing function from database.php
        $wallet = getUserWallet($userId);
        
        if (!$wallet) {
            throw new Exception('User wallet not found');
        }
        
        $currentBalance = (float)$wallet['balance'];
        
        // Check if sufficient balance
        if ($currentBalance < $amount) {
            throw new Exception('Insufficient balance');
        }
        
        // Deduct balance using flexible function
        $newBalance = $currentBalance - $amount;
        $updateSuccess = updateUserWallet($userId, $newBalance);
        
        if (!$updateSuccess) {
            throw new Exception('Failed to update wallet balance');
        }
        
        // Create transaction record (only if transactions table exists)
        try {
            $sql = "INSERT INTO transactions (user_id, amount, transaction_type, description, created_at) 
                    VALUES (?, ?, 'bet', 'Game bet for game ID: $gameId', NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $amount]);
        } catch (Exception $e) {
            // Transaction table might have different structure - log but continue
            error_log("Transaction record failed (table might have different structure): " . $e->getMessage());
        }
        
        // Update user's selection status to confirmed
        $sql = "UPDATE select_cards SET status = 'confirmed' 
                WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        
        // Commit transaction
        $pdo->commit();
        
        error_log("Payment processed: User $userId, Amount $amount, New balance $newBalance");
        
        return [
            'success' => true,
            'message' => 'Payment successful',
            'new_balance' => $newBalance
        ];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log("Payment processing error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Save game history data to database
 */
function saveGameHistoryData(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        // Get POST data
        $cardId = isset($_POST['card_id']) ? (int)$_POST['card_id'] : null;
        $cardNumber = isset($_POST['card_number']) ? (int)$_POST['card_number'] : null;
        $numbersCalled = $_POST['numbers_called'] ?? '[]';
        $bingoAchieved = isset($_POST['bingo_achieved']) ? (int)$_POST['bingo_achieved'] : 0;
        $winningPattern = $_POST['winning_pattern'] ?? null;
        $patternDetails = $_POST['pattern_details'] ?? null;
        $markedNumbers = $_POST['marked_numbers'] ?? '[]';
        $gameStatus = $_POST['game_status'] ?? 'playing';
        
        // Get game details for stake and prize amounts
        $sql = "SELECT * FROM games WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        
        if (!$game) {
            return ['success' => false, 'message' => 'Game not found'];
        }
        
        // Get current game session data
        $currentGame = $_SESSION['current_game'] ?? [];
        $stakeAmount = $currentGame['stake_amount'] ?? 0.00;
        $prizeAmount = $currentGame['possible_win'] ?? 0.00;
        
        // Check if game history already exists for this game and user
        $sql = "SELECT * FROM game_history WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $existingHistory = $stmt->fetch();
        
        if ($existingHistory) {
            // Update existing record
            $sql = "UPDATE game_history SET 
                    card_id = ?, card_number = ?, numbers_called = ?, 
                    bingo_achieved = ?, winning_pattern = ?, pattern_details = ?, 
                    marked_numbers = ?, game_status = ?, 
                    completed_at = CURRENT_TIMESTAMP 
                    WHERE game_id = ? AND user_id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cardId, $cardNumber, $numbersCalled, $bingoAchieved, $winningPattern, $patternDetails, $markedNumbers, $gameStatus, $gameId, $userId]);
        } else {
            // Insert new record
            $sql = "INSERT INTO game_history (
                    game_id, user_id, card_id, card_number, stake_amount, prize_amount, 
                    numbers_called, bingo_achieved, winning_pattern, pattern_details, marked_numbers, game_status, 
                    started_at, completed_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId, $userId, $cardId, $cardNumber, $stakeAmount, $prizeAmount, 
                              $numbersCalled, $bingoAchieved, $winningPattern, $patternDetails, $markedNumbers, $gameStatus]);
        }
        
        error_log("Game history saved: Game $gameId, User $userId, Status $gameStatus, Pattern $winningPattern");
        
        return ['success' => true, 'message' => 'Game history saved successfully'];
        
    } catch (Exception $e) {
        error_log("Save game history error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Check if game should be marked as won
 */
function checkGameWinStatus(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        // Check if there are any winners for this game
        $sql = "SELECT COUNT(*) as winner_count FROM winner_announcements WHERE game_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $winnerCount = $stmt->fetch()['winner_count'];
        
        if ($winnerCount > 0) {
            // Game has been won - update status
            $sql = "UPDATE games SET status = 'completed', updated_at = NOW() WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$gameId]);
            
            return ['success' => true, 'status' => 'completed', 'has_winner' => true];
        }
        
        return ['success' => true, 'status' => 'playing', 'has_winner' => false];
        
    } catch (Exception $e) {
        error_log("Check game win status error: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * AJAX handler for game status updates
 */
function handleGameStatusAjax() {
    header('Content-Type: application/json');
    
    // Debug: Log the incoming request
    error_log("DEBUG: AJAX request received: " . json_encode($_POST));
    
    if (!isset($_POST['ajax_action'])) {
        error_log("DEBUG: Invalid request - missing ajax_action");
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }
    
    // game_id is optional for get_all_games action
    $gameId = isset($_POST['game_id']) ? (int)$_POST['game_id'] : 0;
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    
    error_log("DEBUG: Processing ajax_action={$_POST['ajax_action']}, game_id=$gameId, user_id=$userId");
    
    try {
        switch ($_POST['ajax_action']) {
            case 'join_game':
                $result = playerJoinGame($gameId, $userId);
                error_log("DEBUG: playerJoinGame result: " . json_encode($result));
                echo json_encode($result);
                exit;
                
            case 'get_status':
                if ($gameId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Game ID required']);
                    exit;
                }
                $result = updateGameStatusManager($gameId);
                $result['time_remaining'] = getGameTimeRemaining($gameId);
                echo json_encode($result);
                exit;
                
            case 'check_win':
                $result = checkGameWinStatus($gameId);
                echo json_encode($result);
                exit;
                
            case 'get_timer':
                $timeRemaining = getGameTimeRemaining($gameId);
                echo json_encode(['success' => true, 'time_remaining' => $timeRemaining]);
                exit;
                
            case 'confirm_payment':
                $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
                $result = processGamePayment($gameId, $userId, $amount);
                echo json_encode($result);
                exit;
                
            case 'claim_win':
                $prizeAmount = isset($_POST['prize_amount']) ? (float)$_POST['prize_amount'] : 0;
                $result = processWinClaim($gameId, $userId, $prizeAmount);
                echo json_encode($result);
                exit;
                
            case 'save_game_history':
                $result = saveGameHistoryData($gameId, $userId);
                echo json_encode($result);
                exit;

            case 'apply_refresh_penalty':
                // Apply penalty for refreshing during active game
                $stakeAmount = isset($_POST['stake_amount']) ? (float)$_POST['stake_amount'] : 0;
                $penaltyAmount = $stakeAmount * 0.1; // 10% of stake as penalty

                try {
                    $pdo = getPDOConnection();

                    // Get current balance
                    $wallet = getUserWallet($userId);
                    if (!$wallet || (float)$wallet['balance'] < $penaltyAmount) {
                        echo json_encode(['success' => false, 'message' => 'Insufficient balance for penalty']);
                        exit;
                    }

                    // Deduct penalty
                    $newBalance = (float)$wallet['balance'] - $penaltyAmount;
                    $updateSuccess = updateUserWallet($userId, $newBalance);

                    if (!$updateSuccess) {
                        echo json_encode(['success' => false, 'message' => 'Failed to apply penalty']);
                        exit;
                    }

                    // Create penalty transaction
                    $sql = "INSERT INTO transactions (user_id, amount, transaction_type, description, created_at)
                            VALUES (?, ?, 'penalty', 'Refresh penalty during game - $penaltyAmount ETB', NOW())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$userId, -$penaltyAmount]);

                    error_log("Refresh penalty applied: User $userId, Penalty $penaltyAmount ETB, New balance $newBalance");

                    echo json_encode([
                        'success' => true,
                        'message' => 'Penalty applied successfully',
                        'penalty_amount' => $penaltyAmount,
                        'new_balance' => $newBalance
                    ]);
                } catch (Exception $e) {
                    error_log("Apply refresh penalty error: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;

            case 'stop_game':
                // Stop the game - update status to completed
                try {
                    $pdo = getPDOConnection();
                    $sql = "UPDATE games SET status = 'completed', completed_at = NOW() WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$gameId]);
                    echo json_encode(['success' => true, 'message' => 'Game stopped successfully']);
                } catch (Exception $e) {
                    error_log("Stop game error: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
                
            case 'get_all_games':
                // Get all active games with current player counts and status
                try {
                    $pdo = getPDOConnection();
                    $games = getActiveGames();
                    $gameData = [];
                    
                    foreach ($games as $game) {
                        // Get current player count from both select_cards and confirmed_cards
                        // Count distinct users who have joined (either selected or confirmed)
                        $playerCountSql = "SELECT COUNT(DISTINCT user_id) as player_count 
                                         FROM (
                                             SELECT user_id FROM select_cards 
                                             WHERE game_id = ? AND status IN ('selected', 'confirmed', 'pending')
                                             UNION
                                             SELECT user_id FROM confirmed_cards 
                                             WHERE game_id = ? AND status = 'confirmed'
                                         ) as all_players";
                        $playerStmt = $pdo->prepare($playerCountSql);
                        $playerStmt->execute([$game['id'], $game['id']]);
                        $playerData = $playerStmt->fetch();
                        $playerCount = (int)($playerData['player_count'] ?? 0);
                        
                        // Get timer status
                        $timer = getSynchronizedTimer($game['id']);
                        
                        // Calculate possible win (80% of total pot)
                        $stakeAmount = $game['ticket_price'] ?? 0;
                        $totalPot = max(1, $playerCount) * $stakeAmount; // Minimum 1 player
                        $possibleWin = $totalPot * 0.8;
                        
                        $gameData[] = [
                            'id' => $game['id'],
                            'stake_amount' => $stakeAmount,
                            'player_count' => $playerCount,
                            'possible_win' => $possibleWin,
                            'status' => $timer['status'] ?? 'none',
                            'time_remaining' => $timer['time_remaining'] ?? 0
                        ];
                    }
                    
                    echo json_encode(['success' => true, 'games' => $gameData]);
                } catch (Exception $e) {
                    error_log("Get all games error: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
                
            default:
                error_log("DEBUG: Unknown ajax_action: {$_POST['ajax_action']}");
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
                exit;
        }
    } catch (Exception $e) {
        error_log("AJAX handler error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    handleGameStatusAjax();
}
?>
