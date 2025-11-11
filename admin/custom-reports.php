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
                case 'generate_custom_report':
                    $reportConfig = json_decode($_POST['report_config'], true);
                    $reportData = generateCustomReport($reportConfig);
                    echo json_encode(['success' => true, 'data' => $reportData]);
                    break;
                    
                case 'save_report_template':
                    $templateName = trim($_POST['template_name'] ?? '');
                    $templateConfig = json_decode($_POST['template_config'], true);
                    
                    if (empty($templateName)) {
                        echo json_encode(['success' => false, 'message' => 'Template name is required']);
                        break;
                    }
                    
                    $templateId = saveReportTemplate($templateName, $templateConfig, $currentUser['id']);
                    if ($templateId) {
                        echo json_encode(['success' => true, 'message' => 'Template saved successfully', 'template_id' => $templateId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to save template']);
                    }
                    break;
                    
                case 'get_report_templates':
                    $templates = getReportTemplates();
                    echo json_encode(['success' => true, 'data' => $templates]);
                    break;
                    
                case 'load_template':
                    $templateId = intval($_POST['template_id'] ?? 0);
                    if ($templateId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
                        break;
                    }
                    
                    $template = getReportTemplateById($templateId);
                    if ($template) {
                        echo json_encode(['success' => true, 'data' => $template]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Template not found']);
                    }
                    break;
                    
                case 'delete_template':
                    $templateId = intval($_POST['template_id'] ?? 0);
                    if ($templateId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid template ID']);
                        break;
                    }
                    
                    if (deleteReportTemplate($templateId)) {
                        echo json_encode(['success' => true, 'message' => 'Template deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete template']);
                    }
                    break;
                    
                case 'export_custom_report':
                    $reportConfig = json_decode($_POST['report_config'], true);
                    $format = $_POST['format'] ?? 'csv';
                    
                    if ($format === 'csv') {
                        $csv = exportCustomReportToCSV($reportConfig);
                        $filename = "custom_report_" . date('Y-m-d_H-i-s') . ".csv";
                        
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="' . $filename . '"');
                        header('Cache-Control: no-cache, must-revalidate');
                        header('Expires: 0');
                        
                        echo $csv;
                        exit;
                    }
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

// Get available report templates
$reportTemplates = getReportTemplates();

// Helper functions
function generateCustomReport(array $config): array {
    $conn = getConnection();
    $report = [
        'config' => $config,
        'summary' => [],
        'data' => [],
        'charts' => []
    ];
    
    try {
        $startDate = $config['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $config['end_date'] ?? date('Y-m-d');
        $metrics = $config['metrics'] ?? [];
        $groupBy = $config['group_by'] ?? 'day';
        $filters = $config['filters'] ?? [];
        
        $sql = buildCustomReportSQL($config);
        $params = buildCustomReportParams($config);
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($params['types'], ...$params['values']);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        $report['data'] = $data;
        $report['summary'] = calculateReportSummary($data, $metrics);
        $report['charts'] = prepareChartData($data, $config);
        
    } catch (Exception $e) {
        error_log("Generate custom report error: " . $e->getMessage());
        throw $e;
    }
    
    return $report;
}

function buildCustomReportSQL(array $config): string {
    $startDate = $config['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $config['end_date'] ?? date('Y-m-d');
    $metrics = $config['metrics'] ?? [];
    $groupBy = $config['group_by'] ?? 'day';
    $filters = $config['filters'] ?? [];
    
    $sql = "SELECT ";
    
    // Group by clause
    switch ($groupBy) {
        case 'hour':
            $sql .= "DATE_FORMAT(t.created_at, '%Y-%m-%d %H:00:00') as period, ";
            break;
        case 'day':
            $sql .= "DATE(t.created_at) as period, ";
            break;
        case 'week':
            $sql .= "YEARWEEK(t.created_at) as period, ";
            break;
        case 'month':
            $sql .= "DATE_FORMAT(t.created_at, '%Y-%m') as period, ";
            break;
        default:
            $sql .= "DATE(t.created_at) as period, ";
    }
    
    // Metrics
    $selectClauses = [];
    foreach ($metrics as $metric) {
        switch ($metric) {
            case 'total_transactions':
                $selectClauses[] = "COUNT(*) as total_transactions";
                break;
            case 'total_revenue':
                $selectClauses[] = "SUM(CASE WHEN t.type IN ('deposit', 'purchase_card') THEN t.amount ELSE 0 END) as total_revenue";
                break;
            case 'total_payouts':
                $selectClauses[] = "SUM(CASE WHEN t.type = 'prize' THEN t.amount ELSE 0 END) as total_payouts";
                break;
            case 'total_fees':
                $selectClauses[] = "SUM(CASE WHEN t.type = 'fee' THEN t.amount ELSE 0 END) as total_fees";
                break;
            case 'unique_users':
                $selectClauses[] = "COUNT(DISTINCT t.user_id) as unique_users";
                break;
            case 'avg_transaction_amount':
                $selectClauses[] = "AVG(t.amount) as avg_transaction_amount";
                break;
            case 'total_games':
                $selectClauses[] = "COUNT(DISTINCT CASE WHEN t.type = 'purchase_card' THEN t.game_id END) as total_games";
                break;
        }
    }
    
    $sql .= implode(", ", $selectClauses);
    
    $sql .= " FROM transactions t WHERE DATE(t.created_at) BETWEEN ? AND ?";
    
    // Apply filters
    if (!empty($filters)) {
        foreach ($filters as $filter) {
            switch ($filter['type']) {
                case 'transaction_type':
                    $sql .= " AND t.type = ?";
                    break;
                case 'user_role':
                    $sql .= " AND EXISTS (SELECT 1 FROM users u WHERE u.id = t.user_id AND u.role = ?)";
                    break;
                case 'amount_range':
                    $sql .= " AND t.amount BETWEEN ? AND ?";
                    break;
                case 'currency':
                    $sql .= " AND t.currency = ?";
                    break;
            }
        }
    }
    
    // Group by
    $sql .= " GROUP BY period ORDER BY period DESC";
    
    return $sql;
}

function buildCustomReportParams(array $config): array {
    $startDate = $config['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $endDate = $config['end_date'] ?? date('Y-m-d');
    $filters = $config['filters'] ?? [];
    
    $params = [
        'types' => 'ss',
        'values' => [$startDate, $endDate . ' 23:59:59']
    ];
    
    foreach ($filters as $filter) {
        switch ($filter['type']) {
            case 'transaction_type':
                $params['types'] .= 's';
                $params['values'][] = $filter['value'];
                break;
            case 'user_role':
                $params['types'] .= 's';
                $params['values'][] = $filter['value'];
                break;
            case 'amount_range':
                $params['types'] .= 'dd';
                $params['values'][] = $filter['min'];
                $params['values'][] = $filter['max'];
                break;
            case 'currency':
                $params['types'] .= 's';
                $params['values'][] = $filter['value'];
                break;
        }
    }
    
    return $params;
}

function calculateReportSummary(array $data, array $metrics): array {
    $summary = [];
    
    foreach ($metrics as $metric) {
        $total = array_sum(array_column($data, $metric));
        $average = count($data) > 0 ? $total / count($data) : 0;
        $max = count($data) > 0 ? max(array_column($data, $metric)) : 0;
        $min = count($data) > 0 ? min(array_column($data, $metric)) : 0;
        
        $summary[$metric] = [
            'total' => $total,
            'average' => $average,
            'max' => $max,
            'min' => $min
        ];
    }
    
    return $summary;
}

function prepareChartData(array $data, array $config): array {
    $charts = [];
    $metrics = $config['metrics'] ?? [];
    
    foreach ($metrics as $metric) {
        $chartData = [
            'labels' => array_column($data, 'period'),
            'datasets' => [[
                'label' => ucwords(str_replace('_', ' ', $metric)),
                'data' => array_column($data, $metric),
                'borderColor' => getRandomColor(),
                'backgroundColor' => getRandomColor(0.1)
            ]]
        ];
        $charts[$metric] = $chartData;
    }
    
    return $charts;
}

function saveReportTemplate(string $name, array $config, int $createdBy): ?int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO report_templates (name, config, created_by, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $configJson = json_encode($config);
        $stmt->bind_param("ssi", $name, $configJson, $createdBy);
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Save report template error: " . $e->getMessage());
    }
    
    return null;
}

function getReportTemplates(): array {
    $conn = getConnection();
    $templates = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT rt.*, u.username as created_by_name
            FROM report_templates rt
            LEFT JOIN users u ON rt.created_by = u.id
            ORDER BY rt.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['config'] = json_decode($row['config'], true);
            $templates[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get report templates error: " . $e->getMessage());
    }
    
    return $templates;
}

function getReportTemplateById(int $templateId): ?array {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("
            SELECT rt.*, u.username as created_by_name
            FROM report_templates rt
            LEFT JOIN users u ON rt.created_by = u.id
            WHERE rt.id = ?
        ");
        $stmt->bind_param("i", $templateId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $row['config'] = json_decode($row['config'], true);
            return $row;
        }
        
    } catch (Exception $e) {
        error_log("Get report template by ID error: " . $e->getMessage());
    }
    
    return null;
}

function deleteReportTemplate(int $templateId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM report_templates WHERE id = ?");
        $stmt->bind_param("i", $templateId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete report template error: " . $e->getMessage());
        return false;
    }
}

function exportCustomReportToCSV(array $config): string {
    $csv = "";
    
    try {
        $report = generateCustomReport($config);
        
        // Header
        $csv .= "CUSTOM REPORT\n";
        $csv .= "Period: {$config['start_date']} to {$config['end_date']}\n";
        $csv .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        // Summary
        $csv .= "SUMMARY\n";
        foreach ($report['summary'] as $metric => $stats) {
            $metricName = ucwords(str_replace('_', ' ', $metric));
            $csv .= "{$metricName} - Total: {$stats['total']}, Average: " . round($stats['average'], 2) . 
                    ", Max: {$stats['max']}, Min: {$stats['min']}\n";
        }
        
        $csv .= "\nDATA\n";
        
        // Headers
        $headers = ['Period'];
        foreach ($config['metrics'] as $metric) {
            $headers[] = ucwords(str_replace('_', ' ', $metric));
        }
        $csv .= implode(",", $headers) . "\n";
        
        // Data rows
        foreach ($report['data'] as $row) {
            $values = [$row['period']];
            foreach ($config['metrics'] as $metric) {
                $values[] = $row[$metric] ?? 0;
            }
            $csv .= implode(",", $values) . "\n";
        }
        
    } catch (Exception $e) {
        error_log("Export custom report error: " . $e->getMessage());
    }
    
    return $csv;
}

function getRandomColor(float $alpha = 1.0): string {
    $colors = [
        'rgba(99, 102, 241, ' . $alpha . ')',   // Indigo
        'rgba(139, 92, 246, ' . $alpha . ')',   // Purple
        'rgba(16, 185, 129, ' . $alpha . ')',   // Green
        'rgba(239, 68, 68, ' . $alpha . ')',    // Red
        'rgba(245, 158, 11, ' . $alpha . ')',   // Yellow
        'rgba(59, 130, 246, ' . $alpha . ')',   // Blue
        'rgba(236, 72, 153, ' . $alpha . ')',   // Pink
        'rgba(34, 197, 94, ' . $alpha . ')',    // Emerald
    ];
    
    return $colors[array_rand($colors)];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Reports - NetSA Bingo Admin</title>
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

        .report-builder {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .template-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid #e5e7eb;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .template-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 2px 4px rgba(99, 102, 241, 0.1);
        }

        .template-card.active {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .metric-checkbox {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .metric-checkbox:hover {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .metric-checkbox input[type="checkbox"] {
            margin-right: 0.75rem;
        }

        .metric-checkbox.selected {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
        }

        .filter-item {
            background: var(--light-color);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            position: relative;
        }

        .btn-remove-filter {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: var(--danger-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.75rem;
        }

        .chart-container {
            position: relative;
            height: 400px;
            margin: 1rem 0;
        }

        .report-results {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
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

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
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
                    <h1 class="h3 mb-0">Custom Reports</h1>
                    <p class="text-muted">Build and generate custom reports with your preferred metrics and filters</p>
                </div>
                <div class="btn-group">
                    <button class="btn btn-success" onclick="saveTemplate()">
                        <i class="fas fa-save"></i> Save Template
                    </button>
                    <button class="btn btn-primary" onclick="generateReport()">
                        <i class="fas fa-chart-line"></i> Generate Report
                    </button>
                </div>
            </div>

            <div class="row">
                <!-- Report Builder -->
                <div class="col-md-4">
                    <div class="report-builder">
                        <h5 class="mb-3">Report Configuration</h5>
                        
                        <!-- Date Range -->
                        <div class="mb-3">
                            <label class="form-label">Date Range</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="date" class="form-control" id="startDate" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                                </div>
                                <div class="col-6">
                                    <input type="date" class="form-control" id="endDate" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Group By -->
                        <div class="mb-3">
                            <label class="form-label">Group By</label>
                            <select class="form-select" id="groupBy">
                                <option value="day">Day</option>
                                <option value="hour">Hour</option>
                                <option value="week">Week</option>
                                <option value="month">Month</option>
                            </select>
                        </div>

                        <!-- Metrics -->
                        <div class="mb-3">
                            <label class="form-label">Metrics</label>
                            <div class="metrics-list">
                                <div class="metric-checkbox" data-metric="total_transactions">
                                    <input type="checkbox" value="total_transactions" checked>
                                    <label>Total Transactions</label>
                                </div>
                                <div class="metric-checkbox" data-metric="total_revenue">
                                    <input type="checkbox" value="total_revenue" checked>
                                    <label>Total Revenue</label>
                                </div>
                                <div class="metric-checkbox" data-metric="total_payouts">
                                    <input type="checkbox" value="total_payouts">
                                    <label>Total Payouts</label>
                                </div>
                                <div class="metric-checkbox" data-metric="total_fees">
                                    <input type="checkbox" value="total_fees">
                                    <label>Total Fees</label>
                                </div>
                                <div class="metric-checkbox" data-metric="unique_users">
                                    <input type="checkbox" value="unique_users">
                                    <label>Unique Users</label>
                                </div>
                                <div class="metric-checkbox" data-metric="avg_transaction_amount">
                                    <input type="checkbox" value="avg_transaction_amount">
                                    <label>Average Transaction Amount</label>
                                </div>
                                <div class="metric-checkbox" data-metric="total_games">
                                    <input type="checkbox" value="total_games">
                                    <label>Total Games</label>
                                </div>
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label">Filters</label>
                                <button class="btn btn-sm btn-outline-primary" onclick="addFilter()">
                                    <i class="fas fa-plus"></i> Add Filter
                                </button>
                            </div>
                            <div id="filtersList">
                                <!-- Filters will be added here -->
                            </div>
                        </div>
                    </div>

                    <!-- Templates -->
                    <div class="report-builder">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Templates</h5>
                            <button class="btn btn-sm btn-outline-secondary" onclick="loadTemplates()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                        </div>
                        <div id="templatesList">
                            <?php if (empty($reportTemplates)): ?>
                                <p class="text-muted text-center">No templates available</p>
                            <?php else: ?>
                                <?php foreach ($reportTemplates as $template): ?>
                                    <div class="template-card" onclick="loadTemplate(<?php echo $template['id']; ?>)">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($template['name']); ?></h6>
                                                <small class="text-muted">By <?php echo htmlspecialchars($template['created_by_name']); ?></small>
                                            </div>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteTemplate(event, <?php echo $template['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Report Results -->
                <div class="col-md-8">
                    <!-- Loading Spinner -->
                    <div class="loading-spinner" id="loadingSpinner">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-3">Generating custom report...</p>
                    </div>

                    <!-- Report Results -->
                    <div class="report-results" id="reportResults" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Report Results</h5>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-success" onclick="exportReport('csv')">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </button>
                                <button class="btn btn-sm btn-primary" onclick="generateReport()">
                                    <i class="fas fa-sync"></i> Refresh
                                </button>
                            </div>
                        </div>

                        <!-- Summary Cards -->
                        <div class="row mb-4" id="summaryCards">
                            <!-- Summary cards will be added here -->
                        </div>

                        <!-- Charts -->
                        <div id="chartsContainer">
                            <!-- Charts will be added here -->
                        </div>

                        <!-- Data Table -->
                        <div class="mt-4">
                            <h6>Data Table</h6>
                            <div class="table-responsive">
                                <table class="table" id="dataTable">
                                    <!-- Data will be added here -->
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Save Template Modal -->
    <div class="modal fade" id="saveTemplateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Save Report Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="saveTemplateForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="templateName" class="form-label">Template Name</label>
                            <input type="text" class="form-control" id="templateName" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Template</button>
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
        let currentReportData = null;
        let charts = {};
        let filters = [];
        let saveTemplateModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            saveTemplateModal = new bootstrap.Modal(document.getElementById('saveTemplateModal'));
            
            // Handle metric checkboxes
            document.querySelectorAll('.metric-checkbox').forEach(checkbox => {
                checkbox.addEventListener('click', function() {
                    const input = this.querySelector('input[type="checkbox"]');
                    input.checked = !input.checked;
                    this.classList.toggle('selected', input.checked);
                });
                
                // Set initial state
                const input = checkbox.querySelector('input[type="checkbox"]');
                checkbox.classList.toggle('selected', input.checked);
            });

            // Handle save template form
            document.getElementById('saveTemplateForm').addEventListener('submit', function(e) {
                e.preventDefault();
                handleSaveTemplate();
            });
        });

        function getReportConfig() {
            const selectedMetrics = Array.from(document.querySelectorAll('.metric-checkbox input:checked'))
                .map(cb => cb.value);
            
            return {
                start_date: document.getElementById('startDate').value,
                end_date: document.getElementById('endDate').value,
                group_by: document.getElementById('groupBy').value,
                metrics: selectedMetrics,
                filters: filters
            };
        }

        function generateReport() {
            const config = getReportConfig();
            
            if (config.metrics.length === 0) {
                Swal.fire('Error', 'Please select at least one metric', 'error');
                return;
            }

            // Show loading spinner
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('reportResults').style.display = 'none';

            fetch('custom-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_custom_report&report_config=${encodeURIComponent(JSON.stringify(config))}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentReportData = data.data;
                    displayReportResults(data.data);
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
                document.getElementById('reportResults').style.display = 'block';
            });
        }

        function displayReportResults(data) {
            displaySummaryCards(data.summary);
            displayCharts(data.charts);
            displayDataTable(data.data);
        }

        function displaySummaryCards(summary) {
            const container = document.getElementById('summaryCards');
            container.innerHTML = '';

            Object.entries(summary).forEach(([metric, stats]) => {
                const metricName = metric.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                const card = `
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-value">${formatNumber(stats.total)}</div>
                            <div class="stat-label">${metricName}</div>
                        </div>
                    </div>
                `;
                container.innerHTML += card;
            });
        }

        function displayCharts(chartsData) {
            const container = document.getElementById('chartsContainer');
            container.innerHTML = '';

            // Destroy existing charts
            Object.values(charts).forEach(chart => chart.destroy());
            charts = {};

            Object.entries(chartsData).forEach(([metric, chartData]) => {
                const chartId = `chart_${metric}`;
                const chartHtml = `
                    <div class="mb-4">
                        <h6>${metric.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</h6>
                        <div class="chart-container">
                            <canvas id="${chartId}"></canvas>
                        </div>
                    </div>
                `;
                container.innerHTML += chartHtml;

                // Create chart
                const ctx = document.getElementById(chartId).getContext('2d');
                charts[metric] = new Chart(ctx, {
                    type: 'line',
                    data: chartData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            });
        }

        function displayDataTable(data) {
            const table = document.getElementById('dataTable');
            
            if (data.length === 0) {
                table.innerHTML = '<tr><td colspan="100%" class="text-center py-4 text-muted">No data available</td></tr>';
                return;
            }

            // Headers
            const headers = ['Period'];
            Object.keys(data[0]).forEach(key => {
                if (key !== 'period') {
                    headers.push(key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
                }
            });

            // Rows
            const rows = data.map(row => {
                const cells = [row.period];
                Object.keys(row).forEach(key => {
                    if (key !== 'period') {
                        cells.push(formatNumber(row[key]));
                    }
                });
                return `<tr>${cells.map(cell => `<td>${cell}</td>`).join('')}</tr>`;
            }).join('');

            table.innerHTML = `
                <thead>
                    <tr>${headers.map(header => `<th>${header}</th>`).join('')}</tr>
                </thead>
                <tbody>${rows}</tbody>
            `;
        }

        function addFilter() {
            const filterTypes = [
                { value: 'transaction_type', label: 'Transaction Type' },
                { value: 'user_role', label: 'User Role' },
                { value: 'amount_range', label: 'Amount Range' },
                { value: 'currency', label: 'Currency' }
            ];

            const filterId = Date.now();
            const filterHtml = `
                <div class="filter-item" id="filter_${filterId}">
                    <button class="btn-remove-filter" onclick="removeFilter(${filterId})">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <select class="form-select filter-type" onchange="updateFilterOptions(${filterId})">
                                ${filterTypes.map(type => `<option value="${type.value}">${type.label}</option>`).join('')}
                            </select>
                        </div>
                        <div class="col-md-6 filter-options">
                            <!-- Filter options will be added here -->
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('filtersList').insertAdjacentHTML('beforeend', filterHtml);
            updateFilterOptions(filterId);
        }

        function updateFilterOptions(filterId) {
            const filterElement = document.getElementById(`filter_${filterId}`);
            const filterType = filterElement.querySelector('.filter-type').value;
            const optionsContainer = filterElement.querySelector('.filter-options');

            let optionsHtml = '';

            switch (filterType) {
                case 'transaction_type':
                    optionsHtml = `
                        <select class="form-select filter-value">
                            <option value="deposit">Deposit</option>
                            <option value="withdrawal">Withdrawal</option>
                            <option value="purchase_card">Purchase Card</option>
                            <option value="prize">Prize</option>
                            <option value="fee">Fee</option>
                            <option value="refund">Refund</option>
                        </select>
                    `;
                    break;
                case 'user_role':
                    optionsHtml = `
                        <select class="form-select filter-value">
                            <option value="player">Player</option>
                            <option value="admin">Admin</option>
                            <option value="moderator">Moderator</option>
                        </select>
                    `;
                    break;
                case 'amount_range':
                    optionsHtml = `
                        <div class="input-group">
                            <input type="number" class="form-control filter-min" placeholder="Min" step="0.01">
                            <input type="number" class="form-control filter-max" placeholder="Max" step="0.01">
                        </div>
                    `;
                    break;
                case 'currency':
                    optionsHtml = `
                        <select class="form-select filter-value">
                            <option value="ETB">ETB</option>
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
                        </select>
                    `;
                    break;
            }

            optionsContainer.innerHTML = optionsHtml;
        }

        function removeFilter(filterId) {
            document.getElementById(`filter_${filterId}`).remove();
            filters = filters.filter(f => f.id !== filterId);
        }

        function saveTemplate() {
            const config = getReportConfig();
            
            if (config.metrics.length === 0) {
                Swal.fire('Error', 'Please select at least one metric', 'error');
                return;
            }

            saveTemplateModal.show();
        }

        function handleSaveTemplate() {
            const templateName = document.getElementById('templateName').value;
            const config = getReportConfig();

            fetch('custom-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=save_report_template&template_name=${encodeURIComponent(templateName)}&report_config=${encodeURIComponent(JSON.stringify(config))}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    saveTemplateModal.hide();
                    document.getElementById('templateName').value = '';
                    loadTemplates();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save template', 'error');
            });
        }

        function loadTemplates() {
            fetch('custom-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_report_templates'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayTemplates(data.data);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load templates', 'error');
            });
        }

        function displayTemplates(templates) {
            const container = document.getElementById('templatesList');
            
            if (templates.length === 0) {
                container.innerHTML = '<p class="text-muted text-center">No templates available</p>';
                return;
            }

            container.innerHTML = templates.map(template => `
                <div class="template-card" onclick="loadTemplate(${template.id})">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="mb-1">${template.name}</h6>
                            <small class="text-muted">By ${template.created_by_name}</small>
                        </div>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteTemplate(event, ${template.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function loadTemplate(templateId) {
            fetch('custom-reports.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=load_template&template_id=${templateId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    applyTemplateConfig(data.data.config);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load template', 'error');
            });
        }

        function applyTemplateConfig(config) {
            // Set date range
            document.getElementById('startDate').value = config.start_date;
            document.getElementById('endDate').value = config.end_date;
            document.getElementById('groupBy').value = config.group_by;

            // Set metrics
            document.querySelectorAll('.metric-checkbox input').forEach(checkbox => {
                const isChecked = config.metrics.includes(checkbox.value);
                checkbox.checked = isChecked;
                checkbox.parentElement.classList.toggle('selected', isChecked);
            });

            // Clear existing filters
            document.getElementById('filtersList').innerHTML = '';
            filters = [];

            // Apply filters
            config.filters.forEach(filter => {
                addFilter();
                // This would need more complex logic to properly set filter values
            });

            Swal.fire('Success!', 'Template loaded successfully', 'success');
        }

        function deleteTemplate(event, templateId) {
            event.stopPropagation();

            Swal.fire({
                title: 'Delete Template',
                text: 'Are you sure you want to delete this template?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('custom-reports.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_template&template_id=${templateId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success');
                            loadTemplates();
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete template', 'error');
                    });
                }
            });
        }

        function exportReport(format) {
            const config = getReportConfig();
            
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
                    fetch('custom-reports.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=export_custom_report&report_config=${encodeURIComponent(JSON.stringify(config))}&format=${format}`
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
                        a.download = `custom_report_${new Date().toISOString().slice(0, 10)}.${format}`;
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

        function formatNumber(num) {
            if (typeof num === 'number') {
                return new Intl.NumberFormat('en-ET', {
                    style: 'currency',
                    currency: 'ETB'
                }).format(num);
            }
            return num;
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
