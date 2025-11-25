<?php
/**
 * Telegram Bot API Authentication System
 * Handles user registration and login via Telegram Share Contact
 */

require_once __DIR__ . '/database.php';

// Telegram Bot API Configuration
// Try to get from database config first, then environment variable, then hardcoded fallback
function getTelegramBotToken(): string {
    // Try database config first
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT config_value FROM agent_configs WHERE config_key = 'telegram_bot_token' LIMIT 1");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            if ($row && !empty($row['config_value'])) {
                return $row['config_value'];
            }
        }
    } catch (Exception $e) {
        // Fall through to other methods
    }
    
    // Try environment variable
    $envToken = getenv('TELEGRAM_BOT_TOKEN');
    if (!empty($envToken)) {
        return $envToken;
    }
    
    // Hardcoded fallback (your bot token)
    return '8237184223:AAGArpFFh1FQ9Vvf1vp_cITaTx2WFM-dVwA';
}

function getTelegramBotUsername(): string {
    // Try database config first
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT config_value FROM agent_configs WHERE config_key = 'telegram_bot_username' LIMIT 1");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            if ($row && !empty($row['config_value'])) {
                return $row['config_value'];
            }
        }
    } catch (Exception $e) {
        // Fall through to other methods
    }
    
    // Try environment variable
    $envUsername = getenv('TELEGRAM_BOT_USERNAME');
    if (!empty($envUsername)) {
        return $envUsername;
    }
    
    // Hardcoded fallback (your bot username)
    return 'netsabingobot';
}

// Set constants
define('TELEGRAM_BOT_TOKEN', getTelegramBotToken());
define('TELEGRAM_BOT_USERNAME', getTelegramBotUsername());
define('TELEGRAM_API_URL', 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN);

/**
 * Verify Telegram authentication data
 * @param array $authData Telegram auth data from widget
 * @return array Verification result
 */
function verifyTelegramAuth(array $authData): array {
    if (empty(TELEGRAM_BOT_TOKEN)) {
        return ['success' => false, 'message' => 'Telegram bot token not configured'];
    }
    
    // Required fields from Telegram
    $requiredFields = ['id', 'first_name', 'auth_date'];
    foreach ($requiredFields as $field) {
        if (!isset($authData[$field])) {
            return ['success' => false, 'message' => "Missing required field: $field"];
        }
    }
    
    // Note: phone_number is optional in Telegram Login Widget
    // Users can share contact separately if needed
    // We'll allow registration without phone, but recommend adding it later
    
    // Verify auth_date (should be within last 24 hours)
    $authDate = (int)$authData['auth_date'];
    $currentTime = time();
    if (($currentTime - $authDate) > 86400) { // 24 hours
        return ['success' => false, 'message' => 'Authentication expired. Please try again.'];
    }
    
    // Verify hash (Telegram security check)
    $checkHash = $authData['hash'] ?? '';
    $hashData = $authData;
    unset($hashData['hash']);
    
    // Create data check array
    $dataCheckArray = [];
    foreach ($hashData as $key => $value) {
        $dataCheckArray[] = $key . '=' . $value;
    }
    sort($dataCheckArray);
    $dataCheckString = implode("\n", $dataCheckArray);
    
    // Create secret key from bot token
    // Telegram bot token format: bot_id:secret_key
    $botTokenParts = explode(':', TELEGRAM_BOT_TOKEN);
    if (count($botTokenParts) < 2) {
        return ['success' => false, 'message' => 'Invalid bot token format'];
    }
    
    $secretKey = hash('sha256', $botTokenParts[1], true);
    $calculatedHash = hash_hmac('sha256', $dataCheckString, $secretKey);
    
    // Verify hash
    if ($calculatedHash !== $checkHash) {
        return ['success' => false, 'message' => 'Invalid authentication data'];
    }
    
    return [
        'success' => true,
        'telegram_id' => (int)$authData['id'],
        'first_name' => $authData['first_name'] ?? '',
        'last_name' => $authData['last_name'] ?? '',
        'username' => $authData['username'] ?? '',
        'phone_number' => $authData['phone_number'] ?? '',
        'photo_url' => $authData['photo_url'] ?? null,
        'referral_code' => $authData['referral_code'] ?? null // From URL parameter
    ];
}

/**
 * Register or login user via Telegram
 * @param array $telegramData Verified Telegram data
 * @return array Registration/login result
 */
function registerOrLoginViaTelegram(array $telegramData): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        $telegramId = $telegramData['telegram_id'];
        $phoneNumber = $telegramData['phone_number'] ?? null;
        $firstName = $telegramData['first_name'];
        $lastName = $telegramData['last_name'] ?? '';
        $username = $telegramData['username'] ?? '';
        $referralCode = $telegramData['referral_code'] ?? null;
        
        // Check if user already exists by telegram_id
        $stmt = $conn->prepare("SELECT * FROM users WHERE telegram_id = ?");
        $stmt->bind_param("i", $telegramId);
        $stmt->execute();
        $result = $stmt->get_result();
        $existingUser = $result->fetch_assoc();
        
        if ($existingUser) {
            // User exists - login
            $conn->commit();
            
            // Set session
            $_SESSION['user_id'] = $existingUser['id'];
            $_SESSION['username'] = $existingUser['username'];
            $_SESSION['email'] = $existingUser['email'] ?? '';
            $_SESSION['telegram_id'] = $telegramId;
            $_SESSION['role'] = $existingUser['role'] ?? 'player';
            $_SESSION['logged_in'] = true;
            
            return [
                'success' => true,
                'action' => 'login',
                'user_id' => $existingUser['id'],
                'message' => 'Login successful'
            ];
        }
        
        // New user - register
        // Generate username from Telegram data
        $generatedUsername = !empty($username) ? $username : 'user_' . $telegramId;
        
        // Check if username exists, if so append telegram_id
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $generatedUsername);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $generatedUsername = $generatedUsername . '_' . $telegramId;
        }
        
        // Check if phone number already exists (only if provided)
        if (!empty($phoneNumber)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->bind_param("s", $phoneNumber);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $conn->rollback();
                return ['success' => false, 'message' => 'Phone number already registered. Please login instead.'];
            }
        }
        
        // Generate password (random for Telegram users)
        $randomPassword = bin2hex(random_bytes(16));
        $hashedPassword = password_hash($randomPassword, PASSWORD_DEFAULT);
        
        // Insert new user (handle nullable phone)
        // Check if telegram_id and telegram_username columns exist, if not use phone field
        $stmt = $conn->prepare("SHOW COLUMNS FROM users LIKE 'telegram_id'");
        $stmt->execute();
        $hasTelegramColumns = $stmt->get_result()->num_rows > 0;
        
        if ($hasTelegramColumns) {
            // Use telegram_id and telegram_username columns if they exist
            $stmt = $conn->prepare("
                INSERT INTO users (
                    username, 
                    phone, 
                    password, 
                    telegram_id, 
                    telegram_username,
                    first_name,
                    last_name,
                    role, 
                    status,
                    is_verified,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'player', 'active', 1, NOW())
            ");
            $stmt->bind_param(
                "sssiss", 
                $generatedUsername, 
                $phoneNumber, 
                $hashedPassword, 
                $telegramId,
                $username,
                $firstName,
                $lastName
            );
        } else {
            // Fallback: Store telegram_id in phone field if columns don't exist
            // Format: telegram_{telegram_id} for identification
            $phoneField = !empty($phoneNumber) ? $phoneNumber : 'telegram_' . $telegramId;
            $stmt = $conn->prepare("
                INSERT INTO users (
                    username, 
                    phone, 
                    password, 
                    role, 
                    status,
                    is_verified,
                    created_at
                ) VALUES (?, ?, ?, 'player', 'active', 1, NOW())
            ");
            $stmt->bind_param(
                "sss", 
                $generatedUsername, 
                $phoneField, 
                $hashedPassword
            );
        }
        $stmt->execute();
        
        $userId = $conn->insert_id;
        
        // Create wallet with 10 birr bonus for new users
        $bonusAmount = 10.00;
        $walletStmt = $conn->prepare("
            INSERT INTO wallets (user_id, balance, currency, created_at) 
            VALUES (?, ?, 'ETB', NOW())
        ");
        $walletStmt->bind_param("id", $userId, $bonusAmount);
        $walletStmt->execute();
        
        // Create transaction record for bonus
        $transactionStmt = $conn->prepare("
            INSERT INTO transactions (
                user_id, 
                amount, 
                transaction_type, 
                description, 
                status, 
                created_at
            ) VALUES (?, ?, 'bonus', ?, 'completed', NOW())
        ");
        $description = "Welcome bonus for new user registration via Telegram";
        $transactionStmt->bind_param("ids", $userId, $bonusAmount, $description);
        $transactionStmt->execute();
        
        // Process referral if referral code provided
        if (!empty($referralCode)) {
            require_once __DIR__ . '/referral_helper.php';
            $referralProcessed = processUserReferral($userId, $referralCode);
            
            if ($referralProcessed) {
                // Give referrer bonus (if needed)
                // This can be customized based on your referral system
                error_log("Referral processed for user $userId with code $referralCode");
            }
        }
        
        // Auto-generate referral code for the new user
        require_once __DIR__ . '/referral_helper.php';
        $newReferralCode = generateAndAssignReferralCode($userId);
        
        $conn->commit();
        
        // Set session
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $generatedUsername;
        $_SESSION['email'] = '';
        $_SESSION['telegram_id'] = $telegramId;
        $_SESSION['role'] = 'player';
        $_SESSION['logged_in'] = true;
        
        return [
            'success' => true,
            'action' => 'register',
            'user_id' => $userId,
            'bonus_amount' => $bonusAmount,
            'message' => "Registration successful! You received {$bonusAmount} birr welcome bonus."
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Telegram registration error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ];
    }
}

/**
 * Get Telegram widget script URL
 * @param string $referralCode Optional referral code to pass
 * @return string Widget script URL
 */
function getTelegramWidgetScript(string $referralCode = ''): string {
    $botUsername = defined('TELEGRAM_BOT_USERNAME') ? TELEGRAM_BOT_USERNAME : 'netsabingobot';
    $widgetUrl = "https://oauth.telegram.org/auth";
    
    $params = [
        'bot_id' => explode(':', TELEGRAM_BOT_TOKEN)[0] ?? '',
        'origin' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'],
        'request_access' => 'write'
    ];
    
    if (!empty($referralCode)) {
        $params['referral_code'] = $referralCode;
    }
    
    return $widgetUrl . '?' . http_build_query($params);
}

/**
 * Check if user exists by Telegram ID
 * @param int $telegramId Telegram user ID
 * @return array|null User data or null
 */
function getUserByTelegramId(int $telegramId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE telegram_id = ?");
        $stmt->bind_param("i", $telegramId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    } catch (Exception $e) {
        error_log("Get user by Telegram ID error: " . $e->getMessage());
        return null;
    }
}

/**
 * Check if user exists by phone number
 * @param string $phoneNumber Phone number
 * @return array|null User data or null
 */
function getUserByPhone(string $phoneNumber): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->bind_param("s", $phoneNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    } catch (Exception $e) {
        error_log("Get user by phone error: " . $e->getMessage());
        return null;
    }
}

