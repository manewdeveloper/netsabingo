<?php
require_once __DIR__ . '/../../config/database.php';

// Get current user data
$currentUser = getCurrentUser();
$currentPath = $_SERVER['PHP_SELF'];

// Function to check if menu item is active
function isMenuItemActive($path) {
    global $currentPath;
    return strpos($currentPath, $path) !== false;
}

// Function to get menu icon based on user role
function getMenuIcon($icon) {
    return $icon;
}
?>

<!-- Admin Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-content">
        <!-- Sidebar Header -->
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-dice"></i>
                <span class="logo-text">NetSA Bingo</span>
            </div>
            <button class="sidebar-close" id="sidebarClose">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Sidebar Navigation -->
        <nav class="sidebar-nav">
            <ul class="nav-list">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo isMenuItemActive('dashboard.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>

                <!-- Games Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo (isMenuItemActive('games') || isMenuItemActive('game')) ? 'active' : ''; ?>">
                            <i class="fas fa-gamepad"></i>
                            <span class="nav-text">Games</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="games.php" class="nav-sublink <?php echo isMenuItemActive('games.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-list"></i>
                                    <span>All Games</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-players.php" class="nav-sublink">
                                    <i class="fas fa-users"></i>
                                    <span>Game Players</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-states.php" class="nav-sublink">
                                    <i class="fas fa-gamepad"></i>
                                    <span>Game States</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-timer.php" class="nav-sublink">
                                    <i class="fas fa-stopwatch"></i>
                                    <span>Game Timer</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-history.php" class="nav-sublink <?php echo isMenuItemActive('game-history') ? 'active' : ''; ?>">
                                    <i class="fas fa-history"></i>
                                    <span>Game History</span>
                                </a>
                            </li>
                            <li>
                                <a href="referrals.php" class="nav-sublink <?php echo isMenuItemActive('referrals') ? 'active' : ''; ?>">
                                    <i class="fas fa-gift"></i>
                                    <span>Referrals</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- User Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('users') ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i>
                            <span class="nav-text">Users</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="users.php" class="nav-sublink <?php echo isMenuItemActive('users.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-user-friends"></i>
                                    <span>All Users</span>
                                </a>
                            </li>
                            <li>
                                <a href="create-user.php" class="nav-sublink">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Add User</span>
                                </a>
                            </li>
                            <li>
                                <a href="user-roles.php" class="nav-sublink">
                                    <i class="fas fa-user-tag"></i>
                                    <span>Roles & Permissions</span>
                                </a>
                            </li>
                            <li>
                                <a href="user-activities.php" class="nav-sublink">
                                    <i class="fas fa-chart-line"></i>
                                    <span>User Activity</span>
                                </a>
                            </li>
                            <li>
                                <a href="leaderboard.php" class="nav-sublink">
                                    <i class="fas fa-trophy"></i>
                                    <span>Leaderboard</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Financial Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('financial') || isMenuItemActive('wallet') || isMenuItemActive('transaction') ? 'active' : ''; ?>">
                            <i class="fas fa-coins"></i>
                            <span class="nav-text">Financial</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="transactions.php" class="nav-sublink <?php echo isMenuItemActive('transactions.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-exchange-alt"></i>
                                    <span>Transactions</span>
                                </a>
                            </li>
                            <li>
                                <a href="wallets.php" class="nav-sublink <?php echo isMenuItemActive('wallets.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-wallet"></i>
                                    <span>Wallets</span>
                                </a>
                            </li>
                            <li>
                                <a href="fees.php" class="nav-sublink <?php echo isMenuItemActive('fees.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-percentage"></i>
                                    <span>Fee Management</span>
                                </a>
                            </li>
                            <li>
                                <a href="financial-reports.php" class="nav-sublink">
                                    <i class="fas fa-chart-pie"></i>
                                    <span>Financial Reports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Card Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('card') ? 'active' : ''; ?>">
                            <i class="fas fa-id-card"></i>
                            <span class="nav-text">Cards</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="cards.php" class="nav-sublink <?php echo isMenuItemActive('cards.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-th"></i>
                                    <span>All Cards</span>
                                </a>
                            </li>
                            <li>
                                <a href="card-confirmations.php" class="nav-sublink <?php echo isMenuItemActive('card-confirmations') ? 'active' : ''; ?>">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Confirmations</span>
                                </a>
                            </li>
                            <li>
                                <a href="card-history.php" class="nav-sublink <?php echo isMenuItemActive('card-history') ? 'active' : ''; ?>">
                                    <i class="fas fa-clock"></i>
                                    <span>Card History</span>
                                </a>
                            </li>
                            <li>
                                <a href="generated-cards.php" class="nav-sublink <?php echo isMenuItemActive('generated-cards') ? 'active' : ''; ?>">
                                    <i class="fas fa-layer-group"></i>
                                    <span>Pre-Generated Cards</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Reports -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('report') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-bar"></i>
                            <span class="nav-text">Reports</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="reports/daily-report.php" class="nav-sublink <?php echo isMenuItemActive('reports/daily-report') ? 'active' : ''; ?>">
                                    <i class="fas fa-calendar-day"></i>
                                    <span>Daily Report</span>
                                </a>
                            </li>
                            <li>
                                <a href="reports/games-report.php" class="nav-sublink <?php echo isMenuItemActive('reports/games-report') ? 'active' : ''; ?>">
                                    <i class="fas fa-gamepad"></i>
                                    <span>Games Report</span>
                                </a>
                            </li>
                            <li>
                                <a href="reports/financial-report.php" class="nav-sublink <?php echo isMenuItemActive('reports/financial-report') ? 'active' : ''; ?>">
                                    <i class="fas fa-dollar-sign"></i>
                                    <span>Financial Report</span>
                                </a>
                            </li>
                            <li>
                                <a href="custom-reports.php" class="nav-sublink">
                                    <i class="fas fa-file-alt"></i>
                                    <span>Custom Reports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Settings -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('setting') ? 'active' : ''; ?>">
                            <i class="fas fa-cogs"></i>
                            <span class="nav-text">Settings</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="settings.php" class="nav-sublink <?php echo isMenuItemActive('settings.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-sliders-h"></i>
                                    <span>General Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-settings.php" class="nav-sublink">
                                    <i class="fas fa-gamepad"></i>
                                    <span>Game Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="notification-settings.php" class="nav-sublink">
                                    <i class="fas fa-bell"></i>
                                    <span>Notifications</span>
                                </a>
                            </li>
                            <li>
                                <a href="security-settings.php" class="nav-sublink">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Security</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Analytics -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('analytics') ? 'active' : ''; ?>">
                            <i class="fas fa-analytics"></i>
                            <span class="nav-text">Analytics</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="analytics.php" class="nav-sublink <?php echo isMenuItemActive('analytics.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line"></i>
                                    <span>Overview</span>
                                </a>
                            </li>
                            <li>
                                <a href="user-analytics.php" class="nav-sublink">
                                    <i class="fas fa-users"></i>
                                    <span>User Analytics</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-analytics.php" class="nav-sublink">
                                    <i class="fas fa-gamepad"></i>
                                    <span>Game Analytics</span>
                                </a>
                            </li>
                            <li>
                                <a href="revenue-analytics.php" class="nav-sublink">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>Revenue Analytics</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- System -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('system') ? 'active' : ''; ?>">
                            <i class="fas fa-server"></i>
                            <span class="nav-text">System</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="system-status.php" class="nav-sublink <?php echo isMenuItemActive('system-status') ? 'active' : ''; ?>">
                                    <i class="fas fa-heartbeat"></i>
                                    <span>System Status</span>
                                </a>
                            </li>
                            <li>
                                <a href="activity-log.php" class="nav-sublink <?php echo isMenuItemActive('activity-log') ? 'active' : ''; ?>">
                                    <i class="fas fa-list-alt"></i>
                                    <span>Activity Log</span>
                                </a>
                            </li>
                            <li>
                                <a href="backup.php" class="nav-sublink">
                                    <i class="fas fa-download"></i>
                                    <span>Backup & Restore</span>
                                </a>
                            </li>
                            <li>
                                <a href="maintenance.php" class="nav-sublink">
                                    <i class="fas fa-tools"></i>
                                    <span>Maintenance</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Help & Support -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('help') ? 'active' : ''; ?>">
                            <i class="fas fa-question-circle"></i>
                            <span class="nav-text">Help</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="documentation.php" class="nav-sublink">
                                    <i class="fas fa-book"></i>
                                    <span>Documentation</span>
                                </a>
                            </li>
                            <li>
                                <a href="support.php" class="nav-sublink">
                                    <i class="fas fa-headset"></i>
                                    <span>Support</span>
                                </a>
                            </li>
                            <li>
                                <a href="faq.php" class="nav-sublink">
                                    <i class="fas fa-question"></i>
                                    <span>FAQ</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
        </nav>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($currentUser['username'] ?? 'A', 0, 2)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo sanitizeInput($currentUser['username'] ?? 'Admin'); ?></div>
                    <div class="user-role"><?php echo ucfirst($currentUser['role'] ?? 'admin'); ?></div>
                </div>
            </div>
            <div class="sidebar-actions">
                <a href="profile.php" class="action-btn" title="Profile">
                    <i class="fas fa-user"></i>
                </a>
                <a href="settings.php" class="action-btn" title="Settings">
                    <i class="fas fa-cog"></i>
                </a>
                <a href="../logout.php" class="action-btn logout-btn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </div>
</aside>

<style>
/* Sidebar Styles */
:root {
    --sidebar-width: 280px;
    --sidebar-collapsed-width: 80px;
    --primary-color: #6366f1;
    --secondary-color: #8b5cf6;
    --dark-color: #1f2937;
    --light-color: #f3f4f6;
    --text-muted: #6b7280;
    --border-color: #e5e7eb;
}

.admin-sidebar {
    position: fixed;
    top: 70px;
    left: 0;
    width: var(--sidebar-width);
    height: calc(100vh - 70px);
    background: white;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    z-index: 1020;
    transition: all 0.3s ease;
    overflow: hidden;
}

.admin-sidebar.collapsed {
    width: var(--sidebar-collapsed-width);
}

.sidebar-content {
    height: 100%;
    display: flex;
    flex-direction: column;
}

/* Sidebar Header */
.sidebar-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.2rem;
    font-weight: 600;
}

.sidebar-logo i {
    font-size: 1.5rem;
    color: #fbbf24;
}

.logo-text {
    transition: opacity 0.3s ease;
}

.admin-sidebar.collapsed .logo-text {
    opacity: 0;
    visibility: hidden;
}

.sidebar-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    padding: 0.5rem;
    border-radius: 0.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: none;
}

.sidebar-close:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Sidebar Navigation */
.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 0;
}

.nav-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-item {
    margin-bottom: 0.25rem;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.5rem;
    color: var(--dark-color);
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    font-size: 0.9rem;
}

.nav-link:hover {
    background: var(--light-color);
    color: var(--primary-color);
    transform: translateX(5px);
}

.nav-link.active {
    background: linear-gradient(90deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.05) 100%);
    color: var(--primary-color);
    border-left: 3px solid var(--primary-color);
}

.nav-link i {
    width: 20px;
    text-align: center;
    font-size: 1rem;
}

.nav-text {
    flex: 1;
    white-space: nowrap;
    transition: opacity 0.3s ease;
}

.admin-sidebar.collapsed .nav-text {
    opacity: 0;
    visibility: hidden;
}

/* Nav Groups */
.nav-group {
    position: relative;
}

.group-toggle {
    cursor: pointer;
    justify-content: space-between;
}

.group-arrow {
    transition: transform 0.3s ease;
    font-size: 0.8rem;
}

.nav-group.expanded .group-arrow {
    transform: rotate(180deg);
}

.nav-submenu {
    list-style: none;
    margin: 0;
    padding: 0;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    background: #f9fafb;
}

.nav-group.expanded .nav-submenu {
    max-height: 500px;
}

.nav-sublink {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.625rem 1.5rem 0.625rem 3.5rem;
    color: var(--text-muted);
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.85rem;
    position: relative;
}

.nav-sublink:hover {
    background: white;
    color: var(--primary-color);
    transform: translateX(5px);
}

.nav-sublink.active {
    background: white;
    color: var(--primary-color);
    border-left: 3px solid var(--primary-color);
}

.nav-sublink i {
    width: 16px;
    text-align: center;
    font-size: 0.8rem;
}

.admin-sidebar.collapsed .nav-submenu {
    display: none;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 1rem;
    border-top: 1px solid var(--border-color);
    background: #f9fafb;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 0.8rem;
    flex-shrink: 0;
}

.user-details {
    flex: 1;
    min-width: 0;
}

.user-name {
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--dark-color);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-role {
    font-size: 0.8rem;
    color: var(--text-muted);
    text-transform: capitalize;
}

.admin-sidebar.collapsed .user-details {
    display: none;
}

.sidebar-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
}

.action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background: white;
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    color: var(--text-muted);
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.action-btn:hover {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
    transform: translateY(-2px);
}

.logout-btn:hover {
    background: var(--danger-color);
    border-color: var(--danger-color);
}

/* Scrollbar Styles */
.sidebar-nav::-webkit-scrollbar {
    width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 2px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .admin-sidebar {
        width: var(--sidebar-collapsed-width);
    }
    
    .logo-text,
    .nav-text,
    .user-details,
    .nav-submenu {
        opacity: 0;
        visibility: hidden;
    }
    
    .admin-sidebar:not(.collapsed) {
        width: var(--sidebar-width);
    }
    
    .admin-sidebar:not(.collapsed) .logo-text,
    .admin-sidebar:not(.collapsed) .nav-text,
    .admin-sidebar:not(.collapsed) .user-details {
        opacity: 1;
        visibility: visible;
    }
    
    .admin-sidebar:not(.collapsed) .nav-submenu {
        display: block;
    }
}

@media (max-width: 768px) {
    .admin-sidebar {
        transform: translateX(-100%);
        width: var(--sidebar-width);
    }
    
    .admin-sidebar.show {
        transform: translateX(0);
    }
    
    .sidebar-close {
        display: block;
    }
    
    .logo-text,
    .nav-text,
    .user-details,
    .nav-submenu {
        opacity: 1;
        visibility: visible;
    }
}

@media (max-width: 576px) {
    .admin-sidebar {
        width: 100%;
        top: 70px;
    }
}

/* Overlay for mobile */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1010;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.sidebar-overlay.show {
    opacity: 1;
    visibility: visible;
}

/* Animation for menu items */
.nav-item {
    animation: slideIn 0.3s ease forwards;
    opacity: 0;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.nav-item:nth-child(1) { animation-delay: 0.05s; }
.nav-item:nth-child(2) { animation-delay: 0.1s; }
.nav-item:nth-child(3) { animation-delay: 0.15s; }
.nav-item:nth-child(4) { animation-delay: 0.2s; }
.nav-item:nth-child(5) { animation-delay: 0.25s; }
.nav-item:nth-child(6) { animation-delay: 0.3s; }
.nav-item:nth-child(7) { animation-delay: 0.35s; }
.nav-item:nth-child(8) { animation-delay: 0.4s; }
.nav-item:nth-child(9) { animation-delay: 0.45s; }
</style>

<script>
// Sidebar functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const groupToggles = document.querySelectorAll('.group-toggle');
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    // Toggle sidebar (from header)
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
    }

    // Close sidebar (mobile)
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    // Close sidebar when clicking overlay
    overlay.addEventListener('click', function() {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    });

    // Toggle nav groups
    groupToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const navGroup = this.closest('.nav-group');
            const isExpanded = navGroup.classList.contains('expanded');
            
            // Close all other groups
            document.querySelectorAll('.nav-group.expanded').forEach(group => {
                if (group !== navGroup) {
                    group.classList.remove('expanded');
                }
            });
            
            // Toggle current group
            navGroup.classList.toggle('expanded');
            
            // Save state to localStorage
            const groupId = navGroup.querySelector('.nav-text').textContent;
            localStorage.setItem('navGroup_' + groupId, !isExpanded);
        });
    });

    // Restore expanded groups from localStorage
    document.querySelectorAll('.nav-group').forEach(group => {
        const text = group.querySelector('.nav-text');
        if (text) {
            const groupId = text.textContent;
            const isExpanded = localStorage.getItem('navGroup_' + groupId) === 'true';
            if (isExpanded) {
                group.classList.add('expanded');
            }
        }
    });

    // Handle window resize
    function handleResize() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        }
    }

    window.addEventListener('resize', handleResize);
    handleResize();

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + B to toggle sidebar
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            sidebar.classList.toggle('collapsed');
        }
        
        // Escape to close sidebar (mobile)
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        }
    });

    // Add hover effect for collapsed sidebar
    if (window.innerWidth > 768) {
        sidebar.addEventListener('mouseenter', function() {
            if (this.classList.contains('collapsed')) {
                this.classList.add('hovered');
            }
        });

        sidebar.addEventListener('mouseleave', function() {
            this.classList.remove('hovered');
        });
    }
});

// Add hover styles for collapsed sidebar
const style = document.createElement('style');
style.textContent = `
    .admin-sidebar.collapsed.hovered {
        width: var(--sidebar-width);
    }
    
    .admin-sidebar.collapsed.hovered .logo-text,
    .admin-sidebar.collapsed.hovered .nav-text,
    .admin-sidebar.collapsed.hovered .user-details {
        opacity: 1;
        visibility: visible;
    }
    
    .admin-sidebar.collapsed.hovered .nav-submenu {
        display: block;
    }
`;
document.head.appendChild(style);
</script>
