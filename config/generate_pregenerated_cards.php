<?php
/**
 * Generate 150 unique pre-generated bingo cards
 * Each card number (1-150) will have a unique, fixed bingo card layout
 * Run this script once to populate the database
 */

require_once 'database.php';

/**
 * Generate a unique bingo card
 * @param int $cardNumber Card number (1-150)
 * @return array Bingo card data with B-I-N-G-O columns
 */
function generateUniqueBingoCard($cardNumber) {
    // Use card number as seed for consistent generation
    mt_srand($cardNumber * 12345);
    
    // B column: 5 random numbers from 1-15
    $bNumbers = range(1, 15);
    shuffle($bNumbers);
    $bColumn = array_slice($bNumbers, 0, 5);
    
    // I column: 5 random numbers from 16-30
    $iNumbers = range(16, 30);
    shuffle($iNumbers);
    $iColumn = array_slice($iNumbers, 0, 5);
    
    // N column: 4 random numbers from 31-45 + FREE in center
    $nNumbers = range(31, 45);
    shuffle($nNumbers);
    $nColumn = [
        $nNumbers[0],
        $nNumbers[1],
        'FREE',
        $nNumbers[2],
        $nNumbers[3]
    ];
    
    // G column: 5 random numbers from 46-60
    $gNumbers = range(46, 60);
    shuffle($gNumbers);
    $gColumn = array_slice($gNumbers, 0, 5);
    
    // O column: 5 random numbers from 61-75
    $oNumbers = range(61, 75);
    shuffle($oNumbers);
    $oColumn = array_slice($oNumbers, 0, 5);
    
    // Reset random seed
    mt_srand();
    
    return [
        'B' => $bColumn,
        'I' => $iColumn,
        'N' => $nColumn,
        'G' => $gColumn,
        'O' => $oColumn
    ];
}

/**
 * Save pre-generated cards to database
 */
function generateAndSaveCards() {
    $pdo = getPDOConnection();
    
    try {
        echo "Starting generation of 150 unique bingo cards...\n";
        echo str_repeat("=", 60) . "\n";
        
        // Check if table exists
        $checkTable = $pdo->query("SHOW TABLES LIKE 'pregenerated_cards'");
        if ($checkTable->rowCount() == 0) {
            echo "ERROR: Table 'pregenerated_cards' does not exist!\n";
            echo "Please run the SQL file first: create_pregenerated_cards_table.sql\n";
            return false;
        }
        
        // Clear existing cards (optional - comment out if you want to keep existing)
        $pdo->exec("TRUNCATE TABLE pregenerated_cards");
        echo "Cleared existing cards from database.\n\n";
        
        // Prepare insert statement
        $sql = "INSERT INTO pregenerated_cards (card_number, card_data) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        
        $successCount = 0;
        $errorCount = 0;
        
        // Generate and save 150 cards
        for ($i = 1; $i <= 150; $i++) {
            $cardData = generateUniqueBingoCard($i);
            $cardJson = json_encode($cardData);
            
            try {
                $stmt->execute([$i, $cardJson]);
                $successCount++;
                
                // Show progress every 10 cards
                if ($i % 10 == 0) {
                    echo "Generated cards 1-$i... ✓\n";
                }
                
                // Show sample card data for first card
                if ($i == 1) {
                    echo "\nSample Card #1:\n";
                    echo "B: " . implode(", ", $cardData['B']) . "\n";
                    echo "I: " . implode(", ", $cardData['I']) . "\n";
                    echo "N: " . implode(", ", $cardData['N']) . "\n";
                    echo "G: " . implode(", ", $cardData['G']) . "\n";
                    echo "O: " . implode(", ", $cardData['O']) . "\n\n";
                }
                
            } catch (Exception $e) {
                $errorCount++;
                echo "Error generating card #$i: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "Generation complete!\n";
        echo "Successfully generated: $successCount cards\n";
        echo "Errors: $errorCount\n";
        echo str_repeat("=", 60) . "\n";
        
        // Verify the data
        $countStmt = $pdo->query("SELECT COUNT(*) as total FROM pregenerated_cards");
        $count = $countStmt->fetch(PDO::FETCH_ASSOC);
        echo "\nVerification: {$count['total']} cards in database\n";
        
        return true;
        
    } catch (Exception $e) {
        echo "Fatal error: " . $e->getMessage() . "\n";
        return false;
    }
}

/**
 * Test function to retrieve a card
 */
function testRetrieveCard($cardNumber) {
    $pdo = getPDOConnection();
    
    try {
        $sql = "SELECT * FROM pregenerated_cards WHERE card_number = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cardNumber]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($card) {
            echo "\n" . str_repeat("=", 60) . "\n";
            echo "Test: Retrieved Card #$cardNumber\n";
            echo str_repeat("=", 60) . "\n";
            $cardData = json_decode($card['card_data'], true);
            echo "B: " . implode(", ", $cardData['B']) . "\n";
            echo "I: " . implode(", ", $cardData['I']) . "\n";
            echo "N: " . implode(", ", $cardData['N']) . "\n";
            echo "G: " . implode(", ", $cardData['G']) . "\n";
            echo "O: " . implode(", ", $cardData['O']) . "\n";
            echo str_repeat("=", 60) . "\n";
            return true;
        } else {
            echo "Card #$cardNumber not found!\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "Error retrieving card: " . $e->getMessage() . "\n";
        return false;
    }
}

// Run the generation
if (php_sapi_name() === 'cli') {
    // Running from command line
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║   Pre-Generated Bingo Cards Generator (1-150)             ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    
    $success = generateAndSaveCards();
    
    if ($success) {
        // Test a few random cards
        echo "\nTesting random card retrieval...\n";
        testRetrieveCard(7);
        testRetrieveCard(42);
        testRetrieveCard(150);
    }
    
} else {
    // Running from web browser
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><title>Generate Cards</title>";
    echo "<style>body{font-family:monospace;background:#0a192f;color:#fff;padding:20px;}pre{background:#172a45;padding:20px;border-radius:8px;}</style>";
    echo "</head><body><pre>";
    
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║   Pre-Generated Bingo Cards Generator (1-150)             ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    
    $success = generateAndSaveCards();
    
    if ($success) {
        // Test a few random cards
        echo "\nTesting random card retrieval...\n";
        testRetrieveCard(7);
        testRetrieveCard(42);
        testRetrieveCard(150);
    }
    
    echo "</pre></body></html>";
}
?>
