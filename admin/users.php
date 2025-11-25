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

// Set Content Security Policy to allow CDN scripts and styles
header("Content-Security-Policy: script-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://telegram.org https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net;");

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_user':
                    $username = trim($_POST['username'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $password = $_POST['password'] ?? '';
                    $role = $_POST['role'] ?? 'player';
                    
                    // Validation
                    if (empty($username) || empty($email) || empty($password)) {
                        echo json_encode(['success' => false, 'message' => 'All fields are required']);
                        break;
                    }
                    
                    if (usernameExists($username)) {
                        echo json_encode(['success' => false, 'message' => 'Username already exists']);
                        break;
                    }
                    
                    if (emailExists($email)) {
                        echo json_encode(['success' => false, 'message' => 'Email already exists']);
                        break;
                    }
                    
                    if (!isValidEmail($email)) {
                        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                        break;
                    }
                    
                    if (strlen($password) < 8) {
                        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
                        break;
                    }
                    
                    $userId = createUser($username, $email, $password);
                    if ($userId) {
                        // Update role if not player
                        if ($role !== 'player') {
                            updateUser($userId, ['role' => $role]);
                        }
                        echo json_encode(['success' => true, 'message' => 'User created successfully', 'user_id' => $userId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to create user']);
                    }
                    break;
                    
                case 'update_user':
                    $userId = intval($_POST['user_id'] ?? 0);
                    $username = trim($_POST['username'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $role = $_POST['role'] ?? 'player';
                    $status = $_POST['status'] ?? 'active';
                    
                    if ($userId <= 0 || empty($username) || empty($email)) {
                        echo json_encode(['success' => false, 'message' => 'Invalid input']);
                        break;
                    }
                    
                    // Check if username/email exists for other users
                    $conn = getConnection();
                    $stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
                    $stmt->bind_param("ssi", $username, $email, $userId);
                    $stmt->execute();
                    if ($stmt->get_result()->num_rows > 0) {
                        echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
                        break;
                    }
                    
                    if (updateUser($userId, ['username' => $username, 'email' => $email, 'role' => $role, 'status' => $status])) {
                        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update user']);
                    }
                    break;
                    
                case 'delete_user':
                    $userId = intval($_POST['user_id'] ?? 0);
                    if ($userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                        break;
                    }
                    
                    if ($userId === $currentUser['id']) {
                        echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
                        break;
                    }
                    
                    if (deleteUser($userId)) {
                        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
                    }
                    break;
                    
                case 'ban_user':
                    $userId = intval($_POST['user_id'] ?? 0);
                    $ban = isset($_POST['ban']) ? $_POST['ban'] === 'true' : true;
                    
                    if ($userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                        break;
                    }
                    
                    if ($userId === $currentUser['id']) {
                        echo json_encode(['success' => false, 'message' => 'Cannot ban your own account']);
                        break;
                    }
                    
                    if (banUser($userId, $ban)) {
                        $message = $ban ? 'User banned successfully' : 'User unbanned successfully';
                        echo json_encode(['success' => true, 'message' => $message]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update user status']);
                    }
                    break;
                    
                case 'reset_password':
                    $userId = intval($_POST['user_id'] ?? 0);
                    $newPassword = $_POST['new_password'] ?? null;
                    
                    if ($userId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
                        break;
                    }
                    
                    $password = resetUserPassword($userId, $newPassword);
                    if ($password) {
                        echo json_encode(['success' => true, 'message' => 'Password reset successfully', 'password' => $password]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to reset password']);
                    }
                    break;
                    
                case 'update_wallet':
                    $userId = intval($_POST['user_id'] ?? 0);
                    $amount = floatval($_POST['amount'] ?? 0);
                    $type = $_POST['type'] ?? 'credit';
                    
                    if ($userId <= 0 || $amount <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid input']);
                        break;
                    }
                    
                    if (updateUserWallet($userId, $amount, $type)) {
                        $message = $type === 'credit' ? 'Wallet credited successfully' : 'Wallet debited successfully';
                        echo json_encode(['success' => true, 'message' => $message]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update wallet']);
                    }
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get users for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$role = isset($_GET['role']) ? $_GET['role'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$users = getAllUsersAdvanced($page, $limit, ['status' => $status, 'role' => $role, 'search' => $search]);
$totalUsers = getUsersCount(['status' => $status, 'role' => $role, 'search' => $search]);
$pagination = getPaginationData($page, $limit, $totalUsers);

// Additional functions
function getUserById(int $userId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT u.*, w.balance as wallet_balance 
            FROM users u 
            LEFT JOIN wallets w ON u.id = w.user_id 
            WHERE u.id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Get user by ID error: " . $e->getMessage());
        return null;
    }
}

function getUserStatistics(): array {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_users'] = $result->fetch_assoc()['total'];
        
        // Active users
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM users WHERE status = 'active'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['active_users'] = $result->fetch_assoc()['active'];
        
        // Banned users
        $stmt = $conn->prepare("SELECT COUNT(*) as banned FROM users WHERE is_banned = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['banned_users'] = $result->fetch_assoc()['banned'];
        
        // Admin users
        $stmt = $conn->prepare("SELECT COUNT(*) as admins FROM users WHERE role = 'admin'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['admin_users'] = $result->fetch_assoc()['admins'];
        
        // New users this month
        $stmt = $conn->prepare("SELECT COUNT(*) as new_month FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['new_users_month'] = $result->fetch_assoc()['new_month'];
        
    } catch (Exception $e) {
        error_log("Get user statistics error: " . $e->getMessage());
    }
    
    return $stats;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - NetSA Bingo Admin</title>
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://telegram.org https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net;">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            padding-top: 70px;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-input {
            min-width: 300px;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .users-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .users-table tbody tr:hover {
            background: #f9fafb;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.banned { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .status-badge.inactive { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

        .role-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .role-badge.admin { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .role-badge.moderator { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .role-badge.player { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.375rem 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .btn-view { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .btn-edit { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .btn-wallet { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
            .search-input { min-width: 250px; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            .card-header { flex-direction: column; align-items: stretch; }
            .search-filters { flex-direction: column; }
            .search-input { min-width: 100%; }
            .users-table { font-size: 0.875rem; }
            .action-buttons { flex-direction: column; }
        }
    </style>

    <script>
        let currentUserId = null;
        let userModal = null;
        let viewUserModal = null;
        let walletModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            userModal = new bootstrap.Modal(document.getElementById('userModal'));
            viewUserModal = new bootstrap.Modal(document.getElementById('viewUserModal'));
            walletModal = new bootstrap.Modal(document.getElementById('walletModal'));

            // Handle user form submission
            document.getElementById('userForm').addEventListener('submit', handleUserSubmit);

            // Handle wallet form submission
            document.getElementById('walletForm').addEventListener('submit', handleWalletSubmit);
        });

        function openCreateUserModal() {
            currentUserId = null;
            document.getElementById('userModalTitle').textContent = 'Create New User';
            document.getElementById('userForm').reset();
            document.getElementById('password').required = true;
            userModal.show();
        }

        function editUser(userId) {
            currentUserId = userId;
            document.getElementById('userModalTitle').textContent = 'Edit User';

            // Load user data
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        document.getElementById('username').value = user.username;
                        document.getElementById('email').value = user.email;
                        document.getElementById('role').value = user.role;
                        document.getElementById('status').value = user.status;
                        document.getElementById('password').required = false;
                        document.getElementById('password').value = '';
                        userModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function viewUser(userId) {
            currentUserId = userId;
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> #${user.id}</p>
                                    <p><strong>Username:</strong> ${user.username}</p>
                                    <p><strong>Email:</strong> ${user.email}</p>
                                    <p><strong>Role:</strong> <span class="role-badge ${user.role}">${user.role}</span></p>
                                    <p><strong>Status:</strong> <span class="status-badge ${user.status}">${user.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Account Details</h6>
                                    <p><strong>Wallet Balance:</strong> ${formatCurrency(user.wallet_balance)}</p>
                                    <p><strong>Games Played:</strong> ${user.games_played}</p>
                                    <p><strong>Transactions:</strong> ${user.transactions_count}</p>
                                    <p><strong>Referral Code:</strong> ${user.referral_code || 'N/A'}</p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Timestamps</h6>
                                    <p><strong>Joined:</strong> ${new Date(user.created_at).toLocaleString()}</p>
                                    <p><strong>Last Updated:</strong> ${new Date(user.updated_at).toLocaleString()}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Account Status</h6>
                                    <p><strong>Verified:</strong> ${user.is_verified ? 'Yes' : 'No'}</p>
                                    <p><strong>UUID:</strong> <code>${user.uuid}</code></p>
                                </div>
                            </div>
                        `;
                        document.getElementById('viewUserContent').innerHTML = content;
                        viewUserModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function manageWallet(userId) {
            currentUserId = userId;
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('currentBalance').textContent = formatCurrency(data.user.wallet_balance);
                        document.getElementById('walletForm').reset();
                        walletModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function deleteUser(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this! This will delete all user data including games and transactions.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_user&user_id=${userId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete user', 'error');
                    });
                }
            });
        }

        function resetUserPassword() {
            if (!currentUserId) return;

            Swal.fire({
                title: 'Reset Password',
                text: "Generate a new random password for this user?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=reset_password&user_id=${currentUserId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Password Reset!',
                                html: `New password: <code>${data.password}</code><br><small>Please save this password securely.</small>`,
                                icon: 'success'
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

        function handleUserSubmit(e) {
            e.preventDefault();

            const formData = new FormData(e.target);
            const action = currentUserId ? 'update_user' : 'create_user';

            if (currentUserId) {
                formData.append('action', action);
                formData.append('user_id', currentUserId);
            } else {
                formData.append('action', action);
            }

            const urlEncodedData = new URLSearchParams(formData).toString();

            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    userModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save user', 'error');
            });
        }

        function handleWalletSubmit(e) {
            e.preventDefault();

            const formData = new FormData(e.target);
            formData.append('action', 'update_wallet');
            formData.append('user_id', currentUserId);

            const urlEncodedData = new URLSearchParams(formData).toString();

            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    walletModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update wallet', 'error');
            });
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-ET', {
                style: 'currency',
                currency: 'ETB'
            }).format(amount);
        }

        // Handle sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('mainContent');

        function updateMainContentMargin() {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.classList.add('sidebar-collapsed');
            } else {
                mainContent.classList.remove('sidebar-collapsed');
            }
        }

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();
    </script>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Users Management</h1>
            <p class="text-muted">Manage and monitor all users on the platform</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php $stats = getUserStatistics(); ?>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_users']); ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-icon danger">
                    <i class="fas fa-user-slash"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['banned_users']); ?></div>
                <div class="stat-label">Banned Users</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon warning">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['admin_users']); ?></div>
                <div class="stat-label">Admin Users</div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['new_users_month']); ?></div>
                <div class="stat-label">New This Month</div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">All Users</h5>
                <div class="search-filters">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control search-input" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                        <select name="status" class="form-select">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="banned" <?php echo $status === 'banned' ? 'selected' : ''; ?>>Banned</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                        <select name="role" class="form-select">
                            <option value="all" <?php echo $role === 'all' ? 'selected' : ''; ?>>All Roles</option>
                            <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="moderator" <?php echo $role === 'moderator' ? 'selected' : ''; ?>>Moderator</option>
                            <option value="player" <?php echo $role === 'player' ? 'selected' : ''; ?>>Player</option>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                    <button class="btn btn-success" onclick="openCreateUserModal()">
                        <i class="fas fa-plus"></i> Add User
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Balance</th>
                            <th>Games</th>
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
                                        <div class="user-info">
                                            <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 2)); ?></div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <br>
                                                <small class="text-muted">ID: #<?php echo $user['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $user['status']; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatCurrency($user['balance']); ?></td>
                                    <td><?php echo number_format($user['games_played']); ?></td>
                                    <td><?php echo number_format($user['transactions_count']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewUser(<?php echo $user['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action btn-wallet" onclick="manageWallet(<?php echo $user['id']; ?>)" title="Wallet">
                                                <i class="fas fa-wallet"></i>
                                            </button>
                                            <?php if ($user['id'] != $currentUser['id']): ?>
                                                <button class="btn-action btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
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
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create/Edit User Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="userForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" <?php echo $currentUser['id'] ? '' : 'required'; ?>>
                                <small class="text-muted">Leave blank to keep current password</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="player">Player</option>
                                    <option value="moderator">Moderator</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="referral_code" class="form-label">Referral Code (Optional)</label>
                                <input type="text" class="form-control" id="referral_code" name="referral_code" placeholder="Enter referral code if referred by someone">
                                <small class="text-muted">Leave blank if not referred by anyone</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="banned">Banned</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View User Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewUserContent">
                    <!-- User details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" onclick="resetUserPassword()">
                        <i class="fas fa-key"></i> Reset Password
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Wallet Management Modal -->
    <div class="modal fade" id="walletModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Wallet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="walletForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="walletAmount" class="form-label">Amount (ETB)</label>
                            <input type="number" class="form-control" id="walletAmount" name="amount" step="0.01" min="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Transaction Type</label>
                            <div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="creditType" value="credit" checked>
                                    <label class="form-check-label" for="creditType">
                                        <i class="fas fa-plus-circle text-success"></i> Credit (Add funds)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="debitType" value="debit">
                                    <label class="form-check-label" for="debitType">
                                        <i class="fas fa-minus-circle text-danger"></i> Debit (Remove funds)
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Current Balance:</strong> <span id="currentBalance">0.00 ETB</span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Update Wallet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentUserId = null;
        let userModal = null;
        let viewUserModal = null;
        let walletModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            userModal = new bootstrap.Modal(document.getElementById('userModal'));
            viewUserModal = new bootstrap.Modal(document.getElementById('viewUserModal'));
            walletModal = new bootstrap.Modal(document.getElementById('walletModal'));
            
            // Handle user form submission
            document.getElementById('userForm').addEventListener('submit', handleUserSubmit);
            
            // Handle wallet form submission
            document.getElementById('walletForm').addEventListener('submit', handleWalletSubmit);
        });

        function openCreateUserModal() {
            currentUserId = null;
            document.getElementById('userModalTitle').textContent = 'Create New User';
            document.getElementById('userForm').reset();
            document.getElementById('password').required = true;
            userModal.show();
        }

        function editUser(userId) {
            currentUserId = userId;
            document.getElementById('userModalTitle').textContent = 'Edit User';
            
            // Load user data
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        document.getElementById('username').value = user.username;
                        document.getElementById('email').value = user.email;
                        document.getElementById('role').value = user.role;
                        document.getElementById('status').value = user.status;
                        document.getElementById('password').required = false;
                        document.getElementById('password').value = '';
                        userModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function viewUser(userId) {
            currentUserId = userId;
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> #${user.id}</p>
                                    <p><strong>Username:</strong> ${user.username}</p>
                                    <p><strong>Email:</strong> ${user.email}</p>
                                    <p><strong>Role:</strong> <span class="role-badge ${user.role}">${user.role}</span></p>
                                    <p><strong>Status:</strong> <span class="status-badge ${user.status}">${user.status}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Account Details</h6>
                                    <p><strong>Wallet Balance:</strong> ${formatCurrency(user.wallet_balance)}</p>
                                    <p><strong>Games Played:</strong> ${user.games_played}</p>
                                    <p><strong>Transactions:</strong> ${user.transactions_count}</p>
                                    <p><strong>Referral Code:</strong> ${user.referral_code || 'N/A'}</p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Timestamps</h6>
                                    <p><strong>Joined:</strong> ${new Date(user.created_at).toLocaleString()}</p>
                                    <p><strong>Last Updated:</strong> ${new Date(user.updated_at).toLocaleString()}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Account Status</h6>
                                    <p><strong>Verified:</strong> ${user.is_verified ? 'Yes' : 'No'}</p>
                                    <p><strong>UUID:</strong> <code>${user.uuid}</code></p>
                                </div>
                            </div>
                        `;
                        document.getElementById('viewUserContent').innerHTML = content;
                        viewUserModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function manageWallet(userId) {
            currentUserId = userId;
            fetch(`ajax/get_user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('currentBalance').textContent = formatCurrency(data.user.wallet_balance);
                        document.getElementById('walletForm').reset();
                        walletModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load user data', 'error');
                });
        }

        function deleteUser(userId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this! This will delete all user data including games and transactions.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_user&user_id=${userId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete user', 'error');
                    });
                }
            });
        }

        function resetUserPassword() {
            if (!currentUserId) return;
            
            Swal.fire({
                title: 'Reset Password',
                text: "Generate a new random password for this user?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('users.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=reset_password&user_id=${currentUserId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Password Reset!',
                                html: `New password: <code>${data.password}</code><br><small>Please save this password securely.</small>`,
                                icon: 'success'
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

        function handleUserSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const action = currentUserId ? 'update_user' : 'create_user';
            
            if (currentUserId) {
                formData.append('action', action);
                formData.append('user_id', currentUserId);
            } else {
                formData.append('action', action);
            }
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    userModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save user', 'error');
            });
        }

        function handleWalletSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'update_wallet');
            formData.append('user_id', currentUserId);
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    walletModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update wallet', 'error');
            });
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-ET', {
                style: 'currency',
                currency: 'ETB'
            }).format(amount);
        }

        // Handle sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('mainContent');
        
        function updateMainContentMargin() {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.classList.add('sidebar-collapsed');
            } else {
                mainContent.classList.remove('sidebar-collapsed');
            }
        }

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();
    </script>
</body>
</html>
