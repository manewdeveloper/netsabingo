<?php
/**
 * Database functions for NetSa Bingo Telegram Bot
 */

require_once __DIR__ . '/config.php';

class Database {
    private static $connection = null;
    
    /**
     * Get database connection
     */
    public static function getConnection() {
        if (self::$connection === null) {
            try {
                self::$connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
                
                if (self::$connection->connect_error) {
                    throw new Exception("Connection failed: " . self::$connection->connect_error);
                }
                
                self::$connection->set_charset("utf8mb4");
                self::$connection->autocommit(true); // Enable autocommit
            } catch (Exception $e) {
                error_log("Database connection error: " . $e->getMessage());
                throw $e;
            }
        }
        
        return self::$connection;
    }
    
    /**
     * Normalize phone number to Ethiopian format (09XXXXXXXX)
     */
    public static function normalizePhoneNumber($phone) {
        // Remove any non-digit characters
        $clean_phone = preg_replace('/\D/', '', $phone);
        
        // Handle +251 country code
        if (substr($clean_phone, 0, 3) === '251') {
            $clean_phone = '0' . substr($clean_phone, 3);
        }
        
        // Ensure it starts with 09
        if (!preg_match('/^09/', $clean_phone)) {
            if (substr($clean_phone, 0, 1) === '9') {
                $clean_phone = '0' . $clean_phone;
            } elseif (strlen($clean_phone) == 9) {
                $clean_phone = '0' . $clean_phone;
            }
        }
        
        return strlen($clean_phone) >= 10 ? $clean_phone : $phone;
    }
    
    /**
     * Generate 6-digit password from phone number
     */
    public static function generatePasswordFromPhone($phone) {
        $normalized_phone = self::normalizePhoneNumber($phone);
        $clean_phone = preg_replace('/\D/', '', $normalized_phone);
        
        // Create hash from phone number
        $hash = hash('sha256', $clean_phone);
        
        // Extract 6 digits from hash
        $hash_int = hexdec(substr($hash, 0, 8));
        $password = str_pad($hash_int % 1000000, 6, '0', STR_PAD_LEFT);
        
        return $password;
    }
    
    /**
     * Hash password for PHP compatibility
     */
    public static function hashPasswordForPHP($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Save user data and handle first-time bonus
     * @param int $telegram_id Telegram user ID
     * @param string $telegram_username Telegram username (can be null)
     * @param string $telegram_first_name Telegram first name
     * @param string $phone Phone number
     */
    public static function saveUser($telegram_id, $telegram_username, $telegram_first_name, $phone) {
        $conn = self::getConnection();
        
        try {
            // Normalize phone number
            $normalized_phone = self::normalizePhoneNumber($phone);
            
            // Generate password
            $generated_password = self::generatePasswordFromPhone($normalized_phone);
            $password_hash = self::hashPasswordForPHP($generated_password);
            
            // Use Telegram username if available, otherwise use phone number
            $username = !empty($telegram_username) ? $telegram_username : $normalized_phone;
            
            // Check if user exists - use the centralized lookup function
            $existing_user = self::findUserByTelegramId($conn, $telegram_id);
            
            // If found, get referral_code and password_hash if needed
            if ($existing_user) {
                $existing_user = [
                    'id' => $existing_user['id'],
                    'referral_code' => $existing_user['referral_code']
                ];
            }
            
            if ($existing_user) {
                // Update existing user - update username and phone
                try {
                    // Try with telegram_id first
                    $stmt = $conn->prepare("UPDATE users SET username = ?, phone = ?, password_hash = ?, updated_at = NOW() WHERE telegram_id = ?");
                    $stmt->bind_param("sssi", $username, $normalized_phone, $password_hash, $telegram_id);
                    $stmt->execute();
                    $stmt->close();
                } catch (Exception $e) {
                    // Fallback: if telegram_id doesn't exist, use id
                    $stmt = $conn->prepare("UPDATE users SET username = ?, phone = ?, password_hash = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $normalized_phone, $password_hash, $existing_user['id']);
                    $stmt->execute();
                    $stmt->close();
                }
                
                $referral_code = $existing_user['referral_code'];
                $is_new_user = false;
                $bonus_amount = 0;
            } else {
                // Create new user
                $referral_code = strtoupper(bin2hex(random_bytes(4)));
                // Generate UUID in format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx
                $uuid_bytes = random_bytes(16);
                $user_uuid = sprintf(
                    '%08s-%04s-%04s-%04s-%012s',
                    bin2hex(substr($uuid_bytes, 0, 4)),
                    bin2hex(substr($uuid_bytes, 4, 2)),
                    bin2hex(substr($uuid_bytes, 6, 2)),
                    bin2hex(substr($uuid_bytes, 8, 2)),
                    bin2hex(substr($uuid_bytes, 10, 6))
                );
                $email = "telegram_{$telegram_id}@temp.local";
                
                // Insert new user - try with telegram_id, fallback without it
                try {
                    // Try with telegram_id
                    $stmt = $conn->prepare("
                        INSERT INTO users (
                            uuid, username, email, password_hash, telegram_id, phone,
                            referral_code, role, status, is_verified, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'player', 'active', 0, NOW())
                    ");
                    $stmt->bind_param("ssssiss", $user_uuid, $username, $email, $password_hash, $telegram_id, $normalized_phone, $referral_code);
                    $stmt->execute();
                    $user_id = $conn->insert_id;
                    $stmt->close();
                } catch (Exception $e) {
                    // Fallback: if telegram_id doesn't exist, skip it
                    $stmt = $conn->prepare("
                        INSERT INTO users (
                            uuid, username, email, password_hash, phone,
                            referral_code, role, status, is_verified, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, 'player', 'active', 0, NOW())
                    ");
                    $stmt->bind_param("ssssss", $user_uuid, $username, $email, $password_hash, $normalized_phone, $referral_code);
                    $stmt->execute();
                    $user_id = $conn->insert_id;
                    $stmt->close();
                }
                
                // Create wallet for new user
                $stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, currency, created_at) VALUES (?, 20.00, 'ETB', NOW())");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $wallet_id = $conn->insert_id;
                $stmt->close();
                
                // Add welcome bonus transaction
                $reference_code = "BONUS-{$telegram_id}";
                $meta_json = json_encode([
                    'description' => 'Welcome bonus for Telegram registration',
                    'source' => 'telegram_bot'
                ]);
                
                $stmt = $conn->prepare("
                    INSERT INTO transactions (user_id, wallet_id, type, status, amount, currency, reference_code, meta_json, created_at)
                    VALUES (?, ?, 'deposit', 'completed', 20.00, 'ETB', ?, ?, NOW())
                ");
                $stmt->bind_param("iiss", $user_id, $wallet_id, $reference_code, $meta_json);
                $stmt->execute();
                $stmt->close();
                
                $is_new_user = true;
                $bonus_amount = 20.00;
            }
            
            // Autocommit is enabled, no need to commit
            
            return [
                'success' => true,
                'referral_code' => $referral_code,
                'is_new_user' => $is_new_user,
                'bonus_amount' => $bonus_amount,
                'password' => $generated_password
            ];
            
        } catch (Exception $e) {
            $error_msg = "Error saving user: " . $e->getMessage();
            $error_msg .= "\nStack trace: " . $e->getTraceAsString();
            error_log($error_msg);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        } catch (Error $e) {
            $error_msg = "PHP Error saving user: " . $e->getMessage();
            $error_msg .= "\nStack trace: " . $e->getTraceAsString();
            error_log($error_msg);
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Find user by telegram_id using email pattern (telegram_{id}@temp.local)
     * Phone number is stored and used for identification, but we lookup by email pattern
     * since we don't have phone number when user clicks buttons
     */
    private static function findUserByTelegramId($conn, $telegram_id) {
        // Ensure telegram_id is treated as string for bigint compatibility
        $telegram_id_str = (string)$telegram_id;
        
        error_log("findUserByTelegramId: Starting lookup for telegram_id: {$telegram_id}");
        
        // Method 1: Try email pattern (telegram_{id}@temp.local) - ALWAYS saved during registration
        // This is the primary method since phone number is not available when user clicks buttons
        $email_pattern = "telegram_{$telegram_id_str}@temp.local";
        error_log("findUserByTelegramId: Method 1 - Trying email pattern: {$email_pattern}");
        
        $user = null;
        try {
            // Select without full_name column (doesn't exist in database)
            $stmt = $conn->prepare("
                SELECT u.id, u.username, u.email, 
                       COALESCE(u.username, 'User') as full_name, 
                       u.phone, u.referral_code
                FROM users u
                WHERE u.email = ?
                LIMIT 1
            ");
            $stmt->bind_param("s", $email_pattern);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            
            if ($user && isset($user['id'])) {
                error_log("findUserByTelegramId: ✓✓✓ FOUND user by email pattern: {$email_pattern}, user_id: {$user['id']}, phone: {$user['phone']}");
                return $user;
            } else {
                error_log("findUserByTelegramId: ✗ No user found with email pattern: {$email_pattern}");
            }
        } catch (Exception $e) {
            error_log("findUserByTelegramId: Email pattern query error: " . $e->getMessage());
        }
        
        // Method 2: Try username pattern (tg_{telegram_id}) - fallback
        $username_pattern = "tg_{$telegram_id_str}";
        error_log("findUserByTelegramId: Method 2 - Trying username pattern: {$username_pattern}");
        
        $user = null;
        try {
            $stmt = $conn->prepare("
                SELECT u.id, u.username, u.email, 
                       u.username as full_name, 
                       u.phone, u.referral_code
                FROM users u
                WHERE u.username = ?
                LIMIT 1
            ");
            $stmt->bind_param("s", $username_pattern);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            
            if ($user && isset($user['id'])) {
                error_log("findUserByTelegramId: ✓ Found user by username pattern: {$username_pattern}, user_id: {$user['id']}, phone: {$user['phone']}");
                return $user;
            } else {
                error_log("findUserByTelegramId: ✗ No user found with username pattern: {$username_pattern}");
            }
        } catch (Exception $e) {
            error_log("findUserByTelegramId: Username pattern query error: " . $e->getMessage());
        }
        
        // Debug: List all users with telegram emails to see what exists
        try {
            $stmt = $conn->prepare("
                SELECT id, username, email, phone
                FROM users
                WHERE email LIKE 'telegram_%@temp.local'
                ORDER BY id DESC
                LIMIT 10
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $debug_users = [];
            while ($row = $result->fetch_assoc()) {
                $debug_users[] = $row;
            }
            $stmt->close();
            error_log("findUserByTelegramId: Debug - Found " . count($debug_users) . " users with telegram emails. Sample: " . json_encode($debug_users));
        } catch (Exception $e) {
            error_log("findUserByTelegramId: Debug query error: " . $e->getMessage());
        }
        
        error_log("findUserByTelegramId: ✗✗✗ User not found with any method. Telegram ID: {$telegram_id}");
        return null;
    }
    
    /**
     * Get user balance
     */
    public static function getUserBalance($telegram_id) {
        $conn = self::getConnection();
        
        try {
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            
            // Get wallet balance
            $stmt = $conn->prepare("
                SELECT balance, currency
                FROM wallets
                WHERE user_id = ?
                LIMIT 1
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $wallet = $result->fetch_assoc();
            $stmt->close();
            
            return [
                'success' => true,
                'user_id' => $user_id,
                'full_name' => $user['full_name'],
                'referral_code' => $user['referral_code'],
                'balance' => floatval($wallet['balance'] ?? 0),
                'currency' => $wallet['currency'] ?? 'ETB'
            ];
        } catch (Exception $e) {
            error_log("Error getting user balance: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user profile
     */
    public static function getUserProfile($telegram_id) {
        $conn = self::getConnection();
        
        try {
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            
            // Get full profile with wallet (username is Telegram username, use as display name)
            $stmt = $conn->prepare("
                SELECT u.id, u.username, u.email, u.username as full_name, u.phone, u.referral_code,
                       u.role, u.status, u.is_verified, u.created_at, u.last_login_at,
                       w.balance, w.currency, w.is_locked
                FROM users u
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.id = ?
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $profile = $result->fetch_assoc();
            $stmt->close();
            
            if ($profile) {
                $user_id = $profile['id'];
                
                // Get game statistics
                $stmt = $conn->prepare("
                    SELECT 
                        COALESCE(COUNT(DISTINCT gh.id), 0) as total_games,
                        COALESCE(SUM(CASE WHEN gh.bingo_achieved = 1 THEN 1 ELSE 0 END), 0) as games_won,
                        COALESCE(SUM(CASE WHEN gh.game_status = 'won' THEN gh.prize_amount ELSE 0 END), 0.0) as total_winnings,
                        COALESCE(SUM(gh.stake_amount), 0.0) as total_staked
                    FROM game_history gh
                    WHERE gh.user_id = ?
                ");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stats_result = $stmt->get_result();
                $stats = $stats_result->fetch_assoc();
                $stmt->close();
                
                return [
                    'success' => true,
                    'profile' => $profile,
                    'stats' => $stats ?: [
                        'total_games' => 0,
                        'games_won' => 0,
                        'total_winnings' => 0.0,
                        'total_staked' => 0.0
                    ]
                ];
            } else {
                error_log("getUserProfile: User not found after all attempts. Telegram ID: {$telegram_id}");
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
        } catch (Exception $e) {
            error_log("Error getting user profile: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user transactions
     */
    public static function getUserTransactions($telegram_id, $limit = 10) {
        $conn = self::getConnection();
        
        try {
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            
            // Get transactions
            $stmt = $conn->prepare("
                SELECT t.id, t.type, t.status, t.amount, t.currency, t.reference_code,
                       t.meta_json, t.created_at
                FROM transactions t
                WHERE t.user_id = ?
                ORDER BY t.created_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("ii", $user_id, $limit);
            $stmt->execute();
            $result = $stmt->get_result();
            $transactions = [];
            while ($row = $result->fetch_assoc()) {
                $transactions[] = $row;
            }
            $stmt->close();
            
            return [
                'success' => true,
                'transactions' => $transactions
            ];
        } catch (Exception $e) {
            error_log("Error getting user transactions: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user game history
     */
    public static function getUserGameHistory($telegram_id, $limit = 10) {
        $conn = self::getConnection();
        
        try {
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            
            // Get game history
            $stmt = $conn->prepare("
                SELECT 
                    gh.id, gh.game_id, gh.card_number, gh.stake_amount, gh.prize_amount,
                    gh.bingo_achieved, gh.winning_pattern, gh.game_status,
                    gh.started_at, gh.completed_at, gh.numbers_called,
                    g.name as game_name
                FROM game_history gh
                LEFT JOIN games g ON gh.game_id = g.id
                WHERE gh.user_id = ?
                ORDER BY gh.completed_at DESC, gh.started_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("ii", $user_id, $limit);
            $stmt->execute();
            $result = $stmt->get_result();
            $history = [];
            while ($row = $result->fetch_assoc()) {
                $history[] = $row;
            }
            $stmt->close();
            
            return [
                'success' => true,
                'history' => $history
            ];
        } catch (Exception $e) {
            error_log("Error getting game history: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get leaderboard
     */
    public static function getLeaderboard($period_type = 'all_time', $limit = 10) {
        $conn = self::getConnection();
        
        try {
            if ($period_type === 'all_time') {
                // Try with full_name column, fallback to username
                // Use username as full_name (full_name column doesn't exist)
                $stmt = $conn->prepare("
                    SELECT 
                        u.id, u.username, u.username as full_name, u.referral_code,
                        COUNT(DISTINCT gh.id) as games_played,
                        SUM(CASE WHEN gh.bingo_achieved = 1 THEN 1 ELSE 0 END) as games_won,
                        COALESCE(SUM(CASE WHEN gh.game_status = 'won' THEN gh.prize_amount ELSE 0 END), 0.0) as total_winnings,
                        COALESCE(w.balance, 0.0) as balance
                    FROM users u
                    LEFT JOIN game_history gh ON u.id = gh.user_id
                    LEFT JOIN wallets w ON u.id = w.user_id
                    WHERE u.role = 'player' AND u.status = 'active'
                    GROUP BY u.id, u.username, u.referral_code, w.balance
                    HAVING total_winnings > 0 OR games_won > 0
                    ORDER BY total_winnings DESC, games_won DESC
                    LIMIT ?
                ");
                $stmt->bind_param("i", $limit);
            } else {
                // Use username as full_name (full_name column doesn't exist)
                $stmt = $conn->prepare("
                    SELECT 
                        u.id, u.username, u.username as full_name, u.referral_code,
                        l.score, l.rank, COALESCE(w.balance, 0.0) as balance
                    FROM leaderboard l
                    JOIN users u ON l.user_id = u.id
                    LEFT JOIN wallets w ON u.id = w.user_id
                    WHERE l.period_type = ? AND u.role = 'player' AND u.status = 'active'
                    ORDER BY l.rank ASC
                    LIMIT ?
                ");
                $stmt->bind_param("si", $period_type, $limit);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $leaderboard = [];
            while ($row = $result->fetch_assoc()) {
                $leaderboard[] = $row;
            }
            $stmt->close();
            
            return [
                'success' => true,
                'leaderboard' => $leaderboard,
                'period_type' => $period_type
            ];
        } catch (Exception $e) {
            error_log("Error getting leaderboard: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user referral statistics
     */
    public static function getUserReferralStats($telegram_id) {
        $conn = self::getConnection();
        
        try {
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            $referral_code = $user['referral_code'];
            
            // Get referral statistics
            $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_referrals,
                    SUM(CASE WHEN status = 'confirmed' OR status = 'rewarded' THEN 1 ELSE 0 END) as confirmed_referrals,
                    COALESCE(SUM(CASE WHEN status = 'rewarded' THEN reward_amount ELSE 0 END), 0.0) as total_earned,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN reward_amount ELSE 0 END), 0.0) as pending_earnings
                FROM referrals
                WHERE referrer_user_id = ?
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $stats = $result->fetch_assoc();
            $stmt->close();
            
            return [
                'success' => true,
                'referral_code' => $referral_code,
                'total_referrals' => intval($stats['total_referrals'] ?? 0),
                'confirmed_referrals' => intval($stats['confirmed_referrals'] ?? 0),
                'total_earned' => floatval($stats['total_earned'] ?? 0),
                'pending_earnings' => floatval($stats['pending_earnings'] ?? 0)
            ];
        } catch (Exception $e) {
            error_log("Error getting referral stats: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Create support ticket
     */
    public static function createSupportTicket($telegram_id, $subject, $message, $category = 'withdrawal', $priority = 'normal') {
        $conn = self::getConnection();
        
        try {
            // Get user ID - try telegram_id, fallback to phone/username
            $user = null;
            try {
                $stmt = $conn->prepare("SELECT id FROM users WHERE telegram_id = ?");
                $stmt->bind_param("i", $telegram_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
            } catch (Exception $e) {
                // Fallback: if telegram_id column doesn't exist, use phone/username
                $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ? OR username = ?");
                $phone_str = (string)$telegram_id;
                $username_str = "tg_" . $telegram_id;
                $stmt->bind_param("ss", $phone_str, $username_str);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
            }
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found'
                ];
            }
            
            $user_id = $user['id'];
            
            // Create support ticket
            $stmt = $conn->prepare("
                INSERT INTO support_tickets (subject, priority, category, status, created_by, created_at)
                VALUES (?, ?, ?, 'open', ?, NOW())
            ");
            $stmt->bind_param("sssi", $subject, $priority, $category, $user_id);
            $stmt->execute();
            $ticket_id = $conn->insert_id;
            $stmt->close();
            
            // Add initial message
            $stmt = $conn->prepare("
                INSERT INTO support_ticket_replies (ticket_id, message, is_internal, created_by, created_at)
                VALUES (?, ?, 0, ?, NOW())
            ");
            $stmt->bind_param("isi", $ticket_id, $message, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Autocommit is enabled, no need to commit
            
            return [
                'success' => true,
                'ticket_id' => $ticket_id
            ];
        } catch (Exception $e) {
            error_log("Error creating support ticket: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update user profile
     */
    public static function updateUserProfile($telegram_id, $field, $value) {
        $conn = self::getConnection();
        
        try {
            $field_mapping = [
                'name' => 'full_name',
                'email' => 'email',
                'phone' => 'phone'
            ];
            
            $db_field = $field_mapping[$field] ?? null;
            
            if (!$db_field) {
                return [
                    'success' => false,
                    'error' => 'Invalid field'
                ];
            }
            
            // Find user using multiple methods
            $user = self::findUserByTelegramId($conn, $telegram_id);
            
            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'User not found. Please register first by sending /start and sharing your contact.'
                ];
            }
            
            $user_id = $user['id'];
            
            // Update user profile
            $stmt = $conn->prepare("UPDATE users SET {$db_field} = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $value, $user_id);
            $stmt->execute();
            $updated = $stmt->affected_rows > 0;
            $stmt->close();
            
            if (!$updated) {
                return [
                    'success' => false,
                    'error' => 'Update failed'
                ];
            }
            
            // Autocommit is enabled, no need to commit
            
            return [
                'success' => true,
                'message' => ucfirst($field) . ' updated successfully'
            ];
        } catch (Exception $e) {
            error_log("Error updating user profile: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get admin Telegram IDs from database
     */
    public static function getAdminTelegramIds() {
        $conn = self::getConnection();
        
        try {
            // Try with telegram_id column first
            try {
                $stmt = $conn->prepare("
                    SELECT DISTINCT telegram_id 
                    FROM users 
                    WHERE role IN ('admin', 'superadmin', 'moderator') 
                    AND telegram_id IS NOT NULL 
                    AND telegram_id != 0
                ");
                $stmt->execute();
                $result = $stmt->get_result();
                $admin_ids = [];
                while ($row = $result->fetch_assoc()) {
                    $admin_ids[] = $row['telegram_id'];
                }
                $stmt->close();
                
                return $admin_ids;
            } catch (Exception $e) {
                // If telegram_id column doesn't exist, return empty array (use config instead)
                error_log("Error getting admin Telegram IDs (telegram_id column may not exist): " . $e->getMessage());
                return [];
            }
        } catch (Exception $e) {
            error_log("Error getting admin Telegram IDs: " . $e->getMessage());
            return [];
        }
    }
}

