<?php
// Confirm Card System Functions
// Integrates with existing game system to store and manage confirmed cards

require_once 'database.php';
require_once 'game_functions.php';

/**
 * Generate proper bingo card data with B column 1-15 randomly
 * @param int $selectedNumber Selected number (for consistency)
 * @return array Bingo card data
 */
function generateProperBingoCard($selectedNumber) {
    // B column: 5 random numbers from 1-15 (exclude selected number if in this range)
    $bNumbers = range(1, 15);
    if ($selectedNumber >= 1 && $selectedNumber <= 15) {
        $bNumbers = array_diff($bNumbers, [$selectedNumber]);
        $bNumbers = array_values($bNumbers); // Re-index array
    }
    shuffle($bNumbers);
    $bColumn = array_slice($bNumbers, 0, 5);
    
    // I column: 5 random numbers from 16-30 (exclude selected number if in this range)
    $iNumbers = range(16, 30);
    if ($selectedNumber >= 16 && $selectedNumber <= 30) {
        $iNumbers = array_diff($iNumbers, [$selectedNumber]);
        $iNumbers = array_values($iNumbers); // Re-index array
    }
    shuffle($iNumbers);
    $iColumn = array_slice($iNumbers, 0, 5);
    
    // N column: 4 random numbers from 31-45 + FREE (exclude selected number if in this range)
    $nNumbers = range(31, 45);
    if ($selectedNumber >= 31 && $selectedNumber <= 45) {
        $nNumbers = array_diff($nNumbers, [$selectedNumber]);
        $nNumbers = array_values($nNumbers); // Re-index array
    }
    shuffle($nNumbers);
    $nColumn = array_slice($nNumbers, 0, 2); // 2 numbers before FREE
    $nColumn[] = 'FREE';
    $nColumn = array_merge($nColumn, array_slice($nNumbers, 2, 2)); // 2 numbers after FREE
    
    // G column: 5 random numbers from 46-60 (exclude selected number if in this range)
    $gNumbers = range(46, 60);
    if ($selectedNumber >= 46 && $selectedNumber <= 60) {
        $gNumbers = array_diff($gNumbers, [$selectedNumber]);
        $gNumbers = array_values($gNumbers); // Re-index array
    }
    shuffle($gNumbers);
    $gColumn = array_slice($gNumbers, 0, 5);
    
    // O column: 5 random numbers from 61-75 (exclude selected number if in this range)
    $oNumbers = range(61, 75);
    if ($selectedNumber >= 61 && $selectedNumber <= 75) {
        $oNumbers = array_diff($oNumbers, [$selectedNumber]);
        $oNumbers = array_values($oNumbers); // Re-index array
    }
    shuffle($oNumbers);
    $oColumn = array_slice($oNumbers, 0, 5);
    
    return [
        'B' => $bColumn,
        'I' => $iColumn,
        'N' => $nColumn,
        'G' => $gColumn,
        'O' => $oColumn
    ];
}

/**
 * Confirm a card for a user in a game
 * @param int $gameId Game ID
 * @param int $userId User ID
 * @param int $selectedNumber Selected number
 * @param array $cardData Generated card data
 * @param float $cardPrice Card price/stake
 * @param float $possibleWin Possible winning amount
 * @return array Result with success status and data
 */
function confirmUserCard(int $gameId, int $userId, int $selectedNumber, array $cardData, float $cardPrice = 80.00, float $possibleWin = 88.00): array {
    $pdo = getPDOConnection();
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Check if user already has a confirmed card for this game
        $checkSql = "SELECT id, status, selected_number FROM confirmed_cards WHERE game_id = ? AND user_id = ?";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([$gameId, $userId]);
        $existingCard = $checkStmt->fetch();
        
        if ($existingCard) {
            // Update existing card
            $updateSql = "UPDATE confirmed_cards SET 
                selected_number = ?, 
                card_data = ?, 
                grid_json = ?, 
                card_price = ?, 
                possible_win = ?, 
                status = 'confirmed', 
                confirmed_at = NOW(), 
                updated_at = NOW()
                WHERE id = ?";
            
            $updateStmt = $pdo->prepare($updateSql);
            $result = $updateStmt->execute([
                $selectedNumber,
                json_encode($cardData),
                json_encode($cardData),
                $cardPrice,
                $possibleWin,
                $existingCard['id']
            ]);
            
            $confirmedCardId = $existingCard['id'];
            
        } else {
            // Insert new confirmed card
            $insertSql = "INSERT INTO confirmed_cards (
                game_id, user_id, selected_number, card_data, grid_json,
                card_price, possible_win, status, confirmed_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', NOW())";
            
            $insertStmt = $pdo->prepare($insertSql);
            $result = $insertStmt->execute([
                $gameId,
                $userId,
                $selectedNumber,
                json_encode($cardData),
                json_encode($cardData),
                $cardPrice,
                $possibleWin
            ]);
            
            $confirmedCardId = $pdo->lastInsertId();
        }
        
        if (!$result) {
            throw new Exception("Failed to save confirmed card");
        }
        
        // Update the main cards table to reference this confirmed card
        $updateCardsSql = "UPDATE cards SET confirmed_card_id = ? WHERE game_id = ? AND user_id = ?";
        $updateCardsStmt = $pdo->prepare($updateCardsSql);
        $updateCardsStmt->execute([$confirmedCardId, $gameId, $userId]);
        
        // Update select_cards table to mark as confirmed
        $updateSelectSql = "UPDATE select_cards SET is_confirmed = 1, confirmed_at = NOW() 
                           WHERE game_id = ? AND user_id = ? AND selected_number = ?";
        $updateSelectStmt = $pdo->prepare($updateSelectSql);
        $updateSelectStmt->execute([$gameId, $userId, $selectedNumber]);
        
        // Commit transaction
        $pdo->commit();
        
        return [
            'success' => true,
            'confirmed_card_id' => $confirmedCardId,
            'message' => 'Card confirmed successfully',
            'card_data' => $cardData,
            'selected_number' => $selectedNumber
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Confirm card error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to confirm card: ' . $e->getMessage()
        ];
    }
}

/**
 * Get confirmed card for a user in a game
 * @param int $gameId Game ID
 * @param int $userId User ID
 * @return array|null Confirmed card data or null
 */
function getConfirmedCard(int $gameId, int $userId): ?array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM confirmed_cards WHERE game_id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($card) {
            $card['card_data'] = json_decode($card['card_data'], true);
        }
        
        return $card ?: null;
        
    } catch (Exception $e) {
        error_log("Get confirmed card error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get all confirmed cards for a game
 * @param int $gameId Game ID
 * @return array List of confirmed cards
 */
function getConfirmedCardsForGame(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT cc.*, u.username, u.email 
                FROM confirmed_cards cc 
                LEFT JOIN users u ON cc.user_id = u.id 
                WHERE cc.game_id = ? 
                ORDER BY cc.confirmed_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode card data for each card
        foreach ($cards as &$card) {
            $card['card_data'] = json_decode($card['card_data'], true);
        }
        
        return $cards;
        
    } catch (Exception $e) {
        error_log("Get confirmed cards for game error: " . $e->getMessage());
        return [];
    }
}

/**
 * Update confirmed card status
 * @param int $confirmedCardId Confirmed card ID
 * @param string $status New status
 * @return bool Success status
 */
function updateConfirmedCardStatus(int $confirmedCardId, string $status): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "UPDATE confirmed_cards SET status = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$status, $confirmedCardId]);
        
    } catch (Exception $e) {
        error_log("Update confirmed card status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Cancel a confirmed card
 * @param int $gameId Game ID
 * @param int $userId User ID
 * @return array Result with success status
 */
function cancelConfirmedCard(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        // Get the confirmed card
        $card = getConfirmedCard($gameId, $userId);
        if (!$card) {
            return [
                'success' => false,
                'message' => 'No confirmed card found'
            ];
        }
        
        // Update status to cancelled
        $updateSql = "UPDATE confirmed_cards SET status = 'cancelled', updated_at = NOW() 
                     WHERE game_id = ? AND user_id = ?";
        $updateStmt = $pdo->prepare($updateSql);
        $result = $updateStmt->execute([$gameId, $userId]);
        
        if ($result) {
            // Update select_cards table
            $updateSelectSql = "UPDATE select_cards SET is_confirmed = 0, confirmed_at = NULL 
                               WHERE game_id = ? AND user_id = ?";
            $updateSelectStmt = $pdo->prepare($updateSelectSql);
            $updateSelectStmt->execute([$gameId, $userId]);
            
            return [
                'success' => true,
                'message' => 'Card cancelled successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to cancel card'
        ];
        
    } catch (Exception $e) {
        error_log("Cancel confirmed card error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to cancel card: ' . $e->getMessage()
        ];
    }
}

/**
 * Get confirmed card statistics for a game
 * @param int $gameId Game ID
 * @return array Statistics
 */
function getConfirmedCardStats(int $gameId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT 
                    COUNT(*) as total_confirmed,
                    SUM(card_price) as total_stakes,
                    SUM(possible_win) as total_potential_wins,
                    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_count,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count
                FROM confirmed_cards 
                WHERE game_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get confirmed card stats error: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if user has confirmed card for game
 * @param int $gameId Game ID
 * @param int $userId User ID
 * @return bool True if has confirmed card
 */
function hasUserConfirmedCard(int $gameId, int $userId): bool {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM confirmed_cards WHERE game_id = ? AND user_id = ? AND status IN ('confirmed', 'active')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
        
    } catch (Exception $e) {
        error_log("Check user confirmed card error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user's confirmed card history
 * @param int $userId User ID
 * @param int $limit Limit results
 * @param int $offset Offset for pagination
 * @return array List of confirmed cards
 */
function getUserConfirmedCardHistory(int $userId, int $limit = 50, int $offset = 0): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT cc.*, g.name as game_name, g.status as game_status
                FROM confirmed_cards cc 
                LEFT JOIN games g ON cc.game_id = g.id 
                WHERE cc.user_id = ? 
                ORDER BY cc.confirmed_at DESC 
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId, $limit, $offset]);
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode card data for each card
        foreach ($cards as &$card) {
            $card['card_data'] = json_decode($card['card_data'], true);
        }
        
        return $cards;
        
    } catch (Exception $e) {
        error_log("Get user confirmed card history error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all confirmed cards for a user in a specific game
 * @param int $gameId Game ID
 * @param int $userId User ID
 * @return array List of confirmed cards
 */
function getUserConfirmedCardsForGame(int $gameId, int $userId): array {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM confirmed_cards 
                WHERE game_id = ? AND user_id = ? AND status IN ('confirmed', 'active')
                ORDER BY confirmed_at ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$gameId, $userId]);
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode card data for each card
        foreach ($cards as &$card) {
            $card['card_data'] = json_decode($card['card_data'], true);
        }
        
        return $cards;
        
    } catch (Exception $e) {
        error_log("Get user confirmed cards for game error: " . $e->getMessage());
        return [];
    }
}
?>
