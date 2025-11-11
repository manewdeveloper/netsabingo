<?php
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get current user data
$currentUser = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'delete_history':
                    $historyId = intval($_POST['history_id'] ?? 0);
                    
                    if ($historyId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid history ID']);
                        exit;
                    }
                    
                    if (deleteGameHistory($historyId)) {
                        echo json_encode(['success' => true, 'message' => 'Game history deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete game history']);
                    }
                    break;
                    
                case 'update_history':
                    $historyId = intval($_POST['history_id'] ?? 0);
                    $gameStatus = $_POST['game_status'] ?? 'playing';
                    $stakeAmount = floatval($_POST['stake_amount'] ?? 0);
                    $prizeAmount = floatval($_POST['prize_amount'] ?? 0);
                    $winningPattern = $_POST['winning_pattern'] ?? null;
                    
                    if ($historyId <= 0) {
                        echo json_encode(['success' => false, 'message' => 'Invalid history ID']);
                        exit;
                    }
                    
                    if (updateGameHistory($historyId, $gameStatus, $stakeAmount, $prizeAmount, $winningPattern)) {
                        echo json_encode(['success' => true, 'message' => 'Game history updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update game history']);
                    }
                    break;
                    
                case 'bulk_delete':
                    $ids = json_decode($_POST['ids'] ?? '[]', true);
                    
                    if (empty($ids)) {
                        echo json_encode(['success' => false, 'message' => 'No records selected']);
                        exit;
                    }
                    
                    $deletedCount = bulkDeleteGameHistory($ids);
                    if ($deletedCount > 0) {
                        echo json_encode(['success' => true, 'message' => "$deletedCount records deleted successfully"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to delete records']);
                    }
                    break;
                    
                case 'bulk_export':
                    $ids = json_decode($_POST['ids'] ?? '[]', true);
                    
                    if (empty($ids)) {
                        echo json_encode(['success' => false, 'message' => 'No records selected']);
                        exit;
                    }
                    
                    $csvData = bulkExportGameHistory($ids);
                    if ($csvData) {
                        echo json_encode(['success' => true, 'csv_data' => $csvData]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to export records']);
                    }
                    break;
                    
                case 'bulk_update_status':
                    $ids = json_decode($_POST['ids'] ?? '[]', true);
                    $status = $_POST['status'] ?? 'playing';
                    
                    if (empty($ids)) {
                        echo json_encode(['success' => false, 'message' => 'No records selected']);
                        exit;
                    }
                    
                    $updatedCount = bulkUpdateGameHistoryStatus($ids, $status);
                    if ($updatedCount > 0) {
                        echo json_encode(['success' => true, 'message' => "$updatedCount records updated successfully"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to update records']);
                    }
                    break;
                    
                case 'export_history':
                    $filters = [
                        'game_id' => intval($_POST['game_id'] ?? 0),
                        'user_id' => intval($_POST['user_id'] ?? 0),
                        'status' => $_POST['status'] ?? 'all',
                        'date_from' => $_POST['date_from'] ?? '',
                        'date_to' => $_POST['date_to'] ?? ''
                    ];
                    
                    $csvData = exportGameHistoryCSV($filters);
                    if ($csvData) {
                        echo json_encode(['success' => true, 'csv_data' => $csvData]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to export game history']);
                    }
                    break;
                    
                case 'export_all_history':
                    $csvData = exportGameHistoryCSV([]);
                    if ($csvData) {
                        echo json_encode(['success' => true, 'csv_data' => $csvData]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to export all game history']);
                    }
                    break;
                    
                case 'clear_all_history':
                    $deletedCount = clearAllGameHistory();
                    if ($deletedCount >= 0) {
                        echo json_encode(['success' => true, 'message' => "$deletedCount records deleted successfully"]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to clear all game history']);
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

// Handle GET requests for detail view and print
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'get_detail':
            $historyId = intval($_GET['id'] ?? 0);
            if ($historyId > 0) {
                $record = getGameHistoryDetail($historyId);
                if (!empty($record)) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'record' => $record]);
                    exit;
                }
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Record not found']);
            exit;
            
        case 'print':
            $historyId = intval($_GET['id'] ?? 0);
            if ($historyId > 0) {
                $record = getGameHistoryDetail($historyId);
                if (!empty($record)) {
                    include 'includes/print_history.php';
                    exit;
                }
            }
            echo '<h1>Record not found</h1>';
            exit;
    }
}

// Get parameters
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
$gameId = isset($_GET['game_id']) ? intval($_GET['game_id']) : 0;
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$filters = [
    'game_id' => $gameId,
    'user_id' => $userId,
    'status' => $status,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'search' => $search
];

$history = getGameHistory($page, $limit, $filters);
$totalHistory = getGameHistoryCount($filters);
$pagination = getPaginationData($page, $limit, $totalHistory);
$games = getAllGames(1, 1000);
$users = getAllUsers();

// Functions
function getGameHistory(int $page = 1, int $limit = 20, array $filters = []): array {
    $conn = getConnection();
    $history = [];
    $offset = ($page - 1) * $limit;
    
    try {
        $sql = "
            SELECT gh.*, g.name as game_name, u.username, u.email,
                   c.serial as card_serial, cc.card_price
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            LEFT JOIN users u ON gh.user_id = u.id
            LEFT JOIN cards c ON gh.card_id = c.id
            LEFT JOIN confirmed_cards cc ON gh.confirmed_card_id = cc.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['game_id'])) {
            $sql .= " AND gh.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND gh.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND gh.game_status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND gh.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND gh.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        $sql .= " ORDER BY gh.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get game history error: " . $e->getMessage());
    }
    
    return $history;
}

function getGameHistoryCount(array $filters = []): int {
    $conn = getConnection();
    
    try {
        $sql = "
            SELECT COUNT(*) as count
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            LEFT JOIN users u ON gh.user_id = u.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['game_id'])) {
            $sql .= " AND gh.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND gh.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND gh.game_status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND gh.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND gh.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR g.name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['count'];
        
    } catch (Exception $e) {
        error_log("Get game history count error: " . $e->getMessage());
        return 0;
    }
}

function deleteGameHistory(int $historyId): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM game_history WHERE id = ?");
        $stmt->bind_param("i", $historyId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Delete game history error: " . $e->getMessage());
        return false;
    }
}

function updateGameHistory(int $historyId, string $gameStatus, float $stakeAmount, float $prizeAmount, ?string $winningPattern): bool {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("UPDATE game_history SET game_status = ?, stake_amount = ?, prize_amount = ?, winning_pattern = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sddsi", $gameStatus, $stakeAmount, $prizeAmount, $winningPattern, $historyId);
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Update game history error: " . $e->getMessage());
        return false;
    }
}

function bulkDeleteGameHistory(array $ids): int {
    $conn = getConnection();
    
    try {
        if (empty($ids)) {
            return 0;
        }
        
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $types = str_repeat('i', count($ids));
        
        $stmt = $conn->prepare("DELETE FROM game_history WHERE id IN ($placeholders)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        
        return $stmt->affected_rows;
        
    } catch (Exception $e) {
        error_log("Bulk delete game history error: " . $e->getMessage());
        return 0;
    }
}

function bulkExportGameHistory(array $ids): string {
    $conn = getConnection();
    
    try {
        if (empty($ids)) {
            return '';
        }
        
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $types = str_repeat('i', count($ids));
        
        $sql = "
            SELECT gh.*, g.name as game_name, u.username, u.email,
                   c.serial as card_serial, cc.card_price
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            LEFT JOIN users u ON gh.user_id = u.id
            LEFT JOIN cards c ON gh.card_id = c.id
            LEFT JOIN confirmed_cards cc ON gh.confirmed_card_id = cc.id
            WHERE gh.id IN ($placeholders)
            ORDER BY gh.created_at DESC
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $csv = "ID,Game Name,Username,Email,Card Serial,Stake Amount,Prize Amount,Game Status,Numbers Called,Bingo Achieved,Winning Pattern,Created At\n";
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%.2f,%.2f,%s,%s,%d,%s,%s\n",
                $row['id'],
                '"' . str_replace('"', '""', $row['game_name'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['username'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['email'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['card_serial'] ?? '') . '"',
                $row['stake_amount'],
                $row['prize_amount'],
                $row['game_status'] ?? '',
                '"' . str_replace('"', '""', $row['numbers_called'] ?? '') . '"',
                $row['bingo_achieved'],
                '"' . str_replace('"', '""', $row['winning_pattern'] ?? '') . '"',
                $row['created_at']
            );
        }
        
        return $csv;
        
    } catch (Exception $e) {
        error_log("Bulk export game history error: " . $e->getMessage());
        return '';
    }
}

function bulkUpdateGameHistoryStatus(array $ids, string $status): int {
    $conn = getConnection();
    
    try {
        if (empty($ids)) {
            return 0;
        }
        
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $types = str_repeat('i', count($ids)) . 's';
        $params = array_merge($ids, [$status]);
        
        $stmt = $conn->prepare("UPDATE game_history SET game_status = ?, updated_at = NOW() WHERE id IN ($placeholders)");
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        
        return $stmt->affected_rows;
        
    } catch (Exception $e) {
        error_log("Bulk update game history status error: " . $e->getMessage());
        return 0;
    }
}

function clearAllGameHistory(): int {
    $conn = getConnection();
    
    try {
        $stmt = $conn->prepare("DELETE FROM game_history");
        $stmt->execute();
        
        return $stmt->affected_rows;
        
    } catch (Exception $e) {
        error_log("Clear all game history error: " . $e->getMessage());
        return -1;
    }
}

function exportGameHistoryCSV(array $filters = []): string {
    $conn = getConnection();
    
    try {
        $sql = "
            SELECT gh.*, g.name as game_name, u.username, u.email,
                   c.serial as card_serial, cc.card_price
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            LEFT JOIN users u ON gh.user_id = u.id
            LEFT JOIN cards c ON gh.card_id = c.id
            LEFT JOIN confirmed_cards cc ON gh.confirmed_card_id = cc.id
            WHERE 1=1
        ";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['game_id'])) {
            $sql .= " AND gh.game_id = ?";
            $params[] = $filters['game_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND gh.user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $sql .= " AND gh.game_status = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND gh.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND gh.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
            $types .= 's';
        }
        
        $sql .= " ORDER BY gh.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $csv = "ID,Game Name,Username,Email,Card Serial,Stake Amount,Prize Amount,Game Status,Numbers Called,Bingo Achieved,Winning Pattern,Created At\n";
        
        while ($row = $result->fetch_assoc()) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%.2f,%.2f,%s,%s,%d,%s,%s\n",
                $row['id'],
                '"' . str_replace('"', '""', $row['game_name'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['username'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['email'] ?? '') . '"',
                '"' . str_replace('"', '""', $row['card_serial'] ?? '') . '"',
                $row['stake_amount'],
                $row['prize_amount'],
                $row['game_status'] ?? '',
                '"' . str_replace('"', '""', $row['numbers_called'] ?? '') . '"',
                $row['bingo_achieved'],
                '"' . str_replace('"', '""', $row['winning_pattern'] ?? '') . '"',
                $row['created_at']
            );
        }
        
        return $csv;
        
    } catch (Exception $e) {
        error_log("Export game history error: " . $e->getMessage());
        return '';
    }
}


function getGameHistoryDetail(int $historyId): array {
    $conn = getConnection();
    
    try {
        $sql = "
            SELECT gh.*, g.name as game_name, u.username, u.email, u.phone,
                   c.serial as card_serial, cc.card_price,
                   (SELECT COUNT(*) FROM game_history WHERE user_id = gh.user_id AND game_status = 'won') as total_wins,
                   (SELECT COUNT(*) FROM game_history WHERE user_id = gh.user_id) as total_games
            FROM game_history gh
            LEFT JOIN games g ON gh.game_id = g.id
            LEFT JOIN users u ON gh.user_id = u.id
            LEFT JOIN cards c ON gh.card_id = c.id
            LEFT JOIN confirmed_cards cc ON gh.confirmed_card_id = cc.id
            WHERE gh.id = ?
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $historyId);
        $stmt->execute();
        $result = $stmt->get_result();
        $record = $result->fetch_assoc() ?: [];
        
        // Ensure the new fields exist (for backward compatibility)
        if ($record && !isset($record['pattern_details'])) {
            $record['pattern_details'] = null;
        }
        if ($record && !isset($record['marked_numbers'])) {
            $record['marked_numbers'] = null;
        }
        
        return $record;
        
    } catch (Exception $e) {
        error_log("Get game history detail error: " . $e->getMessage());
        return [];
    }
}

function getAllUsers(): array {
    $conn = getConnection();
    $users = [];
    
    try {
        $stmt = $conn->prepare("SELECT id, username, email FROM users WHERE role = 'user' ORDER BY username");
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
    } catch (Exception $e) {
        error_log("Get all users error: " . $e->getMessage());
    }
    
    return $users;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game History - NetSA Bingo Admin</title>
    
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

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            background: var(--light-color);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark-color);
            border-bottom: 2px solid #e5e7eb;
        }

        .history-table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .history-table tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.won { background: rgba(16, 185, 129, 0.1); color: var(--success-color); }
        .status-badge.lost { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }
        .status-badge.playing { background: rgba(59, 130, 246, 0.1); color: var(--info-color); }
        .status-badge.abandoned { background: rgba(107, 114, 128, 0.1); color: #6b7280; }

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
        .btn-pattern { background: rgba(168, 85, 247, 0.1); color: #a855f7; }
        .btn-edit { background: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
        .btn-print { background: rgba(107, 114, 128, 0.1); color: #6b7280; }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

        /* Bingo Card Styles */
        .bingo-card-container {
            display: flex;
            justify-content: center;
            padding: 20px;
        }

        .bingo-card {
            display: grid;
            grid-template-rows: repeat(5, 1fr);
            gap: 8px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 500px;
        }

        .bingo-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }

        .bingo-cell {
            width: 70px;
            height: 70px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: white;
            font-weight: bold;
            transition: all 0.3s ease;
            position: relative;
        }

        .bingo-cell .cell-number {
            font-size: 20px;
            color: #495057;
        }

        .bingo-cell .cell-letter {
            font-size: 12px;
            color: #6c757d;
            position: absolute;
            top: 4px;
            left: 8px;
        }

        .bingo-cell.marked {
            background: linear-gradient(135deg, #28a745, #20c997);
            border-color: #28a745;
            color: white;
            transform: scale(0.95);
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }

        .bingo-cell.marked .cell-number {
            color: white;
            font-size: 24px;
        }

        .bingo-cell.marked .cell-letter {
            color: rgba(255, 255, 255, 0.8);
        }

        .bingo-cell.center-free {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            border-color: #ffc107;
            color: white;
            font-size: 16px;
            font-weight: bold;
        }

        .pattern-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .marked-numbers-list {
            max-height: 200px;
            overflow-y: auto;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        @media print {
            .modal-header, .modal-footer {
                display: none !important;
            }
            .bingo-card {
                box-shadow: none;
                border: 1px solid #000;
            }
        }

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
            .search-filters { flex-direction: column; align-items: stretch; }
        }

        @media (max-width: 768px) {
            .card-header { flex-direction: column; align-items: stretch; }
            .history-table { font-size: 0.875rem; }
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
            <h1 class="page-title">Game History</h1>
            <p class="text-muted">View historical data and results from completed games</p>
        </div>

        <!-- Filters -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Filters</h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-success" onclick="exportHistory()">
                        <i class="fas fa-download"></i> Export Filtered
                    </button>
                    <button class="btn btn-primary" onclick="exportAllHistory()">
                        <i class="fas fa-download"></i> Export All
                    </button>
                    <button class="btn btn-warning" onclick="clearAllHistory()">
                        <i class="fas fa-trash-alt"></i> Clear All
                    </button>
                    <button class="btn btn-secondary" onclick="clearFilters()">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                </div>
            </div>
            
            <form method="GET" class="search-filters">
                <select name="limit" class="form-select" onchange="this.form.submit()">
                    <option value="5" <?php echo $limit == 5 ? 'selected' : ''; ?>>5 per page</option>
                    <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10 per page</option>
                    <option value="20" <?php echo $limit == 20 ? 'selected' : ''; ?>>20 per page</option>
                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50 per page</option>
                </select>
                
                <select name="game_id" class="form-select">
                    <option value="">All Games</option>
                    <?php foreach ($games as $game): ?>
                        <option value="<?php echo $game['id']; ?>" <?php echo $gameId == $game['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($game['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="user_id" class="form-select">
                    <option value="">All Users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $userId == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="won" <?php echo $status === 'won' ? 'selected' : ''; ?>>Won</option>
                    <option value="lost" <?php echo $status === 'lost' ? 'selected' : ''; ?>>Lost</option>
                    <option value="playing" <?php echo $status === 'playing' ? 'selected' : ''; ?>>Playing</option>
                    <option value="abandoned" <?php echo $status === 'abandoned' ? 'selected' : ''; ?>>Abandoned</option>
                </select>
                
                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>" placeholder="From">
                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>" placeholder="To">
                
                <input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
        </div>

        <!-- History Table -->
        <div class="content-card">
            <div class="card-header">
                <h5 class="card-title">Game History Records</h5>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-info">Total: <?php echo $totalHistory; ?> records</span>
                    <span class="badge bg-secondary" id="selectedCount">0 selected</span>
                </div>
            </div>

            <!-- Bulk Actions -->
            <div class="bulk-actions mb-3" id="bulkActions" style="display: none;">
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-danger" onclick="bulkDelete()">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                    <button class="btn btn-success" onclick="bulkExport()">
                        <i class="fas fa-download"></i> Export Selected
                    </button>
                    <button class="btn btn-warning" onclick="bulkUpdateStatus()">
                        <i class="fas fa-edit"></i> Update Status
                    </button>
                    <button class="btn btn-primary" onclick="selectAllOnPage()">
                        <i class="fas fa-check-square"></i> Select All on Page
                    </button>
                    <button class="btn btn-secondary" onclick="clearSelection()">
                        <i class="fas fa-times"></i> Clear Selection
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" title="Select All">
                            </th>
                            <th>ID</th>
                            <th>Game Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Card Serial</th>
                            <th>Stake Amount</th>
                            <th>Prize Amount</th>
                            <th>Status</th>
                            <th>Numbers Called</th>
                            <th>Bingo</th>
                            <th>Winning Pattern</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($history)): ?>
                            <?php foreach ($history as $record): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="row-checkbox" value="<?php echo $record['id']; ?>" onchange="updateSelectAll()">
                                    </td>
                                    <td>#<?php echo $record['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['game_name'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['username'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['card_serial'] ?? 'N/A'); ?></td>
                                    <td><?php echo formatCurrency($record['stake_amount']); ?></td>
                                    <td><?php echo formatCurrency($record['prize_amount']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $record['game_status']; ?>">
                                            <?php echo ucfirst($record['game_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['numbers_called'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($record['bingo_achieved']): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle text-danger"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['winning_pattern'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($record['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="viewDetails(<?php echo $record['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (!empty($record['winning_pattern']) && $record['bingo_achieved']): ?>
                                                <button class="btn-action btn-pattern" onclick="viewWinningPattern(<?php echo $record['id']; ?>)" title="View Winning Pattern">
                                                    <i class="fas fa-trophy"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn-action btn-edit" onclick="editRecord(<?php echo $record['id']; ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action btn-print" onclick="printRecord(<?php echo $record['id']; ?>)" title="Print">
                                                <i class="fas fa-print"></i>
                                            </button>
                                            <button class="btn-action btn-delete" onclick="deleteHistory(<?php echo $record['id']; ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="14" class="text-center py-4">
                                    <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No game history found</p>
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
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&status=<?php echo $status; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <?php if ($i == $pagination['page']): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&status=<?php echo $status; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($pagination['has_next']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&game_id=<?php echo $gameId; ?>&user_id=<?php echo $userId; ?>&status=<?php echo $status; ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Detail View Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i>Game History Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printDetails()">
                        <i class="fas fa-print me-2"></i>Print Details
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Edit Game History
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="editContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" onclick="saveEdit()">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Winning Pattern Modal -->
    <div class="modal fade" id="patternModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-trophy me-2"></i>Winning Pattern Visualization
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="patternContent">
                    <!-- Bingo card will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printPattern()">
                        <i class="fas fa-print me-2"></i>Print Pattern
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        function clearFilters() {
            window.location.href = 'game-history.php';
        }

        function exportAllHistory() {
            Swal.fire({
                title: 'Export All Game History',
                text: 'This will export all game history records regardless of filters. Continue?',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Export All'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'export_all_history');
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Create download link
                            const blob = new Blob([data.csv_data], { type: 'text/csv' });
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = 'all_game_history_' + new Date().toISOString().split('T')[0] + '.csv';
                            document.body.appendChild(a);
                            a.click();
                            window.URL.revokeObjectURL(url);
                            document.body.removeChild(a);
                            
                            Swal.fire('Success', 'All game history exported successfully', 'success');
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to export all game history', 'error');
                    });
                }
            });
        }

        function clearAllHistory() {
            Swal.fire({
                title: 'Clear All Game History',
                text: 'Are you sure you want to delete ALL game history records? This action cannot be undone and will permanently delete all historical data.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Delete All Records',
                input: 'text',
                inputLabel: 'Type "DELETE ALL" to confirm',
                inputPlaceholder: 'DELETE ALL',
                inputValidator: (value) => {
                    if (value !== 'DELETE ALL') {
                        return 'You must type "DELETE ALL" to confirm this action';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'clear_all_history');
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to clear all game history', 'error');
                    });
                }
            });
        }

        function exportHistory() {
            const formData = new FormData();
            formData.append('action', 'export_history');
            formData.append('game_id', '<?php echo $gameId; ?>');
            formData.append('user_id', '<?php echo $userId; ?>');
            formData.append('status', '<?php echo $status; ?>');
            formData.append('date_from', '<?php echo $dateFrom; ?>');
            formData.append('date_to', '<?php echo $dateTo; ?>');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Create download link
                    const blob = new Blob([data.csv_data], { type: 'text/csv' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'game_history_' + new Date().toISOString().split('T')[0] + '.csv';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                    
                    Swal.fire('Success', 'Game history exported successfully', 'success');
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to export game history', 'error');
            });
        }

        function deleteHistory(historyId) {
            Swal.fire({
                title: 'Delete History Record',
                text: 'Are you sure you want to delete this history record? This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_history');
                    formData.append('history_id', historyId);
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete history record', 'error');
                    });
                }
            });
        }

        function viewDetails(historyId) {
            fetch('?action=get_detail&id=' + historyId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const record = data.record;
                        const numbersArray = record.numbers_called ? JSON.parse(record.numbers_called) : [];
                        
                        let html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary">Game Information</h6>
                                    <table class="table table-sm">
                                        <tr><td><strong>Game ID:</strong></td><td>${record.game_id}</td></tr>
                                        <tr><td><strong>Game Name:</strong></td><td>${record.game_name || 'N/A'}</td></tr>
                                        <tr><td><strong>History ID:</strong></td><td>#${record.id}</td></tr>
                                        <tr><td><strong>Status:</strong></td><td><span class="badge bg-${getStatusColor(record.game_status)}">${record.game_status}</span></td></tr>
                                        <tr><td><strong>Created:</strong></td><td>${new Date(record.created_at).toLocaleString()}</td></tr>
                                        <tr><td><strong>Completed:</strong></td><td>${record.completed_at ? new Date(record.completed_at).toLocaleString() : 'N/A'}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-primary">User Information</h6>
                                    <table class="table table-sm">
                                        <tr><td><strong>User ID:</strong></td><td>${record.user_id}</td></tr>
                                        <tr><td><strong>Username:</strong></td><td>${record.username || 'N/A'}</td></tr>
                                        <tr><td><strong>Email:</strong></td><td>${record.email || 'N/A'}</td></tr>
                                        <tr><td><strong>Phone:</strong></td><td>${record.phone || 'N/A'}</td></tr>
                                        <tr><td><strong>Total Games:</strong></td><td>${record.total_games || 0}</td></tr>
                                        <tr><td><strong>Total Wins:</strong></td><td>${record.total_wins || 0}</td></tr>
                                    </table>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6 class="text-primary">Card Information</h6>
                                    <table class="table table-sm">
                                        <tr><td><strong>Card ID:</strong></td><td>${record.card_id || 'N/A'}</td></tr>
                                        <tr><td><strong>Card Number:</strong></td><td>${record.card_number || 'N/A'}</td></tr>
                                        <tr><td><strong>Card Serial:</strong></td><td>${record.card_serial || 'N/A'}</td></tr>
                                        <tr><td><strong>Stake Amount:</strong></td><td>${formatCurrency(record.stake_amount)}</td></tr>
                                        <tr><td><strong>Prize Amount:</strong></td><td>${formatCurrency(record.prize_amount)}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-primary">Game Results</h6>
                                    <table class="table table-sm">
                                        <tr><td><strong>Bingo Achieved:</strong></td><td>${record.bingo_achieved ? '<i class="fas fa-check-circle text-success"></i> Yes' : '<i class="fas fa-times-circle text-danger"></i> No'}</td></tr>
                                        <tr><td><strong>Winning Pattern:</strong></td><td>${record.winning_pattern || 'N/A'}</td></tr>
                                        <tr><td><strong>Numbers Called:</strong></td><td>${numbersArray.length}</td></tr>
                                        <tr><td><strong>Game Duration:</strong></td><td>${calculateDuration(record.started_at, record.completed_at)}</td></tr>
                                    </table>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6 class="text-primary">Numbers Called</h6>
                                    <div class="d-flex flex-wrap gap-1">
                                        ${numbersArray.map(num => `<span class="badge bg-secondary">${num}</span>`).join('')}
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('detailContent').innerHTML = html;
                        new bootstrap.Modal(document.getElementById('detailModal')).show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load details', 'error');
                });
        }

        function editRecord(historyId) {
            fetch('?action=get_detail&id=' + historyId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const record = data.record;
                        
                        let html = `
                            <form id="editForm">
                                <input type="hidden" name="history_id" value="${record.id}">
                                <div class="mb-3">
                                    <label class="form-label">Game Status</label>
                                    <select name="game_status" class="form-select">
                                        <option value="playing" ${record.game_status === 'playing' ? 'selected' : ''}>Playing</option>
                                        <option value="won" ${record.game_status === 'won' ? 'selected' : ''}>Won</option>
                                        <option value="lost" ${record.game_status === 'lost' ? 'selected' : ''}>Lost</option>
                                        <option value="abandoned" ${record.game_status === 'abandoned' ? 'selected' : ''}>Abandoned</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Stake Amount</label>
                                    <input type="number" name="stake_amount" class="form-control" value="${record.stake_amount}" step="0.01">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Prize Amount</label>
                                    <input type="number" name="prize_amount" class="form-control" value="${record.prize_amount}" step="0.01">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Winning Pattern</label>
                                    <input type="text" name="winning_pattern" class="form-control" value="${record.winning_pattern || ''}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Add any notes about this game..."></textarea>
                                </div>
                            </form>
                        `;
                        
                        document.getElementById('editContent').innerHTML = html;
                        new bootstrap.Modal(document.getElementById('editModal')).show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load record for editing', 'error');
                });
        }

        function printRecord(historyId) {
            // Open print-friendly version
            const printWindow = window.open('?action=print&id=' + historyId, '_blank');
            if (printWindow) {
                printWindow.onload = function() {
                    printWindow.print();
                };
            } else {
                Swal.fire('Error', 'Failed to open print window', 'error');
            }
        }

        function printDetails() {
            window.print();
        }

        function saveEdit() {
            const form = document.getElementById('editForm');
            const formData = new FormData(form);
            formData.append('action', 'update_history');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success', data.message, 'success').then(() => {
                        bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to save changes', 'error');
            });
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'USD'
            }).format(amount || 0);
        }

        function getStatusColor(status) {
            const colors = {
                'won': 'success',
                'lost': 'danger',
                'playing': 'info',
                'abandoned': 'secondary'
            };
            return colors[status] || 'secondary';
        }

        function calculateDuration(start, end) {
            if (!start || !end) return 'N/A';
            const duration = new Date(end) - new Date(start);
            const minutes = Math.floor(duration / 60000);
            const seconds = Math.floor((duration % 60000) / 1000);
            return `${minutes}m ${seconds}s`;
        }

        function viewWinningPattern(historyId) {
            fetch('?action=get_detail&id=' + historyId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const record = data.record;
                        const markedNumbers = record.marked_numbers ? JSON.parse(record.marked_numbers) : [];
                        const patternDetails = record.pattern_details ? JSON.parse(record.pattern_details) : null;
                        
                        // Generate bingo card HTML
                        let cardHTML = `
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="text-center mb-3">
                                        <h4 class="text-success">Winning Pattern: ${record.winning_pattern}</h4>
                                        <p class="text-muted">Game ID: ${record.game_id} | User: ${record.username}</p>
                                    </div>
                                    <div class="bingo-card-container">
                                        <div class="bingo-card">
                        `;
                        
                        // Generate BINGO card with marked numbers
                        const bingoGrid = generateBingoGrid();
                        for (let row = 0; row < 5; row++) {
                            cardHTML += '<div class="bingo-row">';
                            for (let col = 0; col < 5; col++) {
                                const number = bingoGrid[row][col];
                                const isMarked = markedNumbers.includes(number);
                                const isCenter = row === 2 && col === 2;
                                const columnLetter = getColumnLetter(number);
                                
                                if (isCenter) {
                                    cardHTML += '<div class="bingo-cell center-free marked">FREE</div>';
                                } else {
                                    const cellClass = isMarked ? 'bingo-cell marked' : 'bingo-cell';
                                    cardHTML += `<div class="${cellClass}" data-number="${number}">
                                        <div class="cell-number">${number}</div>
                                        <div class="cell-letter">${columnLetter}</div>
                                    </div>`;
                                }
                            }
                            cardHTML += '</div>';
                        }
                        
                        cardHTML += `
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h6>Pattern Details</h6>
                                    <div class="pattern-info">
                                        <p><strong>Pattern Name:</strong> ${record.winning_pattern}</p>
                                        <p><strong>Marked Numbers:</strong> ${markedNumbers.length}</p>
                                        <p><strong>Numbers Called:</strong> ${record.numbers_called ? JSON.parse(record.numbers_called).length : 0}</p>
                                        <p><strong>Prize Amount:</strong> ${formatCurrency(record.prize_amount)}</p>
                                    </div>
                                    <h6 class="mt-3">Marked Numbers</h6>
                                    <div class="marked-numbers-list">
                                        ${markedNumbers.map(num => `<span class="badge bg-success me-1 mb-1">${num}</span>`).join('')}
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        document.getElementById('patternContent').innerHTML = cardHTML;
                        new bootstrap.Modal(document.getElementById('patternModal')).show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Failed to load winning pattern', 'error');
                });
        }

        function generateBingoGrid() {
            const grid = [];
            const numbers = {
                B: Array.from({length: 15}, (_, i) => i + 1),
                I: Array.from({length: 15}, (_, i) => i + 16),
                N: Array.from({length: 15}, (_, i) => i + 31),
                G: Array.from({length: 15}, (_, i) => i + 46),
                O: Array.from({length: 15}, (_, i) => i + 61)
            };
            
            // Shuffle each column
            Object.keys(numbers).forEach(key => {
                numbers[key] = numbers[key].sort(() => Math.random() - 0.5);
            });
            
            // Build 5x5 grid
            for (let row = 0; row < 5; row++) {
                grid[row] = [
                    numbers.B[row],
                    numbers.I[row],
                    row === 2 ? 0 : numbers.N[row], // Center is FREE
                    numbers.G[row],
                    numbers.O[row]
                ];
            }
            
            return grid;
        }

        function getColumnLetter(number) {
            if (number >= 1 && number <= 15) return 'B';
            if (number >= 16 && number <= 30) return 'I';
            if (number >= 31 && number <= 45) return 'N';
            if (number >= 46 && number <= 60) return 'G';
            if (number >= 61 && number <= 75) return 'O';
            return '';
        }

        function printPattern() {
            window.print();
        }

        // Bulk Action Functions
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.row-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            
            updateBulkActions();
        }

        function updateSelectAll() {
            const checkboxes = document.querySelectorAll('.row-checkbox');
            const selectAll = document.getElementById('selectAll');
            
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            const someChecked = Array.from(checkboxes).some(cb => cb.checked);
            
            selectAll.checked = allChecked;
            selectAll.indeterminate = someChecked && !allChecked;
            
            updateBulkActions();
        }

        function updateBulkActions() {
            const selectedCheckboxes = document.querySelectorAll('.row-checkbox:checked');
            const selectedCount = selectedCheckboxes.length;
            const bulkActions = document.getElementById('bulkActions');
            const selectedCountBadge = document.getElementById('selectedCount');
            
            selectedCountBadge.textContent = `${selectedCount} selected`;
            
            if (selectedCount > 0) {
                bulkActions.style.display = 'block';
            } else {
                bulkActions.style.display = 'none';
            }
        }

        function getSelectedIds() {
            const selectedCheckboxes = document.querySelectorAll('.row-checkbox:checked');
            return Array.from(selectedCheckboxes).map(cb => cb.value);
        }

        function selectAllOnPage() {
            const checkboxes = document.querySelectorAll('.row-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
            });
            
            const selectAll = document.getElementById('selectAll');
            selectAll.checked = true;
            
            updateBulkActions();
        }

        function clearSelection() {
            const checkboxes = document.querySelectorAll('.row-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            
            const selectAll = document.getElementById('selectAll');
            selectAll.checked = false;
            selectAll.indeterminate = false;
            
            updateBulkActions();
        }

        function bulkDelete() {
            const selectedIds = getSelectedIds();
            
            if (selectedIds.length === 0) {
                Swal.fire('Error', 'No records selected', 'error');
                return;
            }
            
            Swal.fire({
                title: 'Delete Selected Records',
                text: `Are you sure you want to delete ${selectedIds.length} history record(s)? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: `Delete ${selectedIds.length} Records`
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'bulk_delete');
                    formData.append('ids', JSON.stringify(selectedIds));
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to delete records', 'error');
                    });
                }
            });
        }

        function bulkExport() {
            const selectedIds = getSelectedIds();
            
            if (selectedIds.length === 0) {
                Swal.fire('Error', 'No records selected', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'bulk_export');
            formData.append('ids', JSON.stringify(selectedIds));
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Create download link
                    const blob = new Blob([data.csv_data], { type: 'text/csv' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'selected_game_history_' + new Date().toISOString().split('T')[0] + '.csv';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                    
                    Swal.fire('Success', 'Selected records exported successfully', 'success');
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to export records', 'error');
            });
        }

        function bulkUpdateStatus() {
            const selectedIds = getSelectedIds();
            
            if (selectedIds.length === 0) {
                Swal.fire('Error', 'No records selected', 'error');
                return;
            }
            
            Swal.fire({
                title: 'Update Status for Selected Records',
                html: `
                    <select id="bulkStatusSelect" class="form-select">
                        <option value="playing">Playing</option>
                        <option value="won">Won</option>
                        <option value="lost">Lost</option>
                        <option value="abandoned">Abandoned</option>
                    </select>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Update Status'
            }).then((result) => {
                if (result.isConfirmed) {
                    const newStatus = document.getElementById('bulkStatusSelect').value;
                    
                    const formData = new FormData();
                    formData.append('action', 'bulk_update_status');
                    formData.append('ids', JSON.stringify(selectedIds));
                    formData.append('status', newStatus);
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Failed to update status', 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>
