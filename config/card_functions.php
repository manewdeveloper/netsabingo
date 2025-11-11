<?php
require_once 'database.php';

/**
 * Get card by ID from cards table
 */
function getCardById(int $cardId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT c.*, u.username as creator_name 
            FROM cards c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE c.id = ?
        ");
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get card by ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get card by selected number from cards table
 */
function getCardBySelectedNumber(int $gameId, int $selectedNumber): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT c.*, u.username as creator_name 
            FROM cards c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE c.game_id = ? AND c.selected_number = ?
            ORDER BY c.created_at DESC
            LIMIT 1
        ");
        $stmt->bind_param("ii", $gameId, $selectedNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get card by selected number error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get all cards for a game by selected number
 */
function getAllCardsBySelectedNumber(int $gameId, int $selectedNumber): array {
    $conn = getConnection();
    $cards = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT c.*, u.username as creator_name 
            FROM cards c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE c.game_id = ? AND c.selected_number = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("ii", $gameId, $selectedNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all cards by selected number error: " . $e->getMessage());
    }
    
    return $cards;
}

/**
 * Check if a card exists for the selected number
 */
function cardExistsForSelectedNumber(int $gameId, int $selectedNumber): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cards WHERE game_id = ? AND selected_number = ?");
        $stmt->bind_param("ii", $gameId, $selectedNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        return $count > 0;
        
    } catch (Exception $e) {
        error_log("Check card exists error: " . $e->getMessage());
        return false;
    }
}

/**
 * Save card to cards table
 */
function saveCardToDatabase(int $gameId, int $userId, int $selectedNumber, string $gridJson, string $serial = null): int {
    $conn = getConnection();
    
    try {
        // Generate serial if not provided
        if (!$serial) {
            $serial = 'CARD-' . uniqid() . '-' . time();
        }
        
        // Generate card hash
        $cardHash = hash('sha256', $gameId . $userId . $selectedNumber . $gridJson . time());
        
        // Get current round ID (you may need to adjust this based on your game rounds logic)
        $roundId = getCurrentRoundId($gameId);
        
        $stmt = $conn->prepare("
            INSERT INTO cards (game_id, round_id, user_id, selected_number, serial, card_hash, grid_json) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiissss", $gameId, $roundId, $userId, $selectedNumber, $serial, $cardHash, $gridJson);
        $stmt->execute();
        
        return $stmt->insert_id;
        
    } catch (Exception $e) {
        error_log("Save card error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get current round ID for a game
 */
function getCurrentRoundId(int $gameId): int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT id FROM game_rounds WHERE game_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        $round = $result->fetch_assoc();
        
        return $round ? $round['id'] : 1; // Default to round 1 if no rounds exist
        
    } catch (Exception $e) {
        error_log("Get current round ID error: " . $e->getMessage());
        return 1;
    }
}
?>
