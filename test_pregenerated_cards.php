<?php
/**
 * Test page for pre-generated cards system
 * Access: http://localhost/website/netsabingo/test_pregenerated_cards.php
 */

require_once 'config/database.php';
require_once 'config/pregenerated_card_functions.php';

// Get status
$status = checkPregeneratedCardsStatus();

// Test cards
$testCardNumbers = [1, 7, 42, 75, 100, 150];
$testCards = [];
foreach ($testCardNumbers as $num) {
    $testCards[$num] = getPregeneratedCardData($num);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Pre-Generated Cards System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a192f, #172a45);
            color: #fff;
            padding: 40px 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h1 {
            text-align: center;
            margin-bottom: 40px;
            font-size: 36px;
            color: #22c55e;
            text-shadow: 0 0 20px rgba(34, 197, 94, 0.5);
        }
        
        .status-box {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid <?php echo $status['initialized'] ? '#22c55e' : '#ef4444'; ?>;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }
        
        .status-box h2 {
            color: <?php echo $status['initialized'] ? '#22c55e' : '#ef4444'; ?>;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .status-label {
            color: #8892b0;
            font-weight: 500;
        }
        
        .status-value {
            color: #fff;
            font-weight: 600;
        }
        
        .status-value.success {
            color: #22c55e;
        }
        
        .status-value.error {
            color: #ef4444;
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .card-container {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(34, 197, 94, 0.3);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(34, 197, 94, 0.4);
        }
        
        .card-header {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .card-number {
            font-size: 24px;
            font-weight: 700;
            color: #22c55e;
            margin-bottom: 5px;
        }
        
        .card-label {
            font-size: 14px;
            color: #8892b0;
        }
        
        .bingo-card {
            background: #e7edf4;
            border-radius: 12px;
            padding: 16px;
        }
        
        .bingo-letters {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-bottom: 12px;
        }
        
        .bingo-letter {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            font-weight: 700;
            font-size: 18px;
            padding: 8px;
            border-radius: 8px;
            text-align: center;
        }
        
        .bingo-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 6px;
        }
        
        .bingo-cell {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            font-weight: 600;
            color: #1a202c;
            font-size: 14px;
        }
        
        .bingo-cell.free {
            background: #1e3a5f;
            color: white;
            font-size: 12px;
        }
        
        .not-found {
            text-align: center;
            padding: 40px;
            color: #ef4444;
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: #22c55e;
        }
        
        .warning-box {
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid #ef4444;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .warning-box h3 {
            color: #ef4444;
            margin-bottom: 10px;
        }
        
        .warning-box p {
            color: #8892b0;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎮 Pre-Generated Cards System Test</h1>
        
        <div class="status-box">
            <h2><?php echo $status['initialized'] ? '✅ System Initialized' : '❌ System Not Initialized'; ?></h2>
            
            <div class="status-item">
                <span class="status-label">Table Exists:</span>
                <span class="status-value <?php echo $status['table_exists'] ? 'success' : 'error'; ?>">
                    <?php echo $status['table_exists'] ? 'Yes' : 'No'; ?>
                </span>
            </div>
            
            <div class="status-item">
                <span class="status-label">Cards in Database:</span>
                <span class="status-value <?php echo $status['card_count'] >= 150 ? 'success' : 'error'; ?>">
                    <?php echo $status['card_count']; ?> / 150
                </span>
            </div>
            
            <div class="status-item">
                <span class="status-label">Status Message:</span>
                <span class="status-value"><?php echo $status['message']; ?></span>
            </div>
        </div>
        
        <?php if (!$status['initialized']): ?>
            <div class="warning-box">
                <h3>⚠️ Setup Required</h3>
                <p>The pre-generated cards system is not fully initialized.</p>
                <p>Please follow the setup instructions in PREGENERATED_CARDS_SETUP.md</p>
                <div class="action-buttons">
                    <?php if (!$status['table_exists']): ?>
                        <a href="config/create_pregenerated_cards_table.sql" class="btn btn-secondary" download>
                            📥 Download SQL File
                        </a>
                    <?php endif; ?>
                    <?php if ($status['table_exists'] && $status['card_count'] < 150): ?>
                        <a href="config/generate_pregenerated_cards.php" class="btn btn-primary">
                            🎲 Generate Cards
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <h2 style="text-align: center; margin: 40px 0 20px; color: #8892b0;">Sample Cards</h2>
        
        <div class="cards-grid">
            <?php foreach ($testCardNumbers as $cardNum): ?>
                <div class="card-container">
                    <div class="card-header">
                        <div class="card-number">Card #<?php echo $cardNum; ?></div>
                        <div class="card-label">Pre-Generated Bingo Card</div>
                    </div>
                    
                    <?php if (isset($testCards[$cardNum]) && $testCards[$cardNum]): ?>
                        <div class="bingo-card">
                            <div class="bingo-letters">
                                <div class="bingo-letter">B</div>
                                <div class="bingo-letter">I</div>
                                <div class="bingo-letter">N</div>
                                <div class="bingo-letter">G</div>
                                <div class="bingo-letter">O</div>
                            </div>
                            
                            <div class="bingo-grid">
                                <?php 
                                $card = $testCards[$cardNum];
                                for ($row = 0; $row < 5; $row++): 
                                ?>
                                    <div class="bingo-cell"><?php echo $card['B'][$row]; ?></div>
                                    <div class="bingo-cell"><?php echo $card['I'][$row]; ?></div>
                                    <div class="bingo-cell <?php echo $card['N'][$row] === 'FREE' ? 'free' : ''; ?>">
                                        <?php echo $card['N'][$row]; ?>
                                    </div>
                                    <div class="bingo-cell"><?php echo $card['G'][$row]; ?></div>
                                    <div class="bingo-cell"><?php echo $card['O'][$row]; ?></div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="not-found">
                            <p>❌ Card not found</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="action-buttons">
            <a href="select-card.php" class="btn btn-primary">🎯 Go to Card Selection</a>
            <a href="PREGENERATED_CARDS_SETUP.md" class="btn btn-secondary" download>📖 Setup Guide</a>
        </div>
    </div>
</body>
</html>
