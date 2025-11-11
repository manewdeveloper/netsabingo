<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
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
                case 'generate_report':
                    $reportType = $_POST['report_type'] ?? 'daily';
                    $startDate = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                    $endDate = $_POST['end_date'] ?? date('Y-m-d');
                    
                    $reportData = generateFinancialReport($reportType, $startDate, $endDate);
                    echo json_encode(['success' => true, 'data' => $reportData]);
                    break;
                    
                case 'export_report':
                    $reportType = $_POST['report_type'] ?? 'daily';
                    $startDate = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                    $endDate = $_POST['end_date'] ?? date('Y-m-d');
                    $format = $_POST['format'] ?? 'csv';
                    
                    if ($format === 'csv') {
                        $csv = exportFinancialReportToCSV($reportType, $startDate, $endDate);
                        $filename = "financial_report_{$reportType}_" . date('Y-m-d_H-i-s') . '.csv';
                        
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Cache-Control: no-cache, must-revalidate');
                        header('Expires: 0');
                        
                        echo $csv;
                        exit;
                    } elseif ($format === 'pdf') {
                        // PDF export would require a library like TCPDF or FPDF
                        echo json_encode(['success' => false, 'message' => 'PDF export not implemented yet']);
                    }
                    break;
                    
                case 'get_revenue_chart':
                    $period = $_POST['period'] ?? '30';
                    $chartData = getRevenueChartData($period);
                    echo json_encode(['success' => true, 'data' => $chartData]);
                    break;
                    
                case 'get_transaction_summary':
                    $startDate = $_POST['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                    $endDate = $_POST['end_date'] ?? date('Y-m-d');
                    $summary = getTransactionSummary($startDate, $endDate);
                    echo json_encode(['success' => true, 'data' => $summary]);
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

// Get default report data
$defaultReport = generateFinancialReport('daily', date('Y-m-d', strtotime('-30 days')), date('Y-m-d'));
$revenueChartData = getRevenueChartData('30');

// Helper functions
function generateFinancialReport(string $reportType, string $startDate, string $endDate): array {
    $conn = getConnection();
    $report = [];
    
    try {
        switch ($reportType) {
            case 'daily':
                $report = generateDailyReport($conn, $startDate, $endDate);
                break;
            case 'weekly':
                $report = generateWeeklyReport($conn, $startDate, $endDate);
                break;
            case 'monthly':
                $report = generateMonthlyReport($conn, $startDate, $endDate);
                break;
            case 'yearly':
                $report = generateYearlyReport($conn, $startDate, $endDate);
                break;
            default:
                throw new Exception('Invalid report type');
        }
        
    } catch (Exception $e) {
        error_log("Generate financial report error: " . $e->getMessage());
        throw $e;
    }
    
    return $report;
}

function generateDailyReport($conn, string $startDate, string $endDate): array {
    $report = [
        'summary' => [],
        'daily_breakdown' => [],
        'transaction_types' => [],
        'top_earners' => [],
        'fee_revenue' => []
    ];
    
    // Summary
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as total_payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as total_fees,
            SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
            COUNT(DISTINCT user_id) as active_users
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    $report['summary'] = $result->fetch_assoc();
    
    // Daily breakdown
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['daily_breakdown'][] = $row;
    }
    
    // Transaction types
    $stmt = $conn->prepare("
        SELECT 
            type,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY type
        ORDER BY total_amount DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['transaction_types'][] = $row;
    }
    
    // Top earners
    $stmt = $conn->prepare("
        SELECT 
            u.username,
            SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END) as total_winnings,
            COUNT(*) as transaction_count
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.created_at BETWEEN ? AND ? AND t.type = 'prize'
        GROUP BY t.user_id, u.username
        ORDER BY total_winnings DESC
        LIMIT 10
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['top_earners'][] = $row;
    }
    
    // Fee revenue breakdown
    $stmt = $conn->prepare("
        SELECT 
            fd.name as fee_name,
            SUM(fl.amount) as total_fee_amount,
            COUNT(fl.id) as usage_count
        FROM fee_ledger fl
        LEFT JOIN fee_definitions fd ON fl.fee_id = fd.id
        WHERE fl.created_at BETWEEN ? AND ?
        GROUP BY fl.fee_id, fd.name
        ORDER BY total_fee_amount DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['fee_revenue'][] = $row;
    }
    
    return $report;
}

function generateWeeklyReport($conn, string $startDate, string $endDate): array {
    $report = [
        'summary' => [],
        'weekly_breakdown' => [],
        'transaction_types' => [],
        'top_earners' => [],
        'fee_revenue' => []
    ];
    
    // Summary
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as total_payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as total_fees,
            COUNT(DISTINCT user_id) as active_users
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    $report['summary'] = $result->fetch_assoc();
    
    // Weekly breakdown
    $stmt = $conn->prepare("
        SELECT 
            YEARWEEK(created_at) as week,
            MIN(DATE(created_at)) as week_start,
            MAX(DATE(created_at)) as week_end,
            COUNT(*) as transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY YEARWEEK(created_at)
        ORDER BY week DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['weekly_breakdown'][] = $row;
    }
    
    // Other sections similar to daily report
    $report['transaction_types'] = getTransactionTypesByPeriod($conn, $startDate, $endDate);
    $report['top_earners'] = getTopEarnersByPeriod($conn, $startDate, $endDate);
    $report['fee_revenue'] = getFeeRevenueByPeriod($conn, $startDate, $endDate);
    
    return $report;
}

function generateMonthlyReport($conn, string $startDate, string $endDate): array {
    $report = [
        'summary' => [],
        'monthly_breakdown' => [],
        'transaction_types' => [],
        'top_earners' => [],
        'fee_revenue' => []
    ];
    
    // Summary
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as total_payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as total_fees,
            COUNT(DISTINCT user_id) as active_users
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    $report['summary'] = $result->fetch_assoc();
    
    // Monthly breakdown
    $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            DATE_FORMAT(created_at, '%M %Y') as month_name,
            COUNT(*) as transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['monthly_breakdown'][] = $row;
    }
    
    // Other sections
    $report['transaction_types'] = getTransactionTypesByPeriod($conn, $startDate, $endDate);
    $report['top_earners'] = getTopEarnersByPeriod($conn, $startDate, $endDate);
    $report['fee_revenue'] = getFeeRevenueByPeriod($conn, $startDate, $endDate);
    
    return $report;
}

function generateYearlyReport($conn, string $startDate, string $endDate): array {
    $report = [
        'summary' => [],
        'yearly_breakdown' => [],
        'transaction_types' => [],
        'top_earners' => [],
        'fee_revenue' => []
    ];
    
    // Summary
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as total_payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as total_fees,
            COUNT(DISTINCT user_id) as active_users
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    $report['summary'] = $result->fetch_assoc();
    
    // Yearly breakdown
    $stmt = $conn->prepare("
        SELECT 
            YEAR(created_at) as year,
            COUNT(*) as transactions,
            SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
            SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
            SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY YEAR(created_at)
        ORDER BY year DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $report['yearly_breakdown'][] = $row;
    }
    
    // Other sections
    $report['transaction_types'] = getTransactionTypesByPeriod($conn, $startDate, $endDate);
    $report['top_earners'] = getTopEarnersByPeriod($conn, $startDate, $endDate);
    $report['fee_revenue'] = getFeeRevenueByPeriod($conn, $startDate, $endDate);
    
    return $report;
}

function getTransactionTypesByPeriod($conn, string $startDate, string $endDate): array {
    $stmt = $conn->prepare("
        SELECT 
            type,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM transactions 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY type
        ORDER BY total_amount DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    $types = [];
    while ($row = $result->fetch_assoc()) {
        $types[] = $row;
    }
    
    return $types;
}

function getTopEarnersByPeriod($conn, string $startDate, string $endDate): array {
    $stmt = $conn->prepare("
        SELECT 
            u.username,
            SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END) as total_winnings,
            COUNT(*) as transaction_count
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.created_at BETWEEN ? AND ? AND t.type = 'prize'
        GROUP BY t.user_id, u.username
        ORDER BY total_winnings DESC
        LIMIT 10
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    $earners = [];
    while ($row = $result->fetch_assoc()) {
        $earners[] = $row;
    }
    
    return $earners;
}

function getFeeRevenueByPeriod($conn, string $startDate, string $endDate): array {
    $stmt = $conn->prepare("
        SELECT 
            fd.name as fee_name,
            SUM(fl.amount) as total_fee_amount,
            COUNT(fl.id) as usage_count
        FROM fee_ledger fl
        LEFT JOIN fee_definitions fd ON fl.fee_id = fd.id
        WHERE fl.created_at BETWEEN ? AND ?
        GROUP BY fl.fee_id, fd.name
        ORDER BY total_fee_amount DESC
    ");
    $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
    $stmt->execute();
    $result = $stmt->get_result();
    
    $fees = [];
    while ($row = $result->fetch_assoc()) {
        $fees[] = $row;
    }
    
    return $fees;
}

function getRevenueChartData(string $period): array {
    $conn = getConnection();
    $data = [];
    
    try {
        $sql = "
            SELECT 
                DATE(created_at) as date,
                SUM(CASE WHEN type IN ('deposit', 'purchase_card') THEN amount ELSE 0 END) as revenue,
                SUM(CASE WHEN type = 'prize' THEN amount ELSE 0 END) as payouts,
                SUM(CASE WHEN type = 'fee' THEN amount ELSE 0 END) as fees
            FROM transactions 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'date' => $row['date'],
                'revenue' => floatval($row['revenue']),
                'payouts' => floatval($row['payouts']),
                'fees' => floatval($row['fees'])
            ];
        }
        
    } catch (Exception $e) {
        error_log("Get revenue chart data error: " . $e->getMessage());
    }
    
    return $data;
}

function getTransactionSummary(string $startDate, string $endDate): array {
    $conn = getConnection();
    $summary = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount,
                AVG(amount) as average_amount,
                MIN(amount) as min_amount,
                MAX(amount) as max_amount
            FROM transactions 
            WHERE created_at BETWEEN ? AND ?
            GROUP BY type
            ORDER BY total_amount DESC
        ");
        $stmt->bind_param("ss", $startDate, $endDate . ' 23:59:59');
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $summary[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get transaction summary error: " . $e->getMessage());
    }
    
    return $summary;
}

function exportFinancialReportToCSV(string $reportType, string $startDate, string $endDate): string {
    $conn = getConnection();
    $csv = "";
    
    try {
        $report = generateFinancialReport($reportType, $startDate, $endDate);
        
        // Summary section
        $csv .= "FINANCIAL REPORT SUMMARY\n";
        $csv .= "Report Type: " . strtoupper($reportType) . "\n";
        $csv .= "Period: {$startDate} to {$endDate}\n\n";
        
        $csv .= "Total Transactions," . $report['summary']['total_transactions'] . "\n";
        $csv .= "Total Revenue," . formatCurrency($report['summary']['total_revenue']) . "\n";
        $csv .= "Total Payouts," . formatCurrency($report['summary']['total_payouts']) . "\n";
        $csv .= "Total Fees," . formatCurrency($report['summary']['total_fees']) . "\n";
        $csv .= "Active Users," . $report['summary']['active_users'] . "\n\n";
        
        // Transaction types
        $csv .= "TRANSACTION TYPES\n";
        $csv .= "Type,Count,Total Amount\n";
        foreach ($report['transaction_types'] as $type) {
            $csv .= "{$type['type']},{$type['count']}," . formatCurrency($type['total_amount']) . "\n";
        }
        
        $csv .= "\nTOP EARNERS\n";
        $csv .= "Username,Total Winnings,Transaction Count\n";
        foreach ($report['top_earners'] as $earner) {
            $csv .= "{$earner['username']}," . formatCurrency($earner['total_winnings']) . ",{$earner['transaction_count']}\n";
        }
        
    } catch (Exception $e) {
        error_log("Export financial report error: " . $e->getMessage());
    }
    
    return $csv;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - NetSA Bingo Admin</title>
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

        .report-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .chart-container {
            position: relative;
            height: 400px;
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

        .filter-form {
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

        .loading-spinner .spinner-border {
            width: 3rem;
            height: 3rem;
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
    <?php include __DIR__ . '/includes/header.php'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Financial Reports</h1>
                    <p class="text-muted">Comprehensive financial analytics and reporting</p>
                </div>
                <div class="btn-group">
                    <button class="btn btn-export" onclick="exportReport('csv')">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button class="btn btn-primary" onclick="generateReport()">
                        <i class="fas fa-sync"></i> Refresh Report
                    </button>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="filter-form">
                <form id="reportFilterForm" class="row g-3">
                    <div class="col-md-3">
                        <label for="reportType" class="form-label">Report Type</label>
                        <select class="form-select" id="reportType" name="report_type">
                            <option value="daily">Daily Report</option>
                            <option value="weekly">Weekly Report</option>
                            <option value="monthly">Monthly Report</option>
                            <option value="yearly">Yearly Report</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="startDate" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="startDate" name="start_date" 
                               value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="endDate" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="endDate" name="end_date" 
                               value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($defaultReport['summary']['total_transactions'] ?? 0); ?></div>
                        <div class="stat-label">Total Transactions</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card success">
                        <div class="stat-value"><?php echo formatCurrency($defaultReport['summary']['total_revenue'] ?? 0); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card danger">
                        <div class="stat-value"><?php echo formatCurrency($defaultReport['summary']['total_payouts'] ?? 0); ?></div>
                        <div class="stat-label">Total Payouts</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card info">
                        <div class="stat-value"><?php echo formatCurrency($defaultReport['summary']['total_fees'] ?? 0); ?></div>
                        <div class="stat-label">Total Fees</div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="report-card">
                <div class="report-header">
                    <h5 class="mb-0">Revenue Trends</h5>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" onclick="updateChart('7')">7 Days</button>
                        <button type="button" class="btn btn-outline-primary active" onclick="updateChart('30')">30 Days</button>
                        <button type="button" class="btn btn-outline-primary" onclick="updateChart('90')">90 Days</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Report Content -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Generating report...</p>
            </div>

            <div id="reportContent">
                <!-- Daily Breakdown -->
                <div class="report-card">
                    <h5 class="mb-3">Daily Breakdown</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transactions</th>
                                    <th>Revenue</th>
                                    <th>Payouts</th>
                                    <th>Fees</th>
                                    <th>Net Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($defaultReport['daily_breakdown'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">No data available</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($defaultReport['daily_breakdown'] as $day): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($day['date'])); ?></td>
                                            <td><?php echo number_format($day['transactions']); ?></td>
                                            <td class="revenue-positive"><?php echo formatCurrency($day['revenue']); ?></td>
                                            <td class="revenue-negative"><?php echo formatCurrency($day['payouts']); ?></td>
                                            <td><?php echo formatCurrency($day['fees']); ?></td>
                                            <td class="<?php echo ($day['revenue'] - $day['payouts']) >= 0 ? 'revenue-positive' : 'revenue-negative'; ?>">
                                                <?php echo formatCurrency($day['revenue'] - $day['payouts']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Transaction Types -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Transaction Types</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Count</th>
                                            <th>Total Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($defaultReport['transaction_types'])): ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-4 text-muted">No data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($defaultReport['transaction_types'] as $type): ?>
                                                <tr>
                                                    <td><?php echo ucfirst($type['type']); ?></td>
                                                    <td><?php echo number_format($type['count']); ?></td>
                                                    <td><?php echo formatCurrency($type['total_amount']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="report-card">
                            <h5 class="mb-3">Top Earners</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Total Winnings</th>
                                            <th>Transactions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($defaultReport['top_earners'])): ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-4 text-muted">No data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($defaultReport['top_earners'] as $earner): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($earner['username']); ?></td>
                                                    <td class="revenue-positive"><?php echo formatCurrency($earner['total_winnings']); ?></td>
                                                    <td><?php echo number_format($earner['transaction_count']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Revenue -->
                <div class="report-card">
                    <h5 class="mb-3">Fee Revenue Breakdown</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Fee Name</th>
                                    <th>Total Amount</th>
                                    <th>Usage Count</th>
                                    <th>Average per Use</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($defaultReport['fee_revenue'])): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No data available</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($defaultReport['fee_revenue'] as $fee): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($fee['fee_name']); ?></td>
                                            <td><?php echo formatCurrency($fee['total_fee_amount']); ?></td>
                                            <td><?php echo number_format($fee['usage_count']); ?></td>
                                            <td><?php echo formatCurrency($fee['usage_count'] > 0 ? $fee['total_fee_amount'] / $fee['usage_count'] : 0); ?></td>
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
        let revenueChart = null;
        let currentReportData = null;

        document.addEventListener('DOMContentLoaded', function() {
            initializeChart();
            
            // Handle filter form submission
            document.getElementById('reportFilterForm').addEventListener('submit', function(e) {
                e.preventDefault();
                generateReport();
            });
        });

        function initializeChart() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            const chartData = <?php echo json_encode($revenueChartData); ?>;
            
            revenueChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.map(d => d.date),
                    datasets: [
                        {
                            label: 'Revenue',
                            data: chartData.map(d => d.revenue),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            tension: 0.4
                        },
                        {
                            label: 'Payouts',
                            data: chartData.map(d => d.payouts),
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                            tension: 0.4
                        },
                        {
                            label: 'Fees',
                            data: chartData.map(d => d.fees),
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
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
        }

        function updateChart(period) {
            // Update button states
            document.querySelectorAll('.btn-group .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Fetch new chart data
            fetch('financial-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_revenue_chart&period=${period}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateChartData(data.data);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to update chart', 'error');
            });
        }

        function updateChartData(data) {
            revenueChart.data.labels = data.map(d => d.date);
            revenueChart.data.datasets[0].data = data.map(d => d.revenue);
            revenueChart.data.datasets[1].data = data.map(d => d.payouts);
            revenueChart.data.datasets[2].data = data.map(d => d.fees);
            revenueChart.update();
        }

        function generateReport() {
            const form = document.getElementById('reportFilterForm');
            const formData = new FormData(form);
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            // Show loading spinner
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('reportContent').style.display = 'none';

            fetch('financial-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_report&${urlEncodedData}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentReportData = data.data;
                    displayReport(data.data);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to generate report', 'error');
            })
            .finally(() => {
                // Hide loading spinner
                document.getElementById('loadingSpinner').style.display = 'none';
                document.getElementById('reportContent').style.display = 'block';
            });
        }

        function displayReport(data) {
            // Update summary cards
            updateSummaryCards(data.summary);
            
            // Update tables based on report type
            const reportType = document.getElementById('reportType').value;
            updateReportTables(data, reportType);
        }

        function updateSummaryCards(summary) {
            // This would update the summary cards with new data
            // For simplicity, we'll just reload the page
            location.reload();
        }

        function updateReportTables(data, reportType) {
            // Update the report tables based on the report type and data
            // This is a simplified version - in production, you'd update the DOM dynamically
            location.reload();
        }

        function exportReport(format) {
            const form = document.getElementById('reportFilterForm');
            const formData = new FormData(form);
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            Swal.fire({
                title: 'Export Report',
                text: `Do you want to export the report as ${format.toUpperCase()}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, export!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('financial-reports.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=export_report&${urlEncodedData}&format=${format}`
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
                        a.download = `financial_report_${format}_${new Date().toISOString().slice(0, 10)}.${format}`;
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        Swal.fire('Success!', 'Report exported successfully', 'success');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to export report', 'error');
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
