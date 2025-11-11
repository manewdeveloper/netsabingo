<?php
require_once __DIR__ . '/../../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'generate_daily_report':
                    $reportDate = $_POST['report_date'] ?? date('Y-m-d');
                    $reportData = generateDailyReport($reportDate);
                    echo json_encode(['success' => true, 'data' => $reportData]);
                    break;
                    
                case 'export_daily_report':
                    $reportDate = $_POST['report_date'] ?? date('Y-m-d');
                    $format = $_POST['format'] ?? 'csv';
                    
                    if ($format === 'csv') {
                        $csv = exportDailyReportToCSV($reportDate);
                        $filename = "daily_report_" . $reportDate . ".csv";
                        
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Cache-Control: no-cache, must-revalidate');
                        header('Expires: 0');
                        
                        echo $csv;
                        exit;
                    }
                    break;
                    
                case 'get_daily_chart_data':
                    $reportDate = $_POST['report_date'] ?? date('Y-m-d');
                    $chartData = getDailyChartData($reportDate);
                    echo json_encode(['success' => true, 'data' => $chartData]);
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

// Get today's report by default
$today = date('Y-m-d');
$dailyReport = generateDailyReport($today);
$chartData = getDailyChartData($today);

// Helper functions
function generateDailyReport(string $reportDate): array {
    $conn = getConnection();
    $report = [
        'date' => $reportDate,
        'summary' => [],
        'hourly_breakdown' => [],
        'games_summary' => [],
        'transactions_by_type' => [],
        'top_players' => [],
        'revenue_metrics' => []
    ];
    
    try {
        // Overall summary
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_transactions,
                SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as total_revenue,
                SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as total_payouts,
                SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as total_fees,
                SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
                COUNT(DISTINCT user_id) as active_users,
                COUNT(DISTINCT CASE WHEN type = 'purchase_card' THEN user_id END) as paying_users
            FROM transactions 
            WHERE DATE(created_at) = ?
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $report['summary'] = $result->fetch_assoc();
        
        // Hourly breakdown
        $stmt = $conn->prepare("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as transactions,
                SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
                SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
                SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
            FROM transactions 
            WHERE DATE(created_at) = ?
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['hourly_breakdown'][] = $row;
        }
        
        // Games summary
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_games,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_games,
                COUNT(CASE WHEN status = 'playing' THEN 1 END) as active_games,
                SUM(players_count) as total_players,
                AVG(players_count) as avg_players_per_game,
                SUM(jackpot_amount) as total_jackpots
            FROM games 
            WHERE DATE(created_at) = ?
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $report['games_summary'] = $result->fetch_assoc();
        
        // Transactions by type
        $stmt = $conn->prepare("
            SELECT 
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount,
                AVG(amount) as average_amount
            FROM transactions 
            WHERE DATE(created_at) = ?
            GROUP BY type
            ORDER BY total_amount DESC
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['transactions_by_type'][] = $row;
        }
        
        // Top players (by winnings)
        $stmt = $conn->prepare("
            SELECT 
                u.username,
                u.email,
                SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END) as total_winnings,
                COUNT(t.id) as transaction_count,
                SUM(CASE WHEN t.type = 'purchase_card' THEN t.amount ELSE 0 END) as total_spent
            FROM transactions t
            LEFT JOIN users u ON t.user_id = u.id
            WHERE DATE(t.created_at) = ?
            GROUP BY t.user_id, u.username, u.email
            HAVING total_winnings > 0
            ORDER BY total_winnings DESC
            LIMIT 10
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report['top_players'][] = $row;
        }
        
        // Revenue metrics
        $stmt = $conn->prepare("
            SELECT 
                SUM(CASE WHEN type = 'purchase_card' THEN amount ELSE 0 END) as card_sales,
                SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as deposits,
                SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fee_revenue,
                SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals,
                (SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) - 
                 SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END)) as net_revenue
            FROM transactions 
            WHERE DATE(created_at) = ?
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $report['revenue_metrics'] = $result->fetch_assoc();
        
    } catch (Exception $e) {
        error_log("Generate daily report error: " . $e->getMessage());
        throw $e;
    }
    
    return $report;
}

function getDailyChartData(string $reportDate): array {
    $conn = getConnection();
    $data = [
        'hourly_revenue' => [],
        'hourly_transactions' => [],
        'transaction_types' => []
    ];
    
    try {
        // Hourly revenue data
        $stmt = $conn->prepare("
            SELECT 
                HOUR(created_at) as hour,
                SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
                SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
                COUNT(*) as transactions
            FROM transactions 
            WHERE DATE(created_at) = ?
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data['hourly_revenue'][] = [
                'hour' => $row['hour'] . ':00',
                'revenue' => floatval($row['revenue']),
                'payouts' => floatval($row['payouts'])
            ];
            $data['hourly_transactions'][] = [
                'hour' => $row['hour'] . ':00',
                'count' => intval($row['transactions'])
            ];
        }
        
        // Transaction types for pie chart
        $stmt = $conn->prepare("
            SELECT 
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount
            FROM transactions 
            WHERE DATE(created_at) = ?
            GROUP BY type
            ORDER BY total_amount DESC
        ");
        $stmt->bind_param("s", $reportDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data['transaction_types'][] = [
                'type' => ucfirst($row['type']),
                'amount' => floatval($row['total_amount'])
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get daily chart data error: " . $e->getMessage());
    }
    
    return $data;
}

function exportDailyReportToCSV(string $reportDate): string {
    $conn = getConnection();
    $csv = "";
    
    try {
        $report = generateDailyReport($reportDate);
        
        // Header
        $csv .= "DAILY REPORT - {$reportDate}\n\n";
        
        // Summary
        $csv .= "SUMMARY\n";
        $csv .= "Total Transactions,{$report['summary']['total_transactions']}\n";
        $csv .= "Total Revenue," . formatCurrency($report['summary']['total_revenue']) . "\n";
        $csv .= "Total Payouts," . formatCurrency($report['summary']['total_payouts']) . "\n";
        $csv .= "Total Fees," . formatCurrency($report['summary']['total_fees']) . "\n";
        $csv .= "Total Withdrawals," . formatCurrency($report['summary']['total_withdrawals']) . "\n";
        $csv .= "Active Users,{$report['summary']['active_users']}\n";
        $csv .= "Paying Users,{$report['summary']['paying_users']}\n\n";
        
        // Hourly breakdown
        $csv .= "HOURLY BREAKDOWN\n";
        $csv .= "Hour,Transactions,Revenue,Payouts,Fees\n";
        foreach ($report['hourly_breakdown'] as $hour) {
            $csv .= "{$hour['hour']}:00,{$hour['transactions']}," . 
                    formatCurrency($hour['revenue']) . "," . 
                    formatCurrency($hour['payouts']) . "," . 
                    formatCurrency($hour['fees']) . "\n";
        }
        
        $csv .= "\nTRANSACTION TYPES\n";
        $csv .= "Type,Count,Total Amount,Average Amount\n";
        foreach ($report['transactions_by_type'] as $type) {
            $csv .= "{$type['type']},{$type['count']}," . 
                    formatCurrency($type['total_amount']) . "," . 
                    formatCurrency($type['average_amount']) . "\n";
        }
        
        $csv .= "\nTOP PLAYERS\n";
        $csv .= "Username,Email,Total Winnings,Transactions,Total Spent\n";
        foreach ($report['top_players'] as $player) {
            $csv .= "\"{$player['username']}\",\"{$player['email']}\"," . 
                    formatCurrency($player['total_winnings']) . ",{$player['transaction_count']}," . 
                    formatCurrency($player['total_spent']) . "\n";
        }
        
    } catch (Exception $e) {
        error_log("Export daily report error: " . $e->getMessage());
    }
    
    return $csv;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Report - NetSA Bingo Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            width: 250px;
            height: calc(100vh - 70px);
            background: white;
            border-right: 1px solid #e5e7eb;
            overflow-y: auto;
            z-index: 1000;
        }

        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        .stat-card.info { border-left-color: var(--info-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }

        .report-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .table {
            margin: 0;
        }

        .table th {
            background: var(--light-color);
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid #e5e7eb;
        }

        .date-selector {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .btn-export {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-export:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .revenue-positive { color: var(--success-color); font-weight: 600; }
        .revenue-negative { color: var(--danger-color); font-weight: 600; }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .hour-badge {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Daily Report</h1>
                    <p class="text-muted">Comprehensive daily business metrics and analytics</p>
                </div>
                <div class="btn-group">
                    <button class="btn btn-export" onclick="exportDailyReport('csv')">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button class="btn btn-primary" onclick="generateDailyReport()">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                </div>
            </div>

            <!-- Date Selector -->
            <div class="date-selector">
                <form id="dailyReportForm" class="row g-3">
                    <div class="col-md-4">
                        <label for="reportDate" class="form-label">Report Date</label>
                        <input type="date" class="form-control" id="reportDate" name="report_date" 
                               value="<?php echo $today; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-calendar-day"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-md-2 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($dailyReport['summary']['total_transactions'] ?? 0); ?></div>
                        <div class="stat-label">Transactions</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo formatCurrency($dailyReport['summary']['total_revenue'] ?? 0); ?></div>
                        <div class="stat-label">Revenue</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card danger">
                        <div class="stat-value"><?php echo formatCurrency($dailyReport['summary']['total_payouts'] ?? 0); ?></div>
                        <div class="stat-label">Payouts</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card info">
                        <div class="stat-value"><?php echo formatCurrency($dailyReport['summary']['total_fees'] ?? 0); ?></div>
                        <div class="stat-label">Fees</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card warning">
                        <div class="stat-value"><?php echo number_format($dailyReport['summary']['active_users'] ?? 0); ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($dailyReport['summary']['paying_users'] ?? 0); ?></div>
                        <div class="stat-label">Paying Users</div>
                    </div>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Generating daily report...</p>
            </div>

            <!-- Report Content -->
            <div id="reportContent">
                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="report-card">
                            <h5 class="mb-3">Hourly Revenue Trend</h5>
                            <div class="chart-container">
                                <canvas id="hourlyRevenueChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="report-card">
                            <h5 class="mb-3">Transaction Types</h5>
                            <div class="chart-container">
                                <canvas id="transactionTypesChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hourly Breakdown -->
                <div class="report-card">
                    <h5 class="mb-3">Hourly Breakdown</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Hour</th>
                                    <th>Transactions</th>
                                    <th>Revenue</th>
                                    <th>Payouts</th>
                                    <th>Fees</th>
                                    <th>Net Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dailyReport['hourly_breakdown'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No data available for this date</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dailyReport['hourly_breakdown'] as $hour): ?>
                                        <tr>
                                            <td><span class="hour-badge"><?php echo $hour['hour']; ?>:00</span></td>
                                            <td><?php echo number_format($hour['transactions']); ?></td>
                                            <td class="revenue-positive"><?php echo formatCurrency($hour['revenue']); ?></td>
                                            <td class="revenue-negative"><?php echo formatCurrency($hour['payouts']); ?></td>
                                            <td><?php echo formatCurrency($hour['fees']); ?></td>
                                            <td class="<?php echo ($hour['revenue'] - $hour['payouts']) >= 0 ? 'revenue-positive' : 'revenue-negative'; ?>">
                                                <?php echo formatCurrency($hour['revenue'] - $hour['payouts']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Games Summary -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Games Summary</h5>
                            <div class="row">
                                <div class="col-6">
                                    <p><strong>Total Games:</strong> <?php echo number_format($dailyReport['games_summary']['total_games'] ?? 0); ?></p>
                                    <p><strong>Completed Games:</strong> <?php echo number_format($dailyReport['games_summary']['completed_games'] ?? 0); ?></p>
                                    <p><strong>Active Games:</strong> <?php echo number_format($dailyReport['games_summary']['active_games'] ?? 0); ?></p>
                                </div>
                                <div class="col-6">
                                    <p><strong>Total Players:</strong> <?php echo number_format($dailyReport['games_summary']['total_players'] ?? 0); ?></p>
                                    <p><strong>Avg Players/Game:</strong> <?php echo round($dailyReport['games_summary']['avg_players_per_game'] ?? 0, 1); ?></p>
                                    <p><strong>Total Jackpots:</strong> <?php echo formatCurrency($dailyReport['games_summary']['total_jackpots'] ?? 0); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Revenue Metrics</h5>
                            <div class="row">
                                <div class="col-6">
                                    <p><strong>Card Sales:</strong> <?php echo formatCurrency($dailyReport['revenue_metrics']['card_sales'] ?? 0); ?></p>
                                    <p><strong>Deposits:</strong> <?php echo formatCurrency($dailyReport['revenue_metrics']['deposits'] ?? 0); ?></p>
                                    <p><strong>Fee Revenue:</strong> <?php echo formatCurrency($dailyReport['revenue_metrics']['fee_revenue'] ?? 0); ?></p>
                                </div>
                                <div class="col-6">
                                    <p><strong>Withdrawals:</strong> <?php echo formatCurrency($dailyReport['revenue_metrics']['withdrawals'] ?? 0); ?></p>
                                    <p><strong>Net Revenue:</strong> <span class="<?php echo ($dailyReport['revenue_metrics']['net_revenue'] ?? 0) >= 0 ? 'revenue-positive' : 'revenue-negative'; ?>"><?php echo formatCurrency($dailyReport['revenue_metrics']['net_revenue'] ?? 0); ?></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Players -->
                <div class="report-card">
                    <h5 class="mb-3">Top Players (by Winnings)</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Total Winnings</th>
                                    <th>Transactions</th>
                                    <th>Total Spent</th>
                                    <th>Profit/Loss</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dailyReport['top_players'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No player winnings for this date</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dailyReport['top_players'] as $player): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($player['username']); ?></td>
                                            <td><?php echo htmlspecialchars($player['email']); ?></td>
                                            <td class="revenue-positive"><?php echo formatCurrency($player['total_winnings']); ?></td>
                                            <td><?php echo number_format($player['transaction_count']); ?></td>
                                            <td><?php echo formatCurrency($player['total_spent']); ?></td>
                                            <td class="<?php echo ($player['total_winnings'] - $player['total_spent']) >= 0 ? 'revenue-positive' : 'revenue-negative'; ?>">
                                                <?php echo formatCurrency($player['total_winnings'] - $player['total_spent']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let hourlyRevenueChart = null;
        let transactionTypesChart = null;

        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
            
            // Handle form submission
            document.getElementById('dailyReportForm').addEventListener('submit', function(e) {
                e.preventDefault();
                generateDailyReport();
            });
        });

        function initializeCharts() {
            const chartData = <?php echo json_encode($chartData); ?>;
            
            // Hourly Revenue Chart
            const ctx1 = document.getElementById('hourlyRevenueChart').getContext('2d');
            hourlyRevenueChart = new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: chartData.hourly_revenue.map(d => d.hour),
                    datasets: [
                        {
                            label: 'Revenue',
                            data: chartData.hourly_revenue.map(d => d.revenue),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4
                        },
                        {
                            label: 'Payouts',
                            data: chartData.hourly_revenue.map(d => d.payouts),
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + formatCurrency(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatCurrency(value);
                                }
                            }
                        }
                    }
                }
            });

            // Transaction Types Chart
            const ctx2 = document.getElementById('transactionTypesChart').getContext('2d');
            transactionTypesChart = new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: chartData.transaction_types.map(d => d.type),
                    datasets: [{
                        data: chartData.transaction_types.map(d => d.amount),
                        backgroundColor: [
                            '#6366f1',
                            '#8b5cf6',
                            '#10b981',
                            '#ef4444',
                            '#f59e0b',
                            '#3b82f6'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + formatCurrency(context.parsed);
                                }
                            }
                        }
                    }
                }
            });
        }

        function generateDailyReport() {
            const reportDate = document.getElementById('reportDate').value;
            
            // Show loading spinner
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('reportContent').style.display = 'none';

            fetch('daily-report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_daily_report&report_date=${reportDate}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateReportDisplay(data.data);
                    updateCharts(data.data);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to generate daily report', 'error');
            })
            .finally(() => {
                // Hide loading spinner
                document.getElementById('loadingSpinner').style.display = 'none';
                document.getElementById('reportContent').style.display = 'block';
            });
        }

        function updateReportDisplay(data) {
            // Update summary cards
            location.reload(); // Simple approach - reload page with new data
        }

        function updateCharts(data) {
            // Update hourly revenue chart
            const hourlyData = data.hourly_breakdown || [];
            hourlyRevenueChart.data.labels = hourlyData.map(d => d.hour + ':00');
            hourlyRevenueChart.data.datasets[0].data = hourlyData.map(d => d.revenue);
            hourlyRevenueChart.data.datasets[1].data = hourlyData.map(d => d.payouts);
            hourlyRevenueChart.update();

            // Update transaction types chart
            const transactionData = data.transactions_by_type || [];
            transactionTypesChart.data.labels = transactionData.map(d => d.type);
            transactionTypesChart.data.datasets[0].data = transactionData.map(d => d.total_amount);
            transactionTypesChart.update();
        }

        function exportDailyReport(format) {
            const reportDate = document.getElementById('reportDate').value;
            
            Swal.fire({
                title: 'Export Daily Report',
                text: `Do you want to export the daily report for ${reportDate}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, export!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('daily-report.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=export_daily_report&report_date=${reportDate}&format=${format}`
                    })
                    .then(response => {
                        if (response.ok) {
                            return response.blob();
                        }
                        throw new Error('Export failed');
                    })
                    .then(blob => {
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `daily_report_${reportDate}.${format}`;
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        Swal.fire('Success!', 'Daily report exported successfully', 'success');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to export daily report', 'error');
                    });
                }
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
        const sidebarToggle = document.getElementById('sidebarToggle');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
    </script>
</body>
</html>
