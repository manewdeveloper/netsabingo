<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit();
}

// Get current user data
$currentUser = getCurrentUser();

// Date range filtering
$date_range = $_GET['date_range'] ?? '7days';
$custom_start = $_GET['start_date'] ?? null;
$custom_end = $_GET['end_date'] ?? null;

// Calculate date range
switch ($date_range) {
    case 'today':
        $start_date = date('Y-m-d 00:00:00');
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '7days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '30days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case '90days':
        $start_date = date('Y-m-d 00:00:00', strtotime('-90 days'));
        $end_date = date('Y-m-d 23:59:59');
        break;
    case 'custom':
        $start_date = $custom_start ? date('Y-m-d 00:00:00', strtotime($custom_start)) : date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = $custom_end ? date('Y-m-d 23:59:59', strtotime($custom_end)) : date('Y-m-d 23:59:59');
        break;
    default:
        $start_date = date('Y-m-d 00:00:00', strtotime('-7 days'));
        $end_date = date('Y-m-d 23:59:59');
}

// Get overall statistics
$stats = [];
$conn = getConnection();

try {
    // Total users
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['new_users'] = $result->fetch_assoc()['total'];
    
    // Total games played
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM game_rounds WHERE created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['games_played'] = $result->fetch_assoc()['total'];
    
    // Total revenue
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'purchase_card' AND status = 'completed' AND created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['revenue'] = $result->fetch_assoc()['total'];
    
    // Total winners
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.user_id) as total FROM cards c JOIN game_rounds gr ON c.round_id = gr.id WHERE c.is_winner = 1 AND gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['winners'] = $result->fetch_assoc()['total'];
    
    // Active users
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT gp.user_id) as total FROM game_players gp JOIN game_rounds gr ON gp.round_id = gr.id WHERE gr.created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['active_users'] = $result->fetch_assoc()['total'];
    
    // Total transactions
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['transactions'] = $result->fetch_assoc()['total'];
    
    // Total prizes paid
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'prize' AND status = 'completed' AND created_at BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['prizes_paid'] = $result->fetch_assoc()['total'];
    
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Log admin activity
if (function_exists('logAdminActivity')) {
    logAdminActivity($currentUser['id'], 'viewed_analytics', 'Viewed analytics dashboard', $_SERVER['REMOTE_ADDR']);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Analytics Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Simple Analytics Test</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">New Users</h5>
                        <h3 class="text-primary"><?php echo number_format($stats['new_users'] ?? 0); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Games Played</h5>
                        <h3 class="text-success"><?php echo number_format($stats['games_played'] ?? 0); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Revenue</h5>
                        <h3 class="text-warning">ETB <?php echo number_format($stats['revenue'] ?? 0, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Winners</h5>
                        <h3 class="text-info"><?php echo number_format($stats['winners'] ?? 0); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Active Users</h5>
                        <h3 class="text-primary"><?php echo number_format($stats['active_users'] ?? 0); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Transactions</h5>
                        <h3 class="text-success"><?php echo number_format($stats['transactions'] ?? 0); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Prizes Paid</h5>
                        <h3 class="text-danger">ETB <?php echo number_format($stats['prizes_paid'] ?? 0, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Net Profit</h5>
                        <h3 class="text-info">ETB <?php echo number_format(($stats['revenue'] ?? 0) - ($stats['prizes_paid'] ?? 0), 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
