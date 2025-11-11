<?php
require_once __DIR__ . '/../../config/database_functions.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = intval($_POST['user_id'] ?? 0);
    $operationType = $_POST['operation_type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $description = $_POST['description'] ?? '';
    
    if ($userId <= 0 || empty($operationType) || $amount <= 0 || empty($description)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }
    
    if (!in_array($operationType, ['add', 'subtract'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid operation type']);
        exit;
    }
    
    $result = updateWalletBalance($userId, $amount, $operationType);
    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
