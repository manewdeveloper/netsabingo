<?php
session_start();
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

try {
    // Get current user data
    $currentUser = getCurrentUser();
    if (!$currentUser) {
        throw new Exception("Unable to get current user data");
    }
    
    $userWallet = getUserWallet($currentUser['id']);
    if (!$userWallet) {
        throw new Exception("Unable to get user wallet data");
    }
    $balance = $userWallet['balance'] ?? 0.00;
    
} catch (Exception $e) {
    // Log the error
    error_log("Referrals page error: " . $e->getMessage());
    
    // Show user-friendly error message
    $errorMessage = "An error occurred while loading your referrals: " . $e->getMessage();
    
    // Display error page
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error - NetSa Bingo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #0a192f;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .error-container {
            text-align: center;
            padding: 40px;
            background: rgba(23, 42, 69, 0.8);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .error-title {
            font-size: 32px;
            color: #ef4444;
            margin-bottom: 20px;
        }
        .error-message {
            font-size: 18px;
            margin-bottom: 30px;
        }
        .back-btn {
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        .back-btn:hover {
            background: #16a34a;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-title">⚠️ Error</h1>
        <p class="error-message">' . htmlspecialchars($errorMessage) . '</p>
        <a href="home.php" class="back-btn">← Back to Home</a>
    </div>
</body>
</html>';
    exit();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'get_referral_info':
                echo json_encode(getReferralInfo($currentUser['id']));
                exit;
                
            case 'generate_referral_code':
                echo json_encode(generateUserReferralCode($currentUser['id']));
                exit;
                
            case 'get_referral_stats':
                echo json_encode(getUserReferralStats($currentUser['id']));
                exit;
                
            case 'get_referral_history':
                $page = intval($_POST['page'] ?? 1);
                $limit = intval($_POST['limit'] ?? 10);
                echo json_encode(getUserReferralHistory($currentUser['id'], $page, $limit));
                exit;
                
            case 'share_referral':
                $method = $_POST['method'] ?? 'link';
                echo json_encode(shareReferral($currentUser['id'], $method));
                exit;
                
            case 'get_referral_milestones':
                echo json_encode(getReferralMilestones($currentUser['id']));
                exit;
                
            case 'confirm_referral':
                $referralId = intval($_POST['referral_id'] ?? 0);
                echo json_encode(confirmReferral($referralId));
                exit;
                
            case 'process_referral_bonus':
                $referredUserId = intval($_POST['referred_user_id'] ?? 0);
                $referralCode = $_POST['referral_code'] ?? '';
                echo json_encode(processReferralBonus($referredUserId, $referralCode));
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get user's referral information
function getReferralInfo(int $userId): array {
    $conn = getConnection();
    
    try {
        // Get user's referral code
        $stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!$user || empty($user['referral_code'])) {
            return ['success' => false, 'message' => 'No referral code found'];
        }
        
        // Get referral statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_referrals,
                COUNT(CASE WHEN r.status = 'confirmed' THEN 1 END) as confirmed_referrals,
                COUNT(CASE WHEN r.status = 'rewarded' THEN 1 END) as rewarded_referrals,
                SUM(CASE WHEN r.status = 'rewarded' THEN r.reward_amount ELSE 0 END) as total_earned
            FROM referrals r
            WHERE r.referrer_user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        
        return [
            'success' => true,
            'referral_code' => $user['referral_code'],
            'referral_link' => getReferralLink($user['referral_code']),
            'stats' => $stats
        ];
        
    } catch (Exception $e) {
        error_log("Get referral info error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to get referral information'];
    }
}

// Generate referral code for user
function generateUserReferralCode(int $userId): array {
    $conn = getConnection();
    
    try {
        // Check if user already has a referral code
        $stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user && !empty($user['referral_code'])) {
            return [
                'success' => false, 
                'message' => 'You already have a referral code',
                'referral_code' => $user['referral_code']
            ];
        }
        
        // Generate unique referral code
        $code = generateUniqueReferralCode($conn);
        
        // Update user with referral code
        $stmt = $conn->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
        $stmt->bind_param("si", $code, $userId);
        $stmt->execute();
        
        return [
            'success' => true,
            'message' => 'Referral code generated successfully',
            'referral_code' => $code,
            'referral_link' => getReferralLink($code)
        ];
        
    } catch (Exception $e) {
        error_log("Generate referral code error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to generate referral code'];
    }
}

// Generate unique referral code
function generateUniqueReferralCode($conn): string {
    do {
        $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE referral_code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
    } while ($result['count'] > 0);
    
    return $code;
}

// Get referral link
function getReferralLink(string $code): string {
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    return $baseUrl . "/login.php?ref=" . $code;
}

// Get share page link with referral code
function getShareLink(string $code): string {
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    return $baseUrl . "/share.php?code=" . urlencode($code);
}

// Get user referral statistics
function getUserReferralStats(int $userId): array {
    $conn = getConnection();
    
    try {
        // Basic stats
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_referrals,
                COUNT(CASE WHEN r.status = 'pending' THEN 1 END) as pending_referrals,
                COUNT(CASE WHEN r.status = 'confirmed' THEN 1 END) as confirmed_referrals,
                COUNT(CASE WHEN r.status = 'rewarded' THEN 1 END) as rewarded_referrals,
                COUNT(CASE WHEN r.status = 'rejected' THEN 1 END) as rejected_referrals,
                SUM(CASE WHEN r.status = 'rewarded' THEN r.reward_amount ELSE 0 END) as total_earned
            FROM referrals r
            WHERE r.referrer_user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        
        // Monthly stats
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as this_month,
                SUM(CASE WHEN r.status = 'rewarded' THEN r.reward_amount ELSE 0 END) as this_month_earned
            FROM referrals r
            WHERE r.referrer_user_id = ? 
            AND MONTH(r.created_at) = MONTH(CURRENT_DATE) 
            AND YEAR(r.created_at) = YEAR(CURRENT_DATE)
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $monthlyStats = $stmt->get_result()->fetch_assoc();
        
        // Recent referrals
        $stmt = $conn->prepare("
            SELECT r.created_at, u.username, u.email, r.status, r.reward_amount
            FROM referrals r
            JOIN users u ON r.referred_user_id = u.id
            WHERE r.referrer_user_id = ?
            ORDER BY r.created_at DESC
            LIMIT 5
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $recentReferrals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        return [
            'success' => true,
            'stats' => array_merge($stats, $monthlyStats),
            'recent_referrals' => $recentReferrals
        ];
        
    } catch (Exception $e) {
        error_log("Get user referral stats error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to get referral statistics'];
    }
}

// Get user referral history
function getUserReferralHistory(int $userId, int $page = 1, int $limit = 10): array {
    $conn = getConnection();
    $offset = ($page - 1) * $limit;
    
    try {
        // Get total count
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $total = $stmt->get_result()->fetch_assoc()['total'];
        
        // Get referral history
        $stmt = $conn->prepare("
            SELECT r.*, u.username, u.email, u.created_at as user_joined
            FROM referrals r
            JOIN users u ON r.referred_user_id = u.id
            WHERE r.referrer_user_id = ?
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param("iii", $userId, $limit, $offset);
        $stmt->execute();
        $referrals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        return [
            'success' => true,
            'referrals' => $referrals,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
        
    } catch (Exception $e) {
        error_log("Get user referral history error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to get referral history'];
    }
}

// Share referral
function shareReferral(int $userId, string $method): array {
    $conn = getConnection();
    
    try {
        // Get user's referral code
        $stmt = $conn->prepare("SELECT referral_code FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!$user || empty($user['referral_code'])) {
            return ['success' => false, 'message' => 'No referral code found'];
        }
        
        $referralLink = getReferralLink($user['referral_code']);
        $shareMessage = "Join me on NetSa Bingo and get 10 ETB bonus! Use my referral link: " . $referralLink;
        
        switch ($method) {
            case 'copy':
                return [
                    'success' => true,
                    'message' => 'Referral link copied to clipboard!',
                    'data' => $referralLink
                ];
                
            case 'email':
                return [
                    'success' => true,
                    'message' => 'Opening email client...',
                    'data' => 'mailto:?subject=Join me on NetSa Bingo&body=' . urlencode($shareMessage)
                ];
                
            case 'whatsapp':
                return [
                    'success' => true,
                    'message' => 'Opening WhatsApp...',
                    'data' => 'https://wa.me/?text=' . urlencode($shareMessage)
                ];
                
            case 'facebook':
                return [
                    'success' => true,
                    'message' => 'Opening Facebook...',
                    'data' => 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($referralLink)
                ];
                
            case 'twitter':
                return [
                    'success' => true,
                    'message' => 'Opening Twitter...',
                    'data' => 'https://twitter.com/intent/tweet?text=' . urlencode($shareMessage)
                ];
                
            default:
                return ['success' => false, 'message' => 'Invalid share method'];
        }
        
    } catch (Exception $e) {
        error_log("Share referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to share referral'];
    }
}

// Process referral bonus for new user
function processReferralBonus(int $referredUserId, string $referralCode): array {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get referrer user by referral code
        $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = ? AND status = 'active'");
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
        $stmt->bind_param("ii", $referrerId, $referredUserId);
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
        $stmt->bind_param("iis", $referrerId, $referredUserId, $referralCode);
        $stmt->execute();
        
        // Give 10 ETB bonus to referred user
        $referredWallet = getUserWallet($referredUserId);
        if ($referredWallet) {
            $newBalance = $referredWallet['balance'] + 10.00;
            $stmt = $conn->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
            $stmt->bind_param("di", $newBalance, $referredUserId);
            $stmt->execute();
            
            // Log transaction
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, currency, description, status) 
                VALUES (?, 'referral_bonus', 10.00, 'ETB', 'Referral signup bonus', 'completed')
            ");
            $stmt->bind_param("i", $referredUserId);
            $stmt->execute();
        }
        
        // Update referred user's referrer info
        $stmt = $conn->prepare("UPDATE users SET referred_by_user_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $referrerId, $referredUserId);
        $stmt->execute();
        
        // Check if referrer has 5+ confirmed referrals and upgrade to moderator
        $stmt = $conn->prepare("
            SELECT COUNT(*) as confirmed_count 
            FROM referrals 
            WHERE referrer_user_id = ? AND status = 'confirmed'
        ");
        $stmt->bind_param("i", $referrerId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['confirmed_count'] >= 5) {
            // Upgrade user to moderator
            $stmt = $conn->prepare("UPDATE users SET role = 'moderator' WHERE id = ? AND role = 'player'");
            $stmt->bind_param("i", $referrerId);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                // Log role upgrade
                logUserActivity($referrerId, 'role_upgrade', [
                    'old_role' => 'player',
                    'new_role' => 'moderator',
                    'reason' => '5+ confirmed referrals'
                ]);
            }
        }
        
        $conn->commit();
        
        return [
            'success' => true,
            'message' => 'Referral bonus processed successfully!',
            'bonus_amount' => 10.00,
            'currency' => 'ETB'
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Process referral bonus error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to process referral bonus'];
    }
}

// Confirm referral and give reward to referrer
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

// Get referral milestones and progress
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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSa Bingo - My Referrals</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Variables */
        :root {
            --primary: #007bff;
            --secondary: #6c757d;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --border: #dee2e6;
            --success: #28a745;
            --error: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* Header Navigation (Same as home.php) */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #1e293b, #334135);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid var(--accent-green);
            z-index: 1000;
            padding: 16px 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-circle {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--accent-green), #10b981);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 20px;
            color: white;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.4);
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        /* Navigation Links */
        .nav-links {
            display: flex;
            gap: 32px;
            list-style: none;
        }

        .nav-link {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            padding: 8px 16px;
            border-radius: 8px;
            position: relative;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent-green);
            color: var(--accent-green);
        }

        .nav-link.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        /* Right Side Actions */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* Language Selector */
        .lang-selector {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .lang-selector:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
        }

        /* User Profile */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-green);
        }

        .user-avatar {
            width: 24px;
            height: 24px;
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: var(--bg-primary);
        }

        .profile-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            min-width: 160px;
            z-index: 1001;
            margin-top: 8px;
            display: none;
        }

        .profile-menu-item {
            display: block;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            transition: background 0.3s ease;
            font-size: 14px;
        }

        .profile-menu-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* Balance Button */
        .balance-btn {
            background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
            color: var(--bg-primary);
            border: 2px solid rgba(251, 191, 36, 0.3);
            padding: 12px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(251, 191, 36, 0.3);
        }

        .balance-btn:hover {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        /* Main Content */
        main {
            margin-top: 76px;
            min-height: calc(100vh - 76px);
            padding: 40px;
        }


        .referrals-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .referrals-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .referrals-title {
            font-size: 48px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-green));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .referrals-subtitle {
            font-size: 20px;
            color: var(--text-secondary);
        }

        /* Referral Code Section */
        .referral-code-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            margin-bottom: 40px;
        }

        .code-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .code-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .code-subtitle {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .code-inputs {
            display: grid;
            gap: 16px;
            margin-bottom: 24px;
        }

        .input-group {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .input-wrapper {
            flex: 1;
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 16px;
        }

        .code-input {
            width: 100%;
            padding: 16px 16px 16px 48px;
            background: var(--bg-tertiary);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .code-input:focus {
            outline: none;
            border-color: var(--accent-green);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }

        .copy-btn {
            background: var(--accent-green);
            color: white;
            border: none;
            padding: 16px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .copy-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.4);
        }

        .generate-section {
            text-align: center;
            margin-bottom: 24px;
        }

        .generate-btn {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .generate-btn:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.4);
        }

        /* Share Section */
        .share-section {
            border-top: 1px solid var(--border-color);
            padding-top: 24px;
        }

        .share-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 16px;
            text-align: center;
        }

        .share-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .share-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
        }

        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
        }

        .share-email {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .share-whatsapp {
            background: linear-gradient(135deg, #25d366, #128c7e);
        }

        .share-facebook {
            background: linear-gradient(135deg, #1877f2, #0c5bda);
        }

        .share-twitter {
            background: linear-gradient(135deg, #1da1f2, #0c85d0);
        }

        /* Stats Overview */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .overview-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            box-shadow: var(--shadow-card);
        }

        .overview-value {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .overview-value.total {
            color: var(--accent-blue);
        }

        .overview-value.pending {
            color: var(--accent-gold);
        }

        .overview-value.confirmed {
            color: var(--accent-green);
        }

        .overview-value.earned {
            color: var(--accent-gold);
        }

        .overview-label {
            font-size: 14px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Recent Referrals */
        .recent-referrals {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 24px;
        }

        .referral-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .referral-item {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .referral-item:hover {
            background: rgba(255, 255, 255, 0.02);
            transform: translateY(-2px);
        }

        .referral-user {
            flex: 1;
        }

        .referral-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .referral-email {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .referral-status {
            text-align: right;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .status-badge.pending {
            background: rgba(251, 191, 36, 0.2);
            color: var(--accent-gold);
            border: 1px solid var(--accent-gold);
        }

        .status-badge.confirmed {
            background: rgba(59, 130, 246, 0.2);
            color: var(--accent-blue);
            border: 1px solid var(--accent-blue);
        }

        .status-badge.rewarded {
            background: rgba(34, 197, 94, 0.2);
            color: var(--accent-green);
            border: 1px solid var(--accent-green);
        }

        .referral-date {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Referral History Table */
        .history-table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            margin-bottom: 40px;
        }

        /* Milestones Section */
        .milestones-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 32px;
            box-shadow: var(--shadow-card);
            margin-bottom: 40px;
        }

        .milestone-progress {
            margin-bottom: 32px;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .next-milestone {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .progress-percentage {
            font-size: 16px;
            font-weight: 500;
            color: var(--accent-green);
        }

        .progress-bar-container {
            width: 100%;
            height: 12px;
            background: var(--bg-tertiary);
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent-green), #16a34a);
            border-radius: 6px;
            transition: width 1s ease;
        }

        .progress-text {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .milestone-list {
            display: grid;
            gap: 16px;
        }

        .milestone-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .milestone-item:hover {
            background: rgba(255, 255, 255, 0.02);
            transform: translateY(-2px);
        }

        .milestone-item.completed {
            background: rgba(34, 197, 94, 0.1);
            border-color: var(--accent-green);
        }

        .milestone-item.current {
            background: rgba(59, 130, 246, 0.1);
            border-color: var(--accent-blue);
        }

        .milestone-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            flex-shrink: 0;
        }

        .milestone-item.completed .milestone-icon {
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
        }

        .milestone-item.current .milestone-icon {
            background: linear-gradient(135deg, var(--accent-blue), #2563eb);
        }

        .milestone-item:not(.completed):not(.current) .milestone-icon {
            background: var(--bg-secondary);
            color: var(--text-muted);
        }

        .milestone-content {
            flex: 1;
        }

        .milestone-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .milestone-description {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .milestone-reward {
            font-size: 14px;
            font-weight: 500;
            color: var(--accent-gold);
        }

        .milestone-status {
            text-align: right;
        }

        .milestone-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .milestone-badge.completed {
            background: rgba(34, 197, 94, 0.2);
            color: var(--accent-green);
            border: 1px solid var(--accent-green);
        }

        .milestone-badge.current {
            background: rgba(59, 130, 246, 0.2);
            color: var(--accent-blue);
            border: 1px solid var(--accent-blue);
        }

        .milestone-badge.locked {
            background: rgba(100, 116, 139, 0.2);
            color: var(--text-muted);
            border: 1px solid var(--text-muted);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .table-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* Table Styles */
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table thead {
            border-bottom: 2px solid var(--border-color);
        }

        .history-table th {
            text-align: left;
            padding: 16px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .history-table td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 14px;
        }

        .history-table tbody tr {
            transition: background 0.3s ease;
        }

        .history-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 32px;
        }

        .pagination-btn {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .pagination-btn:hover {
            background: #2d4a6f;
        }

        .pagination-btn.active {
            background: var(--accent-green);
            color: white;
            border-color: var(--accent-green);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            font-size: 64px;
            color: var(--text-muted);
            margin-bottom: 16px;
        }

        .empty-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .empty-desc {
            font-size: 16px;
            color: var(--text-secondary);
            margin-bottom: 24px;
        }

        /* Toast Notification */
        .toast-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1050;
        }

        .toast {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-card);
            min-width: 300px;
            backdrop-filter: blur(10px);
        }

        .toast-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            border-radius: 12px 12px 0 0;
        }

        .toast-body {
            padding: 16px 20px;
            color: var(--text-primary);
        }

        .toast-close {
            margin-left: auto;
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 16px;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .toast-close:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            nav {
                padding: 0 20px;
            }
            
            .nav-links {
                gap: 20px;
            }
            
            .nav-link {
                font-size: 14px;
            }
            
            .nav-actions {
                gap: 16px;
            }
            
            main {
                padding: 20px;
            }
            
            .referrals-title {
                font-size: 36px;
            }
            
            .referrals-subtitle {
                font-size: 18px;
            }
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
            
            .history-table-container {
                padding: 20px;
                overflow-x: auto;
            }
            
            .history-table {
                min-width: 600px;
            }
            
            .table-header {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .nav-links {
                display: none;
            }
            
            main {
                padding: 16px;
            }
            
            .referrals-title {
                font-size: 28px;
            }
            
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .overview-card {
                padding: 20px;
            }
            
            .overview-value {
                font-size: 24px;
            }
            
            .history-table th,
            .history-table td {
                padding: 12px 8px;
                font-size: 12px;
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            /* Mobile Header */
            .mobile-header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e193b, #334155);
                border-bottom: 2px solid var(--accent-green);
                z-index: 999;
                padding: 12px 20px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .mobile-logo {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .mobile-logo-circle {
                width: 32px;
                height: 32px;
                background: linear-gradient(135deg, var(--accent-green), #10b981);
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 700;
                font-size: 16px;
                color: white;
                box-shadow: 0 2px 8px rgba(34, 197, 94, 0.4);
            }
            
            .mobile-header-actions {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            
            .mobile-referral-header {
                background: linear-gradient(135deg, var(--accent-green), #10b981);
                color: white;
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 4px;
                border: 2px solid rgba(34, 197, 94, 0.3);
            }
            
            .mobile-referral-header:hover {
                background: linear-gradient(135deg, #16a34a, #15803d);
            }
            
            .mobile-profile-btn {
                background: rgba(255, 255, 255, 0.1);
                color: var(--text-primary);
                border: 1px solid rgba(255, 255, 255, 0.2);
                padding: 8px;
                border-radius: 8px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .mobile-profile-btn:hover {
                background: rgba(255, 255, 255, 0.15);
                border-color: var(--accent-green);
            }
            
            .mobile-user-avatar {
                width: 20px;
                height: 20px;
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: 600;
                color: var(--bg-primary);
            }
            
            /* Hide desktop header */
            header {
                display: none !important;
            }
            
            /* Mobile Bottom Navigation */
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e293b, #334155);
                border-top: 2px solid var(--accent-green);
                z-index: 1000;
                padding: 12px 0;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
                display: flex;
                justify-content: space-around;
                align-items: center;
            }
            
            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
                padding: 8px 12px;
                border-radius: 8px;
                background: rgba(255, 255, 255, 0.05);
                border: 1px solid transparent;
                min-width: 60px;
                text-decoration: none;
                color: inherit;
            }
            
            .mobile-nav-item:hover {
                background: rgba(255, 255, 255, 0.1);
                border-color: var(--accent-green);
            }
            
            .mobile-nav-item.active {
                background: var(--accent-green);
                color: white;
                border-color: var(--accent-green);
            }
            
            .mobile-nav-icon {
                font-size: 18px;
                color: var(--text-primary);
            }
            
            .mobile-nav-item.active .mobile-nav-icon {
                color: white;
            }
            
            .mobile-nav-text {
                font-size: 11px;
                font-weight: 500;
                color: var(--text-primary);
            }
            
            .mobile-nav-item.active .mobile-nav-text {
                color: white;
            }
            
            /* Mobile Balance Display */
            .mobile-balance {
                background: linear-gradient(135deg, var(--accent-gold), #f59e0b);
                color: var(--bg-primary);
                padding: 8px 12px;
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 4px;
                cursor: pointer;
            }
            
            .mobile-balance:hover {
                background: linear-gradient(135deg, #f59e0b, #d97706);
            }
            
            main {
                margin-top: 60px !important;
                margin-bottom: 80px !important;
                padding: 20px;
            }
        }

        @media (max-width: 480px) {
            .mobile-nav-text {
                font-size: 10px;
            }
            
            .mobile-nav-item {
                min-width: 50px;
                padding: 6px 8px;
            }
            
            .mobile-nav-icon {
                font-size: 16px;
            }
        }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-card);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        .modal-close {
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 18px;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }

        .modal-body {
            padding: 24px;
        }

        .share-preview {
            text-align: center;
            margin-bottom: 24px;
        }

        .referral-bonus-info {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(251, 191, 36, 0.1));
            border: 1px solid var(--accent-green);
            border-radius: 12px;
            padding: 20px;
        }

        .referral-bonus-info i {
            font-size: 32px;
            color: var(--accent-green);
            margin-bottom: 12px;
        }

        .referral-bonus-info h4 {
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .referral-bonus-info p {
            color: var(--text-secondary);
            margin: 0;
        }

        .share-options h5 {
            color: var(--text-primary);
            margin-bottom: 16px;
            font-size: 16px;
            font-weight: 600;
        }

        .share-buttons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .share-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 16px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .share-option:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateY(-2px);
            border-color: var(--accent-green);
        }

        .share-option i {
            font-size: 20px;
            color: var(--accent-green);
        }

        .referral-link-display label {
            display: block;
            color: var(--text-primary);
            font-weight: 500;
            margin-bottom: 8px;
        }

        .link-input-group {
            display: flex;
            gap: 8px;
        }

        .link-input-group input {
            flex: 1;
            padding: 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 14px;
        }

        .link-input-group button {
            padding: 12px 16px;
            background: var(--accent-green);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .link-input-group button:hover {
            background: #16a34a;
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header>
        <nav>
            <!-- Logo -->
            <div class="logo">
                <div class="logo-circle">N</div>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="home.php" class="nav-link">Home</a></li>
                <li><a href="leaderboard.php" class="nav-link">Leaderboards</a></li>
                <li><a href="referrals.php" class="nav-link active">Referrals</a></li>
                <li><a href="#" class="nav-link">Contact</a></li>
                <li><a href="#" class="nav-link">How To Play</a></li>
            </ul>

            <!-- Right Side Actions -->
            <div class="nav-actions">
                <!-- Language Selector -->
                <button class="lang-selector" onclick="toggleLanguage()">
                    <i class="fas fa-globe"></i>
                    <span id="currentLang">ENG</span>
                    <i class="fas fa-chevron-down"></i>
                </button>

                <!-- User Profile -->
                <div class="profile-dropdown">
                    <button class="profile-btn" onclick="toggleProfile()">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['username'] ?? 'cheream1'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div id="profileMenu" class="profile-menu">
                        <a href="wallet.php" class="profile-menu-item">Wallet</a>
                        <a href="profile.php" class="profile-menu-item">Profile</a>
                        <a href="history.php" class="profile-menu-item">History</a>
                        <a href="referrals.php" class="profile-menu-item">Referrals</a>
                        <a href="logout.php" class="profile-menu-item">Log out</a>
                    </div>
                </div>

                <!-- Balance Button -->
                <button class="balance-btn" onclick="goToWallet()">
                    ETB <?php echo number_format($balance, 2); ?>
                </button>
            </div>
        </nav>
    </header>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <!-- Mobile Logo -->
        <div class="mobile-logo">
            <div class="mobile-logo-circle">N</div>
        </div>

        <!-- Mobile Header Actions -->
        <div class="mobile-header-actions">
            <!-- Mobile Referral Button -->
            <button class="mobile-referral-header" onclick="goToReferral()">
                <i class="fas fa-gift"></i>
                <span>Referral</span>
            </button>

            <!-- Mobile Profile Button -->
            <button class="mobile-profile-btn" onclick="goToProfile()">
                <div class="mobile-user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'U', 0, 2)); ?>
                </div>
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <main>
        <div class="referrals-container">
            <!-- Referrals Header -->
            <div class="referrals-header">
                <h1 class="referrals-title">My Referrals</h1>
                <p class="referrals-subtitle">Invite friends and earn rewards together!</p>
            </div>

            <!-- Referral Code Section -->
            <div class="referral-code-section">
                <div class="code-header">
                    <h3 class="code-title">Your Referral Code</h3>
                    <p class="code-subtitle">Share this code with friends to earn rewards</p>
                </div>
                
                <div class="code-inputs">
                    <div class="input-group">
                        <div class="input-wrapper">
                            <i class="fas fa-code input-icon"></i>
                            <input type="text" id="referralCode" class="code-input" readonly placeholder="No code generated">
                        </div>
                        <button class="copy-btn" onclick="copyReferralCode()">
                            <i class="fas fa-copy"></i>
                            Copy Code
                        </button>
                    </div>
                    
                    <div class="input-group">
                        <div class="input-wrapper">
                            <i class="fas fa-link input-icon"></i>
                            <input type="text" id="referralLink" class="code-input" readonly placeholder="No code generated">
                        </div>
                        <button class="copy-btn" onclick="copyReferralLink()">
                            <i class="fas fa-link"></i>
                            Copy Link
                        </button>
                    </div>
                </div>
                
                <div class="generate-section">
                    <button class="generate-btn" onclick="generateReferralCode()" id="generateBtn">
                        <i class="fas fa-plus"></i>
                        Generate Referral Code
                    </button>
                </div>
                
                <!-- Share Section -->
                <div class="share-section">
                    <h6 class="share-title">Share your referral:</h6>
                    <div class="share-buttons">
                        <button class="share-btn share-email" onclick="showShareModal()">
                            <i class="fas fa-share-alt"></i>
                            <span>Share Referral</span>
                        </button>
                        <button class="share-btn share-whatsapp" onclick="shareReferral('whatsapp')">
                            <i class="fab fa-whatsapp"></i>
                            <span>WhatsApp</span>
                        </button>
                        <button class="share-btn share-facebook" onclick="shareReferral('facebook')">
                            <i class="fab fa-facebook"></i>
                            <span>Facebook</span>
                        </button>
                        <button class="share-btn share-twitter" onclick="shareReferral('twitter')">
                            <i class="fab fa-twitter"></i>
                            <span>Twitter</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="stats-overview">
                <div class="overview-card">
                    <div class="overview-value total" id="totalReferrals">0</div>
                    <div class="overview-label">Total Referrals</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value pending" id="pendingReferrals">0</div>
                    <div class="overview-label">Pending</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value confirmed" id="confirmedReferrals">0</div>
                    <div class="overview-label">Confirmed</div>
                </div>
                <div class="overview-card">
                    <div class="overview-value earned" id="totalEarned">0 ETB</div>
                    <div class="overview-label">Total Earned</div>
                </div>
            </div>

            <!-- Referral Milestones -->
            <div class="milestones-section">
                <h3 class="section-title">Referral Milestones</h3>
                <div id="milestonesContent">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h4 class="empty-title">Loading Milestones...</h4>
                        <p class="empty-desc">Track your progress to unlock rewards!</p>
                    </div>
                </div>
            </div>

            <!-- Recent Referrals -->
            <div class="recent-referrals">
                <h3 class="section-title">Recent Referrals</h3>
                <div id="recentReferrals">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="empty-title">No Referrals Yet</h4>
                        <p class="empty-desc">Start sharing your referral code to see your referrals here!</p>
                    </div>
                </div>
            </div>

            <!-- Referral History Table -->
            <div class="history-table-container">
                <div class="table-header">
                    <h2 class="table-title">Referral History</h2>
                </div>

                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Reward</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="referralHistoryBody">
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-icon">
                                            <i class="fas fa-history"></i>
                                        </div>
                                        <h4 class="empty-title">No History Yet</h4>
                                        <p class="empty-desc">Your referral history will appear here</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="pagination" id="pagination"></div>
            </div>
        </div>
    </main>

    <!-- Toast Notification -->
    <div class="toast-container">
        <div id="liveToast" class="toast" role="alert">
            <div class="toast-header">
                <i class="fas fa-check-circle text-success me-2"></i>
                <strong class="me-auto">Success</strong>
                <button type="button" class="toast-close" onclick="hideToast()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="toast-body" id="toastMessage">
                Operation completed successfully!
            </div>
        </div>
    </div>

    <!-- Referral Share Modal -->
    <div id="shareModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Share Your Referral Code</h3>
                <button class="modal-close" onclick="closeShareModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="share-preview">
                    <div class="referral-bonus-info">
                        <i class="fas fa-gift"></i>
                        <h4>Your friends get <strong>10 ETB</strong> bonus!</h4>
                        <p>You earn <strong>10 ETB</strong> for each confirmed referral</p>
                    </div>
                </div>
                
                <div class="share-options">
                    <h5>Choose how to share:</h5>
                    <div style="margin-bottom: 20px; text-align: center;">
                        <a href="#" id="openSharePageBtn" style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white; padding: 14px 28px; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-weight: 600;">
                            <i class="fas fa-share-alt"></i>
                            <span>Open Share Page (All Social Media)</span>
                        </a>
                    </div>
                    <div class="share-buttons-grid">
                        <button class="share-option" onclick="shareReferral('copy')">
                            <i class="fas fa-copy"></i>
                            <span>Copy Link</span>
                        </button>
                        <button class="share-option" onclick="shareReferral('whatsapp')">
                            <i class="fab fa-whatsapp"></i>
                            <span>WhatsApp</span>
                        </button>
                        <button class="share-option" onclick="shareReferral('facebook')">
                            <i class="fab fa-facebook"></i>
                            <span>Facebook</span>
                        </button>
                        <button class="share-option" onclick="shareReferral('twitter')">
                            <i class="fab fa-twitter"></i>
                            <span>Twitter</span>
                        </button>
                        <button class="share-option" onclick="shareReferral('telegram')">
                            <i class="fab fa-telegram"></i>
                            <span>Telegram</span>
                        </button>
                        <button class="share-option" onclick="generateQRCode()">
                            <i class="fas fa-qrcode"></i>
                            <span>QR Code</span>
                        </button>
                    </div>
                </div>
                
                <div class="referral-link-display">
                    <label>Your Referral Link:</label>
                    <div class="link-input-group">
                        <input type="text" id="modalReferralLink" readonly>
                        <button onclick="copyModalLink()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" role="navigation" aria-label="Mobile navigation">
        <!-- Home -->
        <a href="home.php" class="mobile-nav-item">
            <i class="fas fa-home mobile-nav-icon"></i>
            <span class="mobile-nav-text">Home</span>
        </a>
        
        <!-- Leaderboard -->
        <a href="#" class="mobile-nav-item">
            <i class="fas fa-trophy mobile-nav-icon"></i>
            <span class="mobile-nav-text">Leaderboard</span>
        </a>
        
        <!-- Balance -->
        <div class="mobile-balance" onclick="goToWallet()">
            <i class="fas fa-coins"></i>
            <span>ETB <?php echo number_format($balance, 2); ?></span>
        </div>
        
        <!-- Profile -->
        <a href="profile.php" class="mobile-nav-item">
            <i class="fas fa-user mobile-nav-icon"></i>
            <span class="mobile-nav-text">Profile</span>
        </a>
        
        <!-- Menu -->
        <a href="#" class="mobile-nav-item" onclick="toggleMobileMenu(); return false;">
            <i class="fas fa-bars mobile-nav-icon"></i>
            <span class="mobile-nav-text">Menu</span>
        </a>
    </div>

    <script>
    // Profile Dropdown Toggle
    function toggleProfile() {
        const menu = document.getElementById('profileMenu');
        menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    // Language Toggle
    function toggleLanguage() {
        const langElement = document.getElementById('currentLang');
        langElement.textContent = langElement.textContent === 'ENG' ? 'Amh' : 'ENG';
    }

    // Mobile Menu Toggle
    function toggleMobileMenu() {
        // Create mobile menu overlay if it doesn't exist
        let mobileMenu = document.getElementById('mobileMenuOverlay');
        if (!mobileMenu) {
            mobileMenu = document.createElement('div');
            mobileMenu.id = 'mobileMenuOverlay';
            mobileMenu.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.9);
                z-index: 2000;
                display: none;
                padding: 60px 20px;
            `;
            
            mobileMenu.innerHTML = `
                <div style="display: flex; flex-direction: column; gap: 20px; max-width: 300px; margin: 0 auto;">
                    <a href="home.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Home</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Contact</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Leaderboard</a>
                    <a href="#" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">How To Play</a>
                    <a href="referrals.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Referral</a>
                    <a href="wallet.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Wallet</a>
                    <a href="profile.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">Profile</a>
                    <a href="history.php" style="color: white; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 8px;">History</a>
                    <a href="logout.php" style="color: #ef4444; text-decoration: none; font-size: 18px; padding: 15px; background: rgba(239,68,68,0.1); border-radius: 8px;">Log out</a>
                    <button onclick="toggleMobileMenu()" style="background: var(--accent-green); color: white; border: none; padding: 15px; border-radius: 8px; font-size: 18px; cursor: pointer;">Close</button>
                </div>
            `;
            document.body.appendChild(mobileMenu);
        }
        
        mobileMenu.style.display = mobileMenu.style.display === 'none' ? 'block' : 'none';
    }

    // Go to Wallet
    function goToWallet() {
        window.location.href = 'wallet.php';
    }

    // Go to Referral
    function goToReferral() {
        window.location.href = 'referrals.php';
    }

    // Go to Profile
    function goToProfile() {
        window.location.href = 'profile.php';
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const profileDropdown = document.querySelector('.profile-dropdown');
        if (!profileDropdown.contains(event.target)) {
            document.getElementById('profileMenu').style.display = 'none';
        }
    });

    // Referral functionality
    let currentPage = 1;
    const limit = 10;

    // Load referral information
    function loadReferralInfo() {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_referral_info'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('referralCode').value = data.referral_code;
                document.getElementById('referralLink').value = data.referral_link;
                document.getElementById('generateBtn').style.display = 'none';
                updateStats(data.stats);
            } else {
                // Show generate button if no referral code
                document.getElementById('generateBtn').style.display = 'block';
                document.getElementById('referralCode').value = 'No code generated';
                document.getElementById('referralLink').value = 'No code generated';
            }
        })
        .catch(error => {
            console.error('Error loading referral info:', error);
        });
    }

    // Load referral statistics
    function loadReferralStats() {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_referral_stats'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStats(data.stats);
                renderRecentReferrals(data.recent_referrals);
            }
        })
        .catch(error => {
            console.error('Error loading referral stats:', error);
        });
    }

    // Update statistics display
    function updateStats(stats) {
        document.getElementById('totalReferrals').textContent = stats.total_referrals || 0;
        document.getElementById('pendingReferrals').textContent = stats.pending_referrals || 0;
        document.getElementById('confirmedReferrals').textContent = stats.confirmed_referrals || 0;
        document.getElementById('totalEarned').textContent = (stats.total_earned || 0).toFixed(2) + ' ETB';
    }

    // Load referral milestones
    function loadReferralMilestones() {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_referral_milestones'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderMilestones(data);
            }
        })
        .catch(error => {
            console.error('Error loading referral milestones:', error);
        });
    }

    // Render milestones
    function renderMilestones(data) {
        const container = document.getElementById('milestonesContent');
        
        let html = '';
        
        // Progress section
        if (data.next_milestone) {
            html += `
                <div class="milestone-progress">
                    <div class="progress-header">
                        <div class="next-milestone">Next: ${data.next_milestone.name}</div>
                        <div class="progress-percentage">${Math.round(data.progress_to_next)}%</div>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" style="width: ${data.progress_to_next}%"></div>
                    </div>
                    <div class="progress-text">${data.confirmed_count} / ${data.next_milestone.count} referrals</div>
                </div>
            `;
        }
        
        // Milestones list
        html += '<div class="milestone-list">';
        
        Object.entries(data.milestones).forEach(([count, milestone]) => {
            const isCompleted = data.confirmed_count >= parseInt(count);
            const isCurrent = data.next_milestone && data.next_milestone.count === parseInt(count);
            
            let statusClass = 'locked';
            let statusText = 'Locked';
            let icon = 'fa-lock';
            
            if (isCompleted) {
                statusClass = 'completed';
                statusText = 'Completed';
                icon = 'fa-check';
            } else if (isCurrent) {
                statusClass = 'current';
                statusText = 'In Progress';
                icon = 'fa-star';
            }
            
            html += `
                <div class="milestone-item ${statusClass}">
                    <div class="milestone-icon">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="milestone-content">
                        <div class="milestone-name">${milestone.name}</div>
                        <div class="milestone-description">${milestone.description}</div>
                        <div class="milestone-reward">Reward: ${milestone.reward} ETB</div>
                    </div>
                    <div class="milestone-status">
                        <span class="milestone-badge ${statusClass}">${statusText}</span>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        
        container.innerHTML = html;
    }

    // Show share modal
    function showShareModal() {
        const modal = document.getElementById('shareModal');
        const referralLink = document.getElementById('referralLink').value;
        const referralCode = document.getElementById('referralCode').value;
        
        if (referralLink && referralLink !== 'No code generated' && referralCode && referralCode !== 'No code generated') {
            document.getElementById('modalReferralLink').value = referralLink;
            // Update share page button link
            const sharePageBtn = document.getElementById('openSharePageBtn');
            if (sharePageBtn) {
                sharePageBtn.href = 'share.php?code=' + encodeURIComponent(referralCode);
            }
            modal.style.display = 'flex';
        } else {
            showToast('Please generate a referral code first', 'error');
        }
    }

    // Close share modal
    function closeShareModal() {
        document.getElementById('shareModal').style.display = 'none';
    }

    // Copy modal link
    function copyModalLink() {
        const input = document.getElementById('modalReferralLink');
        input.select();
        document.execCommand('copy');
        showToast('Referral link copied to clipboard!');
    }

    // Generate QR code (placeholder)
    function generateQRCode() {
        const referralLink = document.getElementById('modalReferralLink').value;
        if (referralLink) {
            // You can integrate a QR code library here
            showToast('QR code feature coming soon!');
        }
    }

    // Render recent referrals
    function renderRecentReferrals(referrals) {
        const container = document.getElementById('recentReferrals');
        
        if (referrals.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h4 class="empty-title">No Referrals Yet</h4>
                    <p class="empty-desc">Start sharing your referral code to earn rewards!</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = referrals.map(referral => `
            <div class="referral-item">
                <div class="referral-user">
                    <div class="referral-name">${referral.username}</div>
                    <div class="referral-email">${referral.email}</div>
                </div>
                <div class="referral-status">
                    <span class="status-badge ${referral.status}">${referral.status}</span>
                    <div class="referral-date">${formatDate(referral.created_at)}</div>
                </div>
            </div>
        `).join('');
    }

    // Load referral history
    function loadReferralHistory(page = 1) {
        currentPage = page;
        
        const formData = new FormData();
        formData.append('action', 'get_referral_history');
        formData.append('page', page);
        formData.append('limit', limit);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderReferralHistory(data.referrals);
                renderPagination(data);
            }
        })
        .catch(error => {
            console.error('Error loading referral history:', error);
        });
    }

    // Render referral history table
    function renderReferralHistory(referrals) {
        const tbody = document.getElementById('referralHistoryBody');
        
        if (referrals.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h4 class="empty-title">No referrals found</h4>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = referrals.map(referral => `
            <tr>
                <td><strong>${referral.username}</strong></td>
                <td>${referral.email}</td>
                <td>
                    <span class="status-badge ${referral.status}">
                        ${referral.status.charAt(0).toUpperCase() + referral.status.slice(1)}
                    </span>
                </td>
                <td><strong>$${parseFloat(referral.reward_amount).toFixed(2)}</strong></td>
                <td><small>${formatDate(referral.created_at)}</small></td>
            </tr>
        `).join('');
    }

    // Format date
    function formatDate(dateString) {
        return new Date(dateString).toLocaleDateString();
    }

    // Render pagination
    function renderPagination(data) {
        const pagination = document.getElementById('pagination');
        const { page, total_pages, total } = data;
        
        if (total_pages <= 1) {
            pagination.innerHTML = '';
            return;
        }
        
        let paginationHTML = '';
        
        // Previous
        if (page > 1) {
            paginationHTML += `<a href="#" class="pagination-btn" onclick="loadReferralHistory(${page - 1})">
                <i class="fas fa-chevron-left"></i> Previous
            </a>`;
        }
        
        // Page numbers
        const startPage = Math.max(1, page - 2);
        const endPage = Math.min(total_pages, page + 2);
        
        for (let i = startPage; i <= endPage; i++) {
            const active = i === page ? 'active' : '';
            paginationHTML += `<a href="#" class="pagination-btn ${active}" onclick="loadReferralHistory(${i})">${i}</a>`;
        }
        
        // Next
        if (page < total_pages) {
            paginationHTML += `<a href="#" class="pagination-btn" onclick="loadReferralHistory(${page + 1})">
                Next <i class="fas fa-chevron-right"></i>
            </a>`;
        }
        
        pagination.innerHTML = paginationHTML;
    }

    // Generate referral code
    function generateReferralCode() {
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=generate_referral_code'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('referralCode').value = data.referral_code;
                document.getElementById('referralLink').value = data.referral_link;
                document.getElementById('generateBtn').style.display = 'none';
                showToast(data.message);
                loadReferralStats();
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error generating referral code:', error);
            showToast('Failed to generate referral code', 'error');
        });
    }

    // Copy referral code
    function copyReferralCode() {
        const codeInput = document.getElementById('referralCode');
        codeInput.select();
        document.execCommand('copy');
        showToast('Referral code copied to clipboard!');
    }

    // Copy referral link
    function copyReferralLink() {
        const linkInput = document.getElementById('referralLink');
        linkInput.select();
        document.execCommand('copy');
        showToast('Referral link copied to clipboard!');
    }

    // Share referral
    function shareReferral(method) {
        const formData = new FormData();
        formData.append('action', 'share_referral');
        formData.append('method', method);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (method === 'copy') {
                    showToast(data.message);
                } else {
                    window.open(data.data, '_blank');
                }
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error sharing referral:', error);
            showToast('Failed to share referral', 'error');
        });
    }

    // Show toast notification
    function showToast(message, type = 'success') {
        const toast = document.getElementById('liveToast');
        const toastMessage = document.getElementById('toastMessage');
        const toastHeader = toast.querySelector('.toast-header i');
        
        toastMessage.textContent = message;
        
        // Update icon based on type
        toastHeader.className = type === 'success' ? 'fas fa-check-circle text-success me-2' : 'fas fa-exclamation-circle text-danger me-2';
        toast.querySelector('.toast-header strong').textContent = type === 'success' ? 'Success' : 'Error';
        
        // Show toast
        toast.style.display = 'block';
        
        // Auto hide after 3 seconds
        setTimeout(() => {
            hideToast();
        }, 3000);
    }

    // Hide toast
    function hideToast() {
        const toast = document.getElementById('liveToast');
        toast.style.display = 'none';
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadReferralInfo();
        loadReferralStats();
        loadReferralHistory();
        loadReferralMilestones();
        
        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                loadReferralInfo();
                loadReferralStats();
                loadReferralHistory();
                loadReferralMilestones();
                showToast('Data refreshed successfully!');
            }
        });
        
        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('shareModal');
            if (e.target === modal) {
                closeShareModal();
            }
        });
    });
    </script>
</body>
</html>

<!-- Toast Notification -->
<div class="toast-container">
    <div id="liveToast" class="toast" role="alert">
        <div class="toast-header">
            <i class="fas fa-check-circle text-success me-2"></i>
            <strong class="me-auto">Success</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="toastMessage">
            Operation completed successfully!
        </div>
    </div>
</div>

<!-- Custom CSS Styles -->
<style>
/* CSS Variables */
:root {
    --primary: #007bff;
    --secondary: #6c757d;
    --light: #f8f9fa;
    --dark: #343a40;
    --white: #ffffff;
    --border: #dee2e6;
    --success: #28a745;
    --error: #dc3545;
    --warning: #ffc107;
    --info: #17a2b8;
}

/* Reset and Base Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0a192f 0%, #172a45 100%);
    color: #ffffff;
    line-height: 1.6;
    min-height: 100vh;
}

/* Main Container */
.main-container {
    min-height: 100vh;
    padding-top: 76px;
}

.content-wrapper {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
}

/* Page Hero Section */
.page-hero {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    padding: 4rem 0 2rem;
    position: relative;
    overflow: hidden;
}

.hero-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.hero-title {
    font-size: 3rem;
    font-weight: 700;
    color: white;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
}

.hero-subtitle {
    font-size: 1.2rem;
    color: rgba(255, 255, 255, 0.9);
    margin: 0;
}

.hero-waves {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 120px;
}

/* Referral Code Card */
.referral-code-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: var(--shadow-xl);
    margin-bottom: 2rem;
    overflow: hidden;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.card-header-gradient {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 2rem;
    color: white;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.header-icon {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.header-text h3 {
    margin: 0 0 0.5rem 0;
    font-size: 1.5rem;
    font-weight: 600;
}

.header-text p {
    margin: 0;
    opacity: 0.9;
}

.card-body {
    padding: 2rem;
}

.code-section {
    margin-bottom: 2rem;
}

.code-input-group, .link-input-group {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    align-items: center;
}

.input-wrapper {
    position: relative;
    flex: 1;
    max-width: 500px;
}

.input-wrapper i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: 1.1rem;
}

.code-input, .link-input {
    width: 100%;
    padding: 1rem 1rem 1rem 3rem;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    background: white;
    font-size: 1rem;
    font-weight: 500;
    color: var(--dark-color);
    transition: all 0.3s ease;
}

.code-input:focus, .link-input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
}

.generate-section {
    text-align: center;
    margin-bottom: 2rem;
}

/* Share Section */
.share-section {
    border-top: 1px solid var(--border-color);
    padding-top: 2rem;
}

.share-title {
    color: var(--dark-color);
    font-weight: 600;
    margin-bottom: 1rem;
}

.share-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.share-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 10px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    color: white;
}

.share-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.share-email {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.share-whatsapp {
    background: linear-gradient(135deg, #25d366, #128c7e);
}

.share-facebook {
    background: linear-gradient(135deg, #1877f2, #0c5bda);
}

.share-twitter {
    background: linear-gradient(135deg, #1da1f2, #0c85d0);
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 16px;
    padding: 2rem;
    box-shadow: var(--shadow-lg);
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--card-color, #22c55e), var(--card-color-light, #16a34a));
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-xl);
}

.stat-primary { --card-color: #22c55e; --card-color-light: #16a34a; }
.stat-warning { --card-color: #f59e0b; --card-color-light: #f59e0b; }
.stat-success { --card-color: #10b981; --card-color-light: #059669; }
.stat-info { --card-color: #3b82f6; --card-color-light: #2563eb; }

.stat-icon-wrapper {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    margin-bottom: 1rem;
    background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
    box-shadow: 0 4px 16px rgba(var(--card-color-rgb, 34, 197, 94), 0.3);
}

.stat-content {
    color: var(--dark-color);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--dark-color);
    margin: 0 0 0.5rem 0;
    line-height: 1;
}

.stat-label {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin: 0 0 1rem 0;
    font-weight: 500;
}

.stat-progress {
    margin-top: 1rem;
}

.progress-bar {
    width: 100%;
    height: 6px;
    background: var(--border-color);
    border-radius: 3px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--card-color), var(--card-color-light));
    border-radius: 3px;
    transition: width 1s ease;
}

/* Content Cards */
.content-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 16px;
    box-shadow: var(--shadow-lg);
    margin-bottom: 2rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    overflow: hidden;
}

.card-header-modern {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
}

.card-title-section {
    margin-bottom: 0.5rem;
}

.card-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--dark-color);
    margin: 0;
    display: flex;
    align-items: center;
}

.card-subtitle {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin-top: 0.25rem;
}

.card-body {
    padding: 1.5rem;
    color: var(--dark-color);
}

/* Table Styles */
.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    background: #f8fafc;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: var(--dark-color);
    border-bottom: 2px solid var(--border-color);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: middle;
}

.data-table tbody tr {
    transition: background-color 0.2s ease;
}

.data-table tbody tr:hover {
    background-color: #f8fafc;
}

/* Loading States */
.loading-state {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 2rem;
}

.loading-spinner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid var(--border-color);
    border-top: 4px solid var(--primary-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Pagination */
.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-top: 1px solid var(--border-color);
    gap: 1rem;
}

.pagination-info {
    color: var(--text-muted);
    font-size: 0.9rem;
}

.pagination {
    display: flex;
    gap: 0.5rem;
}

.page-link {
    padding: 0.5rem 1rem;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    background: white;
    color: var(--dark-color);
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.page-link:hover {
    background: var(--light-color);
    border-color: var(--primary-color);
    color: var(--primary-color);
}

.page-link.active {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

/* Toast Notifications */
.toast-container {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    z-index: 1050;
}

.toast {
    background: white;
    border-radius: 12px;
    box-shadow: var(--shadow-xl);
    min-width: 300px;
    backdrop-filter: blur(10px);
    border: 1px solid var(--border-color);
}

.toast-header {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    border-radius: 12px 12px 0 0;
}

.toast-body {
    padding: 1rem;
    color: var(--dark-color);
}

/* Badge Styles */
.badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.bg-warning { background: var(--warning-color); color: white; }
.bg-info { background: var(--info-color); color: white; }
.bg-success { background: var(--accent-color); color: white; }
.bg-danger { background: var(--danger-color); color: white; }
.bg-secondary { background: var(--text-muted); color: white; }

/* Button Styles */
.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 10px;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.btn-success {
    background: linear-gradient(135deg, var(--accent-color), #059669);
    color: white;
}

.btn-success:hover {
    background: linear-gradient(135deg, #059669, #047857);
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.btn-outline-primary {
    background: transparent;
    color: var(--primary-color);
    border: 2px solid var(--primary-color);
}

.btn-outline-primary:hover {
    background: var(--primary-color);
    color: white;
    transform: translateY(-2px);
}

.btn-outline-light {
    background: transparent;
    color: white;
    border: 2px solid rgba(255, 255, 255, 0.5);
}

.btn-outline-light:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.8);
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
}

/* Recent Referrals List */
.referral-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
    transition: background-color 0.2s ease;
}

.referral-item:hover {
    background-color: #f8fafc;
}

.referral-item:last-child {
    border-bottom: none;
}

.referral-user {
    flex: 1;
}

.referral-name {
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 0.25rem;
}

.referral-email {
    color: var(--text-muted);
    font-size: 0.9rem;
}

.referral-status {
    text-align: right;
}

.referral-date {
    color: var(--text-muted);
    font-size: 0.8rem;
    margin-top: 0.25rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .hero-content {
        flex-direction: column;
        gap: 2rem;
        text-align: center;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    .content-wrapper {
        padding: 1rem;
    }
    
    .code-input-group, .link-input-group {
        flex-direction: column;
    }
    
    .input-wrapper {
        max-width: 100%;
    }
    
    .share-buttons {
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .pagination-wrapper {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .hero-title {
        font-size: 1.5rem;
    }
    
    .card-header-gradient {
        padding: 1.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .share-btn {
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
    }
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-card {
    animation: fadeInUp 0.6s ease forwards;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }

/* Accessibility */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

button:focus-visible {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}
</style>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let currentPage = 1;
const limit = 10;

// Load referral information
function loadReferralInfo() {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_referral_info'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('referralCode').value = data.referral_code;
            document.getElementById('referralLink').value = data.referral_link;
            document.getElementById('generateBtn').style.display = 'none';
            updateStats(data.stats);
        } else {
            // Show generate button if no referral code
            document.getElementById('generateBtn').style.display = 'block';
            document.getElementById('referralCode').value = 'No code generated';
            document.getElementById('referralLink').value = 'No code generated';
        }
    })
    .catch(error => {
        console.error('Error loading referral info:', error);
    });
}

// Load referral statistics
function loadReferralStats() {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_referral_stats'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateStats(data.stats);
            renderRecentReferrals(data.recent_referrals);
        }
    })
    .catch(error => {
        console.error('Error loading referral stats:', error);
    });
}

// Update statistics display with animation
function updateStats(stats) {
    animateNumber('totalReferrals', stats.total_referrals || 0);
    animateNumber('pendingReferrals', stats.pending_referrals || 0);
    animateNumber('confirmedReferrals', stats.confirmed_referrals || 0);
    
    const totalEarned = (stats.total_earned || 0).toFixed(2);
    animateNumber('totalEarned', totalEarned, true);
    
    // Update progress bars
    updateProgressBars(stats);
}

// Animate number counting
function animateNumber(elementId, targetNumber, isDecimal = false) {
    const element = document.getElementById(elementId);
    const startValue = element.textContent;
    let startNumber = isDecimal ? parseFloat(startValue.replace('$', '')) : parseInt(startValue) || 0;
    
    const duration = 1500;
    const steps = 30;
    const increment = (targetNumber - startNumber) / steps;
    let current = startNumber;
    let step = 0;
    
    const timer = setInterval(() => {
        step++;
        current += increment;
        
        if (step >= steps) {
            element.textContent = isDecimal ? '$' + targetNumber : targetNumber;
            clearInterval(timer);
        } else {
            element.textContent = isDecimal ? '$' + current.toFixed(2) : Math.round(current);
        }
    }, duration / steps);
}

// Update progress bars
function updateProgressBars(stats) {
    const total = stats.total_referrals || 1;
    
    // Update each progress bar
    updateProgressBar('stat-primary', (stats.confirmed_referrals || 0) / total * 100);
    updateProgressBar('stat-warning', (stats.pending_referrals || 0) / total * 100);
    updateProgressBar('stat-success', (stats.confirmed_referrals || 0) / total * 100);
    updateProgressBar('stat-info', (stats.rewarded_referrals || 0) / total * 100);
}

function updateProgressBar(cardClass, percentage) {
    const card = document.querySelector(`.${cardClass}`);
    if (card) {
        const progressBar = card.querySelector('.progress-fill');
        if (progressBar) {
            setTimeout(() => {
                progressBar.style.width = percentage + '%';
            }, 500);
        }
    }
}

// Render recent referrals
function renderRecentReferrals(referrals) {
    const container = document.getElementById('recentReferrals');
    
    if (referrals.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <p class="text-muted">No referrals yet</p>
                <p class="text-muted">Start sharing your referral code to earn rewards!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = referrals.map(referral => `
        <div class="referral-item">
            <div class="referral-user">
                <div class="referral-name">${referral.username}</div>
                <div class="referral-email">${referral.email}</div>
            </div>
            <div class="referral-status">
                <span class="badge bg-${getStatusColor(referral.status)}">${referral.status}</span>
                <div class="referral-date">${formatDate(referral.created_at)}</div>
            </div>
        </div>
    `).join('');
}

// Load referral history
function loadReferralHistory(page = 1) {
    currentPage = page;
    
    const formData = new FormData();
    formData.append('action', 'get_referral_history');
    formData.append('page', page);
    formData.append('limit', limit);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderReferralHistory(data.referrals);
            renderPagination(data);
        }
    })
    .catch(error => {
        console.error('Error loading referral history:', error);
    });
}

// Render referral history table
function renderReferralHistory(referrals) {
    const tbody = document.getElementById('referralHistoryBody');
    
    if (referrals.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-5">
                    <div class="text-center">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No referrals found</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = referrals.map(referral => `
        <tr>
            <td><strong>${referral.username}</strong></td>
            <td>${referral.email}</td>
            <td>
                <span class="badge bg-${getStatusColor(referral.status)}">
                    ${referral.status.charAt(0).toUpperCase() + referral.status.slice(1)}
                </span>
            </td>
            <td><strong>$${parseFloat(referral.reward_amount).toFixed(2)}</strong></td>
            <td><small>${formatDate(referral.created_at)}</small></td>
        </tr>
    `).join('');
}

// Get status color
function getStatusColor(status) {
    switch(status) {
        case 'pending': return 'warning';
        case 'confirmed': return 'info';
        case 'rewarded': return 'success';
        case 'rejected': return 'danger';
        default: return 'secondary';
    }
}

// Format date
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString();
}

// Render pagination
function renderPagination(data) {
    const pagination = document.getElementById('pagination');
    const paginationInfo = document.getElementById('paginationInfo');
    const { page, total_pages, total } = data;
    
    paginationInfo.textContent = `Showing ${((page-1) * limit) + 1} to ${Math.min(page * limit, total)} of ${total} entries`;
    
    if (total_pages <= 1) {
        pagination.innerHTML = '';
        return;
    }
    
    let paginationHTML = '';
    
    // Previous
    if (page > 1) {
        paginationHTML += `<a href="#" class="page-link" onclick="loadReferralHistory(${page - 1})">
            <i class="fas fa-chevron-left"></i> Previous
        </a>`;
    }
    
    // Page numbers
    const startPage = Math.max(1, page - 2);
    const endPage = Math.min(total_pages, page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const active = i === page ? 'active' : '';
        paginationHTML += `<a href="#" class="page-link ${active}" onclick="loadReferralHistory(${i})">${i}</a>`;
    }
    
    // Next
    if (page < total_pages) {
        paginationHTML += `<a href="#" class="page-link" onclick="loadReferralHistory(${page + 1})">
            Next <i class="fas fa-chevron-right"></i>
        </a>`;
    }
    
    pagination.innerHTML = paginationHTML;
}

// Generate referral code
function generateReferralCode() {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=generate_referral_code'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('referralCode').value = data.referral_code;
            document.getElementById('referralLink').value = data.referral_link;
            document.getElementById('generateBtn').style.display = 'none';
            showToast(data.message);
            loadReferralStats();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error generating referral code:', error);
        showToast('Failed to generate referral code', 'error');
    });
}

// Copy referral code
function copyReferralCode() {
    const codeInput = document.getElementById('referralCode');
    codeInput.select();
    document.execCommand('copy');
    showToast('Referral code copied to clipboard!');
}

// Copy referral link
function copyReferralLink() {
    const linkInput = document.getElementById('referralLink');
    linkInput.select();
    document.execCommand('copy');
    showToast('Referral link copied to clipboard!');
}

// Share referral
function shareReferral(method) {
    const formData = new FormData();
    formData.append('action', 'share_referral');
    formData.append('method', method);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (method === 'copy') {
                showToast(data.message);
            } else {
                window.open(data.data, '_blank');
            }
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error sharing referral:', error);
        showToast('Failed to share referral', 'error');
    });
}

// Show toast notification
function showToast(message, type = 'success') {
    const toast = document.getElementById('liveToast');
    const toastMessage = document.getElementById('toastMessage');
    const toastHeader = toast.querySelector('.toast-header i');
    
    toastMessage.textContent = message;
    
    // Update icon based on type
    toastHeader.className = type === 'success' ? 'fas fa-check-circle text-success me-2' : 'fas fa-exclamation-circle text-danger me-2';
    toast.querySelector('.toast-header strong').textContent = type === 'success' ? 'Success' : 'Error';
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

// Refresh data
function refreshData() {
    loadReferralInfo();
    loadReferralStats();
    loadReferralHistory(currentPage);
    showToast('Data refreshed successfully!');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadReferralInfo();
    loadReferralStats();
    loadReferralHistory();
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
            e.preventDefault();
            refreshData();
        }
    });
    
    // Add smooth scroll behavior
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
});
</script>

