<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'view_card':
            $cardId = intval($_GET['id'] ?? 0);
            if ($cardId > 0) {
                // Include the view card page
                include __DIR__ . '/view_card.php';
                exit;
            }
            break;
            
        case 'get_card_details':
            $cardId = intval($_GET['id'] ?? 0);
            if ($cardId > 0) {
                $card = getCardByIdAdmin($cardId);
                if ($card) {
                    echo json_encode(['success' => true, 'card' => $card]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                }
                exit;
            }
            break;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clean any output buffers
    if (ob_get_level()) {
        ob_clean();
    }
    
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_card':
                    // Get valid default IDs from database
                    $conn = getConnection();
                    
                    // Get first valid round ID (automatically find existing)
                    $result = $conn->query("SELECT id FROM game_rounds ORDER BY id LIMIT 1");
                    if ($result && $result->num_rows > 0) {
                        $validRound = $result->fetch_assoc();
                        $defaultRoundId = $validRound['id'];
                    } else {
                        // No rounds exist, create one automatically
                        $createRound = $conn->prepare("INSERT INTO game_rounds (game_id, round_number, status, created_at) VALUES (1, 1, 'scheduled', NOW())");
                        if ($createRound->execute()) {
                            $defaultRoundId = $conn->insert_id;
                        } else {
                            $response = ['success' => false, 'message' => 'No valid rounds found and failed to create one'];
                            echo json_encode($response);
                            exit;
                        }
                    }
                    
                    // Get first valid user ID
                    $result = $conn->query("SELECT id FROM users ORDER BY id LIMIT 1");
                    if ($result && $result->num_rows > 0) {
                        $validUser = $result->fetch_assoc();
                        $defaultUserId = $validUser['id'];
                    } else {
                        $response = ['success' => false, 'message' => 'No valid users found in database'];
                        echo json_encode($response);
                        exit;
                    }
                    
                    // Get first valid game ID
                    $result = $conn->query("SELECT id FROM games ORDER BY id LIMIT 1");
                    if ($result && $result->num_rows > 0) {
                        $validGame = $result->fetch_assoc();
                        $defaultGameId = $validGame['id'];
                    } else {
                        // No games exist, create one automatically
                        $createGame = $conn->prepare("INSERT INTO games (name, status, created_at) VALUES ('Default Bingo Game', 'active', NOW())");
                        if ($createGame->execute()) {
                            $defaultGameId = $conn->insert_id;
                        } else {
                            $response = ['success' => false, 'message' => 'No valid games found and failed to create one'];
                            echo json_encode($response);
                            exit;
                        }
                    }
                    
                    // Use provided IDs or fall back to valid defaults
                    $gameId = intval($_POST['game_id'] ?? $defaultGameId);
                    $roundId = intval($_POST['round_id'] ?? $defaultRoundId);
                    $userId = intval($_POST['user_id'] ?? $defaultUserId);
                    
                    // Validate that the IDs exist, if not use defaults
                    $checkRound = $conn->prepare("SELECT id FROM game_rounds WHERE id = ?");
                    $checkRound->bind_param("i", $roundId);
                    $checkRound->execute();
                    if ($checkRound->get_result()->num_rows === 0) {
                        $roundId = $defaultRoundId; // Use valid default
                    }
                    
                    $checkGame = $conn->prepare("SELECT id FROM games WHERE id = ?");
                    $checkGame->bind_param("i", $gameId);
                    $checkGame->execute();
                    if ($checkGame->get_result()->num_rows === 0) {
                        $gameId = $defaultGameId; // Use valid default
                    }
                    
                    $checkUser = $conn->prepare("SELECT id FROM users WHERE id = ?");
                    $checkUser->bind_param("i", $userId);
                    $checkUser->execute();
                    if ($checkUser->get_result()->num_rows === 0) {
                        $userId = $defaultUserId; // Use valid default
                    }
                    
                    $cardData = [
                        'game_id' => $gameId,
                        'round_id' => $roundId,
                        'user_id' => $userId,
                        'selected_number' => intval($_POST['selected_number'] ?? 0),
                        'is_winner' => 0,
                        'is_lost' => 0
                    ];
                    
                    $cardId = createCardAdmin($cardData);
                    if ($cardId) {
                        $response = ['success' => true, 'message' => 'Card created successfully', 'card_id' => $cardId];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to create card - database error', 'debug' => $cardData];
                    }
                    echo json_encode($response);
                    exit;
                    
                case 'create_cards_batch':
                    // Get valid default IDs from database
                    $conn = getConnection();
                    
                    // Get first valid round ID
                    $result = $conn->query("SELECT id FROM game_rounds ORDER BY id LIMIT 1");
                    $validRound = $result->fetch_assoc();
                    $defaultRoundId = $validRound ? $validRound['id'] : 1;
                    
                    // Get first valid game ID
                    $result = $conn->query("SELECT id FROM games ORDER BY id LIMIT 1");
                    $validGame = $result->fetch_assoc();
                    $defaultGameId = $validGame ? $validGame['id'] : 1;
                    
                    $gameId = intval($_POST['game_id'] ?? $defaultGameId);
                    $roundId = intval($_POST['round_id'] ?? $defaultRoundId);
                    $count = intval($_POST['count'] ?? 1);
                    
                    if ($count <= 0 || $count > 100) {
                        echo json_encode(['success' => false, 'message' => 'Count must be between 1 and 100']);
                        break;
                    }
                    
                    $createdCards = [];
                    for ($i = 0; $i < $count; $i++) {
                        $cardData = [
                            'game_id' => $gameId,
                            'round_id' => $roundId,
                            'user_id' => 1, // Default to admin user
                            'selected_number' => null,
                            'is_winner' => 0,
                            'is_lost' => 0
                        ];
                        
                        $cardId = createCardAdmin($cardData);
                        if ($cardId) {
                            $createdCards[] = $cardId;
                        }
                    }
                    
                    if (count($createdCards) > 0) {
                        echo json_encode(['success' => true, 'message' => "Successfully created " . count($createdCards) . " cards", 'cards' => $createdCards]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create any cards', 'debug' => ['game_id' => $gameId, 'round_id' => $roundId, 'count' => $count]]);
                    }
                    break;
                    
                case 'update_card':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    $cardData = [
                        'selected_number' => intval($_POST['selected_number'] ?? 0),
                        'is_winner' => intval($_POST['is_winner'] ?? 0),
                        'is_lost' => intval($_POST['is_lost'] ?? 0),
                        'won_number' => intval($_POST['won_number'] ?? 0),
                        'won_at' => $_POST['won_at'] ?? null
                    ];
                    
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        exit;
                    }
                    
                    if (updateCardAdmin($cardId, $cardData)) {
                        echo json_encode(['success' => true, 'message' => 'Card updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update card']);
                    }
                    break;
                    
                case 'mark_winner':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        exit;
                    }
                    
                    $conn = getConnection();
                    $stmt = $conn->prepare("
                        UPDATE cards 
                        SET is_winner = 1, is_lost = 0, won_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("i", $cardId);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Card marked as winner!']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to mark as winner']);
                    }
                    break;
                    
                case 'mark_loser':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        exit;
                    }
                    
                    $conn = getConnection();
                    $stmt = $conn->prepare("
                        UPDATE cards 
                        SET is_winner = 0, is_lost = 1, won_at = NULL 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("i", $cardId);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Card marked as lost!']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to mark as lost']);
                    }
                    break;
                    
                case 'mark_multiple_winner':
                    if (!isset($_POST['card_ids']) || !is_array($_POST['card_ids'])) {
                        echo json_encode(['success' => false, 'message' => 'No cards selected']);
                        exit;
                    }
                    
                    $conn = getConnection();
                    $cardIds = array_map('intval', $_POST['card_ids']);
                    $placeholders = str_repeat('?,', count($cardIds) - 1) . '?';
                    
                    $stmt = $conn->prepare("
                        UPDATE cards 
                        SET is_winner = 1, is_lost = 0, won_at = NOW() 
                        WHERE id IN ($placeholders)
                    ");
                    $stmt->bind_param(str_repeat('i', count($cardIds)), ...$cardIds);
                    
                    if ($stmt->execute()) {
                        $affected = $stmt->affected_rows;
                        echo json_encode(['success' => true, 'message' => "Marked {$affected} cards as winner!"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to mark cards as winner']);
                    }
                    break;
                    
                case 'mark_multiple_loser':
                    if (!isset($_POST['card_ids']) || !is_array($_POST['card_ids'])) {
                        echo json_encode(['success' => false, 'message' => 'No cards selected']);
                        exit;
                    }
                    
                    $conn = getConnection();
                    $cardIds = array_map('intval', $_POST['card_ids']);
                    $placeholders = str_repeat('?,', count($cardIds) - 1) . '?';
                    
                    $stmt = $conn->prepare("
                        UPDATE cards 
                        SET is_winner = 0, is_lost = 1, won_at = NULL 
                        WHERE id IN ($placeholders)
                    ");
                    $stmt->bind_param(str_repeat('i', count($cardIds)), ...$cardIds);
                    
                    if ($stmt->execute()) {
                        $affected = $stmt->affected_rows;
                        echo json_encode(['success' => true, 'message' => "Marked {$affected} cards as lost!"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to mark cards as lost']);
                    }
                    break;
                    
                case 'delete_multiple':
                    if (!isset($_POST['card_ids']) || !is_array($_POST['card_ids'])) {
                        echo json_encode(['success' => false, 'message' => 'No cards selected']);
                        exit;
                    }
                    
                    $conn = getConnection();
                    $cardIds = array_map('intval', $_POST['card_ids']);
                    $placeholders = str_repeat('?,', count($cardIds) - 1) . '?';
                    
                    $stmt = $conn->prepare("
                        DELETE FROM cards 
                        WHERE id IN ($placeholders)
                    ");
                    $stmt->bind_param(str_repeat('i', count($cardIds)), ...$cardIds);
                    
                    if ($stmt->execute()) {
                        $affected = $stmt->affected_rows;
                        echo json_encode(['success' => true, 'message' => "Deleted {$affected} cards successfully!"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete cards']);
                    }
                    break;
                    
                case 'delete_card':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        break;
                    }
                    
                    if (deleteCardAdmin($cardId)) {
                        echo json_encode(['success' => true, 'message' => 'Card deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete card']);
                    }
                    break;
                    
                case 'confirm_card':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    $confirmationCode = $_POST['confirmation_code'] ?? '';
                    
                    if ($cardId <= 0 || empty($confirmationCode)) {
                        echo json_encode(['success' => false, 'message' => 'Card ID and confirmation code are required']);
                        break;
                    }
                    
                    if (confirmCardAdmin($cardId, $confirmationCode)) {
                        echo json_encode(['success' => true, 'message' => 'Card confirmed successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to confirm card']);
                    }
                    break;
                    
                case 'bulk_confirm_cards':
                    $cardIds = $_POST['card_ids'] ?? [];
                    $confirmationCode = $_POST['confirmation_code'] ?? '';
                    
                    if (empty($cardIds) || empty($confirmationCode)) {
                        echo json_encode(['success' => false, 'message' => 'Card IDs and confirmation code are required']);
                        break;
                    }
                    
                    $successCount = 0;
                    foreach ($cardIds as $cardId) {
                        if (confirmCardAdmin(intval($cardId), $confirmationCode)) {
                            $successCount++;
                        }
                    }
                    
                    if ($successCount > 0) {
                        echo json_encode(['success' => true, 'message' => "Successfully confirmed {$successCount} cards"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to confirm any cards']);
                    }
                    break;
                    
                case 'get_confirmed_cards':
                    $page = intval($_POST['page'] ?? 1);
                    $limit = intval($_POST['limit'] ?? 20);
                    $filters = [
                        'status' => $_POST['status'] ?? 'all',
                        'game_id' => intval($_POST['game_id'] ?? 0),
                        'search' => $_POST['search'] ?? ''
                    ];
                    
                    $cards = getAllConfirmedCardsAdmin($page, $limit, $filters);
                    $totalCards = getConfirmedCardsCountAdmin($filters);
                    $pagination = getPaginationData($page, $limit, $totalCards);
                    
                    echo json_encode([
                        'success' => true,
                        'cards' => $cards,
                        'pagination' => $pagination
                    ]);
                    break;
                    
                case 'create_confirmed_card':
                    $cardData = [
                        'game_id' => intval($_POST['game_id'] ?? 0),
                        'user_id' => intval($_POST['user_id'] ?? 0),
                        'selected_number' => intval($_POST['selected_number'] ?? 0),
                        'card_data' => $_POST['card_data'] ?? '',
                        'grid_json' => $_POST['grid_json'] ?? '',
                        'card_price' => floatval($_POST['card_price'] ?? 0),
                        'possible_win' => floatval($_POST['possible_win'] ?? 0),
                        'status' => $_POST['status'] ?? 'pending'
                    ];
                    
                    if ($cardData['game_id'] <= 0 || $cardData['user_id'] <= 0 || empty($cardData['card_data'])) {
                        echo json_encode(['success' => false, 'message' => 'Game, user, and card data are required']);
                        break;
                    }
                    
                    $cardId = createConfirmedCardAdmin($cardData);
                    if ($cardId) {
                        echo json_encode(['success' => true, 'message' => 'Confirmed card created successfully', 'card_id' => $cardId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create confirmed card']);
                    }
                    break;
                    
                case 'update_confirmed_card':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    $cardData = [
                        'status' => $_POST['status'] ?? 'pending',
                        'card_price' => floatval($_POST['card_price'] ?? 0),
                        'possible_win' => floatval($_POST['possible_win'] ?? 0)
                    ];
                    
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        break;
                    }
                    
                    if (updateConfirmedCardAdmin($cardId, $cardData)) {
                        echo json_encode(['success' => true, 'message' => 'Confirmed card updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update confirmed card']);
                    }
                    break;
                    
                case 'delete_confirmed_card':
                    $cardId = intval($_POST['card_id'] ?? 0);
                    if ($cardId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                        break;
                    }
                    
                    if (deleteConfirmedCardAdmin($cardId)) {
                        echo json_encode(['success' => true, 'message' => 'Confirmed card deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete confirmed card']);
                    }
                    break;
                    
                case 'get_games':
                    $games = getAllGamesAdmin();
                    echo json_encode(['success' => true, 'games' => $games]);
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle GET requests for AJAX
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'get_card_details':
                $cardId = intval($_GET['id'] ?? 0);
                if ($cardId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    exit;
                }
                
                $card = getCardByIdAdmin($cardId);
                if ($card) {
                    echo json_encode(['success' => true, 'card' => $card]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                }
                exit;
                
            case 'get_games':
                $games = getAllGamesAdmin();
                echo json_encode(['success' => true, 'games' => $games]);
                exit;
                
            case 'get_game_rounds':
                $gameId = intval($_GET['game_id'] ?? 0);
                if ($gameId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid game ID']);
                    exit;
                }
                
                $conn = getConnection();
                $stmt = $conn->prepare("SELECT id, round_number, status FROM game_rounds WHERE game_id = ? ORDER BY round_number");
                $stmt->bind_param("i", $gameId);
                $stmt->execute();
                $result = $stmt->get_result();
                
                $rounds = [];
                while ($row = $result->fetch_assoc()) {
                    $rounds[] = $row;
                }
                
                echo json_encode(['success' => true, 'rounds' => $rounds]);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Get current page and limit
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 5; // Show 5 cards per page as requested
$offset = ($page - 1) * $limit;

// Build filters
$filters = [];
if (!empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}
if (!empty($_GET['game_id'])) {
    $filters['game_id'] = intval($_GET['game_id']);
}
if (!empty($_GET['status'])) {
    $filters['status'] = $_GET['status'];
}

// Get cards with pagination
$cards = getAllCardsAdmin($page, $limit, $filters);
$totalCards = getCardsCountAdmin($filters);
$totalPages = ceil($totalCards / $limit);

// Create pagination array
$pagination = [
    'page' => $page,
    'total_pages' => $totalPages,
    'has_prev' => $page > 1,
    'has_next' => $page < $totalPages
];

// Additional functions
function getAllCardsAdmin(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $cards = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT c.*, u.username, u.email, g.name as game_name, g.status as game_status,
                   cc.card_price, cc.status as card_status
            FROM cards c 
            LEFT JOIN users u ON c.user_id = u.id 
            LEFT JOIN games g ON c.game_id = g.id
            LEFT JOIN confirmed_cards cc ON c.confirmed_card_id = cc.id
        ";
        
        $conditions = [];
        $params = [];
        $types = '';
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $conditions[] = "COALESCE(cc.status, 'pending') = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $conditions[] = "c.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $conditions[] = "c.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ? OR c.serial LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ssss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Set default values for missing fields
            $row['card_type'] = 'standard'; // Fixed: removed non-existent field reference
            $row['card_price'] = $row['card_price'] ?? 0.00;
            $row['status'] = $row['card_status'] ?? 'pending';
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all cards error: " . $e->getMessage());
    }
    
    return $cards;
}

function getCardsCountAdmin(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM cards c";
        $params = [];
        $types = '';
        
        $conditions = [];
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " LEFT JOIN confirmed_cards cc ON c.confirmed_card_id = cc.id";
            $conditions[] = "COALESCE(cc.status, 'pending') = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $conditions[] = "c.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id']) && $filters['user_id'] > 0) {
            $conditions[] = "c.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " LEFT JOIN users u ON c.user_id = u.id LEFT JOIN games g ON c.game_id = g.id";
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ? OR c.serial LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ssss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get cards count error: " . $e->getMessage());
        return 0;
    }
}

function getCardByIdAdmin(int $cardId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT c.*, u.username, u.email, g.name as game_name, g.status as game_status
            FROM cards c 
            LEFT JOIN users u ON c.user_id = u.id 
            LEFT JOIN games g ON c.game_id = g.id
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

function createCardAdmin(array $cardData): ?int {
    $conn = getConnection();
    
    try {
        // Generate card data without selected number if provided
        if (!empty($cardData['selected_number']) && $cardData['selected_number'] > 0) {
            $cardJson = generateBingoCardWithoutNumber($cardData['selected_number']);
        } else {
            $cardJson = generateBingoCard(); // This returns JSON string
        }
        
        // Generate serial and hash
        $serial = 'CARD-' . uniqid() . '-' . time();
        $cardHash = hash('sha256', $serial);
        
        $stmt = $conn->prepare("
            INSERT INTO cards (
                game_id, round_id, user_id, serial, selected_number, 
                card_hash, grid_json, is_winner, is_lost, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param(
            "iiisissii",
            $cardData['game_id'],
            $cardData['round_id'],
            $cardData['user_id'],
            $serial,
            $cardData['selected_number'],
            $cardHash,
            $cardJson,
            $cardData['is_winner'],
            $cardData['is_lost']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Create card error: " . $e->getMessage());
    }
    
    return null;
}

function convertNumbersToBingoCard(array $numbers): string {
    // Convert flat array of numbers to B-I-N-G-O structure
    $card = ['B' => [], 'I' => [], 'N' => [], 'G' => [], 'O' => []];
    
    foreach ($numbers as $num) {
        if ($num >= 1 && $num <= 15) {
            $card['B'][] = $num;
        } elseif ($num >= 16 && $num <= 30) {
            $card['I'][] = $num;
        } elseif ($num >= 31 && $num <= 45) {
            $card['N'][] = $num;
        } elseif ($num >= 46 && $num <= 60) {
            $card['G'][] = $num;
        } elseif ($num >= 61 && $num <= 75) {
            $card['O'][] = $num;
        }
    }
    
    // Ensure we have 5 numbers per column (except N which has 4 + FREE)
    foreach (['B', 'I', 'G', 'O'] as $col) {
        while (count($card[$col]) < 5) {
            // Fill with random numbers from the appropriate range
            $range = [
                'B' => [1, 15],
                'I' => [16, 30], 
                'G' => [46, 60],
                'O' => [61, 75]
            ];
            $card[$col][] = rand($range[$col][0], $range[$col][1]);
        }
        sort($card[$col]);
        $card[$col] = array_slice($card[$col], 0, 5);
    }
    
    // Handle N column (4 numbers + FREE)
    while (count($card['N']) < 4) {
        $card['N'][] = rand(31, 45);
    }
    sort($card['N']);
    $card['N'] = [
        $card['N'][0],
        $card['N'][1], 
        'FREE',
        $card['N'][2],
        $card['N'][3]
    ];
    
    return json_encode($card);
}

function updateCardAdmin(int $cardId, array $cardData): bool {
    $conn = getConnection();
    
    try {
        // Update the cards table
        $updateFields = [];
        $params = [];
        $types = '';
        
        if (isset($cardData['selected_number'])) {
            $updateFields[] = "selected_number = ?";
            $params[] = $cardData['selected_number'];
            $types .= 'i';
        }
        
        if (isset($cardData['is_winner'])) {
            $updateFields[] = "is_winner = ?";
            $params[] = $cardData['is_winner'];
            $types .= 'i';
        }
        
        if (isset($cardData['is_lost'])) {
            $updateFields[] = "is_lost = ?";
            $params[] = $cardData['is_lost'];
            $types .= 'i';
        }
        
        if (isset($cardData['won_number'])) {
            $updateFields[] = "won_number = ?";
            $params[] = $cardData['won_number'];
            $types .= 'i';
        }
        
        if (isset($cardData['won_at'])) {
            $updateFields[] = "won_at = ?";
            $params[] = $cardData['won_at'];
            $types .= 's';
        }
        
        if (empty($updateFields)) {
            return false; // Nothing to update
        }
        
        $sql = "UPDATE cards SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $params[] = $cardId;
        $types .= 'i';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update card error: " . $e->getMessage());
        return false;
    }
}

function deleteCardAdmin(int $cardId): bool {
    $conn = getConnection();
    
    try {
        // Check if card has confirmations
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM confirmed_cards WHERE card_id = ?");
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $result = $stmt->get_result();
        $hasConfirmations = $result->fetch_assoc()['count'] > 0;
        
        if ($hasConfirmations) {
            // Soft delete by marking as deleted
            $stmt = $conn->prepare("UPDATE cards SET status = 'deleted', updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $cardId);
            return $stmt->execute();
        }
        
        // Hard delete if no confirmations
        $stmt = $conn->prepare("DELETE FROM cards WHERE id = ?");
        $stmt->bind_param("i", $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete card error: " . $e->getMessage());
        return false;
    }
}

function confirmCardAdmin(int $cardId, string $confirmationCode): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Check if card exists and is pending
        $stmt = $conn->prepare("SELECT id, status FROM cards WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $conn->rollback();
            return false;
        }
        
        // Update card status
        $stmt = $conn->prepare("UPDATE cards SET status = 'confirmed', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        
        // Add confirmation record
        $stmt = $conn->prepare("
            INSERT INTO confirmed_cards (card_id, confirmation_code, status, created_at) 
            VALUES (?, ?, 'confirmed', NOW())
        ");
        $stmt->bind_param("is", $cardId, $confirmationCode);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Confirm card error: " . $e->getMessage());
        return false;
    }
}

function getCardStatisticsAdmin(): array {
    $conn = getConnection();
    $stats = [
        'total_cards' => 0,
        'pending_cards' => 0,
        'confirmed_cards' => 0,
        'total_revenue' => 0,
        'today_cards' => 0
    ];
    
    try {
        // Total cards
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cards");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_cards'] = $result->fetch_assoc()['total'];
        }
        
        // Pending cards
        $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM cards WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['pending_cards'] = $result->fetch_assoc()['pending'];
        }
        
        // Confirmed cards
        $stmt = $conn->prepare("SELECT COUNT(*) as confirmed FROM cards WHERE status = 'confirmed'");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['confirmed_cards'] = $result->fetch_assoc()['confirmed'];
        }
        
        // Total card revenue
        $stmt = $conn->prepare("SELECT SUM(card_price) as revenue FROM cards WHERE status IN ('confirmed', 'used')");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_revenue'] = $result->fetch_assoc()['revenue'] ?? 0;
        }
        
        // Today's card sales
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM cards WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['today_cards'] = $result->fetch_assoc()['today'];
        }
        
    } catch (Exception $e) {
        error_log("Get card statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

function getAllGamesAdmin(): array {
    $conn = getConnection();
    $games = [];
    
    try {
        $stmt = $conn->prepare("SELECT id, name FROM games WHERE status IN ('waiting', 'playing') ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $games[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all games error: " . $e->getMessage());
    }
    
    return $games;
}

// Confirmed Cards Functions
function getAllConfirmedCardsAdmin(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $cards = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT cc.*, u.username, u.email, g.name as game_name, g.status as game_status
            FROM confirmed_cards cc 
            LEFT JOIN users u ON cc.user_id = u.id 
            LEFT JOIN games g ON cc.game_id = g.id
        ";
        
        $conditions = [];
        $params = [];
        $types = '';
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $conditions[] = "cc.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $conditions[] = "cc.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY cc.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all confirmed cards error: " . $e->getMessage());
    }
    
    return $cards;
}

function getConfirmedCardsCountAdmin(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM confirmed_cards cc";
        $params = [];
        $types = '';
        
        $conditions = [];
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $conditions[] = "cc.status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['game_id']) && $filters['game_id'] > 0) {
            $conditions[] = "cc.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " LEFT JOIN users u ON cc.user_id = u.id LEFT JOIN games g ON cc.game_id = g.id";
            $conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get confirmed cards count error: " . $e->getMessage());
        return 0;
    }
}

function createConfirmedCardAdmin(array $cardData): ?int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO confirmed_cards (
                game_id, user_id, selected_number, card_data, grid_json, 
                card_price, possible_win, status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->bind_param(
            "iisssdds",
            $cardData['game_id'],
            $cardData['user_id'],
            $cardData['selected_number'],
            $cardData['card_data'],
            $cardData['grid_json'],
            $cardData['card_price'],
            $cardData['possible_win'],
            $cardData['status']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Create confirmed card error: " . $e->getMessage());
    }
    
    return null;
}

function updateConfirmedCardAdmin(int $cardId, array $cardData): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE confirmed_cards SET 
                status = ?, card_price = ?, possible_win = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->bind_param("sddi", $cardData['status'], $cardData['card_price'], $cardData['possible_win'], $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update confirmed card error: " . $e->getMessage());
        return false;
    }
}

function deleteConfirmedCardAdmin(int $cardId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM confirmed_cards WHERE id = ?");
        $stmt->bind_param("i", $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete confirmed card error: " . $e->getMessage());
        return false;
    }
}

function generateBingoCard(): string {
    // Generate random bingo card following B-I-N-G-O rules
    $card = [];
    
    // B: 1-15 (5 numbers)
    $b_numbers = range(1, 15);
    shuffle($b_numbers);
    $card['B'] = array_slice($b_numbers, 0, 5);
    
    // I: 16-30 (5 numbers)
    $i_numbers = range(16, 30);
    shuffle($i_numbers);
    $card['I'] = array_slice($i_numbers, 0, 5);
    
    // N: 31-45 (4 numbers + FREE space)
    $n_numbers = range(31, 45);
    shuffle($n_numbers);
    $card['N'] = array_slice($n_numbers, 0, 2); // First 2 numbers
    $card['N'][] = "FREE"; // Add FREE space
    $card['N'] = array_merge($card['N'], array_slice($n_numbers, 2, 2)); // Last 2 numbers
    
    // G: 46-60 (5 numbers)
    $g_numbers = range(46, 60);
    shuffle($g_numbers);
    $card['G'] = array_slice($g_numbers, 0, 5);
    
    // O: 61-75 (5 numbers)
    $o_numbers = range(61, 75);
    shuffle($o_numbers);
    $card['O'] = array_slice($o_numbers, 0, 5);
    
    // Sort each column and ensure no duplicates within each column
    foreach ($card as $letter => &$numbers) {
        if ($letter !== 'N') {
            // Remove duplicates and ensure we have 5 unique numbers
            $numbers = array_unique($numbers);
            while (count($numbers) < 5) {
                // Add more unique numbers if needed
                $range = getNumberRangeForLetter($letter);
                $available = array_diff($range, $numbers);
                if (!empty($available)) {
                    $numbers[] = $available[array_rand($available)];
                }
                $numbers = array_unique($numbers);
            }
            sort($numbers);
        } else {
            // Sort N column but keep FREE in middle
            $nonFree = array_filter($numbers, function($n) { return $n !== "FREE"; });
            $nonFree = array_unique($nonFree);
            while (count($nonFree) < 4) {
                $range = getNumberRangeForLetter($letter);
                $available = array_diff($range, $nonFree);
                if (!empty($available)) {
                    $nonFree[] = $available[array_rand($available)];
                }
                $nonFree = array_unique($nonFree);
            }
            sort($nonFree);
            $card[$letter] = [$nonFree[0], $nonFree[1], "FREE", $nonFree[2], $nonFree[3]];
        }
    }
    
    return json_encode($card);
}

// Helper function to get number range for each letter
function getNumberRangeForLetter($letter): array {
    switch ($letter) {
        case 'B': return range(1, 15);
        case 'I': return range(16, 30);
        case 'N': return range(31, 45);
        case 'G': return range(46, 60);
        case 'O': return range(61, 75);
        default: return [];
    }
}

// Generate card without selected number
function generateBingoCardWithoutNumber(int $selectedNumber): string {
    $card = [];
    
    // Determine which column the selected number belongs to
    $selectedLetter = getLetterForNumber($selectedNumber);
    
    // B: 1-15 (5 numbers) - exclude selected if it's in B
    $b_range = range(1, 15);
    if ($selectedLetter === 'B') {
        $b_range = array_diff($b_range, [$selectedNumber]);
    }
    shuffle($b_range);
    $card['B'] = array_slice($b_range, 0, 5);
    
    // I: 16-30 (5 numbers) - exclude selected if it's in I
    $i_range = range(16, 30);
    if ($selectedLetter === 'I') {
        $i_range = array_diff($i_range, [$selectedNumber]);
    }
    shuffle($i_range);
    $card['I'] = array_slice($i_range, 0, 5);
    
    // N: 31-45 (4 numbers + FREE) - exclude selected if it's in N
    $n_range = range(31, 45);
    if ($selectedLetter === 'N') {
        $n_range = array_diff($n_range, [$selectedNumber]);
    }
    shuffle($n_range);
    $card['N'] = array_slice($n_range, 0, 2);
    array_splice($card['N'], 2, 0, "FREE");
    $card['N'] = array_merge($card['N'], array_slice($n_range, 2, 2));
    
    // G: 46-60 (5 numbers) - exclude selected if it's in G
    $g_range = range(46, 60);
    if ($selectedLetter === 'G') {
        $g_range = array_diff($g_range, [$selectedNumber]);
    }
    shuffle($g_range);
    $card['G'] = array_slice($g_range, 0, 5);
    
    // O: 61-75 (5 numbers) - exclude selected if it's in O
    $o_range = range(61, 75);
    if ($selectedLetter === 'O') {
        $o_range = array_diff($o_range, [$selectedNumber]);
    }
    shuffle($o_range);
    $card['O'] = array_slice($o_range, 0, 5);
    
    // Sort each column and ensure no duplicates
    foreach ($card as $letter => &$numbers) {
        if ($letter !== 'N') {
            $numbers = array_unique($numbers);
            while (count($numbers) < 5) {
                $range = getNumberRangeForLetter($letter);
                if ($letter === $selectedLetter) {
                    $range = array_diff($range, [$selectedNumber]);
                }
                $available = array_diff($range, $numbers);
                if (!empty($available)) {
                    $numbers[] = $available[array_rand($available)];
                }
                $numbers = array_unique($numbers);
            }
            sort($numbers);
        } else {
            $nonFree = array_filter($numbers, function($n) { return $n !== "FREE"; });
            $nonFree = array_unique($nonFree);
            while (count($nonFree) < 4) {
                $range = getNumberRangeForLetter($letter);
                if ($letter === $selectedLetter) {
                    $range = array_diff($range, [$selectedNumber]);
                }
                $available = array_diff($range, $nonFree);
                if (!empty($available)) {
                    $nonFree[] = $available[array_rand($available)];
                }
                $nonFree = array_unique($nonFree);
            }
            sort($nonFree);
            $card[$letter] = [$nonFree[0], $nonFree[1], "FREE", $nonFree[2], $nonFree[3]];
        }
    }
    
    return json_encode($card);
}

// Helper function to get letter for number
function getLetterForNumber(int $number): string {
    if ($number >= 1 && $number <= 15) return 'B';
    if ($number >= 16 && $number <= 30) return 'I';
    if ($number >= 31 && $number <= 45) return 'N';
    if ($number >= 46 && $number <= 60) return 'G';
    if ($number >= 61 && $number <= 75) return 'O';
    return '';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Management - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: 70px;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-input {
            min-width: 300px;
        }

        .cards-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cards-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .cards-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .cards-table tr:hover {
            background: #f8f9fa;
        }

        /* Bingo Card Display Styles */
        .bingo-card-display {
            border: 2px solid #333;
            border-radius: 8px;
            overflow: hidden;
            margin: 15px 0;
            background: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .bingo-header {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .bingo-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
        }

        .bingo-cell {
            padding: 12px;
            text-align: center;
            border: 1px solid #ddd;
            font-weight: bold;
            font-size: 14px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bingo-cell.header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 16px;
            border: none;
        }

        .bingo-cell.number {
            background: white;
            color: #333;
        }

        .bingo-cell.free {
            background: #ffd700;
            color: #333;
            font-weight: bold;
            border: 2px solid #ffb700;
        }

        .bingo-row:nth-child(even) .bingo-cell.number {
            background: #f8f9fa;
        }

        .bingo-cell:hover {
            background: #e3f2fd !important;
            transform: scale(1.05);
            transition: all 0.2s ease;
        }

        /* Card Details Styles */
        .card-details {
            margin-bottom: 20px;
        }

        .detail-row {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-row strong {
            color: #333;
            min-width: 150px;
            display: inline-block;
        }

        .cards-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .cards-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .status-badge.confirmed { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.used { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .status-badge.deleted { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .card-preview {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: var(--light-color);
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--dark-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .card-preview:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }

        .winner-row {
            background: #d4edda !important;
        }

        .loser-row {
            background: #f8d7da !important;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.375rem 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .btn-view { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .btn-edit { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .btn-confirm { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 0.5rem;
            max-width: 300px;
        }

        .card-cell {
            aspect-ratio: 1;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .card-cell.marked {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
            .search-input { min-width: 250px; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            .card-header { flex-direction: column; align-items: stretch; }
            .search-filters { flex-direction: column; }
            .search-input { min-width: 100%; }
            .cards-table { font-size: 0.875rem; }
            .action-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Card Management</h1>
            <p class="text-muted">Manage and monitor all bingo cards on the platform</p>
        </div>

        <!-- Tabs Navigation -->
        <div class="content-card">
            <ul class="nav nav-tabs" id="cardsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="cards-tab" data-bs-toggle="tab" data-bs-target="#cards-pane" type="button" role="tab">
                        <i class="fas fa-id-card"></i> Cards
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="confirmed-cards-tab" data-bs-toggle="tab" data-bs-target="#confirmed-cards-pane" type="button" role="tab">
                        <i class="fas fa-check-circle"></i> Confirmed Cards
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="statistics-tab" data-bs-toggle="tab" data-bs-target="#statistics-pane" type="button" role="tab">
                        <i class="fas fa-chart-bar"></i> Statistics
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="cardsTabsContent">
                <!-- Cards Tab -->
                <div class="tab-pane fade show active" id="cards-pane" role="tabpanel">
                    <div class="card-header">
                        <h5 class="card-title">All Cards</h5>
                        <div class="search-filters">
                            <form method="GET" class="d-flex gap-2" id="cardsSearchForm">
                                <input type="text" name="search" class="form-control search-input" placeholder="Search cards..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                <select name="game_id" class="form-select">
                                    <option value="">All Games</option>
                                    <?php foreach ($games as $game): ?>
                                        <option value="<?php echo $game['id']; ?>" <?php echo (($_GET['game_id'] ?? '') == $game['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($game['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo (($_GET['status'] ?? '') == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo (($_GET['status'] ?? '') == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="winner" <?php echo (($_GET['status'] ?? '') == 'winner') ? 'selected' : ''; ?>>Winner</option>
                                    <option value="loser" <?php echo (($_GET['status'] ?? '') == 'loser') ? 'selected' : ''; ?>>Loser</option>
                                </select>
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </form>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" onclick="openAddCardModal()">
                                <i class="fas fa-plus"></i> Add Card
                            </button>
                            <button class="btn btn-info" onclick="openAddBatchModal()">
                                <i class="fas fa-layer-group"></i> Add by Batch
                            </button>
                            <button class="btn btn-warning" onclick="markSelectedAsWinner()">
                                <i class="fas fa-trophy"></i> Mark Selected as Winner
                            </button>
                            <button class="btn btn-danger" onclick="markSelectedAsLoser()">
                                <i class="fas fa-times"></i> Mark Selected as Loser
                            </button>
                            <button class="btn btn-secondary" onclick="deleteSelected()">
                                <i class="fas fa-trash"></i> Delete Selected
                            </button>
                            <button class="btn btn-outline-secondary" onclick="refreshCards()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </div>

            <div class="table-responsive">
                <table class="cards-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onchange="toggleSelectAll()"></th>
                            <th>ID</th>
                            <th>Serial</th>
                            <th>Card Preview</th>
                            <th>User</th>
                            <th>Game</th>
                            <th>Selected Number</th>
                            <th>Round ID</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($cards)): ?>
                            <?php foreach ($cards as $card): ?>
                                <tr class="<?php echo $card['is_winner'] ? 'winner-row' : ($card['is_lost'] ? 'loser-row' : ''); ?>">
                                    <td><input type="checkbox" class="card-checkbox" value="<?php echo $card['id']; ?>"></td>
                                    <td>#<?php echo $card['id']; ?></td>
                                    <td>
                                        <code><?php echo htmlspecialchars(substr($card['serial'], 0, 12)); ?>...</code>
                                    </td>
                                    <td>
                                        <div class="card-preview" onclick="viewCardNumbers(<?php echo $card['id']; ?>)">
                                            <i class="fas fa-th"></i>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($card['username'] ?? 'Unknown'); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($card['email'] ?? 'N/A'); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($card['game_name'] ?? 'N/A'); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo ucfirst($card['game_status'] ?? 'unknown'); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($card['selected_number']): ?>
                                            <span class="badge bg-info"><?php echo $card['selected_number']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $card['round_id']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($card['is_winner']): ?>
                                            <span class="badge bg-success">WINNER</span>
                                            <?php if ($card['won_at']): ?>
                                                <br><small class="text-success"><?php echo date('M, d o', strtotime($card['won_at'])); ?></small>
                                            <?php endif; ?>
                                        <?php elseif ($card['is_lost']): ?>
                                            <span class="badge bg-danger">LOST</span>
                                        <?php else: ?>
                                            <span class="status-badge <?php echo $card['status']; ?>">
                                                <?php echo ucfirst($card['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y H:i', strtotime($card['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewCard(<?php echo $card['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($card['status'] === 'pending' && !$card['confirmed_card_id']): ?>
                                                <button class="btn-action btn-confirm" onclick="confirmCard(<?php echo $card['id']; ?>)" title="Confirm">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn-action btn-delete" onclick="deleteCard(<?php echo $card['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    <i class="fas fa-id-card fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No cards found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
                </div>

                <!-- Confirmed Cards Tab -->
                <div class="tab-pane fade" id="confirmed-cards-pane" role="tabpanel">
                    <div class="card-header">
                        <h5 class="card-title">Confirmed Cards</h5>
                        <div class="search-filters">
                            <form class="d-flex gap-2" id="confirmedCardsSearchForm">
                                <input type="text" name="search" class="form-control search-input" placeholder="Search confirmed cards...">
                                <select name="status" class="form-select">
                                    <option value="all">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="active">Active</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <select name="game_id" class="form-select" id="confirmedGamesSelect">
                                    <option value="0">All Games</option>
                                </select>
                                <button type="button" class="btn btn-primary" onclick="loadConfirmedCards()">
                                    <i class="fas fa-search"></i> Search
                                </button>
                            </form>
                            <div class="btn-group">
                                <button class="btn btn-success" onclick="openCreateConfirmedCardModal()">
                                    <i class="fas fa-plus"></i> Add Confirmed Card
                                </button>
                                <button class="btn btn-info" onclick="exportConfirmedCards()">
                                    <i class="fas fa-download"></i> Export
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="cards-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Card Preview</th>
                                    <th>User</th>
                                    <th>Game</th>
                                    <th>Selected Number</th>
                                    <th>Price</th>
                                    <th>Possible Win</th>
                                    <th>Status</th>
                                    <th>Confirmed At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="confirmedCardsTableBody">
                                <tr>
                                    <td colspan="10" class="text-center">Loading confirmed cards...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Showing <?php echo count($cards); ?> of <?php echo $totalCards; ?> cards
                        </div>
                        <nav>
                            <ul class="pagination mb-0">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&game_id=<?php echo urlencode($_GET['game_id'] ?? ''); ?>&status=<?php echo urlencode($_GET['status'] ?? ''); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                for ($i = $startPage; $i <= $endPage; $i++):
                                ?>
                                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&game_id=<?php echo urlencode($_GET['game_id'] ?? ''); ?>&status=<?php echo urlencode($_GET['status'] ?? ''); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&game_id=<?php echo urlencode($_GET['game_id'] ?? ''); ?>&status=<?php echo urlencode($_GET['status'] ?? ''); ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>

                    <div class="pagination" id="confirmedCardsPagination">
                        <!-- Pagination will be loaded via AJAX -->
                    </div>
                </div>
                
                <!-- Statistics Tab -->
                <div class="tab-pane fade" id="statistics-pane" role="tabpanel">
                    <div class="card-header">
                        <h5 class="card-title">Card Statistics & User Tracking</h5>
                        <button class="btn btn-primary" onclick="refreshStatistics()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    
                    <div id="statisticsContent">
                        <iframe src="card_statistics.php" style="width: 100%; height: 1200px; border: none;" onload="this.style.height = this.contentWindow.document.body.scrollHeight + 'px'"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Create/Edit Card Modal -->
    <div class="modal fade" id="cardModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cardModalTitle">Create New Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="cardForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="userId" class="form-label">User</label>
                                <select class="form-select" id="userId" name="user_id" required>
                                    <option value="">Select User</option>
                                    <?php
                                    $users = getAllUsersAdvanced(1, 1000);
                                    foreach ($users as $user) {
                                        echo "<option value='{$user['id']}'>" . htmlspecialchars($user['username']) . " - " . htmlspecialchars($user['email']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gameId" class="form-label">Game</label>
                                <select class="form-select" id="gameId" name="game_id" required>
                                    <option value="">Select Game</option>
                                    <?php foreach (getAllGamesAdmin() as $game): ?>
                                        <option value="<?php echo $game['id']; ?>"><?php echo htmlspecialchars($game['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="cardType" class="form-label">Card Type</label>
                                <select class="form-select" id="cardType" name="card_type" required>
                                    <option value="standard">Standard</option>
                                    <option value="premium">Premium</option>
                                    <option value="vip">VIP</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="cardPrice" class="form-label">Card Price (ETB)</label>
                                <input type="number" class="form-control" id="cardPrice" name="card_price" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="cardNumbers" class="form-label">Card Numbers (comma-separated)</label>
                            <textarea class="form-control" id="cardNumbers" name="numbers" rows="3" placeholder="1,2,3,4,5,6,7,8,9,10,11,12,13,14,15" required></textarea>
                            <small class="text-muted">Enter 15 numbers separated by commas</small>
                        </div>
                        <div class="mb-3">
                            <label for="cardStatus" class="form-label">Status</label>
                            <select class="form-select" id="cardStatus" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="used">Used</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Card
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Card Modal -->
    <div class="modal fade" id="viewCardModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Card Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewCardContent">
                    <!-- Card details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Numbers Modal -->
    <div class="modal fade" id="cardNumbersModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Card Numbers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="cardNumbersContent">
                    <!-- Card numbers will be displayed here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Confirm Modal -->
    <div class="modal fade" id="bulkConfirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Confirm Cards</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="bulkConfirmForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cardIds" class="form-label">Card IDs (comma-separated)</label>
                            <textarea class="form-control" id="cardIds" name="card_ids" rows="3" placeholder="1,2,3,4,5" required></textarea>
                            <small class="text-muted">Enter card IDs separated by commas</small>
                        </div>
                        <div class="mb-3">
                            <label for="confirmationCode" class="form-label">Confirmation Code</label>
                            <input type="text" class="form-control" id="confirmationCode" name="confirmation_code" required>
                            <small class="text-muted">Enter the confirmation code for these cards</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-check-double"></i> Confirm Cards
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentCardId = null;
        let cardModal = null;
        let viewCardModal = null;
        let cardNumbersModal = null;
        let bulkConfirmModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            cardModal = new bootstrap.Modal(document.getElementById('cardModal'));
            viewCardModal = new bootstrap.Modal(document.getElementById('viewCardModal'));
            cardNumbersModal = new bootstrap.Modal(document.getElementById('cardNumbersModal'));
            bulkConfirmModal = new bootstrap.Modal(document.getElementById('bulkConfirmModal'));
            
            // Handle card form submission
            document.getElementById('cardForm').addEventListener('submit', handleCardSubmit);
            
            // Handle bulk confirm form submission
            document.getElementById('bulkConfirmForm').addEventListener('submit', handleBulkConfirmSubmit);
        });

        function openCreateCardModal() {
            currentCardId = null;
            document.getElementById('cardModalTitle').textContent = 'Create New Card';
            document.getElementById('cardForm').reset();
            cardModal.show();
        }

        function editCard(cardId) {
            currentCardId = cardId;
            document.getElementById('cardModalTitle').textContent = 'Edit Card';
            
            // Load card data
            fetch(`ajax/get_card.php?id=${cardId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const card = data.card;
                        document.getElementById('userId').value = card.user_id;
                        document.getElementById('gameId').value = card.game_id;
                        document.getElementById('cardType').value = card.card_type;
                        document.getElementById('cardPrice').value = card.card_price;
                        document.getElementById('cardNumbers').value = card.numbers;
                        document.getElementById('cardStatus').value = card.status;
                        cardModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load card data', 'error');
                });
        }

        function viewCard(cardId) {
            fetch(`cards.php?action=get_card_details&id=${cardId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const card = data.card;
                        const cardData = JSON.parse(card.grid_json);
                        
                        let detailsHtml = `
                            <div class="card-details">
                                <div class="detail-row">
                                    <strong>Card ID:</strong> #${card.id}
                                </div>
                                <div class="detail-row">
                                    <strong>Serial:</strong> ${card.serial}
                                </div>
                                <div class="detail-row">
                                    <strong>Game:</strong> ${card.game_name || 'N/A'}
                                </div>
                                <div class="detail-row">
                                    <strong>Round ID:</strong> ${card.round_id}
                                </div>
                                <div class="detail-row">
                                    <strong>User:</strong> ${card.username || 'Unknown'} (${card.email || 'N/A'})
                                </div>
                                <div class="detail-row">
                                    <strong>Selected Number:</strong> ${card.selected_number || 'None'}
                                </div>
                                <div class="detail-row">
                                    <strong>Status:</strong> ${card.status}
                                </div>
                                <div class="detail-row">
                                    <strong>Created:</strong> ${new Date(card.created_at).toLocaleString()}
                                </div>
                                ${card.is_winner ? `<div class="detail-row"><strong>Won Number:</strong> ${card.won_number}</div>` : ''}
                                ${card.won_at ? `<div class="detail-row"><strong>Won At:</strong> ${new Date(card.won_at).toLocaleString()}</div>` : ''}
                            </div>
                        `;
                        
                        // Add bingo card display
                        detailsHtml += '<div class="bingo-card-display">';
                        
                        // Header row
                        detailsHtml += '<div class="bingo-header">';
                        ['B', 'I', 'N', 'G', 'O'].forEach(letter => {
                            detailsHtml += `<div class="bingo-cell header">${letter}</div>`;
                        });
                        detailsHtml += '</div>';
                        
                        // Number rows
                        for (let row = 0; row < 5; row++) {
                            detailsHtml += '<div class="bingo-row">';
                            ['B', 'I', 'N', 'G', 'O'].forEach(letter => {
                                const value = cardData[letter][row];
                                const isFree = value === 'FREE';
                                const cellClass = isFree ? 'bingo-cell free' : 'bingo-cell number';
                                detailsHtml += `<div class="${cellClass}">${value}</div>`;
                            });
                            detailsHtml += '</div>';
                        }
                        
                        detailsHtml += '</div>';
                        
                        document.getElementById('viewCardContent').innerHTML = detailsHtml;
                        viewCardModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load card data', 'error');
                });
        }

        function viewCardNumbers(cardId) {
            fetch(`cards.php?action=get_card_details&id=${cardId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cardData = JSON.parse(data.card.grid_json);
                        let gridHtml = '<div class="bingo-card-display">';
                        
                        // Header row
                        gridHtml += '<div class="bingo-header">';
                        ['B', 'I', 'N', 'G', 'O'].forEach(letter => {
                            gridHtml += `<div class="bingo-cell header">${letter}</div>`;
                        });
                        gridHtml += '</div>';
                        
                        // Number rows
                        for (let row = 0; row < 5; row++) {
                            gridHtml += '<div class="bingo-row">';
                            ['B', 'I', 'N', 'G', 'O'].forEach(letter => {
                                const value = cardData[letter][row];
                                const isFree = value === 'FREE';
                                const cellClass = isFree ? 'bingo-cell free' : 'bingo-cell number';
                                gridHtml += `<div class="${cellClass}">${value}</div>`;
                            });
                            gridHtml += '</div>';
                        }
                        
                        gridHtml += '</div>';
                        document.getElementById('cardNumbersContent').innerHTML = gridHtml;
                        cardNumbersModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load card numbers', 'error');
                });
        }

        function confirmCard(cardId) {
            Swal.fire({
                title: 'Confirm Card',
                input: 'text',
                inputLabel: 'Confirmation Code',
                inputPlaceholder: 'Enter confirmation code',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Confirm'
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    fetch('cards.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=confirm_card&card_id=${cardId}&confirmation_code=${encodeURIComponent(result.value)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to confirm card', 'error');
                    });
                }
            });
        }

        function deleteCard(cardId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('cards.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_card&card_id=${cardId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete card', 'error');
                    });
                }
            });
        }

        function openBulkConfirmModal() {
            document.getElementById('bulkConfirmForm').reset();
            bulkConfirmModal.show();
        }

        function handleCardSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const action = currentCardId ? 'update_card' : 'create_card';
            
            if (currentCardId) {
                formData.append('action', action);
                formData.append('card_id', currentCardId);
            } else {
                formData.append('action', action);
            }
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    cardModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save card', 'error');
            });
        }

        function handleBulkConfirmSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'bulk_confirm_cards');
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    bulkConfirmModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to confirm cards', 'error');
            });
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-ET', {
                style: 'currency',
                currency: 'ETB'
            }).format(amount);
        }

        // Handle sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('mainContent');
        
        function updateMainContentMargin() {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.classList.add('sidebar-collapsed');
            } else {
                mainContent.classList.remove('sidebar-collapsed');
            }
        }

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();

        // Confirmed Cards Functions
        let confirmedCardsPage = 1;
        let confirmedCardsModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize confirmed cards modal when tab is shown
            document.getElementById('confirmed-cards-tab').addEventListener('shown.bs.tab', function() {
                loadConfirmedCards();
                populateConfirmedGamesSelect();
            });
        });

        function loadConfirmedCards(page = 1) {
            confirmedCardsPage = page;
            const form = document.getElementById('confirmedCardsSearchForm');
            const formData = new FormData(form);
            
            const data = {
                action: 'get_confirmed_cards',
                page: page,
                limit: 20,
                status: formData.get('status') || 'all',
                game_id: formData.get('game_id') || 0,
                search: formData.get('search') || ''
            };

            fetch('cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderConfirmedCards(data.cards);
                    renderConfirmedCardsPagination(data.pagination);
                } else {
                    document.getElementById('confirmedCardsTableBody').innerHTML = 
                        '<tr><td colspan="10" class="text-center text-danger">Error loading confirmed cards</td></tr>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('confirmedCardsTableBody').innerHTML = 
                    '<tr><td colspan="10" class="text-center text-danger">Failed to load confirmed cards</td></tr>';
            });
        }

        function renderConfirmedCards(cards) {
            const tbody = document.getElementById('confirmedCardsTableBody');
            
            if (cards.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4"><i class="fas fa-id-card fa-3x text-muted mb-3"></i><p class="text-muted">No confirmed cards found</p></td></tr>';
                return;
            }

            tbody.innerHTML = cards.map(card => {
                const cardData = JSON.parse(card.card_data || '{}');
                const statusClass = getStatusClass(card.status);
                
                return `
                    <tr>
                        <td>#${card.id}</td>
                        <td>
                            <div class="card-preview" onclick="viewConfirmedCardDetails(${card.id})">
                                <i class="fas fa-th"></i>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong>${card.username || 'Unknown'}</strong>
                                <br>
                                <small class="text-muted">${card.email || 'N/A'}</small>
                            </div>
                        </td>
                        <td>${card.game_name || 'N/A'}</td>
                        <td><span class="badge bg-info">${card.selected_number}</span></td>
                        <td>${formatCurrency(card.card_price)}</td>
                        <td>${formatCurrency(card.possible_win)}</td>
                        <td><span class="status-badge ${statusClass}">${card.status}</span></td>
                        <td>${card.confirmed_at ? new Date(card.confirmed_at).toLocaleString() : 'N/A'}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-view" onclick="viewConfirmedCardDetails(${card.id})" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-action btn-edit" onclick="editConfirmedCard(${card.id})" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-action btn-delete" onclick="deleteConfirmedCard(${card.id})" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function renderConfirmedCardsPagination(pagination) {
            const container = document.getElementById('confirmedCardsPagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '';
            
            // Previous button
            if (pagination.has_prev) {
                html += `<button class="page-link" onclick="loadConfirmedCards(${pagination.page - 1})">
                    <i class="fas fa-chevron-left"></i>
                </button>`;
            }
            
            // Page numbers
            for (let i = 1; i <= pagination.total_pages; i++) {
                if (i === pagination.page) {
                    html += `<span class="page-link active">${i}</span>`;
                } else {
                    html += `<button class="page-link" onclick="loadConfirmedCards(${i})">${i}</button>`;
                }
            }
            
            // Next button
            if (pagination.has_next) {
                html += `<button class="page-link" onclick="loadConfirmedCards(${pagination.page + 1})">
                    <i class="fas fa-chevron-right"></i>
                </button>`;
            }
            
            container.innerHTML = html;
        }

        function populateConfirmedGamesSelect() {
            const select = document.getElementById('confirmedGamesSelect');
            
            fetch('cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ action: 'get_games' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    select.innerHTML = '<option value="0">All Games</option>';
                    data.games.forEach(game => {
                        select.innerHTML += `<option value="${game.id}">${game.name}</option>`;
                    });
                }
            })
            .catch(error => console.error('Error loading games:', error));
        }

        function openCreateConfirmedCardModal() {
            // Generate a random bingo card
            const cardData = generateBingoCardData();
            
            Swal.fire({
                title: 'Create Confirmed Card',
                html: `
                    <form id="createConfirmedCardForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="ccGameId" class="form-label">Game</label>
                                <select class="form-select" id="ccGameId" name="game_id" required>
                                    <option value="">Select Game</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="ccUserId" class="form-label">User</label>
                                <select class="form-select" id="ccUserId" name="user_id" required>
                                    <option value="">Select User</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="ccSelectedNumber" class="form-label">Selected Number</label>
                                <input type="number" class="form-control" id="ccSelectedNumber" name="selected_number" min="1" max="75" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="ccCardPrice" class="form-label">Card Price (ETB)</label>
                                <input type="number" class="form-control" id="ccCardPrice" name="card_price" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="ccPossibleWin" class="form-label">Possible Win (ETB)</label>
                                <input type="number" class="form-control" id="ccPossibleWin" name="possible_win" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="ccStatus" class="form-label">Status</label>
                                <select class="form-select" id="ccStatus" name="status" required>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="active">Active</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Generated Card Data</label>
                            <div class="card-grid">
                                ${Object.entries(cardData).map(([letter, numbers]) => 
                                    numbers.map(num => 
                                        `<div class="card-cell ${num === 'FREE' ? 'marked' : ''}">${num}</div>`
                                    ).join('')
                                ).join('')}
                            </div>
                            <small class="text-muted">Random bingo card generated following B-I-N-G-O rules</small>
                        </div>
                        <input type="hidden" name="card_data" value="${JSON.stringify(cardData)}">
                        <input type="hidden" name="grid_json" value="${JSON.stringify(cardData)}">
                    </form>
                `,
                width: '800px',
                showCancelButton: true,
                confirmButtonText: 'Create Card',
                preConfirm: () => {
                    const form = document.getElementById('createConfirmedCardForm');
                    const formData = new FormData(form);
                    
                    return {
                        action: 'create_confirmed_card',
                        game_id: formData.get('game_id'),
                        user_id: formData.get('user_id'),
                        selected_number: formData.get('selected_number'),
                        card_data: formData.get('card_data'),
                        grid_json: formData.get('grid_json'),
                        card_price: formData.get('card_price'),
                        possible_win: formData.get('possible_win'),
                        status: formData.get('status')
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    submitConfirmedCardForm(result.value);
                }
            });

            // Load games and users for the form
            loadGamesAndUsersForForm();
        }

        function generateBingoCardData() {
            const card = {};
            
            // B: 1-15 (5 numbers)
            const bNumbers = Array.from({length: 15}, (_, i) => i + 1).sort(() => Math.random() - 0.5).slice(0, 5);
            card.B = bNumbers.sort((a, b) => a - b);
            
            // I: 16-30 (5 numbers)
            const iNumbers = Array.from({length: 15}, (_, i) => i + 16).sort(() => Math.random() - 0.5).slice(0, 5);
            card.I = iNumbers.sort((a, b) => a - b);
            
            // N: 31-45 (4 numbers + FREE)
            const nNumbers = Array.from({length: 15}, (_, i) => i + 31).sort(() => Math.random() - 0.5).slice(0, 4);
            card.N = [...nNumbers.slice(0, 2).sort((a, b) => a - b), 'FREE', ...nNumbers.slice(2, 4).sort((a, b) => a - b)];
            
            // G: 46-60 (5 numbers)
            const gNumbers = Array.from({length: 15}, (_, i) => i + 46).sort(() => Math.random() - 0.5).slice(0, 5);
            card.G = gNumbers.sort((a, b) => a - b);
            
            // O: 61-75 (5 numbers)
            const oNumbers = Array.from({length: 15}, (_, i) => i + 61).sort(() => Math.random() - 0.5).slice(0, 5);
            card.O = oNumbers.sort((a, b) => a - b);
            
            return card;
        }

        function loadGamesAndUsersForForm() {
            // Load games
            fetch('cards.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'get_games' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const select = document.getElementById('ccGameId');
                    data.games.forEach(game => {
                        select.innerHTML += `<option value="${game.id}">${game.name}</option>`;
                    });
                }
            });

            // Load users (this would need to be implemented)
            const userSelect = document.getElementById('ccUserId');
            userSelect.innerHTML = '<option value="2">Test User</option><option value="4">Demo User</option>';
        }

        function submitConfirmedCardForm(data) {
            fetch('cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data)
            })
            .then(response => response.json())
            .then(response => {
                if (response.success) {
                    Swal.fire('Success!', response.message, 'success');
                    loadConfirmedCards(confirmedCardsPage);
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to create confirmed card', 'error');
            });
        }

        function viewConfirmedCardDetails(cardId) {
            // This would load and display card details
            Swal.fire({
                title: 'Confirmed Card Details',
                html: '<p>Loading card details...</p>',
                showCancelButton: false
            });
        }

        function editConfirmedCard(cardId) {
            // This would open edit modal for confirmed card
            Swal.fire({
                title: 'Edit Confirmed Card',
                html: '<p>Edit functionality to be implemented...</p>',
                showCancelButton: true
            });
        }

        function deleteConfirmedCard(cardId) {
            Swal.fire({
                title: 'Delete Confirmed Card',
                text: 'Are you sure you want to delete this confirmed card?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    const data = {
                        action: 'delete_confirmed_card',
                        card_id: cardId
                    };

                    fetch('cards.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams(data)
                    })
                    .then(response => response.json())
                    .then(response => {
                        if (response.success) {
                            Swal.fire('Deleted!', response.message, 'success');
                            loadConfirmedCards(confirmedCardsPage);
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete confirmed card', 'error');
                    });
                }
            });
        }

        function exportConfirmedCards() {
            Swal.fire({
                title: 'Export Confirmed Cards',
                html: '<p>Export functionality to be implemented...</p>',
                icon: 'info'
            });
        }

        function getStatusClass(status) {
            const statusClasses = {
                'pending': 'pending',
                'confirmed': 'confirmed',
                'active': 'confirmed',
                'completed': 'used',
                'cancelled': 'deleted'
            };
            return statusClasses[status] || 'pending';
        }

        // Add Card Modal Functions
        function openAddCardModal() {
            Swal.fire({
                title: 'Add New Card',
                html: `
                    <form id="addCardForm">
                        <div class="mb-3">
                            <label class="form-label">Game (Optional)</label>
                            <select id="cardGame" class="form-select">
                                <option value="">Auto-select Game</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Round (Optional)</label>
                            <select id="cardRound" class="form-select">
                                <option value="">Auto-select Round</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Selected Number (Optional)</label>
                            <input type="number" id="cardSelectedNumber" class="form-control" min="1" max="75" placeholder="Enter number 1-75">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">User (Optional)</label>
                            <select id="cardUser" class="form-select">
                                <option value="">No User (System Card)</option>
                            </select>
                        </div>
                    </form>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Generate Card',
                confirmButtonColor: '#28a745',
                preConfirm: () => {
                    const gameId = document.getElementById('cardGame').value || 1;
                    const roundId = document.getElementById('cardRound').value || 1;
                    const selectedNumber = document.getElementById('cardSelectedNumber').value;
                    const userId = document.getElementById('cardUser').value || 1;

                    // No validation required - all fields are optional
                    return { gameId, roundId, selectedNumber, userId };
                },
                didOpen: () => {
                    loadGamesForCard();
                    loadUsersForCard();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    createCard(result.value);
                }
            });
        }

        function openAddBatchModal() {
            Swal.fire({
                title: 'Add Cards in Batch',
                html: `
                    <form id="addBatchForm">
                        <div class="mb-3">
                            <label class="form-label">Game (Optional)</label>
                            <select id="batchGame" class="form-select">
                                <option value="">Auto-select Game</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Round (Optional)</label>
                            <select id="batchRound" class="form-select">
                                <option value="">Auto-select Round</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Number of Cards</label>
                            <input type="number" id="batchCount" class="form-control" min="1" max="100" value="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Or Upload File</label>
                            <input type="file" id="batchFile" class="form-control" accept=".csv,.txt,.json">
                            <small class="text-muted">Upload CSV, TXT, or JSON file with card data</small>
                        </div>
                    </form>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Generate Cards',
                confirmButtonColor: '#17a2b8',
                preConfirm: () => {
                    const gameId = document.getElementById('batchGame').value || 1;
                    const roundId = document.getElementById('batchRound').value || 1;
                    const count = document.getElementById('batchCount').value;
                    const file = document.getElementById('batchFile').files[0];

                    if (!count && !file) {
                        Swal.showValidationMessage('Please enter count or upload file');
                        return false;
                    }

                    return { gameId, roundId, count, file };
                },
                didOpen: () => {
                    loadGamesForBatch();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    if (result.value.file) {
                        processBatchFile(result.value);
                    } else {
                        createBatchCards(result.value);
                    }
                }
            });
        }

        function loadGamesForCard() {
            fetch('cards.php?action=get_games')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const gameSelect = document.getElementById('cardGame');
                        gameSelect.innerHTML = '<option value="">Auto-select Game</option>';
                        data.games.forEach(game => {
                            gameSelect.innerHTML += `<option value="${game.id}">${game.name}</option>`;
                        });
                        
                        gameSelect.addEventListener('change', () => {
                            loadRoundsForCard(gameSelect.value);
                        });
                    }
                });
        }

        function loadGamesForBatch() {
            fetch('cards.php?action=get_games')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const gameSelect = document.getElementById('batchGame');
                        gameSelect.innerHTML = '<option value="">Auto-select Game</option>';
                        data.games.forEach(game => {
                            gameSelect.innerHTML += `<option value="${game.id}">${game.name}</option>`;
                        });
                        
                        gameSelect.addEventListener('change', () => {
                            loadRoundsForBatch(gameSelect.value);
                        });
                    }
                });
        }

        function loadRoundsForCard(gameId) {
            if (!gameId) return;
            
            fetch(`cards.php?action=get_game_rounds&game_id=${gameId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const roundSelect = document.getElementById('cardRound');
                        roundSelect.innerHTML = '<option value="">Auto-select Round</option>';
                        data.rounds.forEach(round => {
                            roundSelect.innerHTML += `<option value="${round.id}">Round ${round.round_number} (${round.status})</option>`;
                        });
                    }
                });
        }

        function loadRoundsForBatch(gameId) {
            if (!gameId) return;
            
            fetch(`cards.php?action=get_game_rounds&game_id=${gameId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const roundSelect = document.getElementById('batchRound');
                        roundSelect.innerHTML = '<option value="">Auto-select Round</option>';
                        data.rounds.forEach(round => {
                            roundSelect.innerHTML += `<option value="${round.id}">Round ${round.round_number} (${round.status})</option>`;
                        });
                    }
                });
        }

        function loadUsersForCard() {
            // Load users for card assignment
            const userSelect = document.getElementById('cardUser');
            userSelect.innerHTML = '<option value="">No User (System Card)</option>';
            // Add some default users or fetch from database
            userSelect.innerHTML += '<option value="1">Admin</option>';
            userSelect.innerHTML += '<option value="2">Alice</option>';
            userSelect.innerHTML += '<option value="3">Bob</option>';
            userSelect.innerHTML += '<option value="4">Cherean12</option>';
        }

        function createCard(cardData) {
            console.log('Creating card with data:', cardData);
            
            const formData = new FormData();
            formData.append('action', 'create_card');
            formData.append('game_id', cardData.gameId);
            formData.append('round_id', cardData.roundId);
            formData.append('user_id', cardData.userId);
            formData.append('selected_number', cardData.selectedNumber || '');

            fetch('cards.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                // Get the response as text first to debug JSON issues
                return response.text();
            })
            .then(text => {
                console.log('Raw response text:', text);
                
                // Try to parse JSON
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed JSON data:', data);
                    
                    if (data.success) {
                        Swal.fire('Success!', data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        Swal.fire('Error', data.message + (data.debug ? ' Debug: ' + JSON.stringify(data.debug) : ''), 'error');
                    }
                } catch (jsonError) {
                    console.error('JSON parsing error:', jsonError);
                    console.error('Response text that failed to parse:', text);
                    
                    // Show the raw response for debugging
                    Swal.fire('JSON Error', 'Failed to parse server response. Raw response: ' + text.substring(0, 200) + '...', 'error');
                }
            })
            .catch(error => {
                console.error('Network error:', error);
                Swal.fire('Error', 'Failed to create card: ' + error.message, 'error');
            });
        }

        function createBatchCards(batchData) {
            const formData = new FormData();
            formData.append('action', 'create_cards_batch');
            formData.append('game_id', batchData.gameId);
            formData.append('round_id', batchData.roundId);
            formData.append('count', batchData.count);

            fetch('cards.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to create batch cards', 'error');
            });
        }

        function processBatchFile(batchData) {
            const file = batchData.file;
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const content = e.target.result;
                // Process file content based on type
                Swal.fire({
                    title: 'File Processed',
                    html: `<p>File "${file.name}" processed successfully.</p><p>File upload functionality will be implemented in the next step.</p>`,
                    icon: 'success'
                });
            };
            
            reader.readAsText(file);
        }

        function refreshCards() {
            location.reload();
        }

        function refreshStatistics() {
            const iframe = document.querySelector('#statisticsContent iframe');
            iframe.src = iframe.src; // Force reload
        }

        // Multi-select functions
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.card-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }

        function getSelectedCards() {
            const checkboxes = document.querySelectorAll('.card-checkbox:checked');
            return Array.from(checkboxes).map(cb => parseInt(cb.value));
        }

        function markSelectedAsWinner() {
            const selectedCards = getSelectedCards();
            
            if (selectedCards.length === 0) {
                Swal.fire('Warning', 'Please select at least one card', 'warning');
                return;
            }
            
            Swal.fire({
                title: 'Mark as Winner',
                text: `Mark ${selectedCards.length} card(s) as winner?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark as winner',
                confirmButtonColor: '#28a745'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'mark_multiple_winner');
                    selectedCards.forEach(cardId => {
                        formData.append('card_ids[]', cardId);
                    });
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        function markSelectedAsLoser() {
            const selectedCards = getSelectedCards();
            
            if (selectedCards.length === 0) {
                Swal.fire('Warning', 'Please select at least one card', 'warning');
                return;
            }
            
            Swal.fire({
                title: 'Mark as Loser',
                text: `Mark ${selectedCards.length} card(s) as lost?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark as loser',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'mark_multiple_loser');
                    selectedCards.forEach(cardId => {
                        formData.append('card_ids[]', cardId);
                    });
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        function deleteSelected() {
            const selectedCards = getSelectedCards();
            
            if (selectedCards.length === 0) {
                Swal.fire('Warning', 'Please select at least one card', 'warning');
                return;
            }
            
            Swal.fire({
                title: 'Delete Cards',
                text: `Delete ${selectedCards.length} card(s)? This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete them',
                confirmButtonColor: '#dc3545'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_multiple');
                    selectedCards.forEach(cardId => {
                        formData.append('card_ids[]', cardId);
                    });
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
