<?php
// Game Logic System - Bingo Win Detection and Number Management
require_once 'database.php';
require_once 'game_functions.php';

/**
 * Initialize game state - no pre-calling numbers
 */
function initializeGameState(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        // Get confirmed card for user
        $cardSql = "SELECT * FROM confirmed_cards WHERE game_id = ? AND user_id = ? AND status = 'confirmed'";
        $cardStmt = $pdo->prepare($cardSql);
        $cardStmt->execute([$gameId, $userId]);
        $confirmedCard = $cardStmt->fetch();
        
        if (!$confirmedCard) {
            return [
                'success' => false,
                'message' => 'No confirmed card found for this game'
            ];
        }
        
        // Initialize or get existing game state
        $stateSql = "SELECT * FROM game_states WHERE game_id = ? AND user_id = ?";
        $stateStmt = $pdo->prepare($stateSql);
        $stateStmt->execute([$gameId, $userId]);
        $gameState = $stateStmt->fetch();
        
        if (!$gameState) {
            // Create new game state
            $insertSql = "INSERT INTO game_states (game_id, user_id, card_data, selected_number, called_numbers, marked_numbers, status, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, 'playing', NOW())";
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([
                $gameId, 
                $userId, 
                $confirmedCard['card_data'], 
                $confirmedCard['selected_number'], 
                json_encode([]), // No pre-called numbers
                json_encode([]), // No pre-marked numbers
            ]);
            
            $gameStateId = $pdo->lastInsertId();
        } else {
            $gameStateId = $gameState['id'];
        }
        
        return [
            'success' => true,
            'game_state_id' => $gameStateId,
            'card_data' => json_decode($confirmedCard['card_data'], true),
            'selected_number' => $confirmedCard['selected_number'],
            'called_numbers' => $gameState ? json_decode($gameState['called_numbers'], true) : [],
            'marked_numbers' => $gameState ? json_decode($gameState['marked_numbers'], true) : [],
            'status' => $gameState ? $gameState['status'] : 'playing'
        ];
        
    } catch (Exception $e) {
        error_log("Initialize game state error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to initialize game state'
        ];
    }
}

/**
 * Call a random number (not including selected numbers)
 */
function callRandomNumber(int $gameId, array $calledNumbers, int $selectedNumber): int {
    $availableNumbers = [];
    
    // Generate available numbers (1-75) excluding selected number and already called
    for ($i = 1; $i <= 75; $i++) {
        if ($i !== $selectedNumber && !in_array($i, $calledNumbers)) {
            $availableNumbers[] = $i;
        }
    }
    
    if (empty($availableNumbers)) {
        return 0; // No more numbers to call
    }
    
    // Return random number from available
    return $availableNumbers[array_rand($availableNumbers)];
}

/**
 * Mark a number on the user's card
 */
function markNumber(int $gameId, int $userId, int $number): array {
    $pdo = getPDOConnection();
    
    try {
        // Get current game state
        $stateSql = "SELECT * FROM game_states WHERE game_id = ? AND user_id = ?";
        $stateStmt = $pdo->prepare($stateSql);
        $stateStmt->execute([$gameId, $userId]);
        $gameState = $stateStmt->fetch();
        
        if (!$gameState) {
            return [
                'success' => false,
                'message' => 'Game state not found'
            ];
        }
        
        $calledNumbers = json_decode($gameState['called_numbers'], true);
        $markedNumbers = json_decode($gameState['marked_numbers'], true);
        
        // Check if number is called and not already marked
        if (!in_array($number, $calledNumbers)) {
            return [
                'success' => false,
                'message' => 'Number has not been called yet'
            ];
        }
        
        if (in_array($number, $markedNumbers)) {
            return [
                'success' => false,
                'message' => 'Number already marked'
            ];
        }
        
        // Add number to marked numbers
        $markedNumbers[] = $number;
        
        // Update game state
        $updateSql = "UPDATE game_states SET marked_numbers = ?, updated_at = NOW() WHERE id = ?";
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([json_encode($markedNumbers), $gameState['id']]);
        
        // Check for win
        $cardData = json_decode($gameState['card_data'], true);
        $winResult = checkBingoWin($cardData, $markedNumbers);
        
        if ($winResult['has_win']) {
            // Update status to won
            $winSql = "UPDATE game_states SET status = 'won', won_at = NOW() WHERE id = ?";
            $winStmt = $pdo->prepare($winSql);
            $winStmt->execute([$gameState['id']]);
            
            // Get game details to find prize amount
            $gameSql = "SELECT * FROM games WHERE id = ?";
            $gameStmt = $pdo->prepare($gameSql);
            $gameStmt->execute([$gameId]);
            $game = $gameStmt->fetch();
            
            // Get confirmed card to find possible_win - use the possible_win directly from confirmed_cards
            $cardSql = "SELECT * FROM confirmed_cards WHERE game_id = ? AND user_id = ?";
            $cardStmt = $pdo->prepare($cardSql);
            $cardStmt->execute([$gameId, $userId]);
            $confirmedCard = $cardStmt->fetch();
            
            // Use possible_win directly from confirmed_cards (set from previous page)
            $prizeAmount = $confirmedCard['possible_win'] ?? 0;
            
            if ($prizeAmount <= 0) {
                error_log("Warning: possible_win is 0 or not set for game $gameId, user $userId");
            }

            // Stop the game - update game status to completed when someone wins
            $gameUpdateSql = "UPDATE games SET status = 'completed', winner_id = ?, completed_at = NOW() WHERE id = ?";
            $gameUpdateStmt = $pdo->prepare($gameUpdateSql);
            $gameUpdateStmt->execute([$userId, $gameId]);
            
            // Get the current round ID for fee tracking (if needed)
            $roundSql = "SELECT id FROM game_rounds WHERE game_id = ? ORDER BY created_at DESC LIMIT 1";
            $roundStmt = $pdo->prepare($roundSql);
            $roundStmt->execute([$gameId]);
            $roundData = $roundStmt->fetch();
            $roundId = $roundData ? $roundData['id'] : null;

            // Calculate fee amount (20% of total pot) for fee_ledger if needed
            if ($roundId) {
                $playerCountSql = "SELECT COUNT(*) as player_count FROM confirmed_cards WHERE game_id = ? AND status = 'confirmed'";
                $playerCountStmt = $pdo->prepare($playerCountSql);
                $playerCountStmt->execute([$gameId]);
                $playerData = $playerCountStmt->fetch();
                $playerCount = $playerData['player_count'];
                $totalPot = $confirmedCard['card_price'] * $playerCount;
                $feeAmount = $totalPot * 0.20; // 20% fee
                
                // Record the fee in fee_ledger
                $feeSql = "INSERT INTO fee_ledger (fee_id, round_id, amount, created_at)
                          SELECT id, ?, ?, NOW()
                          FROM fee_definitions
                          WHERE name = 'game_winnings_fee' AND scope = 'game' AND is_active = 1
                          LIMIT 1";
                $feeStmt = $pdo->prepare($feeSql);
                $feeStmt->execute([$roundId, $feeAmount]);
            }

            // Credit winner's wallet with prize amount
            if ($prizeAmount > 0) {
                require_once 'database_functions.php';
                $walletUpdate = updateWalletBalance($userId, $prizeAmount, 'add');

                if ($walletUpdate['success']) {
                    // Create winning transaction record
                    $transactionSql = "INSERT INTO transactions (user_id, game_id, amount, transaction_type, description, status, created_at)
                                      VALUES (?, ?, ?, 'prize', ?, 'completed', NOW())";
                    $transStmt = $pdo->prepare($transactionSql);
                    $transStmt->execute([
                        $userId,
                        $gameId,
                        $prizeAmount,
                        "Bingo win prize - {$winResult['pattern_count']} pattern(s) - Game ID: $gameId"
                    ]);
                }
            }
            
            // Update game history with win data
            $historyData = [
                'status' => 'won',
                'bingo_achieved' => 1,
                'prize_amount' => $prizeAmount,
                'winning_patterns' => json_encode($winResult['patterns'])
            ];
            updateGameHistory($gameId, $userId, $historyData);
            
            // Build win message
            $patternNames = array_map(function($p) { return $p['name']; }, $winResult['patterns']);
            $patternList = implode(', ', $patternNames);
            $message = $winResult['pattern_count'] === 1 
                ? "Congratulations! You won BINGO with {$patternList}! Prize: {$prizeAmount} Birr credited to your wallet!"
                : "Amazing! You won {$winResult['pattern_count']} patterns: {$patternList}! Prize: {$prizeAmount} Birr credited to your wallet!";
            
            return [
                'success' => true,
                'is_winner' => true,
                'marked_numbers' => $markedNumbers,
                'winning_patterns' => $winResult['patterns'],
                'pattern_count' => $winResult['pattern_count'],
                'prize_amount' => $prizeAmount,
                'message' => $message
            ];
        }
        
        return [
            'success' => true,
            'is_winner' => false,
            'marked_numbers' => $markedNumbers,
            'message' => 'Number marked successfully'
        ];
        
    } catch (Exception $e) {
        error_log("Mark number error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to mark number'
        ];
    }
}

/**
 * Check for bingo win patterns
 * 7 Winning Patterns:
 * 1. N Column (vertical middle)
 * 2. Diagonal (top-right to bottom-left)
 * 3. Middle Row (horizontal center)
 * 4. Four Corners
 * 5. X Pattern (both diagonals)
 * 6. Frame/Border Pattern
 * 7. Plus/Cross Pattern (middle row + middle column)
 * 
 * @return array ['has_win' => bool, 'patterns' => array, 'pattern_count' => int]
 */
function checkBingoWin(array $cardData, array $markedNumbers): array {
    $winningPatterns = [];
    
    // Pattern 1: N Column (Vertical Middle)
    $nColumn = [
        $cardData['N'][0],
        $cardData['N'][1],
        // FREE at [2]
        $cardData['N'][3],
        $cardData['N'][4]
    ];
    if (count(array_intersect($nColumn, $markedNumbers)) === count($nColumn)) {
        $winningPatterns[] = [
            'id' => 1,
            'name' => 'N Column',
            'description' => 'Vertical middle column'
        ];
    }
    
    // Pattern 2: Diagonal (Top-Right to Bottom-Left)
    $diagonal = [
        $cardData['O'][0],
        $cardData['G'][1],
        // FREE at center
        $cardData['I'][3],
        $cardData['B'][4]
    ];
    if (count(array_intersect($diagonal, $markedNumbers)) === count($diagonal)) {
        $winningPatterns[] = [
            'id' => 2,
            'name' => 'Diagonal',
            'description' => 'Top-right to bottom-left'
        ];
    }
    
    // Pattern 3: Middle Row (Horizontal Center - Row 2)
    $middleRow = [
        $cardData['B'][2],
        $cardData['I'][2],
        // FREE at center
        $cardData['G'][2],
        $cardData['O'][2]
    ];
    if (count(array_intersect($middleRow, $markedNumbers)) === count($middleRow)) {
        $winningPatterns[] = [
            'id' => 3,
            'name' => 'Middle Row',
            'description' => 'Horizontal center line'
        ];
    }
    
    // Pattern 4: Four Corners
    $fourCorners = [
        $cardData['B'][0],  // Top-left
        $cardData['O'][0],  // Top-right
        $cardData['B'][4],  // Bottom-left
        $cardData['O'][4]   // Bottom-right
    ];
    if (count(array_intersect($fourCorners, $markedNumbers)) === count($fourCorners)) {
        $winningPatterns[] = [
            'id' => 4,
            'name' => 'Four Corners',
            'description' => 'All four corner cells'
        ];
    }
    
    // Pattern 5: X Pattern (Both Diagonals)
    $xPattern = [
        // Diagonal 1 (top-left to bottom-right)
        $cardData['B'][0],
        $cardData['I'][1],
        // FREE at center
        $cardData['G'][3],
        $cardData['O'][4],
        // Diagonal 2 (top-right to bottom-left)
        $cardData['O'][0],
        $cardData['G'][1],
        $cardData['I'][3],
        $cardData['B'][4]
    ];
    if (count(array_intersect($xPattern, $markedNumbers)) === count($xPattern)) {
        $winningPatterns[] = [
            'id' => 5,
            'name' => 'X Pattern',
            'description' => 'Both diagonal lines'
        ];
    }
    
    // Pattern 6: Frame/Border Pattern (All outer edges)
    $framePattern = [
        // Top row
        $cardData['B'][0], $cardData['I'][0], $cardData['N'][0], $cardData['G'][0], $cardData['O'][0],
        // Bottom row
        $cardData['B'][4], $cardData['I'][4], $cardData['N'][4], $cardData['G'][4], $cardData['O'][4],
        // Left column (excluding corners already counted)
        $cardData['B'][1], $cardData['B'][2], $cardData['B'][3],
        // Right column (excluding corners already counted)
        $cardData['O'][1], $cardData['O'][2], $cardData['O'][3]
    ];
    if (count(array_intersect($framePattern, $markedNumbers)) === count($framePattern)) {
        $winningPatterns[] = [
            'id' => 6,
            'name' => 'Frame/Border',
            'description' => 'All outer edge cells'
        ];
    }
    
    // Pattern 7: Plus/Cross Pattern (Middle row + Middle column)
    $plusPattern = [
        // Middle row (horizontal)
        $cardData['B'][2],
        $cardData['I'][2],
        // FREE at center
        $cardData['G'][2],
        $cardData['O'][2],
        // Middle column (vertical)
        $cardData['N'][0],
        $cardData['N'][1],
        $cardData['N'][3],
        $cardData['N'][4]
    ];
    if (count(array_intersect($plusPattern, $markedNumbers)) === count($plusPattern)) {
        $winningPatterns[] = [
            'id' => 7,
            'name' => 'Plus/Cross',
            'description' => 'Middle row + middle column'
        ];
    }
    
    return [
        'has_win' => count($winningPatterns) > 0,
        'patterns' => $winningPatterns,
        'pattern_count' => count($winningPatterns)
    ];
}

/**
 * Legacy function for backward compatibility
 * Returns true if any pattern wins
 */
function checkBingoWinLegacy(array $cardData, array $markedNumbers): bool {
    $result = checkBingoWin($cardData, $markedNumbers);
    return $result['has_win'];
}

/**
 * Get game state for display
 */
function getGameState(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM game_states WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $gameState = $stmt->fetch();
        
        if (!$gameState) {
            return [
                'success' => false,
                'message' => 'Game state not found'
            ];
        }
        
        return [
            'success' => true,
            'called_numbers' => json_decode($gameState['called_numbers'], true),
            'marked_numbers' => json_decode($gameState['marked_numbers'], true),
            'status' => $gameState['status'],
            'won_at' => $gameState['won_at']
        ];
        
    } catch (Exception $e) {
        error_log("Get game state error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to get game state'
        ];
    }
}

?>
