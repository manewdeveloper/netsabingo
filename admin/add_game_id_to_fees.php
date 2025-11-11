<?php
/**
 * Migration script to add game_id column to fee_definitions table
 */
require_once __DIR__ . '/../config/database.php';

echo "<h1>Database Migration: Add game_id to fee_definitions</h1>";

try {
    $conn = getConnection();
    
    // Check if column already exists
    $result = $conn->query("SHOW COLUMNS FROM fee_definitions LIKE 'game_id'");
    
    if ($result->num_rows > 0) {
        echo "<p style='color: blue;'>ℹ️ Column 'game_id' already exists in fee_definitions table.</p>";
    } else {
        // Add the column
        $sql = "ALTER TABLE fee_definitions 
                ADD COLUMN game_id BIGINT(20) UNSIGNED NULL AFTER scope,
                ADD KEY idx_game_id (game_id)";
        
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ Successfully added 'game_id' column to fee_definitions table.</p>";
            echo "<p>Column details:</p>";
            echo "<ul>";
            echo "<li>Type: BIGINT(20) UNSIGNED</li>";
            echo "<li>Nullable: YES</li>";
            echo "<li>Position: After 'scope' column</li>";
            echo "<li>Index: Added for performance</li>";
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ Error adding column: " . $conn->error . "</p>";
        }
    }
    
    // Show current table structure
    echo "<h2>Current fee_definitions Table Structure:</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th>";
    echo "</tr>";
    
    $result = $conn->query("DESCRIBE fee_definitions");
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td><strong>{$row['Field']}</strong></td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<p><a href='fees.php' style='padding: 10px 20px; background: #22c55e; color: white; text-decoration: none; border-radius: 8px;'>Go to Fee Management</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
