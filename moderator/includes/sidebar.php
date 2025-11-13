<?php
// Helper function to check active menu
function isModeratorMenuActive($page) {
    $current = basename($_SERVER['PHP_SELF']);
    return strpos($current, $page) !== false ? 'active' : '';
}
?>
<aside class="moderator-sidebar" id="moderatorSidebar">
    <div class="sidebar-content">
        <!-- Dashboard -->
        <div class="sidebar-section">
            <a href="dashboard.php" class="sidebar-item <?php echo isModeratorMenuActive('dashboard'); ?>">
                <i class="fas fa-home"></i>
                <span class="sidebar-text">Dashboard</span>
            </a>
        </div>

        <!-- Games Management -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Games</div>
            <a href="games.php" class="sidebar-item <?php echo isModeratorMenuActive('games'); ?>">
                <i class="fas fa-gamepad"></i>
                <span class="sidebar-text">Active Games</span>
                <span class="badge-count">5</span>
            </a>
            <a href="game-history.php" class="sidebar-item <?php echo isModeratorMenuActive('game-history'); ?>">
                <i class="fas fa-history"></i>
                <span class="sidebar-text">Game History</span>
            </a>
            <a href="create-game.php" class="sidebar-item <?php echo isModeratorMenuActive('create-game'); ?>">
                <i class="fas fa-plus-circle"></i>
                <span class="sidebar-text">Create Game</span>
            </a>
        </div>

        <!-- My Referrals -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Referrals</div>
            <a href="my-referrals.php" class="sidebar-item <?php echo isModeratorMenuActive('my-referrals'); ?>">
                <i class="fas fa-users"></i>
                <span class="sidebar-text">My Referrals</span>
                <span class="badge-count success">12</span>
            </a>
            <a href="referral-earnings.php" class="sidebar-item <?php echo isModeratorMenuActive('referral-earnings'); ?>">
                <i class="fas fa-coins"></i>
                <span class="sidebar-text">Earnings</span>
            </a>
            <a href="commission-report.php" class="sidebar-item <?php echo isModeratorMenuActive('commission-report'); ?>">
                <i class="fas fa-percentage"></i>
                <span class="sidebar-text">3% Commission</span>
            </a>
        </div>

        <!-- Players -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Players</div>
            <a href="players.php" class="sidebar-item <?php echo isModeratorMenuActive('players'); ?>">
                <i class="fas fa-user-friends"></i>
                <span class="sidebar-text">All Players</span>
            </a>
            <a href="active-players.php" class="sidebar-item <?php echo isModeratorMenuActive('active-players'); ?>">
                <i class="fas fa-user-check"></i>
                <span class="sidebar-text">Active Players</span>
            </a>
        </div>

        <!-- Reports -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Reports</div>
            <a href="daily-report.php" class="sidebar-item <?php echo isModeratorMenuActive('daily-report'); ?>">
                <i class="fas fa-chart-line"></i>
                <span class="sidebar-text">Daily Report</span>
            </a>
            <a href="earnings-report.php" class="sidebar-item <?php echo isModeratorMenuActive('earnings-report'); ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span class="sidebar-text">Earnings Report</span>
            </a>
            <a href="game-analytics.php" class="sidebar-item <?php echo isModeratorMenuActive('game-analytics'); ?>">
                <i class="fas fa-chart-bar"></i>
                <span class="sidebar-text">Game Analytics</span>
            </a>
        </div>

        <!-- Settings -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Settings</div>
            <a href="profile-settings.php" class="sidebar-item <?php echo isModeratorMenuActive('profile-settings'); ?>">
                <i class="fas fa-user-cog"></i>
                <span class="sidebar-text">Profile Settings</span>
            </a>
            <a href="notifications.php" class="sidebar-item <?php echo isModeratorMenuActive('notifications'); ?>">
                <i class="fas fa-bell"></i>
                <span class="sidebar-text">Notifications</span>
            </a>
        </div>

        <!-- Quick Actions -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Quick Actions</div>
            <a href="../home.php" class="sidebar-item">
                <i class="fas fa-play-circle"></i>
                <span class="sidebar-text">Play Game</span>
            </a>
            <a href="../wallet.php" class="sidebar-item">
                <i class="fas fa-wallet"></i>
                <span class="sidebar-text">My Wallet</span>
            </a>
        </div>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="footer-stats">
            <div class="stat-item">
                <i class="fas fa-users text-primary"></i>
                <div>
                    <div class="stat-value">12</div>
                    <div class="stat-label">Referrals</div>
                </div>
            </div>
            <div class="stat-item">
                <i class="fas fa-coins text-warning"></i>
                <div>
                    <div class="stat-value">250 ETB</div>
                    <div class="stat-label">Earnings</div>
                </div>
            </div>
        </div>
    </div>
</aside>

<style>
.moderator-sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    bottom: 0;
    width: 280px;
    background: white;
    border-right: 1px solid #e5e7eb;
    overflow-y: auto;
    transition: all 0.3s;
    z-index: 999;
}

.moderator-sidebar.collapsed {
    width: 80px;
}

.sidebar-content {
    padding: 1.5rem 0;
}

.sidebar-section {
    margin-bottom: 1.5rem;
}

.sidebar-section-title {
    padding: 0 1.5rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #9ca3af;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}

.sidebar-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1.5rem;
    color: #6b7280;
    text-decoration: none;
    transition: all 0.2s;
    position: relative;
}

.sidebar-item:hover {
    background: #f3f4f6;
    color: #1f2937;
}

.sidebar-item.active {
    background: linear-gradient(90deg, rgba(99,102,241,0.1), transparent);
    color: #6366f1;
    border-left: 3px solid #6366f1;
}

.sidebar-item i {
    width: 20px;
    font-size: 1.1rem;
}

.sidebar-text {
    flex: 1;
    font-weight: 500;
}

.badge-count {
    background: #e5e7eb;
    color: #6b7280;
    font-size: 0.75rem;
    padding: 0.15rem 0.5rem;
    border-radius: 10px;
    font-weight: 600;
}

.badge-count.success {
    background: #dcfce7;
    color: #16a34a;
}

.sidebar-footer {
    position: sticky;
    bottom: 0;
    background: white;
    border-top: 1px solid #e5e7eb;
    padding: 1rem 1.5rem;
}

.footer-stats {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.stat-item i {
    font-size: 1.5rem;
}

.stat-value {
    font-weight: 700;
    color: #1f2937;
    font-size: 0.9rem;
}

.stat-label {
    font-size: 0.75rem;
    color: #9ca3af;
}

.text-primary {
    color: #6366f1;
}

.text-warning {
    color: #f59e0b;
}

/* Collapsed state */
.moderator-sidebar.collapsed .sidebar-text,
.moderator-sidebar.collapsed .sidebar-section-title,
.moderator-sidebar.collapsed .badge-count,
.moderator-sidebar.collapsed .sidebar-footer {
    display: none;
}

.moderator-sidebar.collapsed .sidebar-item {
    justify-content: center;
    padding: 0.75rem;
}

/* Responsive */
@media (max-width: 1024px) {
    .moderator-sidebar {
        transform: translateX(-100%);
    }
    
    .moderator-sidebar.show {
        transform: translateX(0);
    }
}

/* Scrollbar */
.moderator-sidebar::-webkit-scrollbar {
    width: 6px;
}

.moderator-sidebar::-webkit-scrollbar-track {
    background: #f3f4f6;
}

.moderator-sidebar::-webkit-scrollbar-thumb {
    background: #d1d5db;
    border-radius: 3px;
}

.moderator-sidebar::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
}
</style>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('moderatorSidebar');
    sidebar.classList.toggle('collapsed');
    
    // On mobile, toggle show class instead
    if (window.innerWidth <= 1024) {
        sidebar.classList.toggle('show');
    }
}

// Close sidebar on mobile when clicking outside
document.addEventListener('click', function(e) {
    if (window.innerWidth <= 1024) {
        const sidebar = document.getElementById('moderatorSidebar');
        const toggle = document.querySelector('.sidebar-toggle');
        
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    }
});
</script>
