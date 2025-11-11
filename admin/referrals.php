<?php
session_start();
require_once '../config/database.php';
require_once '../config/game_functions.php';

// Check if admin is logged in
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Handle AJAX actions (same as original)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'get_referral_stats':
                echo json_encode(getReferralStats());
                exit;
                
            case 'get_referrals':
                $page = intval($_POST['page'] ?? 1);
                $limit = intval($_POST['limit'] ?? 20);
                $status = $_POST['status'] ?? 'all';
                $search = $_POST['search'] ?? '';
                
                echo json_encode(getReferrals($page, $limit, $status, $search));
                exit;
                
            case 'update_referral_status':
                $referralId = intval($_POST['referral_id'] ?? 0);
                $status = $_POST['status'] ?? 'pending';
                $rewardAmount = floatval($_POST['reward_amount'] ?? 0);
                
                if ($referralId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid referral ID']);
                    exit;
                }
                
                if (updateReferralStatus($referralId, $status, $rewardAmount)) {
                    echo json_encode(['success' => true, 'message' => 'Referral updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update referral']);
                }
                exit;
                
            case 'pay_referral_reward':
                $referralId = intval($_POST['referral_id'] ?? 0);
                
                if ($referralId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid referral ID']);
                    exit;
                }
                
                if (payReferralReward($referralId)) {
                    echo json_encode(['success' => true, 'message' => 'Reward paid successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to pay reward']);
                }
                exit;
                
            case 'export_referrals':
                $status = $_POST['status'] ?? 'all';
                $search = $_POST['search'] ?? '';
                
                $csvData = exportReferralsCSV($status, $search);
                if ($csvData) {
                    echo json_encode(['success' => true, 'csv_data' => $csvData]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to export referrals']);
                }
                exit;
                
            case 'create_referral':
                $referrerUserId = intval($_POST['referrer_user_id'] ?? 0);
                $referredUserId = intval($_POST['referred_user_id'] ?? 0);
                $referralCode = $_POST['referral_code'] ?? '';
                $rewardAmount = floatval($_POST['reward_amount'] ?? 10.00);
                $status = $_POST['status'] ?? 'pending';
                
                if ($referrerUserId <= 0 || $referredUserId <= 0 || empty($referralCode)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
                    exit;
                }
                
                $result = createReferral($referrerUserId, $referredUserId, $referralCode, $rewardAmount, $status);
                echo json_encode($result);
                exit;
                
            case 'get_referral_details':
                $referralId = intval($_POST['referral_id'] ?? 0);
                
                if ($referralId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid referral ID']);
                    exit;
                }
                
                $result = getReferralDetails($referralId);
                echo json_encode($result);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Include all the functions from the original file
function getReferralStats(): array {
    $conn = getConnection();
    
    try {
        $stats = [];
        
        // Total referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM referrals");
        $stmt->execute();
        $stats['total_referrals'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Pending referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM referrals WHERE status = 'pending'");
        $stmt->execute();
        $stats['pending_referrals'] = $stmt->get_result()->fetch_assoc()['pending'];
        
        // Confirmed referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as confirmed FROM referrals WHERE status = 'confirmed'");
        $stmt->execute();
        $stats['confirmed_referrals'] = $stmt->get_result()->fetch_assoc()['confirmed'];
        
        // Rewarded referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as rewarded FROM referrals WHERE status = 'rewarded'");
        $stmt->execute();
        $stats['rewarded_referrals'] = $stmt->get_result()->fetch_assoc()['rewarded'];
        
        // Total rewards paid
        $stmt = $conn->prepare("SELECT SUM(reward_amount) as total_rewards FROM referrals WHERE status = 'rewarded'");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['total_rewards_paid'] = $result['total_rewards'] ?? 0;
        
        // This month referrals
        $stmt = $conn->prepare("SELECT COUNT(*) as this_month FROM referrals WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
        $stmt->execute();
        $stats['this_month_referrals'] = $stmt->get_result()->fetch_assoc()['this_month'];
        
        // Top referrers
        $stmt = $conn->prepare("
            SELECT u.username, u.email, COUNT(r.id) as referral_count, SUM(r.reward_amount) as total_earned
            FROM referrals r
            JOIN users u ON r.referrer_user_id = u.id
            WHERE r.status = 'rewarded'
            GROUP BY r.referrer_user_id
            ORDER BY referral_count DESC
            LIMIT 5
        ");
        $stmt->execute();
        $stats['top_referrers'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        return $stats;
        
    } catch (Exception $e) {
        error_log("Get referral stats error: " . $e->getMessage());
        return [];
    }
}

function getReferrals(int $page = 1, int $limit = 20, string $status = 'all', string $search = ''): array {
    $conn = getConnection();
    $offset = ($page - 1) * $limit;
    
    try {
        // Build WHERE clause
        $where = [];
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $where[] = "r.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $where[] = "(u.username LIKE ? OR u.email LIKE ? OR r.referral_code LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) as total
            FROM referrals r
            JOIN users referrer ON r.referrer_user_id = referrer.id
            JOIN users referred ON r.referred_user_id = referred.id
            $whereClause
        ";
        
        $stmt = $conn->prepare($countSql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $total = $stmt->get_result()->fetch_assoc()['total'];
        
        // Get referrals data
        $sql = "
            SELECT r.*, 
                   referrer.username as referrer_username, referrer.email as referrer_email,
                   referred.username as referred_username, referred.email as referred_email
            FROM referrals r
            JOIN users referrer ON r.referrer_user_id = referrer.id
            JOIN users referred ON r.referred_user_id = referred.id
            $whereClause
            ORDER BY r.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $referrals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        return [
            'referrals' => $referrals,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
        
    } catch (Exception $e) {
        error_log("Get referrals error: " . $e->getMessage());
        return [
            'referrals' => [],
            'total' => 0,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => 0
        ];
    }
}

function updateReferralStatus(int $referralId, string $status, float $rewardAmount = 0): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            UPDATE referrals 
            SET status = ?, reward_amount = ?, confirmed_at = IF(status = 'confirmed', NOW(), confirmed_at)
            WHERE id = ?
        ");
        $stmt->bind_param("sdi", $status, $rewardAmount, $referralId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update referral status error: " . $e->getMessage());
        return false;
    }
}

function payReferralReward(int $referralId): bool {
    $conn = getConnection();
    
    try {
        $conn->begin_transaction();
        
        // Get referral details
        $stmt = $conn->prepare("SELECT * FROM referrals WHERE id = ? AND status = 'confirmed'");
        $stmt->bind_param("i", $referralId);
        $stmt->execute();
        $referral = $stmt->get_result()->fetch_assoc();
        
        if (!$referral) {
            throw new Exception('Referral not found or not confirmed');
        }
        
        // Update referral status to rewarded
        $stmt = $conn->prepare("UPDATE referrals SET status = 'rewarded' WHERE id = ?");
        $stmt->bind_param("i", $referralId);
        $stmt->execute();
        
        // Add reward to referrer's balance
        $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->bind_param("di", $referral['reward_amount'], $referral['referrer_user_id']);
        $stmt->execute();
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Pay referral reward error: " . $e->getMessage());
        return false;
    }
}

function exportReferralsCSV(string $status = 'all', string $search = ''): string {
    $conn = getConnection();
    
    try {
        // Build WHERE clause
        $where = [];
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $where[] = "r.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $where[] = "(u.username LIKE ? OR u.email LIKE ? OR r.referral_code LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "
            SELECT r.id, r.referral_code, r.reward_amount, r.reward_currency, r.status, r.created_at, r.confirmed_at,
                   referrer.username as referrer_username, referrer.email as referrer_email,
                   referred.username as referred_username, referred.email as referred_email
            FROM referrals r
            JOIN users referrer ON r.referrer_user_id = referrer.id
            JOIN users referred ON r.referred_user_id = referred.id
            $whereClause
            ORDER BY r.created_at DESC
        ";
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $csv = "ID,Referral Code,Referrer Username,Referrer Email,Referred Username,Referred Email,Reward Amount,Reward Currency,Status,Created At,Confirmed At\n";
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%.8f,%s,%s,%s,%s\n",
                $row['id'],
                '"' . str_replace('"', '""', $row['referral_code']) . '"',
                '"' . str_replace('"', '""', $row['referrer_username']) . '"',
                '"' . str_replace('"', '""', $row['referrer_email']) . '"',
                '"' . str_replace('"', '""', $row['referred_username']) . '"',
                '"' . str_replace('"', '""', $row['referred_email']) . '"',
                $row['reward_amount'],
                $row['reward_currency'],
                $row['status'],
                $row['created_at'],
                $row['confirmed_at'] ?? 'N/A'
            );
        }
        
        return $csv;
        
    } catch (Exception $e) {
        error_log("Export referrals error: " . $e->getMessage());
        return '';
    }
}

function createReferral(int $referrerUserId, int $referredUserId, string $referralCode, float $rewardAmount, string $status): array {
    $conn = getConnection();
    
    try {
        // Validate users exist
        $stmt = $conn->prepare("SELECT id FROM users WHERE id IN (?, ?)");
        $stmt->bind_param("ii", $referrerUserId, $referredUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows < 2) {
            return ['success' => false, 'message' => 'One or both users do not exist'];
        }
        
        // Check if referral already exists
        $stmt = $conn->prepare("SELECT id FROM referrals WHERE referrer_user_id = ? AND referred_user_id = ?");
        $stmt->bind_param("ii", $referrerUserId, $referredUserId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        
        if ($existing) {
            return ['success' => false, 'message' => 'Referral already exists for these users'];
        }
        
        // Create referral
        $stmt = $conn->prepare("
            INSERT INTO referrals (referrer_user_id, referred_user_id, referral_code, reward_amount, reward_currency, status) 
            VALUES (?, ?, ?, ?, 'ETB', ?)
        ");
        $stmt->bind_param("iisds", $referrerUserId, $referredUserId, $referralCode, $rewardAmount, $status);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Referral created successfully', 'referral_id' => $conn->insert_id];
        } else {
            return ['success' => false, 'message' => 'Failed to create referral'];
        }
        
    } catch (Exception $e) {
        error_log("Create referral error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function getReferralDetails(int $referralId): array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT r.*, 
                   referrer.id as referrer_id, referrer.username as referrer_username, referrer.email as referrer_email, referrer.role as referrer_role,
                   referred.id as referred_id, referred.username as referred_username, referred.email as referred_email, referred.role as referred_role
            FROM referrals r
            JOIN users referrer ON r.referrer_user_id = referrer.id
            JOIN users referred ON r.referred_user_id = referred.id
            WHERE r.id = ?
        ");
        $stmt->bind_param("i", $referralId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result) {
            return ['success' => true, 'referral' => $result];
        } else {
            return ['success' => false, 'message' => 'Referral not found'];
        }
        
    } catch (Exception $e) {
        error_log("Get referral details error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}

$pageTitle = "Referral Management";
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- Main Content Area -->
<div class="main-content">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-content">
                <div class="page-title-section">
                    <h1 class="page-title">
                        <i class="fas fa-gift me-3"></i>Referral Management
                    </h1>
                    <p class="page-subtitle">Manage user referrals and reward programs</p>
                </div>
                <div class="page-actions">
                    <button class="btn btn-primary" onclick="showCreateModal()">
                        <i class="fas fa-plus me-2"></i>Create Referral
                    </button>
                    <button class="btn btn-success" onclick="exportReferrals()">
                        <i class="fas fa-download me-2"></i>Export CSV
                    </button>
                    <button class="btn btn-outline-light" onclick="refreshReferrals()">
                        <i class="fas fa-sync me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistics Dashboard -->
        <div class="stats-grid">
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h2 class="stat-number" id="totalReferrals">0</h2>
                    <p class="stat-label">Total Referrals</p>
                    <div class="stat-change">
                        <i class="fas fa-arrow-up"></i>
                        <span>All time</span>
                    </div>
                </div>
            </div>

            <div class="stat-card stat-card-warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h2 class="stat-number" id="pendingReferrals">0</h2>
                    <p class="stat-label">Pending</p>
                    <div class="stat-change">
                        <i class="fas fa-hourglass-half"></i>
                        <span>Awaiting confirmation</span>
                    </div>
                </div>
            </div>

            <div class="stat-card stat-card-info">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h2 class="stat-number" id="confirmedReferrals">0</h2>
                    <p class="stat-label">Confirmed</p>
                    <div class="stat-change">
                        <i class="fas fa-check"></i>
                        <span>Ready for payment</span>
                    </div>
                </div>
            </div>

            <div class="stat-card stat-card-success">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-content">
                    <h2 class="stat-number" id="rewardedReferrals">0</h2>
                    <p class="stat-label">Rewarded</p>
                    <div class="stat-change">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Paid out</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="additional-stats">
            <div class="stat-card">
                <div class="stat-content">
                    <h6 class="stat-label">Total Rewards Paid</h6>
                    <h4 class="stat-number" id="totalRewardsPaid">$0.00</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h6 class="stat-label">This Month Referrals</h6>
                    <h4 class="stat-number" id="thisMonthReferrals">0</h4>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h6 class="stat-label">Top Referrer</h6>
                    <h4 class="stat-number" id="topReferrer">-</h4>
                </div>
            </div>
        </div>

        <!-- Main Content Card -->
        <div class="content-card">
            <div class="card-header-modern">
                <div class="card-title-section">
                    <h5 class="card-title">
                        <i class="fas fa-list me-2"></i>Referrals List
                    </h5>
                    <span class="card-subtitle">Manage and monitor all referral activities</span>
                </div>
                <div class="card-filters">
                    <div class="filter-group">
                        <select id="statusFilter" class="form-select-modern" onchange="loadReferrals()">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="rewarded">Rewarded</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <div class="search-input-wrapper">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" class="search-input-modern" placeholder="Search referrals..." onkeyup="handleSearch(event)">
                        </div>
                    </div>
                    <div class="filter-group">
                        <select id="limitSelect" class="form-select-modern" onchange="loadReferrals()">
                            <option value="20">20 per page</option>
                            <option value="50">50 per page</option>
                            <option value="100">100 per page</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="card-body-modern">
                <div class="table-responsive-modern">
                    <table class="data-table-modern">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Referral Code</th>
                                <th>Referrer</th>
                                <th>Referred User</th>
                                <th>Reward Amount</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="referralsTableBody">
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="loading-spinner">
                                        <div class="spinner"></div>
                                        <p>Loading referrals...</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="pagination-modern" id="paginationWrapper">
                    <!-- Pagination will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Referral Modal -->
<div class="modal-modern" id="createReferralModal">
    <div class="modal-backdrop" onclick="closeCreateModal()"></div>
    <div class="modal-content-modern">
        <div class="modal-header-modern" style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white;">
            <div class="modal-title-section">
                <i class="fas fa-plus me-2"></i>
                <h5 class="modal-title">Create New Referral</h5>
            </div>
            <button class="modal-close-btn" onclick="closeCreateModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body-modern">
            <form id="createReferralForm">
                <div class="mb-3">
                    <label class="form-label">Referrer User ID</label>
                    <input type="number" name="referrer_user_id" class="form-select-modern" required>
                    <small class="text-muted">Enter the user ID of the referrer</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Referred User ID</label>
                    <input type="number" name="referred_user_id" class="form-select-modern" required>
                    <small class="text-muted">Enter the user ID of the referred user</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Referral Code</label>
                    <input type="text" name="referral_code" class="form-select-modern" required>
                    <small class="text-muted">Enter or generate a referral code</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reward Amount (ETB)</label>
                    <input type="number" name="reward_amount" class="form-select-modern" value="10.00" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select-modern">
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="rewarded">Rewarded</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer-modern">
            <button class="btn btn-secondary" onclick="closeCreateModal()">Cancel</button>
            <button class="btn btn-primary" onclick="createReferral()">
                <i class="fas fa-plus me-2"></i>Create Referral
            </button>
        </div>
    </div>
</div>

<!-- View Referral Modal -->
<div class="modal-modern" id="viewReferralModal">
    <div class="modal-backdrop" onclick="closeViewModal()"></div>
    <div class="modal-content-modern" style="max-width: 600px;">
        <div class="modal-header-modern" style="background: linear-gradient(135deg, #3b82f6, #60a5fa); color: white;">
            <div class="modal-title-section">
                <i class="fas fa-eye me-2"></i>
                <h5 class="modal-title">Referral Details</h5>
            </div>
            <button class="modal-close-btn" onclick="closeViewModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body-modern" id="viewReferralContent">
            <!-- Content will be loaded dynamically -->
        </div>
        <div class="modal-footer-modern">
            <button class="btn btn-secondary" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>

<!-- Edit Referral Modal -->
<div class="modal-modern" id="editReferralModal">
    <div class="modal-backdrop" onclick="closeEditModal()"></div>
    <div class="modal-content-modern">
        <div class="modal-header-modern modal-header-warning">
            <div class="modal-title-section">
                <i class="fas fa-edit me-2"></i>
                <h5 class="modal-title">Edit Referral</h5>
            </div>
            <button class="modal-close-btn" onclick="closeEditModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body-modern" id="editReferralContent">
            <!-- Content will be loaded dynamically -->
        </div>
        <div class="modal-footer-modern">
            <button class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
            <button class="btn btn-warning" onclick="saveReferral()">
                <i class="fas fa-save me-2"></i>Save Changes
            </button>
        </div>
    </div>
</div>

<!-- Custom CSS Styles -->
<style>
/* Main Content Styles */
.main-content {
    margin-left: 280px;
    min-height: calc(100vh - 70px);
    background: #f8fafc;
    transition: margin-left 0.3s ease;
    padding: 2rem;
}

.content-wrapper {
    max-width: 1400px;
    margin: 0 auto;
}

/* Page Header */
.page-header {
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 10px 30px rgba(99, 102, 241, 0.2);
}

.page-header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.page-title {
    color: white;
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
    display: flex;
    align-items: center;
}

.page-subtitle {
    color: rgba(255, 255, 255, 0.8);
    margin: 0.5rem 0 0 0;
    font-size: 1rem;
}

.page-actions {
    display: flex;
    gap: 1rem;
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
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
    background: linear-gradient(90deg, var(--card-color, #6366f1), var(--card-color-light, #8b5cf6));
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
}

.stat-card-primary { --card-color: #6366f1; --card-color-light: #8b5cf6; }
.stat-card-warning { --card-color: #f59e0b; --card-color-light: #fbbf24; }
.stat-card-success { --card-color: #10b981; --card-color-light: #22c55e; }
.stat-card-info { --card-color: #3b82f6; --card-color-light: #60a5fa; }

.stat-icon {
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
    box-shadow: 0 4px 16px rgba(var(--card-color-rgb, 99, 102, 241), 0.3);
}

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1f2937;
    margin: 0 0 0.5rem 0;
    line-height: 1;
}

.stat-label {
    color: #6b7280;
    font-size: 0.9rem;
    margin: 0 0 1rem 0;
    font-weight: 500;
}

.stat-change {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: #10b981;
}

.stat-change i {
    font-size: 0.7rem;
}

/* Additional Stats */
.additional-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
}

.stat-card-gradient .stat-content h6 {
    color: rgba(255, 255, 255, 0.8);
}

.stat-card-gradient .stat-content h4 {
    color: white;
}

/* Content Card */
.content-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.card-header-modern {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.card-title-section {
    margin-bottom: 1rem;
}

.card-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #1f2937;
    margin: 0;
    display: flex;
    align-items: center;
}

.card-subtitle {
    color: #6b7280;
    font-size: 0.9rem;
    margin-top: 0.25rem;
}

.card-filters {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-group {
    min-width: 200px;
}

.form-select-modern {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    background: white;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.form-select-modern:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.search-input-wrapper {
    position: relative;
}

.search-input-wrapper i {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #6b7280;
}

.search-input-modern {
    width: 100%;
    padding: 0.75rem 1rem 0.75rem 2.5rem;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    background: white;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.search-input-modern:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

/* Table Styles */
.table-responsive-modern {
    overflow-x: auto;
}

.data-table-modern {
    width: 100%;
    border-collapse: collapse;
}

.data-table-modern th {
    background: #f8fafc;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 2px solid #e5e7eb;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table-modern td {
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: middle;
}

.data-table-modern tbody tr {
    transition: background-color 0.2s ease;
}

.data-table-modern tbody tr:hover {
    background-color: #f8fafc;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 0.5rem;
}

.btn-action {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.btn-edit {
    background: #f59e0b;
    color: white;
}

.btn-edit:hover {
    background: #d97706;
    transform: translateY(-2px);
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
    transform: translateY(-2px);
}

/* Pagination */
.pagination-modern {
    display: flex;
    justify-content: between;
    align-items: center;
    padding: 1.5rem;
    border-top: 1px solid #e5e7eb;
    gap: 1rem;
}

.pagination-info {
    color: #6b7280;
    font-size: 0.9rem;
}

.pagination {
    display: flex;
    gap: 0.5rem;
}

.page-link {
    padding: 0.5rem 1rem;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: white;
    color: #374151;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.page-link:hover {
    background: #f8fafc;
    border-color: #6366f1;
    color: #6366f1;
}

.page-link.active {
    background: #6366f1;
    border-color: #6366f1;
    color: white;
}

/* Modal Styles */
.modal-modern {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
}

.modal-modern.show {
    display: flex;
}

.modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    z-index: 1;
}

.modal-content-modern {
    position: relative;
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: modalSlideIn 0.3s ease;
    z-index: 2;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.modal-header-modern {
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header-warning {
    background: linear-gradient(135deg, #f59e0b, #fbbf24);
    color: white;
}

.modal-title-section {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modal-title {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
}

.modal-close-btn {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.modal-close-btn:hover {
    background: rgba(255, 255, 255, 0.3);
}

.modal-body-modern {
    padding: 1.5rem;
}

.modal-footer-modern {
    padding: 1.5rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

/* Loading Spinner */
.loading-spinner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    padding: 2rem;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #e5e7eb;
    border-top: 4px solid #6366f1;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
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

.bg-warning { background: #f59e0b; color: white; }
.bg-info { background: #3b82f6; color: white; }
.bg-success { background: #10b981; color: white; }
.bg-danger { background: #ef4444; color: white; }
.bg-secondary { background: #6b7280; color: white; }

/* Responsive Design */
@media (max-width: 1200px) {
    .main-content {
        margin-left: 80px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
}

@media (max-width: 768px) {
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .page-header-content {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .page-actions {
        justify-content: center;
    }
    
    .card-filters {
        flex-direction: column;
    }
    
    .filter-group {
        min-width: auto;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .additional-stats {
        grid-template-columns: 1fr;
    }
}

/* Collapsed Sidebar Support */
.admin-sidebar.collapsed + .main-content {
    margin-left: 80px;
}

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
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #5558dd, #7c3aed);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #22c55e);
    color: white;
}

.btn-success:hover {
    background: linear-gradient(135deg, #059669, #16a34a);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
}

.btn-warning {
    background: linear-gradient(135deg, #f59e0b, #fbbf24);
    color: white;
}

.btn-warning:hover {
    background: linear-gradient(135deg, #d97706, #f59e0b);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(245, 158, 11, 0.3);
}

.btn-secondary {
    background: #6b7280;
    color: white;
}

.btn-secondary:hover {
    background: #4b5563;
    transform: translateY(-2px);
}

.btn-outline-light {
    background: transparent;
    color: white;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.btn-outline-light:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.5);
}

/* Form Styles */
.form-label {
    display: block;
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.mb-3 {
    margin-bottom: 1rem;
}

.text-muted {
    color: #6b7280;
    font-size: 0.85rem;
}

/* User Info Styles */
.user-info {
    display: flex;
    flex-direction: column;
}

.user-name {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.25rem;
}
</style>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
let currentPage = 1;
let currentLimit = 20;
let currentStatus = 'all';
let currentSearch = '';

// Load statistics
function loadStats() {
    fetch('?action=get_referral_stats', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success !== false) {
            animateNumber('totalReferrals', data.total_referrals || 0);
            animateNumber('pendingReferrals', data.pending_referrals || 0);
            animateNumber('confirmedReferrals', data.confirmed_referrals || 0);
            animateNumber('rewardedReferrals', data.rewarded_referrals || 0);
            
            document.getElementById('totalRewardsPaid').textContent = '$' + (data.total_rewards_paid || 0).toFixed(2);
            document.getElementById('thisMonthReferrals').textContent = data.this_month_referrals || 0;
            
            if (data.top_referrers && data.top_referrers.length > 0) {
                document.getElementById('topReferrer').textContent = data.top_referrers[0].username;
            }
        }
    })
    .catch(error => {
        console.error('Error loading stats:', error);
    });
}

// Animate number counting
function animateNumber(elementId, targetNumber) {
    const element = document.getElementById(elementId);
    const startNumber = parseInt(element.textContent) || 0;
    const duration = 1000;
    const steps = 30;
    const increment = (targetNumber - startNumber) / steps;
    let current = startNumber;
    let step = 0;
    
    const timer = setInterval(() => {
        step++;
        current += increment;
        
        if (step >= steps) {
            element.textContent = targetNumber;
            clearInterval(timer);
        } else {
            element.textContent = Math.round(current);
        }
    }, duration / steps);
}

// Load referrals
function loadReferrals(page = 1) {
    currentPage = page;
    currentStatus = document.getElementById('statusFilter').value;
    currentLimit = parseInt(document.getElementById('limitSelect').value);
    
    // Show loading state
    const tbody = document.getElementById('referralsTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="9" class="text-center py-5">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p>Loading referrals...</p>
                </div>
            </td>
        </tr>
    `;
    
    const formData = new FormData();
    formData.append('action', 'get_referrals');
    formData.append('page', currentPage);
    formData.append('limit', currentLimit);
    formData.append('status', currentStatus);
    formData.append('search', currentSearch);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success !== false) {
            renderReferralsTable(data.referrals);
            renderPagination(data);
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error loading referrals:', error);
        Swal.fire('Error', 'Failed to load referrals', 'error');
    });
}

// Render referrals table
function renderReferralsTable(referrals) {
    const tbody = document.getElementById('referralsTableBody');
    
    if (referrals.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-5">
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
            <td><strong>#${referral.id}</strong></td>
            <td><code class="badge bg-light text-dark">${referral.referral_code}</code></td>
            <td>
                <div class="user-info">
                    <div class="user-name">${referral.referrer_username}</div>
                    <small class="text-muted">${referral.referrer_email}</small>
                </div>
            </td>
            <td>
                <div class="user-info">
                    <div class="user-name">${referral.referred_username}</div>
                    <small class="text-muted">${referral.referred_email}</small>
                </div>
            </td>
            <td><strong>${parseFloat(referral.reward_amount).toFixed(2)} ETB</strong></td>
            <td>
                <span class="badge bg-${getStatusColor(referral.status)}">
                    ${referral.status.charAt(0).toUpperCase() + referral.status.slice(1)}
                </span>
            </td>
            <td><small>${formatDate(referral.created_at)}</small></td>
            <td>
                <div class="action-buttons">
                    <button class="btn-action" style="background: #3b82f6; color: white;" onclick="viewReferral(${referral.id})" title="View Details">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn-action btn-edit" onclick="editReferral(${referral.id})" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    ${referral.status === 'confirmed' ? `
                        <button class="btn-action btn-success" onclick="payReward(${referral.id})" title="Pay Reward">
                            <i class="fas fa-dollar-sign"></i>
                        </button>
                    ` : ''}
                </div>
            </td>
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
    return new Date(dateString).toLocaleString();
}

// Render pagination
function renderPagination(data) {
    const wrapper = document.getElementById('paginationWrapper');
    const { page, total_pages, total } = data;
    
    if (total_pages <= 1) {
        wrapper.innerHTML = '';
        return;
    }
    
    let pagination = '<div class="pagination-modern">';
    pagination += `<div class="pagination-info">Showing ${((page-1) * currentLimit) + 1} to ${Math.min(page * currentLimit, total)} of ${total} entries</div>`;
    
    pagination += '<div class="pagination">';
    
    // Previous
    if (page > 1) {
        pagination += `<a href="#" class="page-link" onclick="loadReferrals(${page - 1})">
            <i class="fas fa-chevron-left"></i> Previous
        </a>`;
    }
    
    // Page numbers
    const startPage = Math.max(1, page - 2);
    const endPage = Math.min(total_pages, page + 2);
    
    for (let i = startPage; i <= endPage; i++) {
        const active = i === page ? 'active' : '';
        pagination += `<a href="#" class="page-link ${active}" onclick="loadReferrals(${i})">${i}</a>`;
    }
    
    // Next
    if (page < total_pages) {
        pagination += `<a href="#" class="page-link" onclick="loadReferrals(${page + 1})">
            Next <i class="fas fa-chevron-right"></i>
        </a>`;
    }
    
    pagination += '</div></div>';
    wrapper.innerHTML = pagination;
}

// Handle search
function handleSearch(event) {
    if (event.key === 'Enter') {
        currentSearch = document.getElementById('searchInput').value;
        loadReferrals(1);
    }
}

// Edit referral
function editReferral(id) {
    // Load referral details and show modal
    fetch('?action=get_referrals', {
        method: 'POST',
        body: new FormData().append('action', 'get_referrals')
    })
    .then(response => response.json())
    .then(data => {
        const referral = data.referrals.find(r => r.id === id);
        if (referral) {
            const content = `
                <form id="referralEditForm">
                    <input type="hidden" name="referral_id" value="${referral.id}">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select-modern">
                            <option value="pending" ${referral.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="confirmed" ${referral.status === 'confirmed' ? 'selected' : ''}>Confirmed</option>
                            <option value="rewarded" ${referral.status === 'rewarded' ? 'selected' : ''}>Rewarded</option>
                            <option value="rejected" ${referral.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reward Amount</label>
                        <input type="number" name="reward_amount" class="form-select-modern" value="${referral.reward_amount}" step="0.01">
                    </div>
                </form>
            `;
            document.getElementById('editReferralContent').innerHTML = content;
            document.getElementById('editReferralModal').classList.add('show');
        }
    });
}

// Close modal
function closeEditModal() {
    document.getElementById('editReferralModal').classList.remove('show');
}

// Save referral
function saveReferral() {
    const form = document.getElementById('referralEditForm');
    const formData = new FormData(form);
    formData.append('action', 'update_referral_status');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success', data.message, 'success');
            closeEditModal();
            loadReferrals(currentPage);
            loadStats();
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    });
}

// Pay reward
function payReward(id) {
    Swal.fire({
        title: 'Pay Referral Reward',
        text: 'Are you sure you want to pay the reward for this referral?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Pay Reward',
        customClass: {
            confirmButton: 'btn btn-success',
            cancelButton: 'btn btn-secondary'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'pay_referral_reward');
            formData.append('referral_id', id);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success');
                    loadReferrals(currentPage);
                    loadStats();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }
    });
}

// Export referrals
function exportReferrals() {
    const formData = new FormData();
    formData.append('action', 'export_referrals');
    formData.append('status', currentStatus);
    formData.append('search', currentSearch);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Create download link
            const blob = new Blob([data.csv_data], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'referrals_' + new Date().toISOString().split('T')[0] + '.csv';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            Swal.fire('Success', 'Referrals exported successfully', 'success');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    });
}

// Refresh referrals
function refreshReferrals() {
    loadStats();
    loadReferrals(currentPage);
}

// Show create modal
function showCreateModal() {
    document.getElementById('createReferralModal').classList.add('show');
}

// Close create modal
function closeCreateModal() {
    document.getElementById('createReferralModal').classList.remove('show');
    document.getElementById('createReferralForm').reset();
}

// Create referral
function createReferral() {
    const form = document.getElementById('createReferralForm');
    const formData = new FormData(form);
    formData.append('action', 'create_referral');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success', data.message, 'success');
            closeCreateModal();
            loadReferrals(currentPage);
            loadStats();
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error creating referral:', error);
        Swal.fire('Error', 'Failed to create referral', 'error');
    });
}

// View referral details
function viewReferral(id) {
    const formData = new FormData();
    formData.append('action', 'get_referral_details');
    formData.append('referral_id', id);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const r = data.referral;
            const content = `
                <div style="padding: 1rem;">
                    <div style="margin-bottom: 1.5rem;">
                        <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Referral ID</h6>
                        <p style="font-size: 1.1rem; font-weight: 600; color: #1f2937;">#${r.id}</p>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Referral Code</h6>
                        <code style="background: #f3f4f6; padding: 0.5rem 1rem; border-radius: 8px; font-size: 1rem;">${r.referral_code}</code>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Referrer</h6>
                            <p style="font-weight: 600; color: #1f2937; margin-bottom: 0.25rem;">${r.referrer_username}</p>
                            <p style="font-size: 0.85rem; color: #6b7280; margin-bottom: 0.25rem;">${r.referrer_email}</p>
                            <span class="badge bg-secondary" style="font-size: 0.75rem;">${r.referrer_role}</span>
                        </div>
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Referred User</h6>
                            <p style="font-weight: 600; color: #1f2937; margin-bottom: 0.25rem;">${r.referred_username}</p>
                            <p style="font-size: 0.85rem; color: #6b7280; margin-bottom: 0.25rem;">${r.referred_email}</p>
                            <span class="badge bg-secondary" style="font-size: 0.75rem;">${r.referred_role}</span>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Reward Amount</h6>
                            <p style="font-size: 1.25rem; font-weight: 700; color: #10b981;">${parseFloat(r.reward_amount).toFixed(2)} ${r.reward_currency}</p>
                        </div>
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Status</h6>
                            <span class="badge bg-${getStatusColor(r.status)}" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                ${r.status.charAt(0).toUpperCase() + r.status.slice(1)}
                            </span>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Created At</h6>
                            <p style="color: #1f2937;">${formatDate(r.created_at)}</p>
                        </div>
                        <div>
                            <h6 style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">Confirmed At</h6>
                            <p style="color: #1f2937;">${r.confirmed_at ? formatDate(r.confirmed_at) : 'Not confirmed yet'}</p>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('viewReferralContent').innerHTML = content;
            document.getElementById('viewReferralModal').classList.add('show');
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error loading referral details:', error);
        Swal.fire('Error', 'Failed to load referral details', 'error');
    });
}

// Close view modal
function closeViewModal() {
    document.getElementById('viewReferralModal').classList.remove('show');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadStats();
    loadReferrals();
    
    // Close modals when clicking backdrop
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-backdrop')) {
            closeEditModal();
            closeCreateModal();
            closeViewModal();
        }
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEditModal();
            closeCreateModal();
            closeViewModal();
        }
        if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
            e.preventDefault();
            refreshReferrals();
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
