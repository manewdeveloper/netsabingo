<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/activity_tracker.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Track admin action
trackAdminAction('view_referral_management', null, 'Admin viewed referral management page');

// Initialize variables
$message = '';
$message_type = '';
$action = $_GET['action'] ?? 'view';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_referral_status':
            handleUpdateReferralStatus();
            break;
        case 'process_referral_bonus':
            handleProcessReferralBonus();
            break;
        case 'upgrade_user_role':
            handleUpgradeUserRole();
            break;
        case 'create_referral_code':
            handleCreateReferralCode();
            break;
        case 'update_settings':
            handleUpdateSettings();
            break;
    }
}

// Function to get referral statistics
function getReferralStatistics() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_referrals'] = $result->fetch_assoc()['total'];
        
        // Pending referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM referrals WHERE status = 'pending'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['pending_referrals'] = $result->fetch_assoc()['pending'];
        
        // Confirmed referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as confirmed FROM referrals WHERE status = 'confirmed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['confirmed_referrals'] = $result->fetch_assoc()['confirmed'];
        
        // Rewarded referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as rewarded FROM referrals WHERE status = 'rewarded'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['rewarded_referrals'] = $result->fetch_assoc()['rewarded'];
        
        // Total bonus paid
        $stmt = $conn->prepare("SELECT SUM(amount) as total_bonus FROM referral_bonus_transactions WHERE status = 'completed'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_bonus_paid'] = $result->fetch_assoc()['total_bonus'] ?? 0;
        
        // Users upgraded to moderator
        $stmt = $conn->prepare("SELECT COUNT(*) as moderators FROM users WHERE role = 'moderator'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['moderator_count'] = $result->fetch_assoc()['moderators'];
        
    } catch (Exception $e) {
        error_log("Get referral statistics error: " . $e->getMessage());
    }
    
    return $stats;
}

// Function to get all referrals with pagination
function getReferrals($page = 1, $limit = 50, $filters = []) {
    $conn = getConnection();
    $offset = ($page - 1) * $limit;
    $referrals = [];
    
    try {
        $where_clause = "WHERE 1=1";
        $params = [];
        $types = "";
        
        // Apply filters
        if (!empty($filters['status'])) {
            $where_clause .= " AND r.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        if (!empty($filters['referrer_id'])) {
            $where_clause .= " AND r.referrer_user_id = ?";
            $params[] = $filters['referrer_id'];
            $types .= "i";
        }
        
        if (!empty($filters['date_from'])) {
            $where_clause .= " AND DATE(r.created_at) >= ?";
            $params[] = $filters['date_from'];
            $types .= "s";
        }
        
        if (!empty($filters['date_to'])) {
            $where_clause .= " AND DATE(r.created_at) <= ?";
            $params[] = $filters['date_to'];
            $types .= "s";
        }
        
        // Get total count
        $count_sql = "SELECT COUNT(*) as total FROM referrals r $where_clause";
        $stmt = $conn->prepare($count_sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $total = $stmt->get_result()->fetch_assoc()['total'];
        
        // Get referrals
        $sql = "
            SELECT r.*, 
                   u1.username as referrer_username, u1.role as referrer_role,
                   u2.username as referred_username, u2.role as referred_role,
                   rs.total_referrals as referrer_total_refs,
                   rs.successful_referrals as referrer_successful_refs
            FROM referrals r
            LEFT JOIN users u1 ON r.referrer_user_id = u1.id
            LEFT JOIN users u2 ON r.referred_user_id = u2.id
            LEFT JOIN referral_statistics rs ON r.referrer_user_id = rs.user_id
            $where_clause
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $conn->prepare($sql);
        $all_params = array_merge($params, [$limit, $offset]);
        $all_types = $types . "ii";
        
        if (!empty($all_params)) {
            $stmt->bind_param($all_types, ...$all_params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $referrals[] = $row;
        }
        
        return [
            'data' => $referrals,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
        
    } catch (Exception $e) {
        error_log("Get referrals error: " . $e->getMessage());
        return [
            'data' => [],
            'total' => 0,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => 0
        ];
    }
}

// Function to get referral settings
function getReferralSettings() {
    $conn = getConnection();
    $settings = [];
    
    try {
        $stmt = $conn->prepare("SELECT * FROM referral_settings WHERE is_active = 1 ORDER BY category, setting_key");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $settings[$row['category']][$row['setting_key']] = [
                'value' => $row['setting_value'],
                'type' => $row['setting_type'],
                'description' => $row['description']
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get referral settings error: " . $e->getMessage());
    }
    
    return $settings;
}

// Function to get top referrers
function getTopReferrers($limit = 10) {
    $conn = getConnection();
    $referrers = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT u.id, u.username, u.role, u.email,
                   rs.total_referrals, rs.successful_referrals, rs.total_bonus_earned,
                   w.balance as wallet_balance
            FROM users u
            LEFT JOIN referral_statistics rs ON u.id = rs.user_id
            LEFT JOIN wallets w ON u.id = w.user_id
            WHERE u.status = 'active'
            ORDER BY rs.successful_referrals DESC, rs.total_bonus_earned DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $referrers[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get top referrers error: " . $e->getMessage());
    }
    
    return $referrers;
}

// Handle update referral status
function handleUpdateReferralStatus() {
    global $message, $message_type;
    
    $referral_id = $_POST['referral_id'] ?? 0;
    $new_status = $_POST['new_status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($referral_id) || empty($new_status)) {
        $message = "Invalid input data";
        $message_type = "error";
        return;
    }
    
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET status = ?, notes = ?, confirmed_at = ? 
            WHERE id = ?
        ");
        
        $confirmed_at = ($new_status === 'confirmed') ? date('Y-m-d H:i:s') : null;
        $stmt->bind_param("sssi", $new_status, $notes, $confirmed_at, $referral_id);
        $stmt->execute();
        
        trackAdminAction('update_referral_status', $referral_id, "Updated referral status to $new_status");
        
        $message = "Referral status updated successfully";
        $message_type = "success";
        
    } catch (Exception $e) {
        error_log("Update referral status error: " . $e->getMessage());
        $message = "Error updating referral status";
        $message_type = "error";
    }
}

// Handle process referral bonus
function handleProcessReferralBonus() {
    global $message, $message_type;
    
    $referral_id = $_POST['referral_id'] ?? 0;
    $referrer_bonus = $_POST['referrer_bonus'] ?? 0;
    $referred_bonus = $_POST['referred_bonus'] ?? 0;
    
    if (empty($referral_id)) {
        $message = "Invalid referral ID";
        $message_type = "error";
        return;
    }
    
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get referral details
        $stmt = $conn->prepare("SELECT * FROM referrals WHERE id = ?");
        $stmt->bind_param("i", $referral_id);
        $stmt->execute();
        $referral = $stmt->get_result()->fetch_assoc();
        
        if (!$referral) {
            throw new Exception("Referral not found");
        }
        
        // Update referral with bonus amounts
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET referrer_bonus_earned = ?, referred_bonus_paid = ?, status = 'rewarded'
            WHERE id = ?
        ");
        $stmt->bind_param("ddi", $referrer_bonus, $referred_bonus, $referral_id);
        $stmt->execute();
        
        // Add bonus to referrer wallet
        if ($referrer_bonus > 0) {
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, description, status, created_at)
                VALUES (?, 'credit', ?, ?, 'completed', NOW())
            ");
            $description = "Referral bonus from {$referral['referred_user_id']}";
            $stmt->bind_param("ids", $referral['referrer_user_id'], $referrer_bonus, $description);
            $stmt->execute();
            
            // Update wallet balance
            $stmt = $conn->prepare("
                UPDATE wallets SET balance = balance + ? WHERE user_id = ?
            ");
            $stmt->bind_param("di", $referrer_bonus, $referral['referrer_user_id']);
            $stmt->execute();
            
            // Log referral bonus transaction
            $stmt = $conn->prepare("
                INSERT INTO referral_bonus_transactions 
                (referral_id, user_id, transaction_type, amount, status, processed_at, processed_by)
                VALUES (?, ?, 'referrer_bonus', ?, 'completed', NOW(), ?)
            ");
            $stmt->bind_param("iidi", $referral_id, $referral['referrer_user_id'], $referrer_bonus, $_SESSION['user_id']);
            $stmt->execute();
        }
        
        // Add bonus to referred user wallet
        if ($referred_bonus > 0) {
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, description, status, created_at)
                VALUES (?, 'credit', ?, ?, 'completed', NOW())
            ");
            $description = "Welcome bonus for joining via referral";
            $stmt->bind_param("ids", $referral['referred_user_id'], $referred_bonus, $description);
            $stmt->execute();
            
            // Update wallet balance
            $stmt = $conn->prepare("
                UPDATE wallets SET balance = balance + ? WHERE user_id = ?
            ");
            $stmt->bind_param("di", $referred_bonus, $referral['referred_user_id']);
            $stmt->execute();
            
            // Log referral bonus transaction
            $stmt = $conn->prepare("
                INSERT INTO referral_bonus_transactions 
                (referral_id, user_id, transaction_type, amount, status, processed_at, processed_by)
                VALUES (?, ?, 'referred_bonus', ?, 'completed', NOW(), ?)
            ");
            $stmt->bind_param("iidi", $referral_id, $referral['referred_user_id'], $referred_bonus, $_SESSION['user_id']);
            $stmt->execute();
        }
        
        $conn->commit();
        
        trackAdminAction('process_referral_bonus', $referral_id, "Processed referral bonus: Referrer: $referrer_bonus, Referred: $referred_bonus");
        
        $message = "Referral bonus processed successfully";
        $message_type = "success";
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Process referral bonus error: " . $e->getMessage());
        $message = "Error processing referral bonus: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle upgrade user role
function handleUpgradeUserRole() {
    global $message, $message_type;
    
    $user_id = $_POST['user_id'] ?? 0;
    $new_role = $_POST['new_role'] ?? '';
    $reason = $_POST['reason'] ?? '';
    
    if (empty($user_id) || empty($new_role)) {
        $message = "Invalid input data";
        $message_type = "error";
        return;
    }
    
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get current user role
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!$user) {
            throw new Exception("User not found");
        }
        
        // Update user role
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $user_id);
        $stmt->execute();
        
        // Log role upgrade
        $stmt = $conn->prepare("
            INSERT INTO role_upgrade_history 
            (user_id, previous_role, new_role, upgrade_reason, upgraded_by, upgrade_type)
            VALUES (?, ?, ?, ?, ?, 'manual')
        ");
        $stmt->bind_param("isssi", $user_id, $user['role'], $new_role, $reason, $_SESSION['user_id']);
        $stmt->execute();
        
        $conn->commit();
        
        trackAdminAction('upgrade_user_role', $user_id, "Manually upgraded user role to $new_role: $reason");
        
        $message = "User role upgraded successfully";
        $message_type = "success";
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Upgrade user role error: " . $e->getMessage());
        $message = "Error upgrading user role: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle create referral code
function handleCreateReferralCode() {
    global $message, $message_type;
    
    $user_id = $_POST['user_id'] ?? 0;
    
    if (empty($user_id)) {
        $message = "Invalid user ID";
        $message_type = "error";
        return;
    }
    
    $conn = getConnection();
    
    try {
        // Generate unique referral code
        do {
            $referral_code = generateReferralCode();
            
            $stmt = $conn->prepare("SELECT id FROM referrals WHERE referral_code = ?");
            $stmt->bind_param("s", $referral_code);
            $stmt->execute();
            $result = $stmt->get_result();
            
        } while ($result->num_rows > 0);
        
        // Check if user already has a referral code (look for entries with NULL referred_user_id)
        $stmt = $conn->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id IS NULL LIMIT 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        
        if ($existing) {
            $message = "User already has a referral code";
            $message_type = "error";
            return;
        }
        
        // Create referral entry with NULL referred_user_id (will be updated when someone uses the code)
        $stmt = $conn->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, referral_code, status, notes)
            VALUES (?, NULL, ?, 'pending', 'Generated by admin')
        ");
        $stmt->bind_param("is", $user_id, $referral_code);
        $stmt->execute();
        
        trackAdminAction('create_referral_code', $user_id, "Generated referral code: $referral_code");
        
        $message = "Referral code created successfully: $referral_code";
        $message_type = "success";
        
    } catch (Exception $e) {
        error_log("Create referral code error: " . $e->getMessage());
        $message = "Error creating referral code: " . $e->getMessage();
        $message_type = "error";
    }
}

// Handle update settings
function handleUpdateSettings() {
    global $message, $message_type;
    
    $settings = $_POST['settings'] ?? [];
    
    if (empty($settings)) {
        $message = "No settings provided";
        $message_type = "error";
        return;
    }
    
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("
                UPDATE referral_settings 
                SET setting_value = ?, updated_at = NOW()
                WHERE setting_key = ?
            ");
            $stmt->bind_param("ss", $value, $key);
            $stmt->execute();
        }
        
        $conn->commit();
        
        trackAdminAction('update_referral_settings', null, "Updated referral settings");
        
        $message = "Settings updated successfully";
        $message_type = "success";
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Update settings error: " . $e->getMessage());
        $message = "Error updating settings: " . $e->getMessage();
        $message_type = "error";
    }
}


// Get current page and filters
$page = max(1, intval($_GET['page'] ?? 1));
$filters = [
    'status' => $_GET['status'] ?? '',
    'referrer_id' => $_GET['referrer_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

// Get data
$stats = getReferralStatistics();
$referrals = getReferrals($page, 50, $filters);
$settings = getReferralSettings();
$topReferrers = getTopReferrers(10);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Management - NetSA Bingo Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Dashboard-style stats cards */
         :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
            --sidebar-width: 280px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: var(--header-height);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: calc(100vh - var(--header-height));
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        /* Dashboard Header */
        .dashboard-header {
            margin-bottom: 2rem;
        }

        .dashboard-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            color: #6b7280;
            font-size: 1rem;
        }

        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card.primary {
            border-left-color: #6366f1;
        }
        
        .stats-card.success {
            border-left-color: #10b981;
        }
        
        .stats-card.warning {
            border-left-color: #f59e0b;
        }
        
        .stats-card.info {
            border-left-color: #3b82f6;
        }
        
        .stats-card.danger {
            border-left-color: #ef4444;
        }
        
        .stats-card.secondary {
            border-left-color: #8b5cf6;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .stats-icon {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 2rem;
            opacity: 0.1;
        }
        
        /* Referral table styling */
        .referral-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .table-header {
            background: #f9fafb;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .table-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }
        
        .filter-section {
            background: #f9fafb;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .badge-status {
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .action-btn {
            padding: 0.375rem 0.625rem;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: 1px solid;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
        }
        
        /* Top referrers card */
        .top-referrer-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 3px solid #6366f1;
        }
        
        .top-referrer-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .referral-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .top-referrers-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        /* Dashboard header styling */
        .dashboard-header {
            margin-bottom: 2rem;
        }
        
        .dashboard-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .dashboard-subtitle {
            font-size: 1rem;
            color: #6b7280;
            margin: 0;
        }
        
        /* Button styling */
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none;
            border-radius: 8px;
            padding: 0.625rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
        }
        
        .btn-outline-primary {
            border-color: #6366f1;
            color: #6366f1;
            border-radius: 8px;
            padding: 0.625rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-outline-primary:hover {
            background: #6366f1;
            border-color: #6366f1;
            transform: translateY(-2px);
        }
        
        /* Form styling */
        .form-select, .form-control {
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            padding: 0.625rem 0.875rem;
            transition: all 0.2s ease;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        /* Table styling */
        .table {
            margin: 0;
        }
        
        .table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
            padding: 1rem;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .table tbody tr:hover {
            background: #f9fafb;
        }
        
        /* User info styling */
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            color: #1f2937;
            font-size: 0.875rem;
        }
        
        .user-role {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: capitalize;
        }
        
        /* Pagination styling */
        .pagination {
            margin: 0;
        }
        
        .page-link {
            border: none;
            color: #6b7280;
            padding: 0.5rem 0.75rem;
            margin: 0 0.125rem;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .page-link:hover {
            background: #f3f4f6;
            color: #6366f1;
        }
        
        .page-item.active .page-link {
            background: #6366f1;
            color: white;
        }
        
        /* Alert styling */
        .alert {
            border-radius: 8px;
            border: none;
            padding: 1rem 1.25rem;
        }
        
        /* Modal styling */
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header {
            border-bottom: 1px solid #e5e7eb;
            padding: 1.5rem;
        }
        
        .modal-title {
            font-weight: 600;
            color: #1f2937;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            border-top: 1px solid #e5e7eb;
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">Referral Management</h1>
            <p class="dashboard-subtitle">Manage referral system, bonuses, and role upgrades for your NetSA Bingo platform.</p>
        </div>

        <div class="container-fluid py-4">

            <!-- Alert Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createReferralModal">
                        <i class="fas fa-plus me-2"></i>Create Referral Code
                    </button>
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#settingsModal">
                        <i class="fas fa-cog me-2"></i>Settings
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card primary position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['total_referrals']); ?></div>
                        <div class="stats-label">Total Referrals</div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card warning position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['pending_referrals']); ?></div>
                        <div class="stats-label">Pending</div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card info position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['confirmed_referrals']); ?></div>
                        <div class="stats-label">Confirmed</div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card success position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-gift"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['rewarded_referrals']); ?></div>
                        <div class="stats-label">Rewarded</div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card secondary position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['total_bonus_paid'], 2); ?></div>
                        <div class="stats-label">Total Bonus Paid (ETB)</div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                    <div class="stats-card danger position-relative">
                        <div class="stats-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stats-number"><?php echo number_format($stats['moderator_count']); ?></div>
                        <div class="stats-label">Moderators</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Referrals Table -->
                <div class="col-lg-8">
                    <div class="referral-table">
                        <div class="table-header">
                            <h5 class="table-title mb-0">Referral List</h5>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="exportReferrals()">
                                    <i class="fas fa-download me-1"></i>Export
                                </button>
                                <button type="button" class="btn btn-sm btn-primary" onclick="refreshReferrals()">
                                    <i class="fas fa-sync me-1"></i>Refresh
                                </button>
                            </div>
                        </div>
                        
                        <!-- Filters -->
                        <div class="filter-section">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="pending" <?php echo $filters['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $filters['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="rewarded" <?php echo $filters['status'] === 'rewarded' ? 'selected' : ''; ?>>Rewarded</option>
                                        <option value="rejected" <?php echo $filters['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" name="referrer_id" class="form-control" placeholder="Referrer ID" value="<?php echo htmlspecialchars($filters['referrer_id']); ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($filters['date_from']); ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($filters['date_to']); ?>">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter me-1"></i>Filter
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Referrer</th>
                                        <th>Referred User</th>
                                        <th>Code</th>
                                        <th>Status</th>
                                        <th>Bonus</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($referrals['data'] as $referral): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-light text-dark">#<?php echo $referral['id']; ?></span>
                                            </td>
                                            <td>
                                                <div class="user-info-cell">
                                                    <div class="referral-avatar">
                                                        <?php echo strtoupper(substr($referral['referrer_username'] ?? 'U', 0, 2)); ?>
                                                    </div>
                                                    <div class="user-details">
                                                        <div class="user-name"><?php echo htmlspecialchars($referral['referrer_username'] ?? 'Unknown'); ?></div>
                                                        <div class="user-role"><?php echo htmlspecialchars($referral['referrer_role'] ?? 'user'); ?></div>
                                                        <?php if ($referral['referrer_successful_refs'] > 0): ?>
                                                            <small class="text-success">
                                                                <i class="fas fa-check-circle"></i> <?php echo $referral['referrer_successful_refs']; ?> successful
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($referral['referred_user_id'] && $referral['referred_username']): ?>
                                                    <div class="user-info-cell">
                                                        <div class="referral-avatar">
                                                            <?php echo strtoupper(substr($referral['referred_username'], 0, 2)); ?>
                                                        </div>
                                                        <div class="user-details">
                                                            <div class="user-name"><?php echo htmlspecialchars($referral['referred_username']); ?></div>
                                                            <div class="user-role"><?php echo htmlspecialchars($referral['referred_role'] ?? 'user'); ?></div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-muted">
                                                        <i class="fas fa-user-clock me-2"></i>
                                                        <span>Awaiting referral</span>
                                                        <br><small class="text-muted">Code ready for use</small>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($referral['referral_code']); ?></code>
                                            </td>
                                            <td>
                                                <?php
                                                $status_classes = [
                                                    'pending' => 'bg-warning',
                                                    'confirmed' => 'bg-info',
                                                    'rewarded' => 'bg-success',
                                                    'rejected' => 'bg-danger'
                                                ];
                                                $status_class = $status_classes[$referral['status']] ?? 'bg-secondary';
                                                ?>
                                                <span class="badge <?php echo $status_class; ?> badge-status">
                                                    <?php echo ucfirst($referral['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="small">
                                                    <?php if ($referral['referrer_bonus_earned'] > 0): ?>
                                                        <div class="text-success mb-1">
                                                            <i class="fas fa-arrow-up"></i> <?php echo number_format($referral['referrer_bonus_earned'], 2); ?> ETB
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($referral['referred_bonus_paid'] > 0): ?>
                                                        <div class="text-primary mb-1">
                                                            <i class="fas fa-gift"></i> <?php echo number_format($referral['referred_bonus_paid'], 2); ?> ETB
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($referral['deposit_amount'] > 0): ?>
                                                        <div class="text-muted">
                                                            <i class="fas fa-coins"></i> <?php echo number_format($referral['deposit_amount'], 2); ?> ETB
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!$referral['referred_user_id']): ?>
                                                        <div class="text-muted">
                                                            <i class="fas fa-clock"></i> Awaiting user
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small">
                                                    <div class="text-muted"><?php echo date('M j, Y', strtotime($referral['created_at'])); ?></div>
                                                    <div class="text-muted"><?php echo date('H:i', strtotime($referral['created_at'])); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-primary action-btn" 
                                                            onclick="viewReferral(<?php echo $referral['id']; ?>)"
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($referral['status'] === 'confirmed'): ?>
                                                        <button type="button" class="btn btn-success action-btn" 
                                                                onclick="processBonus(<?php echo $referral['id']; ?>)"
                                                                title="Process Bonus">
                                                            <i class="fas fa-gift"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if (in_array($referral['status'], ['pending', 'confirmed'])): ?>
                                                        <button type="button" class="btn btn-outline-secondary action-btn" 
                                                                onclick="updateStatus(<?php echo $referral['id']; ?>)"
                                                                title="Update Status">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="p-3 border-top bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted">
                                    Showing <?php echo ($referrals['page'] - 1) * $referrals['limit'] + 1; ?> to 
                                    <?php echo min($referrals['page'] * $referrals['limit'], $referrals['total']); ?> 
                                    of <?php echo $referrals['total']; ?> entries
                                </div>
                                <?php if ($referrals['total_pages'] > 1): ?>
                                    <nav>
                                        <ul class="pagination pagination-sm mb-0">
                                            <?php for ($i = 1; $i <= $referrals['total_pages']; $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($filters['status']); ?>&referrer_id=<?php echo urlencode($filters['referrer_id']); ?>&date_from=<?php echo urlencode($filters['date_from']); ?>&date_to=<?php echo urlencode($filters['date_to']); ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Top Referrers -->
                <div class="col-lg-4">
                    <div class="top-referrers-section">
                        <div class="table-header">
                            <h5 class="table-title mb-0">
                                <i class="fas fa-trophy me-2 text-warning"></i>Top Referrers
                            </h5>
                        </div>
                        <div class="p-3">
                            <?php foreach ($topReferrers as $index => $referrer): ?>
                                <div class="top-referrer-card">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center">
                                            <div class="position-relative me-3">
                                                <div class="referral-avatar">
                                                    <?php echo strtoupper(substr($referrer['username'], 0, 2)); ?>
                                                </div>
                                                <?php if ($index < 3): ?>
                                                    <div class="position-absolute top-0 start-100 translate-middle badge bg-<?php echo ['warning', 'secondary', 'danger'][$index]; ?> rounded-circle">
                                                        <?php echo $index + 1; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="user-name"><?php echo htmlspecialchars($referrer['username']); ?></div>
                                                <div class="user-role mb-1"><?php echo htmlspecialchars($referrer['role']); ?></div>
                                                <div class="d-flex gap-3 small text-muted">
                                                    <span><i class="fas fa-check-circle text-success"></i> <?php echo number_format($referrer['successful_referrals']); ?> successful</span>
                                                    <span><i class="fas fa-users text-info"></i> <?php echo number_format($referrer['total_referrals']); ?> total</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold text-primary mb-1">
                                                <?php echo number_format($referrer['total_bonus_earned'], 2); ?> ETB
                                            </div>
                                            <div class="small text-muted">
                                                Balance: <?php echo number_format($referrer['wallet_balance'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3 d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary flex-fill" 
                                                onclick="upgradeRole(<?php echo $referrer['id']; ?>, '<?php echo htmlspecialchars($referrer['username']); ?>', '<?php echo htmlspecialchars($referrer['role']); ?>')">
                                            <i class="fas fa-user-tag me-1"></i>Upgrade Role
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                onclick="viewUserProfile(<?php echo $referrer['id']; ?>)"
                                                title="View Profile">
                                            <i class="fas fa-user"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Create Referral Modal -->
    <div class="modal fade" id="createReferralModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Referral Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_referral_code">
                        <div class="mb-3">
                            <label for="user_id" class="form-label">User ID</label>
                            <input type="number" class="form-control" id="user_id" name="user_id" required>
                            <div class="form-text">Enter the user ID to generate a referral code for</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Generate Code</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Referral Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_referral_status">
                        <input type="hidden" id="update_referral_id" name="referral_id">
                        <div class="mb-3">
                            <label for="new_status" class="form-label">New Status</label>
                            <select class="form-select" id="new_status" name="new_status" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="rewarded">Rewarded</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Process Bonus Modal -->
    <div class="modal fade" id="processBonusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Process Referral Bonus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="process_referral_bonus">
                        <input type="hidden" id="bonus_referral_id" name="referral_id">
                        <div class="mb-3">
                            <label for="referrer_bonus" class="form-label">Referrer Bonus (ETB)</label>
                            <input type="number" step="0.01" class="form-control" id="referrer_bonus" name="referrer_bonus" value="1.50" required>
                            <div class="form-text">Bonus amount for the referrer</div>
                        </div>
                        <div class="mb-3">
                            <label for="referred_bonus" class="form-label">Referred User Bonus (ETB)</label>
                            <input type="number" step="0.01" class="form-control" id="referred_bonus" name="referred_bonus" value="20.00" required>
                            <div class="form-text">Welcome bonus for the referred user</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Process Bonus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Upgrade Role Modal -->
    <div class="modal fade" id="upgradeRoleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upgrade User Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upgrade_user_role">
                        <input type="hidden" id="upgrade_user_id" name="user_id">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <div class="form-control-plaintext">
                                <strong id="upgrade_user_name"></strong> (<span id="upgrade_current_role"></span>)
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="new_role" class="form-label">New Role</label>
                            <select class="form-select" id="upgrade_new_role" name="new_role" required>
                                <option value="player">Player</option>
                                <option value="moderator">Moderator</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upgrade Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Settings Modal -->
    <div class="modal fade" id="settingsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Referral Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <?php if (isset($settings['bonus'])): ?>
                            <div class="form-section">
                                <h6 class="mb-3">Bonus Configuration</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Referrer Bonus Percentage (%)</label>
                                        <input type="number" step="0.01" class="form-control" name="settings[referrer_bonus_percentage]" 
                                               value="<?php echo htmlspecialchars($settings['bonus']['referrer_bonus_percentage']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['referrer_bonus_percentage']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Referred User Bonus (ETB)</label>
                                        <input type="number" step="0.01" class="form-control" name="settings[referred_user_bonus]" 
                                               value="<?php echo htmlspecialchars($settings['bonus']['referred_user_bonus']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['referred_user_bonus']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Moderator Bonus Multiplier</label>
                                        <input type="number" step="0.01" class="form-control" name="settings[moderator_bonus_multiplier]" 
                                               value="<?php echo htmlspecialchars($settings['bonus']['moderator_bonus_multiplier']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['moderator_bonus_multiplier']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Maximum Bonus Per User (ETB)</label>
                                        <input type="number" step="0.01" class="form-control" name="settings[max_referral_bonus_per_user]" 
                                               value="<?php echo htmlspecialchars($settings['bonus']['max_referral_bonus_per_user']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['max_referral_bonus_per_user']['description']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($settings['role_upgrade'])): ?>
                            <div class="form-section">
                                <h6 class="mb-3">Role Upgrade Configuration</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Player to Moderator Threshold</label>
                                        <input type="number" class="form-control" name="settings[player_to_moderator_threshold]" 
                                               value="<?php echo htmlspecialchars($settings['role_upgrade']['player_to_moderator_threshold']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['role_upgrade']['player_to_moderator_threshold']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Moderator Bonus Threshold</label>
                                        <input type="number" class="form-control" name="settings[moderator_bonus_threshold]" 
                                               value="<?php echo htmlspecialchars($settings['role_upgrade']['moderator_bonus_threshold']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['role_upgrade']['moderator_bonus_threshold']['description']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($settings['general'])): ?>
                            <div class="form-section">
                                <h6 class="mb-3">General Configuration</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Referral Code Length</label>
                                        <input type="number" class="form-control" name="settings[referral_code_length]" 
                                               value="<?php echo htmlspecialchars($settings['general']['referral_code_length']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['general']['referral_code_length']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Auto Role Upgrade</label>
                                        <select class="form-select" name="settings[auto_role_upgrade]">
                                            <option value="1" <?php echo $settings['general']['auto_role_upgrade']['value'] == '1' ? 'selected' : ''; ?>>Enabled</option>
                                            <option value="0" <?php echo $settings['general']['auto_role_upgrade']['value'] == '0' ? 'selected' : ''; ?>>Disabled</option>
                                        </select>
                                        <div class="form-text"><?php echo htmlspecialchars($settings['general']['auto_role_upgrade']['description']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($settings['bonus'])): ?>
                            <div class="form-section">
                                <h6 class="mb-3">Deposit Requirements</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Require Deposit for Bonus</label>
                                        <select class="form-select" name="settings[require_deposit_for_bonus]">
                                            <option value="1" <?php echo $settings['bonus']['require_deposit_for_bonus']['value'] == '1' ? 'selected' : ''; ?>>Required</option>
                                            <option value="0" <?php echo $settings['bonus']['require_deposit_for_bonus']['value'] == '0' ? 'selected' : ''; ?>>Not Required</option>
                                        </select>
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['require_deposit_for_bonus']['description']); ?></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Minimum Deposit for Bonus (ETB)</label>
                                        <input type="number" step="0.01" class="form-control" name="settings[minimum_deposit_for_bonus]" 
                                               value="<?php echo htmlspecialchars($settings['bonus']['minimum_deposit_for_bonus']['value']); ?>">
                                        <div class="form-text"><?php echo htmlspecialchars($settings['bonus']['minimum_deposit_for_bonus']['description']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View referral details
        function viewReferral(id) {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'view_referral_details',
                    referral_id: id,
                    description: 'Admin viewed referral details'
                })
            });
            
            // You can implement a modal to show detailed referral information
            console.log('View referral details:', id);
        }

        // Update referral status
        function updateStatus(id) {
            document.getElementById('update_referral_id').value = id;
            const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
            modal.show();
            
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'open_update_status_modal',
                    referral_id: id,
                    description: 'Admin opened update status modal'
                })
            });
        }

        // Process bonus
        function processBonus(id) {
            document.getElementById('bonus_referral_id').value = id;
            const modal = new bootstrap.Modal(document.getElementById('processBonusModal'));
            modal.show();
            
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'open_process_bonus_modal',
                    referral_id: id,
                    description: 'Admin opened process bonus modal'
                })
            });
        }

        // Upgrade user role
        function upgradeRole(userId, username, currentRole) {
            document.getElementById('upgrade_user_id').value = userId;
            document.getElementById('upgrade_user_name').textContent = username;
            document.getElementById('upgrade_current_role').textContent = currentRole;
            document.getElementById('upgrade_new_role').value = currentRole === 'player' ? 'moderator' : 'admin';
            const modal = new bootstrap.Modal(document.getElementById('upgradeRoleModal'));
            modal.show();
            
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'open_upgrade_role_modal',
                    target_user_id: userId,
                    description: 'Admin opened role upgrade modal for ' + username
                })
            });
        }

        // View user profile
        function viewUserProfile(userId) {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'view_user_profile_from_referrals',
                    target_user_id: userId,
                    description: 'Admin viewed user profile from referrals page'
                })
            });
            
            // Redirect to user profile
            window.location.href = `users.php?view=${userId}`;
        }

        // Export referrals
        function exportReferrals() {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'export_referrals',
                    description: 'Admin exported referrals data'
                })
            });
            
            // Get current filters and add export parameter
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            params.set('export_type', 'referrals');
            window.location.href = `referrals.php?${params.toString()}`;
        }

        // Refresh referrals
        function refreshReferrals() {
            // Track admin action
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'refresh_referrals',
                    description: 'Admin refreshed referrals data'
                })
            });
            
            // Reload page
            location.reload();
        }

        // Handle form submissions with tracking
        document.addEventListener('DOMContentLoaded', function() {
            // Track page load
            fetch('ajax/track_admin_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'load_referral_management_page',
                    description: 'Admin loaded referral management page'
                })
            });
            
            // Add click tracking to all buttons
            document.addEventListener('click', function(e) {
                if (e.target.closest('button')) {
                    const btn = e.target.closest('button');
                    const buttonText = btn.textContent.trim();
                    const buttonClass = btn.className;
                    
                    // Track button clicks
                    fetch('ajax/track_admin_action.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            action: 'button_click',
                            description: `Admin clicked button: ${buttonText} (${buttonClass})`
                        })
                    });
                }
            });
            
            // Add form submission tracking
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    const formAction = form.action || 'current page';
                    const submitButton = form.querySelector('button[type="submit"]');
                    const buttonText = submitButton ? submitButton.textContent.trim() : 'Submit';
                    
                    // Track form submissions
                    fetch('ajax/track_admin_action.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            action: 'form_submission',
                            description: `Admin submitted form: ${buttonText} from ${formAction}`
                        })
                    });
                });
            });
        });
    </script>
</body>
</html>
