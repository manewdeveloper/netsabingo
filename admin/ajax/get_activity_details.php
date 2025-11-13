<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get activity ID
$activityId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($activityId <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid activity ID']);
    exit;
}

function getActivityDetails($activityId) {
    $conn = getConnection();
    
    try {
        // Check if user_activities table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'user_activities'");
        if ($tableCheck->num_rows == 0) {
            return null;
        }
        
        $stmt = $conn->prepare("
            SELECT 
                ua.*,
                u.username,
                u.email,
                u.role as user_role,
                u.status as user_status
            FROM user_activities ua
            LEFT JOIN users u ON ua.user_id = u.id
            WHERE ua.id = ?
            LIMIT 1
        ");
        
        $stmt->bind_param("i", $activityId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Parse meta data
            $row['meta_data'] = !empty($row['meta_json']) ? json_decode($row['meta_json'], true) : [];
            
            // Determine activity category
            $row['category'] = getActivityCategory($row['activity_type']);
            
            // Calculate time ago
            $row['time_ago'] = getTimeAgo($row['created_at']);
            
            // Get location from IP
            $row['location'] = getLocationFromIP($row['ip_address']);
            
            // Risk assessment
            $row['risk_level'] = assessActivityRisk($row);
            
            return $row;
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Get activity details error: " . $e->getMessage());
        return null;
    }
}

function getActivityCategory($activityType) {
    $categories = [
        'login' => 'Authentication',
        'logout' => 'Authentication',
        'register' => 'Authentication',
        'profile_update' => 'Account',
        'password_change' => 'Security',
        'card_purchase' => 'Gaming',
        'game_join' => 'Gaming',
        'game_leave' => 'Gaming',
        'card_select' => 'Gaming',
        'payment_initiate' => 'Financial',
        'payment_complete' => 'Financial',
        'payment_failed' => 'Financial',
        'deposit' => 'Financial',
        'withdrawal' => 'Financial',
        'refund' => 'Financial',
        'admin_login' => 'Admin',
        'admin_action' => 'Admin',
        'system_access' => 'System',
        'api_access' => 'System',
        'suspicious_activity' => 'Security',
        'failed_login' => 'Security',
        'account_locked' => 'Security',
        'password_reset' => 'Security',
        'email_verification' => 'Account',
        'phone_verification' => 'Account',
        'referral_join' => 'Social',
        'share_activity' => 'Social',
        'achievement_unlock' => 'Gaming',
        'tournament_join' => 'Gaming',
        'bonus_claim' => 'Financial'
    ];
    
    return $categories[$activityType] ?? 'General';
}

function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M j, Y', $time);
    }
}

function getLocationFromIP($ip) {
    if (empty($ip)) {
        return 'Unknown';
    }
    
    // Handle both binary and string IP formats
    $ipStr = is_string($ip) ? $ip : inet_ntop($ip);
    
    if ($ipStr === false) {
        return 'Unknown';
    }
    
    // Local/private IPs
    if (in_array($ipStr, ['127.0.0.1', '::1']) || strpos($ipStr, '192.168.') === 0 || strpos($ipStr, '10.') === 0) {
        return 'Local Network';
    }
    
    // For demo purposes, return a placeholder
    return 'Ethiopia';
}

function assessActivityRisk($activity) {
    $riskScore = 0;
    
    // High-risk activities
    if (in_array($activity['activity_type'], ['suspicious_activity', 'account_locked', 'failed_login'])) {
        $riskScore += 40;
    }
    
    // Financial activities
    if (in_array(getActivityCategory($activity['activity_type']), ['Financial'])) {
        $riskScore += 20;
    }
    
    // Unusual timing (late night/early morning)
    $hour = date('H', strtotime($activity['created_at']));
    if ($hour < 6 || $hour > 23) {
        $riskScore += 15;
    }
    
    if ($riskScore >= 50) {
        return 'High';
    } elseif ($riskScore >= 30) {
        return 'Medium';
    } else {
        return 'Low';
    }
}

// Get activity details
$activity = getActivityDetails($activityId);

if ($activity) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'activity' => $activity]);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Activity not found or table does not exist']);
}
?>
