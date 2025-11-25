<?php
// Import script to execute the bingowebsite.sql file
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';

try {
    $conn = getConnection();

    // Path to the SQL file
    $sqlFile = __DIR__ . '/database/bingowebsite.sql';

    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: $sqlFile");
    }

    // Read the SQL file
    $sql = file_get_contents($sqlFile);

    if ($sql === false) {
        throw new Exception("Failed to read SQL file");
    }

    // Split the SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $conn->begin_transaction();

    $executedCount = 0;
    $skippedCount = 0;

    foreach ($statements as $statement) {
        $statement = trim($statement);

        // Skip empty statements and comments
        if (empty($statement) || strpos($statement, '--') === 0 || strpos($statement, '/*') === 0) {
            continue;
        }

        // Skip SET statements and other non-table operations
        if (preg_match('/^(SET|START|COMMIT|DELIMITER)/i', $statement)) {
            $skippedCount++;
            continue;
        }

        try {
            if ($conn->query($statement) === TRUE) {
                $executedCount++;
                echo "✓ Executed statement " . $executedCount . "\n";
            } else {
                echo "✗ Failed to execute: " . $conn->error . "\n";
                echo "Statement: " . substr($statement, 0, 100) . "...\n";
            }
        } catch (Exception $e) {
            echo "✗ Error executing statement: " . $e->getMessage() . "\n";
            echo "Statement: " . substr($statement, 0, 100) . "...\n";
        }
    }

    $conn->commit();

    echo "\nImport completed!\n";
    echo "Executed: $executedCount statements\n";
    echo "Skipped: $skippedCount statements\n";

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo "Import failed: " . $e->getMessage() . "\n";
}
?>