<?php
// Enhanced User Activity Tracking Functions

require_once __DIR__ . '/database.php';

/**
 * Log user activity with comprehensive tracking
 */
function logUserActivity($userId, $activityType, $description = null, $metaData = [], $options = []) {
    $conn = getConnection();
    
    try {
        // Default values
        $scope = $options['scope'] ?? 'system';
        $sessionId = $options['session_id'] ?? session_id();
        $success = $options['success'] ?? true;
        $errorMessage = $options['error_message'] ?? null;
        $referenceId = $options['reference_id'] ?? null;
        $amount = $options['amount'] ?? null;
        $currency = $options['currency'] ?? 'ETB';
        $gameId = $options['game_id'] ?? null;
        $cardId = $options['card_id'] ?? null;
        $transactionId = $options['transaction_id'] ?? null;
        
        // Get device and location information
        $deviceInfo = parseDeviceInfo();
        $locationInfo = getLocationInfo();
        
        // Calculate risk score
        $riskScore = calculateRiskScore($userId, $activityType, $options);
        
        // Determine if activity is suspicious
        $isSuspicious = $riskScore >= 50;
        $requiresReview = $riskScore >= 30;
        
        // Get previous activity for duration calculation
        $previousActivity = getPreviousActivity($userId);
        $durationSeconds = null;
        if ($previousActivity) {
            $durationSeconds = time() - strtotime($previousActivity['created_at']);
        }
        
        // Insert activity record
        $stmt = $conn->prepare("
            INSERT INTO user_activities (
                user_id, activity_type, description, ip_address, user_agent, 
                scope, session_id, device_type, browser, operating_system,
                location_country, location_city, previous_activity_id, duration_seconds,
                success, error_message, reference_id, amount, currency,
                game_id, card_id, transaction_id, risk_score, is_suspicious,
                requires_review, meta_json
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $ipAddress = inet_pton($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $metaJson = !empty($metaData) ? json_encode($metaData) : null;
        
        $stmt->bind_param(
            "isssssssssssiiissssdsiiiiis",
            $userId,
            $activityType,
            $description,
            $ipAddress,
            $userAgent,
            $scope,
            $sessionId,
            $deviceInfo['device_type'],
            $deviceInfo['browser'],
            $deviceInfo['operating_system'],
            $locationInfo['country'],
            $locationInfo['city'],
            $previousActivity['id'] ?? null,
            $durationSeconds,
            $success,
            $errorMessage,
            $referenceId,
            $amount,
            $currency,
            $gameId,
            $cardId,
            $transactionId,
            $riskScore,
            $isSuspicious,
            $requiresReview,
            $metaJson
        );
        
        $stmt->execute();
        $activityId = $conn->insert_id;
        
        // Update session information
        updateUserSession($userId, $sessionId, $deviceInfo, $locationInfo);
        
        // Check for suspicious patterns
        if ($isSuspicious || $requiresReview) {
            checkSuspiciousPatterns($userId, $activityId, $activityType, $riskScore);
        }
        
        // Create alerts if necessary
        if ($isSuspicious) {
            createActivityAlert($activityId, $userId, $activityType, $riskScore, $options);
        }
        
        return $activityId;
        
    } catch (Exception $e) {
        error_log("Log user activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Parse device information from user agent
 */
function parseDeviceInfo() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $deviceType = 'unknown';
    $browser = 'Unknown';
    $os = 'Unknown';
    
    // Device type detection
    if (preg_match('/Mobile|Android|iPhone|iPad|iPod/', $userAgent)) {
        if (preg_match('/iPad/', $userAgent)) {
            $deviceType = 'tablet';
        } else {
            $deviceType = 'mobile';
        }
    } elseif (preg_match('/Windows|Mac|Linux/', $userAgent)) {
        $deviceType = 'desktop';
    }
    
    // Browser detection
    if (preg_match('/Chrome/', $userAgent)) {
        $browser = 'Chrome';
    } elseif (preg_match('/Firefox/', $userAgent)) {
        $browser = 'Firefox';
    } elseif (preg_match('/Safari/', $userAgent)) {
        $browser = 'Safari';
    } elseif (preg_match('/Edge/', $userAgent)) {
        $browser = 'Edge';
    } elseif (preg_match('/Opera/', $userAgent)) {
        $browser = 'Opera';
    }
    
    // OS detection
    if (preg_match('/Windows/', $userAgent)) {
        $os = 'Windows';
    } elseif (preg_match('/Mac/', $userAgent)) {
        $os = 'macOS';
    } elseif (preg_match('/Linux/', $userAgent)) {
        $os = 'Linux';
    } elseif (preg_match('/Android/', $userAgent)) {
        $os = 'Android';
    } elseif (preg_match('/iOS|iPhone|iPad/', $userAgent)) {
        $os = 'iOS';
    }
    
    return [
        'device_type' => $deviceType,
        'browser' => $browser,
        'operating_system' => $os
    ];
}

/**
 * Get location information (simplified - in production use proper geolocation service)
 */
function getLocationInfo() {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    // For demo purposes, return default location
    // In production, integrate with IP geolocation service like MaxMind GeoIP2
    return [
        'country' => 'Ethiopia',
        'city' => 'Addis Ababa',
        'ip' => $ipAddress
    ];
}

/**
 * Calculate risk score for activity
 */
function calculateRiskScore($userId, $activityType, $options = []) {
    $riskScore = 0;
    
    // Base risk by activity type
    $activityRisks = [
        'login' => 5,
        'failed_login' => 20,
        'password_change' => 15,
        'payment_initiate' => 25,
        'withdrawal' => 30,
        'admin_login' => 10,
        'suspicious_activity' => 50,
        'account_locked' => 40
    ];
    
    $riskScore += $activityRisks[$activityType] ?? 10;
    
    // Time-based risk (unusual hours)
    $hour = (int)date('H');
    if ($hour < 6 || $hour > 23) {
        $riskScore += 15;
    }
    
    // Location-based risk
    $locationInfo = getLocationInfo();
    if (isUnusualLocation($userId, $locationInfo)) {
        $riskScore += 20;
    }
    
    // Device-based risk
    $deviceInfo = parseDeviceInfo();
    if (isUnusualDevice($userId, $deviceInfo)) {
        $riskScore += 15;
    }
    
    // Frequency-based risk
    if (isHighFrequencyActivity($userId, $activityType)) {
        $riskScore += 10;
    }
    
    // Amount-based risk for financial activities
    if (isset($options['amount']) && $options['amount'] > 1000) {
        $riskScore += 20;
    }
    
    // New user risk
    if (isNewUser($userId)) {
        $riskScore += 10;
    }
    
    // Failed login attempts
    $failedLogins = getRecentFailedLogins($userId);
    if ($failedLogins > 3) {
        $riskScore += $failedLogins * 5;
    }
    
    return min($riskScore, 100); // Cap at 100
}

/**
 * Check if location is unusual for user
 */
function isUnusualLocation($userId, $locationInfo) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM user_activities 
            WHERE user_id = ? 
            AND location_country = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        
        $stmt->bind_param("is", $userId, $locationInfo['country']);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        // If user has less than 5 activities from this location in 30 days, it's unusual
        return $count < 5;
        
    } catch (Exception $e) {
        error_log("Check unusual location error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if device is unusual for user
 */
function isUnusualDevice($userId, $deviceInfo) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM user_activities 
            WHERE user_id = ? 
            AND device_type = ? 
            AND browser = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        
        $stmt->bind_param("iss", $userId, $deviceInfo['device_type'], $deviceInfo['browser']);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        // If user has less than 3 activities from this device in 30 days, it's unusual
        return $count < 3;
        
    } catch (Exception $e) {
        error_log("Check unusual device error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if activity frequency is high
 */
function isHighFrequencyActivity($userId, $activityType) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM user_activities 
            WHERE user_id = ? 
            AND activity_type = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        
        $stmt->bind_param("is", $userId, $activityType);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        // More than 10 similar activities in 1 hour is high frequency
        return $count > 10;
        
    } catch (Exception $e) {
        error_log("Check high frequency activity error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if user is new (less than 7 days)
 */
function isNewUser($userId) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT created_at 
            FROM users 
            WHERE id = ?
        ");
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $daysSinceCreation = (strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($row['created_at'])))) / 86400;
            return $daysSinceCreation < 7;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("Check new user error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get recent failed login attempts
 */
function getRecentFailedLogins($userId) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM user_activities 
            WHERE user_id = ? 
            AND activity_type = 'failed_login' 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get recent failed logins error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get previous activity for user
 */
function getPreviousActivity($userId) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT id, created_at 
            FROM user_activities 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1, 1
        ");
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get previous activity error: " . $e->getMessage());
        return null;
    }
}

/**
 * Update user session information
 */
function updateUserSession($userId, $sessionId, $deviceInfo, $locationInfo) {
    $conn = getConnection();
    
    try {
        // Check if session exists
        $stmt = $conn->prepare("
            SELECT id, activity_count 
            FROM user_sessions 
            WHERE session_id = ? AND user_id = ?
        ");
        
        $stmt->bind_param("si", $sessionId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // Update existing session
            $updateStmt = $conn->prepare("
                UPDATE user_sessions 
                SET last_activity = NOW(),
                    activity_count = activity_count + 1,
                    duration_seconds = TIMESTAMPDIFF(SECOND, login_time, NOW())
                WHERE id = ?
            ");
            
            $updateStmt->bind_param("i", $row['id']);
            $updateStmt->execute();
        } else {
            // Create new session
            $insertStmt = $conn->prepare("
                INSERT INTO user_sessions (
                    user_id, session_id, ip_address, user_agent,
                    device_type, browser, operating_system,
                    location_country, location_city, login_time, last_activity
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $ipAddress = inet_pton($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $insertStmt->bind_param(
                "sssssssss",
                $userId,
                $sessionId,
                $ipAddress,
                $userAgent,
                $deviceInfo['device_type'],
                $deviceInfo['browser'],
                $deviceInfo['operating_system'],
                $locationInfo['country'],
                $locationInfo['city']
            );
            
            $insertStmt->execute();
        }
        
    } catch (Exception $e) {
        error_log("Update user session error: " . $e->getMessage());
    }
}

/**
 * Check for suspicious patterns
 */
function checkSuspiciousPatterns($userId, $activityId, $activityType, $riskScore) {
    $conn = getConnection();
    
    try {
        // Check for multiple failed logins
        if ($activityType === 'failed_login') {
            $recentFailures = getRecentFailedLogins($userId);
            if ($recentFailures >= 5) {
                createSuspiciousPattern($userId, 'multiple_failed_logins', [
                    'failure_count' => $recentFailures,
                    'time_window' => '24 hours'
                ], 'high');
            }
        }
        
        // Check for unusual login time
        if ($activityType === 'login') {
            $hour = (int)date('H');
            if ($hour < 6 || $hour > 23) {
                createSuspiciousPattern($userId, 'unusual_login_time', [
                    'login_hour' => $hour,
                    'activity_id' => $activityId
                ], 'medium');
            }
        }
        
        // Check for rapid activity succession
        $recentActivities = getRecentActivityCount($userId, 5); // Last 5 minutes
        if ($recentActivities > 20) {
            createSuspiciousPattern($userId, 'high_frequency_activity', [
                'activity_count' => $recentActivities,
                'time_window' => '5 minutes'
            ], 'medium');
        }
        
    } catch (Exception $e) {
        error_log("Check suspicious patterns error: " . $e->getMessage());
    }
}

/**
 * Create suspicious pattern record
 */
function createSuspiciousPattern($userId, $patternType, $patternData, $riskLevel = 'medium') {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO activity_patterns (
                user_id, pattern_type, pattern_data, risk_level
            ) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                occurrence_count = occurrence_count + 1,
                last_seen = NOW(),
                pattern_data = VALUES(pattern_data)
        ");
        
        $patternJson = json_encode($patternData);
        $stmt->bind_param("isss", $userId, $patternType, $patternJson, $riskLevel);
        $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Create suspicious pattern error: " . $e->getMessage());
    }
}

/**
 * Create activity alert
 */
function createActivityAlert($activityId, $userId, $activityType, $riskScore, $options = []) {
    $conn = getConnection();
    
    try {
        $alertType = 'suspicious_activity';
        $severity = 'medium';
        
        if ($riskScore >= 70) {
            $severity = 'critical';
            $alertType = 'security_breach';
        } elseif ($riskScore >= 50) {
            $severity = 'high';
        }
        
        $title = "Suspicious Activity Detected";
        $message = "User activity flagged with risk score: {$riskScore}";
        
        if ($activityType === 'failed_login') {
            $title = "Multiple Failed Login Attempts";
            $message = "User has multiple failed login attempts";
            $alertType = 'multiple_failed_logins';
        }
        
        $alertData = [
            'activity_type' => $activityType,
            'risk_score' => $riskScore,
            'options' => $options
        ];
        
        $stmt = $conn->prepare("
            INSERT INTO activity_alerts (
                activity_id, user_id, alert_type, severity, title, message, alert_data
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $alertJson = json_encode($alertData);
        $stmt->bind_param("iisssss", $activityId, $userId, $alertType, $severity, $title, $message, $alertJson);
        $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Create activity alert error: " . $e->getMessage());
    }
}

/**
 * Get recent activity count for user
 */
function getRecentActivityCount($userId, $minutes = 60) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM user_activities 
            WHERE user_id = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        
        $stmt->bind_param("ii", $userId, $minutes);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get recent activity count error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get user activity statistics
 */
function getUserActivityStats($userId, $days = 30) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_activities,
                COUNT(DISTINCT DATE(created_at)) as active_days,
                COUNT(DISTINCT session_id) as unique_sessions,
                COUNT(DISTINCT ip_address) as unique_ips,
                COUNT(DISTINCT device_type) as unique_devices,
                COUNT(CASE WHEN activity_type = 'login' THEN 1 END) as login_count,
                COUNT(CASE WHEN activity_type = 'failed_login' THEN 1 END) as failed_login_count,
                COUNT(CASE WHEN scope = 'financial' THEN 1 END) as financial_activities,
                AVG(risk_score) as avg_risk_score,
                MAX(risk_score) as max_risk_score,
                MIN(created_at) as first_activity,
                MAX(created_at) as last_activity
            FROM user_activities 
            WHERE user_id = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        
        $stmt->bind_param("ii", $userId, $days);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get user activity stats error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get activity trends over time
 */
function getActivityTrends($days = 7) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as total_activities,
                COUNT(DISTINCT user_id) as unique_users,
                COUNT(CASE WHEN scope = 'financial' THEN 1 END) as financial_activities,
                COUNT(CASE WHEN is_suspicious = 1 THEN 1 END) as suspicious_activities,
                AVG(risk_score) as avg_risk_score
            FROM user_activities 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
        
        $stmt->bind_param("i", $days);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $trends = [];
        while ($row = $result->fetch_assoc()) {
            $trends[] = $row;
        }
        
        return $trends;
        
    } catch (Exception $e) {
        error_log("Get activity trends error: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark activity as reviewed
 */
function markActivityReviewed($activityId, $reviewerId, $notes = null) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE user_activities 
            SET requires_review = 0,
                reviewed_by = ?,
                reviewed_at = NOW(),
                review_notes = ?
            WHERE id = ?
        ");
        
        $stmt->bind_param("isi", $reviewerId, $notes, $activityId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Mark activity reviewed error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get activities requiring review
 */
function getActivitiesRequiringReview($limit = 50) {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                ua.*,
                u.username,
                u.email,
                u.role as user_role
            FROM user_activities ua
            LEFT JOIN users u ON ua.user_id = u.id
            WHERE ua.requires_review = 1 
            AND ua.reviewed_by IS NULL
            ORDER BY ua.risk_score DESC, ua.created_at DESC
            LIMIT ?
        ");
        
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $activities = [];
        while ($row = $result->fetch_assoc()) {
            $row['meta_data'] = !empty($row['meta_json']) ? json_decode($row['meta_json'], true) : [];
            $activities[] = $row;
        }
        
        return $activities;
        
    } catch (Exception $e) {
        error_log("Get activities requiring review error: " . $e->getMessage());
        return [];
    }
}
?>
