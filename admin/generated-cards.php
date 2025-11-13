<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/pregenerated_card_functions.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

$currentUser = getCurrentUser();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'regenerate_card':
            $cardNumber = (int)$_POST['card_number'];
            if ($cardNumber >= 1 && $cardNumber <= 150) {
                try {
                    $conn = getConnection();
                    $cardData = generateBingoCard($cardNumber);
                    $cardJson = json_encode($cardData);
                    $stmt = $conn->prepare("UPDATE pregenerated_cards SET card_data = ?, updated_at = NOW() WHERE card_number = ?");
                    $stmt->bind_param("si", $cardJson, $cardNumber);
                    $stmt->execute();
                    echo json_encode(['success' => true, 'message' => "Card #$cardNumber regenerated", 'card_data' => $cardData]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid card number']);
            }
            exit;
            
        case 'regenerate_all':
            try {
                $conn = getConnection();
                $generated = 0;
                for ($i = 1; $i <= 150; $i++) {
                    $cardData = generateBingoCard($i);
                    $cardJson = json_encode($cardData);
                    $stmt = $conn->prepare("INSERT INTO pregenerated_cards (card_number, card_data) VALUES (?, ?) ON DUPLICATE KEY UPDATE card_data = ?, updated_at = NOW()");
                    $stmt->bind_param("iss", $i, $cardJson, $cardJson);
                    $stmt->execute();
                    $generated++;
                }
                echo json_encode(['success' => true, 'message' => "Regenerated $generated cards", 'generated' => $generated]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
            
        case 'delete_card':
            $cardNumber = (int)$_POST['card_number'];
            if ($cardNumber >= 1 && $cardNumber <= 150) {
                try {
                    $conn = getConnection();
                    $stmt = $conn->prepare("DELETE FROM pregenerated_cards WHERE card_number = ?");
                    $stmt->bind_param("i", $cardNumber);
                    $stmt->execute();
                    echo json_encode(['success' => true, 'message' => "Card #$cardNumber deleted"]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            }
            exit;
            
        case 'get_card':
            $cardNumber = (int)$_POST['card_number'];
            if ($cardNumber >= 1 && $cardNumber <= 150) {
                $cardData = getPregeneratedCardData($cardNumber);
                if ($cardData) {
                    echo json_encode(['success' => true, 'card_data' => $cardData]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid card number']);
            }
            exit;
            
        case 'edit_card':
            $cardNumber = (int)$_POST['card_number'];
            if ($cardNumber >= 1 && $cardNumber <= 150) {
                try {
                    // Get card data from POST
                    $cardData = [
                        'B' => [
                            (int)$_POST['B0'],
                            (int)$_POST['B1'],
                            (int)$_POST['B2'],
                            (int)$_POST['B3'],
                            (int)$_POST['B4']
                        ],
                        'I' => [
                            (int)$_POST['I0'],
                            (int)$_POST['I1'],
                            (int)$_POST['I2'],
                            (int)$_POST['I3'],
                            (int)$_POST['I4']
                        ],
                        'N' => [
                            (int)$_POST['N0'],
                            (int)$_POST['N1'],
                            'FREE',
                            (int)$_POST['N3'],
                            (int)$_POST['N4']
                        ],
                        'G' => [
                            (int)$_POST['G0'],
                            (int)$_POST['G1'],
                            (int)$_POST['G2'],
                            (int)$_POST['G3'],
                            (int)$_POST['G4']
                        ],
                        'O' => [
                            (int)$_POST['O0'],
                            (int)$_POST['O1'],
                            (int)$_POST['O2'],
                            (int)$_POST['O3'],
                            (int)$_POST['O4']
                        ]
                    ];
                    
                    // Validate ranges
                    foreach ($cardData['B'] as $val) {
                        if ($val < 1 || $val > 15) {
                            echo json_encode(['success' => false, 'message' => 'B column values must be 1-15']);
                            exit;
                        }
                    }
                    foreach ($cardData['I'] as $val) {
                        if ($val < 16 || $val > 30) {
                            echo json_encode(['success' => false, 'message' => 'I column values must be 16-30']);
                            exit;
                        }
                    }
                    if ((int)$_POST['N0'] < 31 || (int)$_POST['N0'] > 45 || 
                        (int)$_POST['N1'] < 31 || (int)$_POST['N1'] > 45 ||
                        (int)$_POST['N3'] < 31 || (int)$_POST['N3'] > 45 ||
                        (int)$_POST['N4'] < 31 || (int)$_POST['N4'] > 45) {
                        echo json_encode(['success' => false, 'message' => 'N column values must be 31-45']);
                        exit;
                    }
                    foreach ($cardData['G'] as $val) {
                        if ($val < 46 || $val > 60) {
                            echo json_encode(['success' => false, 'message' => 'G column values must be 46-60']);
                            exit;
                        }
                    }
                    foreach ($cardData['O'] as $val) {
                        if ($val < 61 || $val > 75) {
                            echo json_encode(['success' => false, 'message' => 'O column values must be 61-75']);
                            exit;
                        }
                    }
                    
                    // Update in database
                    $conn = getConnection();
                    $cardJson = json_encode($cardData);
                    $stmt = $conn->prepare("UPDATE pregenerated_cards SET card_data = ?, updated_at = NOW() WHERE card_number = ?");
                    $stmt->bind_param("si", $cardJson, $cardNumber);
                    $stmt->execute();
                    
                    echo json_encode(['success' => true, 'message' => "Card #$cardNumber updated successfully"]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid card number']);
            }
            exit;
    }
}

$status = checkPregeneratedCardsStatus();
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;
$searchNumber = isset($_GET['search']) ? (int)$_GET['search'] : null;

$conn = getConnection();
$cards = [];
$totalCards = 0;

try {
    if ($searchNumber) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pregenerated_cards WHERE card_number = ?");
        $stmt->bind_param("i", $searchNumber);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pregenerated_cards");
    }
    $stmt->execute();
    $totalCards = $stmt->get_result()->fetch_assoc()['total'];
    
    if ($searchNumber) {
        $stmt = $conn->prepare("SELECT * FROM pregenerated_cards WHERE card_number = ? ORDER BY card_number ASC");
        $stmt->bind_param("i", $searchNumber);
    } else {
        $stmt = $conn->prepare("SELECT * FROM pregenerated_cards ORDER BY card_number ASC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $perPage, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['card_data'] = json_decode($row['card_data'], true);
        $cards[] = $row;
    }
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
}

$totalPages = ceil($totalCards / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pre-Generated Cards - NetSA Bingo Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --dark-color: #1f2937;
            --sidebar-width: 280px;
            --header-height: 70px;
        }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; padding-top: var(--header-height); }
        .main-content { margin-left: var(--sidebar-width); padding: 2rem; min-height: calc(100vh - var(--header-height)); transition: margin-left 0.3s; }
        .page-header { background: white; border-radius: 16px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-title { font-size: 1.75rem; font-weight: 700; color: var(--dark-color); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.75rem; }
        .page-title i { color: var(--primary-color); }
        .status-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .status-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); position: relative; overflow: hidden; }
        .status-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
        .status-card.primary::before { background: var(--primary-color); }
        .status-card.success::before { background: var(--success-color); }
        .status-card.warning::before { background: var(--warning-color); }
        .status-card.info::before { background: var(--info-color); }
        .status-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 1rem; }
        .status-icon.primary { background: rgba(99,102,241,0.1); color: var(--primary-color); }
        .status-icon.success { background: rgba(16,185,129,0.1); color: var(--success-color); }
        .status-icon.warning { background: rgba(245,158,11,0.1); color: var(--warning-color); }
        .status-icon.info { background: rgba(59,130,246,0.1); color: var(--info-color); }
        .status-value { font-size: 2rem; font-weight: 700; color: var(--dark-color); margin-bottom: 0.25rem; }
        .status-label { color: #6b7280; font-size: 0.875rem; font-weight: 500; }
        .action-bar { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; }
        .search-box { flex: 1; min-width: 250px; max-width: 400px; }
        .search-input { width: 100%; padding: 0.75rem 1rem; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 0.9rem; transition: all 0.3s; }
        .search-input:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
        .action-buttons { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .btn-custom { padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 500; font-size: 0.9rem; border: none; cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; }
        .btn-primary-custom { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(99,102,241,0.4); color: white; }
        .btn-success-custom { background: var(--success-color); color: white; }
        .btn-success-custom:hover { background: #059669; transform: translateY(-2px); }
        .btn-secondary-custom { background: white; color: var(--dark-color); border: 1px solid #e5e7eb; }
        .btn-secondary-custom:hover { background: #f3f4f6; border-color: var(--primary-color); }
        .table-container { background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow-x: auto; margin-bottom: 2rem; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; }
        .data-table th { padding: 1rem; text-align: left; font-weight: 600; font-size: 0.875rem; white-space: nowrap; }
        .data-table tbody tr { border-bottom: 1px solid #f3f4f6; transition: all 0.3s; }
        .data-table tbody tr:hover { background: #f9fafb; }
        .data-table td { padding: 1rem; font-size: 0.875rem; vertical-align: middle; }
        .card-number-cell { display: flex; align-items: center; }
        .badge-number { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 0.4rem 0.8rem; border-radius: 6px; font-weight: 700; font-size: 0.9rem; }
        .card-preview-mini { background: #e7edf4; border-radius: 6px; padding: 0.5rem; }
        .preview-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 2px; }
        .preview-cell { background: white; border: 1px solid #cbd5e1; padding: 4px; text-align: center; font-size: 0.65rem; font-weight: 600; color: #1a202c; border-radius: 2px; }
        .preview-cell.free { background: #1e3a5f; color: white; font-size: 0.55rem; }
        .column-values { font-size: 0.8rem; color: #4b5563; font-weight: 500; }
        .date-cell { display: flex; align-items: center; gap: 0.5rem; color: #6b7280; font-size: 0.8rem; }
        .date-cell i { color: var(--primary-color); }
        .action-buttons-cell { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s; font-size: 0.85rem; }
        .action-btn.view-btn { background: rgba(59,130,246,0.1); color: var(--info-color); }
        .action-btn.view-btn:hover { background: var(--info-color); color: white; transform: scale(1.1); }
        .action-btn.edit-btn { background: rgba(139,92,246,0.1); color: var(--secondary-color); }
        .action-btn.edit-btn:hover { background: var(--secondary-color); color: white; transform: scale(1.1); }
        .action-btn.regenerate-btn { background: rgba(245,158,11,0.1); color: var(--warning-color); }
        .action-btn.regenerate-btn:hover { background: var(--warning-color); color: white; transform: scale(1.1); }
        .action-btn.duplicate-btn { background: rgba(16,185,129,0.1); color: var(--success-color); }
        .action-btn.duplicate-btn:hover { background: var(--success-color); color: white; transform: scale(1.1); }
        .action-btn.delete-btn { background: rgba(239,68,68,0.1); color: var(--danger-color); }
        .action-btn.delete-btn:hover { background: var(--danger-color); color: white; transform: scale(1.1); }
        .pagination-container { display: flex; justify-content: center; margin-top: 2rem; }
        .pagination { display: flex; gap: 0.5rem; list-style: none; }
        .page-link-custom { padding: 0.5rem 1rem; border-radius: 6px; background: white; color: var(--dark-color); text-decoration: none; border: 1px solid #e5e7eb; transition: all 0.3s; }
        .page-link-custom:hover { background: var(--primary-color); color: white; border-color: var(--primary-color); }
        .page-link-custom.active { background: var(--primary-color); color: white; border-color: var(--primary-color); }
        .empty-state { background: white; border-radius: 12px; padding: 4rem 2rem; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .empty-state i { font-size: 4rem; color: #d1d5db; margin-bottom: 1rem; }
        .empty-state h4 { color: var(--dark-color); margin-bottom: 0.5rem; }
        .empty-state p { color: #6b7280; margin-bottom: 1.5rem; }
        @media (max-width: 1200px) { .main-content { margin-left: 80px; } }
        @media (max-width: 992px) { .main-content { margin-left: 0; padding: 1rem; } }
        @media (max-width: 768px) { .action-bar { flex-direction: column; align-items: stretch; } .search-box { max-width: 100%; } .data-table { font-size: 0.75rem; } .data-table th, .data-table td { padding: 0.75rem 0.5rem; } }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title"><i class="fas fa-id-card"></i> Pre-Generated Cards Management</h1>
            <p class="page-subtitle">Manage the 150 unique pre-generated bingo cards</p>
        </div>

        <div class="status-cards">
            <div class="status-card primary">
                <div class="status-icon primary"><i class="fas fa-database"></i></div>
                <div class="status-value"><?php echo $status['card_count']; ?></div>
                <div class="status-label">Total Cards</div>
            </div>
            <div class="status-card <?php echo $status['initialized'] ? 'success' : 'warning'; ?>">
                <div class="status-icon <?php echo $status['initialized'] ? 'success' : 'warning'; ?>">
                    <i class="fas fa-<?php echo $status['initialized'] ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                </div>
                <div class="status-value"><?php echo $status['initialized'] ? 'Active' : 'Inactive'; ?></div>
                <div class="status-label">System Status</div>
            </div>
            <div class="status-card info">
                <div class="status-icon info"><i class="fas fa-list-ol"></i></div>
                <div class="status-value">1-150</div>
                <div class="status-label">Card Range</div>
            </div>
            <div class="status-card success">
                <div class="status-icon success"><i class="fas fa-shield-alt"></i></div>
                <div class="status-value">Unique</div>
                <div class="status-label">Card Type</div>
            </div>
        </div>

        <div class="action-bar">
            <div class="search-box">
                <form method="GET">
                    <input type="number" name="search" class="search-input" placeholder="Search card number (1-150)..." min="1" max="150" value="<?php echo $searchNumber ?? ''; ?>">
                </form>
            </div>
            <div class="action-buttons">
                <?php if ($searchNumber): ?>
                    <a href="generated-cards.php" class="btn-custom btn-secondary-custom"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
                <button class="btn-custom btn-success-custom" onclick="regenerateAllCards()"><i class="fas fa-sync-alt"></i> Regenerate All</button>
                <a href="../test_pregenerated_cards.php" target="_blank" class="btn-custom btn-primary-custom"><i class="fas fa-vial"></i> Test</a>
            </div>
        </div>

        <?php if (empty($cards)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h4>No Cards Found</h4>
                <p><?php echo $searchNumber ? "Card #$searchNumber not found" : "System not initialized"; ?></p>
                <button class="btn-custom btn-primary-custom" onclick="regenerateAllCards()"><i class="fas fa-plus-circle"></i> Generate 150 Cards</button>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Card #</th>
                            <th style="width: 300px;">Card Preview</th>
                            <th>B Column</th>
                            <th>I Column</th>
                            <th>N Column</th>
                            <th>G Column</th>
                            <th>O Column</th>
                            <th style="width: 120px;">Created</th>
                            <th style="width: 120px;">Updated</th>
                            <th style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cards as $card): ?>
                            <tr id="row-<?php echo $card['card_number']; ?>">
                                <td>
                                    <div class="card-number-cell">
                                        <span class="badge-number">#<?php echo $card['card_number']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="card-preview-mini">
                                        <div class="preview-grid">
                                            <?php for ($row = 0; $row < 5; $row++): ?>
                                                <span class="preview-cell"><?php echo $card['card_data']['B'][$row]; ?></span>
                                                <span class="preview-cell"><?php echo $card['card_data']['I'][$row]; ?></span>
                                                <span class="preview-cell <?php echo $card['card_data']['N'][$row] === 'FREE' ? 'free' : ''; ?>"><?php echo $card['card_data']['N'][$row]; ?></span>
                                                <span class="preview-cell"><?php echo $card['card_data']['G'][$row]; ?></span>
                                                <span class="preview-cell"><?php echo $card['card_data']['O'][$row]; ?></span>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="column-values"><?php echo implode(', ', $card['card_data']['B']); ?></div></td>
                                <td><div class="column-values"><?php echo implode(', ', $card['card_data']['I']); ?></div></td>
                                <td><div class="column-values"><?php echo implode(', ', $card['card_data']['N']); ?></div></td>
                                <td><div class="column-values"><?php echo implode(', ', $card['card_data']['G']); ?></div></td>
                                <td><div class="column-values"><?php echo implode(', ', $card['card_data']['O']); ?></div></td>
                                <td>
                                    <div class="date-cell">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M j, Y', strtotime($card['created_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="date-cell">
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('M j, H:i', strtotime($card['updated_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons-cell">
                                        <button class="action-btn view-btn" onclick="viewCardModal(<?php echo $card['card_number']; ?>)" title="View Full Card">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn edit-btn" onclick="editCard(<?php echo $card['card_number']; ?>)" title="Edit Card">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn regenerate-btn" onclick="regenerateCard(<?php echo $card['card_number']; ?>)" title="Regenerate">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                        <button class="action-btn duplicate-btn" onclick="duplicateCard(<?php echo $card['card_number']; ?>)" title="Duplicate">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <button class="action-btn delete-btn" onclick="deleteCard(<?php echo $card['card_number']; ?>)" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1 && !$searchNumber): ?>
                <div class="pagination-container">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li><a href="?page=<?php echo $page - 1; ?>" class="page-link-custom"><i class="fas fa-chevron-left"></i></a></li>
                        <?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li><a href="?page=<?php echo $i; ?>" class="page-link-custom <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a></li>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <li><a href="?page=<?php echo $page + 1; ?>" class="page-link-custom"><i class="fas fa-chevron-right"></i></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // View Card in Modal
        function viewCardModal(cardNumber) {
            Swal.fire({
                title: `Card #${cardNumber} - Full View`,
                html: `
                    <div style="background: #e7edf4; border-radius: 12px; padding: 1.5rem; max-width: 500px; margin: 0 auto;">
                        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-bottom: 12px;">
                            <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; font-weight: 700; padding: 10px; border-radius: 8px; text-align: center;">B</div>
                            <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; font-weight: 700; padding: 10px; border-radius: 8px; text-align: center;">I</div>
                            <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; font-weight: 700; padding: 10px; border-radius: 8px; text-align: center;">N</div>
                            <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; font-weight: 700; padding: 10px; border-radius: 8px; text-align: center;">G</div>
                            <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; font-weight: 700; padding: 10px; border-radius: 8px; text-align: center;">O</div>
                        </div>
                        <div id="cardGridView" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px;">
                            <div style="text-align: center; padding: 1rem;">Loading...</div>
                        </div>
                    </div>
                `,
                width: 600,
                showCloseButton: true,
                showConfirmButton: false,
                didOpen: () => {
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=get_card&card_number=${cardNumber}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const card = data.card_data;
                            let html = '';
                            for (let row = 0; row < 5; row++) {
                                html += `<div style="background: white; border: 2px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; font-weight: 600; font-size: 1.1rem;">${card.B[row]}</div>`;
                                html += `<div style="background: white; border: 2px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; font-weight: 600; font-size: 1.1rem;">${card.I[row]}</div>`;
                                html += `<div style="background: ${card.N[row] === 'FREE' ? '#1e3a5f' : 'white'}; color: ${card.N[row] === 'FREE' ? 'white' : '#1a202c'}; border: 2px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; font-weight: 600; font-size: ${card.N[row] === 'FREE' ? '0.9rem' : '1.1rem'};">${card.N[row]}</div>`;
                                html += `<div style="background: white; border: 2px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; font-weight: 600; font-size: 1.1rem;">${card.G[row]}</div>`;
                                html += `<div style="background: white; border: 2px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; font-weight: 600; font-size: 1.1rem;">${card.O[row]}</div>`;
                            }
                            document.getElementById('cardGridView').innerHTML = html;
                        }
                    });
                }
            });
        }

        // Edit Card
        function editCard(cardNumber) {
            Swal.fire({
                title: `Edit Card #${cardNumber}`,
                html: `
                    <div style="text-align: left;">
                        <p style="color: #6b7280; margin-bottom: 1rem;">Edit individual cell values for this card</p>
                        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px;">
                            <label style="font-weight: 600; font-size: 0.875rem;">B (1-15)</label>
                            <label style="font-weight: 600; font-size: 0.875rem;">I (16-30)</label>
                            <label style="font-weight: 600; font-size: 0.875rem;">N (31-45)</label>
                            <label style="font-weight: 600; font-size: 0.875rem;">G (46-60)</label>
                            <label style="font-weight: 600; font-size: 0.875rem;">O (61-75)</label>
                        </div>
                        <div id="editGrid"></div>
                    </div>
                `,
                width: 700,
                showCancelButton: true,
                confirmButtonText: 'Save Changes',
                confirmButtonColor: '#8b5cf6',
                didOpen: () => {
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=get_card&card_number=${cardNumber}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const card = data.card_data;
                            let html = '<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-top: 1rem;">';
                            const columns = ['B', 'I', 'N', 'G', 'O'];
                            for (let row = 0; row < 5; row++) {
                                columns.forEach(col => {
                                    const value = card[col][row];
                                    const isDisabled = value === 'FREE' ? 'disabled' : '';
                                    html += `<input type="text" id="${col}${row}" value="${value}" ${isDisabled} style="padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px; text-align: center; font-weight: 600;" />`;
                                });
                            }
                            html += '</div>';
                            document.getElementById('editGrid').innerHTML = html;
                        }
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Collect all values from inputs
                    const columns = ['B', 'I', 'N', 'G', 'O'];
                    let formData = `action=edit_card&card_number=${cardNumber}`;
                    
                    for (let row = 0; row < 5; row++) {
                        columns.forEach(col => {
                            const input = document.getElementById(`${col}${row}`);
                            if (input && !input.disabled) {
                                formData += `&${col}${row}=${input.value}`;
                            }
                        });
                    }
                    
                    Swal.fire({title: 'Saving changes...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                    
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error!', 'Failed to save changes', 'error');
                    });
                }
            });
        }

        // Duplicate Card
        function duplicateCard(cardNumber) {
            Swal.fire({
                title: 'Duplicate Card?',
                html: `
                    <p>Select a target card number to copy Card #${cardNumber} to:</p>
                    <input type="number" id="targetCardNumber" class="swal2-input" placeholder="Enter card number (1-150)" min="1" max="150" style="width: 80%;">
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Duplicate',
                preConfirm: () => {
                    const target = document.getElementById('targetCardNumber').value;
                    if (!target || target < 1 || target > 150) {
                        Swal.showValidationMessage('Please enter a valid card number (1-150)');
                        return false;
                    }
                    return target;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const targetNumber = result.value;
                    Swal.fire({title: 'Duplicating card...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                    
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=get_card&card_number=${cardNumber}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const card = data.card_data;
                            // Build form data with all card values
                            let formData = `action=edit_card&card_number=${targetNumber}`;
                            const columns = ['B', 'I', 'N', 'G', 'O'];
                            for (let row = 0; row < 5; row++) {
                                columns.forEach(col => {
                                    if (col === 'N' && row === 2) {
                                        // Skip FREE cell
                                        return;
                                    }
                                    formData += `&${col}${row}=${card[col][row]}`;
                                });
                            }
                            
                            return fetch('generated-cards.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                body: formData
                            });
                        } else {
                            throw new Error(data.message || 'Failed to get source card');
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', `Card #${cardNumber} duplicated to Card #${targetNumber}`, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error!', error.message || 'Failed to duplicate card', 'error');
                    });
                }
            });
        }

        // Regenerate Single Card
        function regenerateCard(cardNumber) {
            Swal.fire({
                title: 'Regenerate Card?',
                text: `This will create a new random card for #${cardNumber}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, regenerate!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({title: 'Regenerating...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=regenerate_card&card_number=${cardNumber}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Regenerate All Cards
        function regenerateAllCards() {
            Swal.fire({
                title: 'Regenerate All Cards?',
                text: 'This will regenerate all 150 cards. This may take a moment.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, regenerate all!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({title: 'Generating 150 cards...', text: 'Please wait', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'action=regenerate_all'
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    });
                }
            });
        }

        // Delete Card
        function deleteCard(cardNumber) {
            Swal.fire({
                title: 'Delete Card?',
                text: `Card #${cardNumber} will be permanently deleted`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({title: 'Deleting...', allowOutsideClick: false, didOpen: () => Swal.showLoading()});
                    fetch('generated-cards.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `action=delete_card&card_number=${cardNumber}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Deleted!', data.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Error!', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
