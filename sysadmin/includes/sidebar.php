<?php
require_once __DIR__ . '/../../config/database.php';

// Get current user data
$currentUser = validateSuperAdminSession();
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

<!-- SuperAdmin Sidebar -->
<aside class="superadmin-sidebar" id="superadminSidebar">
    <div class="sidebar-content">
        <!-- Sidebar Header -->
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-user-shield"></i>
                <span class="logo-text">SuperAdmin</span>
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

                <!-- System Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo (isMenuItemActive('users') || isMenuItemActive('system')) ? 'active' : ''; ?>">
                            <i class="fas fa-cogs"></i>
                            <span class="nav-text">System</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="users.php" class="nav-sublink <?php echo isMenuItemActive('users.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-users-cog"></i>
                                    <span>User Management</span>
                                </a>
                            </li>
                            <li>
                                <a href="system-settings.php" class="nav-sublink <?php echo isMenuItemActive('system-settings') ? 'active' : ''; ?>">
                                    <i class="fas fa-sliders-h"></i>
                                    <span>System Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="security.php" class="nav-sublink <?php echo isMenuItemActive('security') ? 'active' : ''; ?>">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Security Center</span>
                                </a>
                            </li>
                            <li>
                                <a href="backup.php" class="nav-sublink <?php echo isMenuItemActive('backup') ? 'active' : ''; ?>">
                                    <i class="fas fa-database"></i>
                                    <span>Backup & Restore</span>
                                </a>
                            </li>
                        </ul>
                    </div>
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
                                <a href="create-game.php" class="nav-sublink">
                                    <i class="fas fa-plus"></i>
                                    <span>Create Game</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-settings.php" class="nav-sublink">
                                    <i class="fas fa-cog"></i>
                                    <span>Game Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="game-history.php" class="nav-sublink <?php echo isMenuItemActive('game-history') ? 'active' : ''; ?>">
                                    <i class="fas fa-history"></i>
                                    <span>Game History</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Financial Management -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('transactions') || isMenuItemActive('financial') ? 'active' : ''; ?>">
                            <i class="fas fa-coins"></i>
                            <span class="nav-text">Financial</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="transactions.php" class="nav-sublink <?php echo isMenuItemActive('transactions.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-exchange-alt"></i>
                                    <span>All Transactions</span>
                                </a>
                            </li>
                            <li>
                                <a href="wallets.php" class="nav-sublink <?php echo isMenuItemActive('wallets') ? 'active' : ''; ?>">
                                    <i class="fas fa-wallet"></i>
                                    <span>Wallet Management</span>
                                </a>
                            </li>
                            <li>
                                <a href="fees.php" class="nav-sublink <?php echo isMenuItemActive('fees') ? 'active' : ''; ?>">
                                    <i class="fas fa-percentage"></i>
                                    <span>Fee Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="reports.php" class="nav-sublink <?php echo isMenuItemActive('reports') ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line"></i>
                                    <span>Financial Reports</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Monitoring & Logs -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('logs') || isMenuItemActive('monitoring') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-bar"></i>
                            <span class="nav-text">Monitoring</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="activity-logs.php" class="nav-sublink <?php echo isMenuItemActive('activity-logs') ? 'active' : ''; ?>">
                                    <i class="fas fa-list-alt"></i>
                                    <span>Activity Logs</span>
                                </a>
                            </li>
                            <li>
                                <a href="system-health.php" class="nav-sublink <?php echo isMenuItemActive('system-health') ? 'active' : ''; ?>">
                                    <i class="fas fa-heartbeat"></i>
                                    <span>System Health</span>
                                </a>
                            </li>
                            <li>
                                <a href="error-logs.php" class="nav-sublink <?php echo isMenuItemActive('error-logs') ? 'active' : ''; ?>">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span>Error Logs</span>
                                </a>
                            </li>
                            <li>
                                <a href="performance.php" class="nav-sublink <?php echo isMenuItemActive('performance') ? 'active' : ''; ?>">
                                    <i class="fas fa-tachometer-alt"></i>
                                    <span>Performance</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Advanced Tools -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('tools') || isMenuItemActive('advanced') ? 'active' : ''; ?>">
                            <i class="fas fa-tools"></i>
                            <span class="nav-text">Advanced</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="database-manager.php" class="nav-sublink <?php echo isMenuItemActive('database-manager') ? 'active' : ''; ?>">
                                    <i class="fas fa-database"></i>
                                    <span>Database Manager</span>
                                </a>
                            </li>
                            <li>
                                <a href="cache-manager.php" class="nav-sublink <?php echo isMenuItemActive('cache-manager') ? 'active' : ''; ?>">
                                    <i class="fas fa-bolt"></i>
                                    <span>Cache Manager</span>
                                </a>
                            </li>
                            <li>
                                <a href="api-tools.php" class="nav-sublink <?php echo isMenuItemActive('api-tools') ? 'active' : ''; ?>">
                                    <i class="fas fa-code"></i>
                                    <span>API Tools</span>
                                </a>
                            </li>
                            <li>
                                <a href="maintenance.php" class="nav-sublink <?php echo isMenuItemActive('maintenance') ? 'active' : ''; ?>">
                                    <i class="fas fa-wrench"></i>
                                    <span>Maintenance</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                <!-- Divider -->
                <li class="nav-divider"></li>

                <!-- Quick Actions -->
                <li class="nav-item">
                    <a href="#" class="nav-link" onclick="showQuickActions()">
                        <i class="fas fa-bolt"></i>
                        <span class="nav-text">Quick Actions</span>
                    </a>
                </li>

                <!-- Help & Support -->
                <li class="nav-item">
                    <div class="nav-group">
                        <a href="#" class="nav-link group-toggle <?php echo isMenuItemActive('help') || isMenuItemActive('documentation') ? 'active' : ''; ?>">
                            <i class="fas fa-question-circle"></i>
                            <span class="nav-text">Help</span>
                            <i class="fas fa-chevron-down group-arrow"></i>
                        </a>
                        <ul class="nav-submenu">
                            <li>
                                <a href="documentation.php" class="nav-sublink <?php echo isMenuItemActive('documentation') ? 'active' : ''; ?>">
                                    <i class="fas fa-book"></i>
                                    <span>Documentation</span>
                                </a>
                            </li>
                            <li>
                                <a href="support.php" class="nav-sublink <?php echo isMenuItemActive('support') ? 'active' : ''; ?>">
                                    <i class="fas fa-headset"></i>
                                    <span>Support</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
        </nav>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="system-info">
                <div class="info-item">
                    <i class="fas fa-server"></i>
                    <span>System Status</span>
                    <span class="status-indicator online"></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <span id="systemTime"><?php echo date('H:i:s'); ?></span>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<style>
/* SuperAdmin Sidebar Styles */
.superadmin-sidebar {
    position: fixed;
    top: 70px;
    left: -280px;
    width: 280px;
    height: calc(100vh - 70px);
    background: linear-gradient(180deg, #1f2937 0%, #111827 100%);
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    z-index: 1029;
    overflow-y: auto;
}

.superadmin-sidebar.open {
    left: 0;
}

.sidebar-content {
    display: flex;
    flex-direction: column;
    height: 100%;
}

/* Sidebar Header */
.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem;
    background: rgba(220, 38, 38, 0.1);
    border-bottom: 1px solid rgba(220, 38, 38, 0.2);
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: white;
}

.sidebar-logo i {
    font-size: 1.5rem;
    color: #dc2626;
}

.logo-text {
    font-size: 1.1rem;
    font-weight: 600;
}

.sidebar-close {
    background: none;
    border: none;
    color: #9ca3af;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.sidebar-close:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
}

/* Navigation */
.sidebar-nav {
    flex: 1;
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
    padding: 0.75rem 1.5rem;
    color: #d1d5db;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.nav-link:hover {
    background: rgba(220, 38, 38, 0.1);
    color: white;
    text-decoration: none;
}

.nav-link.active {
    background: rgba(220, 38, 38, 0.2);
    color: #dc2626;
    border-left: 3px solid #dc2626;
}

.nav-link i {
    width: 20px;
    text-align: center;
}

/* Navigation Groups */
.nav-group {
    position: relative;
}

.group-toggle {
    position: relative;
}

.group-arrow {
    margin-left: auto;
    transition: transform 0.3s ease;
    font-size: 0.8rem;
}

.nav-group.open .group-arrow {
    transform: rotate(180deg);
}

.nav-submenu {
    list-style: none;
    padding: 0;
    margin: 0;
    background: rgba(0, 0, 0, 0.2);
    display: none;
}

.nav-group.open .nav-submenu {
    display: block;
}

.nav-sublink {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.6rem 1.5rem 0.6rem 3.5rem;
    color: #9ca3af;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.85rem;
}

.nav-sublink:hover {
    background: rgba(220, 38, 38, 0.1);
    color: white;
    text-decoration: none;
}

.nav-sublink.active {
    background: rgba(220, 38, 38, 0.15);
    color: #dc2626;
}

.nav-sublink i {
    width: 16px;
    text-align: center;
    font-size: 0.8rem;
}

/* Divider */
.nav-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.1);
    margin: 1rem 1.5rem;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.system-info {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #9ca3af;
    font-size: 0.8rem;
}

.info-item i {
    width: 16px;
    text-align: center;
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-left: auto;
}

.status-indicator.online {
    background: #10b981;
    box-shadow: 0 0 4px #10b981;
}

/* Overlay */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1028;
    display: none;
}

.sidebar-overlay.show {
    display: block;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .superadmin-sidebar {
        left: -280px;
    }
    
    .superadmin-sidebar.open {
        left: 0;
    }
    
    .sidebar-overlay.show {
        display: block;
    }
}

/* Desktop */
@media (min-width: 769px) {
    .superadmin-sidebar {
        left: 0;
    }
    
    .sidebar-close {
        display: none;
    }
    
    .sidebar-overlay {
        display: none !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebar = document.getElementById('superadminSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const menuToggle = document.getElementById('menuToggle');
    
    // Close sidebar
    sidebarClose.addEventListener('click', function() {
        sidebar.classList.remove('open');
        document.body.classList.remove('sidebar-open');
        document.getElementById('superadminHeader').classList.remove('sidebar-open');
        sidebarOverlay.classList.remove('show');
    });
    
    // Close sidebar when clicking overlay
    sidebarOverlay.addEventListener('click', function() {
        sidebar.classList.remove('open');
        document.body.classList.remove('sidebar-open');
        document.getElementById('superadminHeader').classList.remove('sidebar-open');
        this.classList.remove('show');
    });
    
    // Group toggles
    const groupToggles = document.querySelectorAll('.group-toggle');
    groupToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const group = this.closest('.nav-group');
            group.classList.toggle('open');
        });
    });
    
    // Open active groups
    const activeLinks = document.querySelectorAll('.nav-sublink.active');
    activeLinks.forEach(link => {
        const group = link.closest('.nav-group');
        if (group) {
            group.classList.add('open');
        }
    });
    
    // Update system time
    function updateSystemTime() {
        const timeElement = document.getElementById('systemTime');
        if (timeElement) {
            timeElement.textContent = new Date().toLocaleTimeString();
        }
    }
    
    setInterval(updateSystemTime, 1000);
});

function showQuickActions() {
    // Implementation for quick actions modal
    alert('Quick Actions feature coming soon!');
}
</script>
