<?php
require_once __DIR__ . '/../../config/database_functions.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userData = [
        'username' => $_POST['username'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? '',
        'role' => $_POST['role'] ?? ''
    ];
    
    $result = createUserEnhanced($userData);
    
    // If user creation successful and initial balance provided, update wallet
    if ($result['success'] && isset($_POST['initial_balance']) && floatval($_POST['initial_balance']) > 0) {
        $balanceResult = updateWalletBalance($result['user_id'], floatval($_POST['initial_balance']), 'add');
        if (!$balanceResult['success']) {
            error_log("Failed to set initial wallet balance for user {$result['user_id']}: " . $balanceResult['message']);
        }
    }
    
    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
