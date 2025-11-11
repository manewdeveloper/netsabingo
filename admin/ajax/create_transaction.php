<?php
require_once __DIR__ . '/../../config/database_functions.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transactionData = [
        'user_id' => intval($_POST['user_id'] ?? 0),
        'type' => $_POST['type'] ?? '',
        'amount' => floatval($_POST['amount'] ?? 0),
        'description' => $_POST['description'] ?? ''
    ];
    
    $result = createTransaction($transactionData);
    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
