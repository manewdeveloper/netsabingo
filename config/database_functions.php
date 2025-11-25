<?php
require_once __DIR__ . '/database.php';

/**
 * Comprehensive Database Functions for NetSA Bingo
 * Includes all CRUD operations for major tables with SweetAlert integration
 */

// ============================================================================
// GAMES TABLE FUNCTIONS
// ============================================================================

/**
 * Get all games with pagination and filtering
 */
function getAllGamesWithDetails(int $page = 1, int $limit = 20, string $status = 'all', string $search = ''): array {
    $conn = getConnection();
    $games = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT g.*, u.username as creator_name,
                   COUNT(gp.id) as current_players,
                   (SELECT COUNT(*) FROM cards WHERE game_id = g.id) as total_cards
            FROM games g 
            LEFT JOIN users u ON g.created_by_user_id = u.id 
            LEFT JOIN game_players gp ON g.id = gp.game_id AND gp.status = 'active'
        ";
        
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " WHERE g.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= $status === 'all' ? " WHERE" : " AND";
            $sql .= " (g.name LIKE ? OR u.username LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $sql .= " GROUP BY g.id ORDER BY g.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $games[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all games with details error: " . $e->getMessage());
    }
    
    return $games;
}

/**
 * Get game statistics for dashboard
 */
function getGameStatistics(): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total games
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM games");
        $stmt->execute();
        $stats['total_games'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM games WHERE status = 'playing'");
        $stmt->execute();
        $stats['active_games'] = $stmt->get_result()->fetch_assoc()['active'];
        
        // Completed games today
        $stmt = $conn->prepare("SELECT COUNT(*) as completed_today FROM games WHERE status = 'none' AND DATE(completed_at) = CURDATE()");
        $stmt->execute();
        $stats['completed_today'] = $stmt->get_result()->fetch_assoc()['completed_today'];
        
        // Total players in all games
        $stmt = $conn->prepare("SELECT COUNT(*) as total_players FROM game_players WHERE status = 'active'");
        $stmt->execute();
        $stats['total_players'] = $stmt->get_result()->fetch_assoc()['total_players'];
        
    } catch (Exception $e) {
        error_log("Get game statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Create new game with validation (enhanced version)
 */
function createGameEnhanced(array $gameData): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Validate required fields
        $required = ['name', 'ticket_price', 'max_players'];
        foreach ($required as $field) {
            if (empty($gameData[$field])) {
                return ['success' => false, 'message' => "Missing required field: $field"];
            }
        }
        
        // Use the original createGame function
        $gameId = createGame($gameData);
        
        if ($gameId) {
            // Log activity
            logActivity('game', 'info', "Created new game: {$gameData['name']}", ['game_id' => $gameId]);
            $conn->commit();
            return ['success' => true, 'game_id' => $gameId, 'message' => 'Game created successfully'];
        } else {
            throw new Exception('Failed to create game');
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Create game error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create game: ' . $e->getMessage()];
    }
}

/**
 * Update game with comprehensive validation (enhanced version)
 */
function updateGameEnhanced(int $gameId, array $gameData): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Check if game exists
        if (!getGameById($gameId)) {
            return ['success' => false, 'message' => 'Game not found'];
        }
        
        // Build dynamic update query
        $updateFields = [];
        $params = [];
        $types = '';
        
        $allowedFields = ['name', 'ticket_price', 'max_players', 'status'];
        foreach ($allowedFields as $field) {
            if (isset($gameData[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $gameData[$field];
                $types .= is_numeric($gameData[$field]) ? 'd' : 's';
            }
        }
        
        if (empty($updateFields)) {
            return ['success' => false, 'message' => 'No valid fields to update'];
        }
        
        $params[] = $gameId;
        $types .= 'i';
        
        $sql = "UPDATE games SET " . implode(', ', $updateFields) . ", updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        // Log activity
        logActivity('game', 'info', "Updated game ID: $gameId", ['game_id' => $gameId, 'fields' => array_keys($gameData)]);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Game updated successfully'];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update game error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update game: ' . $e->getMessage()];
    }
}

/**
 * Delete game with cascade operations (enhanced version)
 */
function deleteGameEnhanced(int $gameId): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Check if game exists
        $game = getGameById($gameId);
        if (!$game) {
            return ['success' => false, 'message' => 'Game not found'];
        }
        
        // Check if game has active players
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM game_players WHERE game_id = ? AND status = 'active'");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $activePlayers = $stmt->get_result()->fetch_assoc()['count'];
        
        if ($activePlayers > 0) {
            return ['success' => false, 'message' => 'Cannot delete game with active players'];
        }
        
        // Delete related records
        $tables = ['game_timers', 'game_states', 'game_players', 'cards', 'game_history'];
        foreach ($tables as $table) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE game_id = ?");
            $stmt->bind_param("i", $gameId);
            $stmt->execute();
        }
        
        // Delete game
        $stmt = $conn->prepare("DELETE FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        
        // Log activity
        logActivity('game', 'warning', "Deleted game: {$game['name']}", ['game_id' => $gameId]);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Game deleted successfully'];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Delete game error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete game: ' . $e->getMessage()];
    }
}

// ============================================================================
// USERS TABLE FUNCTIONS
// ============================================================================

/**
 * Get all users with comprehensive details
 */
function getAllUsersWithDetails(int $page = 1, int $limit = 20, string $role = 'all', string $search = ''): array {
    $conn = getConnection();
    $users = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT u.*, 
                   COALESCE(w.balance, 0) as wallet_balance,
                   COUNT(DISTINCT g.id) as games_played,
                   COUNT(DISTINCT c.id) as cards_owned
            FROM users u 
            LEFT JOIN wallets w ON u.id = w.user_id
            LEFT JOIN game_players gp ON u.id = gp.user_id
            LEFT JOIN games g ON gp.game_id = g.id
            LEFT JOIN cards c ON u.id = c.user_id
        ";
        
        $params = [];
        $types = '';
        
        if ($role !== 'all') {
            $sql .= " WHERE u.role = ?";
            $params[] = $role;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= $role === 'all' ? " WHERE" : " AND";
            $sql .= " (u.username LIKE ? OR u.email LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ss';
        }
        
        $sql .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all users with details error: " . $e->getMessage());
    }
    
    return $users;
}

/**
 * Get user statistics
 */
function getUserStatistics(): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $stats['total_users'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Active users today
        $stmt = $conn->prepare("SELECT COUNT(*) as active_today FROM users WHERE DATE(last_login) = CURDATE()");
        $stmt->execute();
        $stats['active_today'] = $stmt->get_result()->fetch_assoc()['active_today'];
        
        // New users this week
        $stmt = $conn->prepare("SELECT COUNT(*) as new_week FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stmt->execute();
        $stats['new_this_week'] = $stmt->get_result()->fetch_assoc()['new_week'];
        
        // Total wallet balance
        $stmt = $conn->prepare("SELECT COALESCE(SUM(balance), 0) as total_balance FROM wallets");
        $stmt->execute();
        $stats['total_wallet_balance'] = $stmt->get_result()->fetch_assoc()['total_balance'];
        
    } catch (Exception $e) {
        error_log("Get user statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Create new user with validation
 */
function createUserEnhanced(array $userData): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Validate required fields
        $required = ['username', 'email', 'password', 'role'];
        foreach ($required as $field) {
            if (empty($userData[$field])) {
                return ['success' => false, 'message' => "Missing required field: $field"];
            }
        }
        
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $userData['username'], $userData['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password, role, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssss", $userData['username'], $userData['email'], $hashedPassword, $userData['role']);
        $stmt->execute();
        
        $userId = $conn->insert_id;
        
        // Create wallet for user
        $stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, created_at) VALUES (?, 0, NOW())");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Process referral if referral code was provided
        $referralProcessed = false;
        if (!empty($userData['referral_code'])) {
            require_once __DIR__ . '/referral_helper.php';
            $referralProcessed = processUserReferral($userId, $userData['referral_code']);
        }
        
        // Auto-generate referral code for the new user
        require_once __DIR__ . '/referral_helper.php';
        $newReferralCode = generateAndAssignReferralCode($userId);
        
        // Log activity
        logActivity('admin', 'info', "Created new user: {$userData['username']}", ['user_id' => $userId]);
        
        $conn->commit();
        
        $response = [
            'success' => true, 
            'user_id' => $userId, 
            'message' => 'User created successfully',
            'referral_code' => $newReferralCode
        ];
        
        if ($referralProcessed) {
            $response['referral_processed'] = true;
            $response['message'] .= ' and referral processed';
        }
        
        return $response;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Create user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create user: ' . $e->getMessage()];
    }
}

// ============================================================================
// CARDS TABLE FUNCTIONS
// ============================================================================

/**
 * Get all cards with game and user details
 */
function getAllCardsWithDetails(int $page = 1, int $limit = 20, string $status = 'all', int $gameId = 0): array {
    $conn = getConnection();
    $cards = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT c.*, g.name as game_name, u.username as user_name,
                   gr.round_number, gr.status as round_status
            FROM cards c
            LEFT JOIN games g ON c.game_id = g.id
            LEFT JOIN users u ON c.user_id = u.id
            LEFT JOIN game_rounds gr ON c.round_id = gr.id
        ";
        
        $params = [];
        $types = '';
        
        $whereConditions = [];
        if ($status !== 'all') {
            $whereConditions[] = "c.is_winner = ?";
            $params[] = $status === 'winner' ? 1 : 0;
            $types .= 'i';
        }
        
        if ($gameId > 0) {
            $whereConditions[] = "c.game_id = ?";
            $params[] = $gameId;
            $types .= 'i';
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all cards with details error: " . $e->getMessage());
    }
    
    return $cards;
}

/**
 * Get card statistics
 */
function getCardStatisticsEnhanced(): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total cards
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cards");
        $stmt->execute();
        $stats['total_cards'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Winner cards
        $stmt = $conn->prepare("SELECT COUNT(*) as winners FROM cards WHERE is_winner = 1");
        $stmt->execute();
        $stats['winner_cards'] = $stmt->get_result()->fetch_assoc()['winners'];
        
        // Cards today
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM cards WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $stats['cards_today'] = $stmt->get_result()->fetch_assoc()['today'];
        
        // Active cards in ongoing games
        $stmt = $conn->prepare("
            SELECT COUNT(*) as active FROM cards c
            JOIN games g ON c.game_id = g.id
            WHERE g.status = 'playing' AND c.is_winner = 0 AND c.is_lost = 0
        ");
        $stmt->execute();
        $stats['active_cards'] = $stmt->get_result()->fetch_assoc()['active'];
        
    } catch (Exception $e) {
        error_log("Get card statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

// ============================================================================
// TRANSACTIONS TABLE FUNCTIONS
// ============================================================================

/**
 * Get all transactions with user details
 */
function getAllTransactionsWithDetails(int $page = 1, int $limit = 20, string $type = 'all', string $search = ''): array {
    $conn = getConnection();
    $transactions = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT t.*, u.username as user_name, u.email as user_email
            FROM transactions t
            LEFT JOIN users u ON t.user_id = u.id
        ";
        
        $params = [];
        $types = '';
        
        if ($type !== 'all') {
            $sql .= " WHERE t.type = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= $type === 'all' ? " WHERE" : " AND";
            $sql .= " (u.username LIKE ? OR u.email LIKE ? OR t.description LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all transactions with details error: " . $e->getMessage());
    }
    
    return $transactions;
}

/**
 * Create transaction with validation
 */
function createTransaction(array $transactionData): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Validate required fields
        $required = ['user_id', 'type', 'amount', 'description'];
        foreach ($required as $field) {
            if (!isset($transactionData[$field]) || $transactionData[$field] === '') {
                return ['success' => false, 'message' => "Missing required field: $field"];
            }
        }
        
        // Check if user exists
        if (!getUserById($transactionData['user_id'])) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Insert transaction
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, type, amount, description, status, created_at)
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->bind_param("isds", 
            $transactionData['user_id'], 
            $transactionData['type'], 
            $transactionData['amount'], 
            $transactionData['description']
        );
        $stmt->execute();
        
        $transactionId = $conn->insert_id;
        
        // Update wallet balance if applicable
        if (in_array($transactionData['type'], ['deposit', 'win', 'refund'])) {
            $stmt = $conn->prepare("
                UPDATE wallets SET balance = balance + ? WHERE user_id = ?
            ");
            $stmt->bind_param("di", $transactionData['amount'], $transactionData['user_id']);
            $stmt->execute();
        } elseif (in_array($transactionData['type'], ['withdraw', 'purchase'])) {
            $stmt = $conn->prepare("
                UPDATE wallets SET balance = balance - ? WHERE user_id = ? AND balance >= ?
            ");
            $stmt->bind_param("did", $transactionData['amount'], $transactionData['user_id'], $transactionData['amount']);
            $stmt->execute();
            
            if ($stmt->affected_rows === 0) {
                throw new Exception('Insufficient wallet balance');
            }
        }
        
        // Log activity
        logActivity('admin', 'info', "Created transaction: {$transactionData['type']} for user {$transactionData['user_id']}", 
            ['transaction_id' => $transactionId, 'user_id' => $transactionData['user_id']]
        );
        
        $conn->commit();
        return ['success' => true, 'transaction_id' => $transactionId, 'message' => 'Transaction created successfully'];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Create transaction error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create transaction: ' . $e->getMessage()];
    }
}

// ============================================================================
// WALLET FUNCTIONS
// ============================================================================

/**
 * Get wallet details with user information
 */
function getWalletDetails(int $userId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT w.*, u.username, u.email
            FROM wallets w
            LEFT JOIN users u ON w.user_id = u.id
            WHERE w.user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get wallet details error: " . $e->getMessage());
        return null;
    }
}

/**
 * Update wallet balance
 */
function updateWalletBalance(int $userId, float $amount, string $type): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Check if wallet exists
        $wallet = getWalletDetails($userId);
        if (!$wallet) {
            return ['success' => false, 'message' => 'Wallet not found'];
        }
        
        // Update balance based on type
        if ($type === 'add') {
            $newBalance = $wallet['balance'] + $amount;
            $operation = 'added';
        } elseif ($type === 'subtract') {
            if ($wallet['balance'] < $amount) {
                return ['success' => false, 'message' => 'Insufficient balance'];
            }
            $newBalance = $wallet['balance'] - $amount;
            $operation = 'subtracted';
        } else {
            return ['success' => false, 'message' => 'Invalid operation type'];
        }
        
        $stmt = $conn->prepare("UPDATE wallets SET balance = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("di", $newBalance, $userId);
        $stmt->execute();
        
        // Create transaction record
        $transactionData = [
            'user_id' => $userId,
            'type' => $type === 'add' ? 'deposit' : 'withdraw',
            'amount' => $amount,
            'description' => "Balance $operation by admin"
        ];
        createTransaction($transactionData);
        
        // Log activity
        logActivity('admin', 'info', "Updated wallet balance for user $userId: $operation $amount", 
            ['user_id' => $userId, 'amount' => $amount, 'type' => $type]
        );
        
        $conn->commit();
        return ['success' => true, 'new_balance' => $newBalance, 'message' => 'Wallet balance updated successfully'];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update wallet balance error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update wallet balance: ' . $e->getMessage()];
    }
}

// ============================================================================
// ACTIVITY LOGGING
// ============================================================================

/**
 * Log activity for audit trail
 */
function logActivity(string $scope, string $level, string $message, array $meta = []): bool {
    $conn = getConnection();
    
    try {
        $metaJson = !empty($meta) ? json_encode($meta) : null;
        $actorId = $_SESSION['user_id'] ?? null;
        
        $stmt = $conn->prepare("
            INSERT INTO activity_log (actor_user_id, scope, level, message, meta_json, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("issss", $actorId, $scope, $level, $message, $metaJson);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get activity log with filtering
 */
function getActivityLog(int $page = 1, int $limit = 50, string $scope = 'all', string $level = 'all'): array {
    $conn = getConnection();
    $activities = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT al.*, u.username as actor_name
            FROM activity_log al
            LEFT JOIN users u ON al.actor_user_id = u.id
        ";
        
        $params = [];
        $types = '';
        
        $whereConditions = [];
        if ($scope !== 'all') {
            $whereConditions[] = "al.scope = ?";
            $params[] = $scope;
            $types .= 's';
        }
        
        if ($level !== 'all') {
            $whereConditions[] = "al.level = ?";
            $params[] = $level;
            $types .= 's';
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get activity log error: " . $e->getMessage());
    }
    
    return $activities;
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Get count for pagination
 */
function getTableCount(string $table, string $whereCondition = '', array $params = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM $table";
        if (!empty($whereCondition)) {
            $sql .= " WHERE $whereCondition";
        }
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get table count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Export data to CSV
 */
function exportToCSV(string $filename, array $headers, array $data): void {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, $headers);
    
    // Add data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

/**
 * Generate unique serial number
 */
function generateSerial(string $prefix = 'NSB'): string {
    return $prefix . strtoupper(uniqid()) . time();
}

/**
 * Get date range filter
 */
function getDateRangeFilter(string $range): array {
    $now = new DateTime();
    
    switch ($range) {
        case 'today':
            $start = $now->format('Y-m-d 00:00:00');
            $end = $now->format('Y-m-d 23:59:59');
            break;
        case 'week':
            $start = $now->modify('-7 days')->format('Y-m-d 00:00:00');
            $end = $now->format('Y-m-d 23:59:59');
            break;
        case 'month':
            $start = $now->modify('-30 days')->format('Y-m-d 00:00:00');
            $end = $now->format('Y-m-d 23:59:59');
            break;
        default:
            $start = $now->format('Y-m-d 00:00:00');
            $end = $now->format('Y-m-d 23:59:59');
    }
    
    return ['start' => $start, 'end' => $end];
}
?>
