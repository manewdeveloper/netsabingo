<?php
// Moderator Header
if (!isset($currentUser) || $currentUser['role'] !== 'moderator') {
    header('Location: ../login.php');
    exit;
}
?>
<header class="moderator-header">
    <div class="header-container">
        <!-- Logo & Brand -->
        <div class="header-brand">
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <a href="dashboard.php" class="brand-link">
                <img src="../assets/images/logo.png" alt="NetSA Bingo" class="brand-logo">
                <span class="brand-text">NetSA Bingo <span class="role-badge">Moderator</span></span>
            </a>
        </div>

        <!-- Search Bar -->
        <div class="header-search">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Search users, games, transactions...">
        </div>

        <!-- Header Actions -->
        <div class="header-actions">
            <!-- Notifications -->
            <div class="header-action-item dropdown">
                <button class="action-btn" onclick="toggleDropdown('notifications')">
                    <i class="fas fa-bell"></i>
                    <span class="badge">3</span>
                </button>
                <div class="dropdown-menu" id="notifications-dropdown">
                    <div class="dropdown-header">
                        <h4>Notifications</h4>
                        <a href="#" class="mark-read">Mark all as read</a>
                    </div>
                    <div class="dropdown-body">
                        <div class="notification-item unread">
                            <i class="fas fa-user-plus text-success"></i>
                            <div class="notification-content">
                                <p><strong>New referral!</strong> User joined via your link</p>
                                <span class="time">5 minutes ago</span>
                            </div>
                        </div>
                        <div class="notification-item">
                            <i class="fas fa-trophy text-warning"></i>
                            <div class="notification-content">
                                <p><strong>Game completed</strong> in Room #123</p>
                                <span class="time">1 hour ago</span>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-footer">
                        <a href="notifications.php">View all notifications</a>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="header-action-item">
                <button class="action-btn">
                    <i class="fas fa-envelope"></i>
                    <span class="badge">2</span>
                </button>
            </div>

            <!-- User Profile -->
            <div class="header-action-item dropdown">
                <button class="action-btn profile-btn" onclick="toggleDropdown('profile')">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser['username']); ?>&background=6366f1&color=fff" alt="Profile" class="profile-avatar">
                    <span class="profile-name"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-right" id="profile-dropdown">
                    <div class="dropdown-header">
                        <div class="profile-info">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser['username']); ?>&background=6366f1&color=fff&size=64" alt="Profile">
                            <div>
                                <h4><?php echo htmlspecialchars($currentUser['username']); ?></h4>
                                <p class="role-text">Moderator</p>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-body">
                        <a href="../profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="../wallet.php" class="dropdown-item">
                            <i class="fas fa-wallet"></i> Wallet
                        </a>
                        <a href="../referrals.php" class="dropdown-item">
                            <i class="fas fa-users"></i> My Referrals
                        </a>
                        <a href="settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="../logout.php" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
.moderator-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: white;
    border-bottom: 1px solid #e5e7eb;
    z-index: 1000;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.header-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 100%;
    padding: 0 2rem;
    gap: 2rem;
}

.header-brand {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.sidebar-toggle {
    width: 40px;
    height: 40px;
    border: none;
    background: #f3f4f6;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.sidebar-toggle:hover {
    background: #e5e7eb;
}

.brand-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
}

.brand-logo {
    height: 40px;
}

.brand-text {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1f2937;
}

.role-badge {
    font-size: 0.75rem;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-weight: 600;
}

.header-search {
    flex: 1;
    max-width: 500px;
    position: relative;
}

.search-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
}

.search-input {
    width: 100%;
    padding: 0.75rem 1rem 0.75rem 3rem;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.9rem;
    transition: all 0.3s;
}

.search-input:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.header-action-item {
    position: relative;
}

.action-btn {
    width: 40px;
    height: 40px;
    border: none;
    background: #f3f4f6;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    transition: all 0.3s;
}

.action-btn:hover {
    background: #e5e7eb;
}

.action-btn .badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ef4444;
    color: white;
    font-size: 0.7rem;
    padding: 0.15rem 0.4rem;
    border-radius: 10px;
    font-weight: 600;
}

.profile-btn {
    width: auto;
    padding: 0.5rem 1rem;
    gap: 0.5rem;
}

.profile-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
}

.profile-name {
    font-weight: 600;
    color: #1f2937;
}

.dropdown-menu {
    position: absolute;
    top: calc(100% + 0.5rem);
    left: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    min-width: 280px;
    display: none;
    z-index: 1001;
}

.dropdown-menu.show {
    display: block;
    animation: dropdownFadeIn 0.2s ease;
}

.dropdown-menu-right {
    left: auto;
    right: 0;
}

@keyframes dropdownFadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.dropdown-header {
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
}

.dropdown-header h4 {
    margin: 0;
    font-size: 1rem;
    color: #1f2937;
}

.profile-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.profile-info img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
}

.role-text {
    color: #6b7280;
    font-size: 0.875rem;
    margin: 0;
}

.dropdown-body {
    padding: 0.5rem;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: #374151;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.2s;
}

.dropdown-item:hover {
    background: #f3f4f6;
}

.dropdown-item.text-danger {
    color: #ef4444;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 0.5rem 0;
}

.notification-item {
    display: flex;
    gap: 1rem;
    padding: 1rem;
    border-bottom: 1px solid #f3f4f6;
    transition: all 0.2s;
}

.notification-item:hover {
    background: #f9fafb;
}

.notification-item.unread {
    background: #eff6ff;
}

.notification-content p {
    margin: 0 0 0.25rem 0;
    font-size: 0.875rem;
}

.time {
    font-size: 0.75rem;
    color: #9ca3af;
}

@media (max-width: 768px) {
    .header-search {
        display: none;
    }
    .profile-name {
        display: none;
    }
}
</style>

<script>
function toggleDropdown(id) {
    const dropdown = document.getElementById(id + '-dropdown');
    const allDropdowns = document.querySelectorAll('.dropdown-menu');
    
    allDropdowns.forEach(d => {
        if (d !== dropdown) d.classList.remove('show');
    });
    
    dropdown.classList.toggle('show');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.header-action-item')) {
        document.querySelectorAll('.dropdown-menu').forEach(d => d.classList.remove('show'));
    }
});
</script>
