<?php
// Ultra basic test - no includes, no dependencies, no .htaccess directives
echo "1. PHP is working!<br>";
echo "2. PHP Version: " . phpversion() . "<br>";
echo "3. Current directory: " . __DIR__ . "<br>";
echo "4. Current file: " . __FILE__ . "<br>";
echo "5. Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";
?>

