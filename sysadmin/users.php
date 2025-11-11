<?php
require_once __DIR__ . '/../config/database.php';

// Check if user has superadmin session
function isSuperAdmin() {
    return (session_status() === PHP_SESSION_NONE ? session_start() : true) && 
           (isset($_SESSION['superadmin_session']) || 
            (isset($_COOKIE['superadmin_session']) && $_COOKIE['superadmin_session'] === 'true'));
}

// If not superadmin, redirect to login
if (!isSuperAdmin()) {
    header('Location: ../../login.php');
    exit;
}

$currentUser = getCurrentUser();
$page_title = "User Management";
$page_subtitle = "Manage all system users";

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'toggle_user_status':
                    $userId = intval($_POST['user_id'] ?? 0);
                    $newStatus = $_POST['status'] ?? 'inactive';
                    
                    if ($userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                        break;
                    }
                    
                    if (toggleUserStatus($userId, $newStatus)) {
                        echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update user status']);
                    }
                    break;
                    
                case 'reset_user_password':
                    $userId = intval($_POST['user_id'] ?? 0);
                    
                    if ($userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                        break;
                    }
                    
                    $newPassword = generateRandomPassword();
                    if (resetUserPassword($userId, $newPassword)) {
                        echo json_encode(['success' => true, 'message' => "Password reset to: $newPassword", 'password' => $newPassword]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to reset password']);
                    }
                    break;
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'An error occurred']);
    }
    exit;
}

// Get pagination parameters
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$search = sanitizeInput($_GET['search'] ?? '');
$status = sanitizeInput($_GET['status'] ?? 'all');

// Get users
$users = getAllUsersSuperAdmin($page, $limit, $status, $search);
$totalUsers = getUsersCountSuperAdmin($status, $search);
$pagination = getPaginationData($page, $limit, $totalUsers);

// Helper functions
function getAllUsersSuperAdmin(int $page = 1, int $limit = 20, string $status = 'all', string $search = ''): array {
    $conn = getConnection();
    $users = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT u.*, w.balance as wallet_balance, w.currency as wallet_currency,
                   COUNT(t.id) as transaction_count
            FROM users u 
            LEFT JOIN wallets w ON u.id = w.user_id
            LEFT JOIN transactions t ON u.id = t.user_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND u.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.role LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $sql .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get users error: " . $e->getMessage());
    }
    
    return $users;
}

function getUsersCountSuperAdmin(string $status = 'all', string $search = ''): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(DISTINCT u.id) as count FROM users u WHERE 1=1";
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND u.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.role LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get users count error: " . $e->getMessage());
        return 0;
    }
}

function toggleUserStatus(int $userId, string $status): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status, $userId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Toggle user status error: " . $e->getMessage());
        return false;
    }
}

function resetUserPassword(int $userId, string $newPassword): bool {
    $conn = getConnection();
    
    try {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Reset user password error: " . $e->getMessage());
        return false;
    }
}

function generateRandomPassword(int $length = 12): string {
    $characters = '01234567897889';
    $characters .= 'abcdefghjkmnpqrstuvwxyz';
    $characters .= 'ABCDEFGHJKMNPQRSTUVWXYZ';
    $characters .= '!@#$%^&*';
    return substr(str_shuffle($characters), 0, $length);
}

function getPaginationData(int $page, int $limit, int $total): array {
    return [
        'current_page' => $page,
        'total_pages' => ceil($total / $limit),
        'total_items' => $total,
        'items_per_page' => $limit,
        'has_previous' => $page > 1,
        'has_next' => $page < ceil($total / $limit)
    ];
}
?>

<!-- Include Header -->
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">User Management</h2>
                <p class="text-muted">Manage all system users and their permissions</p>
            </div>
            <div>
                <button class="btn btn-danger" onclick="exportUsers()">
                    <i class="fas fa-download me-2"></i>Export Users
                </button>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search Users</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               placeholder="Username, email, or role" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Users</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Wallet</th>
                                <th>Transactions</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($users)): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center">
                                                    <?php echo strtoupper(substr($user['username'] ?? 'U', 0, 2)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold"><?php echo htmlspecialchars($user['username'] ?? 'Unknown'); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($user['email'] ?? 'No email'); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                                <?php echo ucfirst($user['role'] ?? 'user'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo match($user['status'] ?? 'inactive') {
                                                    'active' => 'success',
                                                    'inactive' => 'secondary',
                                                    'suspended' => 'danger',
                                                    default => 'warning'
                                                }; 
                                            ?>">
                                                <?php echo ucfirst($user['status'] ?? 'Unknown'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['wallet_balance'] !== null): ?>
                                                <?php echo formatCurrency($user['wallet_balance'], $user['wallet_currency'] ?? 'USD'); ?>
                                            <?php else: ?>
                                                <span class="text-muted">No wallet</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo number_format($user['transaction_count'] ?? 0); ?>
                                        </td>
                                        <td>
                                            <small><?php echo date('M j, o', strtotime($user['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($user['status'] === 'active'): ?>
                                                    <button class="btn btn-sm btn-outline-warning" onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'inactive')">
                                                        <i class="fas fa-pause"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-success" onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'active')">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-danger" onclick="resetPassword(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No users found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Showing <?php echo ($pagination['current_page'] - 1) * $pagination['items_per_page'] + 1; ?> 
                            to <?php echo min($pagination['current_page'] * $pagination['items_per_page'], $pagination['total_items']); ?> 
                            of <?php echo $pagination['total_items']; ?> users
                        </div>
                        <nav>
                            <ul class="pagination mb-0">
                                <?php if ($pagination['has_previous']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] - 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($pagination['has_next']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $pagination['current_page'] + 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Include Footer -->
<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
function toggleUserStatus(userId, newStatus) {
    const action = newStatus === 'active' ? 'activate' : 'deactivate';
    
    Swal.fire({
        title: `Are you sure?`,
        text: `Do you want to ${action} this user?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, ${action} it!`
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=toggle_user_status&user_id=${userId}&status=${newStatus}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update user status', 'error');
            });
        }
    });
}

function resetPassword(userId) {
    Swal.fire({
        title: 'Reset Password?',
        text: 'This will generate a new random password for the user.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Reset Password'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=reset_user_password&user_id=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Password Reset!',
                        html: `New password: <code>${data.password}</code><br><small>Copy this password and give it to the user.</small>`,
                        icon: 'success',
                        confirmButtonColor: '#dc3545'
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to reset password', 'error');
            });
        }
    });
}

function viewUser(userId) {
    // Implement user details modal
    Swal.fire({
        title: 'User Details',
        text: 'User details feature coming soon...',
        icon: 'info'
    });
}

function exportUsers() {
    window.location.href = 'export_users.php';
}
</script>
