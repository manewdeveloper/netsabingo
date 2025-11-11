<?php
require_once __DIR__ . '/../../config/database.php';

// Get current user data
$currentUser = getCurrentUser();
$userWallet = $currentUser ? getUserWallet($currentUser['id']) : null;

// Get notification count
$notificationCount = 0;
if ($currentUser) {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param("i", $currentUser['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $notificationCount = $result->fetch_assoc()['count'];
    } catch (Exception $e) {
        error_log("Get notification count error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetSA Bingo Admin Panel</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
            overflow-x: hidden;
        }

        /* Header Styles */
        .admin-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1030;
            transition: all 0.3s ease;
        }

        .header-container {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
        }

        /* Logo Section */
        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 200px;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo i {
            font-size: 1.8rem;
            color: #fbbf24;
        }

        .sidebar-toggle {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 0.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: none;
        }

        .sidebar-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }

        /* Search Section */
        .search-section {
            flex: 1;
            max-width: 600px;
            margin: 0 2rem;
        }

        .search-container {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 3rem 0.75rem 1rem;
            border: none;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.95);
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .search-input:focus {
            outline: none;
            background: white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-1px);
        }

        .search-btn {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary-color);
            border: none;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .search-btn:hover {
            background: var(--secondary-color);
            transform: translateY(-50%) scale(1.1);
        }

        /* Action Buttons Section */
        .actions-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 250px;
            justify-content: flex-end;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 0.75rem;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            color: white;
        }

        .notification-btn {
            position: relative;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
            font-weight: 600;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .profile-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            min-width: 280px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1050;
            margin-top: 0.5rem;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }

        .dropdown-user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .dropdown-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .dropdown-user-details h6 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .dropdown-user-details p {
            margin: 0;
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .dropdown-body {
            padding: 0.5rem;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .dropdown-item:hover {
            background: var(--light-color);
            color: var(--primary-color);
            transform: translateX(5px);
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
        }

        .dropdown-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 0.5rem 0;
        }

        /* Notification Panel */
        .notification-panel {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            width: 380px;
            max-height: 480px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1050;
            margin-top: 0.5rem;
            overflow: hidden;
        }

        .notification-panel.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .notification-header {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-list {
            max-height: 350px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .notification-item:hover {
            background: #f8fafc;
        }

        .notification-item.unread {
            background: #eff6ff;
            border-left: 3px solid var(--primary-color);
        }

        .notification-content {
            display: flex;
            gap: 0.75rem;
        }

        .notification-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notification-icon.info {
            background: #dbeafe;
            color: var(--info-color);
        }

        .notification-icon.success {
            background: #d1fae5;
            color: var(--success-color);
        }

        .notification-icon.warning {
            background: #fed7aa;
            color: var(--warning-color);
        }

        .notification-icon.danger {
            background: #fee2e2;
            color: var(--danger-color);
        }

        .notification-text {
            flex: 1;
        }

        .notification-text h6 {
            margin: 0 0 0.25rem 0;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .notification-text p {
            margin: 0;
            font-size: 0.8rem;
            color: #6b7280;
        }

        .notification-time {
            font-size: 0.7rem;
            color: #9ca3af;
            margin-top: 0.25rem;
        }

        .notification-footer {
            padding: 0.75rem;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            background: #f9fafb;
        }

        .notification-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .notification-footer a:hover {
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .search-section {
                margin: 0 1rem;
            }
        }

        @media (max-width: 992px) {
            .header-container {
                padding: 0 1rem;
            }

            .search-section {
                margin: 0 1rem;
                max-width: 400px;
            }

            .actions-section {
                gap: 0.75rem;
                min-width: 200px;
            }
        }

        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }

            .search-section {
                margin: 0 1rem;
                max-width: 300px;
            }

            .actions-section {
                gap: 0.5rem;
                min-width: auto;
            }

            .action-btn {
                padding: 0.6rem;
                font-size: 1rem;
            }

            .profile-btn span {
                display: none;
            }

            .notification-panel {
                width: 320px;
                right: -1rem;
            }
        }

        @media (max-width: 576px) {
            .logo-section {
                min-width: auto;
            }

            .logo span {
                display: none;
            }

            .search-section {
                position: absolute;
                left: 60px;
                right: 140px;
                margin: 0;
            }

            .notification-panel {
                width: calc(100vw - 2rem);
                right: -1rem;
                left: 1rem;
            }
        }

        /* Fullscreen mode styles */
        .admin-header.fullscreen-mode {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
        }

        body.fullscreen-mode {
            overflow: hidden;
        }

        /* Loading spinner */
        .spinner {
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Admin Header -->
    <header class="admin-header" id="adminHeader">
        <div class="header-container">
            <!-- Logo Section -->
            <div class="logo-section">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="dashboard.php" class="logo">
                    <i class="fas fa-dice"></i>
                    <span>NetSA Bingo</span>
                </a>
            </div>

            <!-- Search Section -->
            <div class="search-section">
                <div class="search-container">
                    <input type="text" class="search-input" id="searchInput" placeholder="Search games, users, transactions...">
                    <button class="search-btn" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>

            <!-- Actions Section -->
            <div class="actions-section">
                <!-- Notifications -->
                <div class="notification-btn">
                    <button class="action-btn notification-btn" id="notificationBtn">
                        <i class="fas fa-bell"></i>
                        <?php if ($notificationCount > 0): ?>
                            <span class="notification-badge" id="notificationBadge"><?php echo $notificationCount; ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Notification Panel -->
                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-header">
                            <h6 class="mb-0">Notifications</h6>
                            <button class="btn btn-sm btn-light" id="markAllReadBtn">Mark all read</button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <!-- Notifications will be loaded here -->
                            <div class="text-center p-3">
                                <div class="spinner"></div>
                                <p class="mt-2 text-muted">Loading notifications...</p>
                            </div>
                        </div>
                        <div class="notification-footer">
                            <a href="#" id="viewAllNotifications">View all notifications</a>
                        </div>
                    </div>
                </div>

                <!-- Fullscreen -->
                <button class="action-btn" id="fullscreenBtn" title="Toggle Fullscreen">
                    <i class="fas fa-expand"></i>
                </button>

                <!-- SuperAdmin Mode -->
                <button class="action-btn" id="superadminBtn" title="SuperAdmin Mode">
                    <i class="fas fa-user-shield"></i>
                </button>

                <!-- Visit Website -->
                <a href="../home.php" target="_blank" class="action-btn" title="Visit Website">
                    <i class="fas fa-external-link-alt"></i>
                </a>

                <!-- Profile Dropdown -->
                <div class="profile-dropdown">
                    <button class="profile-btn" id="profileBtn">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($currentUser['username'] ?? 'A', 0, 2)); ?>
                        </div>
                        <span><?php echo sanitizeInput($currentUser['username'] ?? 'Admin'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div class="dropdown-menu" id="profileDropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-user-info">
                                <div class="dropdown-avatar">
                                    <?php echo strtoupper(substr($currentUser['username'] ?? 'A', 0, 2)); ?>
                                </div>
                                <div class="dropdown-user-details">
                                    <h6><?php echo sanitizeInput($currentUser['username'] ?? 'Admin'); ?></h6>
                                    <p><?php echo sanitizeInput($currentUser['email'] ?? 'admin@netsabingo.com'); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="dropdown-body">
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i>
                                <span>My Profile</span>
                            </a>
                            <a href="wallet.php" class="dropdown-item">
                                <i class="fas fa-wallet"></i>
                                <span>Wallet: <?php echo formatCurrency($userWallet['balance'] ?? 0); ?></span>
                            </a>
                            <a href="settings.php" class="dropdown-item">
                                <i class="fas fa-cog"></i>
                                <span>Settings</span>
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="../logout.php" class="dropdown-item">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- SuperAdmin Login Modal -->
    <div class="modal fade" id="superadminModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-gradient-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-shield me-2"></i>SuperAdmin Access
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="superadminLoginForm">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> SuperAdmin access provides full system control. Use with caution.
                        </div>
                        <div class="mb-3">
                            <label for="superadminUsername" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>
                                <input type="text" class="form-control" id="superadminUsername" name="username" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="superadminPassword" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" class="form-control" id="superadminPassword" name="password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberSuperadmin">
                            <label class="form-check-label" for="rememberSuperadmin">
                                Remember this session
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt me-2"></i>Access SuperAdmin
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
        // DOM Elements
        const sidebarToggle = document.getElementById('sidebarToggle');
        const notificationBtn = document.getElementById('notificationBtn');
        const notificationPanel = document.getElementById('notificationPanel');
        const profileBtn = document.getElementById('profileBtn');
        const profileDropdown = document.getElementById('profileDropdown');
        const fullscreenBtn = document.getElementById('fullscreenBtn');
        const superadminBtn = document.getElementById('superadminBtn');
        const superadminModal = new bootstrap.Modal(document.getElementById('superadminModal'));
        const superadminLoginForm = document.getElementById('superadminLoginForm');
        const togglePasswordBtn = document.getElementById('togglePassword');
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');
        const markAllReadBtn = document.getElementById('markAllReadBtn');
        const notificationList = document.getElementById('notificationList');
        const notificationBadge = document.getElementById('notificationBadge');

        // Sidebar Toggle
        sidebarToggle.addEventListener('click', function() {
            const sidebar = document.querySelector('.admin-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        });

        // Notification Panel Toggle
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            profileDropdown.classList.remove('show');
            notificationPanel.classList.toggle('show');
            if (notificationPanel.classList.contains('show')) {
                loadNotifications();
            }
        });

        // Profile Dropdown Toggle
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationPanel.classList.remove('show');
            profileDropdown.classList.toggle('show');
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            notificationPanel.classList.remove('show');
            profileDropdown.classList.remove('show');
        });

        // Prevent closing when clicking inside panels
        notificationPanel.addEventListener('click', function(e) {
            e.stopPropagation();
        });

        profileDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });

        // Fullscreen Toggle
        fullscreenBtn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().then(() => {
                    icon.classList.remove('fa-expand');
                    icon.classList.add('fa-compress');
                    document.getElementById('adminHeader').classList.add('fullscreen-mode');
                    document.body.classList.add('fullscreen-mode');
                }).catch(err => {
                    console.error('Error attempting to enable fullscreen:', err);
                });
            } else {
                document.exitFullscreen().then(() => {
                    icon.classList.remove('fa-compress');
                    icon.classList.add('fa-expand');
                    document.getElementById('adminHeader').classList.remove('fullscreen-mode');
                    document.body.classList.remove('fullscreen-mode');
                }).catch(err => {
                    console.error('Error attempting to exit fullscreen:', err);
                });
            }
        });

        // SuperAdmin Mode
        superadminBtn.addEventListener('click', function() {
            // Redirect to dedicated SuperAdmin login page
            window.location.href = '../sysadmin/login.php';
        });

        // Toggle Password Visibility
        togglePasswordBtn.addEventListener('click', function() {
            const passwordInput = document.getElementById('superadminPassword');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // SuperAdmin Login Form
        superadminLoginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const username = document.getElementById('superadminUsername').value;
            const password = document.getElementById('superadminPassword').value;
            const remember = document.getElementById('rememberSuperadmin').checked;
            
            // Validate credentials via AJAX
            fetch('../sysadmin/ajax/authenticate.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Store superadmin session
                    if (remember) {
                        localStorage.setItem('superadmin_session', 'true');
                        localStorage.setItem('superadmin_timestamp', Date.now());
                        localStorage.setItem('superadmin_user', JSON.stringify(data.user));
                    } else {
                        sessionStorage.setItem('superadmin_session', 'true');
                        sessionStorage.setItem('superadmin_user', JSON.stringify(data.user));
                    }
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Access Granted',
                        text: 'Redirecting to SuperAdmin Dashboard...',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = '../sysadmin/dashboard.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Access Denied',
                        text: data.message || 'Invalid credentials. Please try again.',
                        confirmButtonColor: '#dc3545'
                    });
                    
                    // Clear password field
                    document.getElementById('superadminPassword').value = '';
                }
            })
            .catch(error => {
                console.error('Authentication error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Authentication Error',
                    text: 'Failed to authenticate. Please try again.',
                    confirmButtonColor: '#dc3545'
                });
            });
        });

        // Search Functionality
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });

        searchBtn.addEventListener('click', function() {
            performSearch();
        });

        function performSearch() {
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `search.php?q=${encodeURIComponent(query)}`;
            }
        }

        // Load Notifications
        function loadNotifications() {
            fetch('../admin/ajax/get_notifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayNotifications(data.notifications);
                    } else {
                        notificationList.innerHTML = '<div class="text-center p-3"><p class="text-muted">Failed to load notifications</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                    notificationList.innerHTML = '<div class="text-center p-3"><p class="text-muted">Error loading notifications</p></div>';
                });
        }

        function displayNotifications(notifications) {
            if (notifications.length === 0) {
                notificationList.innerHTML = '<div class="text-center p-3"><p class="text-muted">No notifications</p></div>';
                return;
            }

            let html = '';
            notifications.forEach(notification => {
                const iconClass = getNotificationIconClass(notification.type);
                const unreadClass = notification.is_read ? '' : 'unread';
                const timeAgo = getTimeAgo(notification.created_at);

                html += `
                    <div class="notification-item ${unreadClass}" data-id="${notification.id}">
                        <div class="notification-content">
                            <div class="notification-icon ${iconClass}">
                                <i class="fas ${getNotificationIcon(notification.type)}"></i>
                            </div>
                            <div class="notification-text">
                                <h6>${notification.title}</h6>
                                <p>${notification.message}</p>
                                <div class="notification-time">${timeAgo}</div>
                            </div>
                        </div>
                    </div>
                `;
            });

            notificationList.innerHTML = html;

            // Add click handlers to notifications
            document.querySelectorAll('.notification-item').forEach(item => {
                item.addEventListener('click', function() {
                    const notificationId = this.dataset.id;
                    markNotificationAsRead(notificationId);
                    this.classList.remove('unread');
                });
            });
        }

        function getNotificationIconClass(type) {
            const iconMap = {
                'info': 'info',
                'success': 'success',
                'warning': 'warning',
                'error': 'danger',
                'danger': 'danger'
            };
            return iconMap[type] || 'info';
        }

        function getNotificationIcon(type) {
            const iconMap = {
                'info': 'fa-info',
                'success': 'fa-check',
                'warning': 'fa-exclamation-triangle',
                'error': 'fa-times',
                'danger': 'fa-times'
            };
            return iconMap[type] || 'fa-info';
        }

        function getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000); // difference in seconds

            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
            if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
            if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
            return date.toLocaleDateString();
        }

        // Mark All Notifications as Read
        markAllReadBtn.addEventListener('click', function() {
            fetch('../admin/ajax/mark_all_notifications_read.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                    });
                    updateNotificationBadge(0);
                }
            })
            .catch(error => {
                console.error('Error marking all notifications as read:', error);
            });
        });

        // Mark Single Notification as Read
        function markNotificationAsRead(notificationId) {
            fetch('../admin/ajax/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: notificationId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotificationBadge(data.unread_count);
                }
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
            });
        }

        // Update Notification Badge
        function updateNotificationBadge(count) {
            if (count > 0) {
                if (notificationBadge) {
                    notificationBadge.textContent = count;
                } else {
                    const badge = document.createElement('span');
                    badge.className = 'notification-badge';
                    badge.id = 'notificationBadge';
                    badge.textContent = count;
                    notificationBtn.appendChild(badge);
                }
            } else if (notificationBadge) {
                notificationBadge.remove();
            }
        }

        // View All Notifications
        document.getElementById('viewAllNotifications').addEventListener('click', function(e) {
            e.preventDefault();
            window.location.href = 'notifications.php';
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K for search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                searchInput.focus();
            }
            
            // Escape to close dropdowns
            if (e.key === 'Escape') {
                notificationPanel.classList.remove('show');
                profileDropdown.classList.remove('show');
            }
        });

        // Initialize tooltips if needed
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>
