<?php
session_start();

// Clear debug information
unset($_SESSION['superadmin_debug']);

// Return JSON response
header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => 'Debug information cleared']);
?>
