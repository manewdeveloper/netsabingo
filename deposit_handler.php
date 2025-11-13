<?php
/**
 * Deposit Handler - Integrates with AI Agent for deposit notifications
 * Place this file in your website root
 */

require_once 'config/database.php';
require_once 'config/game_functions.php';
require_once 'config/AIAgent.php';

// Start session for user authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

// Get current user
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid user session']);
    exit;
}

// Handle POST request for deposit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get and validate input data
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $phoneNumber = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_STRING);
    
    // Validate Ethiopian phone number format
    if (!preg_match('/^09\d{8}$/', $phoneNumber)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid Ethiopian phone number format. Use 09XXXXXXXX']);
        exit;
    }
    
    // Validate amount
    if ($amount < 10 || $amount > 10000) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Amount must be between 10 and 10,000 ETB']);
        exit;
    }
    
    try {
        // Initialize AI Agent
        $aiAgent = new AIAgent();
        
        // Process deposit through AI Agent
        $result = $aiAgent->handleDepositRequest(
            $currentUser['id'],
            $amount,
            $phoneNumber
        );
        
        if ($result['success']) {
            // Return success response
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Deposit request submitted successfully! You will receive a notification in Telegram.',
                'notification_id' => $result['notification_id'],
                'transaction_id' => 'NSB_' . strtoupper(uniqid()) . '_' . time()
            ]);
        } else {
            // Return error response
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $result['message'] ?? 'Failed to process deposit request'
            ]);
        }
        
    } catch (Exception $e) {
        // Log error and return generic error message
        error_log("Deposit handler error: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred while processing your deposit. Please try again.'
        ]);
    }
    
} else {
    // Handle GET request - show deposit form or status
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed for deposit processing'
    ]);
}
?>
