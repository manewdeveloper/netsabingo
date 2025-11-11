<?php
/**
 * Check Valid Round IDs
 * This script will check what round IDs actually exist in the database
 */

require_once __DIR__ . '/../config/database.php';

echo "<h2>🔍 Checking Valid Round IDs</h2>\n";

try {
    $conn = getConnection();
    
    // Check all game_rounds
    echo "<h3>📋 All Game Rounds:</h3>\n";
    $result = $conn->query("SELECT id, game_id, round_number, status FROM game_rounds ORDER BY id");
    
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Game ID</th><th>Round Number</th><th>Status</th></tr>\n";
        
        $validRoundIds = [];
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['game_id']}</td><td>{$row['round_number']}</td><td>{$row['status']}</td></tr>\n";
            $validRoundIds[] = $row['id'];
        }
        
        echo "</table>\n";
        
        echo "<h3>✅ Valid Round IDs: " . implode(', ', $validRoundIds) . "</h3>\n";
        
        // Check if round 39 exists
        if (in_array(39, $validRoundIds)) {
            echo "<p>✅ Round ID 39 exists and is valid</p>\n";
        } else {
            echo "<p>❌ Round ID 39 does NOT exist!</p>\n";
            echo "<p><strong>Use one of these valid round IDs instead:</strong> " . implode(', ', $validRoundIds) . "</p>\n";
        }
        
    } else {
        echo "<p>❌ No game rounds found in the database!</p>\n";
    }
    
    // Check users
    echo "<h3>👥 All Users:</h3>\n";
    $result = $conn->query("SELECT id, username FROM users ORDER BY id LIMIT 10");
    
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Username</th></tr>\n";
        
        $validUserIds = [];
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['username']}</td></tr>\n";
            $validUserIds[] = $row['id'];
        }
        
        echo "</table>\n";
        echo "<p>✅ Valid User IDs: " . implode(', ', $validUserIds) . "</p>\n";
    } else {
        echo "<p>❌ No users found in the database!</p>\n";
    }
    
    // Check games
    echo "<h3>🎮 All Games:</h3>\n";
    $result = $conn->query("SELECT id, name FROM games ORDER BY id LIMIT 10");
    
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Name</th></tr>\n";
        
        $validGameIds = [];
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td></tr>\n";
            $validGameIds[] = $row['id'];
        }
        
        echo "</table>\n";
        echo "<p>✅ Valid Game IDs: " . implode(', ', $validGameIds) . "</p>\n";
    } else {
        echo "<p>❌ No games found in the database!</p>\n";
    }
    
    // Test with a valid round ID
    if (!empty($validRoundIds) && !empty($validUserIds) && !empty($validGameIds)) {
        echo "<h3>🧪 Testing with Valid IDs:</h3>\n";
        
        $testData = [
            'game_id' => $validGameIds[0],
            'round_id' => $validRoundIds[0],
            'user_id' => $validUserIds[0],
            'selected_number' => 25,
            'is_winner' => 0,
            'is_lost' => 0
        ];
        
        echo "<p>Testing with: Game ID {$testData['game_id']}, Round ID {$testData['round_id']}, User ID {$testData['user_id']}</p>\n";
        
        // Try to insert a test record
        try {
            $stmt = $conn->prepare("
                INSERT INTO cards (
                    game_id, round_id, user_id, serial, selected_number, 
                    card_hash, grid_json, is_winner, is_lost, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $serial = 'TEST-' . uniqid() . '-' . time();
            $cardHash = hash('sha256', $serial);
            $gridJson = '{"B":[1,2,3,4,5],"I":[16,17,18,19,20],"N":[31,32,"FREE",34,35],"G":[46,47,48,49,50],"O":[61,62,63,64,65]}';
            
            $stmt->bind_param(
                "iiisissii",
                $testData['game_id'],
                $testData['round_id'],
                $testData['user_id'],
                $serial,
                $testData['selected_number'],
                $cardHash,
                $gridJson,
                $testData['is_winner'],
                $testData['is_lost']
            );
            
            if ($stmt->execute()) {
                $cardId = $conn->insert_id;
                echo "<p>✅ Success! Test card created with ID: {$cardId}</p>\n";
            } else {
                echo "<p>❌ Failed to insert test card: " . $stmt->error . "</p>\n";
            }
            
        } catch (Exception $e) {
            echo "<p>❌ Exception: " . $e->getMessage() . "</p>\n";
        }
    }
    
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>\n";
}

?>
