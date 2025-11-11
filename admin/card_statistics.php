<?php
/**
 * Card Statistics and User Tracking
 * Shows card selection statistics, win/lose tracking with dates
 */

require_once __DIR__ . '/../config/database.php';

echo "<h2>📊 Card Statistics & User Tracking</h2>\n";

try {
    $conn = getConnection();
    
    // Get card statistics with user counts and win/lose status
    echo "<h3>🎯 Card Selection Statistics</h3>\n";
    
    $sql = "
        SELECT 
            c.id,
            c.serial,
            c.selected_number,
            c.is_winner,
            c.is_lost,
            c.won_at,
            c.created_at,
            g.name as game_name,
            gr.round_number,
            u.username as assigned_user,
            COUNT(DISTINCT c2.id) as total_cards_in_round,
            COUNT(DISTINCT CASE WHEN c2.selected_number IS NOT NULL THEN c2.id END) as cards_with_selections,
            COUNT(DISTINCT CASE WHEN c2.is_winner = 1 THEN c2.id END) as winners_in_round,
            COUNT(DISTINCT CASE WHEN c2.is_lost = 1 THEN c2.id END) as losers_in_round
        FROM cards c
        LEFT JOIN games g ON c.game_id = g.id
        LEFT JOIN game_rounds gr ON c.round_id = gr.id
        LEFT JOIN users u ON c.user_id = u.id
        LEFT JOIN cards c2 ON c.round_id = c2.round_id
        WHERE c.selected_number IS NOT NULL
        GROUP BY c.id
        ORDER BY c.created_at DESC
        LIMIT 50
    ";
    
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "<style>
            .stats-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            .stats-table th {
                background: #4a5568;
                color: white;
                padding: 12px;
                text-align: left;
                font-weight: bold;
            }
            .stats-table td {
                padding: 10px;
                border-bottom: 1px solid #ddd;
            }
            .stats-table tr:hover {
                background: #f5f5f5;
            }
            .winner-badge {
                background: #28a745                color: white;
                padding: 4px 8px;
                border-radius: 4px;
                font-weight: bold;
            }
            .loser-badge {
                background: #dc3545;
                color: white;
                padding: 4px 8px;
                border-radius: 4px;
                font-weight: bold;
            }
            .pending-badge {
                background: #ffc107;
                color: #333;
                padding: 4px 8px;
                border-radius: 4px;
                font-weight: bold;
            }
            .winner-row {
                background: #d4edda !important;
            }
            .loser-row {
                background: #f8d7da !important;
            }
        </style>";
        
        echo "<table class='stats-table'>\n";
        echo "<tr>
            <th>Card ID</th>
            <th>Serial</th>
            <th>Game</th>
            <th>Round</th>
            <th>Selected #</th>
            <th>User</th>
            <th>Status</th>
            <th>Won At</th>
            <th>Created</th>
            <th>Round Stats</th>
            <th>Actions</th>
        </tr>\n";
        
        while ($row = $result->fetch_assoc()) {
            $statusClass = '';
            $statusBadge = '';
            
            if ($row['is_winner']) {
                $statusClass = 'winner-row';
                $statusBadge = '<span class="winner-badge">WINNER</span>';
            } elseif ($row['is_lost']) {
                $statusClass = 'loser-row';
                $statusBadge = '<span class="loser-badge">LOST</span>';
            } else {
                $statusBadge = '<span class="pending-badge">PENDING</span>';
            }
            
            $wonAt = $row['won_at'] ? date('M j d, Y H:i', strtotime($row['won_at'])) : 'N/A';
            $createdAt = date('M, d Y Y', strtotime($row['created_at']));
            
            $roundStats = "Total: {$row['total_cards_in_round']} | ";
            $roundStats .= "Selected: {$row['cards_with_selections']} | ";
            $roundStats .= "Winners: {$row['winners_in_round']} | ";
            $roundStats .= "Losers: {$row['losers_in_round']}";
            
            echo "<tr class='{$statusClass}'>
                <td><strong>#{$row['id']}</strong></td>
                <td><code>" . substr($row['serial'], 0, 15) . "...</code></td>
                <td>{$row['game_name']}</td>
                <td>Round {$row['round_number']}</td>
                <td><strong>{$row['selected_number']}</strong></td>
                <td>{$row['assigned_user']}</td>
                <td>{$statusBadge}</td>
                <td>{$wonAt}</td>
                <td>{$createdAt}</td>
                <td><small>{$roundStats}</small></td>
                <td>
                    <button onclick='viewCardDetails({$row['id']})' class='btn btn-sm btn-info'>View</button>
                    <button onclick='markAsWinner({$row['id']})' class='btn btn-sm btn-success'>Win</button>
                    <button onclick='markAsLoser({$row['id']})' class='btn btn-sm btn-danger'>Lose</button>
                </td>
            </tr>\n";
        }
        
        echo "</table>\n";
        
    } else {
        echo "<p>No cards with selections found.</p>\n";
    }
    
    // User selection summary
    echo "<h3>👥 User Selection Summary</h3>\n";
    
    $userSql = "
        SELECT 
            u.username,
            u.email,
            COUNT(c.id) as total_cards,
            COUNT(CASE WHEN c.selected_number IS NOT NULL THEN 1 END) as cards_with_selections,
            COUNT(CASE WHEN c.is_winner = 1 THEN 1 END) as wins,
            COUNT(CASE WHEN c.is_lost = 1 THEN 1 END) as losses,
            MAX(CASE WHEN c.is_winner = 1 THEN c.won_at END) as last_win_at,
            MAX(c.created_at) as last_activity
        FROM users u
        LEFT JOIN cards c ON u.id = c.user_id
        GROUP BY u.id, u.username, u.email
        HAVING total_cards > 0
        ORDER BY total_cards DESC
    ";
    
    $userResult = $conn->query($userSql);
    
    if ($userResult->num_rows > 0) {
        echo "<table class='stats-table'>\n";
        echo "<tr>
            <th>Username</th>
            <th>Email</th>
            <th>Total Cards</th>
            <th>With Selections</th>
            <th>Wins</th>
            <th>Losses</th>
            <th>Win Rate</th>
            <th>Last Win</th>
            <th>Last Activity</th>
        </tr>\n";
        
        while ($row = $userResult->fetch_assoc()) {
            $winRate = $row['cards_with_selections'] > 0 
                ? round(($row['wins'] / $row['cards_with_selections']) * 100, 1) . '%'
                : 'N/A';
            
            $lastWin = $row['last_win_at'] ? date('M, d o Y', strtotime($row['last_win_at'])) : 'Never';
            $lastActivity = date('M, d o Y', strtotime($row['last_activity']));
            
            echo "<tr>
                <td><strong>{$row['username']}</strong></td>
                <td>{$row['email']}</td>
                <td>{$row['total_cards']}</td>
                <td>{$row['cards_with_selections']}</td>
                <td><span class='winner-badge'>{$row['wins']}</span></td>
                <td><span class='loser-badge'>{$row['losses']}</span></td>
                <td>{$winRate}</td>
                <td>{$lastWin}</td>
                <td>{$lastActivity}</td>
            </tr>\n";
        }
        
        echo "</table>\n";
        
    } else {
        echo "<p>No user card activity found.</p>\n";
    }
    
    // Number frequency analysis
    echo "<h3>🔢 Number Selection Frequency</h3>\n";
    
    $numberSql = "
        SELECT 
            selected_number,
            COUNT(*) as selection_count,
            COUNT(CASE WHEN is_winner = 1 THEN 1 END) as wins,
            COUNT(CASE WHEN is_lost = 1 THEN 1 END) as losses,
            ROUND(COUNT(CASE WHEN is_winner = 1 THEN 1 END) / COUNT(*) * 100, 1) as win_percentage
        FROM cards 
        WHERE selected_number IS NOT NULL AND selected_number BETWEEN 1 AND 75
        GROUP BY selected_number
        ORDER BY selection_count DESC, selected_number
    ";
    
    $numberResult = $conn->query($numberSql);
    
    if ($numberResult->num_rows > 0) {
        echo "<table class='stats-table'>\n";
        echo "<tr>
            <th>Number</th>
            <th>Times Selected</th>
            <th>Wins</th>
            <th>Losses</th>
            <th>Win %</th>
            <th>Heat Map</th>
        </tr>\n";
        
        while ($row = $numberResult->fetch_assoc()) {
            $maxCount = 50; // Adjust based on your data
            $heatWidth = min(($row['selection_count'] / $maxCount) * 100, 100);
            $heatColor = $row['win_percentage'] > 50 ? '#28a745' : ($row['win_percentage'] < 25 ? '#dc3545' : '#ffc107');
            
            echo "<tr>
                <td><strong>B-{$row['selected_number']}</strong></td>
                <td>{$row['selection_count']}</td>
                <td><span class='winner-badge'>{$row['wins']}</span></td>
                <td><span class='loser-badge'>{$row['losses']}</span></td>
                <td>{$row['win_percentage']}%</td>
                <td>
                    <div style='background: #e9ecef; width: 100px; height: 20px; position: relative;'>
                        <div style='background: {$heatColor}; width: {$heatWidth}%; height: 100%; position: absolute; left: 0; top: 0;'></div>
                    </div>
                </td>
            </tr>\n";
        }
        
        echo "</table>\n";
        
    } else {
        echo "<p>No number selections found.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>\n";
}

?>

<script>
function viewCardDetails(cardId) {
    // Open modal or navigate to card details
    window.open('cards.php?action=view_card&id=' + cardId, '_blank');
}

function markAsWinner(cardId) {
    if (confirm('Mark this card as a winner?')) {
        fetch('cards.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=mark_winner&card_id=${cardId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Card marked as winner!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}

function markAsLoser(cardId) {
    if (confirm('Mark this card as lost?')) {
        fetch('cards.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=mark_loser&card_id=${cardId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Card marked as lost!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}
</script>
