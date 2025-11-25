<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/referral_helper.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$currentUser = getCurrentUser();
$userId = $currentUser['id'];

// Get user's referral code
$myReferralCode = getUserReferralCode($userId);

// Get referral statistics
$conn = getConnection();
$stats = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(rs.total_referrals, 0) as total_referrals,
            COALESCE(rs.successful_referrals, 0) as successful_referrals,
            COALESCE(rs.pending_referrals, 0) as pending_referrals,
            COALESCE(rs.total_bonus_earned, 0) as total_bonus_earned,
            COALESCE(rs.total_bonus_paid, 0) as total_bonus_paid
        FROM users u
        LEFT JOIN referral_statistics rs ON u.id = rs.user_id
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
} catch (Exception $e) {
    error_log("Get referral stats error: " . $e->getMessage());
    $stats = [
        'total_referrals' => 0,
        'successful_referrals' => 0,
        'pending_referrals' => 0,
        'total_bonus_earned' => 0,
        'total_bonus_paid' => 0
    ];
}

// Get recent referrals
$recentReferrals = [];
try {
    $stmt = $conn->prepare("
        SELECT r.*, u.username as referred_username, u.created_at as user_joined
        FROM referrals r
        LEFT JOIN users u ON r.referred_user_id = u.id
        WHERE r.referrer_user_id = ?
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recentReferrals[] = $row;
    }
} catch (Exception $e) {
    error_log("Get recent referrals error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Referrals - NetSA Bingo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .referral-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .referral-code-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            margin: 1rem 0;
        }
        
        .referral-code {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 3px;
            margin: 0.5rem 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            border-left: 4px solid #667eea;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .referral-link {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .btn-copy {
            background: #28a745;
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-copy:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .referral-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-rewarded { background: #d4edda; color: #155724; }
        .status-awaiting { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Header -->
                <div class="text-center text-white mb-4">
                    <h1 class="display-4 fw-bold">My Referrals</h1>
                    <p class="lead">Share your referral code and earn bonuses!</p>
                </div>
                
                <!-- My Referral Code Card -->
                <div class="referral-card">
                    <h3 class="text-center mb-3">
                        <i class="fas fa-share-alt text-primary me-2"></i>
                        Your Referral Code
                    </h3>
                    
                    <?php if ($myReferralCode): ?>
                        <div class="referral-code-display">
                            <div class="referral-code" id="referralCode"><?php echo htmlspecialchars($myReferralCode); ?></div>
                            <button class="btn btn-copy" onclick="copyReferralCode()">
                                <i class="fas fa-copy me-2"></i>Copy Code
                            </button>
                        </div>
                        
                        <div class="referral-link">
                            <label class="form-label fw-bold">Share this link:</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="referralLink" 
                                       value="<?php echo $_SERVER['HTTP_HOST']; ?>/register.php?ref=<?php echo urlencode($myReferralCode); ?>" readonly>
                                <button class="btn btn-outline-primary" onclick="copyReferralLink()">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            Your referral code is being generated. Please refresh the page in a moment.
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Statistics -->
                <div class="referral-card">
                    <h3 class="mb-3">
                        <i class="fas fa-chart-bar text-success me-2"></i>
                        Referral Statistics
                    </h3>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['total_referrals']); ?></div>
                            <div class="stat-label">Total Referrals</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['successful_referrals']); ?></div>
                            <div class="stat-label">Successful</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['pending_referrals']); ?></div>
                            <div class="stat-label">Pending</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['total_bonus_earned'], 2); ?> ETB</div>
                            <div class="stat-label">Total Earned</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['total_bonus_paid'], 2); ?> ETB</div>
                            <div class="stat-label">Total Paid</div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Referrals -->
                <div class="referral-card">
                    <h3 class="mb-3">
                        <i class="fas fa-users text-info me-2"></i>
                        Recent Referrals
                    </h3>
                    
                    <?php if (!empty($recentReferrals)): ?>
                        <div class="referral-table">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>User</th>
                                            <th>Status</th>
                                            <th>Joined</th>
                                            <th>Bonus</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentReferrals as $referral): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($referral['referred_user_id']): ?>
                                                        <strong><?php echo htmlspecialchars($referral['referred_username']); ?></strong>
                                                    <?php else: ?>
                                                        <em class="text-muted">Awaiting user</em>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $statusClass = 'status-' . ($referral['referred_user_id'] ? $referral['status'] : 'awaiting');
                                                    $statusText = $referral['referred_user_id'] ? ucfirst($referral['status']) : 'Awaiting';
                                                    ?>
                                                    <span class="status-badge <?php echo $statusClass; ?>">
                                                        <?php echo $statusText; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($referral['user_joined']): ?>
                                                        <?php echo date('M j, Y', strtotime($referral['user_joined'])); ?>
                                                    <?php else: ?>
                                                        <em class="text-muted">-</em>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($referral['referrer_bonus_earned'] > 0): ?>
                                                        <span class="text-success fw-bold">
                                                            +<?php echo number_format($referral['referrer_bonus_earned'], 2); ?> ETB
                                                        </span>
                                                    <?php else: ?>
                                                        <em class="text-muted">Pending</em>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No referrals yet</h5>
                            <p class="text-muted">Start sharing your referral code to earn bonuses!</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Back to Dashboard -->
                <div class="text-center">
                    <a href="dashboard.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyReferralCode() {
            const codeElement = document.getElementById('referralCode');
            const code = codeElement.textContent;
            
            navigator.clipboard.writeText(code).then(function() {
                showToast('Referral code copied to clipboard!', 'success');
            }).catch(function(err) {
                console.error('Could not copy text: ', err);
                showToast('Failed to copy referral code', 'error');
            });
        }
        
        function copyReferralLink() {
            const linkElement = document.getElementById('referralLink');
            linkElement.select();
            linkElement.setSelectionRange(0, 99999);
            
            navigator.clipboard.writeText(linkElement.value).then(function() {
                showToast('Referral link copied to clipboard!', 'success');
            }).catch(function(err) {
                console.error('Could not copy text: ', err);
                showToast('Failed to copy referral link', 'error');
            });
        }
        
        function showToast(message, type) {
            // Simple toast notification
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
    </script>
</body>
</html>
