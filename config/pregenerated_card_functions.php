<?php
/**
 * Pre-Generated Card Functions
 * Functions to retrieve and manage pre-generated bingo cards
 */

require_once 'database.php';

/**
 * Get a pre-generated card by card number
 * @param int $cardNumber Card number (1-150)
 * @return array|null Card data or null if not found
 */
function getPregeneratedCard($cardNumber) {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM pregenerated_cards WHERE card_number = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cardNumber]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($card) {
            // Decode the JSON card data
            $card['card_data'] = json_decode($card['card_data'], true);
            return $card;
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Error fetching pre-generated card #$cardNumber: " . $e->getMessage());
        return null;
    }
}

/**
 * Get card data only (without metadata)
 * @param int $cardNumber Card number (1-150)
 * @return array|null Card data array with B-I-N-G-O columns or null
 */
function getPregeneratedCardData($cardNumber) {
    $card = getPregeneratedCard($cardNumber);
    return $card ? $card['card_data'] : null;
}

/**
 * Check if a card number exists
 * @param int $cardNumber Card number (1-150)
 * @return bool True if card exists
 */
function pregeneratedCardExists($cardNumber) {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM pregenerated_cards WHERE card_number = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cardNumber]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
        
    } catch (Exception $e) {
        error_log("Error checking pre-generated card existence: " . $e->getMessage());
        return false;
    }
}

/**
 * Get total count of pre-generated cards
 * @return int Total number of cards
 */
function getPregeneratedCardCount() {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM pregenerated_cards";
        $stmt = $pdo->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['count'];
        
    } catch (Exception $e) {
        error_log("Error getting pre-generated card count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get multiple pre-generated cards
 * @param array $cardNumbers Array of card numbers
 * @return array Array of card data indexed by card number
 */
function getMultiplePregeneratedCards($cardNumbers) {
    $pdo = getPDOConnection();
    
    try {
        if (empty($cardNumbers)) {
            return [];
        }
        
        // Create placeholders for IN clause
        $placeholders = str_repeat('?,', count($cardNumbers) - 1) . '?';
        $sql = "SELECT * FROM pregenerated_cards WHERE card_number IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($cardNumbers);
        $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode card data and index by card number
        $result = [];
        foreach ($cards as $card) {
            $cardNumber = $card['card_number'];
            $card['card_data'] = json_decode($card['card_data'], true);
            $result[$cardNumber] = $card;
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Error fetching multiple pre-generated cards: " . $e->getMessage());
        return [];
    }
}

/**
 * Validate card number range
 * @param int $cardNumber Card number to validate
 * @return bool True if valid (1-150)
 */
function isValidCardNumber($cardNumber) {
    return is_numeric($cardNumber) && $cardNumber >= 1 && $cardNumber <= 150;
}

/**
 * Get random available card numbers
 * @param int $count Number of random cards to get
 * @return array Array of random card numbers
 */
function getRandomCardNumbers($count = 1) {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT card_number FROM pregenerated_cards ORDER BY RAND() LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$count]);
        $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return $results;
        
    } catch (Exception $e) {
        error_log("Error getting random card numbers: " . $e->getMessage());
        return [];
    }
}

/**
 * Display card in text format (for debugging)
 * @param array $cardData Card data with B-I-N-G-O columns
 * @return string Formatted card display
 */
function displayCardText($cardData) {
    if (!$cardData) {
        return "No card data available";
    }
    
    $output = "\n";
    $output .= "  B    I    N    G    O  \n";
    $output .= str_repeat("-", 30) . "\n";
    
    for ($row = 0; $row < 5; $row++) {
        $output .= sprintf(
            "%3s  %3s  %4s  %3s  %3s\n",
            str_pad($cardData['B'][$row], 2, ' ', STR_PAD_LEFT),
            str_pad($cardData['I'][$row], 2, ' ', STR_PAD_LEFT),
            str_pad($cardData['N'][$row], 4, ' ', STR_PAD_BOTH),
            str_pad($cardData['G'][$row], 2, ' ', STR_PAD_LEFT),
            str_pad($cardData['O'][$row], 2, ' ', STR_PAD_LEFT)
        );
    }
    
    return $output;
}

/**
 * Check if pre-generated cards system is initialized
 * @return array Status information
 */
function checkPregeneratedCardsStatus() {
    $pdo = getPDOConnection();
    
    try {
        // Check if table exists
        $checkTable = $pdo->query("SHOW TABLES LIKE 'pregenerated_cards'");
        $tableExists = $checkTable->rowCount() > 0;
        
        if (!$tableExists) {
            return [
                'initialized' => false,
                'table_exists' => false,
                'card_count' => 0,
                'message' => 'Table does not exist. Please run create_pregenerated_cards_table.sql'
            ];
        }
        
        // Get card count
        $cardCount = getPregeneratedCardCount();
        
        return [
            'initialized' => $cardCount >= 150,
            'table_exists' => true,
            'card_count' => $cardCount,
            'message' => $cardCount >= 150 
                ? 'System initialized with ' . $cardCount . ' cards' 
                : 'Only ' . $cardCount . ' cards found. Please run generate_pregenerated_cards.php'
        ];
        
    } catch (Exception $e) {
        return [
            'initialized' => false,
            'table_exists' => false,
            'card_count' => 0,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}
?>
