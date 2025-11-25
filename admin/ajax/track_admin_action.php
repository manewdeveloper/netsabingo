<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/activity_tracker.php';

// Check if user is logged in and has admin role
if (!isLoggedIn() || !hasRole('admin')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

// Extract action data
$action = $input['action'] ?? '';
$description = $input['description'] ?? '';
$targetUserId = $input['target_user_id'] ?? null;
$activityId = $input['activity_id'] ?? null;

if (empty($action)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Action is required']);
    exit;
}

// Track the admin action
$metaData = [];

if ($targetUserId) {
    $metaData['target_user_id'] = $targetUserId;
}

if ($activityId) {
    $metaData['activity_id'] = $activityId;
}

// Add request context
$metaData['page'] = 'user-activities';
$metaData['timestamp'] = date('Y-m-d H:i:s');
$metaData['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
$metaData['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';

// Track the action
$success = trackAdminAction($action, $targetUserId, $description);

if ($success) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Admin action tracked successfully']);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to track admin action']);
}
?>
