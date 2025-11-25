<?php
require_once __DIR__ . '/database.php';

/**
 * Generate and assign referral code for a new user
 * @param int $userId The user ID to generate referral code for
 * @return string|false The generated referral code or false on failure
 */
function generateAndAssignReferralCode($userId) {
    $conn = getConnection();
    
    try {
        // Check if user already has a referral code
        $stmt = $conn->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id IS NULL LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        
        if ($existing) {
            // User already has a referral code, return it
            $stmt = $conn->prepare("SELECT referral_code FROM referrals WHERE referrer_user_id = ? AND referred_user_id IS NULL LIMIT 1");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            return $result['referral_code'];
        }
        
        // Generate unique referral code
        do {
            $referral_code = generateReferralCode();
            
            $stmt = $conn->prepare("SELECT id FROM referrals WHERE referral_code = ?");
            $stmt->bind_param("s", $referral_code);
            $stmt->execute();
            $result = $stmt->get_result();
            
        } while ($result->num_rows > 0);
        
        // Create referral entry with NULL referred_user_id
        $stmt = $conn->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, referral_code, status, notes)
            VALUES (?, NULL, ?, 'pending', 'Auto-generated on registration')
        ");
        $stmt->bind_param("is", $userId, $referral_code);
        $stmt->execute();
        
        // Initialize referral statistics for the user
        $stmt = $conn->prepare("
            INSERT IGNORE INTO referral_statistics (user_id, current_role)
            SELECT id, role FROM users WHERE id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        
        // Log the action if activity tracker is available
        if (function_exists('trackUserActivity')) {
            trackUserActivity($userId, 'referral_code_generated', "Referral code $referral_code generated for new user");
        }
        
        return $referral_code;
        
    } catch (Exception $e) {
        error_log("Generate referral code error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user's referral code
 * @param int $userId The user ID
 * @return string|false The referral code or false if not found
 */
function getUserReferralCode($userId) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT referral_code 
            FROM referrals 
            WHERE referrer_user_id = ? AND referred_user_id IS NULL 
            LIMIT 1
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        return $result ? $result['referral_code'] : false;
        
    } catch (Exception $e) {
        error_log("Get referral code error: " . $e->getMessage());
        return false;
    }
}

/**
 * Process referral when a new user registers with a referral code
 * @param int $newUserId The newly registered user ID
 * @param string $referralCode The referral code used
 * @return bool Success or failure
 */
function processUserReferral($newUserId, $referralCode) {
    $conn = getConnection();
    
    try {
        // Find the referral entry with this code
        $stmt = $conn->prepare("
            SELECT id, referrer_user_id 
            FROM referrals 
            WHERE referral_code = ? AND referred_user_id IS NULL 
            LIMIT 1
        ");
        $stmt->bind_param("s", $referralCode);
        $stmt->execute();
        $referral = $stmt->get_result()->fetch_assoc();
        
        if (!$referral) {
            return false; // Invalid or already used referral code
        }
        
        // Update the referral entry with the new user
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET referred_user_id = ?, status = 'confirmed', confirmed_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("ii", $newUserId, $referral['id']);
        $stmt->execute();
        
        // Update referral statistics for the referrer
        if (function_exists('calculateReferralStatistics')) {
            calculateReferralStatistics($referral['referrer_user_id']);
        } else {
            // Fallback: Call the stored procedure directly
            $stmt = $conn->prepare("CALL CalculateReferralStatistics(?)");
            $stmt->bind_param("i", $referral['referrer_user_id']);
            $stmt->execute();
        }
        
        // Log the referral processing
        if (function_exists('trackUserActivity')) {
            trackUserActivity($newUserId, 'referral_used', "Used referral code: $referralCode");
            trackUserActivity($referral['referrer_user_id'], 'referral_successful', "New user $newUserId registered with referral code");
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Process referral error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if referral code is valid and available
 * @param string $referralCode The referral code to check
 * @return array|false Referral info or false if invalid
 */
function validateReferralCode($referralCode) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT r.id, r.referrer_user_id, u.username, u.role
            FROM referrals r
            JOIN users u ON r.referrer_user_id = u.id
            WHERE r.referral_code = ? AND r.referred_user_id IS NULL 
            LIMIT 1
        ");
        $stmt->bind_param("s", $referralCode);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        return $result;
        
    } catch (Exception $e) {
        error_log("Validate referral code error: " . $e->getMessage());
        return false;
    }
}
?>
