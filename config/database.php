<?php
/**
 * Database Configuration for NetSA Bingo
 * 
 * This file handles database connection and provides utility functions
 * for the bingo platform.
 */

declare(strict_types=1);

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Disabled to prevent breaking JSON responses
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1'); // Log errors instead of displaying them

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
// Plesk Production Database Settings
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'bingowebsite');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// Create database connection
function getConnection(): mysqli {
    static $conn = null;
    
    if ($conn === null) {
        try {
            // Initialize mysqli with error reporting
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            
            $conn = @new mysqli(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME,
                DB_PORT
            );
            
            if ($conn->connect_error) {
                $errorCode = $conn->connect_errno;
                $errorMsg = $conn->connect_error;
                
                // Log detailed error information
                error_log("Database connection failed - Code: $errorCode, Message: $errorMsg");
                error_log("Connection details - Host: " . DB_HOST . ", Port: " . DB_PORT . ", Database: " . DB_NAME . ", User: " . DB_USER);
                
                // Handle specific error 2054 (authentication method issue)
                if ($errorCode == 2054) {
                    error_log("ERROR 2054: MySQL authentication method mismatch. The server uses 'caching_sha2_password' but PHP client doesn't support it.");
                    error_log("SOLUTION: Contact your hosting provider to change the MySQL user authentication method to 'mysql_native_password'");
                    error_log("SQL Command: ALTER USER '" . DB_USER . "'@'%' IDENTIFIED WITH mysql_native_password BY 'password';");
                }
                
                throw new Exception("Connection failed: " . $errorMsg . " (Error Code: $errorCode)");
            }
            
            // Set charset
            $conn->set_charset(DB_CHARSET);
            
            // Set connection options to help with MySQL 8+ compatibility
            $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
            
        } catch (Exception $e) {
            // Log error and show user-friendly message
            error_log("Database connection error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            die("Database connection failed. Please try again later.");
        }
    }
    
    return $conn;
}

// Create PDO database connection
function getPDOConnection(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
        } catch (PDOException $e) {
            // Log error and show user-friendly message
            error_log("PDO connection error: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    
    return $pdo;
}

// Initialize database connection
$conn = getConnection();

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    
    static $user = null;
    $userId = $_SESSION['user_id'];
    
    if ($user === null || (isset($user['id']) && $user['id'] != $userId)) {
        $conn = getConnection();
        
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            // Handle both password_hash and password fields for compatibility
            if ($user && isset($user['password_hash'])) {
                $user['password'] = $user['password_hash'];
            } elseif ($user && isset($user['password'])) {
                $user['password_hash'] = $user['password'];
            }
            
        } catch (Exception $e) {
            error_log("Get current user error: " . $e->getMessage());
            return null;
        }
    }
    
    return $user;
}

/**
 * Check if current user is admin
 */
function isAdmin(): bool {
    $user = getCurrentUser();
    return $user && ($user['role'] === 'admin' || $user['is_admin'] == 1);
}

/**
 * Get user wallet information
 */
function getUserWallet(int $userId): ?array {
    static $wallets = [];
    
    if (!isset($wallets[$userId])) {
        $conn = getConnection();
        
        try {
            $stmt = $conn->prepare("SELECT * FROM wallets WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $wallet = $result->fetch_assoc();
            
            if (!$wallet) {
                // Create wallet if it doesn't exist
                $stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, currency) VALUES (?, 0.00, 'ETB')");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                
                // Get the newly created wallet
                $stmt = $conn->prepare("SELECT * FROM wallets WHERE user_id = ?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                $wallet = $result->fetch_assoc();
            }
            
            // Add bonus_balance field if it doesn't exist for compatibility
            if ($wallet && !isset($wallet['bonus_balance'])) {
                $wallet['bonus_balance'] = 0.00;
            }
            
            $wallets[$userId] = $wallet;
            
        } catch (Exception $e) {
            error_log("Get user wallet error: " . $e->getMessage());
            return null;
        }
    }
    
    return $wallets[$userId];
}

/**
 * Format currency amount
 */
function formatCurrency(float $amount, string $currency = 'ETB'): string {
    return number_format($amount, 2) . ' ' . $currency;
}

/**
 * Sanitize user input
 */
function sanitizeInput(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Log user activity
 */
function logUserActivity(int $userId, string $activityType, array $activityData = [], ?int $entityId = null): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO user_activities (user_id, activity_type, entity_type, entity_id, activity_data, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $entityType = $activityData['entity_type'] ?? 'unknown';
        $dataJson = json_encode($activityData);
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt->bind_param("ississs", $userId, $activityType, $entityType, $entityId, $dataJson, $ipAddress, $userAgent);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate secure referral code
 */
function generateReferralCode(): string {
    return substr(strtoupper(bin2hex(random_bytes(8))), 0, 8);
}

/**
 * Validate email format
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic validation)
 */
function isValidPhone(string $phone): bool {
    // Remove all non-numeric characters
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    return strlen($cleanPhone) >= 10 && strlen($cleanPhone) <= 15;
}

/**
 * Hash password securely
 */
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_ARGON2ID);
}

/**
 * Verify password
 */
function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Generate secure token
 */
function generateSecureToken(): string {
    return bin2hex(random_bytes(32));
}

/**
 * Create a new game
 */
function createGame(array $gameData): ?int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO games (
                name, game_type, status, ticket_price, jackpot_amount, 
                timer_seconds, max_players, created_by_user_id, 
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $gameName = $gameData['game_type'] . ' Game #' . time();
        $stmt->bind_param(
            "sssdiiii",
            $gameName,
            $gameData['game_type'],
            $gameData['status'],
            $gameData['ticket_price'],
            $gameData['jackpot_amount'],
            $gameData['timer_seconds'],
            $gameData['max_players'],
            $gameData['created_by_user_id']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        return null;
        
    } catch (Exception $e) {
        error_log("Create game error: " . $e->getMessage());
        return null;
    }
}

/**
 * Update game status
 */
function updateGameStatus(int $gameId, string $status): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE games SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("si", $status, $gameId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update game status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete a game
 */
function deleteGame(int $gameId): bool {
    $conn = getConnection();

    try {
        // Start transaction
        $conn->begin_transaction();

        // Delete related records in order to avoid foreign key constraint violations
        // Order matters: delete from tables that reference other tables first

        // Delete user timer sessions (references game_id)
        $stmt = $conn->prepare("DELETE FROM user_timer_sessions WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game timers (references game_id)
        $stmt = $conn->prepare("DELETE FROM game_timers WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game states (references game_id)
        $stmt = $conn->prepare("DELETE FROM game_states WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete card history (references game_id and confirmed_card_id)
        $stmt = $conn->prepare("DELETE FROM card_history WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game history (references game_id and confirmed_card_id)
        $stmt = $conn->prepare("DELETE FROM game_history WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete confirmed cards (references game_id)
        $stmt = $conn->prepare("DELETE FROM confirmed_cards WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete cards (references game_id, round_id)
        $stmt = $conn->prepare("DELETE FROM cards WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game players (references game_id, round_id)
        $stmt = $conn->prepare("DELETE FROM game_players WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game rounds (references game_id) - CASCADE will handle related records
        $stmt = $conn->prepare("DELETE FROM game_rounds WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game statistics (references game_id) - CASCADE will handle this
        $stmt = $conn->prepare("DELETE FROM game_statistics WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete game performance records (references game_id) - CASCADE will handle this
        $stmt = $conn->prepare("DELETE FROM game_performance WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete select_cards (references game_id) - CASCADE will handle this
        $stmt = $conn->prepare("DELETE FROM select_cards WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete winner announcements (references game_id) - CASCADE will handle this
        $stmt = $conn->prepare("DELETE FROM winner_announcements WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Delete related transactions (references game_id)
        $stmt = $conn->prepare("DELETE FROM transactions WHERE game_id = ?");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();

        // Finally, delete the game
        $stmt = $conn->prepare("DELETE FROM games WHERE id = ?");
        $stmt->bind_param("i", $gameId);
        $result = $stmt->execute();

        if ($result) {
            $conn->commit();
            return true;
        } else {
            $conn->rollback();
            return false;
        }

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Delete game error: " . $e->getMessage());
        return false;
    }
}


/**
 * Get all games with pagination
 */
function getAllGames(int $page = 1, int $limit = 20, string $status = 'all'): array {
    $conn = getConnection();
    $games = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT g.*, u.username 
            FROM games g 
            LEFT JOIN users u ON g.created_by_user_id = u.id 
        ";
        
        if ($status !== 'all') {
            $sql .= " WHERE g.status = ?";
        }
        
        $sql .= " ORDER BY g.created_at DESC LIMIT ? OFFSET ?";
        
        // Debug: Log the SQL and parameters
        error_log("getAllGames SQL: " . $sql);
        error_log("getAllGames params: page=$page, limit=$limit, offset=$offset, status=$status");
        
        $stmt = $conn->prepare($sql);
        
        if ($status !== 'all') {
            $stmt->bind_param("sii", $status, $limit, $offset);
        } else {
            $stmt->bind_param("ii", $limit, $offset);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Debug: Log result info
        error_log("getAllGames result count: " . $result->num_rows);
        
        while ($row = $result->fetch_assoc()) {
            $games[] = $row;
            error_log("Found game: " . print_r($row, true));
        }
        
    } catch (Exception $e) {
        error_log("Get all games error: " . $e->getMessage());
    }
    
    return $games;
}

/**
 * Get game by ID
 */
function getGameById(int $gameId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT g.*, u.username as creator_name 
            FROM games g 
            LEFT JOIN users u ON g.created_by_user_id = u.id 
            WHERE g.id = ?
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get game by ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get games count for pagination
 */
function getGamesCount(string $status = 'all'): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM games";
        
        if ($status !== 'all') {
            $sql .= " WHERE status = ?";
        }
        
        $stmt = $conn->prepare($sql);
        
        if ($status !== 'all') {
            $stmt->bind_param("s", $status);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get games count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Update user wallet balance
 */
function updateUserWallet(int $userId, float $amount, string $type = 'credit'): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get current wallet
        $stmt = $conn->prepare("SELECT balance FROM wallets WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $wallet = $result->fetch_assoc();
        
        if (!$wallet) {
            // Create wallet if doesn't exist
            $stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, currency) VALUES (?, 0.00, 'ETB')");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $currentBalance = 0;
        } else {
            $currentBalance = $wallet['balance'];
        }
        
        // Calculate new balance
        $newBalance = ($type === 'credit') ? $currentBalance + $amount : $currentBalance - $amount;
        
        if ($newBalance < 0) {
            $conn->rollback();
            return false; // Insufficient funds
        }
        
        // Update wallet
        $stmt = $conn->prepare("UPDATE wallets SET balance = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("di", $newBalance, $userId);
        $stmt->execute();
        
        // Log transaction (try to insert, but don't fail if it doesn't work)
        try {
            // Map credit/debit to valid transaction types
            // Valid types: 'deposit','withdrawal','purchase_card','prize','fee','refund','adjustment'
            $transactionType = ($type === 'credit') ? 'deposit' : 'purchase_card';
            $description = ($type === 'credit') ? 'Admin credit' : 'Card purchase';
            $referenceCode = ($type === 'credit') ? 'ADMIN-CREDIT-' . time() : 'CARD-PURCHASE-' . time();
            $metaJson = json_encode(['description' => $description, 'balance_before' => $currentBalance, 'balance_after' => $newBalance]);
            $status = 'completed';
            $currency = 'ETB';
            
            // Get wallet_id
            $walletStmt = $conn->prepare("SELECT id FROM wallets WHERE user_id = ?");
            $walletStmt->bind_param("i", $userId);
            $walletStmt->execute();
            $walletResult = $walletStmt->get_result();
            $wallet = $walletResult->fetch_assoc();
            $walletId = $wallet['id'] ?? null;
            
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, wallet_id, type, status, amount, currency, reference_code, meta_json, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("iissssss", $userId, $walletId, $transactionType, $status, $amount, $currency, $referenceCode, $metaJson);
            $stmt->execute();
        } catch (Exception $e) {
            // Log transaction error but don't fail the wallet update
            error_log("Transaction logging error (wallet update still succeeded): " . $e->getMessage());
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update wallet error: " . $e->getMessage());
        return false;
    }
}

/**
 * Ban/Unban user
 */
function banUser(int $userId, bool $ban = true): bool {
    $conn = getConnection();
    
    try {
        $isBanned = $ban ? 1 : 0;
        $isActive = $ban ? 0 : 1;
        
        $stmt = $conn->prepare("UPDATE users SET is_banned = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("iii", $isBanned, $isActive, $userId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Ban user error: " . $e->getMessage());
        return false;
    }
}

/**
 * Reset user password
 */
function resetUserPassword(int $userId, string $newPassword = null): string {
    $conn = getConnection();
    
    try {
        // Generate random password if not provided
        if (!$newPassword) {
            $newPassword = substr(strtoupper(bin2hex(random_bytes(4))), 0, 8);
        }
        
        $hashedPassword = hashPassword($newPassword);
        
        $stmt = $conn->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        
        if ($stmt->execute()) {
            return $newPassword;
        }
        
        return '';
        
    } catch (Exception $e) {
        error_log("Reset password error: " . $e->getMessage());
        return '';
    }
}

/**
 * Update user information
 */
function updateUser(int $userId, array $userData): bool {
    $conn = getConnection();
    
    try {
        $allowedFields = ['username', 'email', 'role', 'status'];
        $updates = [];
        $types = '';
        $values = [];
        
        foreach ($userData as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updates[] = "$field = ?";
                $types .= (is_numeric($value) ? 'i' : 's');
                $values[] = $value;
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $types .= 'i';
        $values[] = $userId;
        
        $sql = "UPDATE users SET " . implode(', ', $updates) . ", updated_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update user error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete user (with cleanup)
 */
function deleteUser(int $userId): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Delete user's transactions
        $stmt = $conn->prepare("DELETE FROM transactions WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Delete user's wallet
        $stmt = $conn->prepare("DELETE FROM wallets WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Delete user's games
        $stmt = $conn->prepare("DELETE FROM games WHERE created_by_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Delete user's activities
        $stmt = $conn->prepare("DELETE FROM user_activities WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $result = $stmt->execute();
        
        if ($result) {
            $conn->commit();
            return true;
        } else {
            $conn->rollback();
            return false;
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Delete user error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user statistics
 */
function getUserStats(int $userId): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Basic info
        $stmt = $conn->prepare("SELECT username, email, role, status, created_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user) {
            return [];
        }
        
        $stats['user'] = $user;
        
        // Wallet info
        $stmt = $conn->prepare("SELECT balance, created_at FROM wallets WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $wallet = $result->fetch_assoc();
        $stats['wallet'] = $wallet ?: ['balance' => 0, 'created_at' => $user['created_at']];
        
        // Games played
        $stmt = $conn->prepare("SELECT COUNT(*) as total_games, SUM(ticket_price) as total_staked, SUM(jackpot_amount) as total_won FROM games WHERE created_by_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games'] = $result->fetch_assoc();
        
        // Recent activity
        $stmt = $conn->prepare("SELECT * FROM user_activities WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['recent_activity'] = $result->fetch_all(MYSQLI_ASSOC);
        
        // Transaction summary
        $stmt = $conn->prepare("
            SELECT type, COUNT(*) as count, SUM(amount) as total 
            FROM transactions 
            WHERE user_id = ? 
            GROUP BY type
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['transactions'] = $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get user stats error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Get all users with advanced filtering
 */
function getAllUsersAdvanced(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $users = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT u.id, u.username, u.email, u.role, u.status, u.created_at,
                   COALESCE(w.balance, 0) as balance,
                   (SELECT COUNT(*) FROM game_history WHERE user_id = u.id) as games_played,
                   (SELECT COUNT(*) FROM transactions WHERE user_id = u.id) as transactions_count,
                   u.is_banned, u.is_active
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        // Apply filters
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'banned') {
                $sql .= " AND u.is_banned = 1";
            } elseif ($filters['status'] === 'inactive') {
                $sql .= " AND u.is_active = 0";
            } else {
                $sql .= " AND u.status = ?";
                $params[] = $filters['status'];
                $types .= 's';
            }
        }
        
        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Map database status to display format
            if ($row['is_banned'] == 1) {
                $row['status'] = 'banned';
            } elseif ($row['is_active'] == 0) {
                $row['status'] = 'inactive';
            } else {
                $row['status'] = $row['status'];
            }
            $users[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all users advanced error: " . $e->getMessage());
    }
    
    return $users;
}

/**
 * Get users count for pagination
 */
function getUsersCount(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM users u WHERE 1=1";
        
        $params = [];
        $types = '';
        
        // Apply filters
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'banned') {
                $sql .= " AND u.is_banned = 1";
            } elseif ($filters['status'] === 'inactive') {
                $sql .= " AND u.is_active = 0";
            } else {
                $sql .= " AND u.status = ?";
                $params[] = $filters['status'];
                $types .= 's';
            }
        }
        
        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $types .= 'ss';
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get users count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Generate secure token
 */
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Send JSON response
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get client IP address
 */
function getClientIp(): string {
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Pagination helper
 */
function getPaginationData(int $page, int $limit, int $total): array {
    $totalPages = ceil($total / $limit);
    $offset = ($page - 1) * $limit;
    
    return [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_next' => $page < $totalPages,
        'has_prev' => $page > 1
    ];
}

/**
 * Authenticate user with username and password
 */
function authenticateUser(string $username, string $password): ?array {
    $conn = getConnection();
    
    try {
        // Try to authenticate by phone number (username can be phone)
        // Check both username and phone columns
        $stmt = $conn->prepare("SELECT id, username, email, password_hash, phone, role, password_hash FROM users WHERE phone = ? OR username = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Check if password_hash exists and verify it
            $passwordHash = $user['password_hash'] ?? null;
            
            if ($passwordHash) {
                // Check if password_hash is a temporary format (from Python)
                if (strpos($passwordHash, 'TEMP:') === 0) {
                    // Extract the actual password
                    $actualPassword = substr($passwordHash, 5);
                    if ($actualPassword === $password) {
                        // Re-hash password using PHP's password_hash
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $updateStmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                        $updateStmt->bind_param("si", $newHash, $user['id']);
                        $updateStmt->execute();
                        
                        if (!isset($user['role']) || empty($user['role'])) {
                            $user['role'] = 'player';
                        }
                        unset($user['password_hash']);
                        return $user;
                    }
                } else {
                    // Verify password using PHP's password_verify
                    if (password_verify($password, $passwordHash)) {
                        // Set default role if not exists
                        if (!isset($user['role']) || empty($user['role'])) {
                            $user['role'] = 'player';
                        }
                        // Remove password from returned data
                        unset($user['password_hash']);
                        return $user;
                    }
                }
            } else {
                // If no password_hash, check if password matches (for backward compatibility)
                // This should not happen in production, but handle it gracefully
                if (isset($user['password']) && $user['password'] === $password) {
                    // Re-hash password using PHP's password_hash
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $updateStmt->bind_param("si", $newHash, $user['id']);
                    $updateStmt->execute();
                    
                    if (!isset($user['role']) || empty($user['role'])) {
                        $user['role'] = 'player';
                    }
                    unset($user['password_hash']);
                    return $user;
                }
            }
        }
        
        return null;
    } catch (Exception $e) {
        error_log("Authentication error: " . $e->getMessage());
        return null;
    }
}

/**
 * Normalize phone number for login (Ethiopian format)
 * Handles multiple formats: +251, 251, 09, 9XXXXXXXX
 */
function normalizePhoneForLogin(string $phone): string {
    // Remove any non-digit characters
    $clean_phone = preg_replace('/\D/', '', $phone);
    
    // Handle +251 or 251 country code
    if (substr($clean_phone, 0, 3) === '251') {
        $clean_phone = '0' . substr($clean_phone, 3);
    }
    
    // Ensure it starts with 09
    if (!preg_match('/^09/', $clean_phone)) {
        if (substr($clean_phone, 0, 1) === '9' && strlen($clean_phone) >= 9) {
            $clean_phone = '0' . $clean_phone;
        } elseif (strlen($clean_phone) == 9) {
            $clean_phone = '0' . $clean_phone;
        }
    }
    
    // Return normalized phone if valid (10-11 digits starting with 09), otherwise return original
    return (strlen($clean_phone) >= 10 && preg_match('/^09/', $clean_phone)) ? $clean_phone : $phone;
}

/**
 * Redirect user based on role
 */
function redirectByRole(string $role): void {
    switch ($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'moderator':
            header("Location: moderator/dashboard.php");
            break;
        case 'player':
        default:
            header("Location: home.php");
            break;
    }
    exit();
}

/**
 * Check if user has specific role
 */
function hasRole(string $requiredRole): bool {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user = getCurrentUser();
    return $user && isset($user['role']) && $user['role'] === $requiredRole;
}

/**
 * Check if username already exists
 */
function usernameExists(string $username): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("Username check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if email already exists
 */
function emailExists(string $email): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    } catch (Exception $e) {
        error_log("Email check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log admin activity
 */
function logAdminActivity(int $adminId, string $action, string $description, string $ipAddress): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("INSERT INTO admin_activity_log (admin_id, action, description, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("isss", $adminId, $action, $description, $ipAddress);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Admin activity log error: " . $e->getMessage());
        return false;
    }
}

/**
 * Create new user
 */
function createUser(string $username, string $email, string $password): ?int {
    $conn = getConnection();
    
    try {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate UUID and referral code
        $uuid = generateUUID();
        $referralCode = generateReferralCode();
        
        // Start transaction
        $conn->begin_transaction();
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (uuid, username, email, password_hash, role, status, is_verified, referral_code, created_at) VALUES (?, ?, ?, ?, 'player', 'active', 1, ?, NOW())");
        $stmt->bind_param("sssss", $uuid, $username, $email, $hashedPassword, $referralCode);
        $stmt->execute();
        
        $userId = $conn->insert_id;
        
        // Create wallet for user with initial balance
        $walletStmt = $conn->prepare("INSERT INTO wallets (user_id, currency, balance, created_at) VALUES (?, 'ETB', 0.00, NOW())");
        $walletStmt->bind_param("i", $userId);
        $walletStmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        return $userId;
    } catch (Exception $e) {
        $conn->rollback();
        error_log("User creation error: " . $e->getMessage());
        return null;
    }
}

/**
 * Generate a UUID v4
 */
function generateUUID(): string {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

/**
 * Create a new fee definition
 */
function createFeeDefinition(string $name, string $description = null, string $scope = 'platform', string $calculation = 'percent', float $value = 0.0): ?int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO fee_definitions (name, description, scope, calculation, value, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->bind_param("ssssd", $name, $description, $scope, $calculation, $value);
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        return null;
        
    } catch (Exception $e) {
        error_log("Create fee definition error: " . $e->getMessage());
        return null;
    }
}

/**
 * Update fee definition
 */
function updateFeeDefinition(int $feeId, string $name, string $description = null, string $scope = 'platform', string $calculation = 'percent', float $value = 0.0): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE fee_definitions 
            SET name = ?, description = ?, scope = ?, calculation = ?, value = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("ssssdi", $name, $description, $scope, $calculation, $value, $feeId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update fee definition error: " . $e->getMessage());
        return false;
    }
}

/**
 * Toggle fee status
 */
function toggleFeeStatus(int $feeId, int $isActive): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE fee_definitions 
            SET is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("ii", $isActive, $feeId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Toggle fee status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete fee definition
 */
function deleteFeeDefinition(int $feeId): bool {
    $conn = getConnection();
    
    try {
        // Start transaction to delete related ledger entries first
        $conn->begin_transaction();
        
        // Delete related ledger entries
        $stmt = $conn->prepare("DELETE FROM fee_ledger WHERE fee_id = ?");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        
        // Delete the fee definition
        $stmt = $conn->prepare("DELETE FROM fee_definitions WHERE id = ?");
        $stmt->bind_param("i", $feeId);
        $result = $stmt->execute();
        
        if ($result) {
            $conn->commit();
            return true;
        } else {
            $conn->rollback();
            return false;
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Delete fee definition error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all fee definitions
 */
function getAllFeeDefinitions(): array {
    $conn = getConnection();
    $fees = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM fee_definitions 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $fees[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all fee definitions error: " . $e->getMessage());
    }
    
    return $fees;
}

/**
 * Get fee definition by ID
 */
function getFeeDefinitionById(int $feeId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM fee_definitions WHERE id = ?
        ");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get fee definition by ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get fee ledger summary
 */
function getFeeLedgerSummary(): array {
    $conn = getConnection();
    $summary = [
        'platform_total' => 0,
        'platform_count' => 0,
        'game_total' => 0,
        'game_count' => 0,
        'round_total' => 0,
        'round_count' => 0,
        'recent' => []
    ];
    
    try {
        // Get totals by scope
        $stmt = $conn->prepare("
            SELECT 
                fd.scope,
                SUM(fl.amount) as total,
                COUNT(fl.id) as count
            FROM fee_ledger fl
            JOIN fee_definitions fd ON fl.fee_id = fd.id
            GROUP BY fd.scope
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $scope = $row['scope'];
            $summary[$scope . '_total'] = $row['total'];
            $summary[$scope . '_count'] = $row['count'];
        }
        
        // Get recent transactions
        $stmt = $conn->prepare("
            SELECT 
                fl.*,
                fd.name as fee_name,
                fd.scope
            FROM fee_ledger fl
            JOIN fee_definitions fd ON fl.fee_id = fd.id
            ORDER BY fl.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $summary['recent'] = $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get fee ledger summary error: " . $e->getMessage());
    }
    
    return $summary;
}

/**
 * Get fee statistics
 */
function getFeeStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_collected' => 0,
        'active_fees' => 0,
        'total_fees' => 0,
        'avg_rate' => 0,
        'transaction_count' => 0
    ];
    
    try {
        // Get total collected (last 30 days)
        $stmt = $conn->prepare("
            SELECT COALESCE(SUM(amount), 0) as total
            FROM fee_ledger
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['total_collected'] = $row['total'];
        
        // Get fee counts
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_fees,
                SUM(is_active) as active_fees
            FROM fee_definitions
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['total_fees'] = $row['total_fees'];
        $stats['active_fees'] = $row['active_fees'];
        
        // Get average rate for percentage fees
        $stmt = $conn->prepare("
            SELECT COALESCE(AVG(value), 0) as avg_rate
            FROM fee_definitions
            WHERE calculation = 'percent' AND is_active = 1
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['avg_rate'] = $row['avg_rate'];
        
        // Get transaction count (last 30 days)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count
            FROM fee_ledger
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['transaction_count'] = $row['count'];
        
    } catch (Exception $e) {
        error_log("Get fee statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Add fee to ledger
 */
function addFeeToLedger(int $feeId, float $amount, int $roundId = null, int $transactionId = null): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO fee_ledger (fee_id, round_id, transaction_id, amount, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiid", $feeId, $roundId, $transactionId, $amount);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Add fee to ledger error: " . $e->getMessage());
        return false;
    }
}

/**
 * Calculate and apply fees
 */
function calculateAndApplyFees(float $baseAmount, string $scope = 'platform', int $roundId = null, int $transactionId = null): float {
    $conn = getConnection();
    $totalFees = 0;
    
    try {
        // Get active fees for the scope
        $stmt = $conn->prepare("
            SELECT * FROM fee_definitions 
            WHERE scope = ? AND is_active = 1
        ");
        $stmt->bind_param("s", $scope);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($fee = $result->fetch_assoc()) {
            $feeAmount = 0;
            
            if ($fee['calculation'] === 'percent') {
                $feeAmount = $baseAmount * ($fee['value'] / 100);
            } else {
                $feeAmount = $fee['value'];
            }
            
            if ($feeAmount > 0) {
                addFeeToLedger($fee['id'], $feeAmount, $roundId, $transactionId);
                $totalFees += $feeAmount;
            }
        }
        
    } catch (Exception $e) {
        error_log("Calculate and apply fees error: " . $e->getMessage());
    }
    
    return $totalFees;
}

/**
 * Calculate and apply fees when game starts (timer reaches zero)
 * This function calculates fees based on:
 * - Number of players
 * - Stake amount per player
 * - Active fee definitions for 'round' scope
 * 
 * Example: 10 players × 10 birr stake = 100 birr total pot
 * - 80% (80 birr) goes to possible win
 * - 20% (20 birr) is collected as fees
 * - Additional 30% fee on the 20% = 6 birr
 * 
 * @param int $gameId The game ID
 * @param int $roundId Optional round ID (can be null for game-level fees)
 * @return array Result with success status and fee details
 */
function applyGameStartFees(int $gameId, int $roundId = null): array {
    $conn = getConnection();
    $result = [
        'success' => false,
        'total_fees' => 0,
        'fees_applied' => [],
        'player_count' => 0,
        'total_pot' => 0,
        'message' => ''
    ];
    
    try {
        // Get all confirmed cards for this game to count players and calculate total pot
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT user_id) as player_count,
                SUM(card_price) as total_pot,
                AVG(card_price) as avg_stake
            FROM confirmed_cards 
            WHERE game_id = ? AND status IN ('confirmed', 'active')
        ");
        $stmt->bind_param("i", $gameId);
        $stmt->execute();
        $gameData = $stmt->get_result()->fetch_assoc();
        
        $playerCount = (int)$gameData['player_count'];
        $totalPot = (float)$gameData['total_pot'];
        $avgStake = (float)$gameData['avg_stake'];
        
        $result['player_count'] = $playerCount;
        $result['total_pot'] = $totalPot;
        
        if ($playerCount === 0 || $totalPot === 0) {
            $result['message'] = 'No players or stakes found for this game';
            return $result;
        }
        
        // Get active fees for 'round' scope (game start fees)
        $stmt = $conn->prepare("
            SELECT * FROM fee_definitions 
            WHERE scope = 'round' AND is_active = 1
            ORDER BY id ASC
        ");
        $stmt->execute();
        $fees = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        if (empty($fees)) {
            $result['success'] = true;
            $result['message'] = 'No active round fees configured';
            return $result;
        }
        
        // Calculate and apply each fee
        $totalFeesCollected = 0;
        
        foreach ($fees as $fee) {
            $feeAmount = 0;
            
            if ($fee['calculation'] === 'percent') {
                // Percentage fee: calculate based on total pot
                // Example: 20% of 100 birr = 20 birr
                $feeAmount = $totalPot * ($fee['value'] / 100);
            } else {
                // Fixed fee: multiply by number of players
                // Example: 0.10 birr × 10 players = 1 birr
                $feeAmount = $fee['value'] * $playerCount;
            }
            
            if ($feeAmount > 0) {
                // Record fee in ledger
                $ledgerStmt = $conn->prepare("
                    INSERT INTO fee_ledger (fee_id, round_id, transaction_id, amount, created_at)
                    VALUES (?, ?, NULL, ?, NOW())
                ");
                $ledgerStmt->bind_param("iid", $fee['id'], $roundId, $feeAmount);
                
                if ($ledgerStmt->execute()) {
                    $totalFeesCollected += $feeAmount;
                    $result['fees_applied'][] = [
                        'fee_id' => $fee['id'],
                        'fee_name' => $fee['name'],
                        'calculation' => $fee['calculation'],
                        'value' => $fee['value'],
                        'amount_collected' => $feeAmount
                    ];
                    
                    error_log("Fee applied: {$fee['name']} - Amount: $feeAmount ETB (Game: $gameId, Players: $playerCount, Pot: $totalPot)");
                }
            }
        }
        
        $result['success'] = true;
        $result['total_fees'] = $totalFeesCollected;
        $result['message'] = "Successfully applied " . count($result['fees_applied']) . " fee(s). Total collected: $totalFeesCollected ETB";
        
    } catch (Exception $e) {
        error_log("Apply game start fees error: " . $e->getMessage());
        $result['message'] = "Error applying fees: " . $e->getMessage();
    }
    
    return $result;
}

/**
 * Get card statistics
 */
function getCardStatistics(): array {
    $conn = getConnection();
    $stats = [
        'total_cards' => 0,
        'confirmed_cards' => 0,
        'pending_cards' => 0,
        'active_cards' => 0,
        'completed_cards' => 0,
        'cancelled_cards' => 0,
        'winning_cards' => 0,
        'total_card_value' => 0,
        'total_winnings' => 0
    ];
    
    try {
        // Get total cards from cards table
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cards");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_cards'] = $result->fetch_assoc()['total'];
        
        // Get confirmed cards statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN is_winner = 1 THEN 1 ELSE 0 END) as winning,
                COALESCE(SUM(card_price), 0) as total_value,
                COALESCE(SUM(possible_win), 0) as total_winnings
            FROM confirmed_cards
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $cardStats = $result->fetch_assoc();
        
        $stats['confirmed_cards'] = $cardStats['confirmed'];
        $stats['pending_cards'] = $cardStats['pending'];
        $stats['active_cards'] = $cardStats['active'];
        $stats['completed_cards'] = $cardStats['completed'];
        $stats['cancelled_cards'] = $cardStats['cancelled'];
        $stats['winning_cards'] = $cardStats['winning'];
        $stats['total_card_value'] = $cardStats['total_value'];
        $stats['total_winnings'] = $cardStats['total_winnings'];
        
    } catch (Exception $e) {
        error_log("Get card statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

/**
 * Get all confirmed cards with pagination
 */
function getAllConfirmedCards(int $page = 1, int $limit = 20, string $status = 'all'): array {
    $conn = getConnection();
    $cards = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT cc.*, u.username, g.name as game_name
            FROM confirmed_cards cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
        ";
        
        if ($status !== 'all') {
            $sql .= " WHERE cc.status = ?";
        }
        
        $sql .= " ORDER BY cc.created_at DESC LIMIT ? OFFSET ?";
        
        $stmt = $conn->prepare($sql);
        
        if ($status !== 'all') {
            $stmt->bind_param("sii", $status, $limit, $offset);
        } else {
            $stmt->bind_param("ii", $limit, $offset);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all confirmed cards error: " . $e->getMessage());
    }
    
    return $cards;
}

/**
 * Get confirmed cards count for pagination
 */
function getConfirmedCardsCount(string $status = 'all'): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM confirmed_cards";
        
        if ($status !== 'all') {
            $sql .= " WHERE status = ?";
        }
        
        $stmt = $conn->prepare($sql);
        
        if ($status !== 'all') {
            $stmt->bind_param("s", $status);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get confirmed cards count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get all cards from cards table
 */
function getAllCards(int $page = 1, int $limit = 20, bool $winnersOnly = false): array {
    $conn = getConnection();
    $cards = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT c.*, u.username, g.name as game_name
            FROM cards c
            LEFT JOIN users u ON c.user_id = u.id
            LEFT JOIN games g ON c.game_id = g.id
        ";
        
        if ($winnersOnly) {
            $sql .= " WHERE c.is_winner = 1";
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $cards[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all cards error: " . $e->getMessage());
    }
    
    return $cards;
}

/**
 * Get cards count for pagination
 */
function getCardsCount(bool $winnersOnly = false): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM cards";
        
        if ($winnersOnly) {
            $sql .= " WHERE is_winner = 1";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get cards count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Update card status
 */
function updateCardStatus(int $cardId, string $status): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE confirmed_cards 
            SET status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("si", $status, $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update card status error: " . $e->getMessage());
        return false;
    }
}

/**
 * Confirm card
 */
function confirmCard(int $cardId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE confirmed_cards 
            SET status = 'confirmed', confirmed_at = NOW(), updated_at = NOW()
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->bind_param("i", $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Confirm card error: " . $e->getMessage());
        return false;
    }
}

/**
 * Cancel card
 */
function cancelCard(int $cardId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE confirmed_cards 
            SET status = 'cancelled', updated_at = NOW()
            WHERE id = ? AND status IN ('pending', 'confirmed')
        ");
        $stmt->bind_param("i", $cardId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Cancel card error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get recent card activity
 */
function getRecentCardActivity(int $limit = 10): array {
    $conn = getConnection();
    $activities = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                cc.*,
                u.username,
                g.name as game_name,
                'card_status_change' as activity_type
            FROM confirmed_cards cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
            ORDER BY cc.updated_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = $result->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get recent card activity error: " . $e->getMessage());
    }
    
    return $activities;
}

/**
 * Get card details by ID
 */
function getCardDetails(int $cardId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                cc.*,
                u.username,
                u.email,
                g.name as game_name,
                g.ticket_price,
                g.jackpot_amount
            FROM confirmed_cards cc
            LEFT JOIN users u ON cc.user_id = u.id
            LEFT JOIN games g ON cc.game_id = g.id
            WHERE cc.id = ?
        ");
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get card details error: " . $e->getMessage());
        return null;
    }
}

/**
 * Error handler for database operations
 */
function handleDbError(Exception $e, string $userMessage = 'Database error occurred'): void {
    error_log("Database error: " . $e->getMessage());
    
    if (isAjaxRequest()) {
        jsonResponse(['success' => false, 'message' => $userMessage], 500);
    } else {
        die($userMessage);
    }
}

// Set error handler - COMMENTED OUT TO PREVENT GENERIC ERROR MESSAGES
// set_error_handler(function($severity, $message, $file, $line) {
//     if (!(error_reporting() & $severity)) {
//         return;
//     }
//     
//     error_log("Error: $message in $file on line $line");
//     
//     if (isAjaxRequest()) {
//         jsonResponse(['success' => false, 'message' => 'An error occurred'], 500);
//     } else {
//         die("An error occurred. Please try again.");
//     }
// });

// Set exception handler - COMMENTED OUT TO PREVENT GENERIC ERROR MESSAGES
// set_exception_handler(function($exception) {
//     error_log("Uncaught exception: " . $exception->getMessage());
//     
//     if (isAjaxRequest()) {
//         jsonResponse(['success' => false, 'message' => 'An error occurred'], 500);
//     } else {
//         die("An error occurred. Please try again.");
//     }
// });
?>
