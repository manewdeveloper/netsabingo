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
        $isWinner = checkBingoWin($cardData, $markedNumbers);
        
        if ($isWinner) {
            // Update status to won
            $winSql = "UPDATE game_states SET status = 'won', won_at = NOW() WHERE id = ?";
            $winStmt = $pdo->prepare($winSql);
            $winStmt->execute([$gameState['id']]);
            
            // Update game history
            updateGameHistory($gameId, $userId, 'won');
            
            return [
                'success' => true,
                'is_winner' => true,
                'marked_numbers' => $markedNumbers,
                'message' => 'Congratulations! You won BINGO!'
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
 */
function checkBingoWin(array $cardData, array $markedNumbers): bool {
    // Flatten card data for easier checking
    $flatCard = [];
    foreach ($cardData as $column => $numbers) {
        foreach ($numbers as $index => $number) {
            if ($number !== 'FREE') {
                $flatCard[] = $number;
            }
        }
    }
    
    // Check horizontal lines (5 rows)
    for ($row = 0; $row < 5; $row++) {
        $rowNumbers = [];
        foreach (['B', 'I', 'N', 'G', 'O'] as $col => $letter) {
            if ($letter === 'N' && $row === 2) {
                continue; // Skip FREE space
            }
            $rowNumbers[] = $cardData[$letter][$row];
        }
        
        if (count(array_intersect($rowNumbers, $markedNumbers)) === count($rowNumbers)) {
            return true;
        }
    }
    
    // Check vertical lines (5 columns)
    foreach (['B', 'I', 'N', 'G', 'O'] as $letter) {
        $colNumbers = [];
        for ($row = 0; $row < 5; $row++) {
            if ($letter === 'N' && $row === 2) {
                continue; // Skip FREE space
            }
            $colNumbers[] = $cardData[$letter][$row];
        }
        
        if (count(array_intersect($colNumbers, $markedNumbers)) === count($colNumbers)) {
            return true;
        }
    }
    
    // Check diagonal lines (2 diagonals)
    // Diagonal 1: Top-left to bottom-right
    $diag1Numbers = [
        $cardData['B'][0],
        $cardData['I'][1],
        $cardData['G'][3],
        $cardData['O'][4]
    ];
    
    if (count(array_intersect($diag1Numbers, $markedNumbers)) === count($diag1Numbers)) {
        return true;
    }
    
    // Diagonal 2: Top-right to bottom-left
    $diag2Numbers = [
        $cardData['O'][0],
        $cardData['G'][1],
        $cardData['I'][3],
        $cardData['B'][4]
    ];
    
    if (count(array_intersect($diag2Numbers, $markedNumbers)) === count($diag2Numbers)) {
        return true;
    }
    
    return false;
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
