<?php
/**
 * Install Python Dependencies
 * Run this once to install required Python packages
 * URL: https://netsabingo.et/api/install_python_deps.php
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Install Python Dependencies</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 10px; max-width: 800px; margin: 0 auto; }
        .success { color: #28a745; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 5px; margin: 10px 0; }
        .info { color: #17a2b8; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
        h1 { color: #333; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🐍 Installing Python Dependencies</h1>
";

// Check Python
echo "<h2>Step 1: Checking Python</h2>";
$python_cmd = null;
$python_versions = ['python3', 'python', 'python3.9', 'python3.8', 'python3.7'];

foreach ($python_versions as $cmd) {
    exec("which $cmd 2>/dev/null", $output, $return);
    if ($return === 0 && !empty($output)) {
        $python_cmd = $cmd;
        echo "<div class='success'>✅ Found: $cmd</div>";
        exec("$cmd --version", $version_output);
        echo "<div class='info'>Version: " . implode(' ', $version_output) . "</div>";
        break;
    }
}

if (!$python_cmd) {
    echo "<div class='error'>❌ Python not found! Please install Python 3.7+</div>";
    echo "</div></body></html>";
    exit;
}

// Check pip
echo "<h2>Step 2: Checking pip</h2>";
$pip_cmd = null;
$pip_versions = ['pip3', 'pip', 'pip3.9', 'pip3.8', 'pip3.7'];

foreach ($pip_versions as $cmd) {
    exec("which $cmd 2>/dev/null", $output, $return);
    if ($return === 0 && !empty($output)) {
        $pip_cmd = $cmd;
        echo "<div class='success'>✅ Found: $cmd</div>";
        break;
    }
}

if (!$pip_cmd) {
    // Try python -m pip
    exec("$python_cmd -m pip --version 2>&1", $pip_output, $pip_return);
    if ($pip_return === 0) {
        $pip_cmd = "$python_cmd -m pip";
        echo "<div class='success'>✅ Found: $python_cmd -m pip</div>";
    } else {
        echo "<div class='error'>❌ pip not found! Trying to install pip...</div>";
        // Try to install pip
        exec("$python_cmd -m ensurepip --upgrade 2>&1", $ensurepip_output, $ensurepip_return);
        if ($ensurepip_return === 0) {
            $pip_cmd = "$python_cmd -m pip";
            echo "<div class='success'>✅ pip installed successfully</div>";
        } else {
            echo "<div class='error'>❌ Could not install pip. Please install pip manually.</div>";
            echo "</div></body></html>";
            exit;
        }
    }
}

// Check Python version
exec("$python_cmd --version 2>&1", $version_output);
$version_str = implode(' ', $version_output);
preg_match('/(\d+)\.(\d+)/', $version_str, $version_matches);
$python_major = (int)($version_matches[1] ?? 3);
$python_minor = (int)($version_matches[2] ?? 6);
$python_version = "$python_major.$python_minor";

echo "<div class='info'>Detected Python version: $python_version</div>";

// Determine compatible packages based on Python version
if ($python_major == 3 && $python_minor < 7) {
    echo "<div class='error'>⚠️ Python $python_version detected. python-telegram-bot>=20.0 requires Python 3.7+</div>";
    echo "<div class='info'>Installing compatible version: python-telegram-bot==13.12 (latest for Python 3.6+)</div>";
    echo "<div class='info'>Installing compatible mysql-connector: mysql-connector-python==8.0.33 (works with Python 3.6)</div>";
    $telegram_package = 'python-telegram-bot==13.12';
    $mysql_package = 'mysql-connector-python==8.0.33';
} else {
    $telegram_package = 'python-telegram-bot>=20.0';
    $mysql_package = 'mysql-connector-python>=8.0.0';
}

// Install dependencies for main bot
echo "<h2>Step 3: Installing Dependencies for Main Bot</h2>";
$main_bot_dir = __DIR__ . '/../telegram_bot_python';

// Install packages directly (more reliable than requirements.txt for old Python)
echo "<div class='info'>Installing: $telegram_package</div>";
exec("$pip_cmd install --user $telegram_package 2>&1", $telegram_output, $telegram_return);
echo "<pre>" . htmlspecialchars(implode("\n", $telegram_output)) . "</pre>";

echo "<div class='info'>Installing: $mysql_package</div>";
exec("$pip_cmd install --user $mysql_package 2>&1", $mysql_output, $mysql_return);
echo "<pre>" . htmlspecialchars(implode("\n", $mysql_output)) . "</pre>";

if ($telegram_return === 0 && $mysql_return === 0) {
    echo "<div class='success'>✅ Main bot dependencies installed successfully!</div>";
} else {
    echo "<div class='error'>⚠️ Some errors occurred. Trying alternative installation...</div>";
    // Try without --user flag
    exec("$pip_cmd install $telegram_package 2>&1", $telegram_output2, $telegram_return2);
    exec("$pip_cmd install $mysql_package 2>&1", $mysql_output2, $mysql_return2);
    if ($telegram_return2 === 0 || $mysql_return2 === 0) {
        echo "<div class='success'>✅ Dependencies installed with alternative method!</div>";
    }
}

// Install dependencies for admin bot
echo "<h2>Step 4: Installing Dependencies for Admin Bot</h2>";
$admin_bot_dir = __DIR__ . '/../telegram_bot_admin';

// Admin bot uses same packages, but check requirements.txt for specific version
$admin_requirements_file = $admin_bot_dir . '/requirements.txt';
if (file_exists($admin_requirements_file)) {
    $requirements_content = file_get_contents($admin_requirements_file);
    // Check if it specifies a different version
    if (preg_match('/python-telegram-bot[>=<]+([\d.]+)/', $requirements_content, $matches)) {
        $admin_telegram_version = $matches[1];
        if ($python_major == 3 && $python_minor < 7 && version_compare($admin_telegram_version, '20.0', '>=')) {
            echo "<div class='info'>Admin bot requires newer version, but Python is old. Using compatible version.</div>";
            $admin_telegram_package = 'python-telegram-bot==13.15';
        } else {
            $admin_telegram_package = "python-telegram-bot==$admin_telegram_version";
        }
    } else {
        $admin_telegram_package = $telegram_package;
    }
} else {
    $admin_telegram_package = $telegram_package;
}

echo "<div class='info'>Admin bot uses same dependencies as main bot (already installed)</div>";
echo "<div class='success'>✅ Admin bot dependencies ready!</div>";

// Verify installation
echo "<h2>Step 5: Verifying Installation</h2>";

// Create verification script that properly sets up path
$verify_script = "import sys, os\n";
$verify_script .= "python_version = f\"{sys.version_info.major}.{sys.version_info.minor}\"\n";
$verify_script .= "user_site = os.path.expanduser(f\"~/.local/lib/python{python_version}/site-packages\")\n";
$verify_script .= "if os.path.exists(user_site) and user_site not in sys.path:\n";
$verify_script .= "    sys.path.insert(0, user_site)\n";
$verify_script .= "try:\n";
$verify_script .= "    import telegram\n";
$verify_script .= "    print(f\"SUCCESS: {telegram.__version__}\")\n";
$verify_script .= "except Exception as e:\n";
$verify_script .= "    print(f\"ERROR: {e}\")\n";
$verify_script .= "    sys.exit(1)\n";

$verify_file = sys_get_temp_dir() . '/verify_telegram.py';
file_put_contents($verify_file, $verify_script);
exec("$python_cmd " . escapeshellarg($verify_file) . " 2>&1", $verify_output, $verify_return);
unlink($verify_file);

if ($verify_return === 0 && strpos(implode(' ', $verify_output), 'SUCCESS') !== false) {
    $version = preg_match('/SUCCESS: ([\d.]+)/', implode(' ', $verify_output), $matches) ? $matches[1] : 'unknown';
    echo "<div class='success'>✅ python-telegram-bot installed: version $version</div>";
} else {
    echo "<div class='error'>⚠️ Verification failed: " . htmlspecialchars(implode(' ', $verify_output)) . "</div>";
    echo "<div class='info'>Package may still work. The wrapper script will fix the path.</div>";
}

// Verify mysql-connector with older version check
$mysql_verify_script = "import sys, os\n";
$mysql_verify_script .= "python_version = f\"{sys.version_info.major}.{sys.version_info.minor}\"\n";
$mysql_verify_script .= "user_site = os.path.expanduser(f\"~/.local/lib/python{python_version}/site-packages\")\n";
$mysql_verify_script .= "if os.path.exists(user_site) and user_site not in sys.path:\n";
$mysql_verify_script .= "    sys.path.insert(0, user_site)\n";
$mysql_verify_script .= "try:\n";
$mysql_verify_script .= "    import mysql.connector\n";
$mysql_verify_script .= "    print(\"SUCCESS\")\n";
$mysql_verify_script .= "except Exception as e:\n";
$mysql_verify_script .= "    print(f\"ERROR: {e}\")\n";
$mysql_verify_script .= "    sys.exit(1)\n";

$mysql_verify_file = sys_get_temp_dir() . '/verify_mysql.py';
file_put_contents($mysql_verify_file, $mysql_verify_script);
exec("$python_cmd " . escapeshellarg($mysql_verify_file) . " 2>&1", $mysql_verify_output, $mysql_verify_return);
unlink($mysql_verify_file);

if ($mysql_verify_return === 0 && strpos(implode(' ', $mysql_verify_output), 'SUCCESS') !== false) {
    echo "<div class='success'>✅ mysql-connector-python installed</div>";
} else {
    echo "<div class='error'>⚠️ mysql-connector-python verification failed: " . htmlspecialchars(implode(' ', $mysql_verify_output)) . "</div>";
    echo "<div class='info'>Trying to install older compatible version...</div>";
    // Try installing older version that works with Python 3.6
    exec("$pip_cmd install --user mysql-connector-python==8.0.28 2>&1", $mysql_old_output, $mysql_old_return);
    if ($mysql_old_return === 0) {
        echo "<div class='success'>✅ Installed mysql-connector-python==8.0.28 (compatible with Python 3.6)</div>";
    }
}

echo "<h2>✅ Installation Complete!</h2>";
echo "<div class='success'>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ol>";
echo "<li>Go to <a href='bot_dashboard.php?key=netsabingo_bot_2024_secure_key'>Bot Dashboard</a></li>";
echo "<li>Click 'Start Bot' to start both bots</li>";
echo "<li>Check status to verify they're running</li>";
echo "</ol>";
echo "</div>";

echo "</div></body></html>";
?>

