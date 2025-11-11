<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $cardId = intval($_GET['id']);
    
    if ($cardId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid card ID']);
    }
    
    $card = getCardById($cardId);
    
    if ($card) {
        jsonResponse(['success' => true, 'card' => $card]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Card not found']);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request']);
}

function getCardById(int $cardId): ?array {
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
?>
