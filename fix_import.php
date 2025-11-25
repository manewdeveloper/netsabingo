<?php
// Fix for importing bingowebsite.sql backup
echo "=== NetSa Bingo Database Import Fix ===\n\n";

// Method 1: Use MySQL command line with foreign key checks disabled
echo "Method 1: Import with foreign key checks disabled\n";
echo "Run this command in Command Prompt:\n\n";
echo "cd C:\\xampp\\mysql\\bin\n";
echo "mysql -u root -e \"SET FOREIGN_KEY_CHECKS=0;\"\n";
echo "mysql -u root bingowebsite < C:\\xampp\\htdocs\\website\\netsabingo\\backups\\bingowebsite.sql\n";
echo "mysql -u root -e \"SET FOREIGN_KEY_CHECKS=1;\"\n\n";

echo "Or if that doesn't work, try:\n\n";
echo "Method 2: Import without foreign keys, then add constraints\n";
echo "1. Open phpMyAdmin (http://localhost/phpmyadmin)\n";
echo "2. Select 'bingowebsite' database\n";
echo "3. Go to 'Import' tab\n";
echo "4. Upload 'backups/bingowebsite.sql'\n";
echo "5. In 'Format-specific options', set 'Foreign key checks' to 'No'\n";
echo "6. Click 'Go' to import\n\n";

echo "Method 3: Manual table creation order\n";
echo "If the above methods fail, create tables manually in this order:\n\n";

// Define table creation order (dependencies first)
$tables = [
    // Base tables (no foreign keys)
    'users' => 'CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, uuid VARCHAR(36) UNIQUE, username VARCHAR(50) UNIQUE NOT NULL, email VARCHAR(100) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL, role ENUM(\'player\', \'admin\') DEFAULT \'player\', status ENUM(\'active\', \'inactive\') DEFAULT \'active\', is_verified TINYINT(1) DEFAULT 0, referral_code VARCHAR(32) UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);',

    'games' => 'CREATE TABLE games (id BIGINT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, game_type ENUM(\'bingo\') DEFAULT \'bingo\', status ENUM(\'playing\', \'none\', \'waiting\') DEFAULT \'none\', ticket_price DECIMAL(18,6) DEFAULT 0.000000, jackpot_amount DECIMAL(18,6) DEFAULT 0.000000, timer_seconds INT DEFAULT 45, max_players INT DEFAULT 0, created_by_user_id BIGINT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);',

    'game_settings' => 'CREATE TABLE game_settings (id BIGINT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(100) NOT NULL UNIQUE, setting_value TEXT NOT NULL, description VARCHAR(255), game_type ENUM(\'bingo\') DEFAULT \'bingo\', is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);',

    'pregenerated_cards' => 'CREATE TABLE pregenerated_cards (id INT AUTO_INCREMENT PRIMARY KEY, card_number INT UNIQUE NOT NULL, card_data TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);',

    // Tables with foreign keys (create after base tables)
    'wallets' => 'CREATE TABLE wallets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, balance DECIMAL(10,2) DEFAULT 0.00, currency VARCHAR(3) DEFAULT \'ETB\', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);',

    'game_rounds' => 'CREATE TABLE game_rounds (id BIGINT AUTO_INCREMENT PRIMARY KEY, game_id BIGINT NOT NULL, round_number INT DEFAULT 1, scheduled_start_at DATETIME NOT NULL, status ENUM(\'scheduled\', \'in_progress\', \'completed\', \'cancelled\') DEFAULT \'scheduled\', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);',

    'select_cards' => 'CREATE TABLE select_cards (id BIGINT AUTO_INCREMENT PRIMARY KEY, game_id BIGINT NOT NULL, user_id INT NOT NULL, selected_number INT NOT NULL, is_selected TINYINT(1) DEFAULT 1, selection_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP, status ENUM(\'pending\', \'confirmed\', \'cancelled\') DEFAULT \'pending\');',

    'confirmed_cards' => 'CREATE TABLE confirmed_cards (id INT AUTO_INCREMENT PRIMARY KEY, game_id BIGINT NOT NULL, user_id INT NOT NULL, selected_number INT NOT NULL, card_data TEXT NOT NULL, grid_json TEXT, card_price DECIMAL(10,2) DEFAULT 0.00, possible_win DECIMAL(10,2) DEFAULT 0.00, status ENUM(\'pending\', \'confirmed\', \'active\', \'completed\', \'cancelled\') DEFAULT \'pending\', confirmed_at TIMESTAMP NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);'
];

echo "Run these CREATE TABLE statements in phpMyAdmin or MySQL command line:\n\n";
foreach ($tables as $tableName => $sql) {
    echo "-- $tableName\n";
    echo $sql . "\n\n";
}

echo "\nAfter creating tables, import the data:\n";
echo "1. Go to phpMyAdmin\n";
echo "2. Select each table\n";
echo "3. Go to 'Import' tab\n";
echo "4. Upload the corresponding INSERT statements from bingowebsite.sql\n\n";

echo "Method 4: Quick fix - use our working reset script\n";
echo "Run: php reset.php\n";
echo "This creates a minimal working database for testing.\n\n";

echo "Choose one of the methods above to import your backup properly.\n";
?>