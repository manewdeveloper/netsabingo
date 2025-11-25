<?php
/**
 * Test Bot Response - Send a test message
 */

require_once __DIR__ . '/config.php';

$test_chat_id = $_GET['chat_id'] ?? null;

if (!$test_chat_id) {
    die("Add ?chat_id=YOUR_TELEGRAM_ID to test");
}

$url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendMessage";
$data = [
    'chat_id' => $test_chat_id,
    'text' => "✅ Test message from bot!\n\nIf you see this, the bot can send messages successfully."
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$response = json_decode($result, true);

echo "<h1>Bot Response Test</h1>";
echo "<p><strong>Chat ID:</strong> {$test_chat_id}</p>";
echo "<p><strong>HTTP Code:</strong> {$http_code}</p>";
echo "<p><strong>Response:</strong></p>";
echo "<pre>" . htmlspecialchars(json_encode($response, JSON_PRETTY_PRINT)) . "</pre>";

if ($response && $response['ok']) {
    echo "<p style='color: green;'><strong>✅ Success! Message sent!</strong></p>";
    echo "<p>Check your Telegram - you should have received a test message.</p>";
} else {
    echo "<p style='color: red;'><strong>❌ Failed to send message</strong></p>";
    if (isset($response['description'])) {
        echo "<p>Error: " . htmlspecialchars($response['description']) . "</p>";
    }
}

?>

