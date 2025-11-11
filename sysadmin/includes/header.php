<?php
require_once __DIR__ . '/../../config/database.php';

// Validate superadmin session and get user data
function validateSuperAdminSession(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['superadmin_session']) || $_SESSION['superadmin_session'] !== true) {
        return null;
    }
    
    // Verify user still exists and has superadmin role
    $conn = getConnection();
    try {
        $stmt = $conn->prepare("
            SELECT id, username, email, role, status 
            FROM users 
            WHERE id = ? AND role = 'superadmin' AND status = 'active'
            LIMIT 1
        ");
        $stmt->bind_param("i", $_SESSION['superadmin_user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
    } catch (Exception $e) {
        error_log("Validate superadmin session error: " . $e->getMessage());
    }
    
    return null;
}

// If not superadmin, redirect to login
$currentUser = validateSuperAdminSession();
if (!$currentUser) {
    // Clear invalid session
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

// Get system statistics for header
function getQuickStats() {
    $conn = getConnection();
    $stats = [];
    
    try {
        // Total users
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['users'] = $result->fetch_assoc()['total'];
        
        // Active games
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM games WHERE status = 'playing'");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['games'] = $result->fetch_assoc()['active'];
        
        // Today's transactions
        $stmt = $conn->prepare("SELECT COUNT(*) as today FROM transactions WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['transactions'] = $result->fetch_assoc()['today'];
        
    } catch (Exception $e) {
        error_log("Get quick stats error: " . $e->getMessage());
    }
    
    return $stats;
}

$quickStats = getQuickStats();
$currentPath = $_SERVER['PHP_SELF'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperAdmin Panel - NetSA Bingo</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #dc2626;
            --secondary-color: #991b1b;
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
        .superadmin-header {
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

        .logo:hover {
            color: white;
        }

        .menu-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .menu-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Profile Dropdown Styles */
        .profile-dropdown {
            position: relative;
        }

        .profile-toggle {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .profile-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .profile-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            min-width: 200px;
            z-index: 1050;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }

        .profile-dropdown.show .profile-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .profile-header {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .profile-header-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
        }

        .profile-header-info {
            flex: 1;
        }

        .profile-header-name {
            font-weight: 600;
            color: #1f2937;
            font-size: 0.9rem;
        }

        .profile-header-role {
            font-size: 0.75rem;
            color: #6b7280;
        }

        .profile-item {
            display: block;
            padding: 0.75rem 1rem;
            color: #374151;
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }

        .profile-item:hover {
            background: #f3f4f6;
            color: var(--primary-color);
        }

        .profile-item i {
            width: 20px;
            margin-right: 0.5rem;
            opacity: 0.7;
        }

        .profile-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 0.25rem 0;
        }

        .profile-item.danger {
            color: #dc2626;
        }

        .profile-item.danger:hover {
            background: #fef2f2;
        }

        /* Right Section - User Actions */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateY(-1px);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: white;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-role {
            font-size: 0.75rem;
            opacity: 0.8;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .header-container {
                padding: 0 1rem;
            }
            
            .logo-section {
                min-width: auto;
            }
            
            .profile-header-info {
                display: none;
            }
        }

        /* Sidebar Push */
        body.sidebar-open {
            margin-left: var(--sidebar-width);
        }

        .superadmin-header.sidebar-open {
            left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
        }

        /* Fullscreen Mode */
        .fullscreen-mode {
            margin-left: 0 !important;
        }

        .fullscreen-mode .superadmin-header {
            left: 0 !important;
            width: 100% !important;
        }
    </style>
</head>
<body>
    <!-- SuperAdmin Header -->
    <header class="superadmin-header" id="superadminHeader">
        <div class="header-container">
            <!-- Left Section -->
            <div class="logo-section">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="dashboard.php" class="logo">
                    <i class="fas fa-user-shield"></i>
                    <span>SuperAdmin</span>
                </a>
            </div>

            <!-- Right Section - User Actions -->
            <div class="header-actions">
                <a href="../admin/dashboard.php" class="action-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Admin Panel</span>
                </a>
                
                <button class="action-btn" id="fullscreenToggle">
                    <i class="fas fa-expand"></i>
                    <span>Fullscreen</span>
                </button>
                
                <!-- Profile Dropdown -->
                <div class="profile-dropdown" id="profileDropdown">
                    <button class="profile-toggle" id="profileToggle">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($currentUser['username'], 0, 2)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo sanitizeInput($currentUser['username']); ?></div>
                            <div class="user-role">SuperAdmin</div>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div class="profile-dropdown-menu">
                        <div class="profile-header">
                            <div class="profile-header-avatar">
                                <?php echo strtoupper(substr($currentUser['username'], 0, 2)); ?>
                            </div>
                            <div class="profile-header-info">
                                <div class="profile-header-name"><?php echo sanitizeInput($currentUser['username']); ?></div>
                                <div class="profile-header-role">SuperAdmin</div>
                            </div>
                        </div>
                        
                        <a href="profile.php" class="profile-item">
                            <i class="fas fa-user"></i>
                            Profile Settings
                        </a>
                        <a href="security.php" class="profile-item">
                            <i class="fas fa-shield-alt"></i>
                            Security
                        </a>
                        <a href="notifications.php" class="profile-item">
                            <i class="fas fa-bell"></i>
                            Notifications
                        </a>
                        <div class="profile-divider"></div>
                        <a href="../admin/dashboard.php" class="profile-item">
                            <i class="fas fa-arrow-left"></i>
                            Admin Panel
                        </a>
                        <a href="logout.php" class="profile-item danger">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Header functionality
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('superadminSidebar');
            const header = document.getElementById('superadminHeader');
            const body = document.body;
            const fullscreenToggle = document.getElementById('fullscreenToggle');
            
            // Toggle sidebar
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                body.classList.toggle('sidebar-open');
                header.classList.toggle('sidebar-open');
                
                // Update icon
                const icon = this.querySelector('i');
                if (sidebar.classList.contains('open')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
            
            // Fullscreen toggle
            fullscreenToggle.addEventListener('click', function() {
                body.classList.toggle('fullscreen-mode');
                header.classList.toggle('fullscreen-mode');
                
                // Update icon and text
                const icon = this.querySelector('i');
                const text = this.querySelector('span');
                if (body.classList.contains('fullscreen-mode')) {
                    icon.classList.remove('fa-expand');
                    icon.classList.add('fa-compress');
                    text.textContent = 'Exit Fullscreen';
                } else {
                    icon.classList.remove('fa-compress');
                    icon.classList.add('fa-expand');
                    text.textContent = 'Fullscreen';
                }
            });
            
            const profileToggle = document.getElementById('profileToggle');
            const profileDropdown = document.getElementById('profileDropdown');
            
            // Profile dropdown toggle
            profileToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                profileDropdown.classList.toggle('show');
            });
            
            // Close profile dropdown when clicking outside
            document.addEventListener('click', function() {
                if (profileDropdown.classList.contains('show')) {
                    profileDropdown.classList.remove('show');
                }
            });
            
            // Prevent dropdown from closing when clicking inside
            profileDropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });
    </script>
</body>
</html>
