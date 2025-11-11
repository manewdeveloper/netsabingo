<?php
/**
 * Create Basic Game Rounds
 * This script will create basic game rounds if they don't exist
 */

require_once __DIR__ . '/../config/database.php';

echo "<h2>🎮 Creating Basic Game Rounds</h2>\n";

try {
    $conn = getConnection();
    
    // First check what rounds already exist
    echo "<h3>📋 Current Rounds:</h3>\n";
    $result = $conn->query("SELECT id, game_id, round_number, status FROM game_rounds ORDER BY id");
    
    $existingRounds = [];
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Game ID</th><th>Round Number</th><th>Status</th></tr>\n";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['game_id']}</td><td>{$row['round_number']}</td><td>{$row['status']}</td></tr>\n";
            $existingRounds[] = $row['id'];
        }
        
        echo "</table>\n";
        echo "<p>Existing round IDs: " . implode(', ', $existingRounds) . "</p>\n";
    } else {
        echo "<p>No rounds exist yet.</p>\n";
    }
    
    // Check if we have games
    echo "<h3>🎯 Available Games:</h3>\n";
    $result = $conn->query("SELECT id, name FROM games ORDER BY id");
    
    $games = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<p>Game ID: {$row['id']}, Name: {$row['name']}</p>\n";
            $games[] = $row;
        }
    } else {
        echo "<p>No games found. Creating a default game first...</p>\n";
        
        // Create a default game
        $stmt = $conn->prepare("INSERT INTO games (name, status, created_at) VALUES (?, ?, NOW())");
        $gameName = 'Default Bingo Game';
        $gameStatus = 'active';
        $stmt->bind_param("ss", $gameName, $gameStatus);
        
        if ($stmt->execute()) {
            $defaultGameId = $conn->insert_id;
            echo "<p>✅ Created default game with ID: {$defaultGameId}</p>\n";
            $games[] = ['id' => $defaultGameId, 'name' => $gameName];
        } else {
            echo "<p>❌ Failed to create default game</p>\n";
            exit;
        }
    }
    
    // Create basic rounds for each game (rounds 1-5)
    echo "<h3>🔄 Creating Basic Rounds:</h3>\n";
    
    $createdCount = 0;
    foreach ($games as $game) {
        for ($roundNum = 1; $roundNum <= 5; $roundNum++) {
            // Check if this round already exists
            $checkStmt = $conn->prepare("SELECT id FROM game_rounds WHERE game_id = ? AND round_number = ?");
            $checkStmt->bind_param("ii", $game['id'], $roundNum);
            $checkStmt->execute();
            $existing = $checkStmt->get_result();
            
            if ($existing->num_rows === 0) {
                // Create the round
                $insertStmt = $conn->prepare("
                    INSERT INTO game_rounds (game_id, round_number, status, created_at) 
                    VALUES (?, ?, 'scheduled', NOW())
                ");
                $insertStmt->bind_param("ii", $game['id'], $roundNum);
                
                if ($insertStmt->execute()) {
                    $roundId = $conn->insert_id;
                    echo "<p>✅ Created round {$roundNum} for game '{$game['name']}' (ID: {$roundId})</p>\n";
                    $createdCount++;
                } else {
                    echo "<p>❌ Failed to create round {$roundNum} for game '{$game['name']}': " . $insertStmt->error . "</p>\n";
                }
            } else {
                echo "<p>⏭️ Round {$roundNum} for game '{$game['name']}' already exists</p>\n";
            }
        }
    }
    
    echo "<h3>📊 Summary:</h3>\n";
    echo "<p>Created {$createdCount} new rounds</p>\n";
    
    // Show all available rounds after creation
    echo "<h3>🎯 All Available Rounds Now:</h3>\n";
    $result = $conn->query("SELECT id, game_id, round_number, status FROM game_rounds ORDER BY game_id, round_number");
    
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Game ID</th><th>Round Number</th><th>Status</th></tr>\n";
        
        $validRoundIds = [];
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td><strong>{$row['id']}</strong></td><td>{$row['game_id']}</td><td>{$row['round_number']}</td><td>{$row['status']}</td></tr>\n";
            $validRoundIds[] = $row['id'];
        }
        
        echo "</table>\n";
        echo "<p>✅ Valid Round IDs to use: " . implode(', ', $validRoundIds) . "</p>\n";
        
        // Update the cards.php file to use the first valid round ID
        $firstValidRoundId = $validRoundIds[0];
        echo "<h3>🔧 Update Recommendation:</h3>\n";
        echo "<p>Use round ID <strong>{$firstValidRoundId}</strong> as your default in the card creation system.</p>\n";
        
    } else {
        echo "<p>❌ Still no rounds found</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>\n";
}

?>
