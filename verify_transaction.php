<?php
/**
 * Direct Transaction Verification Test
 * Test your actual transaction CKB43M7FES
 */

require_once 'config/payment_handler.php';
require_once 'config/database.php';
require_once __DIR__ . '/config/activity_tracker.php';

echo "<h2>🔍 Transaction Verification Test</h2>";
echo "<h3>Testing Transaction: CKB43M7FES</h3>";

// Test the verification function directly
$userId = 1; // Use a test user ID (you may need to adjust this)
$result = verifyTelebirrTransaction('CKB43M7FES', $userId);

echo "<h4>Result:</h4>";
if ($result['success']) {
    echo "<div style='color: green; font-size: 18px;'>✅ SUCCESS!</div>";
    echo "<div><strong>Message:</strong> " . $result['message'] . "</div>";
    if (isset($result['amount'])) {
        echo "<div><strong>Amount:</strong> ETB " . number_format($result['amount'], 2) . "</div>";
    }
} else {
    echo "<div style='color: red; font-size: 18px;'>❌ FAILED</div>";
    echo "<div><strong>Error:</strong> " . $result['message'] . "</div>";
}

echo "<h4>Full Response:</h4>";
echo "<pre>" . print_r($result, true) . "</pre>";

// Also test with a simple API call
echo "<h3>🌐 Direct API Test</h3>";

$apiUrl = TELEBIRR_API_URL . 'gateway/query';
$timestamp = time();
$nonce = uniqid();

$requestData = [
    'appid' => TELEBIRR_FABRIC_APP_ID,
    'merTransNo' => 'CKB43M7FES',
    'nonce' => $nonce,
    'notifyUrl' => 'https://yourdomain.com/api/telebirr_callback.php',
    'shortCode' => TELEBIRR_SHORT_CODE,
    'timestamp' => $timestamp
];

$signature = generateTelebirrSignature($requestData);
$requestData['sign'] = $signature;

$headers = [
    'Content-Type: application/json',
    'X-APP-Key: ' . TELEBIRR_FABRIC_APP_ID,
    'Authorization: Bearer ' . TELEBIRR_APP_SECRET
];

echo "<h4>Request Details:</h4>";
echo "URL: " . $apiUrl . "<br>";
echo "Method: POST<br>";
echo "Headers: <pre>" . print_r($headers, true) . "</pre>";
echo "Data: <pre>" . print_r($requestData, true) . "</pre>";

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<h4>API Response:</h4>";
echo "HTTP Code: " . $httpCode . "<br>";
echo "Error: " . ($error ?: 'None') . "<br>";
echo "Response: <pre>" . htmlspecialchars($response) . "</pre>";

if ($response) {
    $decoded = json_decode($response, true);
    if ($decoded) {
        echo "<h4>Decoded Response:</h4>";
        echo "<pre>" . print_r($decoded, true) . "</pre>";
    }
}

echo "<h3>🎯 Next Steps</h3>";
if ($result['success']) {
    echo "<div style='color: green;'>✅ Your transaction is verified! The ETB 10.00 should be in your wallet.</div>";
} else {
    echo "<div style='color: orange;'>⚠️ The verification failed. Check the error message above.</div>";
    echo "<ul>";
    echo "<li>If 'Network error' - API URL is wrong or blocked</li>";
    echo "<li>If 'Transaction not found' - Wait a few minutes and try again</li>";
    echo "<li>If 'Wrong account' - Update receiver number in config</li>";
    echo "<li>If 'Already processed' - Check your wallet balance</li>";
    echo "</ul>";
}
?>
