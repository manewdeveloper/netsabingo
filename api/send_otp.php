<?php
/**
 * API Endpoint to Send OTP to Telegram Bot
 * 
 * This endpoint receives a telegram_id and OTP code,
 * then sends it to the user via Telegram bot.
 * 
 * Usage: POST request with telegram_id and otp_code
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

// Get bot token from config
$bot_token = '8237184223:AAGArpFFh1FQ9Vvf1vp_cITaTx2WFM-dVwA'; // Default bot token

// Try to get from PHP bot config
$phpConfig = __DIR__ . '/../telegram_bot_php/config.php';
if (file_exists($phpConfig)) {
    require_once $phpConfig;
    if (defined('BOT_TOKEN')) {
        $bot_token = BOT_TOKEN;
    }
}

// Get POST data
$input = file_get_contents('php://input');
$data = [];

// Try to parse JSON first
if (!empty($input)) {
    $jsonData = json_decode($input, true);
    if ($jsonData) {
        $data = $jsonData;
    } else {
        // If not JSON, parse as form data
        parse_str($input, $data);
    }
}

// Also check $_POST for form data
if (empty($data)) {
    $data = $_POST;
}

$telegram_id = $data['telegram_id'] ?? null;
$otp_code = $data['otp_code'] ?? null;

// Validate input
if (empty($telegram_id) || empty($otp_code)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Missing required parameters: telegram_id and otp_code'
    ]);
    exit;
}

// Validate telegram_id is numeric
if (!is_numeric($telegram_id)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid telegram_id. Must be numeric.'
    ]);
    exit;
}

// Validate OTP is 6 digits
if (!preg_match('/^\d{6}$/', $otp_code)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid OTP code. Must be 6 digits.'
    ]);
    exit;
}

try {
    // Prepare Telegram message
    $message = "🔐 <b>Password Reset OTP</b>\n\n";
    $message .= "Your one-time password (OTP) for password reset is:\n\n";
    $message .= "<b><code>{$otp_code}</code></b>\n\n";
    $message .= "⏰ This OTP is valid for 5 minutes.\n\n";
    $message .= "⚠️ <i>Do not share this code with anyone.</i>\n\n";
    $message .= "If you didn't request this, please ignore this message.";
    
    // Telegram API URL
    $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    
    // Prepare data
    $postData = [
        'chat_id' => $telegram_id,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    // Send via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Check response
    if ($httpCode === 200 && $response) {
        $result = json_decode($response, true);
        
        if (isset($result['ok']) && $result['ok'] === true) {
            // Success
            error_log("OTP sent successfully to Telegram ID: {$telegram_id}");
            echo json_encode([
                'success' => true,
                'message' => 'OTP sent successfully to Telegram',
                'telegram_id' => $telegram_id
            ]);
            exit;
        } else {
            // Telegram API error
            $errorDesc = $result['description'] ?? 'Unknown Telegram API error';
            error_log("Telegram API error for ID {$telegram_id}: {$errorDesc}");
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to send OTP via Telegram',
                'telegram_error' => $errorDesc
            ]);
            exit;
        }
    } else {
        // cURL error
        error_log("cURL error sending OTP to Telegram ID {$telegram_id}: HTTP {$httpCode}, Error: {$curlError}");
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to connect to Telegram API',
            'http_code' => $httpCode,
            'curl_error' => $curlError
        ]);
        exit;
    }
    
} catch (Exception $e) {
    error_log("Exception sending OTP to Telegram ID {$telegram_id}: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage()
    ]);
    exit;
}

