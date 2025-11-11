<?php
/**
 * View Card Details Page
 * URL: cards.php?action=view_card&id={card_id}
 */

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login.php');
    exit;
}

// Get card ID from URL
$cardId = intval($_GET['id'] ?? 0);
if ($cardId <= 0) {
    header('Location: cards.php');
    exit;
}

// Get card details
$card = getCardByIdAdmin($cardId);
if (!$card) {
    header('Location: cards.php');
    exit;
}

// Get game and round details
$conn = getConnection();
$game = null;
$round = null;

if ($card['game_id']) {
    $stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
    $stmt->bind_param("i", $card['game_id']);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
}

if ($card['round_id']) {
    $stmt = $conn->prepare("SELECT * FROM game_rounds WHERE id = ?");
    $stmt->bind_param("i", $card['round_id']);
    $stmt->execute();
    $round = $stmt->get_result()->fetch_assoc();
}

// Parse card grid
$cardGrid = json_decode($card['grid_json'], true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card #<?php echo $card['id']; ?> - NetSA Bingo Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
        }

        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin: 20px auto;
            max-width: 1200px;
            overflow: hidden;
        }

        .admin-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .card-details {
            padding: 30px;
        }

        .bingo-card-display {
            background: white;
            border: 3px solid var(--primary-color);
            border-radius: 15px;
            padding: 20px;
            margin: 20px auto;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .bingo-card-header {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 10px;
        }

        .bingo-card-header div {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            font-size: 1.2rem;
            border-radius: 8px;
        }

        .bingo-card-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }

        .bingo-card-cell {
            background: var(--light-color);
            border: 2px solid #e2e8f0;
            padding: 15px;
            text-align: center;
            font-weight: 600;
            font-size: 1.1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .bingo-card-cell:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.05);
        }

        .bingo-card-cell.free {
            background: var(--success-color);
            color: white;
            font-weight: bold;
        }

        .bingo-card-cell.selected {
            background: var(--warning-color);
            color: white;
            font-weight: bold;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .status-winner {
            background: var(--success-color);
            color: white;
        }

        .status-loser {
            background: var(--danger-color);
            color: white;
        }

        .status-pending {
            background: var(--warning-color);
            color: white;
        }

        .info-card {
            background: var(--light-color);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-edit {
            background: var(--primary-color);
            color: white;
        }

        .btn-delete {
            background: var(--danger-color);
            color: white;
        }

        .btn-back {
            background: var(--dark-color);
            color: white;
        }

        .btn-mark-winner {
            background: var(--success-color);
            color: white;
        }

        .btn-mark-loser {
            background: var(--warning-color);
            color: white;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-id-card"></i> Card Details</h1>
            <p class="mb-0">View and manage bingo card information</p>
        </div>

        <div class="card-details">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Card #<?php echo $card['id']; ?></h2>
                <a href="cards.php" class="btn-action btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Cards
                </a>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="info-card">
                        <h5><i class="fas fa-info-circle"></i> Basic Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Serial:</strong></td>
                                <td><code><?php echo htmlspecialchars($card['serial']); ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <?php if ($card['is_winner']): ?>
                                        <span class="status-badge status-winner">WINNER</span>
                                    <?php elseif ($card['is_lost']): ?>
                                        <span class="status-badge status-loser">LOST</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">PENDING</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Selected Number:</strong></td>
                                <td>
                                    <?php if ($card['selected_number']): ?>
                                        <span class="badge bg-info fs-6"><?php echo $card['selected_number']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not selected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td><?php echo date('M j, Y H:i:s', strtotime($card['created_at'])); ?></td>
                            </tr>
                            <?php if ($card['won_at']): ?>
                            <tr>
                                <td><strong>Won At:</strong></td>
                                <td><?php echo date('M j, Y H:i:s', strtotime($card['won_at'])); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-card">
                        <h5><i class="fas fa-gamepad"></i> Game Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Game:</strong></td>
                                <td>
                                    <?php if ($game): ?>
                                        <?php echo htmlspecialchars($game['name']); ?>
                                        <span class="badge bg-secondary ms-2"><?php echo ucfirst($game['status']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Round:</strong></td>
                                <td>
                                    <?php if ($round): ?>
                                        Round <?php echo $round['round_number']; ?>
                                        <span class="badge bg-secondary ms-2"><?php echo ucfirst($round['status']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>User:</strong></td>
                                <td>
                                    <?php if ($card['username']): ?>
                                        <strong><?php echo htmlspecialchars($card['username']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($card['email']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bingo-card-display">
                <div class="bingo-card-header">
                    <div>B</div>
                    <div>I</div>
                    <div>N</div>
                    <div>G</div>
                    <div>O</div>
                </div>
                <div class="bingo-card-grid">
                    <?php if ($cardGrid): ?>
                        <?php for ($row = 0; $row < 5; $row++): ?>
                            <?php foreach (['B', 'I', 'N', 'G', 'O'] as $letter): ?>
                                <?php
                                $value = $cardGrid[$letter][$row] ?? '';
                                $cellClass = 'bingo-card-cell';
                                if ($value === 'FREE') {
                                    $cellClass .= ' free';
                                } elseif ($value == $card['selected_number']) {
                                    $cellClass .= ' selected';
                                }
                                ?>
                                <div class="<?php echo $cellClass; ?>">
                                    <?php echo htmlspecialchars($value); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endfor; ?>
                    <?php else: ?>
                        <div class="bingo-card-cell" colspan="5">
                            <span class="text-muted">No card data available</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="action-buttons mt-4">
                <button class="btn-action btn-edit" onclick="editCard()">
                    <i class="fas fa-edit"></i> Edit Card
                </button>
                
                <?php if (!$card['is_winner'] && !$card['is_lost']): ?>
                    <button class="btn-action btn-mark-winner" onclick="markAsWinner()">
                        <i class="fas fa-trophy"></i> Mark as Winner
                    </button>
                    <button class="btn-action btn-mark-loser" onclick="markAsLoser()">
                        <i class="fas fa-times"></i> Mark as Loser
                    </button>
                <?php endif; ?>
                
                <button class="btn-action btn-delete" onclick="deleteCard()">
                    <i class="fas fa-trash"></i> Delete Card
                </button>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        function editCard() {
            // Redirect to edit page or open edit modal
            window.location.href = `cards.php?action=edit_card&id=<?php echo $card['id']; ?>`;
        }

        function markAsWinner() {
            Swal.fire({
                title: 'Mark as Winner',
                text: 'Mark this card as a winner?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark as winner',
                confirmButtonColor: '#10b981'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'mark_winner');
                    formData.append('card_id', <?php echo $card['id']; ?>);
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        function markAsLoser() {
            Swal.fire({
                title: 'Mark as Loser',
                text: 'Mark this card as lost?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark as loser',
                confirmButtonColor: '#f59e0b'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'mark_loser');
                    formData.append('card_id', <?php echo $card['id']; ?>);
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }

        function deleteCard() {
            Swal.fire({
                title: 'Delete Card',
                text: 'Delete this card? This action cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it',
                confirmButtonColor: '#ef4444'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'delete_card');
                    formData.append('card_id', <?php echo $card['id']; ?>);
                    
                    fetch('cards.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Success', data.message, 'success');
                            setTimeout(() => window.location.href = 'cards.php', 1500);
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
