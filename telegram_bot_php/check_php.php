<?php
// Check PHP configuration
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>PHP Check</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .ok { color: green; }
        .error { color: red; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>PHP Configuration Check</h1>
    
    <h2>Basic Info</h2>
    <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
    <p><strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
    <p><strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></p>
    <p><strong>Script Path:</strong> <?php echo __FILE__; ?></p>
    
    <h2>Required Extensions</h2>
    <ul>
        <li class="<?php echo extension_loaded('mysqli') ? 'ok' : 'error'; ?>">
            mysqli: <?php echo extension_loaded('mysqli') ? '✅ Loaded' : '❌ Not loaded'; ?>
        </li>
        <li class="<?php echo extension_loaded('curl') ? 'ok' : 'error'; ?>">
            curl: <?php echo extension_loaded('curl') ? '✅ Loaded' : '❌ Not loaded'; ?>
        </li>
        <li class="<?php echo extension_loaded('json') ? 'ok' : 'error'; ?>">
            json: <?php echo extension_loaded('json') ? '✅ Loaded' : '❌ Not loaded'; ?>
        </li>
    </ul>
    
    <h2>File Tests</h2>
    <ul>
        <?php
        $files = ['config.php', 'bot_simple.php', 'bot_dashboard.php', 'bot_manager.php'];
        foreach ($files as $file) {
            $path = __DIR__ . '/' . $file;
            $exists = file_exists($path);
            $readable = $exists && is_readable($path);
            echo "<li class='" . ($exists ? 'ok' : 'error') . "'>";
            echo "{$file}: ";
            if ($exists) {
                echo "✅ Exists";
                if ($readable) {
                    echo " ✅ Readable";
                } else {
                    echo " ❌ Not readable";
                }
            } else {
                echo "❌ Not found";
            }
            echo "</li>";
        }
        ?>
    </ul>
    
    <h2>Config.php Test</h2>
    <?php
    if (file_exists(__DIR__ . '/config.php')) {
        echo "<p class='ok'>✅ config.php exists</p>";
        
        // Try to include it
        try {
            ob_start();
            include __DIR__ . '/config.php';
            $output = ob_get_clean();
            
            if (!empty($output)) {
                echo "<p class='error'>❌ config.php produced output: " . htmlspecialchars($output) . "</p>";
            } else {
                echo "<p class='ok'>✅ config.php included without output</p>";
            }
            
            // Check constants
            if (defined('BOT_TOKEN')) {
                echo "<p class='ok'>✅ BOT_TOKEN defined</p>";
            } else {
                echo "<p class='error'>❌ BOT_TOKEN NOT defined</p>";
            }
            
        } catch (ParseError $e) {
            echo "<p class='error'>❌ Parse Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p>Line: " . $e->getLine() . "</p>";
        } catch (Exception $e) {
            echo "<p class='error'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
        } catch (Error $e) {
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p>Line: " . $e->getLine() . "</p>";
        }
    } else {
        echo "<p class='error'>❌ config.php NOT FOUND</p>";
    }
    ?>
    
    <h2>PHP Error Log Location</h2>
    <p><?php echo ini_get('error_log') ?: 'Not set'; ?></p>
    
    <h2>Next Steps</h2>
    <ul>
        <li><a href="test_basic.php">Test Basic PHP</a></li>
        <li><a href="bot_dashboard_simple.php?key=netsabingo_bot_2024_secure_key">Try Simple Dashboard</a></li>
        <li><a href="bot_manager.php?action=status&key=netsabingo_bot_2024_secure_key">Test Manager API</a></li>
    </ul>
</body>
</html>

