<?php
// Export all data as INSERT statements in foreign key dependency order
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';

try {
    $conn = getConnection();

    // Define table order based on foreign key dependencies
    $tables = [
        'users',
        'wallets',
        'games',
        'game_rounds',
        'game_players',
        'select_cards',
        'cards',
        'game_history',
        'transactions',
        'pending_deposits',
        'pregenerated_cards',
        'confirmed_cards',
        'card_history',
        'card_confirmations',
        'game_states',
        'game_timers',
        'user_timer_sessions',
        'game_performance',
        'game_statistics',
        'leaderboard',
        'leaderboard_settings',
        'leaderboard_snapshots',
        'top_players',
        'achievements',
        'user_achievements',
        'referrals',
        'referral_bonus_transactions',
        'referral_statistics',
        'referral_settings',
        'role_upgrade_history',
        'activity_log',
        'activity_alerts',
        'activity_patterns',
        'user_activities',
        'user_sessions',
        'sessions',
        'security_logs',
        'admin_activity_log',
        'admin_documents',
        'faqs',
        'fee_definitions',
        'fee_ledger',
        'home_page',
        'notifications',
        'notification_templates',
        'otp_codes',
        'support_tickets',
        'support_ticket_replies',
        'system_backups',
        'system_settings',
        'website_settings',
        'winner_announcements'
    ];

    echo "-- Data Export\n";
    echo "-- Generated on " . date('Y-m-d H:i:s') . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    foreach ($tables as $table) {
        exportTableData($conn, $table);
    }

    echo "\nSET FOREIGN_KEY_CHECKS = 1;\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

function exportTableData($conn, $table) {
    try {
        // Get column information
        $columns = [];
        $result = $conn->query("DESCRIBE `$table`");
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }

        if (empty($columns)) {
            return;
        }

        // Get data
        $result = $conn->query("SELECT * FROM `$table` ORDER BY id");

        if ($result->num_rows == 0) {
            return;
        }

        echo "-- Dumping data for table `$table`\n";

        while ($row = $result->fetch_assoc()) {
            $values = [];
            foreach ($columns as $column) {
                $value = $row[$column];
                if ($value === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . $conn->real_escape_string($value) . "'";
                }
            }

            echo "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
        }

        echo "\n";

    } catch (Exception $e) {
        echo "-- Error exporting table $table: " . $e->getMessage() . "\n\n";
    }
}
?>