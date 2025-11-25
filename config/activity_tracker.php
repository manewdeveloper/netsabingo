<?php
/**
 * Universal Activity Tracker
 * This file should be included in all pages to automatically track user activities
 */

// Prevent direct access
if (!defined('ACTIVITY_TRACKER_LOADED')) {
    define('ACTIVITY_TRACKER_LOADED', true);
}

class ActivityTracker {
    private $conn;
    private $currentUser;
    private $sessionId;
    
    public function __construct() {
        // Initialize database connection
        if (function_exists('getConnection')) {
            $this->conn = getConnection();
        }
        
        // Get current user if logged in
        if (function_exists('getCurrentUser')) {
            $this->currentUser = getCurrentUser();
        }
        
        // Get or create session ID
        $this->sessionId = session_id();
        if (empty($this->sessionId)) {
            session_start();
            $this->sessionId = session_id();
        }
    }
    
    /**
     * Log user activity
     */
    public function logActivity($activityType, $description = null, $metaData = [], $scope = 'system') {
        if (!$this->conn || !$this->currentUser) {
            return false;
        }
        
        try {
            // Check if user_activities table exists
            $tableCheck = $this->conn->query("SHOW TABLES LIKE 'user_activities'");
            if ($tableCheck->num_rows == 0) {
                return false;
            }
            
            // Prepare activity data
            $userId = $this->currentUser['id'];
            $ipAddress = $this->getClientIP();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $currentPage = $_SERVER['REQUEST_URI'] ?? '';
            $referrer = $_SERVER['HTTP_REFERER'] ?? '';
            
            // Add page and referrer to meta data
            $metaData['page'] = $currentPage;
            $metaData['referrer'] = $referrer;
            $metaData['timestamp'] = date('Y-m-d H:i:s');
            
            // Device and browser info
            $deviceInfo = $this->parseUserAgent($userAgent);
            $metaData['device'] = $deviceInfo;
            
            // Check if enhanced columns exist
            $enhancedColumns = $this->checkEnhancedColumns();
            
            $metaJson = json_encode($metaData);

            if ($enhancedColumns) {
                // Use enhanced insert
                $stmt = $this->conn->prepare("
                    INSERT INTO user_activities (
                        user_id, activity_type, description, ip_address, user_agent, 
                        meta_json, scope, session_id, device_type, browser, 
                        operating_system, location_country, location_city, 
                        risk_score, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $riskScore = $this->calculateRiskScore($activityType, $metaData);
                $location = $this->getLocationFromIP($ipAddress);
                
                $locationCountry = $location['country'] ?? '';
                $locationCity = $location['city'] ?? '';
                
                $stmt->bind_param(
                    "issssssssssssi",
                    $userId,
                    $activityType,
                    $description,
                    $ipAddress,
                    $userAgent,
                    $metaJson,
                    $scope,
                    $this->sessionId,
                    $deviceInfo['device_type'],
                    $deviceInfo['browser'],
                    $deviceInfo['os'],
                    $locationCountry,
                    $locationCity,
                    $riskScore
                );
            } else {
                // Use basic insert
                $stmt = $this->conn->prepare("
                    INSERT INTO user_activities (
                        user_id, activity_type, description, ip_address, 
                        user_agent, meta_json, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->bind_param(
                    "isssss",
                    $userId,
                    $activityType,
                    $description,
                    $ipAddress,
                    $userAgent,
                    $metaJson
                );
            }
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Activity tracking error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Track page view
     */
    public function trackPageView($pageName = null) {
        if (!$pageName) {
            $pageName = $this->getCurrentPageName();
        }
        
        $metaData = [
            'page_name' => $pageName,
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'query_string' => $_SERVER['QUERY_STRING'] ?? '',
            'load_time' => microtime(true)
        ];
        
        return $this->logActivity('page_view', "Viewed page: $pageName", $metaData);
    }
    
    /**
     * Track user login
     */
    public function trackLogin($loginMethod = 'standard') {
        $metaData = [
            'login_method' => $loginMethod,
            'remember_me' => isset($_POST['remember_me']) ? 'yes' : 'no'
        ];
        
        return $this->logActivity('login', 'User logged in successfully', $metaData, 'system');
    }
    
    /**
     * Track failed login
     */
    public function trackFailedLogin($reason = 'invalid_credentials') {
        $metaData = [
            'failure_reason' => $reason,
            'attempted_username' => $_POST['username'] ?? $_POST['email'] ?? 'unknown'
        ];
        
        return $this->logActivity('failed_login', 'Login attempt failed', $metaData, 'security');
    }
    
    /**
     * Track user logout
     */
    public function trackLogout() {
        return $this->logActivity('logout', 'User logged out', [], 'system');
    }
    
    /**
     * Track game activities
     */
    public function trackGameActivity($gameAction, $gameId = null, $cardId = null, $amount = null) {
        $metaData = [
            'game_id' => $gameId,
            'card_id' => $cardId,
            'amount' => $amount,
            'action' => $gameAction
        ];
        
        $description = "Game action: $gameAction";
        if ($gameId) $description .= " (Game ID: $gameId)";
        if ($cardId) $description .= " (Card ID: $cardId)";
        
        return $this->logActivity('game_' . $gameAction, $description, $metaData, 'game');
    }
    
    /**
     * Track financial activities
     */
    public function trackFinancialActivity($transactionType, $amount, $currency = 'ETB', $transactionId = null) {
        $metaData = [
            'transaction_type' => $transactionType,
            'amount' => $amount,
            'currency' => $currency,
            'transaction_id' => $transactionId
        ];
        
        $description = ucfirst($transactionType) . " of $amount $currency";
        if ($transactionId) $description .= " (Transaction ID: $transactionId)";
        
        return $this->logActivity($transactionType, $description, $metaData, 'financial');
    }
    
    /**
     * Track profile updates
     */
    public function trackProfileUpdate($fieldChanged, $oldValue = null, $newValue = null) {
        $metaData = [
            'field_changed' => $fieldChanged,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ];
        
        return $this->logActivity('profile_update', "Updated profile field: $fieldChanged", $metaData, 'account');
    }
    
    /**
     * Track security events
     */
    public function trackSecurityEvent($eventType, $description, $severity = 'medium') {
        $metaData = [
            'event_type' => $eventType,
            'severity' => $severity,
            'security_context' => $this->getSecurityContext()
        ];
        
        return $this->logActivity('security_event', $description, $metaData, 'security');
    }
    
    /**
     * Track admin actions
     */
    public function trackAdminAction($action, $targetUserId = null, $description = null) {
        $metaData = [
            'admin_action' => $action,
            'target_user_id' => $targetUserId,
            'admin_level' => $this->currentUser['role'] ?? 'unknown'
        ];
        
        if (!$description) {
            $description = "Admin performed action: $action";
        }
        
        return $this->logActivity('admin_action', $description, $metaData, 'admin');
    }
    
    /**
     * Get client IP address
     */
    private function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Handle comma-separated IPs (from proxies)
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Parse user agent for device info
     */
    private function parseUserAgent($userAgent) {
        $browser = 'Unknown';
        $os = 'Unknown';
        $deviceType = 'desktop';
        
        // Browser detection
        if (strpos($userAgent, 'Chrome') !== false) {
            $browser = 'Chrome';
        } elseif (strpos($userAgent, 'Firefox') !== false) {
            $browser = 'Firefox';
        } elseif (strpos($userAgent, 'Safari') !== false) {
            $browser = 'Safari';
        } elseif (strpos($userAgent, 'Edge') !== false) {
            $browser = 'Edge';
        }
        
        // OS detection
        if (strpos($userAgent, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (strpos($userAgent, 'Mac') !== false) {
            $os = 'macOS';
        } elseif (strpos($userAgent, 'Linux') !== false) {
            $os = 'Linux';
        } elseif (strpos($userAgent, 'Android') !== false) {
            $os = 'Android';
            $deviceType = 'mobile';
        } elseif (strpos($userAgent, 'iOS') !== false || strpos($userAgent, 'iPhone') !== false) {
            $os = 'iOS';
            $deviceType = 'mobile';
        } elseif (strpos($userAgent, 'iPad') !== false) {
            $os = 'iOS';
            $deviceType = 'tablet';
        }
        
        return [
            'browser' => $browser,
            'os' => $os,
            'device_type' => $deviceType
        ];
    }
    
    /**
     * Get location from IP (simplified)
     */
    private function getLocationFromIP($ip) {
        // For production, you would use a GeoIP service
        return [
            'country' => 'Ethiopia',
            'city' => 'Addis Ababa'
        ];
    }
    
    /**
     * Calculate risk score
     */
    private function calculateRiskScore($activityType, $metaData) {
        $riskScore = 0;
        
        // High-risk activities
        $highRiskActivities = ['failed_login', 'security_event', 'admin_action', 'password_reset'];
        if (in_array($activityType, $highRiskActivities)) {
            $riskScore += 30;
        }
        
        // Financial activities
        $financialActivities = ['deposit', 'withdrawal', 'payment', 'refund'];
        if (in_array($activityType, $financialActivities)) {
            $riskScore += 20;
        }
        
        // Unusual timing
        $hour = date('H');
        if ($hour < 6 || $hour > 23) {
            $riskScore += 10;
        }
        
        // New device/browser
        if (isset($metaData['device']['browser']) && $metaData['device']['browser'] === 'Unknown') {
            $riskScore += 15;
        }
        
        return min($riskScore, 100); // Cap at 100
    }
    
    /**
     * Get current page name
     */
    private function getCurrentPageName() {
        $path = $_SERVER['REQUEST_URI'] ?? '';
        $pathParts = explode('/', trim($path, '/'));
        $page = end($pathParts);
        
        // Remove query string
        if (strpos($page, '?') !== false) {
            $page = explode('?', $page)[0];
        }
        
        return $page ?: 'home';
    }
    
    /**
     * Check if enhanced columns exist
     */
    private function checkEnhancedColumns() {
        try {
            $result = $this->conn->query("SHOW COLUMNS FROM user_activities LIKE 'scope'");
            return $result->num_rows > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get security context
     */
    private function getSecurityContext() {
        return [
            'session_id' => $this->sessionId,
            'user_agent_hash' => md5($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'ip_address' => $this->getClientIP(),
            'timestamp' => time()
        ];
    }
}

// Global activity tracker instance
$GLOBALS['activityTracker'] = new ActivityTracker();

/**
 * Helper functions for easy access
 */
function trackActivity($type, $description = null, $metaData = [], $scope = 'system') {
    return $GLOBALS['activityTracker']->logActivity($type, $description, $metaData, $scope);
}

function trackPageView($pageName = null) {
    return $GLOBALS['activityTracker']->trackPageView($pageName);
}

function trackLogin($method = 'standard') {
    return $GLOBALS['activityTracker']->trackLogin($method);
}

function trackFailedLogin($reason = 'invalid_credentials') {
    return $GLOBALS['activityTracker']->trackFailedLogin($reason);
}

function trackLogout() {
    return $GLOBALS['activityTracker']->trackLogout();
}

function trackGameActivity($action, $gameId = null, $cardId = null, $amount = null) {
    return $GLOBALS['activityTracker']->trackGameActivity($action, $gameId, $cardId, $amount);
}

function trackFinancialActivity($type, $amount, $currency = 'ETB', $transactionId = null) {
    return $GLOBALS['activityTracker']->trackFinancialActivity($type, $amount, $currency, $transactionId);
}

function trackProfileUpdate($field, $oldValue = null, $newValue = null) {
    return $GLOBALS['activityTracker']->trackProfileUpdate($field, $oldValue, $newValue);
}

function trackSecurityEvent($type, $description, $severity = 'medium') {
    return $GLOBALS['activityTracker']->trackSecurityEvent($type, $description, $severity);
}

function trackAdminAction($action, $targetUserId = null, $description = null) {
    return $GLOBALS['activityTracker']->trackAdminAction($action, $targetUserId, $description);
}

// Auto-track page views (can be disabled by setting DISABLE_AUTO_TRACKING)
if (!defined('DISABLE_AUTO_TRACKING') && isset($_SERVER['REQUEST_METHOD'])) {
    // Only track GET requests to avoid tracking form submissions twice
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['ajax'])) {
        trackPageView();
    }
}
?>
