<?php
require_once __DIR__ . '/../../config/database_functions.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gameData = [
        'name' => $_POST['name'] ?? '',
        'ticket_price' => floatval($_POST['ticket_price'] ?? 0),
        'max_players' => intval($_POST['max_players'] ?? 0),
        'description' => $_POST['description'] ?? ''
    ];
    
    $result = createGameEnhanced($gameData);
    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
