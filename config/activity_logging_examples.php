<?php
// Example Usage of Enhanced User Activity Tracking System
// This file demonstrates how to log various types of user activities

require_once __DIR__ . '/config/enhanced_activity_functions.php';

// Example 1: User Login
function logUserLogin($userId, $success = true, $errorMessage = null) {
    $options = [
        'scope' => 'system',
        'success' => $success,
        'error_message' => $errorMessage
    ];
    
    $activityType = $success ? 'login' : 'failed_login';
    $description = $success ? 'User logged in successfully' : 'User login failed';
    
    if (!$success && $errorMessage) {
        $description .= ': ' . $errorMessage;
    }
    
    $metaData = [
        'login_method' => 'password',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 2: Financial Transaction
function logFinancialTransaction($userId, $transactionType, $amount, $transactionId, $success = true) {
    $options = [
        'scope' => 'financial',
        'success' => $success,
        'amount' => $amount,
        'reference_id' => $transactionId,
        'transaction_id' => $transactionId
    ];
    
    $activityType = $transactionType; // e.g., 'deposit', 'withdrawal', 'payment_initiate'
    $description = ucfirst($transactionType) . ' transaction of ' . formatCurrency($amount);
    
    if (!$success) {
        $description .= ' (failed)';
    }
    
    $metaData = [
        'transaction_type' => $transactionType,
        'amount' => $amount,
        'currency' => 'ETB',
        'transaction_id' => $transactionId,
        'payment_method' => 'telebirr' // or other payment method
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 3: Game Activity
function logGameActivity($userId, $gameAction, $gameId, $cardId = null, $amount = null) {
    $options = [
        'scope' => 'game',
        'game_id' => $gameId,
        'card_id' => $cardId
    ];
    
    if ($amount !== null) {
        $options['amount'] = $amount;
    }
    
    $activityType = $gameAction; // e.g., 'game_join', 'card_purchase', 'card_select'
    $description = 'User ' . str_replace('_', ' ', $gameAction);
    
    if ($gameId) {
        $description .= ' in game #' . $gameId;
    }
    
    if ($amount !== null) {
        $description .= ' for ' . formatCurrency($amount);
    }
    
    $metaData = [
        'game_action' => $gameAction,
        'game_id' => $gameId,
        'card_id' => $cardId
    ];
    
    if ($amount !== null) {
        $metaData['amount'] = $amount;
    }
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 4: Security Events
function logSecurityEvent($userId, $securityAction, $details = []) {
    $options = [
        'scope' => 'security',
        'success' => $details['success'] ?? true,
        'error_message' => $details['error_message'] ?? null
    ];
    
    $activityType = $securityAction; // e.g., 'password_change', 'account_locked', 'suspicious_activity'
    $description = 'Security event: ' . str_replace('_', ' ', $securityAction);
    
    $metaData = array_merge([
        'security_action' => $securityAction,
        'timestamp' => date('Y-m-d H:i:s'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ], $details);
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 5: Admin Actions
function logAdminAction($adminId, $action, $targetUserId = null, $details = []) {
    $options = [
        'scope' => 'admin',
        'success' => $details['success'] ?? true
    ];
    
    $activityType = 'admin_' . $action;
    $description = 'Admin performed action: ' . $action;
    
    if ($targetUserId) {
        $description .= ' on user #' . $targetUserId;
    }
    
    $metaData = array_merge([
        'admin_action' => $action,
        'target_user_id' => $targetUserId,
        'admin_id' => $adminId
    ], $details);
    
    return logUserActivity($adminId, $activityType, $description, $metaData, $options);
}

// Example 6: Profile Updates
function logProfileUpdate($userId, $fieldsUpdated) {
    $options = [
        'scope' => 'system'
    ];
    
    $activityType = 'profile_update';
    $description = 'User updated profile: ' . implode(', ', $fieldsUpdated);
    
    $metaData = [
        'fields_updated' => $fieldsUpdated,
        'update_count' => count($fieldsUpdated)
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 7: Account Creation
function logAccountCreation($userId, $registrationMethod = 'email') {
    $options = [
        'scope' => 'system'
    ];
    
    $activityType = 'register';
    $description = 'New user account created via ' . $registrationMethod;
    
    $metaData = [
        'registration_method' => $registrationMethod,
        'user_id' => $userId
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 8: Password Reset
function logPasswordReset($userId, $resetMethod = 'email') {
    $options = [
        'scope' => 'security'
    ];
    
    $activityType = 'password_reset';
    $description = 'Password reset requested via ' . $resetMethod;
    
    $metaData = [
        'reset_method' => $resetMethod,
        'user_id' => $userId
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 9: Suspicious Activity Detection
function logSuspiciousActivity($userId, $suspiciousType, $riskFactors = []) {
    $options = [
        'scope' => 'security',
        'success' => false // Suspicious activities are marked as unsuccessful
    ];
    
    $activityType = 'suspicious_activity';
    $description = 'Suspicious activity detected: ' . $suspiciousType;
    
    $metaData = array_merge([
        'suspicious_type' => $suspiciousType,
        'risk_factors' => $riskFactors,
        'detection_time' => date('Y-m-d H:i:s')
    ], $riskFactors);
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example 10: API Access
function logApiAccess($userId, $endpoint, $method, $success = true, $responseCode = 200) {
    $options = [
        'scope' => 'system',
        'success' => $success,
        'error_message' => $success ? null : 'HTTP ' . $responseCode
    ];
    
    $activityType = 'api_access';
    $description = 'API ' . $method . ' access to ' . $endpoint;
    
    if (!$success) {
        $description .= ' (failed)';
    }
    
    $metaData = [
        'endpoint' => $endpoint,
        'method' => $method,
        'response_code' => $responseCode,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    ];
    
    return logUserActivity($userId, $activityType, $description, $metaData, $options);
}

// Example usage in actual application:

// When user logs in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Authenticate user
    $user = authenticateUser($username, $password);
    
    if ($user) {
        // Successful login
        logUserLogin($user['id'], true);
        
        // Log session start
        logUserActivity($user['id'], 'session_start', 'User session started', [
            'login_time' => date('Y-m-d H:i:s'),
            'session_id' => session_id()
        ]);
    } else {
        // Failed login - try to get user ID for logging
        $userRecord = getUserByUsername($username);
        $userId = $userRecord ? $userRecord['id'] : null;
        
        logUserLogin($userId, false, 'Invalid username or password');
    }
}

// When user makes a deposit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit'])) {
    $userId = $_SESSION['user_id'];
    $amount = (float)$_POST['amount'];
    $transactionId = generateTransactionId();
    
    // Process deposit
    $success = processDeposit($userId, $amount, $transactionId);
    
    logFinancialTransaction($userId, 'deposit', $amount, $transactionId, $success);
}

// When user joins a game
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_game'])) {
    $userId = $_SESSION['user_id'];
    $gameId = (int)$_POST['game_id'];
    $cardPrice = getGameCardPrice($gameId);
    
    // Process game join
    $success = processGameJoin($userId, $gameId, $cardPrice);
    
    if ($success) {
        $cardId = generateUserCard($userId, $gameId);
        logGameActivity($userId, 'game_join', $gameId, $cardId, $cardPrice);
    } else {
        logGameActivity($userId, 'game_join_failed', $gameId, null, $cardPrice);
    }
}

// When admin performs an action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action'])) {
    $adminId = $_SESSION['admin_id'];
    $action = $_POST['admin_action'];
    $targetUserId = (int)($_POST['target_user_id'] ?? null);
    
    // Perform admin action
    $success = performAdminAction($adminId, $action, $targetUserId);
    
    logAdminAction($adminId, $action, $targetUserId, [
        'success' => $success,
        'admin_ip' => $_SERVER['REMOTE_ADDR']
    ]);
}

// Detect suspicious patterns automatically
function detectAndLogSuspiciousActivity($userId) {
    // Check for multiple failed logins
    $failedLogins = getRecentFailedLogins($userId);
    if ($failedLogins >= 5) {
        logSuspiciousActivity($userId, 'multiple_failed_logins', [
            'failed_attempts' => $failedLogins,
            'time_window' => '24 hours'
        ]);
    }
    
    // Check for unusual login location
    $currentLocation = getLocationInfo();
    if (isUnusualLocation($userId, $currentLocation)) {
        logSuspiciousActivity($userId, 'unusual_location', [
            'current_location' => $currentLocation,
            'location_change_detected' => true
        ]);
    }
    
    // Check for rapid activity
    $recentActivityCount = getRecentActivityCount($userId, 5); // 5 minutes
    if ($recentActivityCount > 50) {
        logSuspiciousActivity($userId, 'high_frequency_activity', [
            'activity_count' => $recentActivityCount,
            'time_window' => '5 minutes'
        ]);
    }
}

// Call this function periodically or after certain activities
detectAndLogSuspiciousActivity($userId);

// Helper function to format currency
function formatCurrency($amount, $currency = 'ETB') {
    return number_format($amount, 2) . ' ' . $currency;
}

// Example integration points in existing code:

// 1. In login.php - replace current login logging with:
// logUserLogin($user['id'], true);

// 2. In payment processing - replace with:
// logFinancialTransaction($userId, 'payment_initiate', $amount, $transactionId);

// 3. In game creation/joining - replace with:
// logGameActivity($userId, 'game_join', $gameId, $cardId, $cardPrice);

// 4. In admin actions - replace with:
// logAdminAction($adminId, 'user_update', $targetUserId, $details);

// 5. In security events - replace with:
// logSecurityEvent($userId, 'password_change', $details);

// This comprehensive system provides:
// - Detailed activity tracking with context
// - Risk assessment and scoring
// - Suspicious pattern detection
// - Location and device tracking
// - Session management
// - Alert generation for high-risk activities
// - Comprehensive reporting capabilities
// - Real-time monitoring dashboard

?>
