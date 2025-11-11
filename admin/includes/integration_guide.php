<?php
/**
 * NetSA Bingo Admin - Complete Integration Guide
 * 
 * This file demonstrates how to integrate all database functions
 * with SweetAlert dialogs for a complete admin interface.
 */

// Include the necessary files
require_once __DIR__ . '/../includes/sweetalert_functions.php';

/**
 * Example: Complete Games Management Page Integration
 */
function renderGamesManagementPage() {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Games Management - NetSA Bingo Admin</title>
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <!-- SweetAlert2 -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    </head>
    <body>
        <div class="container-fluid py-4">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-gamepad me-2"></i>Games Management</h2>
                <div class="btn-group">
                    <button class="btn btn-success" onclick="createGame()">
                        <i class="fas fa-plus me-1"></i> Create Game
                    </button>
                    <button class="btn btn-info" onclick="exportData('games', getFilters())">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Games</h5>
                            <h3 id="totalGames"><?php echo getGameStatistics()['total_games'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Active Games</h5>
                            <h3 id="activeGames"><?php echo getGameStatistics()['active_games'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Completed Today</h5>
                            <h3 id="completedToday"><?php echo getGameStatistics()['completed_today'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Players</h5>
                            <h3 id="totalPlayers"><?php echo getGameStatistics()['total_players'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Search Games</label>
                            <input type="text" name="search" class="form-control" placeholder="Game name or creator..." value="<?php echo $_GET['search'] ?? ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="all" <?php echo ($_GET['status'] ?? 'all') === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="waiting" <?php echo ($_GET['status'] ?? '') === 'waiting' ? 'selected' : ''; ?>>Waiting</option>
                                <option value="playing" <?php echo ($_GET['status'] ?? '') === 'playing' ? 'selected' : ''; ?>>Playing</option>
                                <option value="paused" <?php echo ($_GET['status'] ?? '') === 'paused' ? 'selected' : ''; ?>>Paused</option>
                                <option value="none" <?php echo ($_GET['status'] ?? '') === 'none' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> Search
                                </button>
                                <a href="?" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i> Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Games Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                    </th>
                                    <th>ID</th>
                                    <th>Game Name</th>
                                    <th>Creator</th>
                                    <th>Status</th>
                                    <th>Players</th>
                                    <th>Ticket Price</th>
                                    <th>Created</th>
                                    <th width="150">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $page = intval($_GET['page'] ?? 1);
                                $limit = 20;
                                $status = $_GET['status'] ?? 'all';
                                $search = $_GET['search'] ?? '';
                                
                                $games = getAllGamesWithDetails($page, $limit, $status, $search);
                                
                                foreach ($games as $game):
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_items[]" value="<?php echo $game['id']; ?>">
                                    </td>
                                    <td>#<?php echo $game['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($game['name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($game['creator_name'] ?? 'System'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusColor($game['status']); ?>">
                                            <?php echo ucfirst($game['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $game['current_players']; ?> / <?php echo $game['max_players']; ?>
                                    </td>
                                    <td>ETB <?php echo number_format($game['ticket_price'], 2); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($game['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="editGame(<?php echo $game['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-info" onclick="viewGameDetails(<?php echo $game['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteGame(<?php echo $game['id']; ?>, '<?php echo htmlspecialchars($game['name']); ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bulk Actions -->
                    <div class="mt-3">
                        <div class="btn-group">
                            <button class="btn btn-outline-success" onclick="performBulkOperation('activate', 'games')">
                                <i class="fas fa-check me-1"></i> Activate Selected
                            </button>
                            <button class="btn btn-outline-warning" onclick="performBulkOperation('deactivate', 'games')">
                                <i class="fas fa-pause me-1"></i> Pause Selected
                            </button>
                            <button class="btn btn-outline-danger" onclick="performBulkOperation('delete', 'games')">
                                <i class="fas fa-trash me-1"></i> Delete Selected
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        
        <?php
        // Include all SweetAlert functions
        echo getGameCreateScript();
        echo getGameEditScript();
        echo getGameDeleteScript();
        echo getBulkOperationScript();
        echo getExportScript();
        echo getConfirmationScript();
        ?>

        <script>
        // Additional utility functions
        function getFilters() {
            return {
                status: document.querySelector('select[name="status"]').value,
                search: document.querySelector('input[name="search"]').value
            };
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('input[name="selected_items[]"]');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }

        function viewGameDetails(gameId) {
            window.open('game-details.php?id=' + gameId, '_blank', 'width=800,height=600');
        }

        function getStatusColor(status) {
            const colors = {
                'waiting': 'warning',
                'playing': 'success',
                'paused': 'info',
                'none': 'secondary'
            };
            return colors[status] || 'secondary';
        }

        // Auto-refresh statistics every 30 seconds
        setInterval(() => {
            fetch('ajax/get_statistics.php?type=games')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalGames').textContent = data.total_games;
                        document.getElementById('activeGames').textContent = data.active_games;
                        document.getElementById('completedToday').textContent = data.completed_today;
                        document.getElementById('totalPlayers').textContent = data.total_players;
                    }
                })
                .catch(error => console.error('Error updating statistics:', error));
        }, 30000);
        </script>
    </body>
    </html>
    <?php
}

/**
 * Example: Complete Users Management Page Integration
 */
function renderUsersManagementPage() {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Users Management - NetSA Bingo Admin</title>
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <!-- SweetAlert2 -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    </head>
    <body>
        <div class="container-fluid py-4">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users me-2"></i>Users Management</h2>
                <div class="btn-group">
                    <button class="btn btn-success" onclick="createUser()">
                        <i class="fas fa-user-plus me-1"></i> Create User
                    </button>
                    <button class="btn btn-info" onclick="exportData('users', getFilters())">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Users</h5>
                            <h3 id="totalUsers"><?php echo getUserStatistics()['total_users'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Active Today</h5>
                            <h3 id="activeToday"><?php echo getUserStatistics()['active_today'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">New This Week</h5>
                            <h3 id="newThisWeek"><?php echo getUserStatistics()['new_this_week'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Balance</h5>
                            <h3 id="totalBalance">ETB <?php echo number_format(getUserStatistics()['total_wallet_balance'] ?? 0, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                    </th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Wallet Balance</th>
                                    <th>Games Played</th>
                                    <th>Cards Owned</th>
                                    <th>Joined</th>
                                    <th width="200">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $page = intval($_GET['page'] ?? 1);
                                $limit = 20;
                                $role = $_GET['role'] ?? 'all';
                                $search = $_GET['search'] ?? '';
                                
                                $users = getAllUsersWithDetails($page, $limit, $role, $search);
                                
                                foreach ($users as $user):
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_items[]" value="<?php echo $user['id']; ?>">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                                <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                            </div>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getRoleColor($user['role']); ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-<?php echo $user['wallet_balance'] > 0 ? 'success' : 'muted'; ?>">
                                            ETB <?php echo number_format($user['wallet_balance'], 2); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $user['games_played']; ?></td>
                                    <td><?php echo $user['cards_owned']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-success" onclick="updateWallet(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', <?php echo $user['wallet_balance']; ?>)" title="Update Wallet">
                                                <i class="fas fa-wallet"></i>
                                            </button>
                                            <button class="btn btn-outline-info" onclick="viewUserDetails(<?php echo $user['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        
        <?php
        echo getUserCreateScript();
        echo getUserDeleteScript();
        echo getWalletUpdateScript();
        echo getBulkOperationScript();
        echo getExportScript();
        echo getConfirmationScript();
        ?>

        <script>
        function getRoleColor(role) {
            const colors = {
                'user': 'primary',
                'admin': 'success',
                'superadmin': 'danger'
            };
            return colors[role] || 'secondary';
        }

        function viewUserDetails(userId) {
            window.open('user-details.php?id=' + userId, '_blank', 'width=800,height=600');
        }

        function editUser(userId) {
            // Implementation for edit user dialog
            showInfo('Coming Soon', 'User editing functionality will be available soon.');
        }
        </script>
    </body>
    </html>
    <?php
}

/**
 * Helper function to get status color for badges
 */
function getStatusColor(string $status): string {
    $colors = [
        'waiting' => 'warning',
        'playing' => 'success',
        'paused' => 'info',
        'none' => 'secondary'
    ];
    return $colors[$status] ?? 'secondary';
}

/**
 * Helper function to get role color for badges
 */
function getRoleColor(string $role): string {
    $colors = [
        'user' => 'primary',
        'admin' => 'success',
        'superadmin' => 'danger'
    ];
    return $colors[$role] ?? 'secondary';
}

/**
 * Example: Complete Dashboard Integration
 */
function renderDashboard() {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Dashboard - NetSA Bingo</title>
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <!-- Chart.js -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </head>
    <body>
        <div class="container-fluid py-4">
            <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h2>
            
            <!-- Quick Stats -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo getGameStatistics()['total_games'] ?? 0; ?></h4>
                                    <p class="mb-0">Total Games</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-gamepad fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo getUserStatistics()['total_users'] ?? 0; ?></h4>
                                    <p class="mb-0">Total Users</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo getCardStatisticsEnhanced()['total_cards'] ?? 0; ?></h4>
                                    <p class="mb-0">Total Cards</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-ticket-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4>ETB <?php echo number_format(getUserStatistics()['total_wallet_balance'] ?? 0, 0); ?></h4>
                                    <p class="mb-0">Total Balance</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-wallet fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $activities = getActivityLog(1, 10);
                            foreach ($activities as $activity):
                            ?>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <span class="badge bg-<?php echo getActivityLevelColor($activity['level']); ?> me-2">
                                        <?php echo ucfirst($activity['level']); ?>
                                    </span>
                                    <?php echo htmlspecialchars($activity['message']); ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo timeago(strtotime($activity['created_at'])); ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-cog me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" onclick="createGame()">
                                    <i class="fas fa-plus me-2"></i>Create New Game
                                </button>
                                <button class="btn btn-success" onclick="createUser()">
                                    <i class="fas fa-user-plus me-2"></i>Create New User
                                </button>
                                <button class="btn btn-info" onclick="createTransaction()">
                                    <i class="fas fa-exchange-alt me-2"></i>Create Transaction
                                </button>
                                <button class="btn btn-warning" onclick="updateSystemSettings()">
                                    <i class="fas fa-cog me-2"></i>System Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        
        <?php
        echo getGameCreateScript();
        echo getUserCreateScript();
        echo getTransactionCreateScript();
        echo getSettingsUpdateScript();
        echo getConfirmationScript();
        ?>

        <script>
        function timeago(timestamp) {
            const seconds = Math.floor((Date.now() / 1000) - timestamp);
            
            let interval = Math.floor(seconds / 31536000);
            if (interval > 1) return interval + " years ago";
            
            interval = Math.floor(seconds / 2592000);
            if (interval > 1) return interval + " months ago";
            
            interval = Math.floor(seconds / 86400);
            if (interval > 1) return interval + " days ago";
            
            interval = Math.floor(seconds / 3600);
            if (interval > 1) return interval + " hours ago";
            
            interval = Math.floor(seconds / 60);
            if (interval > 1) return interval + " minutes ago";
            
            return "Just now";
        }

        function getActivityLevelColor(level) {
            const colors = {
                'info': 'info',
                'warning': 'warning',
                'error': 'danger'
            };
            return colors[level] || 'secondary';
        }
        </script>
    </body>
    </html>
    <?php
}
?>
