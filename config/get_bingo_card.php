<?php
// Get bingo card data for history modal
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'database.php';
require_once 'game_functions.php';
require_once 'confirm_card_functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

try {
    // Get POST data
    $gameId = isset($_POST['game_id']) ? (int)$_POST['game_id'] : 0;
    $cardNumber = isset($_POST['card_number']) ? (int)$_POST['card_number'] : null;
    
    if ($gameId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
        exit;
    }
    
    $currentUser = getCurrentUser();
    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Unable to get user data']);
        exit;
    }
    
    $pdo = getPDOConnection();
    
    // Get game info from history
    $gameSql = "SELECT gh.*, gh.game_status, gh.numbers_called 
                FROM game_history gh 
                WHERE gh.game_id = ? AND gh.user_id = ?";
    $gameStmt = $pdo->prepare($gameSql);
    $gameStmt->execute([$gameId, $currentUser['id']]);
    $gameInfo = $gameStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$gameInfo) {
        echo json_encode(['success' => false, 'message' => 'Game not found']);
        exit;
    }
    
    // Try to get confirmed card data first
    $cardData = null;
    
    // Check confirmed_cards table
    $confirmedSql = "SELECT card_data FROM confirmed_cards 
                     WHERE game_id = ? AND user_id = ? 
                     ORDER BY confirmed_at DESC LIMIT 1";
    $confirmedStmt = $pdo->prepare($confirmedSql);
    $confirmedStmt->execute([$gameId, $currentUser['id']]);
    $confirmedCard = $confirmedStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($confirmedCard && $confirmedCard['card_data']) {
        $cardData = json_decode($confirmedCard['card_data'], true);
    } else {
        // Check select_cards table
        $selectSql = "SELECT selected_number FROM select_cards 
                      WHERE game_id = ? AND user_id = ? 
                      ORDER BY selection_time DESC LIMIT 1";
        $selectStmt = $pdo->prepare($selectSql);
        $selectStmt->execute([$gameId, $currentUser['id']]);
        $selectCard = $selectStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($selectCard && $selectCard['selected_number']) {
            // Generate card data for the selected number
            $cardData = generateProperBingoCard($selectCard['selected_number']);
        }
    }
    
    // If still no card data, try to get from user_cards table
    if (!$cardData) {
        $userCardSql = "SELECT grid_json FROM user_cards 
                        WHERE game_id = ? AND user_id = ? 
                        ORDER BY created_at DESC LIMIT 1";
        $userCardStmt = $pdo->prepare($userCardSql);
        $userCardStmt->execute([$gameId, $currentUser['id']]);
        $userCard = $userCardStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userCard && $userCard['grid_json']) {
            $cardData = json_decode($userCard['grid_json'], true);
        }
    }
    
    // If still no card data, generate a sample card
    if (!$cardData) {
        $cardData = generateProperBingoCard($cardNumber ?: 1);
    }
    
    // Process called numbers
    $calledNumbers = [];
    if (!empty($gameInfo['numbers_called'])) {
        $calledNumbers = json_decode($gameInfo['numbers_called'], true) ?: [];
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'cardData' => $cardData,
        'calledNumbers' => $calledNumbers,
        'gameInfo' => [
            'game_id' => $gameInfo['game_id'],
            'card_number' => $gameInfo['card_number'],
            'date_played' => $gameInfo['started_at'] ?: $gameInfo['created_at'],
            'game_status' => $gameInfo['game_status'],
            'is_winner' => ($gameInfo['game_status'] === 'won') ? 1 : 0,
            'stake_amount' => $gameInfo['stake_amount'],
            'prize_amount' => $gameInfo['prize_amount']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Get bingo card error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
