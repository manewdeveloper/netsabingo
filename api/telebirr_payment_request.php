<?php
/**
 * TeleBirr Direct Payment Request API
 * Handles payment requests from frontend
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';
require_once __DIR__ . '/../config/activity_tracker.php';
require_once '../config/telebirr_direct_payment.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
$amount = floatval($data['amount'] ?? 0);
$phone = $data['phone'] ?? '';
$description = $data['description'] ?? '';

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid amount']);
    exit;
}

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your phone number']);
    exit;
}

// Get user info
$userStmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();

if ($userResult->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$user = $userResult->fetch_assoc();

// Send payment request
$result = sendTelebirrPaymentRequest($userId, $amount, $phone, $description);

echo json_encode($result);
?>
