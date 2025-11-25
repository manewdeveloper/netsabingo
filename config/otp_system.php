<?php
/**
 * Phone OTP Verification System
 * Handles SMS OTP sending and verification for user registration
 */

require_once 'database.php';

/**
 * Generate 6-digit OTP code
 */
function generateOTP() {
    return sprintf("%06d", mt_rand(0, 999999));
}

/**
 * Send OTP via SMS using Africa's Talking API
 */
function sendOTPSMS($phoneNumber, $otp) {
    // For development: Log OTP instead of sending SMS
    error_log("OTP for $phoneNumber: $otp");
    
    // Africa's Talking API Configuration
    $username = 'YOUR_AFRICASTALKING_USERNAME';  // Replace with your username
    $apiKey = 'YOUR_AFRICASTALKING_API_KEY';     // Replace with your API key
    
    // Production SMS sending with Africa's Talking
    if ($username !== 'YOUR_AFRICASTALKING_USERNAME' && $apiKey !== 'YOUR_AFRICASTALKING_API_KEY') {
        try {
            // Prepare the request
            $message = "Your NetSaBingo OTP is: $otp. Valid for 5 minutes.";
            $recipients = $phoneNumber;
            
            // Build the URL
            $url = 'https://api.sandbox.africastalking.com/version1/messaging';
            
            // Prepare the data
            $data = [
                'username' => $username,
                'to' => $recipients,
                'message' => $message
            ];
            
            // Send the request
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded'
            ]);
            curl_setopt($ch, CURLOPT_USERPWD, $username . ':' . $apiKey);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            // Log the response for debugging
            error_log("Africa's Talking SMS Response: " . $response);
            
            // Check if SMS was sent successfully
            if ($httpCode === 200 && $response) {
                $result = json_decode($response, true);
                if (isset($result['SMSMessageData']['Recipients'][0]['status']) && 
                    $result['SMSMessageData']['Recipients'][0]['status'] === 'Success') {
                    return true;
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log('Africa\'s Talking SMS Error: ' . $e->getMessage());
            return false;
        }
    }
    
    // Development mode - return true for testing
    return true;
}

/**
 * Store OTP in database with expiration
 */
function storeOTP($phoneNumber, $otp, $userId = null) {
    global $conn;
    
    try {
        // Clean old OTPs for this phone number
        $cleanup = $conn->prepare("DELETE FROM otp_codes WHERE phone_number = ? OR created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
        $cleanup->bind_param("s", $phoneNumber);
        $cleanup->execute();
        
        // Store new OTP
        $stmt = $conn->prepare("
            INSERT INTO otp_codes (phone_number, otp_code, user_id, created_at, expires_at) 
            VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE))
        ");
        $stmt->bind_param("ssi", $phoneNumber, $otp, $userId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log('OTP storage error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Verify OTP code
 */
function verifyOTP($phoneNumber, $otp) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT id, user_id FROM otp_codes 
            WHERE phone_number = ? AND otp_code = ? AND expires_at > NOW() AND used = 0
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->bind_param("ss", $phoneNumber, $otp);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $otpData = $result->fetch_assoc();
            
            // Mark OTP as used
            $update = $conn->prepare("UPDATE otp_codes SET used = 1 WHERE id = ?");
            $update->bind_param("i", $otpData['id']);
            $update->execute();
            
            return $otpData['user_id'];
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log('OTP verification error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Check if phone number exists
 */
function phoneExists($phoneNumber) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->bind_param("s", $phoneNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
        
    } catch (Exception $e) {
        error_log('Phone check error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Create user with phone number
 */
function createUserWithPhone($username, $phoneNumber, $password, $referralCode = null) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("
            INSERT INTO users (username, phone, password, role, created_at) 
            VALUES (?, ?, ?, 'player', NOW())
        ");
        $stmt->bind_param("sss", $username, $phoneNumber, $hashedPassword);
        
        if ($stmt->execute()) {
            $userId = $conn->insert_id;
            
            // Create wallet with 20 birr welcome bonus for new users
            $bonusAmount = 20.00;
            $walletStmt = $conn->prepare("
                INSERT INTO wallets (user_id, balance, currency, created_at) 
                VALUES (?, ?, 'ETB', NOW())
            ");
            $walletStmt->bind_param("id", $userId, $bonusAmount);
            $walletStmt->execute();
            
            // Create transaction record for welcome bonus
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
            $description = "Welcome bonus for new user registration";
            $transactionStmt->bind_param("ids", $userId, $bonusAmount, $description);
            $transactionStmt->execute();
            
            // Process referral if referral code provided
            if (!empty($referralCode)) {
                require_once __DIR__ . '/../config/referral_helper.php';
                $referralProcessed = processUserReferral($userId, $referralCode);
                
                if ($referralProcessed) {
                    error_log("Referral processed for user $userId with code $referralCode");
        }
            }
            
            // Auto-generate referral code for the new user
            require_once __DIR__ . '/../config/referral_helper.php';
            $newReferralCode = generateAndAssignReferralCode($userId);
            
            $conn->commit();
            
            error_log("New user created: ID=$userId, Username=$username, Bonus=$bonusAmount birr");
            
            return $userId;
        }
        
        $conn->rollback();
        return false;
        
    } catch (Exception $e) {
        if ($conn->in_transaction()) {
            $conn->rollback();
        }
        error_log('User creation error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Validate Ethiopian phone number
 */
function validateEthiopianPhone($phone) {
    // Remove any non-digit characters
    $clean_phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Handle +251 country code
    if (strpos($phone, '+251') === 0 || strpos($phone, '251') === 0) {
        // Remove country code and add 0
        $clean_phone = '0' . substr($clean_phone, 3);
    }
    
    // Ensure it starts with 09
    if (!preg_match('/^09/', $clean_phone)) {
        if (preg_match('/^9/', $clean_phone)) {
            $clean_phone = '0' . $clean_phone;
        } elseif (strlen($clean_phone) == 9) {
            $clean_phone = '0' . $clean_phone;
        }
    }
    
    // Check if it starts with 09 and has 9-10 digits total
    if (preg_match('/^09[0-9]{8,9}$/', $clean_phone)) {
        return $clean_phone;
    }
    
    return false;
}

/**
 * Check if OTP was recently sent (prevent spam)
 */
function canSendOTP($phoneNumber) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count FROM otp_codes 
            WHERE phone_number = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->bind_param("s", $phoneNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        return $count < 1;
        
    } catch (Exception $e) {
        error_log('OTP rate limit check error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Create OTP table if it doesn't exist
 */
function createOTPTable() {
    global $conn;
    
    try {
        $sql = "
            CREATE TABLE IF NOT EXISTS otp_codes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                phone_number VARCHAR(20) NOT NULL,
                otp_code VARCHAR(6) NOT NULL,
                user_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at TIMESTAMP NULL DEFAULT NULL,
                used BOOLEAN DEFAULT FALSE,
                INDEX idx_phone (phone_number),
                INDEX idx_expires (expires_at)
            )
        ";
        
        return $conn->query($sql);
        
    } catch (Exception $e) {
        error_log('OTP table creation error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Add phone column to users table if it doesn't exist
 */
function addPhoneColumnToUsers() {
    global $conn;
    
    try {
        // Check if phone column exists
        $result = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
        
        if ($result->num_rows == 0) {
            // Add phone column
            $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) UNIQUE AFTER email");
            error_log('Phone column added to users table');
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log('Error adding phone column: ' . $e->getMessage());
        return false;
    }
}

// Initialize OTP table and phone column on include
createOTPTable();
addPhoneColumnToUsers();
?>
