<?php
// Disable error display for AJAX requests
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log the POST request for debugging
    error_log("fees.php POST handler started. Action: " . ($_POST['action'] ?? 'NOT SET'));
    error_log("POST data: " . json_encode($_POST));
    
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    ob_start();
    
    header('Content-Type: application/json');
    
    // Ensure we always have a response
    $response = ['success' => false, 'message' => 'Unknown error'];
    
    try {
        if (!isset($_POST['action'])) {
            $response = ['success' => false, 'message' => 'No action specified'];
            echo json_encode($response);
            error_log("No action specified in POST request");
        } else {
            switch ($_POST['action']) {
                case 'create_fee':
                    try {
                        $feeData = [
                            'name' => trim($_POST['name'] ?? ''),
                            'description' => trim($_POST['description'] ?? ''),
                            'scope' => $_POST['scope'] ?? 'platform',
                            'calculation' => $_POST['calculation'] ?? 'percent',
                            'value' => floatval($_POST['value'] ?? 0),
                            'is_active' => isset($_POST['is_active']) ? 1 : 0,
                            'game_id' => !empty($_POST['game_id']) ? intval($_POST['game_id']) : null
                        ];
                        
                        if (empty($feeData['name'])) {
                            echo json_encode(['success' => false, 'message' => 'Fee name is required']);
                            break;
                        }
                        
                        if ($feeData['value'] <= 0) {
                            echo json_encode(['success' => false, 'message' => 'Fee value must be greater than 0']);
                            break;
                        }
                        
                        $feeId = createFeeDefinitionAdmin($feeData);
                        if ($feeId) {
                            error_log("Fee created successfully: ID $feeId");
                            echo json_encode(['success' => true, 'message' => 'Fee created successfully', 'fee_id' => $feeId]);
                        } else {
                            error_log("Failed to create fee: " . json_encode($feeData));
                            echo json_encode(['success' => false, 'message' => 'Failed to create fee. Check server logs for details.']);
                        }
                    } catch (Exception $e) {
                        error_log("Create fee exception: " . $e->getMessage());
                        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                    }
                    break;
                    
                case 'update_fee':
                    $feeId = intval($_POST['fee_id'] ?? 0);
                    $feeData = [
                        'name' => trim($_POST['name'] ?? ''),
                        'description' => trim($_POST['description'] ?? ''),
                        'scope' => $_POST['scope'] ?? 'platform',
                        'calculation' => $_POST['calculation'] ?? 'percent',
                        'value' => floatval($_POST['value'] ?? 0),
                        'is_active' => isset($_POST['is_active']) ? 1 : 0,
                        'game_id' => !empty($_POST['game_id']) ? intval($_POST['game_id']) : null
                    ];
                    
                    if ($feeId <= 0 || empty($feeData['name'])) {
                        echo json_encode(['success' => false, 'message' => 'Invalid fee ID or name']);
                        break;
                    }
                    
                    if (updateFeeDefinitionAdmin($feeId, $feeData)) {
                        echo json_encode(['success' => true, 'message' => 'Fee updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update fee']);
                    }
                    break;
                    
                case 'delete_fee':
                    $feeId = intval($_POST['fee_id'] ?? 0);
                    if ($feeId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid fee ID']);
                        break;
                    }
                    
                    if (deleteFeeDefinitionAdmin($feeId)) {
                        echo json_encode(['success' => true, 'message' => 'Fee deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete fee']);
                    }
                    break;
                    
                case 'toggle_fee_status':
                    $feeId = intval($_POST['fee_id'] ?? 0);
                    $isActive = isset($_POST['is_active']) ? ($_POST['is_active'] === 'true' ? 1 : 0) : 0;
                    
                    if ($feeId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid fee ID']);
                        break;
                    }
                    
                    if (toggleFeeStatusAdmin($feeId, $isActive)) {
                        $status = $isActive ? 'activated' : 'deactivated';
                        echo json_encode(['success' => true, 'message' => "Fee {$status} successfully"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update fee status']);
                    }
                    break;
                    
                case 'duplicate_fee':
                    $feeId = intval($_POST['fee_id'] ?? 0);
                    $newName = trim($_POST['new_name'] ?? '');
                    
                    if ($feeId <= 0 || empty($newName)) {
                        echo json_encode(['success' => false, 'message' => 'Invalid fee ID or name']);
                        break;
                    }
                    
                    $newFeeId = duplicateFee($feeId, $newName);
                    if ($newFeeId) {
                        echo json_encode(['success' => true, 'message' => 'Fee duplicated successfully', 'new_fee_id' => $newFeeId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to duplicate fee']);
                    }
                    break;
                    
                case 'export_fees':
                    $csv = exportFeesToCSV();
                    $filename = 'fees_export_' . date('Y-m-d_H-i-s') . '.csv';
                    
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    header('Cache-Control: no-cache, must-revalidate');
                    header('Expires: 0');
                    
                    echo $csv;
                    exit;
                    
                case 'get_fee':
                    try {
                        $feeId = intval($_POST['fee_id'] ?? 0);
                        if ($feeId <= 0) {
                            echo json_encode(['success' => false, 'message' => 'Invalid fee ID']);
                            exit;
                        }

                        $fee = getFeeById($feeId);
                        if ($fee) {
                            echo json_encode(['success' => true, 'fee' => $fee]);
                        } else {
                            echo json_encode(['success' => false, 'message' => 'Fee not found']);
                        }
                    } catch (Exception $e) {
                        error_log("Get fee error: " . $e->getMessage());
                        echo json_encode(['success' => false, 'message' => 'Error retrieving fee: ' . $e->getMessage()]);
                    }
                    exit;
                    break;
                    
                case 'get_fee_usage':
                    $feeId = intval($_POST['fee_id'] ?? 0);
                    if ($feeId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid fee ID']);
                        break;
                    }
                    
                    $usageCount = getFeeUsageCount($feeId);
                    $usageDetails = getFeeUsageDetails($feeId);
                    
                    echo json_encode([
                        'success' => true,
                        'usage_count' => $usageCount,
                        'usage_details' => $usageDetails
                    ]);
                    break;
                    
                default:
                    echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
    } catch (Exception $e) {
        error_log("Fee action error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $response = ['success' => false, 'message' => 'Server error: ' . $e->getMessage()];
        echo json_encode($response);
    }
    
    // Flush output buffer and exit
    $output = ob_get_clean();
    
    // If output is empty, send a default error response
    if (empty(trim($output))) {
        error_log("Empty output buffer in fees.php POST handler");
        $output = json_encode(['success' => false, 'message' => 'No response generated']);
    }
    
    echo $output;
    exit;
}

// Get fees for display
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

try {
    $fees = getAllFees($page, $limit, $status, $type, $search);
    $totalFees = getFeesCount($status, $type, $search);
    $pagination = getPaginationData($page, $limit, $totalFees);
} catch (Exception $e) {
    error_log("Page load error: " . $e->getMessage());
    // Set default values if there's an error
    $fees = [];
    $totalFees = 0;
    $pagination = getPaginationData(1, 20, 0);
}

// Additional functions
function getAllFees(int $page = 1, int $limit = 20, string $status = 'all', string $type = 'all', string $search = ''): array {
    $conn = getConnection();
    $fees = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT fd.*
            FROM fee_definitions fd 
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND fd.is_active = ?";
            $params[] = $status === 'active' ? 1 : 0;
            $types .= 'i';
        }
        
        if ($type !== 'all') {
            $sql .= " AND fd.calculation = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= " AND (fd.name LIKE ? OR fd.description LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'ss';
        }
        
        $sql .= " ORDER BY fd.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $fees[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all fees error: " . $e->getMessage());
    }
    
    return $fees;
}

function getFeesCount(string $status = 'all', string $type = 'all', string $search = ''): int {
    $conn = getConnection();
    
    try {
        $sql = "SELECT COUNT(*) as count FROM fee_definitions fd WHERE 1=1";
        $params = [];
        $types = '';
        
        if ($status !== 'all') {
            $sql .= " AND fd.is_active = ?";
            $params[] = $status === 'active' ? 1 : 0;
            $types .= 'i';
        }
        
        if ($type !== 'all') {
            $sql .= " AND fd.calculation = ?";
            $params[] = $type;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $sql .= " AND (fd.name LIKE ? OR fd.description LIKE ?)";
            $searchParam = '%' . $search . '%';
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'ss';
        }
        
        $stmt = $conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get fees count error: " . $e->getMessage());
        return 0;
    }
}

function getFeeById(int $feeId): ?array {
    $conn = getConnection();

    try {
        $stmt = $conn->prepare("
            SELECT fd.*,
                   'System' as created_by_name
            FROM fee_definitions fd
            WHERE fd.id = ?
        ");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            return $row;
        }

    } catch (Exception $e) {
        error_log("Get fee by ID error: " . $e->getMessage());
    }

    return null;
}

function createFeeDefinitionAdmin(array $feeData): ?int {
    $conn = getConnection();
    
    try {
        // Check if game_id column exists
        $checkColumn = $conn->query("SHOW COLUMNS FROM fee_definitions LIKE 'game_id'");
        $hasGameId = $checkColumn->num_rows > 0;
        
        if ($hasGameId) {
            $stmt = $conn->prepare("
                INSERT INTO fee_definitions (
                    name, description, scope, game_id, calculation, value, is_active, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            // Handle null game_id properly
            $gameIdValue = $feeData['game_id'];
            if ($gameIdValue === null || $gameIdValue === '') {
                $stmt->bind_param(
                    "sssssdi",
                    $feeData['name'],
                    $feeData['description'],
                    $feeData['scope'] ?? 'platform',
                    $gameIdValue, // null
                    $feeData['calculation'] ?? 'percent',
                    $feeData['value'],
                    $feeData['is_active']
                );
            } else {
                $stmt->bind_param(
                    "sssisdi",
                    $feeData['name'],
                    $feeData['description'],
                    $feeData['scope'] ?? 'platform',
                    intval($gameIdValue),
                    $feeData['calculation'] ?? 'percent',
                    $feeData['value'],
                    $feeData['is_active']
                );
            }
        } else {
            $stmt = $conn->prepare("
                INSERT INTO fee_definitions (
                    name, description, scope, calculation, value, is_active, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->bind_param(
                "ssssdi",
                $feeData['name'],
                $feeData['description'],
                $feeData['scope'] ?? 'platform',
                $feeData['calculation'] ?? 'percent',
                $feeData['value'],
                $feeData['is_active']
            );
        }
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Create fee definition error: " . $e->getMessage());
    }
    
    return null;
}

function updateFeeDefinitionAdmin(int $feeId, array $feeData): bool {
    $conn = getConnection();
    
    try {
        // Check if game_id column exists
        $checkColumn = $conn->query("SHOW COLUMNS FROM fee_definitions LIKE 'game_id'");
        $hasGameId = $checkColumn->num_rows > 0;
        
        if ($hasGameId) {
            $stmt = $conn->prepare("
                UPDATE fee_definitions SET
                    name = ?, description = ?, scope = ?, game_id = ?, calculation = ?,
                    value = ?, is_active = ?
                WHERE id = ?
            ");

            // Handle null game_id properly
            $gameIdValue = $feeData['game_id'];
            if ($gameIdValue === null || $gameIdValue === '') {
                $stmt->bind_param(
                    "sssssdii",
                    $feeData['name'],
                    $feeData['description'],
                    $feeData['scope'] ?? 'platform',
                    $gameIdValue, // null
                    $feeData['calculation'] ?? 'percent',
                    $feeData['value'],
                    $feeData['is_active'],
                    $feeId
                );
            } else {
                $stmt->bind_param(
                    "sssisdii",
                    $feeData['name'],
                    $feeData['description'],
                    $feeData['scope'] ?? 'platform',
                    intval($gameIdValue),
                    $feeData['calculation'] ?? 'percent',
                    $feeData['value'],
                    $feeData['is_active'],
                    $feeId
                );
            }
        } else {
            $stmt = $conn->prepare("
                UPDATE fee_definitions SET 
                    name = ?, description = ?, scope = ?, calculation = ?, 
                    value = ?, is_active = ?
                WHERE id = ?
            ");
            
            $stmt->bind_param(
                "ssssdii",
                $feeData['name'],
                $feeData['description'],
                $feeData['scope'] ?? 'platform',
                $feeData['calculation'] ?? 'percent',
                $feeData['value'],
                $feeData['is_active'],
                $feeId
            );
        }
        
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update fee definition error: " . $e->getMessage());
        return false;
    }
}

function toggleFeeStatusAdmin(int $feeId, int $isActive): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("UPDATE fee_definitions SET is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $isActive, $feeId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Toggle fee status error: " . $e->getMessage());
        return false;
    }
}

function getFeeUsageCount(int $feeId): int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM fee_ledger WHERE fee_id = ?");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get fee usage count error: " . $e->getMessage());
        return 0;
    }
}

function getFeeUsageDetails(int $feeId): array {
    $conn = getConnection();
    $usage = [];

    try {
        // Simplified query that just gets basic fee ledger data
        $stmt = $conn->prepare("
            SELECT
                fl.id,
                fl.amount,
                fl.created_at,
                'Game Fee' as transaction_type,
                'System' as username
            FROM fee_ledger fl
            WHERE fl.fee_id = ?
            ORDER BY fl.created_at DESC
            LIMIT 10
        ");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $usage[] = $row;
        }

    } catch (Exception $e) {
        error_log("Get fee usage details error: " . $e->getMessage());
    }

    return $usage;
}

function duplicateFee(int $feeId, string $newName): ?int {
    $conn = getConnection();
    
    try {
        // Get original fee
        $stmt = $conn->prepare("SELECT * FROM fee_definitions WHERE id = ?");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();
        $originalFee = $result->fetch_assoc();
        
        if (!$originalFee) {
            return null;
        }
        
        // Create duplicate
        $stmt = $conn->prepare("
            INSERT INTO fee_definitions (
                name, description, scope, calculation, value, is_active, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())
        ");
        
        $stmt->bind_param(
            "ssssd",
            $newName,
            $originalFee['description'],
            $originalFee['scope'],
            $originalFee['calculation'],
            $originalFee['value']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
    } catch (Exception $e) {
        error_log("Duplicate fee error: " . $e->getMessage());
    }
    
    return null;
}

function getFeeRevenueReport(int $feeId, string $period = 'month'): array {
    $conn = getConnection();
    $report = [];
    
    try {
        $sql = "
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as count,
                SUM(amount) as total
            FROM fee_ledger 
            WHERE fee_id = ?
        ";
        
        $params = [$feeId];
        $types = 'i';
        
        if ($period === 'month') {
            $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($period === 'week') {
            $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        } elseif ($period === 'year') {
            $sql .= " AND created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
        }
        
        $sql .= " GROUP BY DATE(created_at) ORDER BY date DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $report[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get fee revenue report error: " . $e->getMessage());
    }
    
    return $report;
}

function exportFeesToCSV(): string {
    $conn = getConnection();
    $csv = "ID,Name,Description,Calculation,Value,Scope,Status,Created By,Created At\n";
    
    try {
        $stmt = $conn->prepare("
            SELECT fd.*
            FROM fee_definitions fd 
            ORDER BY fd.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,\"%s\",\"%s\",%s,%s,%s,%s,%s,\"%s\"\n",
                $row['id'],
                str_replace('"', '""', $row['name']),
                str_replace('"', '""', $row['description']),
                $row['calculation'],
                $row['value'],
                $row['scope'],
                $row['is_active'] ? 'Active' : 'Inactive',
                'System',
                $row['created_at']
            );
        }
        
    } catch (Exception $e) {
        error_log("Export fees error: " . $e->getMessage());
    }
    
    return $csv;
}

function deleteFeeDefinitionAdmin(int $feeId): bool {
    $conn = getConnection();
    
    try {
        // Check if fee is being used
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM fee_ledger WHERE fee_id = ?");
        $stmt->bind_param("i", $feeId);
        $stmt->execute();
        $result = $stmt->get_result();
        $usageCount = $result->fetch_assoc()['count'];
        
        if ($usageCount > 0) {
            // Soft delete by deactivating
            return toggleFeeStatusAdmin($feeId, 0);
        }
        
        // Hard delete if not used
        $stmt = $conn->prepare("DELETE FROM fee_definitions WHERE id = ?");
        $stmt->bind_param("i", $feeId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete fee definition error: " . $e->getMessage());
        return false;
    }
}

function getFeeStatisticsAdmin(): array {
    $conn = getConnection();
    $stats = [
        'total_fees' => 0,
        'active_fees' => 0,
        'total_fee_revenue' => 0,
        'monthly_fee_revenue' => 0
    ];
    
    try {
        // Total fees
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM fee_definitions");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_fees'] = $result->fetch_assoc()['total'];
        }
        
        // Active fees
        $stmt = $conn->prepare("SELECT COUNT(*) as active FROM fee_definitions WHERE is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['active_fees'] = $result->fetch_assoc()['active'];
        }
        
        // Total revenue from fees (no transaction_type column in fee_ledger)
        $stmt = $conn->prepare("SELECT SUM(amount) as total FROM fee_ledger");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['total_fee_revenue'] = $result->fetch_assoc()['total'] ?? 0;
        }
        
        // This month's fee revenue
        $stmt = $conn->prepare("SELECT SUM(amount) as monthly FROM fee_ledger WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $stats['monthly_fee_revenue'] = $result->fetch_assoc()['monthly'] ?? 0;
        }
        
    } catch (Exception $e) {
        error_log("Get fee statistics error: " . $e->getMessage());
    }
    
    return $stats;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Management - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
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

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s ease;
        }

        .main-content.sidebar-collapsed {
            margin-left: 80px;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-input {
            min-width: 300px;
        }

        .fees-table {
            width: 100%;
            border-collapse: collapse;
        }

        .fees-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .fees-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .fees-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.inactive { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        .type-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .type-badge.percentage { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .type-badge.fixed { background: rgba(139, 92, 246, 0.1); color: var(--secondary-color); }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.375rem 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }

        .btn-view { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .btn-edit { background: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
        .btn-duplicate { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .btn-usage { background: rgba(139, 92, 246, 0.1); color: var(--secondary-color); }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .btn-toggle { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #e5e7eb;
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        @media (max-width: 1200px) {
            .main-content { margin-left: 80px; }
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 1rem; }
            .search-input { min-width: 250px; }
        }

        .calculation-steps {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid #e5e7eb;
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
            .card-header { flex-direction: column; align-items: stretch; }
            .search-filters { flex-direction: column; }
            .search-input { min-width: 100%; }
            .fees-table { font-size: 0.875rem; }
            .action-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Fee Management</h1>
            <p class="text-muted">Manage and configure fee structures for the platform</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <?php $stats = getFeeStatisticsAdmin(); ?>
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_fees']); ?></div>
                <div class="stat-label">Total Fees</div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_fees']); ?></div>
                <div class="stat-label">Active Fees</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon warning">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['total_fee_revenue']); ?></div>
                <div class="stat-label">Total Fee Revenue</div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon info">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-value"><?php echo formatCurrency($stats['monthly_fee_revenue']); ?></div>
                <div class="stat-label">Monthly Revenue</div>
            </div>
        </div>

        <!-- Fee Calculation Examples -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Fee Calculation Examples</h5>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="p-4 bg-light rounded">
                        <h6 class="text-primary mb-3">Game Winnings Fee Example</h6>
                        <div class="mb-3">
                            <strong>Scenario:</strong> 10 players each betting 10 ETB
                        </div>
                        <div class="calculation-steps">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Pot:</span>
                                <span><strong>100 ETB</strong></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Game Winnings Fee (20%):</span>
                                <span class="text-danger">-20 ETB</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between">
                                <span><strong>Winner Receives:</strong></span>
                                <span class="text-success"><strong>80 ETB</strong></span>
                            </div>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            * Platform fee is deducted from the total pot before winner payout
                        </small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-4 bg-light rounded">
                        <h6 class="text-info mb-3">How Fees Work</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-coins text-warning me-2"></i>
                                <strong>Percentage Fees:</strong> Calculated as a percentage of the total amount
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-dollar-sign text-success me-2"></i>
                                <strong>Fixed Fees:</strong> Fixed amount deducted regardless of transaction size
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-layer-group text-primary me-2"></i>
                                <strong>Scope:</strong> Platform-wide, game-specific, or round-specific fees
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-toggle-on text-success me-2"></i>
                                <strong>Active Status:</strong> Only active fees are applied to transactions
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fees Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Fee Definitions</h5>
                <div class="search-filters">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control search-input" placeholder="Search fees..." value="<?php echo htmlspecialchars($search); ?>">
                        <select name="status" class="form-select">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                        <select name="type" class="form-select">
                            <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="percentage" <?php echo $type === 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                            <option value="fixed" <?php echo $type === 'fixed' ? 'selected' : ''; ?>>Fixed</option>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </form>
                    <button class="btn btn-success" onclick="openCreateFeeModal()">
                        <i class="fas fa-plus"></i> Add Fee
                    </button>
                    <button class="btn btn-info" onclick="exportFees()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="fees-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Calculation</th>
                            <th>Value</th>
                            <th>Scope</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($fees)): ?>
                            <?php foreach ($fees as $fee): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($fee['name']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($fee['description']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="type-badge <?php echo $fee['calculation']; ?>">
                                            <?php echo ucfirst($fee['calculation']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($fee['calculation'] === 'percent'): ?>
                                            <?php echo number_format($fee['value'], 2); ?>%
                                        <?php else: ?>
                                            <?php echo number_format($fee['value'], 2); ?> ETB
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo ucfirst($fee['scope']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $fee['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $fee['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>System</td>
                                    <td><?php echo date('M j, Y', strtotime($fee['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewFee(<?php echo $fee['id']; ?>)" title="View">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" onclick="editFee(<?php echo $fee['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action btn-duplicate" onclick="duplicateFee(<?php echo $fee['id']; ?>)" title="Duplicate">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <button class="btn-action btn-usage" onclick="showFeeUsage(<?php echo $fee['id']; ?>)" title="Usage">
                                                <i class="fas fa-chart-line"></i>
                                            </button>
                                            <button class="btn-action btn-toggle" onclick="toggleFeeStatus(<?php echo $fee['id']; ?>, <?php echo $fee['is_active'] ? 'false' : 'true'; ?>)" title="<?php echo $fee['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                <i class="fas fa-<?php echo $fee['is_active'] ? 'pause' : 'play'; ?>"></i>
                                            </button>
                                            <button class="btn-action btn-delete" onclick="deleteFee(<?php echo $fee['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-percentage fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No fees found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($pagination['has_prev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Create/Edit Fee Modal -->
    <div class="modal fade" id="feeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="feeModalTitle">Create New Fee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="feeForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="feeName" class="form-label">Fee Name</label>
                                <input type="text" class="form-control" id="feeName" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="feeCalculation" class="form-label">Calculation Type</label>
                                <select class="form-select" id="feeCalculation" name="calculation" required onchange="toggleFeeValueFields()">
                                    <option value="percent">Percentage</option>
                                    <option value="fixed">Fixed Amount</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="feeDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="feeDescription" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="feeValue" class="form-label">
                                    <span id="feeValueLabel">Fee Percentage (%)</span>
                                </label>
                                <input type="number" class="form-control" id="feeValue" name="value" step="0.01" min="0" required>
                                <small class="text-muted" id="feeValueHelp">Enter percentage between 0 and 100</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="feeScope" class="form-label">Scope</label>
                                <select class="form-select" id="feeScope" name="scope" required onchange="toggleGameSelector()">
                                    <option value="platform">Platform</option>
                                    <option value="game">Game</option>
                                    <option value="round">Round</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3" id="gameSelectorContainer" style="display: none;">
                            <label for="feeGameId" class="form-label">Select Game</label>
                            <select class="form-select" id="feeGameId" name="game_id">
                                <option value="">-- Select a Game --</option>
                                <?php
                                // Get all games for selection (only during GET requests)
                                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                                    $gamesResult = getAllGames(1, 100, 'all');
                                    foreach ($gamesResult as $game) {
                                        $stakeInfo = $game['ticket_price'] > 0 ? ' (Stake: ' . number_format($game['ticket_price'], 2) . ' ETB)' : '';
                                        echo "<option value='{$game['id']}' data-stake='{$game['ticket_price']}'>{$game['name']}{$stakeInfo}</option>";
                                    }
                                }
                                ?>
                            </select>
                            <small class="text-muted">Select which game this fee applies to</small>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="isActive" name="is_active" checked>
                                <label class="form-check-label" for="isActive">
                                    <i class="fas fa-toggle-on text-success"></i> Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Fee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Fee Modal -->
    <div class="modal fade" id="viewFeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Fee Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewFeeContent">
                    <!-- Fee details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Duplicate Fee Modal -->
    <div class="modal fade" id="duplicateFeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Duplicate Fee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="duplicateFeeForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="duplicateFeeName" class="form-label">New Fee Name</label>
                            <input type="text" class="form-control" id="duplicateFeeName" name="new_name" required>
                            <small class="text-muted">Enter a unique name for the duplicated fee</small>
                        </div>
                        <input type="hidden" id="duplicateFeeId" name="fee_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-copy"></i> Duplicate Fee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Fee Usage Modal -->
    <div class="modal fade" id="feeUsageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Fee Usage Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="feeUsageContent">
                    <!-- Usage details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let currentFeeId = null;
        let feeModal = null;
        let viewFeeModal = null;
        let duplicateFeeModal = null;
        let feeUsageModal = null;

        document.addEventListener('DOMContentLoaded', function() {
            feeModal = new bootstrap.Modal(document.getElementById('feeModal'));
            viewFeeModal = new bootstrap.Modal(document.getElementById('viewFeeModal'));
            duplicateFeeModal = new bootstrap.Modal(document.getElementById('duplicateFeeModal'));
            feeUsageModal = new bootstrap.Modal(document.getElementById('feeUsageModal'));
            
            // Handle fee form submission
            document.getElementById('feeForm').addEventListener('submit', handleFeeSubmit);
            
            // Handle duplicate fee form submission
            document.getElementById('duplicateFeeForm').addEventListener('submit', handleDuplicateFeeSubmit);
        });

        function toggleFeeValueFields() {
            const calculation = document.getElementById('feeCalculation').value;
            const feeValueLabel = document.getElementById('feeValueLabel');
            const feeValueHelp = document.getElementById('feeValueHelp');
            
            if (calculation === 'percent') {
                feeValueLabel.textContent = 'Fee Percentage (%)';
                feeValueHelp.textContent = 'Enter percentage between 0 and 100';
                document.getElementById('feeValue').setAttribute('max', '100');
            } else {
                feeValueLabel.textContent = 'Fixed Amount (ETB)';
                feeValueHelp.textContent = 'Enter fixed amount in ETB';
                document.getElementById('feeValue').removeAttribute('max');
            }
        }

        function toggleGameSelector() {
            const scope = document.getElementById('feeScope').value;
            const gameSelectorContainer = document.getElementById('gameSelectorContainer');
            const feeGameId = document.getElementById('feeGameId');
            
            if (scope === 'game') {
                gameSelectorContainer.style.display = 'block';
                feeGameId.setAttribute('required', 'required');
            } else {
                gameSelectorContainer.style.display = 'none';
                feeGameId.removeAttribute('required');
                feeGameId.value = '';
            }
        }

        function openCreateFeeModal() {
            currentFeeId = null;
            document.getElementById('feeModalTitle').textContent = 'Create New Fee';
            document.getElementById('feeForm').reset();
            toggleFeeValueFields();
            toggleGameSelector();
            feeModal.show();
        }

        function editFee(feeId) {
            currentFeeId = feeId;
            document.getElementById('feeModalTitle').textContent = 'Edit Fee';

            // Load fee data
            fetch('fees.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_fee&fee_id=${feeId}`
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(text => {
                    if (!text.trim()) {
                        throw new Error('Empty response from server');
                    }
                    return JSON.parse(text);
                })
                .then(data => {
                    if (data.success) {
                        const fee = data.fee;
                        document.getElementById('feeName').value = fee.name;
                        document.getElementById('feeDescription').value = fee.description;
                        document.getElementById('feeCalculation').value = fee.calculation;
                        document.getElementById('feeValue').value = fee.value;
                        document.getElementById('feeScope').value = fee.scope;
                        document.getElementById('isActive').checked = fee.is_active === 1;

                        // Set game_id if exists
                        if (fee.game_id) {
                            document.getElementById('feeGameId').value = fee.game_id;
                        }

                        toggleFeeValueFields();
                        toggleGameSelector();
                        feeModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load fee data: ' + error.message, 'error');
                });
        }

        function viewFee(feeId) {
            fetch('fees.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_fee&fee_id=${feeId}`
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(text => {
                    if (!text.trim()) {
                        throw new Error('Empty response from server');
                    }
                    return JSON.parse(text);
                })
                .then(data => {
                    if (data.success) {
                        const fee = data.fee;
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> #${fee.id}</p>
                                    <p><strong>Name:</strong> ${fee.name}</p>
                                    <p><strong>Description:</strong> ${fee.description || 'N/A'}</p>
                                    <p><strong>Calculation:</strong> <span class="type-badge ${fee.calculation}">${fee.calculation}</span></p>
                                    <p><strong>Status:</strong> <span class="status-badge ${fee.is_active ? 'active' : 'inactive'}">${fee.is_active ? 'Active' : 'Inactive'}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Fee Configuration</h6>
                                    <p><strong>Calculation:</strong> ${fee.calculation}</p>
                                    <p><strong>Value:</strong> ${fee.calculation === 'percent' ? fee.value + '%' : fee.value + ' ETB'}</p>
                                    <p><strong>Scope:</strong> ${fee.scope}</p>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6>Timestamps</h6>
                                    <p><strong>Created:</strong> ${new Date(fee.created_at).toLocaleString()}</p>
                                    <p><strong>Updated:</strong> ${new Date(fee.updated_at).toLocaleString()}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Created By</h6>
                                    <p><strong>User:</strong> ${fee.created_by_name || 'System'}</p>
                                </div>
                            </div>
                        `;
                        document.getElementById('viewFeeContent').innerHTML = content;
                        viewFeeModal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load fee data: ' + error.message, 'error');
                });
        }

        function toggleFeeStatus(feeId, isActive) {
            const action = isActive ? 'activate' : 'deactivate';
            
            Swal.fire({
                title: `Are you sure?`,
                text: `Do you want to ${action} this fee?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: `Yes, ${action} it!`
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('fees.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=toggle_fee_status&fee_id=${feeId}&is_active=${isActive}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to update fee status', 'error');
                    });
                }
            });
        }

        function deleteFee(feeId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this! If the fee is in use, it will be deactivated instead of deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('fees.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete_fee&fee_id=${feeId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete fee', 'error');
                    });
                }
            });
        }

        function handleFeeSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const action = currentFeeId ? 'update_fee' : 'create_fee';
            
            if (currentFeeId) {
                formData.append('action', action);
                formData.append('fee_id', currentFeeId);
            } else {
                formData.append('action', action);
            }
            
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('fees.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: urlEncodedData
            })
            .then(async response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Non-JSON response:', text);
                    throw new Error('Server returned non-JSON response. Check console for details.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    feeModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', error.message || 'Failed to save fee', 'error');
            });
        }

        function duplicateFee(feeId) {
            currentFeeId = feeId;
            document.getElementById('duplicateFeeId').value = feeId;
            document.getElementById('duplicateFeeName').value = '';
            duplicateFeeModal.show();
        }

        function showFeeUsage(feeId) {
            fetch('fees.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_fee_usage&fee_id=${feeId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const content = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Usage Summary</h6>
                                <p><strong>Total Uses:</strong> ${data.usage_count}</p>
                            </div>
                        </div>
                        ${data.usage_details.length > 0 ? `
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Recent Usage</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>User</th>
                                                <th>Transaction Type</th>
                                                <th>Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${data.usage_details.map(usage => `
                                                <tr>
                                                    <td>${new Date(usage.created_at).toLocaleString()}</td>
                                                    <td>${usage.username || 'N/A'}</td>
                                                    <td>${usage.transaction_type || 'N/A'}</td>
                                                    <td>${formatCurrency(usage.amount)}</td>
                                                </tr>
                                            `).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        ` : '<p class="text-muted">No usage found for this fee.</p>'}
                    `;
                    document.getElementById('feeUsageContent').innerHTML = content;
                    feeUsageModal.show();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load fee usage', 'error');
            });
        }

        function handleDuplicateFeeSubmit(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const urlEncodedData = new URLSearchParams(formData).toString();
            
            fetch('fees.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=duplicate_fee&${urlEncodedData}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', data.message, 'success');
                    duplicateFeeModal.hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to duplicate fee', 'error');
            });
        }

        function exportFees() {
            Swal.fire({
                title: 'Export Fees',
                text: 'Do you want to export all fees to CSV?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, export!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('fees.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=export_fees'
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
                        a.download = 'fees_export_' + new Date().toISOString().slice(0, 10) + '.csv';
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        Swal.fire('Success!', 'Fees exported successfully', 'success');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to export fees', 'error');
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
        
        function updateMainContentMargin() {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.classList.add('sidebar-collapsed');
            } else {
                mainContent.classList.remove('sidebar-collapsed');
            }
        }

        const observer = new MutationObserver(updateMainContentMargin);
        observer.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        updateMainContentMargin();
    </script>
</body>
</html>
