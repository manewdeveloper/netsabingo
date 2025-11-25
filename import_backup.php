<?php
// Script to import bingowebsite.sql backup with proper table ordering
require_once 'config/database.php';

$conn = getConnection();
$backupFile = 'backups/bingowebsite.sql';

echo "Starting backup import...\n";

// Read the SQL file
$sql = file_get_contents($backupFile);
if (!$sql) {
    die("Could not read backup file: $backupFile\n");
}

// Split into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql)));

// Tables that need to be created first (no foreign keys)
$baseTables = [
    'users',
    'games',
    'game_settings',
    'pregenerated_cards',
    'wallets',
    'game_rounds',
    'select_cards',
    'confirmed_cards'
];

// Tables with foreign keys (create after base tables)
$dependentTables = [
    'activity_log',
    'admin_activity_log',
    'admin_documents',
    'cards',
    'card_confirmations',
    'card_history',
    'faqs',
    'fee_definitions',
    'fee_ledger',
    'game_performance',
    'game_statistics',
    'home_page',
    'leaderboard',
    'notifications',
    'notification_templates',
    'referrals',
    'referral_bonus_transactions',
    'referral_statistics',
    'role_upgrade_history',
    'security_logs',
    'sessions',
    'support_tickets',
    'support_ticket_replies',
    'system_backups',
    'top_players',
    'transactions',
    'user_achievements',
    'user_sessions',
    'user_timer_sessions',
    'winner_announcements',
    'activity_alerts',
    'activity_patterns'
];

$processedStatements = 0;
$errors = 0;

// Process CREATE TABLE statements first
$createStatementsByTable = [];
$otherStatements = [];
$alterStatements = [];

if (!function_exists('extractTableNameFromCreate')) {
    function extractTableNameFromCreate($statement) {
        if (preg_match('/CREATE\s+TABLE\s+`?([a-zA-Z0-9_]+)`?/i', $statement, $matches)) {
            return strtolower($matches[1]);
        }
        return null;
    }
}

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (empty($statement) || strpos($statement, '--') === 0 || strpos($statement, '/*') === 0 || strpos($statement, '#') === 0) continue;

    // Only process CREATE TABLE statements
    if (stripos($statement, 'create table') === 0) {
        $tableName = extractTableNameFromCreate($statement);
        if ($tableName !== null) {
            $createStatementsByTable[$tableName] = $statement;
        }
    } elseif (stripos($statement, 'alter table') === 0) {
        $alterStatements[] = $statement;
    } else {
        $otherStatements[] = $statement;
    }
}

$orderedCreateStatements = [];

$addTablesInOrder = function ($tableNames) use (&$createStatementsByTable, &$orderedCreateStatements) {
    foreach ($tableNames as $table) {
        $key = strtolower($table);
        if (isset($createStatementsByTable[$key])) {
            $orderedCreateStatements[] = $createStatementsByTable[$key];
            unset($createStatementsByTable[$key]);
        }
    }
};

$addTablesInOrder($baseTables);

if (!empty($createStatementsByTable)) {
    foreach ($createStatementsByTable as $sqlStatement) {
        $orderedCreateStatements[] = $sqlStatement;
    }
    $createStatementsByTable = [];
}

$addTablesInOrder($dependentTables);

$conn->query('SET FOREIGN_KEY_CHECKS = 0');

foreach ($orderedCreateStatements as $statement) {
    echo "Processing: " . substr($statement, 0, 50) . "...\n";

    if ($conn->query($statement)) {
        $processedStatements++;
        echo " Success\n";
    } else {
        echo " Error: " . $conn->error . "\n";
        $errors++;
    }
}

// Process other statements (INSERT, ALTER, etc.)
foreach ($otherStatements as $statement) {
    echo "Processing: " . substr($statement, 0, 50) . "...\n";

    if ($conn->query($statement)) {
        $processedStatements++;
        echo " Success\n";
    } else {
        echo " Error: " . $conn->error . "\n";
        $errors++;
    }
}

// Skip ALTER TABLE statements for now (foreign keys)
foreach ($alterStatements as $statement) {
    echo "Processing: " . substr($statement, 0, 50) . "...\n";

    if ($conn->query($statement)) {
        $processedStatements++;
        echo " Success\n";
    } else {
        echo " Error: " . $conn->error . "\n";
        $errors++;
    }
}

$conn->query('SET FOREIGN_KEY_CHECKS = 1');

echo "\nImport Summary:\n";
echo "Statements processed: $processedStatements\n";
echo "Errors: $errors\n";

if ($errors == 0) {
    echo "✅ Backup import completed successfully!\n";
} else {
    echo "⚠️  Import completed with $errors errors. Some data may be missing.\n";
}
?>