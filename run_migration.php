<?php
// Execute SQL migration script
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Connect to database
    $conn = new mysqli('localhost', 'root', '', 'bingowebsite');
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "Connected to database successfully<br>";
    
    // Read SQL file
    $sqlFile = __DIR__ . '/config/create_user_activities_complete.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: " . $sqlFile);
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    echo "Executing " . count($statements) . " SQL statements...<br>";
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $index => $statement) {
        if (empty(trim($statement))) continue;
        
        try {
            if ($conn->query($statement)) {
                $successCount++;
                echo "✓ Statement " . ($index + 1) . " executed successfully<br>";
            } else {
                $errorCount++;
                echo "✗ Statement " . ($index + 1) . " failed: " . $conn->error . "<br>";
                echo "Statement: " . substr($statement, 0, 100) . "...<br>";
            }
        } catch (Exception $e) {
            $errorCount++;
            echo "✗ Statement " . ($index + 1) . " error: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br><strong>Migration Summary:</strong><br>";
    echo "✓ Successful statements: " . $successCount . "<br>";
    echo "✗ Failed statements: " . $errorCount . "<br>";
    
    // Verify tables were created
    echo "<br><strong>Verifying created tables:</strong><br>";
    $tables = ['user_activities', 'user_sessions', 'activity_patterns', 'activity_alerts'];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '" . $table . "'");
        if ($result->num_rows > 0) {
            echo "✓ Table '$table' exists<br>";
            
            // Show table structure
            $structure = $conn->query("DESCRIBE `$table`");
            echo "  Columns: " . $structure->num_rows . "<br>";
        } else {
            echo "✗ Table '$table' not found<br>";
        }
    }
    
    // Check if sample data was inserted
    echo "<br><strong>Checking sample data:</strong><br>";
    $result = $conn->query("SELECT COUNT(*) as count FROM user_activities");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "✓ Sample records in user_activities: " . $count . "<br>";
    }
    
    $conn->close();
    
    echo "<br><strong>Migration completed!</strong><br>";
    echo "You can now access the User Activities page at: <a href='../admin/user-activities.php'>admin/user-activities.php</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>
