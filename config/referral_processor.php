<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/game_functions.php';

/**
 * Process referral bonus during user registration
 * Call this function after a new user successfully registers
 */
function processRegistrationReferral(int $newUserId, ?string $referralCode = null): array {
    if (!$referralCode || empty(trim($referralCode))) {
        return ['success' => true, 'message' => 'No referral code provided'];
    }
    
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Validate referral code and get referrer
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE referral_code = ? AND status = 'active'");
        $stmt->bind_param("s", $referralCode);
        $stmt->execute();
        $referrer = $stmt->get_result()->fetch_assoc();
        
        if (!$referrer) {
            $conn->rollback();
            return ['success' => false, 'message' => 'Invalid referral code'];
        }
        
        $referrerId = $referrer['id'];
        
        // Check if referral already exists
        $stmt = $conn->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id = ?");
        $stmt->bind_param("ii", $referrerId, $newUserId);
        $stmt->execute();
        $existingReferral = $stmt->get_result()->fetch_assoc();
        
        if ($existingReferral) {
            $conn->rollback();
            return ['success' => false, 'message' => 'Referral already processed'];
        }
        
        // Create referral record
        $stmt = $conn->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, referral_code, reward_amount, reward_currency, status) 
            VALUES (?, ?, ?, 10.00, 'ETB', 'pending')
        ");
        $stmt->bind_param("iis", $referrerId, $newUserId, $referralCode);
        $stmt->execute();
        
        // Give 10 ETB bonus to new user
        $newUserWallet = getUserWallet($newUserId);
        if ($newUserWallet) {
            $newBalance = $newUserWallet['balance'] + 10.00;
            $stmt = $conn->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
            $stmt->bind_param("di", $newBalance, $newUserId);
            $stmt->execute();
            
            // Log transaction for new user
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, currency, description, status) 
                VALUES (?, 'referral_bonus', 10.00, 'ETB', 'Signup bonus from referral', 'completed')
            ");
            $stmt->bind_param("i", $newUserId);
            $stmt->execute();
        }
        
        // Update new user's referrer info
        $stmt = $conn->prepare("UPDATE users SET referred_by_user_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $referrerId, $newUserId);
        $stmt->execute();
        
        // Log the referral activity
        logUserActivity($newUserId, 'referral_signup', [
            'referrer_id' => $referrerId,
            'referrer_username' => $referrer['username'],
            'referral_code' => $referralCode,
            'bonus_amount' => 10.00
        ]);
        
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Referral bonus processed successfully!',
            'bonus_amount' => 10.00,
            'currency' => 'ETB',
            'referrer_username' => $referrer['username']
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Process registration referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to process referral bonus'];
    }
}

/**
 * Confirm a referral (call when referred user meets conditions)
 * For example, after their first deposit or game participation
 */
function confirmUserReferral(int $referredUserId): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get pending referral
        $stmt = $conn->prepare("
            SELECT r.*, u.username as referred_username, ref.username as referrer_username
            FROM referrals r 
            JOIN users u ON r.referred_user_id = u.id 
            JOIN users ref ON r.referrer_user_id = ref.id
            WHERE r.referred_user_id = ? AND r.status = 'pending'
        ");
        $stmt->bind_param("i", $referredUserId);
        $stmt->execute();
        $referral = $stmt->get_result()->fetch_assoc();
        
        if (!$referral) {
            $conn->rollback();
            return ['success' => false, 'message' => 'No pending referral found'];
        }
        
        // Update referral status
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET status = 'confirmed', confirmed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $referral['id']);
        $stmt->execute();
        
        // Give 10 ETB reward to referrer
        $referrerWallet = getUserWallet($referral['referrer_user_id']);
        if ($referrerWallet) {
            $newBalance = $referrerWallet['balance'] + 10.00;
            $stmt = $conn->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
            $stmt->bind_param("di", $newBalance, $referral['referrer_user_id']);
            $stmt->execute();
            
            // Log transaction for referrer
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, currency, description, status) 
                VALUES (?, 'referral_reward', 10.00, 'ETB', ?, 'completed')
            ");
            $description = "Referral reward for " . $referral['referred_username'];
            $stmt->bind_param("is", $referral['referrer_user_id'], $description);
            $stmt->execute();
        }
        
        // Check for moderator upgrade (5+ confirmed referrals)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as confirmed_count 
            FROM referrals 
            WHERE referrer_user_id = ? AND status = 'confirmed'
        ");
        $stmt->bind_param("i", $referral['referrer_user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        $upgradedToModerator = false;
        if ($result['confirmed_count'] >= 5) {
            // Upgrade to moderator
            $stmt = $conn->prepare("UPDATE users SET role = 'moderator' WHERE id = ? AND role = 'player'");
            $stmt->bind_param("i", $referral['referrer_user_id']);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $upgradedToModerator = true;
                logUserActivity($referral['referrer_user_id'], 'role_upgrade', [
                    'old_role' => 'player',
                    'new_role' => 'moderator',
                    'reason' => '5+ confirmed referrals',
                    'referral_count' => $result['confirmed_count']
                ]);
            }
        }
        
        $conn->commit();
        
        $message = 'Referral confirmed! 10 ETB reward added to your wallet.';
        if ($upgradedToModerator) {
            $message .= ' Congratulations! You\'ve been upgraded to Moderator role!';
        }
        
        return [
            'success' => true,
            'message' => $message,
            'reward_amount' => 10.00,
            'currency' => 'ETB',
            'upgraded_to_moderator' => $upgradedToModerator,
            'total_confirmed' => $result['confirmed_count'],
            'referrer_username' => $referral['referrer_username']
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Confirm user referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to confirm referral'];
    }
}

/**
 * Get referral bonus information for display
 */
function getReferralBonusInfo(): array {
    return [
        'new_user_bonus' => [
            'amount' => 10.00,
            'currency' => 'ETB',
            'description' => 'Sign up with a referral code and get 10 ETB bonus'
        ],
        'referrer_reward' => [
            'amount' => 10.00,
            'currency' => 'ETB',
            'description' => 'Earn 10 ETB for each confirmed referral'
        ],
        'moderator_milestone' => [
            'required_referrals' => 5,
            'reward' => 'Moderator Role',
            'description' => 'Get 5 confirmed referrals to become a Moderator'
        ],
        'commission_milestone' => [
            'required_referrals' => 25,
            'commission_rate' => 3,
            'description' => 'Get 25+ referrals to earn 3% commission on all their transactions'
        ]
    ];
}

/**
 * Process 3% commission for users with 25+ referrals
 * Call this after any transaction by a referred user
 */
function processReferralCommission(int $referredUserId, float $transactionAmount): array {
    $conn = getConnection();
    
    try {
        // Get the referrer of this user
        $stmt = $conn->prepare("SELECT referred_by_user_id FROM users WHERE id = ?");
        $stmt->bind_param("i", $referredUserId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result || !$result['referred_by_user_id']) {
            return ['success' => false, 'message' => 'No referrer found'];
        }
        
        $referrerId = $result['referred_by_user_id'];
        
        // Check if referrer has 25+ confirmed referrals
        $stmt = $conn->prepare("
            SELECT COUNT(*) as confirmed_count 
            FROM referrals 
            WHERE referrer_user_id = ? AND status = 'confirmed'
        ");
        $stmt->bind_param("i", $referrerId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        $confirmedCount = $result['confirmed_count'] ?? 0;
        
        if ($confirmedCount < 25) {
            return ['success' => false, 'message' => 'Referrer does not qualify for commission (needs 25+ referrals)'];
        }
        
        // Calculate 3% commission
        $commissionAmount = $transactionAmount * 0.03;
        
        if ($commissionAmount <= 0) {
            return ['success' => false, 'message' => 'Invalid commission amount'];
        }
        
        $conn->begin_transaction();
        
        // Credit commission to referrer's wallet
        $referrerWallet = getUserWallet($referrerId);
        if ($referrerWallet) {
            $newBalance = $referrerWallet['balance'] + $commissionAmount;
            $stmt = $conn->prepare("UPDATE wallets SET balance = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->bind_param("di", $newBalance, $referrerId);
            $stmt->execute();
            
            // Create commission transaction
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, currency, description, status, created_at) 
                VALUES (?, 'referral_commission', ?, 'ETB', ?, 'completed', NOW())
            ");
            $description = "3% commission from referral transaction (User ID: $referredUserId)";
            $stmt->bind_param("ids", $referrerId, $commissionAmount, $description);
            $stmt->execute();
        }
        
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Commission processed successfully',
            'commission_amount' => $commissionAmount,
            'referrer_id' => $referrerId,
            'transaction_amount' => $transactionAmount
        ];
        
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        error_log("Process referral commission error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to process commission'];
    }
}

/**
 * Process referral bonus for new user (alternative name for compatibility)
 */
function processReferralBonus(int $referredUserId, string $referralCode): array {
    return processRegistrationReferral($referredUserId, $referralCode);
}

/**
 * Confirm referral and give reward to referrer
 */
function confirmReferral(int $referralId): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get referral details
        $stmt = $conn->prepare("
            SELECT r.*, u.username as referred_username 
            FROM referrals r 
            JOIN users u ON r.referred_user_id = u.id 
            WHERE r.id = ? AND r.status = 'pending'
        ");
        $stmt->bind_param("i", $referralId);
        $stmt->execute();
        $referral = $stmt->get_result()->fetch_assoc();
        
        if (!$referral) {
            $conn->rollback();
            return ['success' => false, 'message' => 'Referral not found or already processed'];
        }
        
        // Update referral status
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET status = 'confirmed', confirmed_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $referralId);
        $stmt->execute();
        
        // Give reward to referrer (10 ETB for each confirmed referral)
        $referrerWallet = getUserWallet($referral['referrer_user_id']);
        if ($referrerWallet) {
            $newBalance = $referrerWallet['balance'] + 10.00;
            $stmt = $conn->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
            $stmt->bind_param("di", $newBalance, $referral['referrer_user_id']);
            $stmt->execute();
            
            // Log transaction for referrer
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, currency, description, status) 
                VALUES (?, 'referral_reward', 10.00, 'ETB', ?, 'completed')
            ");
            $description = "Referral reward for " . $referral['referred_username'];
            $stmt->bind_param("is", $referral['referrer_user_id'], $description);
            $stmt->execute();
        }
        
        // Check for moderator upgrade (5+ confirmed referrals)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as confirmed_count 
            FROM referrals 
            WHERE referrer_user_id = ? AND status = 'confirmed'
        ");
        $stmt->bind_param("i", $referral['referrer_user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        $upgradedToModerator = false;
        if ($result['confirmed_count'] >= 5) {
            // Upgrade to moderator
            $stmt = $conn->prepare("UPDATE users SET role = 'moderator' WHERE id = ? AND role = 'player'");
            $stmt->bind_param("i", $referral['referrer_user_id']);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $upgradedToModerator = true;
                logUserActivity($referral['referrer_user_id'], 'role_upgrade', [
                    'old_role' => 'player',
                    'new_role' => 'moderator',
                    'reason' => '5+ confirmed referrals',
                    'referral_count' => $result['confirmed_count']
                ]);
            }
        }
        
        $conn->commit();
        
        $message = 'Referral confirmed! 10 ETB reward added to your wallet.';
        if ($upgradedToModerator) {
            $message .= ' Congratulations! You\'ve been upgraded to Moderator role!';
        }
        
        return [
            'success' => true,
            'message' => $message,
            'reward_amount' => 10.00,
            'currency' => 'ETB',
            'upgraded_to_moderator' => $upgradedToModerator,
            'total_confirmed' => $result['confirmed_count']
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Confirm referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to confirm referral'];
    }
}

/**
 * Get referral milestones and progress
 */
function getReferralMilestones(int $userId): array {
    $conn = getConnection();
    
    try {
        // Get confirmed referrals count
        $stmt = $conn->prepare("
            SELECT COUNT(*) as confirmed_count,
                   SUM(CASE WHEN r.status = 'rewarded' THEN r.reward_amount ELSE 0 END) as total_earned
            FROM referrals r
            WHERE r.referrer_user_id = ? AND r.status IN ('confirmed', 'rewarded')
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        
        $confirmedCount = $stats['confirmed_count'] ?? 0;
        $totalEarned = $stats['total_earned'] ?? 0;
        
        // Define milestones
        $milestones = [
            1 => ['name' => 'First Referral', 'reward' => 10, 'description' => 'Get your first friend to join'],
            3 => ['name' => 'Rising Star', 'reward' => 30, 'description' => '3 friends joined'],
            5 => ['name' => 'Moderator Status', 'reward' => 50, 'description' => 'Become a Moderator!'],
            10 => ['name' => 'Super Referrer', 'reward' => 100, 'description' => '10 friends joined'],
            25 => ['name' => 'Referral Master', 'reward' => 250, 'description' => '25 friends joined']
        ];
        
        // Calculate progress
        $nextMilestone = null;
        $progressToNext = 0;
        
        foreach ($milestones as $count => $milestone) {
            if ($confirmedCount < $count) {
                $nextMilestone = $milestone;
                $nextMilestone['count'] = $count;
                $progressToNext = ($confirmedCount / $count) * 100;
                break;
            }
        }
        
        return [
            'success' => true,
            'confirmed_count' => $confirmedCount,
            'total_earned' => $totalEarned,
            'next_milestone' => $nextMilestone,
            'progress_to_next' => $progressToNext,
            'milestones' => $milestones
        ];
        
    } catch (Exception $e) {
        error_log("Get referral milestones error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to get referral milestones'];
    }
}

?>
