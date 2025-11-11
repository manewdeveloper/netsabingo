<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game History #<?php echo $record['id']; ?> - Print</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .section {
            margin-bottom: 25px;
        }
        .section h3 {
            font-size: 16px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 120px;
        }
        .numbers-called {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }
        .number-badge {
            background: #f0f0f0;
            border: 1px solid #ccc;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 11px;
        }
        .status-won { color: #22c55e; font-weight: bold; }
        .status-lost { color: #ef4444; font-weight: bold; }
        .status-playing { color: #3b82f6; font-weight: bold; }
        .status-abandoned { color: #6b7280; font-weight: bold; }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ccc;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        @media print {
            body { margin: 10px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Game History Record</h1>
        <p><strong>ID:</strong> #<?php echo $record['id']; ?> | <strong>Generated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <div class="section">
        <h3>Game Information</h3>
        <div class="info-grid">
            <div>
                <div class="info-item"><span class="info-label">Game ID:</span> <?php echo $record['game_id']; ?></div>
                <div class="info-item"><span class="info-label">Game Name:</span> <?php echo htmlspecialchars($record['game_name'] ?? 'N/A'); ?></div>
                <div class="info-item"><span class="info-label">Status:</span> <span class="status-<?php echo $record['game_status']; ?>"><?php echo ucfirst($record['game_status']); ?></span></div>
                <div class="info-item"><span class="info-label">Created:</span> <?php echo date('M j, Y H:i:s', strtotime($record['created_at'])); ?></div>
                <div class="info-item"><span class="info-label">Completed:</span> <?php echo $record['completed_at'] ? date('M j, Y H:i:s', strtotime($record['completed_at'])) : 'N/A'; ?></div>
            </div>
            <div>
                <div class="info-item"><span class="info-label">Stake Amount:</span> <?php echo number_format($record['stake_amount'], 2); ?> ETB</div>
                <div class="info-item"><span class="info-label">Prize Amount:</span> <?php echo number_format($record['prize_amount'], 2); ?> ETB</div>
                <div class="info-item"><span class="info-label">Bingo Achieved:</span> <?php echo $record['bingo_achieved'] ? 'Yes ✓' : 'No ✗'; ?></div>
                <div class="info-item"><span class="info-label">Winning Pattern:</span> <?php echo htmlspecialchars($record['winning_pattern'] ?? 'N/A'); ?></div>
                <div class="info-item"><span class="info-label">Card Number:</span> <?php echo htmlspecialchars($record['card_number'] ?? 'N/A'); ?></div>
            </div>
        </div>
    </div>

    <div class="section">
        <h3>User Information</h3>
        <div class="info-grid">
            <div>
                <div class="info-item"><span class="info-label">User ID:</span> <?php echo $record['user_id']; ?></div>
                <div class="info-item"><span class="info-label">Username:</span> <?php echo htmlspecialchars($record['username'] ?? 'N/A'); ?></div>
                <div class="info-item"><span class="info-label">Email:</span> <?php echo htmlspecialchars($record['email'] ?? 'N/A'); ?></div>
            </div>
            <div>
                <div class="info-item"><span class="info-label">Phone:</span> <?php echo htmlspecialchars($record['phone'] ?? 'N/A'); ?></div>
                <div class="info-item"><span class="info-label">Total Games:</span> <?php echo $record['total_games'] ?? 0; ?></div>
                <div class="info-item"><span class="info-label">Total Wins:</span> <?php echo $record['total_wins'] ?? 0; ?></div>
            </div>
        </div>
    </div>

    <div class="section">
        <h3>Numbers Called</h3>
        <div class="info-item"><span class="info-label">Total Numbers:</span> <?php 
            $numbersArray = $record['numbers_called'] ? json_decode($record['numbers_called'], true) : [];
            echo count($numbersArray); 
        ?></div>
        <div class="numbers-called">
            <?php 
            foreach ($numbersArray as $number) {
                echo '<span class="number-badge">' . $number . '</span>';
            }
            ?>
        </div>
    </div>

    <div class="footer">
        <p>This is an official NetSa Bingo game history record.</p>
        <p>Generated on <?php echo date('Y-m-d H:i:s'); ?> by <?php echo $currentUser['username'] ?? 'Admin'; ?></p>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            setTimeout(() => {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
