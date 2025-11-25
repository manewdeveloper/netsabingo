<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$captureHtml = !isset($_GET['show']);

if ($captureHtml) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "=== NetSa Bingo Diagnostics: select-card.php ===\n\n";
    echo "Time: " . date('c') . "\n\n";
}

register_shutdown_function(static function () use ($captureHtml) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if ($captureHtml) {
            echo "\n--- Fatal error captured during shutdown ---\n";
        }
        echo sprintf(
            "[%s] %s in %s on line %d\n",
            $error['type'],
            $error['message'],
            $error['file'],
            $error['line']
        );
    } elseif ($captureHtml) {
        echo "\nNo fatal errors detected.\n";
    }
});

try {
    if ($captureHtml) {
        ob_start();
        require __DIR__ . '/select-card.php';
        ob_end_clean();
        echo "select-card.php rendered successfully (output suppressed).\n";
        echo "Append ?show=1 to view the full HTML if needed.\n";
    } else {
        require __DIR__ . '/select-card.php';
    }
} catch (Throwable $throwable) {
    if ($captureHtml) {
        echo "--- Throwable caught ---\n";
    }
    echo $throwable::class . ': ' . $throwable->getMessage() . "\n";
    echo 'File: ' . $throwable->getFile() . ':' . $throwable->getLine() . "\n";
    echo $throwable->getTraceAsString() . "\n";
}

