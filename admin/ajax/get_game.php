<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $gameId = intval($_GET['id']);
    
    if ($gameId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid game ID']);
    }
    
    $game = getGameById($gameId);
    
    if ($game) {
        jsonResponse(['success' => true, 'game' => $game]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Game not found']);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request']);
}
?>
