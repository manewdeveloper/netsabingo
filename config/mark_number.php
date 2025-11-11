<?php
// Manual Number Marking System
require_once 'database.php';
require_once 'game_logic.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get POST data
$number = (int)$_POST['number'];
$gameId = (int)$_POST['game_id'];
$userId = (int)$_POST['user_id'];

// Validate input
if ($number < 1 || $number > 75) {
    echo json_encode(['success' => false, 'message' => 'Invalid number']);
    exit();
}

if ($userId !== $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Invalid user']);
    exit();
}

// Mark the number using game logic system
$result = markNumber($gameId, $userId, $number);

echo json_encode($result);
?>
