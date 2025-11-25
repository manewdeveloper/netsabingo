<?php
/**
 * Public endpoint that proxies AJAX requests to game_manager logic.
 * Exposes the same behaviour that frontend scripts previously accessed
 * via config/game_manager.php while keeping the config folder private.
 */
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/game_functions.php';
require_once __DIR__ . '/config/game_manager.php';

// Allow only POST requests using the ajax_action contract.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    handleGameStatusAjax();
    exit;
}

header('Content-Type: application/json', true, 400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);

