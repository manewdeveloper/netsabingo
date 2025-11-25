<?php
include 'config/database.php';

$conn = getConnection();

echo "Checking database tables...\n\n";

// Tables that should exist based on seed_data.php
$expectedTables = [
    'users', 'wallets', 'games', 'game_rounds', 'game_players', 'select_cards',
    'cards', 'game_history', 'transactions', 'pending_deposits', 'confirmed_cards',
    'card_history', 'card_confirmations', 'game_states', 'game_timers',
    'user_timer_sessions', 'game_performance', 'game_statistics', 'leaderboard',
    'leaderboard_settings', 'top_players', 'achievements', 'user_achievements',
    'referrals', 'referral_statistics', 'activity_log', 'user_activities',
    'sessions', 'user_sessions', 'security_logs', 'admin_activity_log',
    'faqs', 'fee_definitions', 'fee_ledger', 'home_page', 'notifications',
    'notification_templates', 'otp_codes', 'support_tickets', 'support_ticket_replies',
    'system_settings', 'website_settings', 'winner_announcements'
];

$result = $conn->query('SHOW TABLES');
$existingTables = [];
while ($row = $result->fetch_row()) {
    $existingTables[] = $row[0];
}

echo "Existing tables (" . count($existingTables) . "):\n";
foreach ($existingTables as $table) {
    echo "- $table\n";
}

echo "\nMissing tables (" . (count($expectedTables) - count(array_intersect($expectedTables, $existingTables))) . "):\n";
foreach ($expectedTables as $table) {
    if (!in_array($table, $existingTables)) {
        echo "- $table\n";
    }
}

$conn->close();
?>