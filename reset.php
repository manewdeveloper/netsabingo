<?php
// Database reset and setup script
require_once 'config/database.php';

$conn = getConnection();
echo "Connected to database: " . DB_NAME . "\n";

// Drop existing tables if they exist (in reverse dependency order)
$tables = ['confirmed_cards', 'select_cards', 'game_rounds', 'wallets', 'games', 'game_settings', 'pregenerated_cards', 'users'];
foreach ($tables as $table) {
    $conn->query("DROP TABLE IF EXISTS $table");
    echo "Dropped table: $table\n";
}

// Create tables
$createQueries = [
    "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        uuid VARCHAR(36) UNIQUE,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('player', 'admin') DEFAULT 'player',
        status ENUM('active', 'inactive') DEFAULT 'active',
        is_verified TINYINT(1) DEFAULT 0,
        referral_code VARCHAR(32) UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE wallets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        balance DECIMAL(10,2) DEFAULT 0.00,
        currency VARCHAR(3) DEFAULT 'ETB',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",

    "CREATE TABLE games (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        game_type ENUM('bingo') DEFAULT 'bingo',
        status ENUM('playing', 'none', 'waiting') DEFAULT 'none',
        ticket_price DECIMAL(18,6) DEFAULT 0.000000,
        jackpot_amount DECIMAL(18,6) DEFAULT 0.000000,
        timer_seconds INT DEFAULT 45,
        max_players INT DEFAULT 0,
        created_by_user_id BIGINT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",

    "CREATE TABLE game_rounds (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        game_id BIGINT NOT NULL,
        round_number INT DEFAULT 1,
        scheduled_start_at DATETIME NOT NULL,
        status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
    )",

    "CREATE TABLE game_settings (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        description VARCHAR(255),
        game_type ENUM('bingo') DEFAULT 'bingo',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",

    "CREATE TABLE pregenerated_cards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        card_number INT UNIQUE NOT NULL,
        card_data TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE select_cards (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        game_id BIGINT NOT NULL,
        user_id INT NOT NULL,
        selected_number INT NOT NULL,
        is_selected TINYINT(1) DEFAULT 1,
        selection_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
        FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",

    "CREATE TABLE confirmed_cards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        game_id BIGINT NOT NULL,
        user_id INT NOT NULL,
        selected_number INT NOT NULL,
        card_data TEXT NOT NULL,
        grid_json TEXT,
        card_price DECIMAL(10,2) DEFAULT 0.00,
        possible_win DECIMAL(10,2) DEFAULT 0.00,
        status ENUM('pending', 'confirmed', 'active', 'completed', 'cancelled') DEFAULT 'pending',
        confirmed_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )"
];

foreach ($createQueries as $sql) {
    if ($conn->query($sql)) {
        echo "✓ Table created successfully\n";
    } else {
        echo "✗ Error creating table: " . $conn->error . "\n";
    }
}

// Insert data
echo "\nInserting data...\n";

// User
$conn->query("INSERT INTO users (uuid, username, email, password_hash, role, status, is_verified, referral_code) VALUES ('test-uuid-123', 'testuser', 'test@example.com', '\$2y\$10\$testpasswordhash', 'player', 'active', 1, 'REF123')");
$userId = $conn->insert_id;
echo "✓ User created (ID: $userId)\n";

// Wallet
$conn->query("INSERT INTO wallets (user_id, balance, currency) VALUES ($userId, 100.00, 'ETB')");
echo "✓ Wallet created\n";

// Games
$conn->query("INSERT INTO games (name, game_type, status, ticket_price, jackpot_amount, timer_seconds, max_players) VALUES ('Test Game 10 Birr', 'bingo', 'waiting', 10.00, 100.00, 50, 100)");
$gameId1 = $conn->insert_id;
$conn->query("INSERT INTO games (name, game_type, status, ticket_price, jackpot_amount, timer_seconds, max_players) VALUES ('Test Game 20 Birr', 'bingo', 'waiting', 20.00, 200.00, 50, 100)");
$gameId2 = $conn->insert_id;
echo "✓ Games created (IDs: $gameId1, $gameId2)\n";

// Game rounds
$conn->query("INSERT INTO game_rounds (game_id, round_number, scheduled_start_at, status) VALUES ($gameId1, 1, DATE_ADD(NOW(), INTERVAL 50 SECOND), 'scheduled')");
$conn->query("INSERT INTO game_rounds (game_id, round_number, scheduled_start_at, status) VALUES ($gameId2, 1, DATE_ADD(NOW(), INTERVAL 50 SECOND), 'scheduled')");
echo "✓ Game rounds created\n";

// Game settings
$conn->query("INSERT INTO game_settings (setting_key, setting_value, description, game_type, is_active) VALUES ('default_timer_seconds', '50', 'Default game timer duration', 'bingo', 1)");
$conn->query("INSERT INTO game_settings (setting_key, setting_value, description, game_type, is_active) VALUES ('selection_time_limit', '60', 'Time limit for card selection', 'bingo', 1)");
$conn->query("INSERT INTO game_settings (setting_key, setting_value, description, game_type, is_active) VALUES ('auto_start_timer', '30', 'Auto start timer threshold', 'bingo', 1)");
echo "✓ Game settings inserted\n";

// Pregenerated cards (sample)
for ($i = 1; $i <= 150; $i++) {
    $cardData = '{"B":[' . rand(1,15) . ',' . rand(1,15) . ',' . rand(1,15) . ',' . rand(1,15) . ',' . rand(1,15) . '],"I":[' . rand(16,30) . ',' . rand(16,30) . ',' . rand(16,30) . ',' . rand(16,30) . ',' . rand(16,30) . '],"N":[' . rand(31,45) . ',' . rand(31,45) . ',"FREE",' . rand(31,45) . ',' . rand(31,45) . '],"G":[' . rand(46,60) . ',' . rand(46,60) . ',' . rand(46,60) . ',' . rand(46,60) . ',' . rand(46,60) . '],"O":[' . rand(61,75) . ',' . rand(61,75) . ',' . rand(61,75) . ',' . rand(61,75) . ',' . rand(61,75) . ']}';
    $conn->query("INSERT INTO pregenerated_cards (card_number, card_data) VALUES ($i, '$cardData')");
}
echo "✓ 150 pregenerated cards inserted\n";

echo "\n🎉 Database setup complete! You can now test betamount.php and select-card.php\n";
echo "Test user: testuser (password: testpassword)\n";
?>
