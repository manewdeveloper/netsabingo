<?php
/**
 * Quick Fix Script for Leaderboard Columns
 * Safely adds missing columns to the leaderboard table
 */

require_once __DIR__ . '/../config/database.php';

// Security: Only allow if accessed directly (not via include)
if (!defined('LEADERBOARD_FIX_RUNNING')) {
    define('LEADERBOARD_FIX_RUNNING', true);
    
    // Check if this is a web request
    if (php_sapi_name() !== 'cli') {
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Leaderboard Database Fix</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                .container { max-width: 800px; margin: 0 auto; }
                .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin: 20px 0; }
                .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
                .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
                .warning { background-color: #fff3cd; border-color: #ffeaa7; color: #856404; }
                .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
                .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
                .btn-primary { background-color: #007bff; color: white; }
                .btn-success { background-color: #28a745; color: white; }
                .btn-danger { background-color: #dc3545; color: white; }
                pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; }
            </style>
        </head>
        <body>
            <div class='container'>
                <h1>🔧 Leaderboard Database Fix</h1>";
    }
}

class LeaderboardFixer {
    private $conn;
    private $dryRun = false;
    
    public function __construct($dryRun = false) {
        $this->conn = getConnection();
        $this->dryRun = $dryRun;
    }
    
    /**
     * Check current table structure
     */
    public function checkStructure() {
        $result = $this->conn->query("DESCRIBE leaderboard");
        $columns = [];
        
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        
        return $columns;
    }
    
    /**
     * Get missing columns
     */
    public function getMissingColumns() {
        $existingColumns = $this->checkStructure();
        
        $requiredColumns = [
            'games_played' => "ADD COLUMN IF NOT EXISTS `games_played` int(10) UNSIGNED NOT NULL DEFAULT 0",
            'games_won' => "ADD COLUMN IF NOT EXISTS `games_won` int(10) UNSIGNED NOT NULL DEFAULT 0", 
            'total_winnings' => "ADD COLUMN IF NOT EXISTS `total_winnings` decimal(24,8) NOT NULL DEFAULT 0.00000000",
            'total_spent' => "ADD COLUMN IF NOT EXISTS `total_spent` decimal(24,8) NOT NULL DEFAULT 0.00000000",
            'win_rate' => "ADD COLUMN IF NOT EXISTS `win_rate` decimal(5,2) NOT NULL DEFAULT 0.00",
            'avg_score' => "ADD COLUMN IF NOT EXISTS `avg_score` decimal(10,2) NOT NULL DEFAULT 0.00",
            'last_calculated' => "ADD COLUMN IF NOT EXISTS `last_calculated` datetime NOT NULL DEFAULT current_timestamp()"
        ];
        
        $missing = [];
        foreach ($requiredColumns as $column => $sql) {
            if (!in_array($column, $existingColumns)) {
                $missing[$column] = $sql;
            }
        }
        
        return $missing;
    }
    
    /**
     * Fix missing columns
     */
    public function fixColumns() {
        $missingColumns = $this->getMissingColumns();
        
        if (empty($missingColumns)) {
            return [
                'success' => true,
                'message' => 'All required columns are already present!',
                'fixed' => []
            ];
        }
        
        try {
            $this->conn->begin_transaction();
            
            $fixed = [];
            $sql = "ALTER TABLE `leaderboard` ";
            $alterStatements = [];
            
            foreach ($missingColumns as $column => $columnSql) {
                $alterStatements[] = $columnSql;
                $fixed[] = $column;
            }
            
            $sql .= implode(', ', $alterStatements);
            
            if ($this->dryRun) {
                $this->conn->rollback();
                return [
                    'success' => true,
                    'message' => 'DRY RUN: Would add columns: ' . implode(', ', $fixed),
                    'sql' => $sql,
                    'fixed' => $fixed
                ];
            }
            
            $this->conn->query($sql);
            $this->conn->commit();
            
            return [
                'success' => true,
                'message' => 'Successfully added columns: ' . implode(', ', $fixed),
                'fixed' => $fixed
            ];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'fixed' => []
            ];
        }
    }
    
    /**
     * Check and create missing tables
     */
    public function checkTables() {
        $requiredTables = [
            'achievements' => "
                CREATE TABLE IF NOT EXISTS `achievements` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `title` varchar(100) NOT NULL,
                  `description` text NOT NULL,
                  `icon` varchar(50) DEFAULT 'trophy',
                  `badge_color` enum('gold','silver','bronze','blue','green','purple','red','orange') NOT NULL DEFAULT 'gold',
                  `achievement_type` enum('score','wins','games_played','streak','special') NOT NULL DEFAULT 'score',
                  `target_value` decimal(24,8) NOT NULL,
                  `time_limit_days` int(10) UNSIGNED DEFAULT NULL,
                  `reward_type` enum('points','badge','currency','bonus') DEFAULT 'points',
                  `reward_value` decimal(24,8) NOT NULL DEFAULT 0,
                  `is_active` tinyint(1) NOT NULL DEFAULT 1,
                  `created_by` bigint(20) UNSIGNED NOT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_achievement_type` (`achievement_type`),
                  KEY `idx_is_active` (`is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            'user_achievements' => "
                CREATE TABLE IF NOT EXISTS `user_achievements` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `achievement_id` bigint(20) UNSIGNED NOT NULL,
                  `progress` decimal(24,8) NOT NULL DEFAULT 0.00000000,
                  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
                  `completed_at` datetime DEFAULT NULL,
                  `reward_claimed` tinyint(1) NOT NULL DEFAULT 0,
                  `reward_claimed_at` datetime DEFAULT NULL,
                  `expires_at` datetime DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `unique_user_achievement` (`user_id`, `achievement_id`),
                  KEY `idx_user_id` (`user_id`),
                  KEY `idx_achievement_id` (`achievement_id`),
                  KEY `idx_is_completed` (`is_completed`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            'leaderboard_settings' => "
                CREATE TABLE IF NOT EXISTS `leaderboard_settings` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `setting_key` varchar(100) NOT NULL,
                  `setting_value` text NOT NULL,
                  `description` text DEFAULT NULL,
                  `is_active` tinyint(1) NOT NULL DEFAULT 1,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `unique_setting_key` (`setting_key`),
                  KEY `idx_is_active` (`is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            'game_performance' => "
                CREATE TABLE IF NOT EXISTS `game_performance` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_id` bigint(20) UNSIGNED NOT NULL,
                  `game_id` bigint(20) UNSIGNED NOT NULL,
                  `score` int(11) NOT NULL DEFAULT 0,
                  `prize_won` decimal(24,8) NOT NULL DEFAULT 0.00000000,
                  `performance_rating` decimal(5,2) DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_user_id` (`user_id`),
                  KEY `idx_game_id` (`game_id`),
                  KEY `idx_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            'leaderboard_snapshots' => "
                CREATE TABLE IF NOT EXISTS `leaderboard_snapshots` (
                  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                  `period_type` enum('daily','weekly','monthly','all_time') NOT NULL,
                  `period_start` date DEFAULT NULL,
                  `period_end` date DEFAULT NULL,
                  `snapshot_data` longtext DEFAULT NULL,
                  `total_players` int(11) DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_period_type` (`period_type`),
                  KEY `idx_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            "
        ];
        
        $missingTables = [];
        $createdTables = [];
        
        foreach ($requiredTables as $table => $sql) {
            $result = $this->conn->query("SHOW TABLES LIKE '$table'");
            if ($result->num_rows == 0) {
                $missingTables[$table] = $sql;
            }
        }
        
        if (!empty($missingTables)) {
            try {
                $this->conn->begin_transaction();
                
                foreach ($missingTables as $table => $sql) {
                    if (!$this->dryRun) {
                        $this->conn->query($sql);
                    }
                    $createdTables[] = $table;
                }
                
                if ($this->dryRun) {
                    $this->conn->rollback();
                    return [
                        'success' => true,
                        'message' => 'DRY RUN: Would create tables: ' . implode(', ', $createdTables),
                        'created' => $createdTables
                    ];
                }
                
                $this->conn->commit();
                
                return [
                    'success' => true,
                    'message' => 'Successfully created tables: ' . implode(', ', $createdTables),
                    'created' => $createdTables
                ];
                
            } catch (Exception $e) {
                $this->conn->rollback();
                return [
                    'success' => false,
                    'message' => 'Error creating tables: ' . $e->getMessage(),
                    'created' => []
                ];
            }
        }
        
        return [
            'success' => true,
            'message' => 'All required tables already exist',
            'created' => []
        ];
    }
    
    /**
     * Insert default settings
     */
    public function insertDefaultSettings() {
        $defaultSettings = [
            ['auto_refresh_interval', '60', 'Auto refresh interval in seconds'],
            ['max_display_players', '100', 'Maximum players to display on leaderboard'],
            ['enable_notifications', 'true', 'Enable achievement notifications'],
            ['reset_daily_time', '00:00', 'Daily reset time'],
            ['reset_weekly_day', 'monday', 'Weekly reset day'],
            ['reset_monthly_day', '1', 'Monthly reset day'],
            ['points_per_win', '100', 'Points awarded for each win'],
            ['points_per_game', '10', 'Points awarded for each game played'],
            ['bonus_points_top_10', '50', 'Bonus points for top 10 players'],
            ['streak_multiplier', '1.5', 'Multiplier for consecutive wins']
        ];
        
        $inserted = 0;
        
        try {
            $stmt = $this->conn->prepare("
                INSERT IGNORE INTO `leaderboard_settings` (`setting_key`, `setting_value`, `description`) 
                VALUES (?, ?, ?)
            ");
            
            foreach ($defaultSettings as $setting) {
                if (!$this->dryRun) {
                    $stmt->bind_param("sss", $setting[0], $setting[1], $setting[2]);
                    $stmt->execute();
                    if ($stmt->affected_rows > 0) {
                        $inserted++;
                    }
                } else {
                    $inserted++;
                }
            }
            
            return [
                'success' => true,
                'message' => $this->dryRun ? 
                    "DRY RUN: Would insert $inserted default settings" : 
                    "Successfully inserted $inserted default settings",
                'inserted' => $inserted
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error inserting settings: ' . $e->getMessage(),
                'inserted' => 0
            ];
        }
    }
    
    /**
     * Run complete fix
     */
    public function runCompleteFix() {
        $results = [];
        
        // Fix columns
        $results['columns'] = $this->fixColumns();
        
        // Create tables
        $results['tables'] = $this->checkTables();
        
        // Insert settings
        $results['settings'] = $this->insertDefaultSettings();
        
        return $results;
    }
}

// Handle web request
if (php_sapi_name() !== 'cli' && !defined('LEADERBOARD_FIX_EXECUTED')) {
    define('LEADERBOARD_FIX_EXECUTED', true);
    
    $action = $_GET['action'] ?? 'check';
    $dryRun = ($_GET['dry_run'] ?? 'false') === 'true';
    
    $fixer = new LeaderboardFixer($dryRun);
    
    echo "<div class='card info'>";
    echo "<h2>🔍 Current Status</h2>";
    
    $missingColumns = $fixer->getMissingColumns();
    if (empty($missingColumns)) {
        echo "<p>✅ All required columns are present in the leaderboard table.</p>";
    } else {
        echo "<p>❌ Missing columns: " . implode(', ', array_keys($missingColumns)) . "</p>";
    }
    
    echo "</div>";
    
    if ($action === 'fix') {
        echo "<div class='card warning'>";
        echo "<h2>🔧 Running Fix...</h2>";
        echo "<p><strong>Dry Run:</strong> " . ($dryRun ? 'YES' : 'NO') . "</p>";
        
        $results = $fixer->runCompleteFix();
        
        foreach ($results as $type => $result) {
            $class = $result['success'] ? 'success' : 'error';
            echo "<div class='card $class'>";
            echo "<h3>" . ucfirst($type) . "</h3>";
            echo "<p>" . $result['message'] . "</p>";
            echo "</div>";
        }
        
        if (!$dryRun && $results['columns']['success']) {
            echo "<div class='card success'>";
            echo "<h3>✅ Fix Complete!</h3>";
            echo "<p>Your leaderboard database is now ready. Test it at:</p>";
            echo "<p><a href='../leaderboard_client.php' class='btn btn-success'>Open Leaderboard</a></p>";
            echo "</div>";
        }
        
        echo "</div>";
    }
    
    echo "<div class='card info'>";
    echo "<h2>🛠️ Available Actions</h2>";
    echo "<p>";
    echo "<a href='?action=dry_run' class='btn btn-primary'>🔍 Dry Run (Check Only)</a><br><br>";
    echo "<a href='?action=fix&dry_run=false' class='btn btn-success'>🔧 Apply Fix</a><br><br>";
    echo "<small><strong>Warning:</strong> The fix will modify your database structure. Backup first!</small>";
    echo "</p>";
    echo "</div>";
    
    echo "<div class='card info'>";
    echo "<h2>📋 Alternative: Manual SQL</h2>";
    echo "<p>If you prefer to run SQL manually, execute this file:</p>";
    echo "<p><code>../config/leaderboard_tables.sql</code></p>";
    echo "<p>You can run it in phpMyAdmin or MySQL command line.</p>";
    echo "</div>";
    
    echo "</div></body></html>";
}

// Handle CLI request
if (php_sapi_name() === 'cli') {
    echo "Leaderboard Database Fix Tool\n";
    echo "==============================\n\n";
    
    $fixer = new LeaderboardFixer(false);
    
    echo "Checking current structure...\n";
    $missingColumns = $fixer->getMissingColumns();
    
    if (empty($missingColumns)) {
        echo "✅ All required columns are present.\n";
    } else {
        echo "❌ Missing columns: " . implode(', ', array_keys($missingColumns)) . "\n";
        echo "Running fix...\n";
        
        $results = $fixer->runCompleteFix();
        
        foreach ($results as $type => $result) {
            echo ucfirst($type) . ": " . $result['message'] . "\n";
        }
    }
    
    echo "\nFix completed!\n";
}
?>
